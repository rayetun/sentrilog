<?php
/**
 * Two-Factor Authentication (basic) — TOTP + backup codes.
 *
 * Per-user, opt-in two-factor authentication using time-based one-time
 * passwords (TOTP) from any standard authenticator app, plus single-use
 * backup codes. The shared secret is encrypted at rest and the QR code is
 * rendered locally in the browser, so nothing is ever sent to a third party.
 *
 * FLOW
 * ────
 * 1. User enables 2FA on their profile: scans a QR code, confirms with a code.
 * 2. On the next login, after the password is verified, our 'authenticate'
 *    filter stores a short-lived pending state and redirects to a verification
 *    page (wp-login.php?action=rayetun_lsn_2fa_verify).
 * 3. The user enters a 6-digit app code (or a backup code); on success the
 *    session is granted.
 *
 * Advanced 2FA (trusted devices, email OTP, and per-role enforcement) lives in
 * Login Sentinel Pro. When Pro is active this class is not loaded — Pro takes
 * over the entire 2FA flow.
 *
 * @package LoginSentinel
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_2FA
 */
class Rayetun_LSN_2FA {

	/** @var Rayetun_LSN_2FA|null */
	private static ?Rayetun_LSN_2FA $instance = null;

	/** User meta: encrypted TOTP secret. */
	const META_SECRET = 'rayetun_lsn_2fa_secret';

	/** User meta: whether 2FA is enabled/verified ('1'). */
	const META_ENABLED = 'rayetun_lsn_2fa_enabled';

	/** User meta: JSON array of hashed backup codes. */
	const META_BACKUP = 'rayetun_lsn_2fa_backup_codes';

	/** Pending-auth transient prefix. */
	const TRANSIENT_PREFIX = 'rayetun_lsn_2fa_pending_';

	/** Error code: a 2FA user tried an API login with their account password. */
	const ERROR_API_2FA = 'rayetun_lsn_2fa_api_password';

	/**
	 * User ID that WordPress authenticated with an application password in
	 * this request (0 if none). Those logins skip 2FA by design.
	 *
	 * @var int
	 */
	private $app_password_user = 0;

	/** Pending-auth transient expiry in seconds (10 minutes). */
	const PENDING_EXPIRY = 600;

	/** Failed-attempt counter transient prefix. */
	const ATTEMPTS_PREFIX = 'rayetun_lsn_2fa_attempts_';

	/** Maximum verification attempts before the pending session is invalidated. */
	const MAX_ATTEMPTS = 5;

	/** Transient prefix for one-time display of freshly generated backup codes. */
	const NEWCODES_PREFIX = 'rayetun_lsn_2fa_newcodes_';

	/** Number of backup codes generated per set. */
	const BACKUP_COUNT = 8;

	/** User meta: last TOTP time step accepted at login (replay protection). */
	const META_LAST_STEP = 'rayetun_lsn_2fa_last_step';

	/** User meta: whether the dashboard "set up 2FA" nudge was dismissed. */
	const META_NUDGE_DISMISSED = 'rayetun_lsn_2fa_nudge_dismissed';

	/**
	 * Singleton accessor.
	 */
	public static function get_instance(): Rayetun_LSN_2FA {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — register hooks.
	 */
	private function __construct() {
		// Intercept authentication AFTER WordPress verifies credentials.
		add_filter( 'authenticate', array( $this, 'maybe_require_2fa' ), 50, 1 );

		// Remember who signed in with an application password (WordPress 5.6+).
		add_action( 'application_password_did_authenticate', array( $this, 'note_application_password' ), 10, 1 );

		// XML-RPC turns every login error into "Incorrect username or
		// password."; say why a correct password was refused instead.
		add_filter( 'xmlrpc_login_error', array( $this, 'xmlrpc_2fa_error' ), 10, 2 );

		// Render/process the custom 2FA verification page on wp-login.php.
		add_action( 'login_init', array( $this, 'handle_2fa_page' ) );

		// Surface status messages (expired session, too many attempts) on the login form.
		add_filter( 'login_message', array( $this, 'maybe_show_login_message' ) );

		// Verification-page assets.
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_login_assets' ) );

		// 2FA setup section on user profile.
		add_action( 'show_user_profile', array( $this, 'render_profile_section' ), 1 );
		add_action( 'edit_user_profile', array( $this, 'render_profile_section' ), 1 );
		add_action( 'personal_options_update', array( $this, 'save_profile_section' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_profile_section' ) );

		// Local QR-code library on profile screens.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_profile_assets' ) );

		// Dismiss handler for the dashboard "set up 2FA" nudge.
		add_action( 'admin_post_rayetun_lsn_dismiss_2fa_nudge', array( $this, 'handle_dismiss_nudge' ) );
	}

	// ── Per-user state helpers ────────────────────────────────────────────

	/**
	 * Whether a user has verified, active 2FA.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public function is_enabled( int $user_id ): bool {
		return '1' === (string) get_user_meta( $user_id, self::META_ENABLED, true )
			&& '' !== (string) get_user_meta( $user_id, self::META_SECRET, true );
	}

	/**
	 * Get the decrypted TOTP secret for a user.
	 *
	 * @param int $user_id User ID.
	 * @return string Plaintext secret, or '' if none.
	 */
	public function get_secret( int $user_id ): string {
		$stored = (string) get_user_meta( $user_id, self::META_SECRET, true );
		if ( '' === $stored ) {
			return '';
		}
		return class_exists( 'Rayetun_LSN_Crypto' ) ? Rayetun_LSN_Crypto::decrypt( $stored ) : $stored;
	}

	/**
	 * Count remaining (unused) backup codes for a user.
	 *
	 * @param int $user_id User ID.
	 * @return int
	 */
	public function backup_codes_remaining( int $user_id ): int {
		$stored = json_decode( (string) get_user_meta( $user_id, self::META_BACKUP, true ), true );
		return is_array( $stored ) ? count( $stored ) : 0;
	}

	// ── Login interception ────────────────────────────────────────────────

	/**
	 * On 'application_password_did_authenticate': note the user, so their
	 * API login is not refused for lacking a 2FA code.
	 *
	 * @param WP_User $user User authenticated with an application password.
	 */
	public function note_application_password( $user ): void {
		if ( $user instanceof WP_User ) {
			$this->app_password_user = (int) $user->ID;
		}
	}

	/**
	 * On 'xmlrpc_login_error': show the application-password message when a
	 * login was refused only because the account uses 2FA.
	 *
	 * @param IXR_Error $error XML-RPC error.
	 * @param WP_Error  $user  Login error.
	 * @return IXR_Error
	 */
	public function xmlrpc_2fa_error( $error, $user ) {
		if ( is_wp_error( $user ) && self::ERROR_API_2FA === $user->get_error_code() && class_exists( 'IXR_Error' ) ) {
			return new IXR_Error( 403, $user->get_error_message() );
		}
		return $error;
	}

	/**
	 * Whether this is an API request that cannot show the 2FA code page.
	 *
	 * @return bool
	 */
	public static function is_api_request(): bool {
		return wp_doing_ajax()
			|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	/**
	 * After WordPress verifies the password, redirect users with 2FA to the
	 * verification page. API requests get an error instead, unless the user
	 * signed in with an application password. Returns $user unchanged when
	 * 2FA is not needed.
	 *
	 * @param WP_User|WP_Error|null $user Authenticated user or error.
	 * @return WP_User|WP_Error|null
	 */
	public function maybe_require_2fa( $user ) {
		if ( ! $user instanceof WP_User ) {
			return $user;
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return $user;
		}

		if ( ! $this->is_enabled( $user->ID ) ) {
			return $user;
		}

		// API logins (XML-RPC, REST, AJAX) cannot show the code page. Before
		// 1.3.1 they skipped 2FA, so the account password alone was enough
		// over XML-RPC. Now a 2FA user must use an application password there.
		if ( self::is_api_request() ) {
			if ( $this->app_password_user === (int) $user->ID ) {
				return $user;
			}
			return new WP_Error(
				self::ERROR_API_2FA,
				__( 'This account uses two-factor authentication. To sign in from an app or another service, create an application password on your profile page and use it instead of your account password.', 'sentrilog' )
			);
		}

		// Store pending auth state and redirect to the verification page.
		$token = wp_generate_password( 32, false );
		set_transient(
			self::TRANSIENT_PREFIX . $token,
			array(
				'user_id'    => $user->ID,
				'created_at' => time(),
				'remember'   => isset( $_POST['rememberme'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			),
			self::PENDING_EXPIRY
		);

		$redirect_to = isset( $_REQUEST['redirect_to'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			: admin_url();

		wp_safe_redirect(
			add_query_arg(
				array(
					'action'      => 'rayetun_lsn_2fa_verify',
					'token'       => $token,
					'redirect_to' => rawurlencode( $redirect_to ),
				),
				wp_login_url()
			)
		);
		exit;
	}

	// ── Verification page ─────────────────────────────────────────────────

	/**
	 * Handle wp-login.php?action=rayetun_lsn_2fa_verify.
	 */
	public function handle_2fa_page(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rayetun_lsn_action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		if ( 'rayetun_lsn_2fa_verify' !== $rayetun_lsn_action ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = isset( $_GET['token'] ) ? sanitize_key( wp_unslash( $_GET['token'] ) ) : '';
		if ( '' === $token ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		$pending = get_transient( self::TRANSIENT_PREFIX . $token );
		if ( empty( $pending ) || ! isset( $pending['user_id'] ) ) {
			wp_safe_redirect( add_query_arg( 'rayetun_lsn_2fa_error', 'expired', wp_login_url() ) );
			exit;
		}

		$user = get_user_by( 'id', (int) $pending['user_id'] );
		if ( ! $user instanceof WP_User ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		$rayetun_lsn_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( 'POST' === $rayetun_lsn_method ) {
			$this->process_2fa_submission( $token, $pending, $user );
			return;
		}

		$this->render_2fa_page( $token, $pending, $user );
		exit;
	}

	/**
	 * Process a submitted verification code (TOTP or backup code).
	 *
	 * @param string  $token   Pending token.
	 * @param array   $pending Pending state.
	 * @param WP_User $user    User.
	 */
	private function process_2fa_submission( string $token, array $pending, WP_User $user ): void {
		check_admin_referer( 'rayetun_lsn_2fa_verify_' . $token );

		$code        = isset( $_POST['rayetun_lsn_2fa_code'] ) ? sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_2fa_code'] ) ) : '';
		$redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : admin_url(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// A locked-out IP may not keep guessing codes on a pending session it
		// opened before the lockout.
		$rayetun_lsn_ip = Rayetun_LSN_Helpers::get_client_ip();
		if ( class_exists( 'Rayetun_LSN_Lockout' )
			&& Rayetun_LSN_Lockout::get_instance()->is_locked_out( $rayetun_lsn_ip, $user->user_login ) ) {
			delete_transient( self::TRANSIENT_PREFIX . $token );
			delete_transient( self::ATTEMPTS_PREFIX . $token );
			wp_safe_redirect( add_query_arg( 'rayetun_lsn_2fa_error', 'locked', wp_login_url() ) );
			exit;
		}

		// Accept either a TOTP code or a single-use backup code. A TOTP code
		// is accepted once: a code at or before the last accepted time step
		// is refused, so an intercepted code cannot be replayed.
		$verified         = false;
		$rayetun_lsn_step = Rayetun_LSN_TOTP::match_step( $this->get_secret( $user->ID ), $code );
		if ( null !== $rayetun_lsn_step
			&& $rayetun_lsn_step > (int) get_user_meta( $user->ID, self::META_LAST_STEP, true ) ) {
			update_user_meta( $user->ID, self::META_LAST_STEP, $rayetun_lsn_step );
			$verified = true;
		}
		if ( ! $verified ) {
			$verified = $this->verify_backup_code( $user->ID, $code );
		}

		if ( ! $verified ) {
			// Count a wrong code like a failed login, so the IP lockout also
			// limits guessing of second-factor codes.
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- wp_login_failed is a WordPress core hook.
			do_action(
				'wp_login_failed',
				$user->user_login,
				new WP_Error( 'rayetun_lsn_2fa_invalid', __( 'Invalid two-factor code.', 'sentrilog' ) )
			);

			$attempts_key = self::ATTEMPTS_PREFIX . $token;
			$attempts     = (int) get_transient( $attempts_key ) + 1;

			if ( $attempts >= self::MAX_ATTEMPTS ) {
				delete_transient( self::TRANSIENT_PREFIX . $token );
				delete_transient( $attempts_key );
				wp_safe_redirect( add_query_arg( 'rayetun_lsn_2fa_error', 'locked', wp_login_url() ) );
				exit;
			}

			set_transient( $attempts_key, $attempts, self::PENDING_EXPIRY );
			$remaining = self::MAX_ATTEMPTS - $attempts;
			$this->render_2fa_page(
				$token,
				$pending,
				$user,
				sprintf(
					/* translators: %d: number of remaining attempts */
					_n( 'Invalid code. %d attempt remaining.', 'Invalid code. %d attempts remaining.', $remaining, 'sentrilog' ),
					$remaining
				)
			);
			exit;
		}

		// Success — clean up and grant the session.
		delete_transient( self::TRANSIENT_PREFIX . $token );
		delete_transient( self::ATTEMPTS_PREFIX . $token );

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, ! empty( $pending['remember'] ) );

		// The password step exited before wp_signon() could fire wp_login, so
		// fire it now: the activity log, alerts and other plugins see this as
		// a normal successful login.
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		/**
		 * Fires after a successful second-factor verification.
		 *
		 * @param int $user_id Verified user ID.
		 */
		do_action( 'rayetun_login_sentinel_2fa_verified', $user->ID );

		wp_safe_redirect( $redirect_to );
		exit;
	}

	/**
	 * Render the verification page using the WordPress login chrome.
	 *
	 * @param string  $token   Pending token.
	 * @param array   $pending Pending state.
	 * @param WP_User $user    User.
	 * @param string  $error   Optional error message.
	 */
	private function render_2fa_page( string $token, array $pending, WP_User $user, string $error = '' ): void {
		$redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : admin_url(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		login_header( __( 'Two-Factor Authentication', 'sentrilog' ) );
		?>
		<div class="lsn-2fa-wrap">
			<div class="lsn-2fa-icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
			</div>
			<div class="lsn-2fa-title"><?php esc_html_e( 'Two-Factor Authentication', 'sentrilog' ); ?></div>
			<div class="lsn-2fa-sub"><?php esc_html_e( 'Open your authenticator app and enter the 6-digit code, or use one of your backup codes.', 'sentrilog' ); ?></div>

			<?php if ( '' !== $error ) : ?>
				<div class="lsn-2fa-error"><?php echo esc_html( $error ); ?></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( add_query_arg( array( 'action' => 'rayetun_lsn_2fa_verify', 'token' => $token, 'redirect_to' => rawurlencode( $redirect_to ) ), wp_login_url() ) ); ?>">
				<?php wp_nonce_field( 'rayetun_lsn_2fa_verify_' . $token ); ?>
				<input
					type="text"
					name="rayetun_lsn_2fa_code"
					class="lsn-2fa-input"
					placeholder="000000"
					maxlength="19"
					autocomplete="one-time-code"
					inputmode="numeric"
					autofocus
				/>
				<button type="submit" class="lsn-2fa-btn"><?php esc_html_e( 'Verify & Sign In', 'sentrilog' ); ?></button>
			</form>

			<a href="<?php echo esc_url( wp_login_url() ); ?>" class="lsn-2fa-link"><?php esc_html_e( '&larr; Back to login', 'sentrilog' ); ?></a>
		</div>
		<?php
		login_footer();
	}

	// ── Backup codes ──────────────────────────────────────────────────────

	/**
	 * Generate a fresh set of single-use backup codes, store their hashes,
	 * and return the plaintext codes (shown to the user once).
	 *
	 * @param int $user_id User ID.
	 * @return string[] Plaintext codes.
	 */
	public function generate_backup_codes( int $user_id ): array {
		$codes  = array();
		$hashed = array();

		for ( $i = 0; $i < self::BACKUP_COUNT; $i++ ) {
			$code     = strtoupper( wp_generate_password( 4, false ) . '-' . wp_generate_password( 4, false ) );
			$codes[]  = $code;
			$hashed[] = wp_hash( $code );
		}

		update_user_meta( $user_id, self::META_BACKUP, wp_json_encode( $hashed ) );
		return $codes;
	}

	/**
	 * Verify a backup code and consume it (single-use).
	 *
	 * @param int    $user_id User ID.
	 * @param string $code    Submitted code.
	 * @return bool
	 */
	public function verify_backup_code( int $user_id, string $code ): bool {
		$stored = json_decode( (string) get_user_meta( $user_id, self::META_BACKUP, true ), true );
		if ( ! is_array( $stored ) || empty( $stored ) ) {
			return false;
		}

		$clean = strtoupper( trim( sanitize_text_field( $code ) ) );
		if ( '' === $clean ) {
			return false;
		}

		foreach ( $stored as $index => $hash ) {
			if ( hash_equals( (string) $hash, wp_hash( $clean ) ) ) {
				unset( $stored[ $index ] );
				update_user_meta( $user_id, self::META_BACKUP, wp_json_encode( array_values( $stored ) ) );
				return true;
			}
		}

		return false;
	}

	// ── User profile section ──────────────────────────────────────────────

	/**
	 * Enqueue the local QR-code generator on user profile screens.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_profile_assets( string $hook ): void {
		if ( 'profile.php' !== $hook && 'user-edit.php' !== $hook ) {
			return;
		}
		$file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/js/qrcode.min.js';
		if ( ! file_exists( $file ) ) {
			return;
		}
		wp_enqueue_script(
			'rayetun-lsn-qrcode',
			RAYETUN_LOGIN_SENTINEL_PLUGIN_URL . 'admin/js/qrcode.min.js',
			array(),
			(string) filemtime( $file ),
			true
		);
	}

	/**
	 * Render the 2FA setup/management section on user profile pages.
	 *
	 * @param WP_User $user User being edited.
	 */
	public function render_profile_section( WP_User $user ): void {
		$is_enabled = $this->is_enabled( $user->ID );

		// Freshly generated backup codes to display once (after enable/regenerate).
		$new_codes = get_transient( self::NEWCODES_PREFIX . $user->ID );
		if ( ! empty( $new_codes ) ) {
			delete_transient( self::NEWCODES_PREFIX . $user->ID );
		}

		$new_secret = '';
		if ( ! $is_enabled ) {
			$new_secret  = Rayetun_LSN_TOTP::generate_secret();
			$otpauth_uri = Rayetun_LSN_TOTP::get_otpauth_uri( $new_secret, $user->user_email, get_bloginfo( 'name' ) );

			// Render the QR locally from the otpauth URI — the secret never leaves the site.
			if ( wp_script_is( 'rayetun-lsn-qrcode', 'enqueued' ) ) {
				wp_add_inline_script(
					'rayetun-lsn-qrcode',
					sprintf(
						'(function(){var el=document.getElementById("rayetun-lsn-2fa-qr");if(!el||typeof QRCode==="undefined"){return;}new QRCode(el,{text:%s,width:180,height:180,correctLevel:QRCode.CorrectLevel.M});})();',
						wp_json_encode( $otpauth_uri )
					)
				);
			}
		}
		?>
		<h2 id="rayetun-lsn-2fa"><?php esc_html_e( 'Two-Factor Authentication', 'sentrilog' ); ?></h2>
		<table class="form-table" role="presentation">
			<?php wp_nonce_field( 'rayetun_lsn_2fa_profile_' . $user->ID, 'rayetun_lsn_2fa_nonce' ); ?>

			<?php if ( ! empty( $new_codes ) && is_array( $new_codes ) ) : ?>
			<tr>
				<th><?php esc_html_e( 'Backup Codes', 'sentrilog' ); ?></th>
				<td>
					<p class="description" style="color:#b45309;">
						<?php esc_html_e( 'Save these backup codes somewhere safe. Each code works once and this is the only time they are shown.', 'sentrilog' ); ?>
					</p>
					<code style="display:block;max-width:280px;padding:12px;background:#f6f7f7;border-radius:6px;line-height:2;letter-spacing:1px;">
						<?php foreach ( $new_codes as $rayetun_lsn_code ) : ?>
							<?php echo esc_html( $rayetun_lsn_code ); ?><br>
						<?php endforeach; ?>
					</code>
				</td>
			</tr>
			<?php endif; ?>

			<tr>
				<th><?php esc_html_e( 'Status', 'sentrilog' ); ?></th>
				<td>
					<?php if ( $is_enabled ) : ?>
						<span style="color:#16a34a;font-weight:600;">&#10003; <?php esc_html_e( 'Enabled — Authenticator App', 'sentrilog' ); ?></span>
						<p class="description">
							<?php
							printf(
								/* translators: %d: number of unused backup codes */
								esc_html( _n( '%d unused backup code remaining.', '%d unused backup codes remaining.', $this->backup_codes_remaining( $user->ID ), 'sentrilog' ) ),
								(int) $this->backup_codes_remaining( $user->ID )
							);
							?>
						</p>
						<p>
							<label style="display:block;margin:4px 0;">
								<input type="checkbox" name="rayetun_lsn_2fa_regen" value="1">
								<?php esc_html_e( 'Regenerate backup codes when I save this profile', 'sentrilog' ); ?>
							</label>
							<label style="display:block;margin:4px 0;color:#b91c1c;">
								<input type="checkbox" name="rayetun_lsn_2fa_disable" value="1">
								<?php esc_html_e( 'Disable two-factor authentication when I save this profile', 'sentrilog' ); ?>
							</label>
						</p>
					<?php else : ?>
						<span style="color:#8c8f94;"><?php esc_html_e( 'Not configured', 'sentrilog' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>

			<?php if ( ! $is_enabled ) : ?>
			<tr>
				<th><?php esc_html_e( 'Scan QR Code', 'sentrilog' ); ?></th>
				<td>
					<p class="description"><?php esc_html_e( 'Scan this code with your authenticator app (Google Authenticator, Authy, Microsoft Authenticator, etc.), then enter the 6-digit code below to confirm.', 'sentrilog' ); ?></p>
					<div id="rayetun-lsn-2fa-qr" style="display:inline-block;border:1px solid #dcdcde;border-radius:8px;padding:8px;background:#fff;width:180px;height:180px;"></div>
					<details style="margin-top:10px;">
						<summary style="cursor:pointer;font-size:12px;color:#2271b1;"><?php esc_html_e( 'Can\'t scan? Enter this key manually', 'sentrilog' ); ?></summary>
						<code style="display:block;margin-top:8px;padding:8px;background:#f6f7f7;border-radius:5px;letter-spacing:2px;word-break:break-all;"><?php echo esc_html( $new_secret ); ?></code>
					</details>
					<input type="hidden" name="rayetun_lsn_2fa_secret_new" value="<?php echo esc_attr( $new_secret ); ?>">
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Verify &amp; Enable', 'sentrilog' ); ?></th>
				<td>
					<input type="text" name="rayetun_lsn_2fa_verify_code" placeholder="000000" aria-label="<?php esc_attr_e( 'Enter 6-digit code', 'sentrilog' ); ?>" style="width:200px;font-size:16px;letter-spacing:4px;text-align:center;" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
					<p class="description"><?php esc_html_e( 'Enter the current code from your app, then save your profile to turn on two-factor authentication.', 'sentrilog' ); ?></p>
				</td>
			</tr>
			<?php endif; ?>
		</table>
			<p class="submit" style="margin-top:0;">
				<?php
				// Submits the surrounding profile form (WordPress forbids nested forms),
				// so this saves exactly like "Update Profile" — just placed in-section.
				submit_button(
					$is_enabled ? __( 'Save Two-Factor Settings', 'sentrilog' ) : __( 'Enable Two-Factor Authentication', 'sentrilog' ),
					'primary',
					'rayetun_lsn_2fa_submit',
					false
				);
				?>
			</p>
		<?php
	}

	/**
	 * Save the 2FA profile section (enable / disable / regenerate).
	 *
	 * @param int $user_id User ID being saved.
	 */
	public function save_profile_section( int $user_id ): void {
		if ( ! isset( $_POST['rayetun_lsn_2fa_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['rayetun_lsn_2fa_nonce'] ) ), 'rayetun_lsn_2fa_profile_' . $user_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		// Already enabled: handle disable / regenerate.
		if ( $this->is_enabled( $user_id ) ) {
			if ( isset( $_POST['rayetun_lsn_2fa_disable'] ) ) {
				delete_user_meta( $user_id, self::META_SECRET );
				delete_user_meta( $user_id, self::META_ENABLED );
				delete_user_meta( $user_id, self::META_BACKUP );
				return;
			}
			if ( isset( $_POST['rayetun_lsn_2fa_regen'] ) ) {
				$codes = $this->generate_backup_codes( $user_id );
				set_transient( self::NEWCODES_PREFIX . $user_id, $codes, 120 );
			}
			return;
		}

		// Not enabled: verify the code against the candidate secret, then enable.
		$code   = isset( $_POST['rayetun_lsn_2fa_verify_code'] ) ? sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_2fa_verify_code'] ) ) : '';
		$secret = isset( $_POST['rayetun_lsn_2fa_secret_new'] ) ? sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_2fa_secret_new'] ) ) : '';

		if ( '' === $code || '' === $secret ) {
			return;
		}

		if ( Rayetun_LSN_TOTP::verify( $secret, $code ) ) {
			$to_store = class_exists( 'Rayetun_LSN_Crypto' ) ? Rayetun_LSN_Crypto::encrypt( $secret ) : $secret;
			update_user_meta( $user_id, self::META_SECRET, $to_store );
			update_user_meta( $user_id, self::META_ENABLED, '1' );
			$codes = $this->generate_backup_codes( $user_id );
			set_transient( self::NEWCODES_PREFIX . $user_id, $codes, 120 );
		}
	}

	// ── Login-page assets & messaging ─────────────────────────────────────

	/**
	 * Enqueue the verification-page stylesheet (only on our verify action).
	 */
	public function enqueue_login_assets(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rayetun_lsn_action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		if ( 'rayetun_lsn_2fa_verify' !== $rayetun_lsn_action ) {
			return;
		}
		$file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'public/css/2fa-login.css';
		if ( ! file_exists( $file ) ) {
			return;
		}
		wp_enqueue_style(
			'rayetun-lsn-2fa-login',
			RAYETUN_LOGIN_SENTINEL_PLUGIN_URL . 'public/css/2fa-login.css',
			array(),
			(string) filemtime( $file )
		);
	}

	/**
	 * Show a status message on the standard login form after an expired
	 * verification session or too many incorrect codes.
	 *
	 * @param string $message Existing login message HTML.
	 * @return string
	 */
	public function maybe_show_login_message( string $message ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['rayetun_lsn_2fa_error'] ) ) {
			return $message;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$code = sanitize_key( wp_unslash( $_GET['rayetun_lsn_2fa_error'] ) );

		$map = array(
			'expired' => __( 'Your verification session expired. Please sign in again.', 'sentrilog' ),
			'locked'  => __( 'Too many incorrect verification codes. Please sign in again.', 'sentrilog' ),
		);

		if ( isset( $map[ $code ] ) ) {
			$message .= '<div id="login_error">' . esc_html( $map[ $code ] ) . '</div>';
		}

		return $message;
	}

	// ── Discoverability: dashboard nudge + settings pointer ───────────────

	/**
	 * Whether the "set up 2FA" nudge should be shown to the current user.
	 *
	 * @return bool
	 */
	public function should_show_nudge(): bool {
		$user_id = get_current_user_id();
		if ( ! $user_id || ! current_user_can( 'read' ) ) {
			return false;
		}
		if ( $this->is_enabled( $user_id ) ) {
			return false;
		}
		return '1' !== (string) get_user_meta( $user_id, self::META_NUDGE_DISMISSED, true );
	}

	/**
	 * Render a dismissible dashboard card nudging the user to enable 2FA.
	 * Outputs nothing if the user already has 2FA or dismissed the nudge.
	 */
	public function render_dashboard_nudge(): void {
		if ( ! $this->should_show_nudge() ) {
			return;
		}
		$setup   = admin_url( 'profile.php#rayetun-lsn-2fa' );
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=rayetun_lsn_dismiss_2fa_nudge' ), 'rayetun_lsn_2fa_dismiss_nudge' );
		?>
		<div class="lsn-2fa-nudge">
			<div class="lsn-2fa-nudge__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="11" r="1.5"/><line x1="12" y1="12.5" x2="12" y2="15"/></svg>
			</div>
			<div class="lsn-2fa-nudge__text">
				<strong><?php esc_html_e( 'Add two-factor authentication to your account', 'sentrilog' ); ?></strong>
				<span><?php esc_html_e( 'Protect your login with an authenticator app — it takes about a minute to set up.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-2fa-nudge__actions">
				<a class="lsn-2fa-nudge__btn" href="<?php echo esc_url( $setup ); ?>"><?php esc_html_e( 'Set up 2FA', 'sentrilog' ); ?></a>
				<a class="lsn-2fa-nudge__dismiss" href="<?php echo esc_url( $dismiss ); ?>" aria-label="<?php esc_attr_e( 'Dismiss', 'sentrilog' ); ?>" title="<?php esc_attr_e( 'Dismiss', 'sentrilog' ); ?>">&times;</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a Two-Factor Authentication pointer card on the Security settings tab.
	 */
	public function render_security_settings_notice(): void {
		$user_id    = get_current_user_id();
		$is_enabled = $user_id && $this->is_enabled( $user_id );
		$setup      = admin_url( 'profile.php#rayetun-lsn-2fa' );
		?>
		<div class="lsn-sc lsn-sc--blue">
			<div class="lsn-sc__header">
				<div class="lsn-sc__icon">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
				</div>
				<div class="lsn-sc__header-text">
					<h3 class="lsn-sc__title">
						<?php esc_html_e( 'Two-Factor Authentication', 'sentrilog' ); ?>
						<?php if ( $is_enabled ) : ?>
						<span class="lsn-sc__badge lsn-sc__badge--active">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="10" height="10"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Active on your account', 'sentrilog' ); ?>
						</span>
						<?php else : ?>
						<span class="lsn-sc__badge lsn-sc__badge--inactive"><?php esc_html_e( 'Not set up', 'sentrilog' ); ?></span>
						<?php endif; ?>
					</h3>
					<p class="lsn-sc__desc"><?php esc_html_e( 'Add a second step to your login with an authenticator app. Two-factor authentication is configured per user — each account manages its own from the profile screen.', 'sentrilog' ); ?></p>
				</div>
			</div>
			<div class="lsn-sc__body">
				<a href="<?php echo esc_url( $setup ); ?>" class="lsn-btn lsn-btn--ghost" style="white-space:nowrap;">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
					<?php echo $is_enabled ? esc_html__( 'Manage on your profile', 'sentrilog' ) : esc_html__( 'Set up on your profile', 'sentrilog' ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle dismissal of the dashboard 2FA nudge (per user).
	 */
	public function handle_dismiss_nudge(): void {
		check_admin_referer( 'rayetun_lsn_2fa_dismiss_nudge' );
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), self::META_NUDGE_DISMISSED, '1' );
		}
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=login-sentinel' ) );
		exit;
	}
}
