<?php
/**
 * Dotted paths into a content tree: setting a value, and the path of the list a design makes item pages for.
 * Reading a path is WPBun_AI_Builder_Content::get().
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Paths into a content tree.
 */
final class WPBun_AI_Builder_Own_Content_Paths {

	/**
	 * The content path of the list the design makes item pages for (for example pages.home.services.services), or ''.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function each_path( WPBun_AI_Builder_Design $design ): string {
		foreach ( (array) ( $design->manifest()['pages'] ?? array() ) as $page ) {
			if ( is_array( $page ) && is_string( $page['each'] ?? null ) ) {
				return ltrim( $page['each'], '@' );
			}
		}

		return '';
	}

	/**
	 * Set a dotted path, making maps on the way.
	 *
	 * @param array  $data  The tree.
	 * @param string $path  The path.
	 * @param mixed  $value The value.
	 */
	public static function set( array &$data, string $path, $value ): void {
		$node  = &$data;
		$parts = explode( '.', $path );
		$last  = array_pop( $parts );
		foreach ( $parts as $part ) {
			if ( ! isset( $node[ $part ] ) || ! is_array( $node[ $part ] ) ) {
				$node[ $part ] = array();
			}
			$node = &$node[ $part ];
		}
		$node[ $last ] = $value;
	}
}
