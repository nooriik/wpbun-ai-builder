<?php
/**
 * Pictures in the sitemap: each page's entry in wp-sitemap-posts-*.xml lists its featured image and the pictures
 * of its blocks as <image:image><image:loc>, so search engines find the business's own photos (Google's image
 * sitemap extension).
 *
 * WordPress's own sitemap drops any field of an entry other than loc, lastmod, changefreq and priority. So, when the
 * sitemap starts (`wp_sitemaps_init`), its renderer is swapped for WPBun_AI_Builder_Seo_Sitemap_Renderer, which
 * writes the same XML plus the pictures; the entries carry them as `images`. Left alone while another SEO plugin is
 * active, or when another plugin already put its own renderer in.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The pictures of the sitemap's entries.
 */
final class WPBun_AI_Builder_Seo_Sitemap_Images {

	/**
	 * At most this many pictures for one page (Google takes up to 1,000; a business page has a handful).
	 */
	const MOST = 20;

	/**
	 * Whether this plugin's renderer is in place, so entries may carry `images`.
	 *
	 * @var bool
	 */
	private static $on = false;

	/**
	 * Put the renderer that writes pictures in place of WordPress's own.
	 *
	 * @param mixed $sitemaps The WP_Sitemaps object.
	 */
	public static function install( $sitemaps ): void {
		/**
		 * Whether the sitemap lists each page's pictures.
		 *
		 * @param bool $on True by default.
		 */
		if ( ! is_object( $sitemaps ) || ! class_exists( 'WP_Sitemaps_Renderer' ) || ! WPBun_AI_Builder_Seo::active() || ! apply_filters( 'wpbun_ai_builder_sitemap_images', true ) ) {
			return;
		}
		if ( isset( $sitemaps->renderer ) && get_class( $sitemaps->renderer ) !== 'WP_Sitemaps_Renderer' ) {
			return;
		}
		$sitemaps->renderer = new WPBun_AI_Builder_Seo_Sitemap_Renderer();
		self::$on           = true;
	}

	/**
	 * Whether entries carry pictures now.
	 */
	public static function on(): bool {
		return self::$on;
	}

	/**
	 * Switch off again (tests).
	 */
	public static function reset(): void {
		self::$on = false;
	}

	/**
	 * The addresses of a post's pictures: the featured image, then the pictures and covers of its blocks, each once.
	 *
	 * @param WP_Post $post The post.
	 * @return string[]
	 */
	public static function of( WP_Post $post ): array {
		$ids = array( (int) get_post_thumbnail_id( $post->ID ) );
		if ( preg_match_all( '/<!-- wp:(?:image|cover|media-text) \{[^>]*?"(?:id|mediaId)":(\d+)/', (string) $post->post_content, $found ) ) {
			$ids = array_merge( $ids, array_map( 'intval', $found[1] ) );
		}
		$out = array();
		foreach ( array_unique( array_filter( $ids ) ) as $id ) {
			$url = wp_attachment_is_image( $id ) ? (string) wp_get_attachment_url( $id ) : '';
			if ( '' !== $url ) {
				$out[] = $url;
			}
			if ( count( $out ) >= self::MOST ) {
				break;
			}
		}

		return array_values( array_unique( $out ) );
	}
}
