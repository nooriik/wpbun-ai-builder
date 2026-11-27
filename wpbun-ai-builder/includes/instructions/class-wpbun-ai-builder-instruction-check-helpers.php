<?php
/**
 * The checks every instruction of protocol 1 shares: a design slug, a page address, a plain text, the content of a
 * section, and how a value is shown in an error message. Pure PHP: no WordPress function is used here.
 *
 * A check takes `$at` (where the value is in the request) and `$fail` (records an error: at, code, message). It
 * answers the clean value, or null after it recorded what is wrong.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared checks of the instruction protocol.
 */
final class WPBun_AI_Builder_Instruction_Check_Helpers {

	/**
	 * Whether a value is a JSON object: an array that is not a list. An empty array counts as a list here.
	 *
	 * @param mixed $value What was sent.
	 */
	public static function is_object( $value ): bool {
		return is_array( $value ) && ! WPBun_AI_Builder_Text::is_list( $value );
	}

	/**
	 * Whether a value is a map of content: a JSON object, or an empty array (PHP cannot tell `{}` from `[]`).
	 *
	 * @param mixed $value What was sent.
	 */
	public static function is_map( $value ): bool {
		return is_array( $value ) && ( array() === $value || ! WPBun_AI_Builder_Text::is_list( $value ) );
	}

	/**
	 * Whether a value is a list with at least one item and at most so many.
	 *
	 * @param mixed $value What was sent.
	 * @param int   $max   Most items.
	 */
	public static function is_filled_list( $value, int $max = PHP_INT_MAX ): bool {
		return is_array( $value ) && WPBun_AI_Builder_Text::is_list( $value ) && array() !== $value && count( $value ) <= $max;
	}

	/**
	 * A design slug this site has.
	 *
	 * @param mixed    $value   What was sent.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 * @return string|null
	 */
	public static function design( $value, string $at, callable $fail, array $designs ) {
		if ( ! is_string( $value ) || 1 !== preg_match( '/^[a-z0-9][a-z0-9-]{1,60}$/', $value ) ) {
			$fail( $at, 'bad_value', 'design must be the slug of a design this site has.' );

			return null;
		}
		if ( ! isset( $designs[ $value ] ) ) {
			$fail( $at, 'unknown_design', 'This site has no design ' . $value . '. Update the WPBun AI Builder plugin.' );

			return null;
		}

		return $value;
	}

	/**
	 * A page address: `about` or `services/ev-charger-installation` (at most three levels).
	 *
	 * @param mixed    $value What was sent.
	 * @param string   $at    Where it is in the request.
	 * @param callable $fail  Records an error.
	 * @return string|null
	 */
	public static function page_slug( $value, string $at, callable $fail ) {
		if ( ! is_string( $value ) || 1 !== preg_match( '/^[a-z0-9][a-z0-9-]{0,80}(\/[a-z0-9][a-z0-9-]{0,80}){0,2}$/', $value ) ) {
			$fail( $at, 'bad_slug', 'A page address is lowercase letters, digits and hyphens, for example about or services/rewiring.' );

			return null;
		}

		return $value;
	}

	/**
	 * Plain text of a sensible length, without control characters.
	 *
	 * @param mixed    $value What was sent.
	 * @param int      $max   Most characters.
	 * @param string   $at    Where it is in the request.
	 * @param callable $fail  Records an error.
	 * @param bool     $empty Whether an empty text is fine.
	 * @return string|null
	 */
	public static function text( $value, int $max, string $at, callable $fail, bool $empty = false ) {
		if ( ! is_string( $value ) || ! self::showable( $value ) ) {
			$fail( $at, 'bad_text', 'This must be plain text.' );

			return null;
		}
		$value = trim( $value );
		if ( ( '' === $value && ! $empty ) || WPBun_AI_Builder_Text::length( $value ) > $max ) {
			$fail( $at, 'bad_text', '' === $value ? 'This text is empty.' : 'This text is longer than ' . $max . ' characters.' );

			return null;
		}

		return $value;
	}

	/**
	 * What is wrong with the content of a section, or null. Content is words, numbers, true/false, lists and maps:
	 * at most 8 levels deep, 2,000 values, 20,000 bytes a text.
	 *
	 * @param mixed $value One value of the content.
	 * @param int   $depth How deep we are.
	 * @param int   $nodes By reference: values seen so far.
	 * @return string|null
	 */
	public static function content_problem( $value, int $depth, int &$nodes ) {
		if ( ++$nodes > 2000 ) {
			return 'The content of one section holds more than 2,000 values.';
		}
		if ( is_array( $value ) ) {
			if ( $depth >= 8 ) {
				return 'The content is nested more than 8 levels deep.';
			}
			foreach ( $value as $key => $inner ) {
				if ( is_string( $key ) && 1 !== preg_match( '/^[A-Za-z0-9][A-Za-z0-9_-]{0,60}$/', $key ) ) {
					return 'A content field has a name that is not allowed: ' . self::show( $key ) . '.';
				}
				$why = self::content_problem( $inner, $depth + 1, $nodes );
				if ( null !== $why ) {
					return $why;
				}
			}

			return null;
		}
		if ( is_string( $value ) ) {
			if ( strlen( $value ) > 20000 ) {
				return 'A text in the content is longer than 20,000 bytes.';
			}

			return self::showable( $value ) ? null : 'A text in the content holds characters that cannot be shown.';
		}

		return null === $value || is_bool( $value ) || is_int( $value ) || is_float( $value ) ? null : 'The content holds a value that is not text, a number, true or false.';
	}

	/**
	 * A value shown in an error message: short, and never anything but plain characters.
	 *
	 * @param mixed $value The value.
	 */
	public static function show( $value ): string {
		return is_string( $value ) || is_int( $value ) ? substr( (string) preg_replace( '/[^A-Za-z0-9_.\/-]/', '?', (string) $value ), 0, 40 ) : gettype( $value );
	}

	/**
	 * Whether a text is valid UTF-8 without control characters.
	 *
	 * @param string $value A text.
	 */
	private static function showable( string $value ): bool {
		return 1 !== preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value ) && 1 === preg_match( '//u', $value );
	}
}
