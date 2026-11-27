<?php
/**
 * The picture of a design for a picker or a gallery card.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A design's preview picture.
 */
final class WPBun_AI_Builder_Design_Preview {

	/**
	 * A design's picture for the picker: the one design.json names (`preview`), a preview file in the design's
	 * folder, or the first of its photos.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string An address, or '' when the design has no picture.
	 */
	public static function url( WPBun_AI_Builder_Design $design ): string {
		$names    = array( 'preview.jpg', 'preview.webp', 'preview.png' );
		$manifest = $design->manifest();
		if ( is_string( $manifest['preview'] ?? null ) && 1 === preg_match( '/^[a-z0-9][a-z0-9_\/-]*\.(jpg|jpeg|png|webp)$/', $manifest['preview'] ) ) {
			array_unshift( $names, $manifest['preview'] );
		}
		foreach ( (array) ( $design->generated( 'images' )['images'] ?? array() ) as $image ) {
			if ( is_array( $image ) && is_string( $image['file'] ?? null ) && 1 === preg_match( '/^[a-z0-9][a-z0-9_-]*\.(jpg|jpeg|png|webp)$/', $image['file'] ) ) {
				$names[] = 'assets/images/' . $image['file'];
				break;
			}
		}
		foreach ( $names as $name ) {
			if ( is_file( $design->dir() . '/' . $name ) ) {
				return $design->file_url( $name );
			}
		}

		return '';
	}
}
