<?php
/**
 * Where the blocks of a page are: every block that can be named, by its ref, with the way to it in the parsed tree.
 *
 * The rules of a ref (the builder's key, `@3` for a section without one, `section/1.0.2` for the way down) are in
 * WPBun_AI_Builder_Page_Outline, the door to this class.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The index of block content: refs, and reading and writing a block at its place.
 */
final class WPBun_AI_Builder_Outline_Index {

	/**
	 * The positions, in a list of parsed blocks, of the real blocks (parse_blocks also returns the white space
	 * between blocks, as blocks without a name).
	 *
	 * @param array $blocks Parsed blocks.
	 * @return int[]
	 */
	public static function real( array $blocks ): array {
		$out = array();
		foreach ( $blocks as $i => $block ) {
			// Text outside any block (a page written in the classic editor) counts too, so it is never lost.
			if ( is_array( $block ) && ( ! empty( $block['blockName'] ) || '' !== trim( (string) ( $block['innerHTML'] ?? '' ) ) ) ) {
				$out[] = $i;
			}
		}

		return $out;
	}

	/**
	 * The builder's key of a block, or ''.
	 *
	 * @param array $block A parsed block.
	 */
	public static function key_of( array $block ): string {
		$key = $block['attrs']['metadata']['wpbun'] ?? '';

		return is_string( $key ) ? $key : '';
	}

	/**
	 * How often each key is on the page.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param array $counts Counted so far.
	 * @return array key => count
	 */
	private static function count_keys( array $blocks, array $counts = array() ): array {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			$key = self::key_of( $block );
			if ( '' !== $key ) {
				$counts[ $key ] = ( $counts[ $key ] ?? 0 ) + 1;
			}
			$counts = self::count_keys( $block['innerBlocks'] ?? array(), $counts );
		}

		return $counts;
	}

	/**
	 * Every block that can be named, in page order: ref => where it is.
	 *
	 * @param array $blocks Parsed blocks (the whole content).
	 * @return array[] ref => array( 'path' => int[] positions in the parsed tree, 'section' => ref, 'top' => bool )
	 */
	public static function index( array $blocks ): array {
		$counts = self::count_keys( $blocks );
		$out    = array();
		$n      = 0;
		foreach ( self::real( $blocks ) as $i ) {
			++$n;
			$key     = self::key_of( $blocks[ $i ] );
			$section = '' !== $key && 1 === $counts[ $key ] && ! isset( $out[ $key ] ) ? $key : '@' . $n;
			$out[ $section ] = array(
				'path'    => array( $i ),
				'section' => $section,
				'top'     => true,
			);
			self::index_inner( $blocks[ $i ]['innerBlocks'] ?? array(), array( $i ), array(), $section, $counts, $out );
		}

		return $out;
	}

	/**
	 * The blocks inside one section, for index().
	 *
	 * @param array  $blocks  The inner blocks.
	 * @param int[]  $path    Positions down to the parent.
	 * @param int[]  $way     The way down from the section, counted over real blocks.
	 * @param string $section The section's ref.
	 * @param array  $counts  How often each key is on the page.
	 * @param array  $out     The index being built.
	 */
	private static function index_inner( array $blocks, array $path, array $way, string $section, array $counts, array &$out ): void {
		$n = 0;
		foreach ( self::real( $blocks ) as $i ) {
			$here   = array_merge( $way, array( $n ) );
			$key    = self::key_of( $blocks[ $i ] );
			$ref    = '' !== $key && 1 === $counts[ $key ] && ! isset( $out[ $key ] ) ? $key : $section . '/' . implode( '.', $here );
			$inner  = array_merge( $path, array( $i ) );
			$out[ $ref ] = array(
				'path'    => $inner,
				'section' => $section,
				'top'     => false,
			);
			self::index_inner( $blocks[ $i ]['innerBlocks'] ?? array(), $inner, $here, $section, $counts, $out );
			++$n;
		}
	}

	/**
	 * The block at a place of the tree.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param int[] $path   Positions.
	 * @return array|null
	 */
	public static function at( array $blocks, array $path ) {
		$block = null;
		foreach ( $path as $i ) {
			if ( ! isset( $blocks[ $i ] ) ) {
				return null;
			}
			$block  = $blocks[ $i ];
			$blocks = $block['innerBlocks'] ?? array();
		}

		return $block;
	}

	/**
	 * Put a changed block back at its place.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param int[] $path   Positions.
	 * @param array $block  The block.
	 * @return array The blocks.
	 */
	public static function put( array $blocks, array $path, array $block ): array {
		$i = array_shift( $path );
		if ( array() === $path ) {
			$blocks[ $i ] = $block;
		} else {
			$blocks[ $i ]['innerBlocks'] = self::put( $blocks[ $i ]['innerBlocks'], $path, $block );
		}

		return $blocks;
	}
}
