<?php
/**
 * add_listing of protocol 2: a section that lists posts, pages or entries of a content type, as a grid of cards,
 * as rows, or as one large entry and more. It is an add_section with the pattern picked (the design says which
 * pattern draws which layout) and its content worked out (WPBun_AI_Builder_Protocol2_Dynamic_Listing_Content).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds a list.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Listings {

	/**
	 * Add a section that lists posts, pages or entries of a content type.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function add( array $in, string $id, bool $dry ) {
		$layout = $in['layout'] ?? 'grid';
		if ( ! in_array( $layout, array( 'grid', 'list', 'featured' ), true ) ) {
			return new WP_Error( 'wpbun_bad_listing', 'layout is grid (cards), list (rows) or featured (one large, then cards).' );
		}
		$names   = array(
			'grid'     => __( 'a grid of cards', 'wpbun-ai-builder' ),
			'list'     => __( 'a list in rows', 'wpbun-ai-builder' ),
			'featured' => __( 'one large entry and more', 'wpbun-ai-builder' ),
		);
		$pattern = WPBun_AI_Builder_Protocol2_Dynamic_Support::pattern( 'listing.' . $layout, $names[ $layout ] );
		if ( is_wp_error( $pattern ) ) {
			return $pattern;
		}
		$defaults = array(
			'grid'     => 6,
			'list'     => 5,
			'featured' => 3,
		);
		$dynamic  = WPBun_AI_Builder_Protocol2_Above::dynamic();
		$content  = WPBun_AI_Builder_Protocol2_Dynamic_Listing_Content::of( $in, $dynamic::MAX_PER_PAGE, $defaults[ $layout ] );
		if ( is_wp_error( $content ) ) {
			return $content;
		}
		$taxonomy = $content['_taxonomy'];
		unset( $content['_taxonomy'] );
		$extras = self::extras( $in, $layout, $taxonomy );
		if ( is_wp_error( $extras ) ) {
			return $extras;
		}
		$content += $extras;
		$made     = WPBun_AI_Builder_Protocol2_Dynamic_Support::add_section( $in, $pattern, $content, $id, $dry );
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		$made['pattern'] = $pattern;
		$made['lists']   = $content['type'];
		/* translators: %s: the section's heading. */
		$made['change'] = sprintf( __( 'List added: %s', 'wpbun-ai-builder' ), $content['title'] );

		return $made;
	}

	/**
	 * What only some layouts have: columns (a grid), the row of categories to filter by, the page links.
	 *
	 * @param array  $in       The instruction.
	 * @param string $layout   grid, list or featured.
	 * @param string $taxonomy The taxonomy of what is listed, '' when it has none.
	 * @return array|WP_Error `columns`, `filter`, `pagination`, each only when asked for.
	 */
	private static function extras( array $in, string $layout, string $taxonomy ) {
		$out = array();
		if ( isset( $in['columns'] ) ) {
			if ( 'grid' !== $layout || ! in_array( $in['columns'], array( 2, 3, 4 ), true ) ) {
				return new WP_Error( 'wpbun_bad_listing', 'columns is 2, 3 or 4, and only a grid has columns.' );
			}
			$out['columns'] = $in['columns'];
		}
		foreach ( array( 'filter', 'pagination' ) as $switch ) {
			if ( isset( $in[ $switch ] ) && ! is_bool( $in[ $switch ] ) ) {
				return new WP_Error( 'wpbun_bad_listing', $switch . ' is true or false.' );
			}
		}
		if ( true === ( $in['filter'] ?? false ) ) {
			if ( '' === $taxonomy || 'featured' === $layout ) {
				return new WP_Error( 'wpbun_bad_listing', __( 'Only a grid or a list of content that has categories can show the row of categories to filter by.', 'wpbun-ai-builder' ) );
			}
			$out['filter'] = $taxonomy;
		}
		if ( true === ( $in['pagination'] ?? false ) ) {
			if ( 'featured' === $layout ) {
				return new WP_Error( 'wpbun_bad_listing', __( 'The featured layout has no page links. Use a grid or a list for a long list.', 'wpbun-ai-builder' ) );
			}
			$out['pagination'] = true;
		}

		return $out;
	}
}
