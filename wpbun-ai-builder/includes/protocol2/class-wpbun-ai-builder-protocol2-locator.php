<?php
/**
 * Where things are in a working copy of protocol 2: a block by its key, the sections as a list, the place
 * `after` and `before` point at.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds blocks and sections.
 */
final class WPBun_AI_Builder_Protocol2_Locator {

	/**
	 * Find a block of a working copy by its ref.
	 *
	 * @param string $slot The slot.
	 * @param mixed  $ref  The ref.
	 * @param bool   $top  True when it must be a section.
	 * @return array|WP_Error `blocks` (the parsed content), `index`, `where` (the index entry).
	 */
	public static function locate( string $slot, $ref, bool $top = false ) {
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$blocks  = parse_blocks( WPBun_AI_Builder_Protocol2_Workspace::content( $slot ) );
		$index   = $outline::index( $blocks );
		if ( ! is_string( $ref ) || ! isset( $index[ $ref ] ) || ( $top && ! $index[ $ref ]['top'] ) ) {
			return new WP_Error(
				'wpbun_key_not_found',
				sprintf(
					/* translators: 1: "the page About", 2: the key. */
					$top ? __( '%1$s has no section %2$s. It may have been removed in the editor.', 'wpbun-ai-builder' ) : __( '%1$s has nothing with the key %2$s. It may have been removed in the editor.', 'wpbun-ai-builder' ),
					ucfirst( WPBun_AI_Builder_Protocol2_Workspace::target( $slot )->label() ),
					is_string( $ref ) ? $ref : '?'
				)
			);
		}

		return array(
			'blocks' => $blocks,
			'index'  => $index,
			'where'  => $index[ $ref ],
		);
	}

	/**
	 * The sections of a working copy as a list of markup strings, to add, remove and move them.
	 *
	 * @param array $blocks Parsed content.
	 * @return string[]
	 */
	public static function sections( array $blocks ): array {
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();
		$out     = array();
		foreach ( $outline::real( $blocks ) as $i ) {
			$out[] = trim( serialize_block( $blocks[ $i ] ) );
		}

		return $out;
	}

	/**
	 * Which of the sections a found section is: its place in the list sections() gives.
	 *
	 * @param array $found What locate() gave, for a section.
	 */
	public static function nth( array $found ): int {
		$outline = WPBun_AI_Builder_Protocol2_Above::outline();

		return (int) array_search( $found['where']['path'][0], $outline::real( $found['blocks'] ), true );
	}

	/**
	 * Where `after` / `before` point, as a position in the list of sections.
	 *
	 * @param array $in    The instruction.
	 * @param array $index The index of the content.
	 * @param int   $count How many sections there are.
	 * @return int|WP_Error
	 */
	public static function position( array $in, array $index, int $count ) {
		$tops = array();
		foreach ( $index as $ref => $where ) {
			if ( $where['top'] ) {
				$tops[] = $ref;
			}
		}
		if ( array_key_exists( 'after', $in ) && array_key_exists( 'before', $in ) ) {
			return new WP_Error( 'wpbun_bad_position', 'Give after or before, not both.' );
		}
		if ( array_key_exists( 'before', $in ) ) {
			if ( null === $in['before'] ) {
				return 0;
			}
			$at = array_search( $in['before'], $tops, true );
		} elseif ( isset( $in['after'] ) ) {
			$at = array_search( $in['after'], $tops, true );
			$at = false === $at ? false : $at + 1;
		} else {
			return $count;
		}
		if ( false === $at ) {
			return new WP_Error( 'wpbun_anchor_not_found', __( 'The section this should go next to is not on the page any more.', 'wpbun-ai-builder' ) );
		}

		return (int) $at;
	}

	/**
	 * The name of a section for the list of changes.
	 *
	 * @param array $block The section's parsed block.
	 */
	public static function section_name( array $block ): string {
		$name = $block['attrs']['metadata']['name'] ?? '';

		return is_string( $name ) && '' !== $name ? $name : __( 'A section', 'wpbun-ai-builder' );
	}
}
