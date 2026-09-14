<?php
/**
 * Google reCAPTCHA (v2 / v3) integration.
 *
 * Optionally adds a reCAPTCHA challenge to the WordPress login, lost-password
 * and registration forms, then verifies the token server-side with Google's
 * siteverify API before WordPress processes the submission.
 *
 * EXTERNAL SERVICE
 * ────────────────
 * This feature is OFF by default and only does anything once a site owner
 * enters their own Google reCAPTCHA keys. When enabled, the visitor's browser
 * loads Google's reCAPTCHA script, and on submission the plugin sends the
 * reCAPTCHA token and the visitor's IP address to Google's siteverify endpoint.
 * No other data leaves the site, and nothing is sent when reCAPTCHA is disabled.
 * See the plugin readme "External Services" section for the full disclosure.
 *
 * When the Pro add-on is active, its reCAPTCHA takes over and this class is not
 * loaded.
 *
 * @package LoginSentinel
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Recaptcha
 */
class Rayetun_LSN_Recaptcha {

	/** @var Rayetun_LSN_Recaptcha|null */
	private static ?Rayetun_LSN_Recaptcha $instance = null;

	/** Google siteverify endpoint. */
	const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

	/** Script URL for v2. */
	const SCRIPT_V2 = 'https://www.google.com/recaptcha/api.js';

	/** Script URL for v3 (site key substituted in). */
	const SCRIPT_V3 = 'https://www.google.com/recaptcha/api.js?render=%s';

	/**
	 * Singleton accessor.
	 */
	public static function get_instance(): Rayetun_LSN_Recaptcha {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — register hooks.
	 */
	private function __construct() {
		// Settings tab is always available so keys can be configured.
		add_filter( 'rayetun_login_sentinel_settings_tabs', array( $this, 'add_settings_tab' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_settings_assets' ) );

		// Frontend protection only runs once keys are saved.
		if ( ! $this->is_configured() ) {
			return;
		}

		if ( $this->protect_login() ) {
			add_action( 'login_form', array( $this, 'render_widget' ) );
			add_action( 'login_enqueue_scripts', array( $this, 'enqueue_script' ) );
			// Priority 0 — before the free plugin's lockout check (priority 1).
			add_filter( 'authenticate', array( $this, 'verify_on_login' ), 0, 1 );
		}

		if ( $this->protect_lost_password() ) {
			add_action( 'lostpassword_form', array( $this, 'render_widget' ) );
			if ( ! $this->protect_login() ) {
				add_action( 'login_enqueue_scripts', array( $this, 'enqueue_script' ) );
			}
			add_action( 'lostpassword_post', array( $this, 'verify_on_lostpassword' ), 10, 1 );
		}

		if ( $this->protect_register() ) {
			add_action( 'register_form', array( $this, 'render_widget' ) );
			if ( ! $this->protect_login() && ! $this->protect_lost_password() ) {
				add_action( 'login_enqueue_scripts', array( $this, 'enqueue_script' ) );
			}
			add_filter( 'registration_errors', array( $this, 'verify_on_register' ), 10, 1 );
		}
	}

	// ── Settings getters ──────────────────────────────────────────────────

	/** Whether both keys are saved. */
	public function is_configured(): bool {
		return '' !== $this->get_site_key() && '' !== $this->get_secret_key();
	}

	/** @return string 'v2'|'v3' */
	public function get_version(): string {
		return 'v2' === get_option( 'rayetun_lsn_recaptcha_version', 'v3' ) ? 'v2' : 'v3';
	}

	/** @return string */
	public function get_site_key(): string {
		return (string) get_option( 'rayetun_lsn_recaptcha_site_key', '' );
	}

	/** @return string */
	public function get_secret_key(): string {
		return (string) get_option( 'rayetun_lsn_recaptcha_secret_key', '' );
	}

	/** @return float Score threshold for v3 (0.1–1.0). */
	public function get_threshold(): float {
		return (float) get_option( 'rayetun_lsn_recaptcha_threshold', '0.5' );
	}

	/** @return bool */
	public function protect_login(): bool {
		return (bool) get_option( 'rayetun_lsn_recaptcha_login', true );
	}

	/** @return bool */
	public function protect_lost_password(): bool {
		return (bool) get_option( 'rayetun_lsn_recaptcha_lostpassword', true );
	}

	/** @return bool */
	public function protect_register(): bool {
		return (bool) get_option( 'rayetun_lsn_recaptcha_register', false );
	}

	// ── Settings tab registration ─────────────────────────────────────────

	/**
	 * Add the reCAPTCHA tab to the Settings page.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array
	 */
	public function add_settings_tab( array $tabs ): array {
		$recaptcha = array(
			'label' => __( 'reCAPTCHA', 'sentrilog' ),
			'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
		);

		// Insert right after the Security tab (before Logging); append as a fallback.
		$ordered  = array();
		$inserted = false;
		foreach ( $tabs as $slug => $data ) {
			$ordered[ $slug ] = $data;
			if ( 'security' === $slug ) {
				$ordered['recaptcha'] = $recaptcha;
				$inserted             = true;
			}
		}
		if ( ! $inserted ) {
			$ordered['recaptcha'] = $recaptcha;
		}
		return $ordered;
	}

	/**
	 * Enqueue the settings-tab helper script (version toggle + threshold sync).
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_settings_assets( string $hook ): void {
		if ( ! str_contains( $hook, 'login-sentinel-settings' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'recaptcha' !== $tab ) {
			return;
		}
		$file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/js/recaptcha-settings.js';
		if ( ! file_exists( $file ) ) {
			return;
		}
		wp_enqueue_script(
			'rayetun-lsn-recaptcha-settings',
			RAYETUN_LOGIN_SENTINEL_PLUGIN_URL . 'admin/js/recaptcha-settings.js',
			array(),
			(string) filemtime( $file ),
			true
		);
	}

	// ── Frontend ──────────────────────────────────────────────────────────

	/**
	 * Enqueue the reCAPTCHA script on the login page.
	 */
	public function enqueue_script(): void {
		$site_key = $this->get_site_key();

		if ( 'v3' === $this->get_version() ) {
			$src = sprintf( self::SCRIPT_V3, rawurlencode( $site_key ) );
			// External script from Google; version is intentionally omitted.
			wp_enqueue_script( 'rayetun-lsn-recaptcha', $src, array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
			// Execute reCAPTCHA v3 on submit and attach the token, then submit.
			wp_add_inline_script(
				'rayetun-lsn-recaptcha',
				sprintf(
					'document.addEventListener("DOMContentLoaded",function(){
						var form=document.getElementById("loginform")||document.getElementById("lostpasswordform")||document.getElementById("registerform");
						if(!form){return;}
						form.addEventListener("submit",function(e){
							var f=this;
							if(f.getAttribute("data-lsn-rc")==="1"){return;}
							e.preventDefault();
							grecaptcha.ready(function(){
								grecaptcha.execute(%s,{action:"login"}).then(function(token){
									var inp=f.querySelector(".lsn-recaptcha-token");
									if(inp){inp.value=token;}
									f.setAttribute("data-lsn-rc","1");
									f.submit();
								});
							});
						});
					});',
					wp_json_encode( $site_key )
				)
			);
		} else {
			// External script from Google.
			wp_enqueue_script( 'rayetun-lsn-recaptcha', self::SCRIPT_V2, array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		}

		// Minimal login-page styling, attached to core's login stylesheet.
		wp_add_inline_style(
			'login',
			'.lsn-recaptcha-wrap{margin:16px 0;}.lsn-recaptcha-wrap .g-recaptcha{display:flex;justify-content:center;}'
		);
	}

	/**
	 * Render the reCAPTCHA widget inside a login/lost-password/register form.
	 */
	public function render_widget(): void {
		$version = $this->get_version();

		echo '<div class="lsn-recaptcha-wrap">';
		if ( 'v3' === $version ) {
			echo '<input type="hidden" name="rayetun_lsn_recaptcha_token" class="lsn-recaptcha-token" value="">';
			echo '<input type="hidden" name="rayetun_lsn_recaptcha_version" value="v3">';
		} else {
			echo '<div class="g-recaptcha" data-sitekey="' . esc_attr( $this->get_site_key() ) . '"></div>';
			echo '<input type="hidden" name="rayetun_lsn_recaptcha_version" value="v2">';
		}
		echo '</div>';
	}

	// ── Backend verification ──────────────────────────────────────────────

	/**
	 * Verify reCAPTCHA on the 'authenticate' filter, before credentials are checked.
	 *
	 * @param WP_User|WP_Error|null $user Current auth result.
	 * @return WP_User|WP_Error|null
	 */
	public function verify_on_login( $user ) {
		if ( is_wp_error( $user ) ) {
			return $user;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( 'POST' !== $method ) {
			return $user;
		}

		if ( ( defined( 'WP_CLI' ) && WP_CLI )
			|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $user;
		}

		$error = $this->verify_token();
		if ( is_wp_error( $error ) ) {
			// Show the reCAPTCHA-specific message even when username-enumeration
			// protection would otherwise genericise every login error. A reCAPTCHA
			// prompt reveals nothing about which accounts exist, so this is safe.
			$rayetun_lsn_rc_msg = $error->get_error_message();
			add_filter(
				'login_errors',
				static function () use ( $rayetun_lsn_rc_msg ) {
					return $rayetun_lsn_rc_msg;
				},
				100
			);
			return $error;
		}
		return $user;
	}

	/**
	 * Verify reCAPTCHA on the lost-password form.
	 *
	 * @param WP_Error $errors Existing errors.
	 */
	public function verify_on_lostpassword( WP_Error $errors ): void {
		$error = $this->verify_token();
		if ( is_wp_error( $error ) ) {
			$errors->add( $error->get_error_code(), $error->get_error_message() );
		}
	}

	/**
	 * Verify reCAPTCHA on the registration form.
	 *
	 * @param WP_Error $errors Existing registration errors.
	 * @return WP_Error
	 */
	public function verify_on_register( WP_Error $errors ): WP_Error {
		$error = $this->verify_token();
		if ( is_wp_error( $error ) ) {
			$errors->add( $error->get_error_code(), $error->get_error_message() );
		}
		return $errors;
	}

	/**
	 * Send the submitted token to Google's siteverify API.
	 *
	 * @return WP_Error|null Null on success, WP_Error on failure.
	 */
	private function verify_token(): ?WP_Error {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$version = isset( $_POST['rayetun_lsn_recaptcha_version'] )
			? sanitize_key( wp_unslash( $_POST['rayetun_lsn_recaptcha_version'] ) )
			: $this->get_version();

		if ( 'v2' === $version ) {
			$token = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '';
		} else {
			$token = isset( $_POST['rayetun_lsn_recaptcha_token'] ) ? sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_recaptcha_token'] ) ) : '';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( '' === $token ) {
			return new WP_Error(
				'rayetun_login_sentinel_recaptcha_missing',
				__( '<strong>Error:</strong> Please complete the reCAPTCHA verification and try again.', 'sentrilog' )
			);
		}

		$response = wp_remote_post(
			self::VERIFY_URL,
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => $this->get_secret_key(),
					'response' => $token,
					'remoteip' => Rayetun_LSN_Helpers::get_client_ip(),
				),
			)
		);

		// Network error — fail open so a Google outage can't lock everyone out.
		if ( is_wp_error( $response ) ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['success'] ) ) {
			return new WP_Error(
				'rayetun_login_sentinel_recaptcha_failed',
				__( '<strong>Error:</strong> reCAPTCHA verification failed. Please try again.', 'sentrilog' )
			);
		}

		if ( 'v3' === $version && isset( $body['score'] ) && (float) $body['score'] < $this->get_threshold() ) {
			return new WP_Error(
				'rayetun_login_sentinel_recaptcha_score',
				__( '<strong>Error:</strong> Your request was flagged as suspicious. Please try again.', 'sentrilog' )
			);
		}

		return null;
	}
}
