<?php
/**
 * The single rules of the brief: a colour as a hex code, an email address, a phone number, one line of plain text.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The single rules of the brief.
 */
final class WPBun_AI_Builder_Brief_Validators {

	/**
	 * `#1a2b3c` from `#1A2B3C`, `1a2b3c` or `#abc`; null for anything else.
	 *
	 * @param string $value What was typed.
	 * @return string|null
	 */
	public static function hex( string $value ) {
		$value = trim( $value );
		$clean = sanitize_hex_color( '#' === substr( $value, 0, 1 ) ? $value : '#' . $value );
		if ( ! is_string( $clean ) || '' === $clean ) {
			return null;
		}
		$clean = strtolower( $clean );
		if ( 4 === strlen( $clean ) ) {
			$clean = '#' . $clean[1] . $clean[1] . $clean[2] . $clean[2] . $clean[3] . $clean[3];
		}

		return $clean;
	}

	/**
	 * Why an email address cannot be used, or null. Empty is fine.
	 *
	 * @param string $email The address.
	 * @return string|null
	 */
	public static function email_error( string $email ) {
		if ( '' === $email ) {
			return null;
		}
		if ( WPBun_AI_Builder_Text::length( $email ) > 120 ) {
			return __( 'Keep the email address under 120 characters.', 'wpbun-ai-builder' );
		}
		if ( 1 !== preg_match( '/^[^\s"\'<>\\\\@,;]+@[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}$/i', $email ) || ! is_email( $email ) ) {
			return __( 'That does not look like an email address. Check it, or leave it empty.', 'wpbun-ai-builder' );
		}

		return null;
	}

	/**
	 * Why a phone number cannot be used, or null. It is kept as typed: only its characters and length are checked
	 * (5 to 15 digits, an extension allowed).
	 *
	 * @param string $phone The number.
	 * @return string|null
	 */
	public static function phone_error( string $phone ) {
		if ( '' === $phone ) {
			return null;
		}
		if ( WPBun_AI_Builder_Text::length( $phone ) > 30 ) {
			return __( 'Keep the phone number under 30 characters.', 'wpbun-ai-builder' );
		}
		$bad = __( 'That does not look like a phone number. Use digits, spaces and + ( ) - only, or leave it empty.', 'wpbun-ai-builder' );
		if ( 1 !== preg_match( '/^\+?[\d\s().\/-]+(?:\s*(?:ext\.?|x)\s*\d{1,6})?$/i', $phone ) ) {
			return $bad;
		}
		$digits = strlen( (string) preg_replace( '/\D/', '', (string) preg_replace( '/\s*(?:ext\.?|x)\s*\d{1,6}$/i', '', $phone ) ) );

		return $digits >= 5 && $digits <= 15 ? null : $bad;
	}

	/**
	 * One line of plain text: tags, line breaks and doubled spaces removed.
	 *
	 * @param mixed $value What was posted.
	 */
	public static function line( $value ): string {
		return is_string( $value ) ? trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( $value ) ) ) : '';
	}
}
