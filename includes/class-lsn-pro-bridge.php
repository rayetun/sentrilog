<?php
/**
 * Pro version bridge — defines extension hooks and feature gates.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Pro_Bridge
 *
 * Provides action/filter hooks that the Pro add-on can attach to,
 * and a licence check method that returns false in the free version.
 *
 * ALL Pro extension points are documented here so the free version
 * serves as a clear contract for the Pro build.
 *
 * ── FREE FEATURES (implemented in this plugin) ──────────────────────────────
 * - Limit login attempts (configurable max, window, lockout duration)
 * - Progressive lockout escalation
 * - Activity log (logins, failures, logouts, password events)
 * - Email alerts on repeated failures and lockouts
 * - Admin dashboard with stats, log table, and lockout manager
 * - Log retention and auto-cleanup
 * - XML-RPC brute force protection
 *
 * ── PRO FEATURES (handled via hooks below) ──────────────────────────────────
 * - Two-Factor Authentication (TOTP / email OTP)
 * - IP Allowlist & Blocklist (with CIDR range support)
 * - reCAPTCHA v2 / v3 on login, register, and lost-password forms
 * - Geo-IP lookup (country + city stored in log)
 * - New-country login alerts
 * - Detailed audit trail with CSV/Excel export
 * - WooCommerce customer action tracking
 *   (orders placed, billing changed, password reset, etc.)
 * - Weekly security digest email report
 * - Admin login notification (alert when any admin logs in)
 * - Trusted-device bypass for 2FA (remember-me token)
 * - Magic-link (passwordless) login
 * - Custom lockout message editor
 * - Role-based lockout settings
 * - Real-time dashboard widget with login attempt graph
 * - REST API endpoint for external SIEM integration
 * - White-label mode (remove branding)
 *
 * ── HOOKS AVAILABLE FOR PRO ─────────────────────────────────────────────────
 *
 * Filters:
 *   rayetun_login_sentinel_should_lockout          ( bool, string $ip, string $username )
 *   rayetun_login_sentinel_lockout_duration        ( int $minutes, string $ip, string $username )
 *   rayetun_login_sentinel_authenticate_result     ( WP_User|WP_Error|null, string $username )
 *   rayetun_login_sentinel_log_extra_data          ( array $extra_data, string $event_type )
 *   rayetun_login_sentinel_activity_log_columns    ( array $columns )
 *   rayetun_login_sentinel_export_row              ( array $row, object $log_entry )
 *
 * Actions:
 *   rayetun_login_sentinel_event_logged    ( string $event_type, int $user_id, string $username, string $ip, array $extra_data )
 *   rayetun_login_sentinel_lockout_triggered ( string $ip, string $username, int $duration, int $attempt_count )
 *   rayetun_login_sentinel_after_settings_saved    ()
 *   rayetun_login_sentinel_admin_page_loaded ( string $page_slug )
 *
 * ── HOW THE PRO PLUGIN SHOULD INTEGRATE ─────────────────────────────────────
 *
 * The Pro plugin is a SEPARATE plugin that:
 * 1. Declares `Requires Plugins: login-sentinel` in its header.
 * 2. Uses `rayetun_login_sentinel_is_pro_active()` to guard its own UI additions.
 * 3. Replaces `Rayetun_LSN_Pro_Bridge::is_pro_active()` by hooking:
 *       add_filter( 'rayetun_login_sentinel_is_pro', '__return_true' );
 * 4. Registers its licence key via `rayetun_lsn_pro_license_key` option.
 */
class Rayetun_LSN_Pro_Bridge {

	/** @var Rayetun_LSN_Pro_Bridge|null */
	private static ?Rayetun_LSN_Pro_Bridge $instance = null;

	/**
	 * Singleton accessor.
	 */
	public static function get_instance(): Rayetun_LSN_Pro_Bridge {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Expose the Pro status check to templates.
		add_action( 'init', array( $this, 'maybe_load_pro' ) );
	}

	/**
	 * Attempt to load the Pro plugin if its main file exists.
	 * This allows the Pro plugin to reside in its own directory.
	 */
	public function maybe_load_pro(): void {
		/**
		 * Fires before the Pro bridge checks for the Pro add-on.
		 * Pro plugins can use this to register themselves.
		 */
		do_action( 'rayetun_login_sentinel_before_pro_check' );
	}

	/**
	 * Returns true if a valid Pro licence is active.
	 *
	 * Pro plugin overrides this by adding:
	 *   add_filter( 'rayetun_login_sentinel_is_pro', '__return_true' );
	 *
	 * @return bool
	 */
	public static function is_pro_active(): bool {
		return (bool) apply_filters( 'rayetun_login_sentinel_is_pro', false );
	}

	/**
	 * Render an upgrade prompt for a gated Pro feature.
	 *
	 * @param string $feature_name Human-readable feature name.
	 * @return string HTML snippet.
	 */
	public static function upgrade_prompt( string $feature_name ): string {
		$upgrade_url = add_query_arg( 'feature', rawurlencode( $feature_name ), 'https://rayetun.com/login-sentinel/' );
		ob_start();
		?>
		<div class="lsn-pro-badge">
			<span class="lsn-pro-badge__label">
				<?php
				printf(
					// translators: %s: feature name
					esc_html__( '%s is a Pro feature.', 'sentrilog' ),
					'<strong>' . esc_html( $feature_name ) . '</strong>'
				);
				?>
			</span>
			<a href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="lsn-btn lsn-btn--pro">
				<?php esc_html_e( 'Upgrade to Pro →', 'sentrilog' ); ?>
			</a>
		</div>
		<?php
		return ob_get_clean();
	}
}

/**
 * Global helper: returns true if the Pro add-on is active.
 *
 * @return bool
 */
function rayetun_login_sentinel_is_pro_active(): bool {
	return Rayetun_LSN_Pro_Bridge::is_pro_active();
}
