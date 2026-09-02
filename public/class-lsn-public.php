<?php
/**
 * Public-facing hooks — modifies the login form and protects XML-RPC.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Public
 *
 * Injects remaining-attempt hints into login error messages,
 * and protects the XML-RPC endpoint against brute-force.
 */
class Rayetun_LSN_Public {

	/** @var Rayetun_LSN_Public|null */
	private static ?Rayetun_LSN_Public $instance = null;

	/** @var Rayetun_LSN_Settings */
	private Rayetun_LSN_Settings $settings;

	/** @var Rayetun_LSN_Lockout */
	private Rayetun_LSN_Lockout $lockout;

	/**
	 * Singleton accessor.
	 */
	public static function get_instance(): Rayetun_LSN_Public {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — register public hooks.
	 */
	private function __construct() {
		$this->settings = Rayetun_LSN_Settings::get_instance();
		$this->lockout  = Rayetun_LSN_Lockout::get_instance();

		// Append remaining-attempt hint to login error messages.
		add_filter( 'login_errors', array( $this, 'append_attempt_hint' ) );

		// Enqueue a tiny public stylesheet on the login page.
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_login_styles' ) );

		// XML-RPC protection.
		add_filter( 'xmlrpc_enabled', array( $this, 'maybe_disable_xmlrpc' ) );
		add_action( 'xmlrpc_call',    array( $this, 'protect_xmlrpc' ) );
	}

	// -------------------------------------------------------------------------
	// Login form
	// -------------------------------------------------------------------------

	/**
	 * Append a "N attempts remaining" note to the login error text.
	 *
	 * @param string $error Existing error HTML.
	 * @return string Modified error HTML.
	 */
	public function append_attempt_hint( string $error ): string {
		if ( ! $this->settings->show_remaining_attempts() ) {
			return $error;
		}

		$ip = Rayetun_LSN_Helpers::get_client_ip();

		// Don't attempt to determine a username here — we only have the IP.
		// We use '*' as a placeholder to check the overall IP lockout state
		// by looking up the most recent failed-login username for this IP.
		global $wpdb;
		$last_username = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT username FROM {$wpdb->prefix}rayetun_lsn_failed_logins
				WHERE ip_address = %s
				ORDER BY attempt_time DESC
				LIMIT 1",
				sanitize_text_field( $ip )
			)
		);

		if ( ! $last_username ) {
			return $error;
		}

		$active_lockout = $this->lockout->get_active_lockout( $ip, $last_username );
		if ( $active_lockout ) {
			return $error; // Error message already set by the lockout filter.
		}

		$remaining = $this->lockout->get_remaining_attempts( $ip, $last_username );

		if ( $remaining <= 0 ) {
			return $error;
		}

		$hint = sprintf(
			// translators: %d: remaining attempts
			_n(
				'<strong>%d attempt remaining</strong> before your IP is temporarily locked out.',
				'<strong>%d attempts remaining</strong> before your IP is temporarily locked out.',
				$remaining,
				'sentrilog'
			),
			$remaining
		);

		return $error . '<br><span class="lsn-attempt-hint" style="color:#b45309;font-size:12px;">' . wp_kses( $hint, array( 'strong' => array() ) ) . '</span>';
	}

	/**
	 * Enqueue a small stylesheet on wp-login.php.
	 */
	public function enqueue_login_styles(): void {
		wp_enqueue_style(
			'rayetun-lsn-login',
			RAYETUN_LOGIN_SENTINEL_PLUGIN_URL . 'public/css/login.css',
			array(),
			RAYETUN_LOGIN_SENTINEL_VERSION
		);
	}

	// -------------------------------------------------------------------------
	// XML-RPC protection
	// -------------------------------------------------------------------------

	/**
	 * Allow admins to disable XML-RPC entirely via a filter (Pro: setting).
	 *
	 * @param bool $enabled Whether XML-RPC is currently enabled.
	 * @return bool
	 */
	public function maybe_disable_xmlrpc( bool $enabled ): bool {
		/**
		 * Filter: whether to disable XML-RPC entirely.
		 * Pro version exposes this as an admin toggle.
		 * Default: enabled (WordPress default).
		 *
		 * @param bool $disable True to disable XML-RPC.
		 */
		$disable = (bool) apply_filters( 'rayetun_login_sentinel_disable_xmlrpc', false );
		return $disable ? false : $enabled;
	}

	/**
	 * Count XML-RPC authentication failures the same way as regular login failures.
	 * Fired on 'xmlrpc_call' — by this point WordPress has already processed
	 * system.multicall, so we hook into the IXR result to detect failures.
	 *
	 * For brute-force via system.multicall we intercept before the call executes.
	 *
	 * @param string $method The XML-RPC method being called.
	 */
	public function protect_xmlrpc( string $method ): void {
		if ( ! Rayetun_LSN_Helpers::is_xmlrpc_request() ) {
			return;
		}

		$ip = Rayetun_LSN_Helpers::get_client_ip();

		// Block known brute-force multicall pattern.
		if ( 'system.multicall' === $method ) {
			// phpcs:ignore WordPress.Security.NonceVerification
			$raw = file_get_contents( 'php://input' );
			if ( $raw && substr_count( $raw, 'wp.getUsersBlogs' ) > 5 ) {
				// Treat this IP as a lockout candidate with a high attempt count.
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- wp_login_failed is a WordPress core hook, not ours.
				do_action( 'wp_login_failed', '__xmlrpc_multicall__' );
				status_header( 403 );
				die( 'XML-RPC multicall blocked by SentriLog.' );
			}
		}
	}
}
