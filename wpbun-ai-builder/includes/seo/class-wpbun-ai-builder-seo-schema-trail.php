<?php
/**
 * The breadcrumb trail of a page: the way from the home page to it. Home, the pages above it (or the blog, or the
 * list of its type), itself. The structured data and the breadcrumbs a visitor sees are both made from it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The way from the home page to a page.
 */
final class WPBun_AI_Builder_Seo_Schema_Trail {

	/**
	 * The way from the home page to a post: Home, the pages above it (or the blog, or the list of its type), itself.
	 *
	 * @param WP_Post|null $post The post, or null for the page in view.
	 * @return array[] Each: `name`, `url`.
	 */
	public static function trail( $post = null ): array {
		$trail = array(
			array(
				'name' => __( 'Home', 'wpbun-ai-builder' ),
				'url'  => home_url( '/' ),
			),
		);
		if ( ! $post instanceof WP_Post ) {
			list( $post, $list ) = self::in_view();
			if ( null !== $list ) {
				$trail[] = $list;

				return $trail;
			}
		}
		if ( ! $post instanceof WP_Post || WPBun_AI_Builder_Seo_Resolver::is_front( $post->ID ) ) {
			return $trail;
		}
		$trail   = array_merge( $trail, self::above( $post ) );
		$trail[] = array(
			'name' => wp_specialchars_decode( wp_strip_all_tags( (string) get_the_title( $post ) ), ENT_QUOTES ),
			'url'  => (string) get_permalink( $post ),
		);

		return $trail;
	}

	/**
	 * What the request shows: a post, or a list that is the last step of the trail itself.
	 *
	 * @return array The post in view (or null), and the step of a list of a term or of a content type (or null).
	 */
	private static function in_view(): array {
		$object = get_queried_object();
		if ( is_singular() && $object instanceof WP_Post ) {
			return array( $object, null );
		}
		if ( is_home() && ! is_front_page() && (int) get_option( 'page_for_posts', 0 ) > 0 ) {
			return array( get_post( (int) get_option( 'page_for_posts', 0 ) ), null );
		}
		if ( ( is_category() || is_tag() || is_tax() ) && $object instanceof WP_Term ) {
			$link = get_term_link( $object );

			return array(
				null,
				array(
					'name' => (string) $object->name,
					'url'  => is_string( $link ) ? $link : '',
				),
			);
		}
		if ( is_post_type_archive() ) {
			return array(
				null,
				array(
					'name' => (string) post_type_archive_title( '', false ),
					'url'  => (string) get_post_type_archive_link( (string) get_query_var( 'post_type' ) ),
				),
			);
		}

		return array( null, null );
	}

	/**
	 * The steps between the home page and a post: the live pages above a page, the blog above a post, the list of
	 * its type above an entry.
	 *
	 * @param WP_Post $post The post.
	 * @return array[] Each: `name`, `url`.
	 */
	private static function above( WP_Post $post ): array {
		$steps = array();
		if ( 'page' === $post->post_type ) {
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
				if ( 'publish' === get_post_status( $ancestor ) ) {
					$steps[] = array(
						'name' => wp_specialchars_decode( wp_strip_all_tags( (string) get_the_title( $ancestor ) ), ENT_QUOTES ),
						'url'  => (string) get_permalink( $ancestor ),
					);
				}
			}
		} elseif ( 'post' === $post->post_type ) {
			$blog = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts', 0 ) : 0;
			if ( $blog > 0 && 'publish' === get_post_status( $blog ) ) {
				$steps[] = array(
					'name' => wp_specialchars_decode( wp_strip_all_tags( (string) get_the_title( $blog ) ), ENT_QUOTES ),
					'url'  => (string) get_permalink( $blog ),
				);
			}
		} else {
			$type = get_post_type_object( $post->post_type );
			$link = $type && $type->has_archive ? get_post_type_archive_link( $post->post_type ) : '';
			if ( is_string( $link ) && '' !== $link ) {
				$steps[] = array(
					'name' => (string) $type->labels->name,
					'url'  => $link,
				);
			}
		}

		return $steps;
	}
}
