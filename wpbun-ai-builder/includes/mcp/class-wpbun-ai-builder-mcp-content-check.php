<?php
/**
 * The content of one section against what the design says about it (design.json: `content`, `texts`, `lists`):
 * the fields it has, the ones it needs, the most characters of each text, how many rows a list holds, and where a
 * picture may come from. The plugin's own check of an instruction is generic (depth, size, count); without this
 * one a text that is too long would overflow the design and Claude would never learn why.
 *
 * Every problem is one sentence that names the section, the field and the limit, so it can be corrected.
 * Pure PHP: no WordPress function is used here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks section content against the design's limits.
 */
final class WPBun_AI_Builder_Mcp_Content_Check {

	/**
	 * Most problems named in one answer.
	 */
	const MAX_PROBLEMS = 8;

	/**
	 * Everything wrong with the content of one section.
	 *
	 * @param string $name    The section's name.
	 * @param array  $info    Its entry in design.json.
	 * @param mixed  $content The content sent.
	 * @return string[] Sentences; empty when it fits.
	 */
	public static function problems( string $name, array $info, $content ): array {
		if ( ! is_array( $content ) || ( array() !== $content && array_values( $content ) === $content ) ) {
			return array( $name . ': content must be an object with the section\'s fields.' );
		}
		$out    = array();
		$fields = self::fields( (string) ( $info['content'] ?? '' ) );
		if ( array() !== $fields ) {
			foreach ( array_keys( $content ) as $key ) {
				if ( ! isset( $fields[ $key ] ) ) {
					$out[] = $name . ': there is no field "' . self::show( (string) $key ) . '". Its fields are: ' . implode( ', ', array_keys( $fields ) ) . '.';
				}
			}
			foreach ( $fields as $key => $needed ) {
				if ( $needed && ( ! isset( $content[ $key ] ) || '' === $content[ $key ] || array() === $content[ $key ] ) ) {
					$out[] = $name . ': ' . $key . ' is missing. This section needs it.';
				}
			}
		}
		foreach ( (array) ( $info['lists'] ?? array() ) as $path => $bounds ) {
			$out = array_merge( $out, self::lists( $name, (string) $path, (array) $bounds, $content ) );
		}
		foreach ( (array) ( $info['texts'] ?? array() ) as $path => $most ) {
			foreach ( self::values( $content, explode( '.', (string) $path ), '' ) as $where => $value ) {
				$length = is_scalar( $value ) ? self::length( (string) $value ) : 0;
				if ( $length > (int) $most ) {
					$out[] = $name . ': ' . $where . ' is ' . $length . ' characters, the limit is ' . (int) $most . '. Shorten it.';
				}
			}
		}
		$out = array_merge( $out, self::pictures( $name, $content, '' ) );

		return array_slice( $out, 0, self::MAX_PROBLEMS );
	}

	/**
	 * The top-level fields of a content shape such as "{eyebrow?, title, items: [{title, text}]}".
	 *
	 * @param string $shape The shape as design.json writes it.
	 * @return bool[] Field name => whether the section needs it.
	 */
	public static function fields( string $shape ): array {
		$shape = trim( $shape );
		if ( '' === $shape || '{' !== $shape[0] || '}' !== substr( $shape, -1 ) ) {
			return array();
		}
		$fields = array();
		$depth  = 0;
		$part   = '';
		$inner  = substr( $shape, 1, -1 ) . ',';
		$length = strlen( $inner );
		for ( $i = 0; $i < $length; $i++ ) {
			$char = $inner[ $i ];
			if ( '{' === $char || '[' === $char || '(' === $char ) {
				++$depth;
			} elseif ( '}' === $char || ']' === $char || ')' === $char ) {
				--$depth;
			}
			if ( ',' === $char && 0 === $depth ) {
				if ( 1 === preg_match( '/^\s*([A-Za-z][A-Za-z0-9]*)(\?)?\s*(:|$)/', $part, $m ) ) {
					$fields[ $m[1] ] = '?' !== ( $m[2] ?? '' );
				}
				$part = '';
				continue;
			}
			$part .= $char;
		}

		return $fields;
	}

	/**
	 * The problems of one list limit.
	 *
	 * @param string $name    The section.
	 * @param string $path    Where the list is, `items` or `groups.*.items`.
	 * @param array  $bounds  The fewest and the most rows.
	 * @param array  $content The content.
	 * @return string[]
	 */
	private static function lists( string $name, string $path, array $bounds, array $content ): array {
		$out = array();
		foreach ( self::values( $content, explode( '.', $path ), '' ) as $where => $list ) {
			if ( ! is_array( $list ) ) {
				$out[] = $name . ': ' . $where . ' must be a list.';
				continue;
			}
			$count = count( $list );
			$least = (int) ( $bounds[0] ?? 0 );
			$most  = (int) ( $bounds[1] ?? 0 );
			if ( $count < $least || ( $most > 0 && $count > $most ) ) {
				$out[] = $name . ': ' . $where . ' has ' . $count . ' rows, it takes ' . $least . ' to ' . $most . '.';
			}
		}

		return $out;
	}

	/**
	 * The values at a path with `*` for every row of a list.
	 *
	 * @param mixed    $value What is looked into.
	 * @param string[] $path  The rest of the path.
	 * @param string   $where The path so far, with row numbers.
	 * @return array Where => value.
	 */
	private static function values( $value, array $path, string $where ): array {
		if ( array() === $path ) {
			return array( $where => $value );
		}
		$step = array_shift( $path );
		if ( ! is_array( $value ) ) {
			return array();
		}
		if ( '*' === $step ) {
			$out = array();
			foreach ( array_values( $value ) as $n => $row ) {
				$out += self::values( $row, $path, $where . '[' . ( $n + 1 ) . ']' );
			}

			return $out;
		}
		if ( ! array_key_exists( $step, $value ) ) {
			return array();
		}

		return self::values( $value[ $step ], $path, '' === $where ? $step : $where . '.' . $step );
	}

	/**
	 * Pictures: one of the design's own (`/images/name.jpg`) or one of the media library (`id`). An address on
	 * another website is refused, so a page never shows a picture the owner does not have.
	 *
	 * @param string $name  The section.
	 * @param array  $value The content, or a part of it.
	 * @param string $where The path so far.
	 * @return string[]
	 */
	private static function pictures( string $name, array $value, string $where ): array {
		$out = array();
		foreach ( $value as $key => $inner ) {
			$here = '' === $where ? (string) $key : $where . '.' . $key;
			if ( 'src' === $key && is_string( $inner ) && 1 !== preg_match( '#^/images/[a-z0-9][a-z0-9_-]*\.(?:jpe?g|png|webp)$#', $inner ) ) {
				$out[] = $name . ': ' . $here . ' must be a picture of the design as an example gives it ("/images/name.jpg"). For a picture of the media library use {"id": <number from list_media>, "alt": "..."} instead.';
			} elseif ( is_array( $inner ) ) {
				$out = array_merge( $out, self::pictures( $name, $inner, $here ) );
			}
		}

		return $out;
	}

	/**
	 * The length of a text as a reader sees it: without tags, in characters.
	 *
	 * @param string $text The text.
	 */
	public static function length( string $text ): int {
		$plain = trim( html_entity_decode( (string) preg_replace( '/<[^>]*>/', '', $text ), ENT_QUOTES, 'UTF-8' ) );

		return function_exists( 'mb_strlen' ) ? (int) mb_strlen( $plain, 'UTF-8' ) : strlen( $plain );
	}

	/**
	 * A name that was sent, safe to say back.
	 *
	 * @param string $name The name.
	 */
	private static function show( string $name ): string {
		return substr( (string) preg_replace( '/[^A-Za-z0-9_.-]/', '?', $name ), 0, 40 );
	}
}
