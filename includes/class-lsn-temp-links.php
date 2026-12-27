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
	const EXPIRES_META   = 'rayetun_lsn_temp_expires';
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

		// Hourly, so a temporary user is removed soon after its link expires.
		// Before 1.3.1 the installer scheduled this daily: move such sites over.
		if ( 'hourly' !== wp_get_schedule( self::CRON_HOOK ) ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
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
		$expires_ts  = time() + $expires_in;
		$expires_at  = gmdate( 'Y-m-d H:i:s', $expires_ts );

		// Keep the expiry on the user too, so cleanup can find and delete the
		// temporary user even if the link row is gone.
		update_user_meta( $user_id, self::EXPIRES_META, $expires_ts );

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

		// The session must not outlive the link's expiry: the temporary user is
		// deleted then, and the auth cookie expires at the same moment.
		$rayetun_lsn_cookie_ttl = max( MINUTE_IN_SECONDS, strtotime( $result->expires_at . ' UTC' ) - time() );
		$rayetun_lsn_cookie_cb  = static function () use ( $rayetun_lsn_cookie_ttl ) {
			return $rayetun_lsn_cookie_ttl;
		};

		// Login sequence — mirrors exactly what wp-login.php does.
		wp_clear_auth_cookie();
		wp_set_current_user( $user_id );
		add_filter( 'auth_cookie_expiration', $rayetun_lsn_cookie_cb, PHP_INT_MAX );
		wp_set_auth_cookie( $user_id, false, is_ssl() );
		remove_filter( 'auth_cookie_expiration', $rayetun_lsn_cookie_cb, PHP_INT_MAX );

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

		if ( (int) $row->use_count > 0 ) {
			return new WP_Error( 'rayetun_lsn_invalid', __( 'This login link is invalid or has already been used.', 'sentrilog' ) );
		}

		if ( strtotime( $row->expires_at . ' UTC' ) < time() ) {
			return new WP_Error( 'rayetun_lsn_expired', __( 'This login link has expired. Please request a new one.', 'sentrilog' ) );
		}

		// Mark the token used (single-use). The row is kept until it expires so
		// the hourly cleanup can delete the temporary user, and so the admin can
		// still see and revoke it. The use_count = 0 condition makes the claim
		// atomic: two simultaneous clicks cannot both log in.
		$rayetun_lsn_claimed = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'UPDATE `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_temp_links' ) . '` SET use_count = use_count + 1 WHERE id = %d AND use_count = 0', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$row->id
			)
		);

		if ( 1 !== (int) $rayetun_lsn_claimed ) {
			return new WP_Error( 'rayetun_lsn_invalid', __( 'This login link is invalid or has already been used.', 'sentrilog' ) );
		}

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

		$this->cleanup_orphaned_temp_users();
	}

	/**
	 * Delete temporary users that no link row points to any more.
	 *
	 * Before 1.3.1 a link row was deleted as soon as the link was used, so the
	 * row-based cleanup above never saw that user again. Users created since
	 * 1.3.1 carry their own expiry and are deleted once it passes. Older ones
	 * have no expiry stored: they are deleted once they are older than the
	 * longest link lifetime (30 days, plus a day of margin).
	 */
	private function cleanup_orphaned_temp_users(): void {
		global $wpdb;

		$rayetun_lsn_users = get_users( array(
			'meta_key'   => self::TEMP_USER_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'fields'     => array( 'ID', 'user_registered' ),
			'number'     => 500,
		) );

		$rayetun_lsn_legacy_cutoff = time() - ( 31 * DAY_IN_SECONDS );

		foreach ( $rayetun_lsn_users as $rayetun_lsn_user ) {
			$rayetun_lsn_uid     = (int) $rayetun_lsn_user->ID;
			$rayetun_lsn_expires = (int) get_user_meta( $rayetun_lsn_uid, self::EXPIRES_META, true );

			if ( $rayetun_lsn_expires > 0 ) {
				$rayetun_lsn_delete = $rayetun_lsn_expires < time();
			} else {
				$rayetun_lsn_has_row = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->prepare(
						'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_temp_links' ) . '` WHERE user_id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
						$rayetun_lsn_uid
					)
				);
				$rayetun_lsn_delete = 0 === $rayetun_lsn_has_row
					&& strtotime( $rayetun_lsn_user->user_registered . ' UTC' ) < $rayetun_lsn_legacy_cutoff;
			}

			if ( $rayetun_lsn_delete ) {
				$this->delete_temp_user( $rayetun_lsn_uid );
			}
		}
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
