<?php
/**
 * The plugin's own check of an SVG logo WPBun designed (round 7, docs/wordpress-builder/round-7.md). WPBun cleans
 * the picture (App\Services\WordPressBuilder\Copy\SvgSanitizer); this runs the same allow-list again here, so a
 * picture is never kept on the strength of the other side alone.
 *
 * Nothing is copied through: the picture is parsed and written out again from an allow-list of elements and
 * attributes, each value checked. No script, no foreignObject, no event attribute, no `style`, no `href`, no
 * external reference (`url()` only to an id inside the picture), no entity, no text outside `<title>`, at most
 * MAX_OUT bytes.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * SVG allow-list.
 */
final class WPBun_AI_Builder_Svg {

	const MAX_IN = 12000;

	const MAX_OUT = 8000;

	const ELEMENTS = array( 'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'linearGradient', 'radialGradient', 'stop', 'title' );

	const SHAPES = array( 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon' );

	/**
	 * Attribute => kind of value.
	 */
	const ATTRIBUTES = array(
		'viewBox'           => 'box',
		'width'             => 'length',
		'height'            => 'length',
		'x'                 => 'length',
		'y'                 => 'length',
		'x1'                => 'length',
		'y1'                => 'length',
		'x2'                => 'length',
		'y2'                => 'length',
		'cx'                => 'length',
		'cy'                => 'length',
		'r'                 => 'length',
		'rx'                => 'length',
		'ry'                => 'length',
		'fx'                => 'length',
		'fy'                => 'length',
		'd'                 => 'path',
		'points'            => 'points',
		'transform'         => 'transform',
		'gradientTransform' => 'transform',
		'fill'              => 'paint',
		'stroke'            => 'paint',
		'stop-color'        => 'paint',
		'stroke-width'      => 'length',
		'stroke-miterlimit' => 'number',
		'offset'            => 'length',
		'opacity'           => 'number',
		'fill-opacity'      => 'number',
		'stroke-opacity'    => 'number',
		'stop-opacity'      => 'number',
		'stroke-linecap'    => 'linecap',
		'stroke-linejoin'   => 'linejoin',
		'fill-rule'         => 'rule',
		'clip-rule'         => 'rule',
		'gradientUnits'     => 'units',
		'id'                => 'id',
	);

	const VALUES = array(
		'box'       => '/^-?\d+(\.\d+)?([ ,]+-?\d+(\.\d+)?){3}$/D',
		'length'    => '/^-?\d{1,5}(\.\d{1,4})?(%|px)?$/D',
		'number'    => '/^\d{1,4}(\.\d{1,4})?$/D',
		'path'      => '/^[MmLlHhVvCcSsQqTtAaZz0-9eE.,+\-\s]{1,6000}$/D',
		'points'    => '/^[0-9eE.,+\-\s]{1,3000}$/D',
		'transform' => '/^(\s*(matrix|translate|scale|rotate|skewX|skewY)\(\s*[0-9eE.,+\-\s]{1,80}\)\s*){1,6}$/D',
		'paint'     => '/^(none|currentColor|transparent|white|black|#[0-9A-Fa-f]{3}|#[0-9A-Fa-f]{6}|url\(#[A-Za-z][A-Za-z0-9_-]{0,40}\))$/D',
		'linecap'   => '/^(butt|round|square)$/D',
		'linejoin'  => '/^(miter|round|bevel)$/D',
		'rule'      => '/^(nonzero|evenodd)$/D',
		'units'     => '/^(userSpaceOnUse|objectBoundingBox)$/D',
		'id'        => '/^[A-Za-z][A-Za-z0-9_-]{0,40}$/D',
	);

	/**
	 * The cleaned picture, or null when nothing safe and usable is left.
	 *
	 * @param mixed $svg What WPBun sent.
	 * @return string|null
	 */
	public static function clean( $svg ) {
		if ( ! is_string( $svg ) || ! class_exists( 'DOMDocument' ) ) {
			return null;
		}
		$svg = trim( $svg );
		if ( '' === $svg || strlen( $svg ) > self::MAX_IN || 1 === preg_match( '/<!(DOCTYPE|ENTITY)|<\?/i', $svg ) || 1 !== preg_match( '/^<svg\b.*<\/svg>$/si', $svg ) ) {
			return null;
		}
		$doc      = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $doc->loadXML( $svg, LIBXML_NONET | LIBXML_NOCDATA );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$root = $loaded ? $doc->documentElement : null;
		if ( ! $root instanceof DOMElement || 'svg' !== $root->localName ) {
			return null;
		}
		$shapes = 0;
		$out    = self::element( $root, $shapes, 0 );
		if ( null === $out || $shapes < 1 || strlen( $out ) > self::MAX_OUT || 1 !== preg_match( '/viewBox="/', $out ) ) {
			return null;
		}

		return $out;
	}

	/**
	 * One element written out again, or null when it is not allowed.
	 *
	 * @param DOMElement $node   The element.
	 * @param int        $shapes How many shapes so far.
	 * @param int        $depth  How deep.
	 * @return string|null
	 */
	private static function element( DOMElement $node, int &$shapes, int $depth ) {
		$name = $node->localName;
		if ( $depth > 8 || ! in_array( $name, self::ELEMENTS, true ) || ( $depth > 0 && 'svg' === $name ) ) {
			return null;
		}
		if ( in_array( $name, self::SHAPES, true ) ) {
			++$shapes;
		}
		$attributes = 0 === $depth ? ' xmlns="http://www.w3.org/2000/svg"' : '';
		foreach ( $node->attributes as $attribute ) {
			$key   = $attribute->nodeName;
			$kind  = self::ATTRIBUTES[ $key ] ?? null;
			$value = trim( (string) $attribute->nodeValue );
			if ( null === $kind || 1 !== preg_match( self::VALUES[ $kind ], $value ) ) {
				continue;
			}
			$attributes .= ' ' . $key . '="' . htmlspecialchars( $value, ENT_QUOTES | ENT_XML1 ) . '"';
		}
		$inner = '';
		foreach ( $node->childNodes as $child ) {
			if ( $child instanceof DOMElement ) {
				$inner .= (string) self::element( $child, $shapes, $depth + 1 );
			} elseif ( 'title' === $name && XML_TEXT_NODE === $child->nodeType ) {
				$inner .= htmlspecialchars( mb_substr( trim( (string) $child->nodeValue ), 0, 120 ), ENT_QUOTES | ENT_XML1 );
			}
		}

		return '<' . $name . $attributes . ( '' === $inner ? '/>' : '>' . $inner . '</' . $name . '>' );
	}
}
