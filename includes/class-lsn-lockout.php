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
 * Counts failed login attempts per IP address (across every
 * username tried from it), triggers lockouts, and blocks further
 * attempts from that IP while a lockout is active.
 *
 * Lockout rows still carry a username column: it holds the last
 * username tried, for display on the Lockouts screen.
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

		// Enforce lockouts on 'authenticate' AFTER core's credential checks
		// (priority 20). Core's wp_authenticate_username_password() ignores a
		// WP_Error handed to it and returns the WP_User when the password is
		// right, so an error returned earlier would be overwritten. Priority 30
		// also runs before two-factor (50), so a locked-out IP is never asked
		// for a code.
		add_filter( 'authenticate',       array( $this, 'check_lockout_before_auth' ), 30, 2 );
		// Count failures after WordPress processes the attempt.
		add_action( 'wp_login_failed',    array( $this, 'record_failed_attempt' ), 10, 2 );
		// Cron: clean expired lockout rows.
		add_action( 'rayetun_login_sentinel_cleanup_expired_lockouts', array( $this, 'cleanup_expired_lockouts' ) );
	}

	// -------------------------------------------------------------------------
	// Core lockout logic
	// -------------------------------------------------------------------------

	/**
	 * Hook on 'authenticate' — if the IP is locked out or blocked, return a
	 * WP_Error, whatever the credential check before it decided, so a correct
	 * password does not get a locked-out IP in.
	 *
	 * @param WP_User|WP_Error|null $user     Result so far.
	 * @param string                $username Submitted username.
	 * @return WP_User|WP_Error|null
	 */
	public function check_lockout_before_auth( $user, $username ) {
		$username = (string) $username;

		// Nothing was submitted (e.g. a plain visit to wp-login.php): leave it.
		if ( null === $user && '' === $username ) {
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

		$lockout = $this->get_active_lockout( $ip );

		if ( null === $lockout ) {
			return $user;
		}

		// Permanent lockout (the Block button, or Pro's blocklist).
		if ( (bool) $lockout->is_permanent ) {
			return $this->lockout_error(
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

			return $this->lockout_error( 'rayetun_lsn_lockout_active', $message );
		}

		return $user;
	}

	/**
	 * Build a lockout WP_Error and make sure the login screen shows its message.
	 *
	 * Username-enumeration protection replaces every login error with a
	 * generic "Incorrect username or password." A lockout message reveals
	 * nothing about which accounts exist, so it is shown as it is, through a
	 * late login_errors filter (the same approach the CAPTCHA module uses).
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message (trusted HTML).
	 * @return WP_Error
	 */
	private function lockout_error( string $code, string $message ): WP_Error {
		$rayetun_lsn_allowed = array(
			'strong' => array(),
			'br'     => array(),
			'small'  => array(),
		);
		add_filter(
			'login_errors',
			static function () use ( $message, $rayetun_lsn_allowed ) {
				return wp_kses( $message, $rayetun_lsn_allowed );
			},
			100
		);

		return new WP_Error( $code, $message );
	}

	/**
	 * Count the failed attempts from an IP that still count towards a lockout:
	 * those inside the rolling window and after the end of the IP's last
	 * lockout, so an expired lockout gives a fresh allowance.
	 *
	 * @param string $ip Client IP.
	 * @return int
	 */
	private function count_recent_failures( string $ip ): int {
		global $wpdb;

		$window = $this->settings->get_attempt_window(); // minutes
		$now    = current_time( 'mysql', true );
		$since  = gmdate( 'Y-m-d H:i:s', time() - ( $window * MINUTE_IN_SECONDS ) );

		$last_end = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT MAX(lockout_until) FROM {$wpdb->prefix}rayetun_lsn_lockouts
				WHERE ip_address = %s
				AND   is_permanent = 0
				AND   lockout_until <= %s",
				sanitize_text_field( $ip ),
				$now
			)
		);

		if ( $last_end && $last_end > $since ) {
			$since = $last_end;
		}

		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}rayetun_lsn_failed_logins
				WHERE ip_address = %s
				AND   attempt_time >= %s",
				sanitize_text_field( $ip ),
				$since
			)
		);
	}

	/**
	 * Called on 'wp_login_failed' — record the attempt and trigger a lockout
	 * if the threshold is reached.
	 *
	 * Attempts are counted per IP, across every username tried from it, so
	 * a bot that rotates usernames is locked out like any other.
	 *
	 * @param string        $username Attempted username.
	 * @param WP_Error|null $error    Why the login failed (WordPress 5.4+).
	 */
	public function record_failed_attempt( string $username, $error = null ): void {
		global $wpdb;

		// An attempt refused because the IP is already locked out or blocked
		// is not a new failure: counting it would extend the lockout and send
		// a lockout email on every retry. Nor is a correct password refused
		// over XML-RPC/REST only because the account uses 2FA (or must set it
		// up first, with SentriLog Pro): a phone app
		// retrying it would otherwise lock out the user's whole network.
		if ( is_wp_error( $error )
			&& array_intersect( $error->get_error_codes(), array( 'rayetun_lsn_lockout_active', 'rayetun_lsn_lockout_permanent', 'rayetun_lsn_2fa_api_password', 'rayetun_lsnp_2fa_api_password', 'rayetun_lsnp_2fa_setup_required' ) ) ) {
			return;
		}

		$ip  = Rayetun_LSN_Helpers::get_client_ip();
		$max = $this->settings->get_max_attempts();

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

		// Count this IP's attempts within the rolling window, any username.
		$attempt_count = $this->count_recent_failures( $ip );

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
	 * Create or renew the lockout record for an IP.
	 *
	 * Checks how many previous lockouts have occurred to escalate to
	 * the extended duration if the threshold is met.
	 *
	 * @param string $ip            Client IP address.
	 * @param string $username      Last username tried (shown on the Lockouts screen).
	 * @param int    $attempt_count Current attempt count.
	 */
	private function trigger_lockout( string $ip, string $username, int $attempt_count ): void {
		global $wpdb;

		$base_duration     = $this->settings->get_lockout_duration();
		$extended_duration = $this->settings->get_extended_lockout();
		$ext_threshold     = $this->settings->get_extended_threshold();

		$username = sanitize_user( $username, true );

		// Retrieve this IP's existing (non-permanent) lockout record to check
		// the repeat count. Before 1.3.1 an IP could have one row per username:
		// keep the newest and drop the rest, so the username can be updated
		// without hitting the (ip_address, username) unique key.
		$existing = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}rayetun_lsn_lockouts
				WHERE ip_address = %s AND is_permanent = 0
				ORDER BY last_attempt DESC, id DESC
				LIMIT 1",
				$ip
			)
		);

		if ( $existing ) {
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"DELETE FROM {$wpdb->prefix}rayetun_lsn_lockouts
					WHERE ip_address = %s AND is_permanent = 0 AND id <> %d",
					$ip,
					(int) $existing->id
				)
			);
		}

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
					'username'      => $username,
					'attempt_count' => $new_lockout_count,
					'lockout_until' => $lockout_until,
					'last_attempt'  => current_time( 'mysql', true ),
				),
				array( 'id' => (int) $existing->id ),
				array( '%s', '%d', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prefix . 'rayetun_lsn_lockouts',
				array(
					'ip_address'    => sanitize_text_field( $ip ),
					'username'      => $username,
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
	 * Retrieve the active lockout record for an IP, whatever username it was
	 * recorded with. A permanent block wins over a temporary lockout.
	 *
	 * Returns null if no active lockout exists.
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Unused since 1.3.1 (lockouts are per IP); kept
	 *                         for backward compatibility.
	 * @return object|null
	 */
	public function get_active_lockout( string $ip, string $username = '' ): ?object { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		global $wpdb;

		return $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}rayetun_lsn_lockouts
				WHERE ip_address = %s
				AND   ( is_permanent = 1 OR lockout_until > %s )
				ORDER BY is_permanent DESC, lockout_until DESC
				LIMIT 1",
				sanitize_text_field( $ip ),
				current_time( 'mysql', true )
			)
		);
	}

	/**
	 * Whether an IP is locked out or blocked right now, honouring the
	 * rayetun_login_sentinel_should_lockout filter (e.g. Pro's allowlist).
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Submitted username, if known (passed to the filter).
	 * @return bool
	 */
	public function is_locked_out( string $ip, string $username = '' ): bool {
		/** This filter is documented in check_lockout_before_auth(). */
		if ( ! apply_filters( 'rayetun_login_sentinel_should_lockout', true, $ip, $username ) ) {
			return false;
		}
		return null !== $this->get_active_lockout( $ip );
	}

	/**
	 * How many failed attempts does this IP have left before a lockout?
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Unused since 1.3.1 (attempts are counted per IP);
	 *                         kept for backward compatibility.
	 * @return int Remaining attempts (0 means already locked out).
	 */
	public function get_remaining_attempts( string $ip, string $username = '' ): int { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return max( 0, $this->settings->get_max_attempts() - $this->count_recent_failures( $ip ) );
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
	 * Clear the lockouts of an IP, and its failed-attempt counter.
	 *
	 * Lockouts are per IP since 1.3.1, so every lockout row of the IP is
	 * removed, a permanent block included (the Lockouts screen's Clear
	 * button is how a block is lifted).
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Username shown on the row (used for the log entry).
	 */
	public function clear_lockout( string $ip, string $username = '' ): void {
		global $wpdb;

		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'rayetun_lsn_lockouts',
			array( 'ip_address' => sanitize_text_field( $ip ) ),
			array( '%s' )
		);

		// Also purge the attempt counter records for this IP.
		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'rayetun_lsn_failed_logins',
			array( 'ip_address' => sanitize_text_field( $ip ) ),
			array( '%s' )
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
