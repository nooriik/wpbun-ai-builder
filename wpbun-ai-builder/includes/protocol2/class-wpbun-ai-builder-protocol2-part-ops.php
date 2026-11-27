<?php
/**
 * set_part: the whole header or footer as custom markup with a stylesheet of its own
 * (WPBun_AI_Builder_Protocol2_Custom). The part is kept through the workspace, so the turn is in the history.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes a header or footer.
 */
final class WPBun_AI_Builder_Protocol2_Part_Ops {

	/**
	 * Replace a part.
	 *
	 * @param array  $in  The instruction: `part`, `markup`, `css`, `expect`.
	 * @param string $id  The request's id.
	 * @param bool   $dry Check only.
	 * @return array|WP_Error
	 */
	public static function set( array $in, string $id, bool $dry ) {
		if ( ! isset( $in['part'] ) ) {
			return new WP_Error( 'wpbun_bad_target', 'part is header or footer.' );
		}
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$markup = WPBun_AI_Builder_Protocol2_Custom::build( $in, '' );
		if ( is_wp_error( $markup ) ) {
			return $markup;
		}
		if ( 'header' === $in['part'] && false === strpos( $markup, '<!-- wp:navigation' ) ) {
			return new WP_Error( 'wpbun_bad_custom', 'A header needs the menu: keep the navigation block of the header you read with get_part.' );
		}
		$kept = WPBun_AI_Builder_Protocol2_Workspace::keep( $slot, $markup );
		if ( is_wp_error( $kept ) ) {
			return $kept;
		}

		return array(
			'changed' => ! $dry,
			'change'  => 'header' === $in['part'] ? __( 'Header rewritten', 'wpbun-ai-builder' ) : __( 'Footer rewritten', 'wpbun-ai-builder' ),
		);
	}
}
