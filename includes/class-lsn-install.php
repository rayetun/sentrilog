<?php
/**
 * Handles plugin installation, upgrades, and cleanup.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Install
 */
class Rayetun_LSN_Install {

	const DB_VERSION_OPTION = 'rayetun_lsn_db_version';

	public static function activate( bool $network_wide = false ): void {
		if ( is_multisite() && $network_wide ) {
			$sites = get_sites( array( 'number' => 0, 'fields' => 'ids' ) );
			foreach ( $sites as $site_id ) {
				switch_to_blog( $site_id );
				self::run_install();
				restore_current_blog();
			}
		} else {
			self::run_install();
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'rayetun_login_sentinel_cleanup_old_logs' );
		wp_clear_scheduled_hook( 'rayetun_login_sentinel_cleanup_expired_lockouts' );
		wp_clear_scheduled_hook( 'rayetun_login_sentinel_temp_links_cleanup' );
	}

	/**
	 * Also run on every plugin load to catch new defaults added after activation.
	 * Safe because add_option() skips keys that already exist.
	 */
	public static function maybe_upgrade(): void {
		// Only touch the schema when the stored DB version is out of date. This
		// avoids running dbDelta() and an information_schema lookup on every load.
		if ( get_option( self::DB_VERSION_OPTION ) !== RAYETUN_LOGIN_SENTINEL_DB_VERSION ) {
			self::create_tables();
			update_option( self::DB_VERSION_OPTION, RAYETUN_LOGIN_SENTINEL_DB_VERSION );
		}
		self::set_default_options();
		self::maybe_migrate_pro_captcha();
		self::schedule_cron_events();
	}

	/**
	 * One-time migration for sites upgrading from an older SentriLog Pro that
	 * shipped its own reCAPTCHA. Pro no longer includes a CAPTCHA module — the
	 * free plugin owns CAPTCHA for everyone (and adds Turnstile) — so copy any
	 * Pro reCAPTCHA settings into the free CAPTCHA options so nothing breaks on
	 * upgrade. Runs at most once.
	 */
	private static function maybe_migrate_pro_captcha(): void {
		if ( get_option( 'rayetun_lsn_captcha_migrated' ) ) {
			return;
		}
		update_option( 'rayetun_lsn_captcha_migrated', 1 );

		// Only migrate when Pro's reCAPTCHA was configured and the free CAPTCHA is not.
		if ( '' === (string) get_option( 'rayetun_lsnp_recaptcha_site_key', '' )
			|| '' !== (string) get_option( 'rayetun_lsn_recaptcha_site_key', '' ) ) {
			return;
		}

		$rayetun_lsn_map = array(
			'rayetun_lsnp_recaptcha_version'      => 'rayetun_lsn_recaptcha_version',
			'rayetun_lsnp_recaptcha_site_key'     => 'rayetun_lsn_recaptcha_site_key',
			'rayetun_lsnp_recaptcha_secret_key'   => 'rayetun_lsn_recaptcha_secret_key',
			'rayetun_lsnp_recaptcha_threshold'    => 'rayetun_lsn_recaptcha_threshold',
			'rayetun_lsnp_recaptcha_login'        => 'rayetun_lsn_recaptcha_login',
			'rayetun_lsnp_recaptcha_lostpassword' => 'rayetun_lsn_recaptcha_lostpassword',
			'rayetun_lsnp_recaptcha_register'     => 'rayetun_lsn_recaptcha_register',
		);
		foreach ( $rayetun_lsn_map as $rayetun_lsn_from => $rayetun_lsn_to ) {
			$rayetun_lsn_val = get_option( $rayetun_lsn_from, null );
			if ( null !== $rayetun_lsn_val ) {
				update_option( $rayetun_lsn_to, $rayetun_lsn_val );
			}
		}

		// Clear the old Pro reCAPTCHA keys so an older Pro build still on the
		// site (one that predates this change) sees itself as unconfigured and
		// stops rendering its own widget — preventing a duplicate CAPTCHA while
		// the free and Pro plugins are on mismatched versions.
		delete_option( 'rayetun_lsnp_recaptcha_site_key' );
		delete_option( 'rayetun_lsnp_recaptcha_secret_key' );
	}

	private static function run_install(): void {
		self::create_tables();
		self::set_default_options();
		self::schedule_cron_events();
		update_option( self::DB_VERSION_OPTION, RAYETUN_LOGIN_SENTINEL_DB_VERSION );
	}

	private static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$sql_activity = "CREATE TABLE {$wpdb->prefix}rayetun_lsn_activity_log (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			event_type    VARCHAR(50)         NOT NULL DEFAULT '',
			user_id       BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			username      VARCHAR(60)         NOT NULL DEFAULT '',
			ip_address    VARCHAR(45)         NOT NULL DEFAULT '',
			user_agent    TEXT                NOT NULL,
			country_code  VARCHAR(5)          NOT NULL DEFAULT '',
			city          VARCHAR(100)        NOT NULL DEFAULT '',
			event_time    DATETIME            NOT NULL DEFAULT '0000-00-00 00:00:00',
			extra_data    LONGTEXT            NOT NULL,
			PRIMARY KEY  (id),
			KEY event_type  (event_type),
			KEY user_id     (user_id),
			KEY ip_address  (ip_address),
			KEY event_time  (event_time)
		) $charset_collate;";

		$sql_lockouts = "CREATE TABLE {$wpdb->prefix}rayetun_lsn_lockouts (
			id             BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			ip_address     VARCHAR(45)         NOT NULL DEFAULT '',
			username       VARCHAR(60)         NOT NULL DEFAULT '',
			attempt_count  SMALLINT UNSIGNED   NOT NULL DEFAULT 0,
			lockout_until  DATETIME                     DEFAULT NULL,
			last_attempt   DATETIME            NOT NULL DEFAULT '0000-00-00 00:00:00',
			is_permanent   TINYINT(1)          NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY ip_username (ip_address, username),
			KEY lockout_until (lockout_until),
			KEY ip_address    (ip_address)
		) $charset_collate;";

		$sql_failed = "CREATE TABLE {$wpdb->prefix}rayetun_lsn_failed_logins (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			ip_address    VARCHAR(45)         NOT NULL DEFAULT '',
			username      VARCHAR(60)         NOT NULL DEFAULT '',
			attempt_time  DATETIME            NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY ip_address   (ip_address),
			KEY username     (username),
			KEY attempt_time (attempt_time)
		) $charset_collate;";

		$sql_temp_links = "CREATE TABLE {$wpdb->prefix}rayetun_lsn_temp_links (
			id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id     BIGINT(20) UNSIGNED NOT NULL,
			token_hash  VARCHAR(64)         NOT NULL,
			single_use  TINYINT(1)          NOT NULL DEFAULT 1,
			use_count   INT(11)             NOT NULL DEFAULT 0,
			expires_at  DATETIME            NOT NULL,
			note        VARCHAR(200)        NOT NULL DEFAULT '',
			email       VARCHAR(100)        NOT NULL DEFAULT '',
			created_by  BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			created_at  DATETIME            NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY  token_hash (token_hash),
			KEY         user_id    (user_id),
			KEY         expires_at (expires_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_activity );
		dbDelta( $sql_lockouts );
		dbDelta( $sql_failed );
		dbDelta( $sql_temp_links );
	}

	private static function set_default_options(): void {
		$defaults = array(
			// --- Lockout settings ---
			'rayetun_lsn_max_attempts'             => 5,
			'rayetun_lsn_lockout_duration'         => 30,
			'rayetun_lsn_attempt_window'           => 10,
			'rayetun_lsn_extended_lockout'         => 60,
			'rayetun_lsn_extended_threshold'       => 3,
			'rayetun_lsn_notify_after'             => 3,

			// --- Activity log settings ---
			'rayetun_lsn_log_retention_days'       => 90,
			'rayetun_lsn_log_logins'               => true,
			'rayetun_lsn_log_logouts'              => true,
			'rayetun_lsn_log_failures'             => true,
			'rayetun_lsn_log_password_resets'      => true,
			'rayetun_lsn_log_lockouts'             => true,

			// --- Notification settings ---
			'rayetun_lsn_email_alerts'             => true,
			'rayetun_lsn_alert_email'              => get_option( 'admin_email' ),
			'rayetun_lsn_alert_on_lockout'         => true,
			'rayetun_lsn_alert_on_new_country'     => false,

			// --- Display settings ---
			'rayetun_lsn_show_remaining_attempts'  => true,
			'rayetun_lsn_show_lockout_timer'       => true,

			// --- Pro bridge ---
			'rayetun_lsn_pro_license_key'          => '',

			// --- Phase 3A: Security Hardening ---
			'rayetun_lsn_enum_protection'          => 1,
			'rayetun_lsn_block_author_scan'        => 1,
			'rayetun_lsn_restrict_rest_users'      => 1,
			'rayetun_lsn_session_timeout_enabled'  => 0,
			'rayetun_lsn_session_timeout_minutes'  => 30,
			'rayetun_lsn_session_timeout_admins'   => 0,

			// --- Login URL Change ---
			'rayetun_lsn_login_url_slug'           => '',
			'rayetun_lsn_login_url_redirect'       => '',
			'rayetun_lsn_login_url_recovery_key'   => '',

			// --- Client IP source (see Rayetun_LSN_Helpers::get_client_ip) ---
			'rayetun_lsn_ip_source'                => 'auto',

			// --- CAPTCHA (opt-in; only calls Google/Cloudflare once keys are entered) ---
			'rayetun_lsn_recaptcha_version'        => 'v3',
			'rayetun_lsn_recaptcha_site_key'       => '',
			'rayetun_lsn_recaptcha_secret_key'     => '',
			'rayetun_lsn_turnstile_site_key'       => '',
			'rayetun_lsn_turnstile_secret_key'     => '',
			'rayetun_lsn_recaptcha_threshold'      => '0.5',
			'rayetun_lsn_recaptcha_login'          => 1,
			'rayetun_lsn_recaptcha_lostpassword'   => 1,
			'rayetun_lsn_recaptcha_register'       => 0,
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key ) ) {
				add_option( $key, $value, '', 'no' );
			}
		}
	}

	private static function schedule_cron_events(): void {
		if ( ! wp_next_scheduled( 'rayetun_login_sentinel_cleanup_old_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'rayetun_login_sentinel_cleanup_old_logs' );
		}
		if ( ! wp_next_scheduled( 'rayetun_login_sentinel_cleanup_expired_lockouts' ) ) {
			wp_schedule_event( time(), 'hourly', 'rayetun_login_sentinel_cleanup_expired_lockouts' );
		}
		if ( ! wp_next_scheduled( 'rayetun_login_sentinel_temp_links_cleanup' ) ) {
			wp_schedule_event( time(), 'hourly', 'rayetun_login_sentinel_temp_links_cleanup' );
		}
	}
}
