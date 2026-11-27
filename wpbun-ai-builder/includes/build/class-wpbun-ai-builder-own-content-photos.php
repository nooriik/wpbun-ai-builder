<?php
/**
 * Photos of the sample's trade swapped for the design's least trade-specific ones, and every photo described
 * plainly (WPBun_AI_Builder_Own_Content, step 4). Also run over the pages WPBun's AI wrote, which keep the
 * design's photos.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Photos for another trade.
 */
final class WPBun_AI_Builder_Own_Content_Photos {

	/**
	 * Photos of the sample's trade swapped for the design's plainer ones, and every photo described plainly.
	 *
	 * @param array                   $tree   A content tree, or the content of one section.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array
	 */
	public static function photos( array $tree, WPBun_AI_Builder_Design $design ): array {
		$photos  = (array) ( WPBun_AI_Builder_Own_Content_Facts::neutral( $design )['photos'] ?? array() );
		$trade   = array_values( array_filter( (array) ( $photos['trade'] ?? array() ), 'is_string' ) );
		$neutral = array_values( array_filter( (array) ( $photos['neutral'] ?? array() ), 'is_string' ) );
		$alts    = (array) ( $photos['alts'] ?? array() );
		if ( array() === $trade || array() === $neutral ) {
			return $tree;
		}
		$next = 0;
		$walk = static function ( $node ) use ( &$walk, &$next, $trade, $neutral, $alts ) {
			if ( ! is_array( $node ) ) {
				return $node;
			}
			if ( isset( $node['src'] ) && is_string( $node['src'] ) ) {
				$path = (string) wp_parse_url( $node['src'], PHP_URL_PATH );
				foreach ( $trade as $sample ) {
					if ( '' !== $path && substr( $path, -strlen( $sample ) ) === $sample ) {
						$swap        = $neutral[ $next % count( $neutral ) ];
						$node['src'] = substr( $node['src'], 0, strlen( $node['src'] ) - strlen( $sample ) ) . $swap;
						$path        = $swap;
						++$next;
						break;
					}
				}
				foreach ( $alts as $file => $alt ) {
					if ( is_string( $alt ) && '' !== $path && substr( $path, -strlen( (string) $file ) ) === (string) $file ) {
						$node['alt'] = $alt;
					}
				}
			}
			foreach ( $node as $key => $value ) {
				if ( is_array( $value ) ) {
					$node[ $key ] = $walk( $value );
				}
			}

			return $node;
		};

		return $walk( $tree );
	}
}
