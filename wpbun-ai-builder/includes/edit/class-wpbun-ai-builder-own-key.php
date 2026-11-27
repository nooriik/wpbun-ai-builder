<?php
/**
 * The owner's own Claude API key, kept on this site for the AI without a WPBun account (the free plugin).
 *
 * The key is stored in the option OPTION (autoload off), encrypted with sodium's secretbox under a key derived from
 * WordPress's `auth` salt (HKDF-SHA256, with this plugin's own label). Without sodium nothing is stored. Only a hint
 * (`sk-ant-…abcd`) ever leaves this class for a screen; the key itself is read only by the signed client
 * (WPBun_AI_Builder_Wpbun_Client), which sends it to WPBun with each AI request. WPBun uses it for that one request
 * and does not keep it. Changing the salts makes the stored key unreadable: the owner saves it again.
 *
 * With a WPBun account (Pro) the key is kept at WPBun instead, and this one is not sent.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The owner's Claude key on this site.
 */
final class WPBun_AI_Builder_Own_Key {

	const OPTION = WPBun_AI_Builder_Options::OWN_KEY;

	/**
	 * What a Claude API key looks like (WPBun checks the same shape).
	 */
	const PATTERN = '/^sk-ant-[A-Za-z0-9_-]{20,300}$/';

	/**
	 * The label of the derived key, so no other use of the salt gives the same one.
	 */
	const INFO = 'wpbun-ai-builder/own-key/v1';

	/**
	 * Whether this PHP can encrypt the key. Without it the key is never stored.
	 */
	public static function can_store(): bool {
		return function_exists( 'sodium_crypto_secretbox' ) && function_exists( 'sodium_crypto_secretbox_open' ) && function_exists( 'wp_salt' );
	}

	/**
	 * Whether a value has the shape of a Claude API key.
	 *
	 * @param mixed $key The value.
	 */
	public static function valid( $key ): bool {
		return is_string( $key ) && 1 === preg_match( self::PATTERN, $key );
	}

	/**
	 * The masked form of a key: `sk-ant-…` and its last four characters.
	 *
	 * @param string $key The key.
	 */
	public static function mask( string $key ): string {
		return 'sk-ant-…' . substr( $key, -4 );
	}

	/**
	 * Encrypt and store a key. The caller checked the shape and has the owner's consent.
	 *
	 * @param string $key The key.
	 * @return true|WP_Error
	 */
	public static function store( string $key ) {
		if ( ! self::valid( $key ) ) {
			return new WP_Error( 'wpbun_own_key_shape', 'Not a Claude API key.' );
		}
		if ( ! self::can_store() ) {
			return new WP_Error( 'wpbun_own_key_sodium', 'This PHP cannot encrypt the key.' );
		}
		$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$secret = self::secret();
		$box    = sodium_crypto_secretbox( $key, $nonce, $secret );
		sodium_memzero( $secret );
		update_option(
			self::OPTION,
			array(
				'v'     => 1,
				'box'   => base64_encode( $nonce . $box ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Stores the encrypted bytes as text.
				'hint'  => self::mask( $key ),
				'saved' => time(),
			),
			false
		);

		return true;
	}

	/**
	 * The stored key, decrypted, or '' when there is none or it cannot be read (other salts, a changed option).
	 */
	public static function key(): string {
		$stored = self::stored();
		if ( null === $stored || ! self::can_store() ) {
			return '';
		}
		$raw = base64_decode( $stored['box'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Reads the encrypted bytes back.
		if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}
		$secret = self::secret();
		$key    = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), $secret );
		sodium_memzero( $secret );

		return is_string( $key ) && self::valid( $key ) ? $key : '';
	}

	/**
	 * What a screen may show: whether a key is saved, its hint and the date. Never the key.
	 *
	 * @return array{saved: bool, hint: string, date: string}
	 */
	public static function view(): array {
		$stored = self::stored();
		$ok     = null !== $stored && '' !== self::key();

		return array(
			'saved' => $ok,
			'hint'  => $ok ? $stored['hint'] : '',
			'date'  => $ok && ! empty( $stored['saved'] ) ? (string) wp_date( (string) get_option( 'date_format' ), (int) $stored['saved'] ) : '',
		);
	}

	/**
	 * Forget the key.
	 */
	public static function remove(): void {
		delete_option( self::OPTION );
	}

	/**
	 * The stored record, or null when there is none of the right shape.
	 *
	 * @return array|null
	 */
	private static function stored() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) || ! is_string( $stored['box'] ?? null ) || ! is_string( $stored['hint'] ?? null ) || 1 !== preg_match( '/^sk-ant-…[A-Za-z0-9_-]{4}$/u', $stored['hint'] ) ) {
			return null;
		}

		return $stored;
	}

	/**
	 * The encryption key: HKDF-SHA256 of WordPress's `auth` salt, with this plugin's label.
	 */
	private static function secret(): string {
		return hash_hkdf( 'sha256', (string) wp_salt( 'auth' ), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, self::INFO );
	}
}
