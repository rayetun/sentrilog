<?php
/**
 * TOTP (Time-based One-Time Password) implementation.
 *
 * Implements RFC 6238 (TOTP) and RFC 4226 (HOTP) without any
 * external dependencies. Compatible with Google Authenticator,
 * Authy, Microsoft Authenticator, and all standard TOTP apps.
 *
 * @package LoginSentinel
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_TOTP
 */
class Rayetun_LSN_TOTP {

	/** Time step in seconds (30 is the standard). */
	const TIME_STEP = 30;

	/** Number of digits in the OTP. */
	const DIGITS = 6;

	/** Allowed time drift in steps (±1 = ±30 seconds). */
	const DRIFT = 1;

	/** Base32 alphabet. */
	const BASE32_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	/**
	 * Generate a cryptographically secure random secret key.
	 * Returns a Base32-encoded string compatible with all TOTP apps.
	 *
	 * @param int $length Number of bytes of entropy (16 = 128-bit secret).
	 * @return string Base32-encoded secret.
	 */
	public static function generate_secret( int $length = 16 ): string {
		$random = random_bytes( $length );
		return self::base32_encode( $random );
	}

	/**
	 * Verify a TOTP code against a secret.
	 * Checks the current window plus ±DRIFT windows to allow for
	 * slight clock differences between server and authenticator app.
	 *
	 * @param string $secret Base32-encoded secret.
	 * @param string $code   6-digit code submitted by user.
	 * @return bool
	 */
	public static function verify( string $secret, string $code ): bool {
		return null !== self::match_step( $secret, $code );
	}

	/**
	 * Verify a code and return the time step it matched, so callers can
	 * refuse a code that was already used (replay protection).
	 *
	 * @since 1.3.1
	 *
	 * @param string $secret Base32-encoded secret.
	 * @param string $code   Submitted code.
	 * @return int|null Matched time step, or null if the code is not valid.
	 */
	public static function match_step( string $secret, string $code ): ?int {
		// Sanitise: strip spaces, ensure numeric.
		$code = preg_replace( '/\D/', '', $code );

		if ( strlen( $code ) !== self::DIGITS ) {
			return null;
		}

		$secret_bytes = self::base32_decode( $secret );
		if ( false === $secret_bytes ) {
			return null;
		}

		$time_step = (int) floor( time() / self::TIME_STEP );

		for ( $i = -self::DRIFT; $i <= self::DRIFT; $i++ ) {
			$generated = self::generate_otp( $secret_bytes, $time_step + $i );
			if ( hash_equals( $generated, $code ) ) {
				return $time_step + $i;
			}
		}

		return null;
	}

	/**
	 * Generate the current TOTP code for a given secret.
	 * Used for testing/display purposes only — never store the output.
	 *
	 * @param string $secret Base32-encoded secret.
	 * @return string 6-digit code.
	 */
	public static function get_current_code( string $secret ): string {
		$secret_bytes = self::base32_decode( $secret );
		if ( false === $secret_bytes ) {
			return '000000';
		}
		$time_step = (int) floor( time() / self::TIME_STEP );
		return self::generate_otp( $secret_bytes, $time_step );
	}

	/**
	 * Build the otpauth:// URI used to generate QR codes.
	 * This URI is scanned by authenticator apps to set up TOTP.
	 *
	 * @param string $secret      Base32-encoded secret.
	 * @param string $account     User identifier (email or username).
	 * @param string $issuer      Site/plugin name shown in the app.
	 * @return string otpauth URI.
	 */
	public static function get_otpauth_uri( string $secret, string $account, string $issuer ): string {
		return sprintf(
			'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
			rawurlencode( $issuer ),
			rawurlencode( $account ),
			rawurlencode( $secret ),
			rawurlencode( $issuer ),
			self::DIGITS,
			self::TIME_STEP
		);
	}

	// NOTE: QR codes are generated locally in the browser from the otpauth URI
	// (see Rayetun_LSN_2FA::render_profile_section) so the shared secret is never
	// sent to any third-party image service.

	// ── Internal helpers ──────────────────────────────────────────────────

	/**
	 * Generate a single HOTP value for a given counter.
	 *
	 * @param string $secret_bytes Raw binary secret.
	 * @param int    $counter      Time step counter.
	 * @return string Zero-padded OTP string.
	 */
	private static function generate_otp( string $secret_bytes, int $counter ): string {
		// Pack counter as 64-bit big-endian.
		$time_bytes = pack( 'N*', 0 ) . pack( 'N*', $counter );

		// HMAC-SHA1.
		$hash = hash_hmac( 'sha1', $time_bytes, $secret_bytes, true );

		// Dynamic truncation.
		$offset = ord( $hash[19] ) & 0x0F;
		$code   = (
			( ( ord( $hash[ $offset ] ) & 0x7F ) << 24 ) |
			( ( ord( $hash[ $offset + 1 ] ) & 0xFF ) << 16 ) |
			( ( ord( $hash[ $offset + 2 ] ) & 0xFF ) << 8 ) |
			( ord( $hash[ $offset + 3 ] ) & 0xFF )
		) % ( 10 ** self::DIGITS );

		return str_pad( (string) $code, self::DIGITS, '0', STR_PAD_LEFT );
	}

	/**
	 * Encode binary data as Base32.
	 *
	 * @param string $data Binary string.
	 * @return string Base32-encoded string.
	 */
	private static function base32_encode( string $data ): string {
		$alphabet = self::BASE32_CHARS;
		$binary   = '';

		foreach ( str_split( $data ) as $char ) {
			$binary .= str_pad( decbin( ord( $char ) ), 8, '0', STR_PAD_LEFT );
		}

		$encoded = '';
		foreach ( str_split( $binary, 5 ) as $chunk ) {
			$encoded .= $alphabet[ bindec( str_pad( $chunk, 5, '0', STR_PAD_RIGHT ) ) ];
		}

		// Pad to multiple of 8.
		$pad_len = ( 8 - ( strlen( $encoded ) % 8 ) ) % 8;
		return $encoded . str_repeat( '=', $pad_len );
	}

	/**
	 * Decode a Base32-encoded string to binary.
	 *
	 * @param string $data Base32 string.
	 * @return string|false Binary data or false on invalid input.
	 */
	private static function base32_decode( string $data ) {
		$data     = strtoupper( rtrim( $data, '=' ) );
		$alphabet = self::BASE32_CHARS;
		$binary   = '';

		foreach ( str_split( $data ) as $char ) {
			$pos = strpos( $alphabet, $char );
			if ( false === $pos ) {
				return false;
			}
			$binary .= str_pad( decbin( $pos ), 5, '0', STR_PAD_LEFT );
		}

		$result = '';
		foreach ( str_split( $binary, 8 ) as $chunk ) {
			if ( strlen( $chunk ) === 8 ) {
				$result .= chr( bindec( $chunk ) );
			}
		}

		return $result;
	}
}
