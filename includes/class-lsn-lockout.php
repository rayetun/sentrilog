<?php
/**
 * Login lockout engine.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Lockout
 *
 * Counts failed login attempts per IP+username pair,
 * triggers lockouts, and blocks further attempts while
 * a lockout is active.
 */
class Rayetun_LSN_Lockout {

	/** @var Rayetun_LSN_Lockout|null */
	private static ?Rayetun_LSN_Lockout $instance = null;

	/** @var Rayetun_LSN_Settings */
	private Rayetun_LSN_Settings $settings;

	/** @var Rayetun_LSN_Activity_Log */
	private Rayetun_LSN_Activity_Log $activity_log;

	/** @var Rayetun_LSN_Notifications */
	private Rayetun_LSN_Notifications $notifications;

	/**
	 * Singleton accessor.
	 */
	public static function get_instance(): Rayetun_LSN_Lockout {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings      = Rayetun_LSN_Settings::get_instance();
		$this->activity_log  = Rayetun_LSN_Activity_Log::get_instance();
		$this->notifications = Rayetun_LSN_Notifications::get_instance();

		// Intercept authentication before WordPress processes credentials.
		add_filter( 'authenticate',       array( $this, 'check_lockout_before_auth' ), 1, 2 );
		// Count failures after WordPress processes the attempt.
		add_action( 'wp_login_failed',    array( $this, 'record_failed_attempt' ) );
		// Cron: clean expired lockout rows.
		add_action( 'rayetun_login_sentinel_cleanup_expired_lockouts', array( $this, 'cleanup_expired_lockouts' ) );
	}

	// -------------------------------------------------------------------------
	// Core lockout logic
	// -------------------------------------------------------------------------

	/**
	 * Hook on 'authenticate' — if the IP is locked out, return a WP_Error
	 * immediately so WordPress never attempts credential verification.
	 *
	 * @param WP_User|WP_Error|null $user     Result so far.
	 * @param string                $username Submitted username.
	 * @return WP_User|WP_Error|null
	 */
	public function check_lockout_before_auth( $user, string $username ) {
		// Don't block if already a WP_Error from another filter.
		if ( is_wp_error( $user ) ) {
			return $user;
		}

		$ip = Rayetun_LSN_Helpers::get_client_ip();

		/**
		 * Allow Pro IP allowlist to bypass lockout checks entirely.
		 *
		 * @param bool   $should_check Whether to check for a lockout.
		 * @param string $ip           Client IP address.
		 * @param string $username     Submitted username.
		 */
		$should_check = apply_filters( 'rayetun_login_sentinel_should_lockout', true, $ip, $username );
		if ( ! $should_check ) {
			return $user;
		}

		$lockout = $this->get_active_lockout( $ip, $username );

		if ( null === $lockout ) {
			return $user;
		}

		// Permanent lockout (Pro: blocklist).
		if ( (bool) $lockout->is_permanent ) {
			return new WP_Error(
				'rayetun_lsn_lockout_permanent',
				__( '<strong>Access Denied</strong>: Your IP address has been permanently blocked.', 'sentrilog' )
			);
		}

		$lockout_until = strtotime( $lockout->lockout_until );
		$now           = time();

		if ( $lockout_until > $now ) {
			$remaining_seconds = $lockout_until - $now;
			$remaining_min     = (int) ceil( $remaining_seconds / 60 );

			$message = sprintf(
				// translators: %s is the human-readable lockout duration, e.g. "30 minutes" or "2 hours".
				__( '<strong>Too many failed login attempts.</strong> Please try again in %s.', 'sentrilog' ),
				Rayetun_LSN_Helpers::minutes_to_human( $remaining_min )
			);

			if ( $this->settings->show_lockout_timer() ) {
				// translators: %s is the lockout expiry date and time, e.g. "2026-04-15 08:30:00".
				$message .= '<br><small>' . sprintf(
				// translators: %s is the lockout expiry date and time, e.g. "2026-04-15 08:30:00".
					__( 'Lockout expires at: %s', 'sentrilog' ),
					esc_html( Rayetun_LSN_Helpers::format_datetime( $lockout->lockout_until ) )
				) . '</small>';
			}

			return new WP_Error( 'rayetun_lsn_lockout_active', $message );
		}

		// Lockout has expired in the DB but row not yet cleaned — allow through.
		$this->clear_lockout( $ip, $username );
		return $user;
	}

	/**
	 * Called on 'wp_login_failed' — record the attempt and trigger a lockout
	 * if the threshold is reached.
	 *
	 * @param string $username Attempted username.
	 */
	public function record_failed_attempt( string $username ): void {
		global $wpdb;

		$ip     = Rayetun_LSN_Helpers::get_client_ip();
		$window = $this->settings->get_attempt_window();  // minutes
		$max    = $this->settings->get_max_attempts();

		// Insert a raw failed-login record.
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'rayetun_lsn_failed_logins',
			array(
				'ip_address'   => sanitize_text_field( $ip ),
				'username'     => sanitize_user( $username, true ),
				'attempt_time' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s' )
		);

		// Count attempts within the rolling window.
		$window_start   = gmdate( 'Y-m-d H:i:s', time() - ( $window * MINUTE_IN_SECONDS ) );
		$attempt_count  = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}rayetun_lsn_failed_logins
				WHERE ip_address = %s
				AND username     = %s
				AND attempt_time >= %s",
				$ip,
				sanitize_user( $username, true ),
				$window_start
			)
		);

		// Send alert email after configured number of failures.
		$notify_after = $this->settings->get_notify_after();
		if ( $attempt_count === $notify_after ) {
			$this->notifications->send_failed_login_alert( $username, $ip, $attempt_count );
		}

		// Trigger lockout if threshold hit.
		if ( $attempt_count >= $max ) {
			$this->trigger_lockout( $ip, $username, $attempt_count );
		}
	}

	/**
	 * Create or renew a lockout record for a given IP+username.
	 *
	 * Checks how many previous lockouts have occurred to escalate to
	 * the extended duration if the threshold is met.
	 *
	 * @param string $ip            Client IP address.
	 * @param string $username      Username being locked out.
	 * @param int    $attempt_count Current attempt count.
	 */
	private function trigger_lockout( string $ip, string $username, int $attempt_count ): void {
		global $wpdb;

		$base_duration     = $this->settings->get_lockout_duration();
		$extended_duration = $this->settings->get_extended_lockout();
		$ext_threshold     = $this->settings->get_extended_threshold();

		// Retrieve existing lockout record to check repeat count.
		$existing = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}rayetun_lsn_lockouts
				WHERE ip_address = %s AND username = %s",
				$ip,
				sanitize_user( $username, true )
			)
		);

		$lockout_count    = $existing ? (int) $existing->attempt_count : 0;
		$new_lockout_count = $lockout_count + $attempt_count;
		$duration          = ( $new_lockout_count >= ( $ext_threshold * $this->settings->get_max_attempts() ) )
			? $extended_duration
			: $base_duration;

		$lockout_until = gmdate( 'Y-m-d H:i:s', time() + ( $duration * MINUTE_IN_SECONDS ) );

		if ( $existing ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prefix . 'rayetun_lsn_lockouts',
				array(
					'attempt_count' => $new_lockout_count,
					'lockout_until' => $lockout_until,
					'last_attempt'  => current_time( 'mysql', true ),
				),
				array( 'ip_address' => $ip, 'username' => sanitize_user( $username, true ) ),
				array( '%d', '%s', '%s' ),
				array( '%s', '%s' )
			);
		} else {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prefix . 'rayetun_lsn_lockouts',
				array(
					'ip_address'    => sanitize_text_field( $ip ),
					'username'      => sanitize_user( $username, true ),
					'attempt_count' => $attempt_count,
					'lockout_until' => $lockout_until,
					'last_attempt'  => current_time( 'mysql', true ),
					'is_permanent'  => 0,
				),
				array( '%s', '%s', '%d', '%s', '%s', '%d' )
			);
		}

		// Log the lockout event.
		if ( $this->settings->log_lockouts() ) {
			$this->activity_log->log_event(
				'lockout',
				0,
				$username,
				array(
					'duration_minutes' => $duration,
					'attempt_count'    => $attempt_count,
				)
			);
		}

		// Send lockout alert email.
		if ( $this->settings->alert_on_lockout() ) {
			$this->notifications->send_lockout_alert( $username, $ip, $duration );
		}

		/**
		 * Fires when an IP is locked out.
		 *
		 * @param string $ip            IP address.
		 * @param string $username      Username.
		 * @param int    $duration      Lockout duration in minutes.
		 * @param int    $attempt_count Attempt count triggering the lockout.
		 */
		do_action( 'rayetun_login_sentinel_lockout_triggered', $ip, $username, $duration, $attempt_count );
	}

	// -------------------------------------------------------------------------
	// Query helpers
	// -------------------------------------------------------------------------

	/**
	 * Retrieve an active lockout record for an IP+username pair.
	 *
	 * Returns null if no active lockout exists.
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Username.
	 * @return object|null
	 */
	public function get_active_lockout( string $ip, string $username ): ?object {
		global $wpdb;

		return $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}rayetun_lsn_lockouts
				WHERE ip_address = %s
				AND   username   = %s
				AND   ( is_permanent = 1 OR lockout_until > %s )",
				sanitize_text_field( $ip ),
				sanitize_user( $username, true ),
				current_time( 'mysql', true )
			)
		);
	}

	/**
	 * How many failed attempts remain before a lockout?
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Username.
	 * @return int Remaining attempts (0 means already locked out).
	 */
	public function get_remaining_attempts( string $ip, string $username ): int {
		global $wpdb;

		$max    = $this->settings->get_max_attempts();
		$window = $this->settings->get_attempt_window();
		$since  = gmdate( 'Y-m-d H:i:s', time() - ( $window * MINUTE_IN_SECONDS ) );

		$count = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}rayetun_lsn_failed_logins
				WHERE ip_address = %s
				AND   username   = %s
				AND   attempt_time >= %s",
				sanitize_text_field( $ip ),
				sanitize_user( $username, true ),
				$since
			)
		);

		return max( 0, $max - $count );
	}

	/**
	 * Get paginated lockout records for the admin table.
	 *
	 * @param int $per_page Rows per page.
	 * @param int $page     1-based page number.
	 * @return array{ items: object[], total: int }
	 */
	public function get_lockouts( int $per_page = 20, int $page = 1 ): array {
		global $wpdb;

		$offset         = ( max( 1, $page ) - 1 ) * $per_page;
		$lockouts_table = esc_sql( $wpdb->prefix . 'rayetun_lsn_lockouts' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$total = (int) $wpdb->get_var(
			// Table name is built from a trusted prefix — not user input.
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT COUNT(*) FROM `{$lockouts_table}`"
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$items = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT * FROM `{$lockouts_table}` ORDER BY last_attempt DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			)
		);

		return compact( 'items', 'total' );
	}

	/**
	 * Get lockouts that are in force right now (permanent, or not yet expired),
	 * newest first. lockout_until is stored in UTC, so compare against a UTC
	 * timestamp from PHP rather than the database server's local NOW().
	 *
	 * @param int $limit Maximum rows.
	 * @return object[]
	 */
	public function get_active_lockouts( int $limit = 5 ): array {
		global $wpdb;

		$lockouts_table = esc_sql( $wpdb->prefix . 'rayetun_lsn_lockouts' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$items = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT * FROM `{$lockouts_table}` WHERE is_permanent = 1 OR lockout_until > %s ORDER BY last_attempt DESC LIMIT %d",
				gmdate( 'Y-m-d H:i:s' ),
				max( 1, $limit )
			)
		);

		return $items ?: array();
	}

	// -------------------------------------------------------------------------
	// Admin actions
	// -------------------------------------------------------------------------

	/**
	 * Clear a lockout record for an IP+username.
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Username.
	 */
	public function clear_lockout( string $ip, string $username ): void {
		global $wpdb;

		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'rayetun_lsn_lockouts',
			array(
				'ip_address' => sanitize_text_field( $ip ),
				'username'   => sanitize_user( $username, true ),
			),
			array( '%s', '%s' )
		);

		// Also purge the attempt counter records for this pair.
		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'rayetun_lsn_failed_logins',
			array(
				'ip_address' => sanitize_text_field( $ip ),
				'username'   => sanitize_user( $username, true ),
			),
			array( '%s', '%s' )
		);

		$this->activity_log->log_event( 'lockout_cleared', 0, $username, array( 'ip' => $ip ) );
	}

	/**
	 * Delete all lockout and failed-login records.
	 * Used via the admin "Clear All Lockouts" action.
	 */
	public function clear_all_lockouts(): void {
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}rayetun_lsn_lockouts" );      // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}rayetun_lsn_failed_logins" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// -------------------------------------------------------------------------
	// Maintenance
	// -------------------------------------------------------------------------

	/**
	 * Remove lockout rows that have naturally expired.
	 * Called hourly by WP-Cron.
	 */
	public function cleanup_expired_lockouts(): void {
		global $wpdb;

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}rayetun_lsn_lockouts
				WHERE is_permanent = 0
				AND   lockout_until <= %s",
				current_time( 'mysql', true )
			)
		);

		// Prune old raw failed-login rows (older than 30 days).
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}rayetun_lsn_failed_logins
				WHERE attempt_time < %s",
				gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) )
			)
		);
	}
}
