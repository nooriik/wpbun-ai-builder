<?php
/**
 * The two instructions of protocol 2 that only read: what the site has, and the outline of one page.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * read_site and read_page.
 */
final class WPBun_AI_Builder_Protocol2_Reads {

	/**
	 * What the site has: pages, menu, facts, the design's patterns, pictures.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function site( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to do this.', 'wpbun-ai-builder' ) );
		}
		$context = WPBun_AI_Builder_Protocol2_Above::context();

		return array( 'changed' => false ) + $context::site();
	}

	/**
	 * The outline of a page, post, the header or the footer.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function page( array $in, string $id, bool $dry ) {
		$slot = WPBun_AI_Builder_Protocol2_Workspace::open( $in, false );
		if ( is_wp_error( $slot ) ) {
			return $slot;
		}
		$context = WPBun_AI_Builder_Protocol2_Above::context();

		return array( 'changed' => false ) + $context::describe( WPBun_AI_Builder_Protocol2_Workspace::target( $slot ), WPBun_AI_Builder_Protocol2_Workspace::content( $slot ) );
	}
}
