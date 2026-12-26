<?php
/**
 * Free plugin admin — WordPress native left sidebar navigation.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Admin
 */
class Rayetun_LSN_Admin {

	/** @var Rayetun_LSN_Admin|null */
	private static ?Rayetun_LSN_Admin $instance = null;

	/** Top-level menu slug. */
	const MENU_SLUG = 'login-sentinel';

	public static function get_instance(): Rayetun_LSN_Admin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu',            array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_bar_menu',        array( $this, 'admin_bar_item' ), 100 );
		add_action( 'admin_enqueue_scripts', array( $this, 'pro_menu_separator_css' ) );
		add_action( 'admin_head',            array( $this, 'clean_admin_notices' ), 1 );
		add_action( 'admin_post_rayetun_lsn_clear_lockout',      array( $this, 'handle_clear_lockout' ) );
		add_action( 'admin_post_rayetun_lsn_clear_all_lockouts', array( $this, 'handle_clear_all_lockouts' ) );
		add_action( 'admin_post_rayetun_lsn_send_test_email',    array( $this, 'handle_test_email' ) );
		add_action( 'wp_ajax_rayetun_lsn_block_ip_dashboard',  array( $this, 'ajax_block_ip_dashboard' ) );
		add_action( 'wp_ajax_rayetun_lsn_block_ip_log',        array( $this, 'ajax_block_ip_log' ) );
		add_action( 'wp_ajax_rayetun_lsn_save_theme',          array( $this, 'ajax_save_theme' ) );
		add_filter( 'admin_body_class',                        array( $this, 'admin_body_theme_class' ) );
		add_action( 'admin_post_rayetun_lsn_export_log',       array( $this, 'handle_export_log' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RAYETUN_LOGIN_SENTINEL_PLUGIN_FILE ), array( $this, 'plugin_action_links' ) );
	}

	// ── Menu registration ─────────────────────────────────────────────────

	public function register_menus(): void {
		add_menu_page(
			__( 'SentriLog', 'sentrilog' ),
			__( 'SentriLog', 'sentrilog' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_dashboard' ),
			$this->get_menu_icon(),
			26
		);

		// Dashboard — same slug as top-level (WordPress standard pattern).
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard — SentriLog', 'sentrilog' ),
			__( 'Dashboard', 'sentrilog' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_dashboard' )
		);

		// Activity Log.
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Activity Log — SentriLog', 'sentrilog' ),
			__( 'Activity Log', 'sentrilog' ),
			'manage_options',
			'login-sentinel-log',
			array( $this, 'render_log' )
		);

		// Lockouts.
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Lockouts — SentriLog', 'sentrilog' ),
			__( 'Lockouts', 'sentrilog' ),
			'manage_options',
			'login-sentinel-lockouts',
			array( $this, 'render_lockouts' )
		);

		// Magic Login (formerly Temp Links).
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Magic Login — SentriLog', 'sentrilog' ),
			__( 'Magic Login', 'sentrilog' ),
			'manage_options',
			'login-sentinel-temp-links',
			array( $this, 'render_temp_links' )
		);

		// Settings.
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings — SentriLog', 'sentrilog' ),
			__( 'Settings', 'sentrilog' ),
			'manage_options',
			'login-sentinel-settings',
			array( $this, 'render_settings' )
		);

		// "Go Pro" upgrade page — only shown when the Pro add-on is not active
		// and Pro upsell UI is enabled (kept off until WordPress.org approval).
		if ( ! rayetun_login_sentinel_is_pro_active() && RAYETUN_LOGIN_SENTINEL_SHOW_PRO ) {
			add_submenu_page(
				self::MENU_SLUG,
				__( 'Upgrade to Pro — SentriLog', 'sentrilog' ),
				__( 'Go Pro', 'sentrilog' ),
				'manage_options',
				'login-sentinel-pro',
				array( $this, 'render_upgrade' )
			);
		}

		/**
		 * Pro plugin hooks here to add its own submenu items.
		 * Called with the parent slug so Pro can use add_submenu_page() directly.
		 */
		do_action( 'rayetun_login_sentinel_register_menus', self::MENU_SLUG );
	}

	// ── Page renderers ────────────────────────────────────────────────────

	/**
	 * Dashboard — prepare data variables then load view.
	 */
	public function render_dashboard(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'sentrilog' ) );
		}

		global $wpdb;

		$rayetun_lsn_log     = Rayetun_LSN_Activity_Log::get_instance();
		$rayetun_lsn_lockout = Rayetun_LSN_Lockout::get_instance();

		$stats = array(
			'logins_today'         => $rayetun_lsn_log->count_events_in_period( 'login_success', 24 ),
			'failures_today'       => $rayetun_lsn_log->count_events_in_period( 'login_failed', 24 ),
			'lockouts_today'       => $rayetun_lsn_log->count_events_in_period( 'lockout', 24 ),
			'logins_week'          => $rayetun_lsn_log->count_events_in_period( 'login_success', 168 ),
			'failures_week'        => $rayetun_lsn_log->count_events_in_period( 'login_failed', 168 ),
			// lockout_until / event_time are stored in UTC, so compare against a UTC
			// timestamp from PHP, not the database server's local NOW().
			'active_lockouts'      => (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_lockouts' ) . '`
					WHERE lockout_until > %s OR is_permanent = 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
					gmdate( 'Y-m-d H:i:s' )
				)
			),
		);

		// Top attacking IPs in the last 24 hours.
		$top_attackers = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT ip_address, COUNT(*) as cnt
				FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_activity_log' ) . '`
				WHERE event_type = %s
				AND event_time >= %s
				GROUP BY ip_address
				ORDER BY cnt DESC
				LIMIT 5',
				'login_failed',
				gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS )
			)
		) ?: array();

		$stats['lockouts_week']   = $rayetun_lsn_log->count_events_in_period( 'lockout', 168 );
		$stats['permanent_locks'] = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_lockouts' ) . '` WHERE is_permanent = 1' // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);

		$daily_summary   = $this->fill_daily_summary( $rayetun_lsn_log->get_daily_summary( 7 ), 7 );
		$active_items    = $rayetun_lsn_lockout->get_active_lockouts( 5 );
		$recent_lockouts = array(
			'items' => $active_items,
			'total' => $stats['active_lockouts'],
		);

		// Fetch extra rows so that, after collapsing repeats, the table still
		// shows up to 10 lines.
		$recent_log           = $rayetun_lsn_log->get_logs( array( 'per_page' => 40 ) );
		$recent_log['groups'] = array_slice( self::group_consecutive_events( (array) $recent_log['items'] ), 0, 10 );

		$protection = $this->get_protection_status();

		$this->render_view( 'dashboard', compact(
			'stats', 'daily_summary', 'recent_lockouts', 'recent_log', 'top_attackers', 'protection'
		) );
	}

	/**
	 * Return one row per day for the last $days days (oldest first), filling
	 * days with no events with zeros so the chart has no gaps.
	 *
	 * @param array $rows Rows from get_daily_summary() keyed by UTC date.
	 * @param int   $days Number of days, ending today (UTC).
	 * @return array<int, array{date:string, logins:int, failures:int, lockouts:int}>
	 */
	private function fill_daily_summary( array $rows, int $days ): array {
		$by_date = array();
		foreach ( $rows as $row ) {
			$by_date[ (string) $row['date'] ] = $row;
		}

		$out = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$date  = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$row   = $by_date[ $date ] ?? array();
			$out[] = array(
				'date'     => $date,
				'logins'   => (int) ( $row['logins'] ?? 0 ),
				'failures' => (int) ( $row['failures'] ?? 0 ),
				'lockouts' => (int) ( $row['lockouts'] ?? 0 ),
			);
		}
		return $out;
	}

	/**
	 * Collapse back-to-back log entries with the same event, user and IP into
	 * one row with a count (e.g. a bot retrying the same username).
	 *
	 * @param array $items Log rows, newest first.
	 * @return array<int, array{entry:object, count:int}>
	 */
	public static function group_consecutive_events( array $items ): array {
		$groups = array();
		$last   = null;
		foreach ( $items as $item ) {
			$key = $item->event_type . '|' . $item->username . '|' . $item->ip_address;
			if ( null !== $last && $key === $last ) {
				++$groups[ count( $groups ) - 1 ]['count'];
				continue;
			}
			$groups[] = array(
				'entry' => $item,
				'count' => 1,
			);
			$last = $key;
		}
		return $groups;
	}

	/**
	 * Which protections are switched on, for the dashboard's Protection card.
	 *
	 * @return array<int, array{key:string, label:string, on:bool, detail:string, url:string, cta:string}>
	 */
	private function get_protection_status(): array {
		$settings = Rayetun_LSN_Settings::get_instance();
		$settings_url = static function ( string $tab ): string {
			return add_query_arg( array( 'page' => 'login-sentinel-settings', 'tab' => $tab ), admin_url( 'admin.php' ) );
		};

		// Two-factor on the current admin's own account (free or Pro module).
		$user_id = get_current_user_id();
		$tfa_on  = false;
		$tfa_url = admin_url( 'profile.php#rayetun-lsn-2fa' );
		if ( rayetun_login_sentinel_is_pro_active() && class_exists( 'Rayetun_LSNP_2FA' ) && method_exists( 'Rayetun_LSNP_2FA', 'get_user_2fa_settings' ) ) {
			$row     = Rayetun_LSNP_2FA::get_instance()->get_user_2fa_settings( $user_id );
			$tfa_on  = $row && 'none' !== $row->method && ! empty( $row->is_verified );
			$tfa_url = admin_url( 'profile.php#lsnp-2fa-profile' );
		} elseif ( class_exists( 'Rayetun_LSN_2FA' ) ) {
			$tfa_on = Rayetun_LSN_2FA::get_instance()->is_enabled( $user_id );
		}
		/**
		 * Filter whether the current user has two-factor authentication on.
		 *
		 * @param bool $tfa_on  Whether 2FA is active for the user.
		 * @param int  $user_id Current user ID.
		 */
		$tfa_on = (bool) apply_filters( 'rayetun_lsn_dashboard_user_2fa_enabled', $tfa_on, $user_id );

		$captcha    = Rayetun_LSN_Recaptcha::get_instance();
		$captcha_on = $captcha->is_configured() && $captcha->protect_login();
		$provider   = $captcha->is_turnstile() ? __( 'Cloudflare Turnstile', 'sentrilog' ) : __( 'Google reCAPTCHA', 'sentrilog' );

		$login_url    = Rayetun_LSN_Login_URL::get_instance();
		$login_url_on = $login_url->is_active();

		$alerts_on = $settings->email_alerts_enabled();

		return array(
			array(
				'key'    => 'lockout',
				'label'  => __( 'Login lockouts', 'sentrilog' ),
				'on'     => true,
				'detail' => sprintf(
					/* translators: 1: lockout duration such as "20 minutes", 2: max failed attempts */
					__( 'Locked out for %1$s after %2$d failed tries', 'sentrilog' ),
					Rayetun_LSN_Helpers::minutes_to_human( $settings->get_lockout_duration() ),
					$settings->get_max_attempts()
				),
				'url'    => $settings_url( 'lockout' ),
				'cta'    => __( 'Adjust', 'sentrilog' ),
			),
			array(
				'key'    => '2fa',
				'label'  => __( 'Two-factor login', 'sentrilog' ),
				'on'     => $tfa_on,
				'detail' => $tfa_on ? __( 'On for your account', 'sentrilog' ) : __( 'Not set up on your account', 'sentrilog' ),
				'url'    => $tfa_url,
				'cta'    => __( 'Set up 2FA', 'sentrilog' ),
			),
			array(
				'key'    => 'captcha',
				'label'  => __( 'CAPTCHA', 'sentrilog' ),
				'on'     => $captcha_on,
				'detail' => $captcha_on ? $provider : __( 'Turnstile or reCAPTCHA, off', 'sentrilog' ),
				'url'    => $settings_url( 'recaptcha' ),
				'cta'    => __( 'Add CAPTCHA', 'sentrilog' ),
			),
			array(
				'key'    => 'login_url',
				'label'  => __( 'Custom login URL', 'sentrilog' ),
				'on'     => $login_url_on,
				'detail' => $login_url_on ? '/' . $login_url->get_slug() . '/' : __( 'Bots can find wp-login.php', 'sentrilog' ),
				'url'    => $settings_url( 'security' ),
				'cta'    => __( 'Hide login', 'sentrilog' ),
			),
			array(
				'key'    => 'alerts',
				'label'  => __( 'Email alerts', 'sentrilog' ),
				'on'     => $alerts_on,
				'detail' => $alerts_on ? __( 'Suspicious logins are emailed to you', 'sentrilog' ) : __( 'No alerts are sent', 'sentrilog' ),
				'url'    => $settings_url( 'notifications' ),
				'cta'    => __( 'Turn on', 'sentrilog' ),
			),
		);
	}

	/**
	 * Activity Log — prepare filter + data variables then load view.
	 */
	public function render_log(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'sentrilog' ) );
		}

		$rayetun_lsn_log = Rayetun_LSN_Activity_Log::get_instance();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$filter_type  = isset( $_GET['event_type'] ) ? sanitize_key( wp_unslash( $_GET['event_type'] ) ) : '';
		$filter_user  = isset( $_GET['username'] )   ? sanitize_user( wp_unslash( $_GET['username'] ), true ) : '';
		$filter_ip    = isset( $_GET['ip'] )         ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '';
		$filter_from  = isset( $_GET['date_from'] )  ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$filter_to    = isset( $_GET['date_to'] )    ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$current_page = isset( $_GET['paged'] )      ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable

		$log_data = $rayetun_lsn_log->get_logs( array(
			'per_page'   => 25,
			'page'       => $current_page,
			'event_type' => $filter_type,
			'username'   => $filter_user,
			'ip'         => $filter_ip,
			'date_from'  => $filter_from,
			'date_to'    => $filter_to,
		) );

		$this->render_view( 'activity-log', compact(
			'log_data', 'filter_type', 'filter_user', 'filter_ip',
			'filter_from', 'filter_to', 'current_page'
		) );
	}

	/**
	 * Lockouts — prepare data variables then load view.
	 */
	public function render_lockouts(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'sentrilog' ) );
		}

		$rayetun_lsn_lockout = Rayetun_LSN_Lockout::get_instance();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;

		$lockout_data = $rayetun_lsn_lockout->get_lockouts( 25, $current_page );

		$this->render_view( 'lockouts', compact( 'lockout_data', 'current_page' ) );
	}

	/**
	 * Magic Login — formerly Temp Links.
	 */
	public function render_temp_links(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'sentrilog' ) );
		}

		$view_file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/views/temp-links.php';

		echo '<div class="wrap lsn-wrap">';
		$this->render_topbar();
		if ( file_exists( $view_file ) ) {
			require $view_file;
		}
		echo '</div>';
	}

	public function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'sentrilog' ) );
		}
		$this->render_view( 'settings' );
	}

	public function render_upgrade(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'sentrilog' ) );
		}
		$this->render_view( 'pro' );
	}

	/**
	 * AJAX: block an IP from the dashboard Top Attackers widget.
	 * Adds a permanent lockout for free users.
	 * Pro users use rayetun_lsnp_add_ip_rule (Rayetun_LSNP_IP_Rules) instead.
	 */
	public function ajax_block_ip_dashboard(): void {
		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';

		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ?? '' ) ), 'rayetun_lsn_block_ip_' . $ip ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'sentrilog' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'sentrilog' ) ) );
		}

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid IP address.', 'sentrilog' ) ) );
		}

		global $wpdb;
		$wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'rayetun_lsn_lockouts',
			array(
				'ip_address'    => $ip,
				'username'      => '',
				'attempt_count' => 999,
				'lockout_until' => null,
				'last_attempt'  => current_time( 'mysql', true ),
				'is_permanent'  => 1,
			),
			array( '%s', '%s', '%d', null, '%s', '%d' )
		);

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %s: IP address */
				__( '%s has been permanently blocked.', 'sentrilog' ),
				$ip
			),
		) );
	}

	/**
	 * AJAX: block an IP directly from the Activity Log row.
	 * Same permanent lockout logic as ajax_block_ip_dashboard.
	 */
	public function ajax_block_ip_log(): void {
		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';

		if ( ! check_ajax_referer( 'rayetun_lsn_admin_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'sentrilog' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'sentrilog' ) ) );
		}

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid IP address.', 'sentrilog' ) ) );
		}

		// If Pro is active, delegate to Rayetun_LSNP_IP_Rules.
		if ( class_exists( 'Rayetun_LSNP_IP_Rules' ) ) {
			$result = Rayetun_LSNP_IP_Rules::get_instance()->add_rule( $ip, 'block', __( 'Blocked from activity log', 'sentrilog' ) );
			if ( false === $result ) {
				// Already exists — still a success from the user's perspective.
			}
		} else {
			// Free: add permanent lockout.
			global $wpdb;
			$wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prefix . 'rayetun_lsn_lockouts',
				array(
					'ip_address'    => $ip,
					'username'      => '',
					'attempt_count' => 999,
					'lockout_until' => null,
					'last_attempt'  => current_time( 'mysql', true ),
					'is_permanent'  => 1,
				),
				array( '%s', '%s', '%d', null, '%s', '%d' )
			);
		}

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %s: IP address */
				__( '%s has been blocked.', 'sentrilog' ),
				$ip
			),
		) );
	}

	/**
	 * Handle CSV export of the activity log.
	 * Triggered via admin-post.php with action=rayetun_lsn_export_log.
	 * Respects current filters passed as GET params.
	 */
	public function handle_export_log(): void {
		check_admin_referer( 'rayetun_lsn_export_log' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'sentrilog' ) );
		}

		$rayetun_lsn_log = Rayetun_LSN_Activity_Log::get_instance();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$filter_type = isset( $_GET['event_type'] ) ? sanitize_key( wp_unslash( $_GET['event_type'] ) ) : '';
		$filter_user = isset( $_GET['username'] )   ? sanitize_user( wp_unslash( $_GET['username'] ), true ) : '';
		$filter_ip   = isset( $_GET['ip'] )         ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '';
		$filter_from = isset( $_GET['date_from'] )  ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$filter_to   = isset( $_GET['date_to'] )    ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		// phpcs:enable

		// Fetch up to 10,000 rows for export.
		$data = $rayetun_lsn_log->get_logs( array(
			'per_page'   => 10000,
			'page'       => 1,
			'event_type' => $filter_type,
			'username'   => $filter_user,
			'ip'         => $filter_ip,
			'date_from'  => $filter_from,
			'date_to'    => $filter_to,
		) );

		$filename = 'login-sentinel-log-' . gmdate( 'Y-m-d' ) . '.csv';

		// Send CSV headers.
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		// CSV header row.
		$is_pro = rayetun_login_sentinel_is_pro_active();
		$headers = array( 'ID', 'Event', 'Username', 'IP Address' );
		if ( $is_pro ) {
			$headers[] = 'Country';
			$headers[] = 'City';
		}
		$headers[] = 'User Agent';
		$headers[] = 'Date/Time (UTC)';
		$headers[] = 'Extra Data';

		fputcsv( $output, $headers ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		foreach ( $data['items'] as $entry ) {
			$row = array(
				$entry->id,
				Rayetun_LSN_Helpers::get_event_label( $entry->event_type ),
				$entry->username,
				$entry->ip_address,
			);
			if ( $is_pro ) {
				$row[] = $entry->country_code ?? '';
				$row[] = $entry->city ?? '';
			}
			$row[] = $entry->user_agent;
			$row[] = $entry->event_time;
			$row[] = $entry->extra_data;

			fputcsv( $output, array_map( array( $this, 'csv_escape' ), $row ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/**
	 * Neutralise CSV formula injection.
	 *
	 * Fields such as usernames and user agents are attacker-controlled (a failed
	 * login logs whatever was submitted). A value beginning with = + - @ or a
	 * control character is treated as a formula by Excel/Sheets, so we prefix it
	 * with an apostrophe to force it to be read as text.
	 *
	 * @param mixed $value Cell value.
	 * @return string Safe cell value.
	 */
	private function csv_escape( $value ): string {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * Render a view file inside the standard page wrapper.
	 * All variables defined in the calling render_*() method are
	 * automatically available in the view file via PHP scope.
	 *
	 * @param string $view View filename without .php extension.
	 */
	private function render_view( string $view, array $data = [] ): void {
		$view_file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/views/' . $view . '.php';

		if ( ! file_exists( $view_file ) ) {
			wp_die(
				sprintf(
					/* translators: %s: view filename */
					esc_html__( 'View file not found: %s', 'sentrilog' ),
					esc_html( $view . '.php' )
				)
			);
		}

		// Extract data array into local variables so view files can access them.
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $data );

		echo '<div class="wrap lsn-wrap">';
		$this->render_topbar();
		require $view_file;
		echo '</div>';
	}

	/**
	 * Render the branded top navigation bar shown on every SentriLog page.
	 * Complements (does not replace) the WordPress sidebar menu.
	 */
	public function render_topbar(): void {
		// Determine the active page from the current request.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : self::MENU_SLUG;

		$nav = array(
			self::MENU_SLUG => array(
				'label' => __( 'Dashboard', 'sentrilog' ),
				'icon'  => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
			),
			'login-sentinel-log' => array(
				'label' => __( 'Activity Log', 'sentrilog' ),
				'icon'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
			),
			'login-sentinel-lockouts' => array(
				'label' => __( 'Lockouts', 'sentrilog' ),
				'icon'  => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			),
			'login-sentinel-temp-links' => array(
				'label' => __( 'Magic Login', 'sentrilog' ),
				'icon'  => '<path d="M15 7a5 5 0 0 1 0 10M9 17a5 5 0 0 1 0-10"/><line x1="8" y1="12" x2="16" y2="12"/>',
			),
			'login-sentinel-settings' => array(
				'label' => __( 'Settings', 'sentrilog' ),
				'icon'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-2.7 1.1V22a2 2 0 1 1-4 0v-.1A1.6 1.6 0 0 0 6.6 20l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.6 1.6 0 0 0 4 14.6H4a2 2 0 1 1 0-4h.1A1.6 1.6 0 0 0 6 9.4l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.6 1.6 0 0 0 12 4.6V4a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 2.7 1.1l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-1.1 2.7H22a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1z"/>',
			),
		);

		// Cheap live signals: active-lockout count drives the badge and status pill.
		global $wpdb;
		$active_lockouts = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'rayetun_lsn_lockouts' ) . '`
				WHERE lockout_until > %s OR is_permanent = 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				gmdate( 'Y-m-d H:i:s' )
			)
		);
		$is_pro = rayetun_login_sentinel_is_pro_active();

		/**
		 * Filter the top-bar navigation items. Pro (or add-ons) can inject their
		 * own pages here: each item is [ 'label' => string, 'icon' => svg-inner ]
		 * keyed by the admin page slug.
		 *
		 * @param array $nav    Nav items keyed by page slug.
		 * @param bool  $is_pro Whether the Pro add-on is active.
		 */
		$nav = apply_filters( 'rayetun_lsn_topbar_nav', $nav, $is_pro );

		// Nav items are filterable, so add-ons may supply their own icon markup.
		// Restrict it to a safe allowlist of inline-SVG child elements.
		$rayetun_lsn_svg_allowed = array(
			'path'     => array( 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ),
			'polyline' => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
			'polygon'  => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
			'line'     => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true ),
			'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
			'rect'     => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
			'ellipse'  => array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true ),
			'g'        => array( 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
		);
		?>
		<div class="lsn-topbar">
			<div class="lsn-topbar__brand">
				<span class="lsn-topbar__mark">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
				</span>
				<span class="lsn-topbar__wm">
					<b><?php esc_html_e( 'SentriLog', 'sentrilog' ); ?></b>
					<span>v<?php echo esc_html( RAYETUN_LOGIN_SENTINEL_VERSION ); ?><?php echo $is_pro ? ' · Pro' : ''; ?></span>
				</span>
			</div>

			<nav class="lsn-topbar__nav" aria-label="<?php esc_attr_e( 'SentriLog', 'sentrilog' ); ?>">
				<?php foreach ( $nav as $slug => $item ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>" class="lsn-topbar__link <?php echo $current === $slug ? 'is-active' : ''; ?>">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><?php echo wp_kses( Rayetun_LSN_Helpers::svg_inner( $item['icon'] ), $rayetun_lsn_svg_allowed ); ?></svg>
						<?php echo esc_html( $item['label'] ); ?>
						<?php if ( 'login-sentinel-lockouts' === $slug && $active_lockouts > 0 ) : ?>
							<span class="lsn-topbar__badge"><?php echo esc_html( number_format_i18n( $active_lockouts ) ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="lsn-topbar__right">
				<?php if ( $active_lockouts > 0 ) : ?>
					<span class="lsn-topbar__status lsn-topbar__status--watch"><span class="lsn-topbar__led"></span><?php esc_html_e( 'Monitoring', 'sentrilog' ); ?></span>
				<?php else : ?>
					<span class="lsn-topbar__status lsn-topbar__status--ok"><span class="lsn-topbar__led"></span><?php esc_html_e( 'Protected', 'sentrilog' ); ?></span>
				<?php endif; ?>
				<button type="button" class="lsn-topbar__toggle" id="rayetun-lsn-theme-toggle" aria-label="<?php esc_attr_e( 'Toggle dark mode', 'sentrilog' ); ?>" title="<?php esc_attr_e( 'Toggle dark mode', 'sentrilog' ); ?>">
					<svg class="lsn-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
					<svg class="lsn-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.2" y1="4.2" x2="5.6" y2="5.6"/><line x1="18.4" y1="18.4" x2="19.8" y2="19.8"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.2" y1="19.8" x2="5.6" y2="18.4"/><line x1="18.4" y1="5.6" x2="19.8" y2="4.2"/></svg>
				</button>
				<?php if ( ! $is_pro && RAYETUN_LOGIN_SENTINEL_SHOW_PRO ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=login-sentinel-pro' ) ); ?>" class="lsn-topbar__gopro">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15 9 22 9 16 14 18 21 12 17 6 21 8 14 2 9 9 9"/></svg>
						<?php esc_html_e( 'Go Pro', 'sentrilog' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Give SentriLog screens a distraction-free UI by removing other
	 * plugins' and core's admin notices (e.g. the "update WordPress" nag) —
	 * only on our own pages, never site-wide.
	 */
	public function clean_admin_notices(): void {
		$screen = get_current_screen();
		if ( ! $screen || ! str_contains( (string) $screen->id, 'login-sentinel' ) ) {
			return;
		}
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		remove_all_actions( 'network_admin_notices' );
	}

	/**
	 * Current admin colour scheme for this user: 'light' (default) or 'dark'.
	 */
	public function get_admin_theme(): string {
		$theme = get_user_meta( get_current_user_id(), 'rayetun_lsn_admin_theme', true );
		return 'dark' === $theme ? 'dark' : 'light';
	}

	/**
	 * Add the theme class to <body> on SentriLog screens so the opt-in
	 * dark mode applies. Light is the default.
	 *
	 * @param string $classes Space-separated body classes.
	 * @return string
	 */
	public function admin_body_theme_class( string $classes ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! str_contains( $page, 'login-sentinel' ) ) {
			return $classes;
		}
		return trim( $classes . ' lsn-theme-' . $this->get_admin_theme() );
	}

	/**
	 * AJAX: persist the user's light/dark preference.
	 */
	public function ajax_save_theme(): void {
		check_ajax_referer( 'rayetun_lsn_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}

		$theme = isset( $_POST['theme'] ) && 'dark' === $_POST['theme'] ? 'dark' : 'light';
		update_user_meta( get_current_user_id(), 'rayetun_lsn_admin_theme', $theme );
		wp_send_json_success( array( 'theme' => $theme ) );
	}

	// ── Form handlers (POST) ──────────────────────────────────────────────

	/**
	 * Handle clear single lockout form submission.
	 */
	public function handle_clear_lockout(): void {
		check_admin_referer( 'rayetun_lsn_clear_lockout' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'sentrilog' ) );
		}

		$ip       = isset( $_POST['ip'] )       ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$username = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ), true ) : '';

		if ( $ip ) {
			Rayetun_LSN_Lockout::get_instance()->clear_lockout( $ip, $username );
		}

		// The dashboard's Active Lockouts card sends people back to the dashboard.
		$return = isset( $_POST['lsn_return'] ) ? sanitize_key( wp_unslash( $_POST['lsn_return'] ) ) : '';
		$page   = 'dashboard' === $return ? 'login-sentinel' : 'login-sentinel-lockouts';

		wp_safe_redirect( add_query_arg( 'cleared', '1', admin_url( 'admin.php?page=' . $page ) ) );
		exit;
	}

	/**
	 * Handle clear all lockouts form submission.
	 */
	public function handle_clear_all_lockouts(): void {
		check_admin_referer( 'rayetun_lsn_clear_all_lockouts' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'sentrilog' ) );
		}

		Rayetun_LSN_Lockout::get_instance()->clear_all_lockouts();

		wp_safe_redirect( add_query_arg( 'cleared', 'all', admin_url( 'admin.php?page=login-sentinel-lockouts' ) ) );
		exit;
	}

	/**
	 * Handle send test email form submission.
	 */
	public function handle_test_email(): void {
		check_admin_referer( 'rayetun_lsn_send_test_email' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'sentrilog' ) );
		}

		Rayetun_LSN_Notifications::get_instance()->send_test_email();

		wp_safe_redirect( add_query_arg( 'test_sent', '1', admin_url( 'admin.php?page=login-sentinel-settings&tab=notifications' ) ) );
		exit;
	}

	// ── Assets ────────────────────────────────────────────────────────────

	/**
	 * Inject a visual separator in the sidebar before Pro menu items.
	 * Uses CSS targeting the first Pro submenu item slug.
	 * Only shown when Pro is active.
	 */
	public function pro_menu_separator_css(): void {
		if ( ! rayetun_login_sentinel_is_pro_active() ) {
			return;
		}
		$css = '#adminmenu a.toplevel_page_login-sentinel + ul li a[href*="login-sentinel-auth"] {
			margin-top: 4px !important;
			padding-top: 6px !important;
			border-top: 1px solid rgba(255,255,255,0.1) !important;
			position: relative;
		}
		#adminmenu a.toplevel_page_login-sentinel + ul li a[href*="login-sentinel-auth"]::before {
			content: "PRO";
			display: block;
			font-size: 9px;
			font-weight: 700;
			letter-spacing: 0.08em;
			color: rgba(255,255,255,0.35);
			padding-bottom: 4px;
			margin-top: -2px;
		}';
		// Register a source-less handle purely to carry the inline styles, so
		// the admin-menu tweak is delivered through the enqueue API on every
		// admin page (the sidebar menu is global) with no extra HTTP request.
		wp_register_style( 'rayetun-lsn-adminmenu', false, array(), RAYETUN_LOGIN_SENTINEL_VERSION );
		wp_enqueue_style( 'rayetun-lsn-adminmenu' );
		wp_add_inline_style( 'rayetun-lsn-adminmenu', $css );
	}

	/**
	 * Enqueue CSS and JS only on SentriLog admin pages.
	 */
	public function enqueue_assets( string $hook ): void {
		if ( ! $this->is_rayetun_lsn_page( $hook ) ) {
			return;
		}

		// Use filemtime for automatic cache busting on every file change.
		$css_file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/css/admin-dashboard.css';
		$css_ver  = file_exists( $css_file ) ? filemtime( $css_file ) : RAYETUN_LOGIN_SENTINEL_VERSION;

		wp_enqueue_style(
			'rayetun-lsn-admin',
			RAYETUN_LOGIN_SENTINEL_PLUGIN_URL . 'admin/css/admin-dashboard.css',
			array(),
			$css_ver
		);

		$js_file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/js/admin.js';
		$js_ver  = file_exists( $js_file ) ? filemtime( $js_file ) : RAYETUN_LOGIN_SENTINEL_VERSION;

		wp_enqueue_script(
			'rayetun-lsn-admin',
			RAYETUN_LOGIN_SENTINEL_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			$js_ver,
			true
		);

		wp_localize_script( 'rayetun-lsn-admin', 'rayetunLsnAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'rayetun_lsn_admin_nonce' ),
			'strings' => array(
				'confirmClearAll' => __( 'Are you sure you want to clear ALL lockouts? This cannot be undone.', 'sentrilog' ),
				'confirmClearOne' => __( 'Clear this lockout?', 'sentrilog' ),
				'error'           => __( 'An error occurred. Please try again.', 'sentrilog' ),
				'expired'         => __( 'Expired', 'sentrilog' ),
			),
		) );

		// Chart.js on dashboard only.
		if ( 'toplevel_page_login-sentinel' === $hook ) {
			$chart_file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/js/chart.min.js';
			if ( file_exists( $chart_file ) ) {
				wp_enqueue_script(
					'rayetun-lsn-chartjs',
					RAYETUN_LOGIN_SENTINEL_PLUGIN_URL . 'admin/js/chart.min.js',
					array(),
					filemtime( $chart_file ),
					true
				);
			}
		}
	}

	// ── Admin bar ─────────────────────────────────────────────────────────

	/**
	 * Add quick-access link to the WordPress admin bar.
	 */
	public function admin_bar_item( WP_Admin_Bar $bar ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$bar->add_node( array(
			'id'    => 'login-sentinel',
			'title' => '<span class="ab-icon dashicons dashicons-shield-alt"></span>' . __( 'SentriLog', 'sentrilog' ),
			'href'  => admin_url( 'admin.php?page=login-sentinel' ),
		) );

		$bar->add_node( array(
			'parent' => 'login-sentinel',
			'id'     => 'login-sentinel-log',
			'title'  => __( 'Activity Log', 'sentrilog' ),
			'href'   => admin_url( 'admin.php?page=login-sentinel-log' ),
		) );

		$bar->add_node( array(
			'parent' => 'login-sentinel',
			'id'     => 'login-sentinel-lockouts',
			'title'  => __( 'Lockouts', 'sentrilog' ),
			'href'   => admin_url( 'admin.php?page=login-sentinel-lockouts' ),
		) );

		$bar->add_node( array(
			'parent' => 'login-sentinel',
			'id'     => 'login-sentinel-settings',
			'title'  => __( 'Settings', 'sentrilog' ),
			'href'   => admin_url( 'admin.php?page=login-sentinel-settings' ),
		) );
	}

	// ── Plugin action links ───────────────────────────────────────────────

	/**
	 * Add quick links to the Plugins page row.
	 */
	public function plugin_action_links( array $links ): array {
		$custom = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=login-sentinel-settings' ) ) . '">' . esc_html__( 'Settings', 'sentrilog' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=login-sentinel-log' ) ) . '">' . esc_html__( 'Activity Log', 'sentrilog' ) . '</a>',
		);

		// "Go Pro" link on the Plugins page — only when Pro is not active and the
		// upsell UI is enabled. Coloured to stand out, like other freemium plugins.
		if ( ! rayetun_login_sentinel_is_pro_active() && RAYETUN_LOGIN_SENTINEL_SHOW_PRO ) {
			array_unshift(
				$custom,
				'<a href="' . esc_url( admin_url( 'admin.php?page=login-sentinel-pro' ) ) . '" style="color:#16a34a;font-weight:700;">' . esc_html__( 'Go Pro', 'sentrilog' ) . '</a>'
			);
		}

		return array_merge( $custom, $links );
	}

	// ── Helpers ───────────────────────────────────────────────────────────

	/**
	 * Base64 SVG shield icon for WordPress sidebar menu.
	 */
	private function get_menu_icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Check whether the current admin page belongs to SentriLog.
	 */
	public function is_rayetun_lsn_page( string $hook ): bool {
		return str_contains( $hook, 'login-sentinel' );
	}
}
