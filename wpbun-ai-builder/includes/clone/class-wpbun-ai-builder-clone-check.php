<?php
/**
 * Round 11, the site clone: the check every piece of markup and every stylesheet passes before this site stores it
 * (docs/wordpress-builder/round-11-clone.md). What arrives was made by WPBun from somebody's website, so it is
 * treated as hostile: only the blocks a clone is made of, no script, no frame, no event attribute, no address that
 * runs code; every rule of a stylesheet under the clone's own class, no `@import`, no `url()` but the clone's own
 * pictures, nothing fixed to the screen. WPBun runs the same rules before it answers (SiteClone\CloneCheck).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The validators of a clone.
 */
final class WPBun_AI_Builder_Clone_Check {

	const BLOCKS = array( 'group', 'heading', 'paragraph', 'image', 'buttons', 'button', 'list', 'list-item', 'separator', 'details', 'navigation', 'navigation-link', 'navigation-submenu', 'site-logo', 'quote', 'table', 'columns', 'column', 'cover', 'social-links', 'social-link', 'spacer', 'wpbun/contact-form' );

	const MARKUP_BYTES = 900000;

	const CSS_BYTES = 600000;

	/** Where a picture of a clone points before it is imported: a host that does not exist. */
	const TOKEN = 'https://wpbun-clone.invalid/';

	/**
	 * Why a piece of block markup is refused, or '' when it may be stored.
	 *
	 * @param string $markup Block markup.
	 * @param string[] $more Blocks allowed besides BLOCKS.
	 */
	public static function markup( string $markup, array $more = array() ): string {
		if ( strlen( $markup ) > self::MARKUP_BYTES ) {
			return 'The page is too large.';
		}
		$html = self::html( $markup );
		if ( '' !== $html ) {
			return $html;
		}
		preg_match_all( '#<!--\s+/?wp:([a-z][a-z0-9-]*/)?([a-z][a-z0-9-]*)[\s/]#', $markup, $found, PREG_SET_ORDER );
		foreach ( $found as $block ) {
			$name = ( 'core/' === $block[1] ? '' : $block[1] ) . $block[2];
			if ( ! in_array( $name, self::BLOCKS, true ) && ! in_array( $name, $more, true ) ) {
				return 'The block ' . $name . ' is not allowed.';
			}
		}
		if ( 1 === preg_match( '#<!--(?!\s+/?wp:)#', $markup ) ) {
			return 'A comment that is not a block is not allowed.';
		}
		$checked = WPBun_AI_Builder_Blocks::check( $markup );
		if ( array() !== $checked['errors'] ) {
			return (string) $checked['errors'][0];
		}
		// WordPress reads the blocks and writes them back: what comes out must be what went in.
		if ( function_exists( 'parse_blocks' ) && function_exists( 'serialize_blocks' ) && serialize_blocks( parse_blocks( $markup ) ) !== $markup ) {
			return 'The blocks do not read back as they were written.';
		}

		return '';
	}

	/**
	 * What the HTML between the block comments may not hold.
	 *
	 * @param string $markup Block markup.
	 */
	private static function html( string $markup ): string {
		if ( 1 === preg_match( '#<\s*/?\s*(script|iframe|object|embed|style|link|meta|base|form|input|textarea|select|svg|math|frame|applet|template|noscript|audio|video|source|portal)\b#i', $markup, $m ) ) {
			return 'The element ' . strtolower( $m[1] ) . ' is not allowed.';
		}
		if ( 1 === preg_match( '#<[^>]*\son[a-z]+\s*=#i', $markup ) ) {
			return 'An event attribute is not allowed.';
		}
		if ( 1 === preg_match( '#(href|src|action|poster|srcset|data)\s*=\s*["\']?\s*(javascript|vbscript|data|file|blob)\s*:#i', $markup ) ) {
			return 'A link with a script or data address is not allowed.';
		}
		if ( 1 === preg_match( '#<[^>]*\sstyle\s*=\s*"[^"]*(url\s*\(|expression|behavior|@import|position\s*:\s*fixed)#i', $markup ) ) {
			return 'An inline style reaches outside the page.';
		}

		return '';
	}

	/**
	 * Why a stylesheet is refused, or '' when it may be stored. Every rule must stand under `.wpbun-clone`.
	 *
	 * @param string $css The stylesheet.
	 */
	public static function css( string $css ): string {
		if ( strlen( $css ) > self::CSS_BYTES ) {
			return 'The stylesheet is too large.';
		}
		if ( 1 === preg_match( '#@(?!media\s*\(max-width:\s*\d{2,4}px\)\s*\{)#i', $css ) ) {
			return 'Only max-width media queries are allowed.';
		}
		if ( 1 === preg_match( '#expression\s*\(|behavior\s*:|javascript:|\\\\|</|<!--|position\s*:\s*fixed|-moz-binding#i', $css ) ) {
			return 'The stylesheet holds something that is not allowed.';
		}
		preg_match_all( '#url\(\s*("?)([^)"]*)\1\s*\)#i', $css, $urls );
		foreach ( $urls[2] as $url ) {
			if ( 1 !== preg_match( '#^' . preg_quote( self::TOKEN, '#' ) . '[0-9a-f]{40}\.[a-z0-9]{2,5}$#', $url ) ) {
				return 'The stylesheet names a picture that is not the clone’s own.';
			}
		}
		$flat = (string) preg_replace( '#@media\s*\(max-width:\s*\d{2,4}px\)\s*\{((?:[^{}]*\{[^{}]*\})*)\s*\}#', '$1', $css );
		if ( false !== strpos( $flat, '@' ) ) {
			return 'A media query is not well formed.';
		}
		preg_match_all( '#([^{}]+)\{([^{}]*)\}#', $flat, $rules, PREG_SET_ORDER );
		foreach ( $rules as $rule ) {
			foreach ( explode( ',', $rule[1] ) as $selector ) {
				if ( 1 !== preg_match( '#^\s*\.wpbun-clone[ .][^<@;]*$#', $selector ) ) {
					return 'A rule is not under the clone’s class.';
				}
			}
		}
		if ( '' !== trim( (string) preg_replace( '#([^{}]+)\{([^{}]*)\}#', '', $flat ) ) ) {
			return 'The stylesheet is not well formed.';
		}

		return '';
	}

	/**
	 * The faces of the fonts a clone hosts, with nothing in them but what an `@font-face` rule may hold.
	 *
	 * @param mixed $faces The `fonts` of a page's payload.
	 * @return array[] family, weight, style, range, key.
	 */
	public static function faces( $faces ): array {
		$out = array();
		foreach ( array_slice( is_array( $faces ) ? array_values( $faces ) : array(), 0, 16 ) as $face ) {
			$family = is_array( $face ) && is_string( $face['family'] ?? null ) ? $face['family'] : '';
			$key    = is_array( $face ) && is_string( $face['key'] ?? null ) ? $face['key'] : '';
			if ( 1 !== preg_match( '/^[A-Za-z0-9 _.-]{1,60}$/', $family ) || 1 !== preg_match( '/^[0-9a-f]{40}$/', $key ) ) {
				continue;
			}
			$weight = is_string( $face['weight'] ?? null ) && 1 === preg_match( '/^(normal|bold|\d{1,4}( \d{1,4})?)$/', $face['weight'] ) ? $face['weight'] : '400';
			$range  = is_string( $face['range'] ?? null ) && 1 === preg_match( '/^[Uu0-9A-Fa-f+?, -]{0,600}$/', $face['range'] ) ? $face['range'] : '';
			$out[]  = array(
				'family' => $family,
				'weight' => $weight,
				'style'  => 'italic' === ( $face['style'] ?? '' ) ? 'italic' : 'normal',
				'range'  => $range,
				'key'    => $key,
			);
		}

		return $out;
	}
}
