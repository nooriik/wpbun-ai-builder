<?php
/**
 * The sitemap: WordPress's own (wp-sitemap.xml), without the pages hidden from search engines, without the
 * placeholder pages nobody has written yet, and without the list of authors. Left alone while a real SEO plugin
 * is active.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * What WordPress's sitemap lists.
 */
final class WPBun_AI_Builder_Seo_Sitemap {

	/**
	 * The ids of placeholder pages nobody has written yet (privacy, terms).
	 *
	 * @return int[]
	 */
	public static function unwritten(): array {
		$out   = array();
		$found = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => 20,
				'meta_key'    => WPBun_AI_Builder_Options::META_PLACEHOLDER, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $found as $page ) {
			if ( WPBun_AI_Builder_Handler::is_unwritten_placeholder( $page ) ) {
				$out[] = (int) $page->ID;
			}
		}

		return $out;
	}

	/**
	 * Leave pages hidden from search engines out of WordPress's sitemap.
	 *
	 * @param mixed $args The query of one sitemap page.
	 * @param mixed $type The post type.
	 * @return mixed
	 */
	public static function query( $args, $type ) {
		if ( ! is_array( $args ) || ! WPBun_AI_Builder_Seo::active() || ! in_array( $type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ) {
			return $args;
		}
		$query   = is_array( $args['meta_query'] ?? null ) ? $args['meta_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
		$query[] = array(
			'relation' => 'OR',
			array(
				'key'     => WPBun_AI_Builder_Seo_Fields::FIELDS['noindex'][0],
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => WPBun_AI_Builder_Seo_Fields::FIELDS['noindex'][0],
				'value'   => '1',
				'compare' => '!=',
			),
		);
		$args['meta_query'] = $query; // phpcs:ignore WordPress.DB.SlowDBQuery
		$exclude = (array) ( WPBun_AI_Builder_Seo_Settings::settings()['sitemap']['exclude'] ?? array() );
		if ( array() !== $exclude ) {
			$args['post__not_in'] = array_values( array_unique( array_merge( (array) ( $args['post__not_in'] ?? array() ), $exclude ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		}
		if ( 'page' === $type ) {
			$skip = self::unwritten();
			if ( array() !== $skip ) {
				$args['post__not_in'] = array_values( array_unique( array_merge( (array) ( $args['post__not_in'] ?? array() ), $skip ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
			}
		}

		return $args;
	}

	/**
	 * An entry of the sitemap: when it was last changed (WordPress 6.5 and later add this themselves).
	 *
	 * @param mixed $entry The entry.
	 * @param mixed $post  The post.
	 * @return mixed
	 */
	public static function entry( $entry, $post ) {
		if ( is_array( $entry ) && $post instanceof WP_Post && 1 !== preg_match( '/^[12]\d{3}-/', (string) ( $entry['lastmod'] ?? '' ) ) && WPBun_AI_Builder_Seo::active() ) {
			unset( $entry['lastmod'] );
			// A page written straight into the database can carry no date (0000-00-00): then the date it was made, or none.
			foreach ( array( 'get_post_modified_time', 'get_post_time' ) as $read ) {
				$when = (string) $read( 'c', true, $post );
				if ( 1 === preg_match( '/^[12]\d{3}-/', $when ) ) {
					$entry['lastmod'] = $when;
					break;
				}
			}
		}
		// The page's pictures, written by this plugin's renderer only (WordPress's own would drop them with a notice).
		if ( is_array( $entry ) && $post instanceof WP_Post && WPBun_AI_Builder_Seo_Sitemap_Images::on() ) {
			$images = WPBun_AI_Builder_Seo_Sitemap_Images::of( $post );
			if ( array() !== $images ) {
				$entry['images'] = $images;
			}
		}

		return $entry;
	}

	/**
	 * The list of authors is not a page a business site wants found: it is left out of the sitemap.
	 *
	 * @param mixed $provider The sitemap provider.
	 * @param mixed $name     Its name.
	 * @return mixed
	 */
	public static function provider( $provider, $name ) {
		/**
		 * Whether WordPress's sitemap lists the authors of the site.
		 *
		 * @param bool $keep False by default.
		 */
		if ( 'users' === $name && WPBun_AI_Builder_Seo::active() && ! apply_filters( 'wpbun_ai_builder_seo_sitemap_users', false ) ) {
			return false;
		}

		return $provider;
	}

	/**
	 * Whether WordPress's sitemap is on: the owner can switch it off (another tool makes one, or none is wanted).
	 *
	 * @param mixed $on What WordPress would do.
	 * @return mixed
	 */
	public static function enabled( $on ) {
		return WPBun_AI_Builder_Seo::active() && empty( WPBun_AI_Builder_Seo_Settings::settings()['sitemap']['on'] ) ? false : $on;
	}

	/**
	 * The kinds of page in the sitemap, without the ones the owner left out, and without attachments.
	 *
	 * @param mixed $types name => post type object.
	 * @return mixed
	 */
	public static function types( $types ) {
		if ( ! is_array( $types ) || ! WPBun_AI_Builder_Seo::active() ) {
			return $types;
		}
		foreach ( (array) ( WPBun_AI_Builder_Seo_Settings::settings()['sitemap']['skip'] ?? array() ) as $skip ) {
			unset( $types[ $skip ] );
		}

		return $types;
	}
}
