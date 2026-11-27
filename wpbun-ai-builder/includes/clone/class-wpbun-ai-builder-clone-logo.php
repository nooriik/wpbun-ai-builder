<?php
/**
 * Round 11, the site clone: the logo of the source in its header and footer. The first picture inside a link to the
 * home page is the logo: it becomes the site logo block, so the owner changes it in one place.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The logo of a cloned site.
 */
final class WPBun_AI_Builder_Clone_Logo {

	/**
	 * The nodes of a header or a footer with the logo marked.
	 *
	 * @param array[]                         $nodes The nodes.
	 * @param WPBun_AI_Builder_Clone_Link_Map $links The clone's links.
	 * @return array[]
	 */
	public static function mark( array $nodes, WPBun_AI_Builder_Clone_Link_Map $links ): array {
		$done = false;
		foreach ( $nodes as $i => $node ) {
			$nodes[ $i ] = self::walk( $node, $links, false, $done );
		}

		return $nodes;
	}

	/**
	 * The address of the logo's picture, or ''.
	 *
	 * @param array[]                         $nodes The nodes of the header and the footer.
	 * @param WPBun_AI_Builder_Clone_Link_Map $links The clone's links.
	 */
	public static function source( array $nodes, WPBun_AI_Builder_Clone_Link_Map $links ): string {
		$found = '';
		$walk  = static function ( array $node, bool $home ) use ( &$walk, &$found, $links ): void {
			$home = $home || ( isset( $node['href'] ) && '/' === $links->to( $node['href'] ) );
			if ( '' === $found && $home && 'img' === $node['k'] ) {
				$found = $node['src'];
			}
			foreach ( $node['c'] ?? array() as $child ) {
				$walk( $child, $home );
			}
		};
		foreach ( $nodes as $node ) {
			$walk( $node, false );
		}

		return $found;
	}

	/**
	 * Mark the first picture inside a link to the home page.
	 *
	 * @param array                           $node  The node.
	 * @param WPBun_AI_Builder_Clone_Link_Map $links The clone's links.
	 * @param bool                            $home  Whether a box above links to the home page.
	 * @param bool                            $done  Whether the logo is found.
	 */
	private static function walk( array $node, WPBun_AI_Builder_Clone_Link_Map $links, bool $home, bool &$done ): array {
		if ( $done ) {
			return $node;
		}
		$here = isset( $node['href'] ) && $links->inside( $node['href'] ) && '/' === $links->to( $node['href'] );
		if ( ( $home || $here ) && 'img' === $node['k'] ) {
			$done         = true;
			$node['logo'] = true;
			foreach ( $node['s'] as $v => $map ) {
				unset( $node['s'][ $v ]['height'], $node['s'][ $v ]['max-height'] );
			}

			return $node;
		}
		foreach ( $node['c'] ?? array() as $i => $child ) {
			$node['c'][ $i ] = self::walk( $child, $links, $home || $here, $done );
		}
		if ( $here && $done ) {
			// The site logo block links to the home page itself.
			unset( $node['href'] );
		}

		return $node;
	}
}
