<?php
/**
 * Small sums on text that several parts of the plugin need: how long, lower case, a capital first, a cut, the
 * words of a piece of markup. Each counts characters, not bytes, when PHP has mbstring, and falls back to bytes
 * when it has not. No WordPress function is called, so the class loads in a plain PHP test.
 *
 * Before these were one class, the same few lines stood in six files. Where two of them did not do exactly the
 * same, both ways are kept here under their own name (cut and cut_words; the `$most` of upper_first).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text helpers.
 */
final class WPBun_AI_Builder_Text {

	/**
	 * How many characters a text has.
	 *
	 * @param string $text The text.
	 */
	public static function length( string $text ): int {
		return function_exists( 'mb_strlen' ) ? (int) mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}

	/**
	 * A text in lower case.
	 *
	 * @param string $text The text.
	 */
	public static function lower( string $text ): string {
		return function_exists( 'mb_strtolower' ) ? (string) mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * A text with a capital first letter.
	 *
	 * @param string   $text The text.
	 * @param int|null $most The most characters kept after the first, null for all of them.
	 */
	public static function upper_first( string $text, ?int $most = null ): string {
		if ( ! function_exists( 'mb_substr' ) || ! function_exists( 'mb_strtoupper' ) ) {
			return ucfirst( $text );
		}

		return mb_strtoupper( mb_substr( $text, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $text, 1, $most, 'UTF-8' );
	}

	/**
	 * The first characters of a text, cut wherever the limit falls.
	 *
	 * @param string $text The text.
	 * @param int    $max  The most characters.
	 */
	public static function cut( string $text, int $max ): string {
		return function_exists( 'mb_substr' ) ? (string) mb_substr( $text, 0, $max, 'UTF-8' ) : substr( $text, 0, $max );
	}

	/**
	 * A text no longer than the limit, cut at the last space before it, without a comma or the like at its end. A
	 * text that fits comes back as it is.
	 *
	 * @param string $text The text.
	 * @param int    $max  The most characters.
	 */
	public static function cut_words( string $text, int $max ): string {
		if ( self::length( $text ) <= $max ) {
			return $text;
		}
		$short = self::cut( $text, $max );
		$space = strrpos( $short, ' ' );

		return rtrim( false === $space ? $short : substr( $short, 0, $space ), ' ,;:' );
	}

	/**
	 * The words of a piece of markup: scripts and styles left out, tags removed, entities decoded, white space
	 * folded into single spaces.
	 *
	 * @param string $html The markup.
	 */
	public static function plain( string $html ): string {
		$html = (string) preg_replace( '/<(script|style|noscript|template)\b[^>]*>.*?<\/\1>/is', ' ', $html );
		$html = (string) preg_replace( '/<[^>]+>/', ' ', $html );
		$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
	}

	/**
	 * Whether an array is a list: its keys are 0, 1, 2 and so on.
	 *
	 * @param array $value The array.
	 * @param bool  $empty What an empty array is: a list (true) or not one (false).
	 */
	public static function is_list( array $value, bool $empty = true ): bool {
		if ( array() === $value ) {
			return $empty;
		}

		return array_keys( $value ) === range( 0, count( $value ) - 1 );
	}
}
