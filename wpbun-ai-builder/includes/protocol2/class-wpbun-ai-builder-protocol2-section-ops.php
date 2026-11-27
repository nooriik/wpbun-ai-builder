<?php
/**
 * The instructions of protocol 2 that change one section of a page: add one made from a pattern of the design,
 * take one off, move one, build one again in place. The rest of the page is never touched.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * One section.
 */
final class WPBun_AI_Builder_Protocol2_Section_Ops {

	/**
	 * The markup of one of the design's patterns with content, as a new section.
	 *
	 * @param array  $in  The instruction (pattern, content, anchor).
	 * @param string $key The section's key.
	 * @param bool   $dry True to check only (the design's own copies of photos are used, nothing is imported).
	 * @return string|WP_Error
	 */
	private static function render( array $in, string $key, bool $dry ) {
		if ( WPBun_AI_Builder_Protocol2_Custom::PATTERN === ( $in['pattern'] ?? null ) ) {
			return WPBun_AI_Builder_Protocol2_Custom::build( $in['content'] ?? null, $key );
		}
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design ) {
			return new WP_Error( 'wpbun_no_design', __( 'This site has no design from the AI builder yet, so there are no sections to add. Build the website first.', 'wpbun-ai-builder' ) );
		}
		$known = WPBun_AI_Builder_Designs::known()[ $design->slug() ];
		if ( ! is_string( $in['pattern'] ?? null ) || ! in_array( $in['pattern'], $known, true ) ) {
			/* translators: %s: design name. */
			return new WP_Error( 'wpbun_unknown_pattern', sprintf( __( 'The design %s has no such section.', 'wpbun-ai-builder' ), $design->name() ) );
		}
		$content = $in['content'] ?? array();
		if ( ! is_array( $content ) || strlen( (string) wp_json_encode( $content ) ) > 200000 ) {
			return new WP_Error( 'wpbun_bad_content', 'content is an object in the shape of the pattern, at most 200 KB.' );
		}
		$anchor = isset( $in['anchor'] ) && is_string( $in['anchor'] ) ? sanitize_title( $in['anchor'] ) : '';
		$photos = $dry
			? WPBun_AI_Builder_Designs::bundled_photos( $design )
			: WPBun_AI_Builder_Media::library_photos( $design );
		$result = WPBun_AI_Builder_Designs::render( $design, $in['pattern'], $content, WPBun_AI_Builder_Plugin::site_facts( $design ), $photos, $key, $anchor );
		if ( array() !== $result['errors'] ) {
			return new WP_Error( 'wpbun_bad_markup', 'The section could not be built from this content: ' . $result['errors'][0] );
		}

		return trim( $result['markup'] );
	}

	/**
	 * The title a person knows a pattern by.
	 *
	 * @param string $pattern The pattern.
	 */
	private static function pattern_title( string $pattern ): string {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$info   = null === $design || WPBun_AI_Builder_Protocol2_Custom::PATTERN === $pattern ? array( 'title' => __( 'Custom section', 'wpbun-ai-builder' ) ) : $design->pattern_info( $pattern );

		return (string) ( $info['title'] ?? $pattern );
	}

	/**
	 * Add a section made from one of the design's patterns.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function add( array $in, string $id, bool $dry ) {
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$blocks  = parse_blocks( WPBun_AI_Builder_Protocol2_Workspace::content( $slot ) );
		$index   = $outline::index( $blocks );
		$key     = $in['key'] ?? '';
		if ( ! is_string( $key ) || 1 !== preg_match( '/^[a-z][a-zA-Z0-9-]*(\.[a-zA-Z0-9][a-zA-Z0-9-]*){1,5}$/', $key ) ) {
			return new WP_Error( 'wpbun_bad_key', 'key is the new section\'s key, for example home.faq.' );
		}
		foreach ( array_keys( $index ) as $ref ) {
			if ( $ref === $key || 0 === strpos( $ref, $key . '.' ) ) {
				return new WP_Error( 'wpbun_key_exists', __( 'A section with that key is already on the page.', 'wpbun-ai-builder' ) );
			}
		}
		$sections = WPBun_AI_Builder_Protocol2_Locator::sections( $blocks );
		$at       = WPBun_AI_Builder_Protocol2_Locator::position( $in, $index, count( $sections ) );
		if ( is_wp_error( $at ) ) {
			return $at;
		}
		$markup = self::render( $in, $key, $dry );
		if ( is_wp_error( $markup ) ) {
			return $markup;
		}
		array_splice( $sections, $at, 0, array( $markup ) );
		$kept = WPBun_AI_Builder_Protocol2_Workspace::keep( $slot, implode( "\n\n", $sections ) );
		if ( is_wp_error( $kept ) ) {
			return $kept;
		}

		return array(
			'changed' => ! $dry,
			'key'     => $key,
			/* translators: %s: section name. */
			'change'  => sprintf( __( 'Section added: %s', 'wpbun-ai-builder' ), self::pattern_title( $in['pattern'] ) ),
		);
	}

	/**
	 * Take a section off the page.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function remove( array $in, string $id, bool $dry ) {
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$found = WPBun_AI_Builder_Protocol2_Locator::locate( $slot, $in['key'] ?? null, true );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		if ( count( $outline::real( $found['blocks'] ) ) < 2 ) {
			return new WP_Error( 'wpbun_last_section', __( 'This is the only section left, so it was kept. A page needs at least one.', 'wpbun-ai-builder' ) );
		}
		$name     = WPBun_AI_Builder_Protocol2_Locator::section_name( $found['blocks'][ $found['where']['path'][0] ] );
		$sections = WPBun_AI_Builder_Protocol2_Locator::sections( $found['blocks'] );
		array_splice( $sections, WPBun_AI_Builder_Protocol2_Locator::nth( $found ), 1 );
		$kept = WPBun_AI_Builder_Protocol2_Workspace::keep( $slot, implode( "\n\n", $sections ) );
		if ( is_wp_error( $kept ) ) {
			return $kept;
		}

		return array(
			'changed' => ! $dry,
			'key'     => $in['key'],
			/* translators: %s: section name. */
			'change'  => sprintf( __( 'Section removed: %s', 'wpbun-ai-builder' ), $name ),
		);
	}

	/**
	 * Move a section up or down the page. Its content is not touched.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function move( array $in, string $id, bool $dry ) {
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$found = WPBun_AI_Builder_Protocol2_Locator::locate( $slot, $in['key'] ?? null, true );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		if ( ! array_key_exists( 'after', $in ) && ! array_key_exists( 'before', $in ) ) {
			return new WP_Error( 'wpbun_bad_position', 'Say where it goes: after or before another section (null for the end or the start).' );
		}
		if ( ( $in['after'] ?? null ) === $in['key'] || ( $in['before'] ?? null ) === $in['key'] ) {
			return new WP_Error( 'wpbun_bad_position', 'A section cannot be moved next to itself.' );
		}
		$from     = WPBun_AI_Builder_Protocol2_Locator::nth( $found );
		$sections = WPBun_AI_Builder_Protocol2_Locator::sections( $found['blocks'] );
		// "after: null" means the end for a move, as "before: null" means the start.
		$to = array_key_exists( 'after', $in ) && null === $in['after'] ? count( $sections ) : WPBun_AI_Builder_Protocol2_Locator::position( $in, $found['index'], count( $sections ) );
		if ( is_wp_error( $to ) ) {
			return $to;
		}
		$moving = $sections[ $from ];
		array_splice( $sections, $from, 1 );
		array_splice( $sections, $to > $from ? $to - 1 : $to, 0, array( $moving ) );
		$before = WPBun_AI_Builder_Protocol2_Workspace::content( $slot );
		$kept   = WPBun_AI_Builder_Protocol2_Workspace::keep( $slot, implode( "\n\n", $sections ) );
		if ( is_wp_error( $kept ) ) {
			return $kept;
		}

		return array(
			'changed' => WPBun_AI_Builder_Protocol2_Workspace::content( $slot ) !== $before && ! $dry,
			'key'     => $in['key'],
			/* translators: %s: section name. */
			'change'  => sprintf( __( 'Section moved: %s', 'wpbun-ai-builder' ), WPBun_AI_Builder_Protocol2_Locator::section_name( $found['blocks'][ $found['where']['path'][0] ] ) ),
		);
	}

	/**
	 * Build one section again in place, from the same or another pattern. The rest of the page is not touched.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function replace( array $in, string $id, bool $dry ) {
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$found = WPBun_AI_Builder_Protocol2_Locator::locate( $slot, $in['key'] ?? null, true );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$old     = $found['blocks'][ $found['where']['path'][0] ];
		$key     = $outline::key_of( $old );
		if ( '' === $key ) {
			return new WP_Error( 'wpbun_not_built', __( 'That section was added by hand, so the AI builder does not rebuild it. Change its texts one by one instead.', 'wpbun-ai-builder' ) );
		}
		if ( ! isset( $in['anchor'] ) && is_string( $old['attrs']['anchor'] ?? null ) ) {
			$in['anchor'] = $old['attrs']['anchor'];
		}
		$markup = self::render( $in, $key, $dry );
		if ( is_wp_error( $markup ) ) {
			return $markup;
		}
		$sections = WPBun_AI_Builder_Protocol2_Locator::sections( $found['blocks'] );
		$sections[ WPBun_AI_Builder_Protocol2_Locator::nth( $found ) ] = $markup;
		$kept = WPBun_AI_Builder_Protocol2_Workspace::keep( $slot, implode( "\n\n", $sections ) );
		if ( is_wp_error( $kept ) ) {
			return $kept;
		}

		return array(
			'changed' => ! $dry,
			'key'     => $in['key'],
			/* translators: %s: section name. */
			'change'  => sprintf( __( 'Section rebuilt: %s', 'wpbun-ai-builder' ), self::pattern_title( $in['pattern'] ) ),
		);
	}
}
