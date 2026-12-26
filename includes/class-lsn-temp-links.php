<?php
/**
 * Temporary Login Links — Option A.
 * Creates temporary WP users, logs them in instantly via secret token URL.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rayetun_LSN_Temp_Links {

	private static ?Rayetun_LSN_Temp_Links $instance = null;

	const TOKEN_PARAM    = 'rayetun_lsn_tl';
	const TEMP_USER_META = 'rayetun_lsn_is_temp_user';
	const CRON_HOOK      = 'rayetun_login_sentinel_temp_links_cleanup';

	public static function get_instance(): Rayetun_LSN_Temp_Links {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Handle token login IMMEDIATELY — called directly, not via a hook,
		// because this class is loaded inside plugins_loaded:1 so any
		// add_action('plugins_loaded', ...) registered here will never fire.
		// $_GET is fully populated by PHP before any WordPress code runs.
		$this->handle_token_login();

		add_action( 'wp_ajax_rayetun_lsn_generate_temp_link', array( $this, 'ajax_generate' ) );
		add_action( 'wp_ajax_rayetun_lsn_revoke_temp_link',   array( $this, 'ajax_revoke' ) );
		add_action( self::CRON_HOOK,                  array( $this, 'cleanup_expired' ) );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'hourly', self::CRON_HOOK );
		}

		add_action( 'pre_user_query', array( $this, 'hide_temp_users_from_list' ) );
	}

	// ── Temp user creation ────────────────────────────────────────────────

	private function create_temp_user( string $role, string $email = '', string $note = '' ) {

		// Validate role first.
		if ( ! array_key_exists( $role, wp_roles()->roles ) ) {
			return new WP_Error( 'rayetun_lsn_invalid_role', __( 'Invalid role.', 'sentrilog' ) );
		}

		$username     = 'lsn-temp-' . wp_generate_password( 8, false );
		$password     = wp_generate_password( 32, true, true );
		$role_obj     = wp_roles()->roles[ $role ];
		$role_label   = translate_user_role( $role_obj['name'] );
		$display_name = ! empty( $note ) ? 'Temp: ' . $note : 'Temp ' . $role_label;

		// Always use a unique internal email — never the admin's real email.
		// Using the admin's real email causes wp_insert_user to fail if that
		// email already exists in the users table.
		$user_email = $username . '@temp.loginsentinel.local';

		// Suppress ALL new user email notifications before wp_insert_user.
		add_filter( 'wp_send_new_user_notification_to_admin', '__return_false', 999 );
		add_filter( 'wp_send_new_user_notification_to_user',  '__return_false', 999 );
		add_filter( 'send_password_change_email',             '__return_false', 999 );
		add_filter( 'send_email_change_email',                '__return_false', 999 );

		$user_id = wp_insert_user( array(
			'user_login'           => $username,
			'user_pass'            => $password,
			'user_email'           => $user_email,
			'display_name'         => $display_name,
			'role'                 => $role,
			'user_registered'      => current_time( 'mysql' ),
			'show_admin_bar_front' => 'false',
		) );

		// Restore notifications.
		remove_filter( 'wp_send_new_user_notification_to_admin', '__return_false', 999 );
		remove_filter( 'wp_send_new_user_notification_to_user',  '__return_false', 999 );
		remove_filter( 'send_password_change_email',             '__return_false', 999 );
		remove_filter( 'send_email_change_email',                '__return_false', 999 );

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		// Store admin's email separately as meta — for display in Active Links table.
		if ( ! empty( $email ) ) {
			update_user_meta( $user_id, 'rayetun_lsn_temp_contact_email', sanitize_email( $email ) );
		}

		update_user_meta( $user_id, self::TEMP_USER_META, 1 );

		return $user_id;
	}

	private function delete_temp_user( int $user_id ): void {
		if ( ! $user_id ) return;
		if ( ! get_user_meta( $user_id, self::TEMP_USER_META, true ) ) return;
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$admins = get_users( array(
			'role'    => 'administrator',
			'exclude' => array( $user_id ),
			'number'  => 1,
			'orderby' => 'ID',
			'order'   => 'ASC',
			'fields'  => array( 'ID' ),
		) );
		wp_delete_user( $user_id, ! empty( $admins ) ? (int) $admins[0]->ID : null );
	}

	// ── Token generation ──────────────────────────────────────────────────

	private function generate_token( int $user_id, int $expires_in, string $email = '', string $note = '' ): string {
		global $wpdb;

		$plain_token = wp_generate_password( 40, false );
		$token_hash  = hash( 'sha256', $plain_token );
		$expires_at  = gmdate( 'Y-m-d H:i:s', time() + $expires_in );

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'rayetun_lsn_temp_links',
			array(
				'user_id'    => $user_id,
				'token_hash' => $token_hash,
				'single_use' => 1,
				'use_count'  => 0,
				'expires_at' => $expires_at,
				'note'       => substr( sanitize_text_field( $note ), 0, 200 ),
				'email'      => substr( sanitize_email( $email ), 0, 100 ),
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%d', '%s' )
		);

		do_action( 'rayetun_login_sentinel_temp_link_generated', $user_id, $expires_at );

		return add_query_arg( self::TOKEN_PARAM, $plain_token, home_url( '/' ) );
	}

	// ── Token validation & login ──────────────────────────────────────────

	/**
	 * Handle the magic link click.
	 *
	 * The correct sequence (same as wp-login.php uses):
	 * 1. wp_clear_auth_cookie() — clear any existing session
	 * 2. wp_set_current_user()  — set the global current user
	 * 3. wp_set_auth_cookie()   — write the auth cookies to the response
	 * 4. do_action('wp_login')  — fire login hooks
	 * 5. wp_redirect()          — redirect (cookie headers already sent above)
	 */
	public function handle_token_login(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$plain_token = isset( $_GET[ self::TOKEN_PARAM ] )
			? sanitize_text_field( wp_unslash( $_GET[ self::TOKEN_PARAM ] ) )
			: '';
		// phpcs:enable

		if ( empty( $plain_token ) ) {
			return;
		}

		$result = $this->validate_and_consume( $plain_token );

		if ( is_wp_error( $result ) ) {
			wp_die(
				esc_html( $result->get_error_message() ),
				esc_html__( 'Login Link Invalid', 'sentrilog' ),
				array( 'response' => 403 )
			);
		}

		$user_id = (int) $result->user_id;
		$user    = get_userdata( $user_id );

		if ( ! $user ) {
			wp_die(
				esc_html__( 'Temporary user not found. The link may have already been used or expired.', 'sentrilog' ),
				esc_html__( 'Login Link Invalid', 'sentrilog' ),
				array( 'response' => 403 )
			);
		}

		// Login sequence — mirrors exactly what wp-login.php does.
		wp_clear_auth_cookie();
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, false, is_ssl() );

		// Fire the WordPress core login hook, exactly as wp-login.php does, so
		// other plugins treat this as a normal authenticated login.
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		// Log the event.
		do_action(
			'rayetun_login_sentinel_event_logged',
			'temp_link_login',
			$user_id,
			$user->user_login,
			class_exists( 'Rayetun_LSN_Helpers' ) ? Rayetun_LSN_Helpers::get_client_ip() : '',
			array( 'note' => $result->note )
		);

		// Determine redirect destination based on role.
		$roles     = (array) $user->roles;
		$role_slug = $roles[0] ?? 'subscriber';
		$redirect  = ( 'subscriber' === $role_slug ) ? home_url( '/' ) : admin_url();

		nocache_headers();
		wp_redirect( $redirect ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	private function validate_and_consume( string $plain_token ) {
		global $wpdb;

		$token_hash = hash( 'sha256', $plain_token );

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT * FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_temp_links' ) . '` WHERE token_hash = %s LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$token_hash
			)
		);

		if ( ! $row ) {
			return new WP_Error( 'rayetun_lsn_invalid', __( 'This login link is invalid or has already been used.', 'sentrilog' ) );
		}

		if ( strtotime( $row->expires_at ) < time() ) {
			return new WP_Error( 'rayetun_lsn_expired', __( 'This login link has expired. Please request a new one.', 'sentrilog' ) );
		}

		// Delete token immediately — always single-use in Option A.
		$wpdb->delete( $wpdb->prefix . 'rayetun_lsn_temp_links', array( 'id' => $row->id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return $row;
	}

	// ── Data retrieval ────────────────────────────────────────────────────

	public function get_all_links(): array {
		global $wpdb;

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'SELECT tl.*,
			        u.display_name,
			        u.user_email,
			        um_caps.meta_value  AS role_caps,
			        um_email.meta_value AS contact_email
			FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_temp_links' ) . '` tl
			LEFT JOIN `' . esc_sql( $wpdb->users ) . '`    u
			       ON u.ID = tl.user_id
			LEFT JOIN `' . esc_sql( $wpdb->usermeta ) . '` um_caps
			       ON um_caps.user_id  = tl.user_id
			      AND um_caps.meta_key = \'' . esc_sql( $wpdb->prefix . 'capabilities' ) . '\'
			LEFT JOIN `' . esc_sql( $wpdb->usermeta ) . '` um_email
			       ON um_email.user_id  = tl.user_id
			      AND um_email.meta_key = \'rayetun_lsn_temp_contact_email\'
			ORDER BY tl.created_at DESC
			LIMIT 200' // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		) ?: array();
	}

	// ── Revoke ────────────────────────────────────────────────────────────

	public function revoke( int $row_id ): void {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'SELECT user_id FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_temp_links' ) . '` WHERE id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$row_id
		) );
		if ( $row ) {
			$this->delete_temp_user( (int) $row->user_id );
		}
		$wpdb->delete( $wpdb->prefix . 'rayetun_lsn_temp_links', array( 'id' => $row_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// ── Cleanup ───────────────────────────────────────────────────────────

	public function cleanup_expired(): void {
		global $wpdb;
		// expires_at is stored in UTC: compare against a UTC time from PHP, not
		// the database server's local NOW().
		$rayetun_lsn_now = gmdate( 'Y-m-d H:i:s' );
		$expired = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT id, user_id FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_temp_links' ) . '` WHERE expires_at < %s', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$rayetun_lsn_now
			)
		) ?: array();
		foreach ( $expired as $row ) {
			$this->delete_temp_user( (int) $row->user_id );
		}
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'DELETE FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_temp_links' ) . '` WHERE expires_at < %s', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$rayetun_lsn_now
			)
		);
	}

	// ── Hide temp users ───────────────────────────────────────────────────

	public function hide_temp_users_from_list( WP_User_Query $query ): void {
		if ( ! is_admin() ) return;
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'users' !== $screen->id ) return;
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = '1'",
			self::TEMP_USER_META
		) );
		if ( ! empty( $ids ) ) {
			$query->set( 'exclude', array_merge(
				(array) $query->get( 'exclude' ),
				array_map( 'intval', $ids )
			) );
		}
	}

	// ── AJAX ──────────────────────────────────────────────────────────────

	public function ajax_generate(): void {
		check_ajax_referer( 'rayetun_lsn_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'sentrilog' ) ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification
		// Role is base64-encoded by JS to avoid WAF rules that block 'administrator' in POST data.
		$role_raw   = isset( $_POST['role'] ) ? sanitize_text_field( wp_unslash( $_POST['role'] ) ) : '';
		$role       = sanitize_key( base64_decode( $role_raw ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$expires_in = isset( $_POST['expires_in'] ) ? absint( wp_unslash( $_POST['expires_in'] ) )            : DAY_IN_SECONDS;
		$email      = isset( $_POST['email'] )      ? sanitize_email( wp_unslash( $_POST['email'] ) )         : '';
		$note       = isset( $_POST['note'] )       ? sanitize_text_field( wp_unslash( $_POST['note'] ) )     : '';
		// phpcs:enable

		$user_id = $this->create_temp_user( $role, $email, $note );

		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
		}

		$url = $this->generate_token( $user_id, $expires_in, $email, $note );

		wp_send_json_success( array(
			'url'     => $url,
			'message' => __( 'Link generated. Copy it now — it cannot be retrieved later.', 'sentrilog' ),
		) );
	}

	public function ajax_revoke(): void {
		check_ajax_referer( 'rayetun_lsn_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}
		// phpcs:ignore WordPress.Security.NonceVerification
		$this->revoke( absint( $_POST['id'] ?? 0 ) );
		wp_send_json_success( array( 'message' => __( 'Link revoked and temporary user deleted.', 'sentrilog' ) ) );
	}
}
