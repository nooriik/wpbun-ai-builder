<?php
/**
 * The logo and colour fields of the one-page form. What they show is read here; the markup is views/brand-fields.php.
 * After the build, the logo and colours are changed in Edit with AI.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The logo and colour fields.
 */
final class WPBun_AI_Builder_Brand_Fields {

	/**
	 * The fields, as HTML.
	 *
	 * @param array $brand What is chosen now (clean_brand()'s shape); empty for nothing yet.
	 */
	public static function html( array $brand ): string {
		// Nothing chosen yet: a logo made from the initials is the start, so the header never shows the bare name.
		$logo_mode = (string) ( $brand['logo_mode'] ?? 'generated' );
		$logo_id   = (int) ( $brand['logo_id'] ?? 0 );
		$logo_url  = $logo_id > 0 && wp_attachment_is_image( $logo_id ) ? (string) wp_get_attachment_url( $logo_id ) : '';
		$mark      = '' !== $logo_url && is_string( $brand['mark'] ?? null ) ? (string) $brand['mark'] : '';
		if ( '' === $logo_url ) {
			$logo_id   = 0;
			// A made logo is drawn again on the screen; an uploaded one that is gone is no logo.
			$logo_mode = 'generated' === $logo_mode ? 'generated' : 'none';
		}
		$modes = array(
			'none'      => __( 'No logo yet', 'wpbun-ai-builder' ),
			'upload'    => __( 'Upload mine', 'wpbun-ai-builder' ),
			'generated' => __( 'Make one for me', 'wpbun-ai-builder' ),
		);

		return WPBun_AI_Builder_Admin_Views::view(
			'brand-fields',
			array(
				'mark'        => $mark,
				'logo_id'     => $logo_id,
				'logo_mode'   => $logo_mode,
				'logo_url'    => $logo_url,
				'modes'       => $modes,
				'shape'       => 'circle' === substr( $mark, -6 ) ? 'circle' : 'square',
				'colour_mode' => 'own' === ( $brand['colour_mode'] ?? '' ) ? 'own' : 'design',
				'primary'     => (string) ( $brand['primary'] ?? '' ),
				'accent'      => (string) ( $brand['accent'] ?? '' ),
				'errors_html' => WPBun_AI_Builder_Admin_Views::errors( array( 'logo', 'primary', 'accent' ) ),
			)
		);
	}
}
