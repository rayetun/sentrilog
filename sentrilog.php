<?php
/**
 * Plugin Name:       SentriLog - Limit Login Attempts, 2FA & Magic Login
 * Plugin URI:        https://wordpress.org/plugins/sentrilog
 * Description:       Limit login attempts, add 2FA, Cloudflare Turnstile or reCAPTCHA, hide your login URL, and log every login. One light, privacy-first plugin.
 * Version:           1.3.2
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Md Rayhan Uddin
 * Author URI:        https://rayetun.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sentrilog
 * Domain Path:       /languages
 *
 * @package LoginSentinel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'RAYETUN_LOGIN_SENTINEL_VERSION',         '1.3.2' );
define( 'RAYETUN_LOGIN_SENTINEL_DB_VERSION',      '1.0.0' );
define( 'RAYETUN_LOGIN_SENTINEL_PLUGIN_FILE',     __FILE__ );
define( 'RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR',      plugin_dir_path( __FILE__ ) );
define( 'RAYETUN_LOGIN_SENTINEL_PLUGIN_URL',      plugin_dir_url( __FILE__ ) );
define( 'RAYETUN_LOGIN_SENTINEL_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Whether to show Pro upgrade UI (the "Go Pro" button and upgrade page).
 * Enabled now that SentriLog Pro is purchasable via Freemius. Only ship this
 * as true in a release once Pro is actually live, so the checkout links work.
 */
if ( ! defined( 'RAYETUN_LOGIN_SENTINEL_SHOW_PRO' ) ) {
	define( 'RAYETUN_LOGIN_SENTINEL_SHOW_PRO', true );
}

/**
 * Boot function — runs at plugins_loaded priority 1.
 *
 * Rayetun_LSN_Login_URL MUST be instantiated here (not in init) so it can
 * intercept wp-login.php requests and block wp-admin access before
 * WordPress fires its own auth redirect.
 */
function rayetun_login_sentinel_boot(): void {
	// Load install class and ensure all DB options exist on every load.
	require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-install.php';
	Rayetun_LSN_Install::maybe_upgrade();

	// NOTE: class-lsn-login-url.php (Phase 3B) is loaded inside
	// load_dependencies() below — it registers URL filters only.
	// The full request-interception feature will be built as a
	// standalone plugin in a future phase.

	// Boot main singleton — loads all other classes (require chain).
	Rayetun_Login_Sentinel::get_instance();

	// Rayetun_LSN_Login_URL MUST be instantiated here, during plugins_loaded, so it can
	// intercept the request (serve the custom slug / block wp-login.php) before
	// WordPress resolves the query. Instantiating it on 'init' would be too late.
	// The class file was loaded by Rayetun_Login_Sentinel::get_instance() above.
	Rayetun_LSN_Login_URL::get_instance();

	// Username enumeration: the users-sitemap filter must be in place before
	// core builds sitemap providers on init.
	Rayetun_LSN_Hardening::register_early_hooks();
}
add_action( 'plugins_loaded', 'rayetun_login_sentinel_boot', 1 );

/**
 * Main plugin singleton.
 */
final class Rayetun_Login_Sentinel {

	private static ?Rayetun_Login_Sentinel $instance = null;

	public static function get_instance(): Rayetun_Login_Sentinel {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->load_dependencies();
		$this->register_hooks();
	}

	private function load_dependencies(): void {
		// class-lsn-install.php already loaded in boot().
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-helpers.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-settings.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-activity-log.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-lockout.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-hardening.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-login-url.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-temp-links.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-notifications.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-pro-bridge.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-crypto.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-totp.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-2fa.php';
		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'includes/class-lsn-recaptcha.php';

		if ( is_admin() ) {
			require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/class-lsn-admin.php';
		}

		require_once RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'public/class-lsn-public.php';
	}

	private function register_hooks(): void {
		register_activation_hook(
			RAYETUN_LOGIN_SENTINEL_PLUGIN_FILE,
			array( 'Rayetun_LSN_Install', 'activate' )
		);
		register_deactivation_hook(
			RAYETUN_LOGIN_SENTINEL_PLUGIN_FILE,
			array( 'Rayetun_LSN_Install', 'deactivate' )
		);
		add_action( 'init', array( $this, 'init' ) );
	}

	public function init(): void {
		Rayetun_LSN_Settings::get_instance();
		Rayetun_LSN_Activity_Log::get_instance();
		Rayetun_LSN_Lockout::get_instance();
		Rayetun_LSN_Hardening::get_instance();
		// Rayetun_LSN_Login_URL is instantiated earlier, in rayetun_login_sentinel_boot(), so it
		// can intercept the login request in time.
		Rayetun_LSN_Temp_Links::get_instance();
		Rayetun_LSN_Notifications::get_instance();
		Rayetun_LSN_Pro_Bridge::get_instance();

		// Basic two-factor authentication. When Pro is active, its advanced 2FA
		// (a superset) takes over the entire flow, so the free handler stays out
		// of the way.
		if ( ! rayetun_login_sentinel_is_pro_active() ) {
			Rayetun_LSN_2FA::get_instance();
		}

		// CAPTCHA (reCAPTCHA + Cloudflare Turnstile) is a free feature that runs
		// for EVERYONE, Pro included — Pro must never remove a feature the free
		// plugin offers, so it does not replace this. Pro users get every
		// provider (including Turnstile) through this same module.
		Rayetun_LSN_Recaptcha::get_instance();

		if ( is_admin() ) {
			Rayetun_LSN_Admin::get_instance();
		}

		Rayetun_LSN_Public::get_instance();
	}
}
