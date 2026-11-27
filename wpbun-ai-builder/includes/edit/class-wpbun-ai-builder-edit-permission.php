<?php
/**
 * Who may use the routes of "Edit with AI", and the page, header or footer a request names when the user may
 * change it. WordPress has checked the cookie and the REST nonce before any of this runs.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rights of the Edit with AI routes.
 */
final class WPBun_AI_Builder_Edit_Permission {

	/**
	 * Who may use the screen's routes: a signed-in user who can edit pages. WordPress has checked the cookie and
	 * the REST nonce by now; each route then checks the page it is asked about.
	 *
	 * @return true|WP_Error
	 */
	public static function permission() {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'rest_not_logged_in', __( 'Sign in to WordPress first.', 'wpbun-ai-builder' ), array( 'status' => 401 ) );
		}
		if ( ! current_user_can( 'edit_pages' ) && ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account is not allowed to edit pages.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * The page a request names, when the user may edit it.
	 *
	 * @param mixed $post The post id.
	 * @return WPBun_AI_Builder_Edit_Target|WP_Error
	 */
	public static function target( $post ) {
		$target = WPBun_AI_Builder_Edit_Target::find( array( 'post' => (int) $post ) );
		if ( is_wp_error( $target ) ) {
			$target->add_data( array( 'status' => 404 ) );

			return $target;
		}
		if ( ! $target->can_edit() ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account is not allowed to edit this page.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}

		return $target;
	}

	/**
	 * The header or footer, when this site has one the user may change. Null otherwise: the chat then works on
	 * the page alone.
	 *
	 * @param string $part `header` or `footer`.
	 * @return WPBun_AI_Builder_Edit_Target|null
	 */
	public static function part( string $part ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return null;
		}
		$target = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $part ) );

		return is_wp_error( $target ) ? null : $target;
	}
}
