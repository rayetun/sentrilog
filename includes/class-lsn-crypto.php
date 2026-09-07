<?php
/**
 * Symmetric encryption helper for secrets stored at rest (e.g. TOTP seeds).
 *
 * Uses libsodium (bundled with PHP 7.2+) with a key derived from the site's
 * secret salts, so a database dump alone never exposes a usable 2FA secret.
 * Values are self-describing: encrypted strings carry a version prefix, and
 * legacy plaintext values are returned unchanged by decrypt() so existing
 * installs keep working and are re-encrypted on the next save.
 *
 * @package LoginSentinel
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Crypto
 */
class Rayetun_LSN_Crypto {

	/** Marker identifying a value encrypted by this class (v1). */
	const PREFIX = 'lsnenc1:';

	/**
	 * Derive the 32-byte encryption key from the site's secret salts.
	 * Stable for the life of the site's keys, so no key needs to be stored.
	 *
	 * @return string 32 raw bytes.
	 */
	private static function key(): string {
		return sodium_crypto_generichash( wp_salt( 'secure_auth' ) . '|' . wp_salt( 'auth' ), '', 32 );
	}

	/**
	 * Whether libsodium secretbox is available.
	 *
	 * @return bool
	 */
	public static function available(): bool {
		return function_exists( 'sodium_crypto_secretbox' ) && defined( 'SODIUM_CRYPTO_SECRETBOX_NONCEBYTES' );
	}

	/**
	 * Encrypt a plaintext string. Returns a prefixed, base64 token.
	 * If encryption is unavailable, the plaintext is returned unchanged.
	 *
	 * @param string $plain Plaintext.
	 * @return string
	 */
	public static function encrypt( string $plain ): string {
		if ( '' === $plain || ! self::available() ) {
			return $plain;
		}
		$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = sodium_crypto_secretbox( $plain, $nonce, self::key() );
		return self::PREFIX . base64_encode( $nonce . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt a value produced by encrypt(). Legacy (unprefixed) plaintext is
	 * returned unchanged; an undecryptable value returns ''.
	 *
	 * @param string $stored Stored value.
	 * @return string
	 */
	public static function decrypt( string $stored ): string {
		if ( '' === $stored || 0 !== strpos( $stored, self::PREFIX ) ) {
			return $stored; // Legacy plaintext or empty.
		}
		if ( ! self::available() ) {
			return '';
		}
		$raw = base64_decode( substr( $stored, strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}
		$nonce  = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain  = sodium_crypto_secretbox_open( $cipher, $nonce, self::key() );
		return false === $plain ? '' : $plain;
	}

	/**
	 * Whether a stored value is already encrypted by this class.
	 *
	 * @param string $value Stored value.
	 * @return bool
	 */
	public static function is_encrypted( string $value ): bool {
		return 0 === strpos( $value, self::PREFIX );
	}
}
