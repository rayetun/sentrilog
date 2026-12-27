<?php
/**
 * Security Hardening — Username Enumeration Protection + Idle Session Timeout.
 *
 * USERNAME ENUMERATION PROTECTION
 * ─────────────────────────────────
 * WordPress leaks usernames in three ways by default:
 *
 * 1. Login errors: "The password you entered for the username X is incorrect"
 *    reveals whether the username exists.
 * 2. Author URLs: /author/admin redirects to /?author=1, exposing the slug.
 * 3. REST API: /wp-json/wp/v2/users lists all usernames publicly by default.
 *
 * We neutralise all three without breaking legitimate WordPress functionality.
 *
 * IDLE SESSION TIMEOUT
 * ─────────────────────
 * After X minutes of inactivity, the user is automatically logged out.
 * "Activity" = any admin page load or a periodic JS heartbeat ping.
 * We store the last-activity timestamp in a user meta key and check it
 * on every admin_init. The JS heartbeat keeps the session alive while
 * the browser tab is open and the user is active.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Hardening
 */
class Rayetun_LSN_Hardening {

	/** @var Rayetun_LSN_Hardening|null */
	private static ?Rayetun_LSN_Hardening $instance = null;

	/** User meta key for last activity timestamp. */
	const LAST_ACTIVITY_KEY = 'rayetun_lsn_last_activity';

	/** AJAX action for the JS heartbeat. */
	const HEARTBEAT_ACTION = 'rayetun_lsn_session_heartbeat';

	public static function get_instance(): Rayetun_LSN_Hardening {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// ── Username enumeration protection ──────────────────────────────
		if ( $this->enum_protection_enabled() ) {
			// 1. Normalise login error messages.
			add_filter( 'login_errors',          array( $this, 'normalise_login_errors' ) );

			// 2. Block author URL enumeration.
			add_action( 'template_redirect',     array( $this, 'block_author_enumeration' ) );

			// 3. Restrict REST API user endpoint to authenticated admins.
			add_filter( 'rest_endpoints',        array( $this, 'restrict_rest_users_endpoint' ) );

			// 4. Remove username from REST API responses for non-admins.
			add_filter( 'rest_prepare_user',     array( $this, 'sanitise_rest_user_response' ), 10, 3 );
		}

		// ── Idle session timeout ──────────────────────────────────────────
		if ( $this->session_timeout_enabled() && $this->get_timeout_minutes() > 0 ) {
			// Check the timeout FIRST (priority 1), THEN record this request as
			// activity (priority 2). The other way round, the check always saw
			// "active just now" and the timeout never fired on admin pages.
			// A fresh login starts the clock (wp_login), so it is never timed
			// out by the previous session's last activity.
			add_action( 'admin_init', array( $this, 'check_session_timeout' ), 1 );
			add_action( 'admin_init', array( $this, 'update_last_activity' ), 2 );
			add_action( 'wp_login', array( $this, 'start_activity_clock' ), 10, 2 );

			// Inject JS heartbeat on admin pages.
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_heartbeat' ) );

			// AJAX handler for the heartbeat ping.
			add_action( 'wp_ajax_' . self::HEARTBEAT_ACTION, array( $this, 'handle_heartbeat' ) );

			// Also check on front-end if user is logged in.
			add_action( 'wp_loaded', array( $this, 'check_session_timeout_frontend' ) );
		}
	}

	// ── Settings getters ──────────────────────────────────────────────────

	/** @return bool */
	public function enum_protection_enabled(): bool {
		return (bool) get_option( 'rayetun_lsn_enum_protection', true );
	}

	/** @return bool */
	public function block_author_scan_enabled(): bool {
		return (bool) get_option( 'rayetun_lsn_block_author_scan', true );
	}

	/** @return bool */
	public function restrict_rest_users_enabled(): bool {
		return (bool) get_option( 'rayetun_lsn_restrict_rest_users', true );
	}

	/** @return bool */
	public function session_timeout_enabled(): bool {
		return (bool) get_option( 'rayetun_lsn_session_timeout_enabled', false );
	}

	/** @return int Timeout in minutes. */
	public function get_timeout_minutes(): int {
		return (int) get_option( 'rayetun_lsn_session_timeout_minutes', 30 );
	}

	/** @return bool Apply timeout to administrators too. */
	public function timeout_admins(): bool {
		return (bool) get_option( 'rayetun_lsn_session_timeout_admins', false );
	}

	// ── Enumeration protection ────────────────────────────────────────────

	/**
	 * Replace all login error messages with a single generic message.
	 * This prevents attackers from knowing whether a username exists.
	 *
	 * @return string Generic error message.
	 */
	public function normalise_login_errors(): string {
		return '<strong>' . esc_html__( 'Error:', 'sentrilog' ) . '</strong> '
			. esc_html__( 'Incorrect username or password.', 'sentrilog' );
	}

	/**
	 * Block author URL enumeration.
	 * ?author=1 and /author/username both redirect to home — no username exposed.
	 */
	public function block_author_enumeration(): void {
		if ( ! $this->block_author_scan_enabled() ) {
			return;
		}

		// Skip for logged-in admins — they need author URLs.
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		// Block ?author=N numeric queries.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['author'] ) && ! is_admin() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}

		// Block /author/username/ archive pages.
		if ( is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Restrict the /wp-json/wp/v2/users endpoint to authenticated admins.
	 * Unauthenticated requests get a 401 error instead of a list of usernames.
	 *
	 * @param array $endpoints All registered REST endpoints.
	 * @return array Modified endpoints.
	 */
	public function restrict_rest_users_endpoint( array $endpoints ): array {
		if ( ! $this->restrict_rest_users_enabled() ) {
			return $endpoints;
		}

		// Only restrict if current user is not an admin.
		if ( current_user_can( 'list_users' ) ) {
			return $endpoints;
		}

		// Remove the public users listing endpoint.
		if ( isset( $endpoints['/wp/v2/users'] ) ) {
			unset( $endpoints['/wp/v2/users'] );
		}
		if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
			unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}

		return $endpoints;
	}

	/**
	 * Remove identifying fields from REST API user responses for non-admins.
	 * Even if the endpoint is accessible, strip slug/name/link fields.
	 *
	 * @param WP_REST_Response $response REST response.
	 * @param WP_User          $user     User object.
	 * @param WP_REST_Request  $request  Request.
	 * @return WP_REST_Response
	 */
	public function sanitise_rest_user_response(
		WP_REST_Response $response,
		WP_User $user,
		WP_REST_Request $request
	): WP_REST_Response {
		if ( current_user_can( 'list_users' ) ) {
			return $response;
		}

		$data = $response->get_data();
		unset( $data['slug'], $data['link'], $data['url'] );
		$response->set_data( $data );

		return $response;
	}

	// ── Session timeout ───────────────────────────────────────────────────

	/**
	 * Update the last-activity timestamp for the current user.
	 * Called on every admin_init.
	 */
	public function update_last_activity(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}
		// Background AJAX (e.g. WordPress's own heartbeat, which keeps running
		// in an idle tab) is not activity. Our own heartbeat, sent only while
		// the tab is visible and focused, is handled in handle_heartbeat().
		if ( wp_doing_ajax() ) {
			return;
		}
		update_user_meta( get_current_user_id(), self::LAST_ACTIVITY_KEY, time() );
	}

	/**
	 * Start the idle clock at login.
	 *
	 * @param string  $user_login Username.
	 * @param WP_User $user       User who logged in.
	 */
	public function start_activity_clock( $user_login, $user ): void {
		if ( $user instanceof WP_User ) {
			update_user_meta( $user->ID, self::LAST_ACTIVITY_KEY, time() );
		}
	}

	/**
	 * Check session timeout on admin pages and log out if expired.
	 */
	public function check_session_timeout(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		// Skip for admins if configured to exempt them.
		if ( ! $this->timeout_admins() && current_user_can( 'manage_options' ) ) {
			return;
		}

		$user_id       = get_current_user_id();
		$last_activity = (int) get_user_meta( $user_id, self::LAST_ACTIVITY_KEY, true );
		$timeout_secs  = $this->get_timeout_minutes() * MINUTE_IN_SECONDS;

		// No last-activity recorded — fresh login or first visit. Set now and allow through.
		if ( ! $last_activity ) {
			update_user_meta( $user_id, self::LAST_ACTIVITY_KEY, time() );
			return;
		}

		// Grace period: always allow through within 60 seconds of last activity.
		// Prevents race condition where the login redirect fires the timeout check
		// before update_last_activity() has had a chance to set the timestamp.
		if ( ( time() - $last_activity ) < 60 ) {
			return;
		}

		if ( ( time() - $last_activity ) > $timeout_secs ) {
			// Log the event.
			do_action(
				'rayetun_login_sentinel_event_logged',
				'session_expired',
				$user_id,
				wp_get_current_user()->user_login,
				Rayetun_LSN_Helpers::get_client_ip(),
				array( 'reason' => 'idle_timeout' )
			);

			// Destroy the session.
			wp_logout();

			if ( wp_doing_ajax() ) {
				wp_send_json_error( array( 'code' => 'session_expired' ), 401 );
			}

			// Redirect to login with a message.
			wp_safe_redirect(
				add_query_arg( 'rayetun_lsn_timeout', '1', wp_login_url() )
			);
			exit;
		}
	}

	/**
	 * Front-end session timeout check (for sites with front-end login).
	 */
	public function check_session_timeout_frontend(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ! is_user_logged_in() ) {
			return;
		}
		$this->check_session_timeout();
		// Browsing the site counts as activity too.
		$this->update_last_activity();
	}

	/**
	 * Enqueue the JS heartbeat script on admin pages.
	 * The heartbeat pings every (timeout / 2) minutes to keep the session
	 * alive while the user is actively working. It stops when the tab loses
	 * focus, allowing the timeout to fire naturally for idle users.
	 */
	public function enqueue_heartbeat(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$timeout_ms = $this->get_timeout_minutes() * 60 * 1000;
		$ping_ms    = (int) floor( $timeout_ms / 2 );

		wp_add_inline_script(
			'rayetun-lsn-admin',
			sprintf(
				'( function() {
					var pingInterval = %d;
					var timer;

					function ping() {
						fetch( %s, {
							method: "POST",
							headers: { "Content-Type": "application/x-www-form-urlencoded" },
							body: "action=%s&nonce=" + encodeURIComponent( %s )
						} );
					}

					function startPing() {
						clearInterval( timer );
						timer = setInterval( ping, pingInterval );
					}

					function stopPing() {
						clearInterval( timer );
					}

					// Only ping when tab is visible and focused.
					document.addEventListener( "visibilitychange", function() {
						if ( document.hidden ) { stopPing(); } else { startPing(); }
					} );

					window.addEventListener( "focus", startPing );
					window.addEventListener( "blur",  stopPing );

					// Start immediately.
					startPing();
				} )();',
				$ping_ms,
				wp_json_encode( admin_url( 'admin-ajax.php' ) ),
				self::HEARTBEAT_ACTION,
				wp_json_encode( wp_create_nonce( self::HEARTBEAT_ACTION ) )
			),
			'after'
		);
	}

	/**
	 * AJAX handler for the heartbeat ping.
	 * Validates nonce and updates last-activity timestamp.
	 */
	public function handle_heartbeat(): void {
		check_ajax_referer( self::HEARTBEAT_ACTION, 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'code' => 'not_logged_in' ) );
		}

		update_user_meta( get_current_user_id(), self::LAST_ACTIVITY_KEY, time() );
		wp_send_json_success( array( 'ts' => time() ) );
	}
}
