<?php
/**
 * set_site_icon: the site icon (favicon) WordPress prints in the head of every page, for the browser tab, the home
 * screen of a phone and search results. A picture of the media library, square, or none. One version of the history,
 * so undo puts the icon before back.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sets the site icon.
 */
final class WPBun_AI_Builder_Protocol2_Site_Icon {

	/**
	 * The fields of the instruction.
	 */
	const FIELDS = array(
		'set_site_icon' => array( 'icon' ),
	);

	/**
	 * Set the icon, or take it away (icon 0).
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry Check only.
	 * @return array|WP_Error
	 */
	public static function run( array $in, string $id, bool $dry ) {
		unset( $id );
		$icon = $in['icon'] ?? null;
		if ( ! is_int( $icon ) || $icon < 0 ) {
			return new WP_Error( 'wpbun_bad_icon', 'icon is the id of a picture in the media library, or 0 for none.' );
		}
		if ( $icon > 0 ) {
			$meta = wp_get_attachment_metadata( $icon );
			if ( ! wp_attachment_is_image( $icon ) || ! is_array( $meta ) ) {
				return new WP_Error( 'wpbun_bad_icon', 'There is no picture ' . $icon . ' in the media library.' );
			}
			if ( (int) ( $meta['width'] ?? 0 ) !== (int) ( $meta['height'] ?? -1 ) || (int) $meta['width'] < 512 ) {
				return new WP_Error( 'wpbun_bad_icon', 'A site icon is square and at least 512 by 512 pixels; picture ' . $icon . ' is ' . (int) ( $meta['width'] ?? 0 ) . ' by ' . (int) ( $meta['height'] ?? 0 ) . '.' );
			}
		}
		$change = 0 === $icon ? __( 'Site icon removed', 'wpbun-ai-builder' ) : __( 'Site icon set', 'wpbun-ai-builder' );
		if ( $dry ) {
			return array(
				'changed' => false,
				'change'  => $change,
			);
		}
		$history = WPBun_AI_Builder_Protocol2_Above::history();
		$before  = $history::state( 'option:site_icon' );
		if ( 0 === $icon ) {
			delete_option( 'site_icon' );
		} else {
			update_option( 'site_icon', $icon );
		}

		return array(
			'changed' => true,
			'change'  => $change,
			'things'  => array( 'option:site_icon' => $before ),
		);
	}
}
