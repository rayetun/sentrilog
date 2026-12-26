<?php
/**
 * Shared helper utilities.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Helpers
 *
 * Static utility methods used across the plugin.
 */
class Rayetun_LSN_Helpers {

	/**
	 * Allowlist of inline-SVG child elements for wp_kses(). The outer <svg>
	 * wrapper (with its viewBox) must be printed directly by the renderer, never
	 * passed through kses: wp_kses lowercases attribute names, turning viewBox
	 * into the invalid viewbox and breaking icon scaling. Pair this with
	 * self::svg_inner() and a hardcoded wrapper.
	 *
	 * @return array
	 */
	public static function svg_kses(): array {
		return array(
			'path'     => array( 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ),
			'polyline' => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ),
			'polygon'  => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
			'line'     => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true ),
			'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
			'rect'     => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
			'ellipse'  => array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true ),
			'g'        => array( 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
		);
	}

	/**
	 * Extract the inner markup of an inline-SVG icon string (everything between
	 * <svg …> and </svg>; the whole string when there is no wrapper) and write
	 * every shape with an explicit closing tag. Render as: a hardcoded
	 * <svg viewBox="0 0 24 24"> wrapper around
	 * wp_kses( self::svg_inner( $icon ), self::svg_kses() ).
	 *
	 * The closing tags matter: since WordPress 7.2, wp_kses() drops the slash
	 * from self-closing tags, so `<rect …/>` comes out as `<rect …>`. Inside an
	 * SVG an unclosed shape swallows the shapes after it, and only the first one
	 * renders. `<rect …></rect>` survives kses on every version.
	 *
	 * @param string $icon Inline-SVG markup, with or without the <svg> wrapper.
	 * @return string Inner markup with explicitly closed shapes.
	 */
	public static function svg_inner( string $icon ): string {
		$rayetun_lsn_inner = (string) $icon;
		if ( preg_match( '#<svg[^>]*>(.*)</svg>#is', $rayetun_lsn_inner, $rayetun_lsn_m ) ) {
			$rayetun_lsn_inner = $rayetun_lsn_m[1];
		}
		return (string) preg_replace(
			'#<(path|rect|line|circle|polyline|polygon|ellipse)\b([^>]*?)\s*/?>(?!\s*</\1>)#i',
			'<$1$2></$1>',
			$rayetun_lsn_inner
		);
	}

	/**
	 * Retrieve the real client IP address.
	 *
	 * SECURITY: Proxy headers (X-Forwarded-For, X-Real-IP, CF-Connecting-IP)
	 * are trivially spoofable by any client. Trusting them blindly lets an
	 * attacker evade lockouts (a new "IP" per request) or frame an innocent
	 * IP into being blocked. So the source is governed by the `rayetun_lsn_ip_source`
	 * setting:
	 *
	 *   - 'remote_addr'      Always the direct connection IP. Safest.
	 *   - 'cf_connecting_ip' Trust Cloudflare's header (pick only if you use CF).
	 *   - 'x_real_ip'        Trust X-Real-IP (reverse proxy).
	 *   - 'x_forwarded_for'  Trust the first X-Forwarded-For entry (load balancer).
	 *   - 'auto' (default)   Use REMOTE_ADDR, and only fall back to a proxy
	 *                        header when REMOTE_ADDR is itself a private/reserved
	 *                        address — i.e. the request came through a local
	 *                        proxy. A public attacker's REMOTE_ADDR is public,
	 *                        so their forged headers are ignored.
	 *
	 * The value is always validated; '0.0.0.0' is returned as a last resort so
	 * downstream code never receives an empty string.
	 *
	 * @return string IPv4 or IPv6 address.
	 */
	public static function get_client_ip(): string {
		$remote_addr = self::read_ip_header( 'REMOTE_ADDR' );
		$source      = (string) get_option( 'rayetun_lsn_ip_source', 'auto' );

		$header_map = array(
			'cf_connecting_ip' => 'HTTP_CF_CONNECTING_IP',
			'x_real_ip'        => 'HTTP_X_REAL_IP',
			'x_forwarded_for'  => 'HTTP_X_FORWARDED_FOR',
		);

		// Explicit proxy-header choices — trust the admin's configuration.
		if ( isset( $header_map[ $source ] ) ) {
			$ip = self::read_ip_header( $header_map[ $source ] );
			if ( '' !== $ip ) {
				return $ip;
			}
			return '' !== $remote_addr ? $remote_addr : '0.0.0.0';
		}

		// Automatic mode: only consult proxy headers when the direct
		// connection is from a private/reserved address (a local proxy).
		if ( 'auto' === $source && '' !== $remote_addr && self::is_private_ip( $remote_addr ) ) {
			foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR' ) as $header ) {
				$ip = self::read_ip_header( $header );
				if ( '' !== $ip ) {
					return $ip;
				}
			}
		}

		// Default / 'remote_addr' / auto with a public direct connection.
		return '' !== $remote_addr ? $remote_addr : '0.0.0.0';
	}

	/**
	 * Read and validate an IP from a $_SERVER header.
	 * For comma-separated lists (X-Forwarded-For) the first entry is used.
	 *
	 * @param string $header $_SERVER key.
	 * @return string Validated IP, or '' if none.
	 */
	private static function read_ip_header( string $header ): string {
		if ( empty( $_SERVER[ $header ] ) ) {
			return '';
		}
		$raw = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
		$ip  = trim( explode( ',', $raw )[0] );
		return self::is_valid_ip( $ip ) ? $ip : '';
	}

	/**
	 * Whether an IP is in a private or reserved range.
	 *
	 * @param string $ip IP address.
	 * @return bool
	 */
	public static function is_private_ip( string $ip ): bool {
		return false === filter_var(
			$ip,
			FILTER_VALIDATE_IP,
			FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
		) && false !== filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Validate an IP address (v4 or v6).
	 *
	 * @param string $ip Candidate IP string.
	 * @return bool
	 */
	public static function is_valid_ip( string $ip ): bool {
		return false !== filter_var(
			$ip,
			FILTER_VALIDATE_IP,
			FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
		)
		// Allow private/reserved ranges for local dev:
		|| false !== filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Anonymise an IP address for privacy-respecting storage.
	 *
	 * IPv4: last octet zeroed  (e.g. 203.0.113.0)
	 * IPv6: last 80 bits zeroed.
	 *
	 * @param string $ip Full IP address.
	 * @return string Anonymised IP.
	 */
	public static function anonymise_ip( string $ip ): string {
		if ( strpos( $ip, ':' ) !== false ) {
			// IPv6 — keep first 48 bits.
			$parts = explode( ':', $ip );
			return implode( ':', array_slice( $parts, 0, 3 ) ) . '::';
		}
		// IPv4.
		$parts    = explode( '.', $ip );
		$parts[3] = '0';
		return implode( '.', $parts );
	}

	/**
	 * Get the current page's user agent string, sanitised.
	 *
	 * @return string
	 */
	public static function get_user_agent(): string {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}
		return sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
	}

	/**
	 * Return a human-readable label for an event type slug.
	 *
	 * @param string $event_type Event type slug.
	 * @return string Translated label.
	 */
	public static function get_event_label( string $event_type ): string {
		$labels = array(
			'login_success'     => __( 'Login Successful', 'sentrilog' ),
			'login_failed'      => __( 'Login Failed', 'sentrilog' ),
			'logout'            => __( 'Logout', 'sentrilog' ),
			'lockout'           => __( 'Account Locked Out', 'sentrilog' ),
			'lockout_cleared'   => __( 'Lockout Cleared', 'sentrilog' ),
			'password_reset'    => __( 'Password Reset Requested', 'sentrilog' ),
			'password_changed'  => __( 'Password Changed', 'sentrilog' ),
			'2fa_success'       => __( '2FA Verified', 'sentrilog' ),     // Pro
			'2fa_failed'        => __( '2FA Failed', 'sentrilog' ),        // Pro
		);

		return $labels[ $event_type ] ?? ucwords( str_replace( '_', ' ', $event_type ) );
	}

	/**
	 * Return a CSS badge class for an event type.
	 *
	 * @param string $event_type Event type slug.
	 * @return string CSS class string.
	 */
	public static function get_event_badge_class( string $event_type ): string {
		$map = array(
			'login_success'    => 'lsn-badge--success',
			'logout'           => 'lsn-badge--info',
			'login_failed'     => 'lsn-badge--warning',
			'lockout'          => 'lsn-badge--danger',
			'password_reset'   => 'lsn-badge--info',
			'password_changed' => 'lsn-badge--warning',
		);

		return $map[ $event_type ] ?? 'lsn-badge--default';
	}

	/**
	 * Return a severity keyword (ok|warn|bad|info) for an event type.
	 * Used to colour the left stripe on activity-table rows.
	 *
	 * @param string $event_type Event type slug.
	 * @return string
	 */
	public static function get_event_severity( string $event_type ): string {
		$map = array(
			'login_success'       => 'ok',
			'logout'              => 'info',
			'login_failed'        => 'warn',
			'lockout'             => 'bad',
			'lockout_cleared'     => 'info',
			'password_reset'      => 'info',
			'password_changed'    => 'warn',
			'blocked_threat_feed' => 'bad',
			'temp_link_login'     => 'info',
			'session_expired'     => 'info',
			'2fa_failed'          => 'warn',
			'2fa_success'         => 'ok',
		);
		return $map[ $event_type ] ?? 'info';
	}

	/**
	 * Build a tiny inline-SVG sparkline (area + line) from a series of numbers.
	 * Colour is inherited from the parent via currentColor / CSS.
	 *
	 * @param int[] $values Series of values (2 or more).
	 * @param int   $width  SVG width.
	 * @param int   $height SVG height.
	 * @return string SVG markup, or '' when there is too little data.
	 */
	public static function sparkline( array $values, int $width = 120, int $height = 30 ): string {
		$values = array_values( array_map( 'floatval', $values ) );
		$count  = count( $values );
		if ( $count < 2 ) {
			return '';
		}

		$max   = max( $values );
		$min   = min( $values );
		$range = ( $max - $min ) ?: 1.0;
		$step  = $width / ( $count - 1 );

		$points = array();
		foreach ( $values as $i => $value ) {
			$x        = round( $i * $step, 2 );
			$y        = round( $height - ( ( $value - $min ) / $range ) * ( $height - 4 ) - 2, 2 );
			$points[] = $x . ',' . $y;
		}

		$line = 'M' . implode( ' L', $points );
		$area = $line . ' L' . $width . ',' . $height . ' L0,' . $height . ' Z';

		return '<svg class="lsn-spark" viewBox="0 0 ' . $width . ' ' . $height . '" preserveAspectRatio="none" aria-hidden="true">'
			. '<path class="lsn-spark__area" d="' . esc_attr( $area ) . '"/>'
			. '<path class="lsn-spark__line" d="' . esc_attr( $line ) . '"/></svg>';
	}

	/**
	 * Format a UTC datetime string for display using the site timezone.
	 *
	 * @param string $datetime_utc MySQL datetime in UTC.
	 * @return string Formatted date/time.
	 */
	public static function format_datetime( string $datetime_utc ): string {
		$dt = new DateTime( $datetime_utc, new DateTimeZone( 'UTC' ) );
		$dt->setTimezone( wp_timezone() );
		return $dt->format( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
	}

	/**
	 * Convert a number of minutes into a human-friendly string.
	 *
	 * @param int $minutes Duration in minutes.
	 * @return string E.g. "2 hours 15 minutes".
	 */
	public static function minutes_to_human( int $minutes ): string {
		if ( $minutes < 60 ) {
			// translators: %d: number of minutes
			return sprintf( _n( '%d minute', '%d minutes', $minutes, 'sentrilog' ), $minutes );
		}
		$hours   = intdiv( $minutes, 60 );
		$rem_min = $minutes % 60;

		// translators: %d: number of hours
		$hours_str = sprintf( _n( '%d hour', '%d hours', $hours, 'sentrilog' ), $hours );
		if ( 0 === $rem_min ) {
			return $hours_str;
		}
		// translators: %d: number of minutes
		$min_str = sprintf( _n( '%d minute', '%d minutes', $rem_min, 'sentrilog' ), $rem_min );

		// translators: 1: hours string, 2: minutes string
		return sprintf( __( '%1$s %2$s', 'sentrilog' ), $hours_str, $min_str );
	}

	/**
	 * Check if a given IP is in a list of IPs/CIDR ranges.
	 *
	 * @param string   $ip   IP to check.
	 * @param string[] $list Array of IPs or CIDR ranges.
	 * @return bool
	 */
	public static function ip_in_list( string $ip, array $list ): bool {
		foreach ( $list as $entry ) {
			$entry = trim( $entry );
			if ( '' === $entry ) {
				continue;
			}
			// Exact match.
			if ( $ip === $entry ) {
				return true;
			}
			// CIDR match.
			if ( strpos( $entry, '/' ) !== false ) {
				if ( self::ip_in_cidr( $ip, $entry ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Determine whether an IP falls within a CIDR range.
	 *
	 * @param string $ip   IP address.
	 * @param string $cidr CIDR notation, e.g. "192.168.1.0/24".
	 * @return bool
	 */
	public static function ip_in_cidr( string $ip, string $cidr ): bool {
		list( $subnet, $prefix ) = explode( '/', $cidr, 2 );
		$prefix = (int) $prefix;

		// IPv6.
		if ( strpos( $ip, ':' ) !== false ) {
			$ip_bin     = inet_pton( $ip );
			$subnet_bin = inet_pton( $subnet );
			if ( false === $ip_bin || false === $subnet_bin ) {
				return false;
			}
			$bits = 128 - $prefix;
			$ip_int     = gmp_import( $ip_bin );
			$subnet_int = gmp_import( $subnet_bin );
			$mask       = gmp_sub( gmp_pow( '2', 128 ), gmp_pow( '2', $bits ) );
			return gmp_cmp( gmp_and( $ip_int, $mask ), gmp_and( $subnet_int, $mask ) ) === 0;
		}

		// IPv4.
		$ip_long     = ip2long( $ip );
		$subnet_long = ip2long( $subnet );
		if ( false === $ip_long || false === $subnet_long ) {
			return false;
		}
		$mask = -1 << ( 32 - $prefix );
		return ( $ip_long & $mask ) === ( $subnet_long & $mask );
	}

	/**
	 * Sanitise a multi-line textarea of IPs/CIDRs.
	 *
	 * @param string $raw_input Raw textarea content.
	 * @return string[] Array of sanitised entries.
	 */
	public static function sanitise_ip_list( string $raw_input ): array {
		$lines = preg_split( '/[\r\n]+/', $raw_input );
		$clean = array();
		foreach ( $lines as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( '' !== $line && ( self::is_valid_ip( $line ) || strpos( $line, '/' ) !== false ) ) {
				$clean[] = $line;
			}
		}
		return array_unique( $clean );
	}

	/**
	 * Generate a cryptographically secure random token.
	 *
	 * @param int $length Token length in bytes (hex-encoded output will be double).
	 * @return string
	 */
	public static function generate_token( int $length = 16 ): string {
		return bin2hex( random_bytes( $length ) );
	}

	/**
	 * Check whether the current request appears to be an XML-RPC call.
	 *
	 * @return bool
	 */
	public static function is_xmlrpc_request(): bool {
		return defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST;
	}

	/**
	 * Return the plugin version string.
	 *
	 * @return string
	 */
	public static function get_version(): string {
		return RAYETUN_LOGIN_SENTINEL_VERSION;
	}
}
