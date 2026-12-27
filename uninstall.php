<?php
/**
 * Plugin uninstall handler.
 *
 * This file is called automatically by WordPress when the plugin is deleted
 * via the "Delete" link on the Plugins screen. It removes all plugin data:
 * custom tables, options, cron events, and transients.
 *
 * IMPORTANT: This file must NOT be included directly; it is only
 * executed by WordPress core during the uninstall routine.
 *
 * @package LoginSentinel
 * @link    https://developer.wordpress.org/plugins/plugin-basics/uninstall-methods/
 */

// Abort if not called by WordPress during uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * Drop all custom tables and options for a single site.
 *
 * @param int|null $blog_id Blog ID to clean up, or null for current blog.
 */
function rayetun_login_sentinel_uninstall_site( ?int $blog_id = null ): void {
	global $wpdb;

	if ( null !== $blog_id ) {
		switch_to_blog( $blog_id );
	}

	// ── Delete temporary users created by Magic Login ───────────────────────
	// These are real WP users flagged with the rayetun_lsn_is_temp_user meta key.
	$rayetun_lsn_temp_user_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = '1'",
			'rayetun_lsn_is_temp_user'
		)
	);
	if ( ! empty( $rayetun_lsn_temp_user_ids ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		// Reassign any content to the lowest-ID administrator, if one exists.
		$rayetun_lsn_reassign_admins = get_users( array(
			'role'    => 'administrator',
			'exclude' => array_map( 'intval', $rayetun_lsn_temp_user_ids ),
			'number'  => 1,
			'orderby' => 'ID',
			'order'   => 'ASC',
			'fields'  => array( 'ID' ),
		) );
		$rayetun_lsn_reassign = ! empty( $rayetun_lsn_reassign_admins ) ? (int) $rayetun_lsn_reassign_admins[0]->ID : null;
		foreach ( $rayetun_lsn_temp_user_ids as $rayetun_lsn_temp_user_id ) {
			wp_delete_user( (int) $rayetun_lsn_temp_user_id, $rayetun_lsn_reassign );
		}
	}

	// ── Delete plugin user meta ─────────────────────────────────────────────
	foreach ( array( 'rayetun_lsn_last_activity', 'rayetun_lsn_is_temp_user', 'rayetun_lsn_temp_contact_email', 'rayetun_lsn_admin_theme', 'rayetun_lsn_2fa_secret', 'rayetun_lsn_2fa_enabled', 'rayetun_lsn_2fa_backup_codes', 'rayetun_lsn_2fa_nudge_dismissed', 'rayetun_lsn_2fa_last_step', 'rayetun_lsn_temp_expires' ) as $rayetun_lsn_meta_key ) {
		delete_metadata( 'user', 0, $rayetun_lsn_meta_key, '', true );
	}

	// ── Drop custom tables ──────────────────────────────────────────────────
	$tables = array(
		$wpdb->prefix . 'rayetun_lsn_activity_log',
		$wpdb->prefix . 'rayetun_lsn_lockouts',
		$wpdb->prefix . 'rayetun_lsn_failed_logins',
		$wpdb->prefix . 'rayetun_lsn_temp_links',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
	}

	// ── Delete all plugin options ───────────────────────────────────────────
	$option_keys = array(
		'rayetun_lsn_db_version',
		'rayetun_lsn_max_attempts',
		'rayetun_lsn_lockout_duration',
		'rayetun_lsn_attempt_window',
		'rayetun_lsn_extended_lockout',
		'rayetun_lsn_extended_threshold',
		'rayetun_lsn_notify_after',
		'rayetun_lsn_show_remaining_attempts',
		'rayetun_lsn_show_lockout_timer',
		'rayetun_lsn_log_retention_days',
		'rayetun_lsn_log_logins',
		'rayetun_lsn_log_logouts',
		'rayetun_lsn_log_failures',
		'rayetun_lsn_log_password_resets',
		'rayetun_lsn_log_lockouts',
		'rayetun_lsn_email_alerts',
		'rayetun_lsn_alert_email',
		'rayetun_lsn_alert_on_lockout',
		'rayetun_lsn_alert_on_new_country',
		'rayetun_lsn_pro_license_key',
		// Security hardening.
		'rayetun_lsn_enum_protection',
		'rayetun_lsn_block_author_scan',
		'rayetun_lsn_restrict_rest_users',
		'rayetun_lsn_session_timeout_enabled',
		'rayetun_lsn_session_timeout_minutes',
		'rayetun_lsn_session_timeout_admins',
		// Login URL change.
		'rayetun_lsn_login_url_slug',
		'rayetun_lsn_login_url_redirect',
		'rayetun_lsn_login_url_recovery_key',
		// Client IP source.
		'rayetun_lsn_ip_source',
		// CAPTCHA (reCAPTCHA + Turnstile).
		'rayetun_lsn_recaptcha_version',
		'rayetun_lsn_recaptcha_site_key',
		'rayetun_lsn_recaptcha_secret_key',
		'rayetun_lsn_turnstile_site_key',
		'rayetun_lsn_turnstile_secret_key',
		'rayetun_lsn_captcha_migrated',
		'rayetun_lsn_recaptcha_threshold',
		'rayetun_lsn_recaptcha_login',
		'rayetun_lsn_recaptcha_lostpassword',
		'rayetun_lsn_recaptcha_register',
	);

	foreach ( $option_keys as $rayetun_lsn_option_key ) {
		delete_option( $rayetun_lsn_option_key );
	}

	// ── Remove all plugin transients ────────────────────────────────────────
	// Purge per-user admin notice transients.
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"DELETE FROM {$wpdb->options}
		WHERE option_name LIKE '_transient_rayetun_lsn_%'
		   OR option_name LIKE '_transient_timeout_rayetun_lsn_%'"
	);

	// ── Clear cron events ───────────────────────────────────────────────────
	wp_clear_scheduled_hook( 'rayetun_login_sentinel_cleanup_old_logs' );
	wp_clear_scheduled_hook( 'rayetun_login_sentinel_cleanup_expired_lockouts' );
	wp_clear_scheduled_hook( 'rayetun_login_sentinel_temp_links_cleanup' );

	if ( null !== $blog_id ) {
		restore_current_blog();
	}
}

// ── Multisite: clean up every sub-site ─────────────────────────────────────
if ( is_multisite() ) {
	$rayetun_lsn_sites = get_sites( array( 'number' => 0, 'fields' => 'ids' ) );
	foreach ( $rayetun_lsn_sites as $rayetun_lsn_site_id ) {
		rayetun_login_sentinel_uninstall_site( (int) $rayetun_lsn_site_id );
	}
} else {
	rayetun_login_sentinel_uninstall_site();
}
