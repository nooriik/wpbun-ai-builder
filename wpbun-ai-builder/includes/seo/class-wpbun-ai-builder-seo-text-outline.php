<?php
/**
 * Reading a page's HTML for the SEO tools: its headings in order, its pictures, its links, its first paragraph
 * that says something, and its words.
 *
 * Pure PHP: no WordPress function is called here, so every method is checked without a WordPress
 * (wordpress/tests/seo.php).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The outline of a page's HTML.
 */
final class WPBun_AI_Builder_Seo_Text_Outline {

	/**
	 * The value of one attribute of a tag, decoded, or null.
	 *
	 * @param string $tag  The tag, `<img ...>`.
	 * @param string $name The attribute.
	 * @return string|null
	 */
	public static function attribute( string $tag, string $name ) {
		if ( 1 === preg_match( '/\s' . preg_quote( $name, '/' ) . '\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i', $tag, $found ) ) {
			$value = '' !== ( $found[2] ?? '' ) ? $found[2] : ( '' !== ( $found[3] ?? '' ) ? $found[3] : ( $found[4] ?? '' ) );

			return html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}

		return 1 === preg_match( '/\s' . preg_quote( $name, '/' ) . '(\s|\/?>)/i', $tag ) ? '' : null;
	}

	/**
	 * The classes the designs of this site give a role in their design.json (`roles`), or none when the designs are
	 * not loaded.
	 *
	 * @param string $role link_row, old_crumbs or questions.
	 * @return string[]
	 */
	public static function role( string $role ): array {
		return class_exists( 'WPBun_AI_Builder_Designs' ) ? WPBun_AI_Builder_Designs::role_classes( $role ) : array();
	}

	/**
	 * The first paragraph of some HTML that says something: at least 40 characters, and not a line of links (a
	 * breadcrumb trail, a row of links: the classes a design names as its `link_row` role in design.json) or a small
	 * label above a heading.
	 *
	 * @param string $html HTML, or block markup.
	 */
	public static function first_paragraph( string $html ): string {
		$skip = array_merge( array( 'wpbun-crumbs', 'eyebrow' ), self::role( 'link_row' ) );
		$skip = '/class="[^"]*(?<![\w-])(' . implode( '|', array_map( 'preg_quote', $skip ) ) . ')(?![\w-])/';
		if ( preg_match_all( '/<p\b([^>]*)>(.*?)<\/p>/is', $html, $found, PREG_SET_ORDER ) ) {
			foreach ( $found as $one ) {
				if ( 1 === preg_match( $skip, $one[1] ) || 1 === preg_match( '#</a>\s*(/|&rsaquo;|›|\||&gt;)\s*(<a\b|[^<]{1,80}$)#', trim( $one[2] ) ) ) {
					continue;
				}
				$words = WPBun_AI_Builder_Text::plain( $one[2] );
				if ( WPBun_AI_Builder_Text::length( $words ) >= 40 ) {
					return $words;
				}
			}
		}

		return '';
	}

	/**
	 * What a page's HTML holds, for the check: headings in order, pictures, links, the first paragraph, the words.
	 *
	 * @param string $html The rendered content of the page.
	 * @return array `headings` [{level, text}], `images` [{src, alt, has_alt, width, height, id, hidden}],
	 *               `links` [{href, text}], `first` (first paragraph of some length), `text`, `words`.
	 */
	public static function outline( string $html ): array {
		$html     = (string) preg_replace( '/<!--.*?-->/s', '', $html );
		$headings = array();
		if ( preg_match_all( '/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is', $html, $found, PREG_SET_ORDER ) ) {
			foreach ( $found as $one ) {
				$headings[] = array(
					'level' => (int) $one[1],
					'text'  => WPBun_AI_Builder_Text::plain( $one[2] ),
				);
			}
		}
		$images = self::images( $html );
		$links  = array();
		if ( preg_match_all( '/<a\b([^>]*)>(.*?)<\/a>/is', $html, $found, PREG_SET_ORDER ) ) {
			foreach ( $found as $one ) {
				$href = self::attribute( '<a ' . $one[1] . '>', 'href' );
				if ( null !== $href && '' !== trim( $href ) ) {
					$links[] = array(
						'href' => trim( $href ),
						'text' => WPBun_AI_Builder_Text::plain( $one[2] ),
					);
				}
			}
		}
		$first = self::first_paragraph( $html );
		$text  = WPBun_AI_Builder_Text::plain( $html );

		return array(
			'headings' => $headings,
			'images'   => $images,
			'links'    => $links,
			'first'    => $first,
			'text'     => $text,
			'words'    => '' === $text ? 0 : count( preg_split( '/\s+/u', $text ) ),
		);
	}

	/**
	 * The pictures of some HTML.
	 *
	 * @param string $html The HTML, comments taken out.
	 * @return array[] Each: `src`, `alt`, `has_alt`, `width`, `height`, `id`, `hidden`.
	 */
	private static function images( string $html ): array {
		$images = array();
		// A picture a design placed as decoration (a background, the round photos of a banner) needs no description:
		// its figure says so by its class.
		$decor = array();
		if ( preg_match_all( '/<figure\b[^>]*\bclass="([^"]*)"[^>]*>\s*(?:<a\b[^>]*>\s*)?(<img\b[^>]*>)/i', $html, $figures, PREG_SET_ORDER ) ) {
			foreach ( $figures as $figure ) {
				if ( 1 === preg_match( '/(^|\s)(cta-spot|is-decorative|wpbun-decorative)(\s|$)|absolute inset-0/', $figure[1] ) ) {
					$decor[ $figure[2] ] = true;
				}
			}
		}
		if ( preg_match_all( '/<img\b[^>]*>/i', $html, $found ) ) {
			foreach ( $found[0] as $tag ) {
				$alt      = self::attribute( $tag, 'alt' );
				$class    = (string) self::attribute( $tag, 'class' );
				$images[] = array(
					'src'     => (string) self::attribute( $tag, 'src' ),
					'alt'     => null === $alt ? '' : trim( $alt ),
					'has_alt' => null !== $alt,
					'width'   => (int) self::attribute( $tag, 'width' ),
					'height'  => (int) self::attribute( $tag, 'height' ),
					'id'      => 1 === preg_match( '/\bwp-image-(\d+)\b/', $class, $id ) ? (int) $id[1] : 0,
					'hidden'  => 'presentation' === self::attribute( $tag, 'role' ) || 'true' === self::attribute( $tag, 'aria-hidden' ) || isset( $decor[ $tag ] ),
				);
			}
		}

		return $images;
	}
}
