<?php
/**
 * Login URL Change — hides wp-login.php behind a custom slug.
 *
 * When a slug is configured, the default login endpoints (wp-login.php and
 * the logged-out /wp-admin redirect target) are blocked and the login form is
 * served only from the custom slug, e.g. https://example.com/my-secret-login/.
 *
 * A recovery URL (built from the raw site URL + a secret key) always reaches
 * the real wp-login.php, so an administrator can regain access even if they
 * forget the slug.
 *
 * STANDALONE-READY: Zero dependencies on other SentriLog classes.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rayetun_LSN_Login_URL {

	private static ?Rayetun_LSN_Login_URL $instance = null;

	const OPTION_SLUG     = 'rayetun_lsn_login_url_slug';
	const OPTION_REDIRECT = 'rayetun_lsn_login_url_redirect';
	const OPTION_RECOVERY = 'rayetun_lsn_login_url_recovery_key';
	const RECOVERY_PARAM  = 'rayetun_lsn_recover';

	/** Slugs that would collide with core and are never allowed. */
	const RESERVED_SLUGS = array( 'wp-login', 'wp-login.php', 'wp-admin', 'admin', 'login', 'wp-content', 'wp-includes' );

	/** Whether the current request should be served the login page. */
	private bool $serve_login = false;

	public static function get_instance(): Rayetun_LSN_Login_URL {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Feature is off unless a valid slug is configured — leave core login untouched.
		if ( ! $this->is_active() ) {
			return;
		}

		// Route the request: decide whether to serve the slug or block the default endpoint.
		// Runs at plugins_loaded:99 — later than the boot priority (1) that instantiates us,
		// so the hook is guaranteed to fire.
		add_action( 'plugins_loaded', array( $this, 'route_request' ), 99 );

		// Serve the login page (if flagged) once WordPress is fully loaded and
		// pluggable functions are available — but before the main query/404.
		add_action( 'wp_loaded', array( $this, 'maybe_serve_login' ) );

		// Rewrite every login/logout URL WordPress generates to the custom slug.
		add_filter( 'site_url', array( $this, 'filter_site_url' ), 10, 2 );
		add_filter( 'network_site_url', array( $this, 'filter_site_url' ), 10, 2 );
		add_filter( 'wp_redirect', array( $this, 'filter_redirect' ), 10, 1 );
		add_filter( 'login_url', array( $this, 'filter_generic_url' ), 10, 1 );
		add_filter( 'logout_url', array( $this, 'filter_generic_url' ), 10, 1 );
		add_filter( 'lostpassword_url', array( $this, 'filter_generic_url' ), 10, 1 );
		add_filter( 'register_url', array( $this, 'filter_generic_url' ), 10, 1 );
	}

	// ── Settings getters ──────────────────────────────────────────────────

	public function get_slug(): string {
		$raw  = (string) get_option( self::OPTION_SLUG, '' );
		$slug = strtolower( preg_replace( '/[^a-zA-Z0-9\-]/', '', trim( $raw, '/ ' ) ) );
		if ( '' === $slug || in_array( $slug, self::RESERVED_SLUGS, true ) ) {
			return '';
		}
		return $slug;
	}

	public function is_active(): bool {
		return '' !== $this->get_slug();
	}

	public function get_redirect_url(): string {
		$saved = trim( (string) get_option( self::OPTION_REDIRECT, '' ) );
		return '' !== $saved ? $saved : home_url( '/' );
	}

	public function get_login_url(): string {
		return home_url( '/' . $this->get_slug() . '/' );
	}

	public function get_recovery_key(): string {
		$key = (string) get_option( self::OPTION_RECOVERY, '' );
		if ( '' === $key ) {
			$key = wp_generate_password( 32, false );
			update_option( self::OPTION_RECOVERY, $key, false );
		}
		return $key;
	}

	public function regenerate_recovery_key(): string {
		$key = wp_generate_password( 32, false );
		update_option( self::OPTION_RECOVERY, $key, false );
		return $key;
	}

	/**
	 * Recovery URL — always points at the REAL wp-login.php (built from the raw
	 * site URL option so our own URL filters can't rewrite it), carrying the
	 * secret recovery key. Bookmark this to guarantee access.
	 */
	public function get_recovery_url(): string {
		$base = rtrim( (string) get_option( 'siteurl' ), '/' ) . '/wp-login.php';
		return add_query_arg( self::RECOVERY_PARAM, $this->get_recovery_key(), $base );
	}

	// ── Request routing ───────────────────────────────────────────────────

	/**
	 * Decide what to do with the current front-end request.
	 * Sets $serve_login when the custom slug is requested; blocks and redirects
	 * when someone hits the default login endpoint without authorisation.
	 */
	public function route_request(): void {
		// Never interfere with AJAX, cron, CLI, or REST — those are governed by
		// capability checks and the rewritten login_url filter.
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}

		$req_path = $this->current_request_path();

		// A logged-out visit to wp-admin would be sent to wp_login_url(), which
		// is the custom slug: that would reveal it. Send it to the redirect
		// target instead. admin-post.php keeps working for its nopriv actions.
		if ( is_admin() ) {
			$rayetun_lsn_script = isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';
			if ( ! is_user_logged_in() && 'admin-post.php' !== $rayetun_lsn_script ) {
				nocache_headers();
				wp_safe_redirect( $this->get_redirect_url(), 302 );
				exit;
			}
			return;
		}

		// Single site: wp-signup.php and wp-register.php only redirect to the
		// registration page, which is on the custom slug. Hide them too.
		if ( ! is_multisite() && in_array( $req_path, array( 'wp-signup.php', 'wp-register.php' ), true ) ) {
			nocache_headers();
			wp_safe_redirect( $this->get_redirect_url(), 302 );
			exit;
		}

		$slug = $this->get_slug();

		// 1) Request to the custom slug → serve the login page.
		// The login form's own URLs are produced by the filtered site_url(),
		// so no $_SERVER rewriting is needed here.
		if ( $req_path === $slug ) {
			$this->serve_login = true;
			return;
		}

		// 2) Request to the default login endpoint → block unless authorised.
		$pagenow_login = isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'];
		$path_login    = ( 'wp-login' === $req_path ) || ( false !== strpos( $req_path, 'wp-login.php' ) );

		if ( $pagenow_login || $path_login ) {
			// Recovery key grants access to the real login page.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET[ self::RECOVERY_PARAM ] ) ) {
				$provided = sanitize_text_field( wp_unslash( $_GET[ self::RECOVERY_PARAM ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( hash_equals( $this->get_recovery_key(), $provided ) ) {
					return;
				}
			}

			// Allow a small set of safe actions that must keep working.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
			$allowed_actions = array( 'logout', 'postpass', 'rp', 'resetpass', 'confirmaction' );
			if ( in_array( $action, $allowed_actions, true ) ) {
				return;
			}

			// Otherwise, hide it.
			nocache_headers();
			wp_safe_redirect( $this->get_redirect_url(), 302 );
			exit;
		}
	}

	/**
	 * Serve the real wp-login.php for a custom-slug request.
	 */
	public function maybe_serve_login(): void {
		if ( ! $this->serve_login ) {
			return;
		}
		global $pagenow, $error, $interim_login, $action, $user_login; // phpcs:ignore

		$pagenow = 'wp-login.php';

		require_once ABSPATH . 'wp-login.php';
		exit;
	}

	// ── URL rewriting ─────────────────────────────────────────────────────

	/**
	 * @param string $url  Generated URL.
	 * @param string $path Requested path (unused; kept for filter signature).
	 * @return string
	 */
	public function filter_site_url( $url, $path = '' ): string {
		return $this->rewrite_login_url( (string) $url );
	}

	/**
	 * @param string $location Redirect target.
	 * @return string
	 */
	public function filter_redirect( $location ): string {
		return $this->rewrite_login_url( (string) $location );
	}

	/**
	 * @param string $url Generated login/logout/lostpassword/register URL.
	 * @return string
	 */
	public function filter_generic_url( $url ): string {
		return $this->rewrite_login_url( (string) $url );
	}

	/**
	 * Replace a wp-login.php URL with the custom slug URL, preserving the query
	 * string. Recovery URLs are left untouched so they keep reaching core login.
	 *
	 * @param string $url Candidate URL.
	 * @return string
	 */
	private function rewrite_login_url( string $url ): string {
		if ( false === strpos( $url, 'wp-login.php' ) ) {
			return $url;
		}
		// Never rewrite the recovery URL.
		if ( false !== strpos( $url, self::RECOVERY_PARAM . '=' ) ) {
			return $url;
		}

		$parts = explode( '?', $url, 2 );
		$new   = trailingslashit( $this->get_login_url() );

		if ( isset( $parts[1] ) && '' !== $parts[1] ) {
			return $new . '?' . $parts[1];
		}
		return $new;
	}

	// ── Helpers ───────────────────────────────────────────────────────────

	/**
	 * The current request path, relative to the site's home path, trimmed of slashes.
	 *
	 * @return string
	 */
	private function current_request_path(): string {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$path        = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		$path        = trim( rawurldecode( $path ), '/' );

		$home_path = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		$home_path = trim( $home_path, '/' );

		if ( '' !== $home_path && 0 === strpos( $path, $home_path ) ) {
			$path = trim( substr( $path, strlen( $home_path ) ), '/' );
		}

		return $path;
	}
}
