<?php
/**
 * Settings management — registers and retrieves all plugin options.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Settings
 *
 * Single source of truth for all plugin configuration. Uses the
 * WordPress Settings API with proper sanitisation callbacks.
 */
class Rayetun_LSN_Settings {

	/** @var Rayetun_LSN_Settings|null */
	private static ?Rayetun_LSN_Settings $instance = null;

	/**
	 * Get singleton instance.
	 */
	public static function get_instance(): Rayetun_LSN_Settings {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — registers Settings API callbacks.
	 */
	private function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	// -------------------------------------------------------------------------
	// Settings API registration
	// -------------------------------------------------------------------------

	/**
	 * Register all settings, sections, and fields via the WordPress Settings API.
	 */
	public function register_settings(): void {
		// --- Lockout settings ---
		register_setting( 'rayetun_lsn_lockout_settings', 'rayetun_lsn_max_attempts',       array( $this, 'sanitise_positive_int' ) );
		register_setting( 'rayetun_lsn_lockout_settings', 'rayetun_lsn_lockout_duration',    array( $this, 'sanitise_positive_int' ) );
		register_setting( 'rayetun_lsn_lockout_settings', 'rayetun_lsn_attempt_window',      array( $this, 'sanitise_positive_int' ) );
		register_setting( 'rayetun_lsn_lockout_settings', 'rayetun_lsn_extended_lockout',    array( $this, 'sanitise_positive_int' ) );
		register_setting( 'rayetun_lsn_lockout_settings', 'rayetun_lsn_extended_threshold',  array( $this, 'sanitise_positive_int' ) );
		register_setting( 'rayetun_lsn_lockout_settings', 'rayetun_lsn_notify_after',        array( $this, 'sanitise_positive_int' ) );
		register_setting( 'rayetun_lsn_lockout_settings', 'rayetun_lsn_show_remaining_attempts', array( $this, 'sanitise_checkbox' ) );
		register_setting( 'rayetun_lsn_lockout_settings', 'rayetun_lsn_show_lockout_timer',       array( $this, 'sanitise_checkbox' ) );

		// --- Log settings ---
		register_setting( 'rayetun_lsn_log_settings', 'rayetun_lsn_log_retention_days',  array( $this, 'sanitise_positive_int' ) );
		register_setting( 'rayetun_lsn_log_settings', 'rayetun_lsn_log_logins',           array( $this, 'sanitise_checkbox' ) );
		register_setting( 'rayetun_lsn_log_settings', 'rayetun_lsn_log_logouts',          array( $this, 'sanitise_checkbox' ) );
		register_setting( 'rayetun_lsn_log_settings', 'rayetun_lsn_log_failures',         array( $this, 'sanitise_checkbox' ) );
		register_setting( 'rayetun_lsn_log_settings', 'rayetun_lsn_log_password_resets',  array( $this, 'sanitise_checkbox' ) );
		register_setting( 'rayetun_lsn_log_settings', 'rayetun_lsn_log_lockouts',         array( $this, 'sanitise_checkbox' ) );

		// --- Notification settings ---
		register_setting( 'rayetun_lsn_notification_settings', 'rayetun_lsn_email_alerts',         array( $this, 'sanitise_checkbox' ) );
		register_setting( 'rayetun_lsn_notification_settings', 'rayetun_lsn_alert_email',          array( $this, 'sanitise_email' ) );
		register_setting( 'rayetun_lsn_notification_settings', 'rayetun_lsn_alert_on_lockout',     array( $this, 'sanitise_checkbox' ) );
		register_setting( 'rayetun_lsn_notification_settings', 'rayetun_lsn_alert_on_new_country', array( $this, 'sanitise_checkbox' ) );
	}

	// -------------------------------------------------------------------------
	// Sanitisation callbacks
	// -------------------------------------------------------------------------

	/**
	 * Sanitise a positive integer. Clamps to 1 minimum.
	 *
	 * @param mixed $value Raw input.
	 * @return int
	 */
	public function sanitise_positive_int( $value ): int {
		$int = absint( $value );
		return max( 1, $int );
	}

	/**
	 * Sanitise a checkbox (1 or empty string).
	 *
	 * @param mixed $value Raw input.
	 * @return bool
	 */
	public function sanitise_checkbox( $value ): bool {
		return ! empty( $value );
	}

	/**
	 * Sanitise an email address.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public function sanitise_email( $value ): string {
		$email = sanitize_email( $value );
		return is_email( $email ) ? $email : get_option( 'admin_email' );
	}

	// -------------------------------------------------------------------------
	// Getters (typed, with fallback defaults)
	// -------------------------------------------------------------------------

	/** @return int */
	public function get_max_attempts(): int {
		return (int) get_option( 'rayetun_lsn_max_attempts', 5 );
	}

	/** @return int Minutes */
	public function get_lockout_duration(): int {
		return (int) get_option( 'rayetun_lsn_lockout_duration', 30 );
	}

	/** @return int Minutes */
	public function get_attempt_window(): int {
		return (int) get_option( 'rayetun_lsn_attempt_window', 10 );
	}

	/** @return int Minutes */
	public function get_extended_lockout(): int {
		return (int) get_option( 'rayetun_lsn_extended_lockout', 60 );
	}

	/** @return int */
	public function get_extended_threshold(): int {
		return (int) get_option( 'rayetun_lsn_extended_threshold', 3 );
	}

	/** @return int */
	public function get_notify_after(): int {
		return (int) get_option( 'rayetun_lsn_notify_after', 3 );
	}

	/** @return bool */
	public function show_remaining_attempts(): bool {
		return (bool) get_option( 'rayetun_lsn_show_remaining_attempts', true );
	}

	/** @return bool */
	public function show_lockout_timer(): bool {
		return (bool) get_option( 'rayetun_lsn_show_lockout_timer', true );
	}

	/** @return int Days */
	public function get_log_retention_days(): int {
		return (int) get_option( 'rayetun_lsn_log_retention_days', 90 );
	}

	/** @return bool */
	public function log_logins(): bool {
		return (bool) get_option( 'rayetun_lsn_log_logins', true );
	}

	/** @return bool */
	public function log_logouts(): bool {
		return (bool) get_option( 'rayetun_lsn_log_logouts', true );
	}

	/** @return bool */
	public function log_failures(): bool {
		return (bool) get_option( 'rayetun_lsn_log_failures', true );
	}

	/** @return bool */
	public function log_password_resets(): bool {
		return (bool) get_option( 'rayetun_lsn_log_password_resets', true );
	}

	/** @return bool */
	public function log_lockouts(): bool {
		return (bool) get_option( 'rayetun_lsn_log_lockouts', true );
	}

	/** @return bool */
	public function email_alerts_enabled(): bool {
		return (bool) get_option( 'rayetun_lsn_email_alerts', true );
	}

	/** @return string */
	public function get_alert_email(): string {
		$email = get_option( 'rayetun_lsn_alert_email', '' );
		return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
	}

	/** @return bool */
	public function alert_on_lockout(): bool {
		return (bool) get_option( 'rayetun_lsn_alert_on_lockout', true );
	}

	/** @return bool */
	public function alert_on_new_country(): bool {
		return (bool) get_option( 'rayetun_lsn_alert_on_new_country', false );
	}
}
