<?php
/**
 * The check of set_site `parts`: the header and footer options (WPBun_AI_Builder_Part_Options) as sent.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks the header and footer options.
 */
final class WPBun_AI_Builder_Part_Options_Check {

	/**
	 * Check `parts` of set_site. A field set to null goes back to the design's own.
	 *
	 * @param mixed    $in   The value sent.
	 * @param string   $at   Where it is in the request.
	 * @param callable $fail Records an error.
	 * @return array The clean options (null for a field to clear).
	 */
	public static function check( $in, string $at, callable $fail ): array {
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_map( $in ) || array() === $in ) {
			$fail( $at, 'malformed', 'parts must be an object with ' . implode( ', ', WPBun_AI_Builder_Part_Options::FIELDS ) . '.' );

			return array();
		}
		$out = array();
		foreach ( $in as $field => $value ) {
			if ( ! in_array( $field, WPBun_AI_Builder_Part_Options::FIELDS, true ) ) {
				$fail( $at . '.' . $field, 'unknown_field', 'parts takes ' . implode( ', ', WPBun_AI_Builder_Part_Options::FIELDS ) . '.' );
				continue;
			}
			if ( null === $value ) {
				$out[ $field ] = null;
				continue;
			}
			if ( 'logo_width' === $field ) {
				if ( ! is_int( $value ) || $value < 24 || $value > 400 ) {
					$fail( $at . '.logo_width', 'bad_value', 'logo_width is a whole number of pixels from 24 to 400.' );
					continue;
				}
				$out[ $field ] = $value;
				continue;
			}
			if ( 'top_bar' !== $field ) {
				if ( ! is_bool( $value ) ) {
					$fail( $at . '.' . $field, 'bad_value', $field . ' is true or false.' );
					continue;
				}
				$out[ $field ] = $value;
				continue;
			}
			$bar = self::bar( $value, $at . '.top_bar', $fail );
			if ( null !== $bar ) {
				$out[ $field ] = $bar;
			}
		}

		return $out;
	}

	/**
	 * Check a top bar: {text, phone, link_text, link}, text required.
	 *
	 * @param mixed    $value The bar.
	 * @param string   $at    Where.
	 * @param callable $fail  Records an error.
	 * @return array|null
	 */
	private static function bar( $value, string $at, callable $fail ) {
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_map( $value ) || ! isset( $value['text'] ) ) {
			$fail( $at, 'malformed', 'top_bar is {"text", "phone", "link_text", "link"}; text is needed.' );

			return null;
		}
		$most = array(
			'text'      => 120,
			'phone'     => 40,
			'link_text' => 40,
			'link'      => 300,
		);
		$bar  = array();
		foreach ( $value as $key => $text ) {
			if ( ! isset( $most[ $key ] ) ) {
				$fail( $at . '.' . $key, 'unknown_field', 'top_bar takes text, phone, link_text and link.' );
				return null;
			}
			$clean = WPBun_AI_Builder_Instruction_Check_Helpers::text( $text, $most[ $key ], $at . '.' . $key, $fail, 'text' !== $key );
			if ( null === $clean ) {
				return null;
			}
			if ( 1 === preg_match( '/[<>]/', $clean ) ) {
				$fail( $at . '.' . $key, 'bad_text', 'Plain words only, no markup.' );
				return null;
			}
			$bar[ $key ] = $clean;
		}
		if ( isset( $bar['phone'] ) && '' !== $bar['phone'] && 1 !== preg_match( '/^\+?[0-9 ().-]{5,30}$/', $bar['phone'] ) ) {
			$fail( $at . '.phone', 'bad_value', 'phone is a telephone number: digits, spaces, + ( ) . -' );
			return null;
		}
		if ( isset( $bar['link'] ) && '' !== $bar['link'] && 1 !== preg_match( '#^(https?://[^\s"<>]+|/[^\s"<>]*|\#[a-z0-9-]+)$#i', $bar['link'] ) ) {
			$fail( $at . '.link', 'bad_value', 'link is a path of this site ("/contact/"), an http(s) address or "#place".' );
			return null;
		}
		if ( ! empty( $bar['link'] ) && empty( $bar['link_text'] ) ) {
			$fail( $at . '.link_text', 'missing_field', 'A link needs link_text, the words a visitor clicks.' );
			return null;
		}

		return $bar;
	}
}
