<?php
/**
 * Pictures in custom markup. An image block written with only the address of a picture of the media library is
 * given that picture's id (the block's `id` and the class wp-image-N on the img), which is what WordPress needs to
 * add width, height, srcset, sizes and lazy loading when it draws the page. Without it the original loads in full.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gives image blocks of custom markup their attachment.
 */
final class WPBun_AI_Builder_Protocol2_Custom_Media {

	/**
	 * The blocks, every image block with the id of its picture where the media library knows the address.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array
	 */
	public static function known( array $blocks ): array {
		foreach ( $blocks as $i => $block ) {
			if ( array() !== ( $block['innerBlocks'] ?? array() ) ) {
				$blocks[ $i ]['innerBlocks'] = self::known( $block['innerBlocks'] );
			}
			if ( 'core/image' !== $block['blockName'] || ! empty( $block['attrs']['id'] ) ) {
				continue;
			}
			$id = 1 === preg_match( '#<img\b[^>]*?\ssrc="([^"]+)"#i', (string) $block['innerHTML'], $m ) ? self::id( html_entity_decode( $m[1], ENT_QUOTES ) ) : 0;
			if ( $id < 1 ) {
				continue;
			}
			$blocks[ $i ]['attrs']['id'] = $id;
			$blocks[ $i ]['innerHTML']   = self::marked( (string) $block['innerHTML'], $id );
			foreach ( $block['innerContent'] as $n => $piece ) {
				if ( is_string( $piece ) ) {
					$blocks[ $i ]['innerContent'][ $n ] = self::marked( $piece, $id );
				}
			}
		}

		return $blocks;
	}

	/**
	 * The attachment a picture address belongs to; 0 when it is none. A sized file (photo-1024x683.webp) counts
	 * as its original.
	 *
	 * @param string $url The address.
	 * @return int
	 */
	private static function id( string $url ): int {
		if ( ! function_exists( 'attachment_url_to_postid' ) ) {
			return 0;
		}
		$id = (int) attachment_url_to_postid( $url );
		if ( $id < 1 ) {
			$id = (int) attachment_url_to_postid( (string) preg_replace( '#-\d{2,5}x\d{2,5}(\.[a-z0-9]{3,5})$#i', '$1', $url ) );
		}
		if ( $id < 1 ) {
			// WordPress keeps a large original as "-scaled": the address without it names the same picture.
			$id = (int) attachment_url_to_postid( (string) preg_replace( '#(\.[a-z0-9]{3,5})$#i', '-scaled$1', $url ) );
		}

		return $id;
	}

	/**
	 * The img tag with the class wp-image-N.
	 *
	 * @param string $html A piece of the block's HTML.
	 * @param int    $id   The attachment.
	 * @return string
	 */
	private static function marked( string $html, int $id ): string {
		if ( 1 !== preg_match( '#<img\b[^>]*>#i', $html, $m ) || false !== strpos( $m[0], 'wp-image-' ) ) {
			return $html;
		}
		$class = 'wp-image-' . $id;
		$img   = 1 === preg_match( '#\sclass="#i', $m[0] )
			? (string) preg_replace( '#\sclass="#i', ' class="' . $class . ' ', $m[0], 1 )
			: (string) preg_replace( '#\s*/?>$#', ' class="' . $class . '"/>', $m[0], 1 );

		return str_replace( $m[0], $img, $html );
	}
}
