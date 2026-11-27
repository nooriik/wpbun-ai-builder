<?php
/**
 * WordPress's sitemap renderer, writing each entry's pictures too (WPBun_AI_Builder_Seo_Sitemap_Images). The index,
 * the stylesheet and every other field are WordPress's own.
 *
 * Loaded only once WordPress's sitemap has started (`wp_sitemaps_init`), when WP_Sitemaps_Renderer exists.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A sitemap renderer that knows `images`.
 */
final class WPBun_AI_Builder_Seo_Sitemap_Renderer extends WP_Sitemaps_Renderer {

	const IMAGE_NS = 'http://www.google.com/schemas/sitemap-image/1.1';

	/**
	 * The XML of one sitemap page: WordPress's fields, then an <image:image> for each picture.
	 *
	 * @param array[] $url_list Each loc, lastmod, changefreq, priority, images.
	 * @return string|false
	 */
	public function get_sitemap_xml( $url_list ) {
		$urlset = new SimpleXMLElement(
			'<?xml version="1.0" encoding="UTF-8" ?>' . $this->stylesheet
			. '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="' . self::IMAGE_NS . '" />'
		);
		foreach ( (array) $url_list as $url_item ) {
			$url = $urlset->addChild( 'url' );
			foreach ( (array) $url_item as $name => $value ) {
				if ( 'loc' === $name ) {
					$url->addChild( $name, esc_url( (string) $value ) );
				} elseif ( in_array( $name, array( 'lastmod', 'changefreq', 'priority' ), true ) ) {
					$url->addChild( $name, esc_xml( (string) $value ) );
				} elseif ( 'images' === $name && is_array( $value ) ) {
					foreach ( $value as $image ) {
						$url->addChild( 'image:image', null, self::IMAGE_NS )->addChild( 'image:loc', esc_url( (string) $image ), self::IMAGE_NS );
					}
				}
			}
		}

		return $urlset->asXML();
	}
}
