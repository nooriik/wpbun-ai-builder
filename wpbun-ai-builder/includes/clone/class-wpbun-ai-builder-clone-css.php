<?php
/**
 * Round 11, the site clone: the one gate a style of the source goes through before it can reach a stylesheet. A
 * property must be on the list, and its value is rebuilt from a small alphabet: no `url()` but an http(s) picture
 * in a background, no `expression`, `behavior`, `@`, backslash, semicolon or brace, and never `position: fixed`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The style cleaner of a clone.
 */
final class WPBun_AI_Builder_Clone_Css {

	const PROPS = array(
		'display', 'position', 'top', 'right', 'bottom', 'left', 'z-index', 'float', 'flex-direction', 'flex-wrap', 'justify-content', 'align-items', 'align-content',
		'align-self', 'justify-self', 'justify-items', 'flex-grow', 'flex-shrink', 'flex-basis', 'order', 'row-gap', 'column-gap', 'grid-template-columns', 'grid-template-rows',
		'grid-auto-flow', 'grid-auto-columns', 'grid-auto-rows', 'grid-column-start', 'grid-column-end', 'grid-row-start', 'grid-row-end', 'width', 'min-width', 'max-width',
		'height', 'min-height', 'max-height', 'aspect-ratio', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'margin-top', 'margin-right', 'margin-bottom',
		'margin-left', 'overflow-x', 'overflow-y', 'box-sizing', 'object-fit', 'object-position', 'vertical-align', 'background-color', 'background-image', 'background-size',
		'background-position-x', 'background-position-y', 'background-repeat', 'background-clip', '-webkit-background-clip', '-webkit-text-fill-color', 'border-top', 'border-right',
		'border-bottom', 'border-left', 'border-top-left-radius', 'border-top-right-radius', 'border-bottom-right-radius', 'border-bottom-left-radius', 'box-shadow', 'opacity',
		'transform', 'translate', 'rotate', 'scale', 'filter', 'backdrop-filter', 'text-decoration-line', 'text-overflow', '-webkit-line-clamp', '-webkit-box-orient', 'color',
		'font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'letter-spacing', 'text-transform', 'text-align', 'white-space', 'text-shadow', 'list-style-type',
		'word-break', 'pointer-events', 'content', 'border-collapse', 'scroll-snap-type', 'scroll-snap-align', 'scrollbar-width',
	);

	const POSITIONS = array(
		'fixed'    => 'absolute',
		'sticky'   => 'relative',
		'absolute' => 'absolute',
		'relative' => 'relative',
		'static'   => 'static',
	);

	/**
	 * The value as it may be written, or null when the property or the value is refused.
	 *
	 * @param string $prop  The property.
	 * @param string $value Its value.
	 * @return string|null
	 */
	public static function value( string $prop, string $value ) {
		$value = trim( $value );
		if ( ! in_array( $prop, self::PROPS, true ) || 'content' === $prop || '' === $value || strlen( $value ) > 900 ) {
			return null;
		}
		if ( 'position' === $prop ) {
			return self::POSITIONS[ $value ] ?? null;
		}
		if ( 'background-image' === $prop ) {
			return self::background( $value );
		}

		return self::plain( $value ) ? $value : null;
	}

	/**
	 * Letters, digits and the few signs a value needs; none of the words that run code or reach outside.
	 *
	 * @param string $value The value.
	 */
	public static function plain( string $value ): bool {
		return 1 === preg_match( '/^[A-Za-z0-9 #%.,()\/+*_"\'-]*$/', $value )
			&& 1 !== preg_match( '/url\s*\(|expression|behavior|javascript|image-set|element\s*\(|attr\s*\(|env\s*\(|var\s*\(/i', $value )
			&& substr_count( $value, '(' ) === substr_count( $value, ')' )
			&& 0 === substr_count( $value, '"' ) % 2 && 0 === substr_count( $value, "'" ) % 2;
	}

	/**
	 * A background: gradients as they are, pictures only from an http(s) address; any other layer is left out.
	 *
	 * @param string $value The value.
	 */
	private static function background( string $value ): string {
		$layers = array();
		foreach ( self::split( $value ) as $layer ) {
			$layer = trim( $layer );
			if ( 1 === preg_match( '#^url\(\s*["\']?([^"\')\s]+)["\']?\s*\)$#', $layer, $m ) ) {
				$url = WPBun_AI_Builder_Clone_Snapshot_Parts::address( $m[1], false );
				if ( '' !== $url && false === strpos( $url, ')' ) && false === strpos( $url, '(' ) ) {
					$layers[] = 'url("' . $url . '")';
				}
			} elseif ( 1 === preg_match( '/^(repeating-)?(linear|radial|conic)-gradient\(/', $layer ) && self::plain( $layer ) ) {
				$layers[] = $layer;
			}
		}

		return array() === $layers ? 'none' : implode( ', ', $layers );
	}

	/**
	 * The parts of a value between its top-level commas.
	 *
	 * @param string $value The value.
	 * @return string[]
	 */
	public static function split( string $value ): array {
		$parts = array();
		$depth = 0;
		$part  = '';
		foreach ( str_split( $value ) as $char ) {
			$depth += '(' === $char ? 1 : ( ')' === $char ? -1 : 0 );
			if ( ',' === $char && 0 === $depth ) {
				$parts[] = $part;
				$part    = '';
				continue;
			}
			$part .= $char;
		}
		$parts[] = $part;

		return $parts;
	}
}
