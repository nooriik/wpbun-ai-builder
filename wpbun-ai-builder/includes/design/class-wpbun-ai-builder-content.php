<?php
/**
 * Reads values out of a design's sample content, and fills the small content templates of design.json.
 *
 * A template is plain JSON. A string that starts with `@` is a path into the data (`@pages.home.hero`). Paths may
 * be given as alternatives (`@details.services.{slug}.intro|details.serviceDefaults.intro`: the first one that
 * exists wins) and may name a variable in braces. In any other string, `{name}` is replaced by the variable of that
 * name. Nothing here runs code.
 *
 * Pure PHP: no WordPress function is used here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content paths and templates.
 */
final class WPBun_AI_Builder_Content {

	/**
	 * The value at a dotted path, or null.
	 *
	 * @param array  $data The data.
	 * @param string $path For example `pages.home.services.services.0.title`.
	 * @return mixed
	 */
	public static function get( array $data, string $path ) {
		$value = $data;
		foreach ( explode( '.', $path ) as $part ) {
			if ( ! is_array( $value ) || '' === $part || ! array_key_exists( $part, $value ) ) {
				return null;
			}
			$value = $value[ $part ];
		}

		return $value;
	}

	/**
	 * Fill a template.
	 *
	 * @param mixed $template A string, a list or a map from design.json.
	 * @param array $data     The data paths point into.
	 * @param array $vars     Variables for `{name}`: name => string.
	 * @param int   $depth    How deep we are (templates may not nest without end).
	 * @return mixed
	 */
	public static function fill( $template, array $data, array $vars = array(), int $depth = 0 ) {
		if ( is_array( $template ) ) {
			$out = array();
			if ( $depth < 12 ) {
				foreach ( $template as $key => $value ) {
					$out[ $key ] = self::fill( $value, $data, $vars, $depth + 1 );
				}
			}

			return $out;
		}
		if ( ! is_string( $template ) ) {
			return $template;
		}
		if ( '' !== $template && '@' === $template[0] ) {
			foreach ( explode( '|', substr( $template, 1 ) ) as $path ) {
				$value = self::get( $data, self::vars( trim( $path ), $vars ) );
				if ( null !== $value ) {
					return self::fill_strings( $value, $vars, 0 );
				}
			}

			return null;
		}

		return self::vars( $template, $vars );
	}

	/**
	 * `{name}` filled in everywhere inside a value read from the data.
	 *
	 * @param mixed $value The value.
	 * @param array $vars  Variables.
	 * @param int   $depth How deep we are.
	 * @return mixed
	 */
	private static function fill_strings( $value, array $vars, int $depth ) {
		if ( is_string( $value ) ) {
			return self::vars( $value, $vars );
		}
		if ( is_array( $value ) && $depth < 12 ) {
			foreach ( $value as $key => $inner ) {
				$value[ $key ] = self::fill_strings( $inner, $vars, $depth + 1 );
			}
		}

		return $value;
	}

	/**
	 * Replace `{name}` by the variable of that name. A name that is not a variable stays as written.
	 *
	 * `{name_lower}` is the variable `name` for the middle of a sentence (mid_sentence()): "Need {service_lower}?"
	 * reads "Need emergency leak repairs?" for the service "Emergency leak repairs". A design needs no variable of
	 * its own for it.
	 *
	 * @param string $text The text.
	 * @param array  $vars Variables.
	 */
	public static function vars( string $text, array $vars ): string {
		if ( array() === $vars || false === strpos( $text, '{' ) ) {
			return $text;
		}

		return (string) preg_replace_callback(
			'/\{([a-z][a-z0-9_]*)\}/',
			static function ( array $m ) use ( $vars ): string {
				if ( isset( $vars[ $m[1] ] ) && is_scalar( $vars[ $m[1] ] ) ) {
					return (string) $vars[ $m[1] ];
				}
				$base = '_lower' === substr( $m[1], -6 ) ? substr( $m[1], 0, -6 ) : '';

				return '' !== $base && isset( $vars[ $base ] ) && is_scalar( $vars[ $base ] ) ? self::mid_sentence( (string) $vars[ $base ] ) : $m[0];
			},
			$text
		);
	}

	/**
	 * A name as it reads in the middle of a sentence: the first word in lower case when it is a plain capitalised
	 * word ("Emergency leak repairs" is "emergency leak repairs"). Nothing else changes: an acronym or a word with
	 * a capital or a digit inside it stays ("EV charger installation", "Wi-Fi setup", "A1 servicing"), and so does
	 * every later word ("Leak repairs in Cedar Falls" keeps its town). A name whose second word has a capital too is
	 * a title or starts with a proper noun and stays as written ("Boiler Servicing", "Cedar Falls plumbing"). A
	 * one-word brand in front of plain words ("Bosch boiler repairs") cannot be told from a plain word and is
	 * lower-cased too. The same rule as the app's ContentTemplate::midSentence().
	 *
	 * @param string $text A name written with a capital first letter.
	 */
	public static function mid_sentence( string $text ): string {
		if ( 1 !== preg_match( '/^\p{Lu}(?=[\p{Ll}\'’-]*\p{Ll}(?:$|[\s,.:;!?\/&()]))(?![\p{Ll}\'’-]*(?:\s+(?:&|and|or|\/))?\s+\p{Lu}\p{Ll})/u', $text, $m ) ) {
			return $text;
		}

		return ( function_exists( 'mb_strtolower' ) ? mb_strtolower( $m[0], 'UTF-8' ) : strtolower( $m[0] ) ) . substr( $text, strlen( $m[0] ) );
	}

	/**
	 * Letters and digits only, joined with hyphens: "EV Charger Installation" is ev-charger-installation.
	 * The same rule as the Astro side (src/lib/detail.ts), so a service has the same address on both.
	 *
	 * @param string $text A title.
	 */
	public static function slugify( string $text ): string {
		if ( function_exists( 'iconv' ) ) {
			$plain = @iconv( 'UTF-8', 'ASCII//TRANSLIT//IGNORE', $text ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$text  = false === $plain ? $text : $plain;
		}
		$text = strtolower( $text );
		$text = str_replace( '&', ' and ', $text );
		$text = (string) preg_replace( '/[^a-z0-9]+/', '-', $text );
		$text = rtrim( substr( trim( $text, '-' ), 0, 60 ), '-' );

		return '' === $text ? 'item' : $text;
	}

	/**
	 * A list of items with a `slug` each; a second item with the same slug gets -2.
	 *
	 * @param array $items Items with `slug`, `title` or `name`.
	 * @return array
	 */
	public static function with_slugs( array $items ): array {
		$seen = array();
		$out  = array();
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$source = '';
			foreach ( array( 'slug', 'title', 'name' ) as $field ) {
				if ( isset( $item[ $field ] ) && is_string( $item[ $field ] ) && '' !== $item[ $field ] ) {
					$source = $item[ $field ];
					break;
				}
			}
			$base          = self::slugify( $source );
			$seen[ $base ] = ( $seen[ $base ] ?? 0 ) + 1;
			$item['slug']  = 1 === $seen[ $base ] ? $base : $base . '-' . $seen[ $base ];
			$out[]         = $item;
		}

		return $out;
	}

	/**
	 * A link a design may use: a path on this site, an anchor, or an http, https, mailto or tel address.
	 * Anything else (javascript:, data:, a protocol-relative address) becomes `#`.
	 *
	 * @param mixed $href What was given.
	 */
	public static function safe_href( $href ): string {
		if ( ! is_string( $href ) ) {
			return '#';
		}
		$href = trim( $href );
		if ( '' === $href || strlen( $href ) > 2000 || 1 === preg_match( '/[\x00-\x20"<>\\\\]/', $href ) ) {
			return '#';
		}
		if ( '#' === $href[0] || ( '/' === $href[0] && '/' !== ( $href[1] ?? '' ) ) ) {
			return $href;
		}
		if ( 1 === preg_match( '#^https?://[A-Za-z0-9.-]+(?::\d+)?(?:[/?\#].*)?$#', $href ) || 1 === preg_match( '/^mailto:[^@\s]+@[^@\s]+$/', $href ) || 1 === preg_match( '/^tel:\+?[0-9().-]+$/', $href ) ) {
			return $href;
		}

		return '#';
	}
}
