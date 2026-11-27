<?php
/**
 * Round 10 (docs/wordpress-builder/round-10-from-website.md): the Sitemap page, the list of every page for a
 * visitor. A design's `sitemap` section stores only a group with the class `wpbun-sitemap-auto` and a sentence; the
 * list is drawn here, from the pages that are live (WPBun_AI_Builder_Site_Map), each time the page is shown. So a
 * page added, renamed or removed later is in the list, or gone from it, without anyone editing the Sitemap page.
 *
 * The search engines' sitemap is another thing: WordPress's own wp-sitemap.xml (WPBun_AI_Builder_Seo_Sitemap).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The list of pages on the Sitemap page.
 */
final class WPBun_AI_Builder_Seo_Sitemap_Page {

	const AUTO_CLASS = 'wpbun-sitemap-auto';

	/**
	 * A group block with the class: its content, then the live list, inside the same element.
	 *
	 * @param mixed $html  The block as rendered.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function render( $html, $block ) {
		if ( ! is_string( $html ) || ! is_array( $block ) || false === strpos( ' ' . (string) ( $block['attrs']['className'] ?? '' ) . ' ', ' ' . self::AUTO_CLASS . ' ' ) ) {
			return $html;
		}
		$end = strrpos( $html, '</div>' );

		return false === $end ? $html : substr( $html, 0, $end ) . self::html() . substr( $html, $end );
	}

	/**
	 * The live pages as groups of links.
	 */
	public static function html(): string {
		$out = '';
		foreach ( WPBun_AI_Builder_Site_Map::groups( false ) as $group ) {
			$deep = false;
			foreach ( $group['links'] as $link ) {
				$deep = $deep || ! empty( $link['children'] );
			}
			$title = '' !== $group['href'] ? '<a href="' . esc_url( home_url( $group['href'] ) ) . '">' . esc_html( $group['title'] ) . '</a>' : esc_html( $group['title'] );
			$out  .= '<section class="wpbun-sitemap__group' . ( $deep ? ' is-deep' : '' ) . '"><h2>' . $title . '</h2>' . self::items( $group['links'] ) . '</section>';
		}

		return '' === $out ? '' : '<nav class="wpbun-sitemap" aria-label="' . esc_attr( __( 'Sitemap', 'wpbun-ai-builder' ) ) . '">' . $out . '</nav>';
	}

	/**
	 * A list of links, each with the links under it.
	 *
	 * @param array[] $links Each `label`, `href`, `children`.
	 */
	private static function items( array $links ): string {
		$out = '';
		foreach ( $links as $link ) {
			// A link with pages under it is marked: a design sets those pages in columns under it (`has-pages`).
			$out .= '<li' . ( empty( $link['children'] ) ? '' : ' class="has-pages"' ) . '><a href="' . esc_url( home_url( (string) $link['href'] ) ) . '">' . esc_html( (string) $link['label'] ) . '</a>'
				. ( empty( $link['children'] ) ? '' : self::items( $link['children'] ) ) . '</li>';
		}

		return '<ul>' . $out . '</ul>';
	}
}
