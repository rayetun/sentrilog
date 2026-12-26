<?php
/**
 * Activity log — writes and retrieves authentication events.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Activity_Log
 *
 * Hooks into WordPress authentication actions to record login
 * successes, failures, logouts, lockouts, and password events.
 */
class Rayetun_LSN_Activity_Log {

	/** @var Rayetun_LSN_Activity_Log|null */
	private static ?Rayetun_LSN_Activity_Log $instance = null;

	/** @var Rayetun_LSN_Settings */
	private Rayetun_LSN_Settings $settings;

	/**
	 * Get singleton instance.
	 */
	public static function get_instance(): Rayetun_LSN_Activity_Log {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — bind hooks.
	 */
	private function __construct() {
		$this->settings = Rayetun_LSN_Settings::get_instance();

		add_action( 'wp_login',            array( $this, 'on_login_success' ), 10, 2 );
		add_action( 'wp_login_failed',     array( $this, 'on_login_failed' ), 10, 1 );
		add_action( 'wp_logout',           array( $this, 'on_logout' ), 10, 1 );
		add_action( 'retrieve_password',   array( $this, 'on_password_reset_request' ) );
		add_action( 'password_reset',      array( $this, 'on_password_changed' ), 10, 2 );

		// Cron cleanup.
		add_action( 'rayetun_login_sentinel_cleanup_old_logs', array( $this, 'cleanup_old_logs' ) );
	}

	// -------------------------------------------------------------------------
	// WordPress hook callbacks
	// -------------------------------------------------------------------------

	/**
	 * Record a successful login.
	 *
	 * @param string  $user_login Username.
	 * @param WP_User $user       User object.
	 */
	public function on_login_success( string $user_login, WP_User $user ): void {
		if ( ! $this->settings->log_logins() ) {
			return;
		}
		$this->log_event(
			'login_success',
			$user->ID,
			$user_login,
			array( 'roles' => $user->roles )
		);
	}

	/**
	 * Record a failed login attempt.
	 *
	 * @param string $username The attempted username.
	 */
	public function on_login_failed( string $username ): void {
		if ( ! $this->settings->log_failures() ) {
			return;
		}
		$user_id = 0;
		$user    = get_user_by( 'login', $username );
		if ( $user instanceof WP_User ) {
			$user_id = $user->ID;
		}
		$this->log_event( 'login_failed', $user_id, $username );
	}

	/**
	 * Record a logout.
	 *
	 * @param int $user_id User ID being logged out.
	 */
	public function on_logout( int $user_id ): void {
		if ( ! $this->settings->log_logouts() ) {
			return;
		}
		$user       = get_user_by( 'id', $user_id );
		$user_login = $user instanceof WP_User ? $user->user_login : '';
		$this->log_event( 'logout', $user_id, $user_login );
	}

	/**
	 * Record a password reset request.
	 *
	 * @param string $user_login Username requesting the reset.
	 */
	public function on_password_reset_request( string $user_login ): void {
		if ( ! $this->settings->log_password_resets() ) {
			return;
		}
		$user    = get_user_by( 'login', $user_login );
		$user_id = $user instanceof WP_User ? $user->ID : 0;
		$this->log_event( 'password_reset', $user_id, $user_login );
	}

	/**
	 * Record a completed password change.
	 *
	 * @param WP_User $user     User whose password changed.
	 * @param string  $new_pass New password (not logged — only the event is).
	 */
	public function on_password_changed( WP_User $user, string $new_pass ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( ! $this->settings->log_password_resets() ) {
			return;
		}
		$this->log_event( 'password_changed', $user->ID, $user->user_login );
	}

	// -------------------------------------------------------------------------
	// Core logging method
	// -------------------------------------------------------------------------

	/**
	 * Insert an event record into the activity log table.
	 *
	 * @param string $event_type Slug identifying the event.
	 * @param int    $user_id    WordPress user ID (0 for guests).
	 * @param string $username   Username attempted or acting.
	 * @param array  $extra_data Arbitrary serialisable extra context.
	 */
	public function log_event(
		string $event_type,
		int $user_id,
		string $username,
		array $extra_data = array()
	): void {
		global $wpdb;

		$ip = Rayetun_LSN_Helpers::get_client_ip();

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'rayetun_lsn_activity_log',
			array(
				'event_type'  => sanitize_key( $event_type ),
				'user_id'     => absint( $user_id ),
				'username'    => sanitize_user( $username, true ),
				'ip_address'  => sanitize_text_field( $ip ),
				'user_agent'  => Rayetun_LSN_Helpers::get_user_agent(),
				'country_code'=> '',  // populated by Pro geo-lookup
				'city'        => '',  // populated by Pro geo-lookup
				'event_time'  => current_time( 'mysql', true ), // UTC
				'extra_data'  => wp_json_encode( $extra_data ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		/**
		 * Fires after an activity log entry has been written.
		 *
		 * @param string $event_type  Event slug.
		 * @param int    $user_id     User ID.
		 * @param string $username    Username.
		 * @param string $ip          Client IP.
		 * @param array  $extra_data  Extra context.
		 */
		do_action( 'rayetun_login_sentinel_event_logged', $event_type, $user_id, $username, $ip, $extra_data );
	}

	// -------------------------------------------------------------------------
	// Query methods
	// -------------------------------------------------------------------------

	/**
	 * Retrieve paginated activity log entries.
	 *
	 * @param array $args {
	 *     @type int    $per_page   Rows per page (default 20).
	 *     @type int    $page       1-based page number.
	 *     @type string $event_type Filter by event type slug, or '' for all.
	 *     @type string $username   Filter by username.
	 *     @type string $ip         Filter by IP.
	 *     @type string $date_from  MySQL date (Y-m-d), inclusive.
	 *     @type string $date_to    MySQL date (Y-m-d), inclusive.
	 * }
	 * @return array{ items: array, total: int }
	 */
	public function get_logs( array $args = array() ): array {
		global $wpdb;

		$defaults = array(
			'per_page'   => 20,
			'page'       => 1,
			'event_type' => '',
			'username'   => '',
			'ip'         => '',
			'date_from'  => '',
			'date_to'    => '',
		);
		$args     = wp_parse_args( $args, $defaults );
		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

		// Build WHERE conditions using wpdb->prepare() per clause.
		// Each condition is prepared individually so no variable ever
		// enters a query string unprepared.
		$conditions = array();

		if ( ! empty( $args['event_type'] ) ) {
			$conditions[] = $wpdb->prepare( 'event_type = %s', sanitize_key( $args['event_type'] ) );
		}
		if ( ! empty( $args['username'] ) ) {
			$conditions[] = $wpdb->prepare( 'username = %s', sanitize_user( $args['username'], true ) );
		}
		if ( ! empty( $args['ip'] ) ) {
			$conditions[] = $wpdb->prepare( 'ip_address = %s', sanitize_text_field( $args['ip'] ) );
		}
		if ( ! empty( $args['date_from'] ) ) {
			$conditions[] = $wpdb->prepare( 'event_time >= %s', sanitize_text_field( $args['date_from'] ) . ' 00:00:00' );
		}
		if ( ! empty( $args['date_to'] ) ) {
			$conditions[] = $wpdb->prepare( 'event_time <= %s', sanitize_text_field( $args['date_to'] ) . ' 23:59:59' );
		}

		$where = empty( $conditions ) ? '' : 'WHERE ' . implode( ' AND ', $conditions );

		// Total count — table name comes from $wpdb->prefix which is trusted,
		// wrapped in esc_sql() for the sniffer, and the WHERE is pre-prepared above.
		$total = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
				'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_activity_log' ) . '` ' . $where // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			)
		);

		// Paginated items.
		$items = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				'SELECT * FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_activity_log' ) . '` ' . $where . ' ORDER BY event_time DESC LIMIT %d OFFSET %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$per_page,
				$offset
			)
		);

		return compact( 'items', 'total' );
	}

	/**
	 * Count events by type within a given period.
	 *
	 * @param string $event_type Event slug.
	 * @param int    $hours      Look-back window in hours.
	 * @return int
	 */
	public function count_events_in_period( string $event_type, int $hours = 24 ): int {
		global $wpdb;

		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}rayetun_lsn_activity_log
				WHERE event_type = %s
				AND event_time >= %s",
				sanitize_key( $event_type ),
				gmdate( 'Y-m-d H:i:s', time() - ( $hours * HOUR_IN_SECONDS ) )
			)
		);
	}

	/**
	 * Get a summary of the last N days of logins vs failures.
	 *
	 * @param int $days Number of days to summarise.
	 * @return array[] Array of { date, logins, failures }.
	 */
	public function get_daily_summary( int $days = 7 ): array {
		global $wpdb;

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT
					DATE(event_time) AS date,
					SUM( CASE WHEN event_type = 'login_success' THEN 1 ELSE 0 END ) AS logins,
					SUM( CASE WHEN event_type = 'login_failed'  THEN 1 ELSE 0 END ) AS failures,
					SUM( CASE WHEN event_type = 'lockout'       THEN 1 ELSE 0 END ) AS lockouts
				FROM {$wpdb->prefix}rayetun_lsn_activity_log
				WHERE event_time >= %s
				GROUP BY DATE(event_time)
				ORDER BY DATE(event_time) ASC",
				gmdate( 'Y-m-d', strtotime( "-{$days} days" ) )
			),
			ARRAY_A
		);
	}

	// -------------------------------------------------------------------------
	// Maintenance
	// -------------------------------------------------------------------------

	/**
	 * Delete log entries older than the configured retention period.
	 * Called by WP-Cron daily.
	 */
	public function cleanup_old_logs(): void {
		global $wpdb;

		$days = $this->settings->get_log_retention_days();

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}rayetun_lsn_activity_log
				WHERE event_time < %s",
				gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) )
			)
		);
	}
}
