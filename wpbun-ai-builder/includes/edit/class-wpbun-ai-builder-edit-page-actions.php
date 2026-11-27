<?php
/**
 * What the Pages panel of "Edit with AI" does to a page by hand (POST /edit/page): rename, publish, move to draft,
 * make home page, move to the trash. Nothing is ever deleted for good: `trash` moves the page to the WordPress
 * trash. Each is one version of the history, made by "you".
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page actions of the Pages panel.
 */
final class WPBun_AI_Builder_Edit_Page_Actions {

	const ACTIONS = array( 'rename', 'publish', 'draft', 'home', 'trash' );

	/**
	 * A refusal with its HTTP status.
	 *
	 * @param string $code     The code.
	 * @param string $sentence The sentence.
	 * @param int    $status   The status.
	 */
	private static function refuse( string $code, string $sentence, int $status = 403 ): WP_Error {
		return new WP_Error( $code, $sentence, array( 'status' => $status ) );
	}

	/**
	 * POST /edit/page: `{ post, do, title?, open? }` with `do` one of ACTIONS. `open` is the page the screen shows
	 * (for the state and the versions in the answer). A change of status, of the home page or a trashed page is one
	 * version of the history, made by "you".
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function page( $request ) {
		$body   = $request->get_json_params();
		$body   = is_array( $body ) ? $body : array();
		$target = WPBun_AI_Builder_Edit_Permission::target( $body['post'] ?? 0 );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$id   = $target->id();
		$post = get_post( $id );
		$do   = (string) ( $body['do'] ?? '' );
		if ( ! $post || 'page' !== $post->post_type || ! in_array( $do, self::ACTIONS, true ) ) {
			return self::refuse( 'wpbun_bad_page_action', __( 'That cannot be done to this page from here. Open it in WordPress instead.', 'wpbun-ai-builder' ), 400 );
		}
		$name    = '' === $post->post_title ? __( '(no title)', 'wpbun-ai-builder' ) : (string) $post->post_title;
		$title   = 'rename' === $do ? trim( sanitize_text_field( (string) ( $body['title'] ?? '' ) ) ) : '';
		$refused = self::refused( $do, $post, $title );
		if ( null !== $refused ) {
			return $refused;
		}

		$capture = WPBun_AI_Builder_Edit_History::capture();
		$done    = self::carry_out( $do, $id, $title );
		$change  = self::change( $do, $name, $title );
		if ( is_wp_error( $done ) || ! $done ) {
			return self::refuse( 'wpbun_page_not_saved', __( 'WordPress did not save that. Nothing was changed. Try again.', 'wpbun-ai-builder' ), 500 );
		}
		$turn = WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => 'you',
				'kind'    => 'direct',
				'summary' => $change,
				'changes' => array( $change ),
				'things'  => WPBun_AI_Builder_Edit_History::captured( $capture ),
			)
		);
		$open = WPBun_AI_Builder_Edit_Permission::target( $body['open'] ?? $id );

		return rest_ensure_response(
			array(
				'ok'     => true,
				'change' => $change,
				'turn'   => '' === $turn ? null : $turn,
				'state'  => is_wp_error( $open ) ? null : WPBun_AI_Builder_Edit_State::data( $open ),
			) + ( is_wp_error( $open ) ? array() : WPBun_AI_Builder_Edit_History::listing( $open->id() ) )
		);
	}

	/**
	 * Why an action may not be done to a page, or null when it may: the new name, the user's rights, and a home
	 * page or blog page that is in use.
	 *
	 * @param string  $do    The action.
	 * @param WP_Post $post  The page.
	 * @param string  $title The new name, for `rename`.
	 * @return WP_Error|null
	 */
	private static function refused( string $do, $post, string $title ) {
		$id      = (int) $post->ID;
		$is_home = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $id;
		$is_blog = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_for_posts' ) === $id;
		if ( 'rename' === $do ) {
			if ( '' === $title || strlen( $title ) > 200 ) {
				return self::refuse( 'wpbun_bad_title', __( 'Give the page a name of up to 200 characters.', 'wpbun-ai-builder' ), 400 );
			}
		} elseif ( in_array( $do, array( 'publish', 'draft' ), true ) ) {
			if ( ! current_user_can( 'publish_post', $id ) ) {
				return self::refuse( 'rest_forbidden', __( 'Your WordPress account is not allowed to publish this page. Ask an administrator of this site.', 'wpbun-ai-builder' ) );
			}
			if ( 'draft' === $do && ( $is_home || $is_blog ) ) {
				return self::refuse( 'wpbun_page_in_use', __( 'This is the home page or the blog page of your site. Choose another one first, then move this page to draft.', 'wpbun-ai-builder' ), 409 );
			}
		} elseif ( 'home' === $do ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return self::refuse( 'rest_forbidden', __( 'Only an administrator of this site can choose the home page.', 'wpbun-ai-builder' ) );
			}
			if ( 'publish' !== $post->post_status ) {
				return self::refuse( 'wpbun_page_not_live', __( 'Publish this page first. A draft cannot be the home page.', 'wpbun-ai-builder' ), 409 );
			}
			if ( $is_blog ) {
				return self::refuse( 'wpbun_page_in_use', __( 'This page lists your posts, so it cannot be the home page too.', 'wpbun-ai-builder' ), 409 );
			}
		} else {
			if ( ! current_user_can( 'delete_post', $id ) ) {
				return self::refuse( 'rest_forbidden', __( 'Your WordPress account is not allowed to move this page to the trash. Ask an administrator of this site.', 'wpbun-ai-builder' ) );
			}
			if ( $is_home || $is_blog ) {
				return self::refuse( 'wpbun_page_in_use', __( 'This is the home page or the blog page of your site. Choose another one first, then move this page to the trash.', 'wpbun-ai-builder' ), 409 );
			}
		}

		return null;
	}

	/**
	 * Do it, with WordPress's own functions.
	 *
	 * @param string $do    The action.
	 * @param int    $id    The page.
	 * @param string $title The new name, for `rename`.
	 * @return mixed What WordPress answered: false or a WP_Error when nothing was saved.
	 */
	private static function carry_out( string $do, int $id, string $title ) {
		if ( 'rename' === $do ) {
			return wp_update_post(
				wp_slash(
					array(
						'ID'         => $id,
						'post_title' => $title,
					)
				),
				true
			);
		}
		if ( 'publish' === $do || 'draft' === $do ) {
			return wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'publish' === $do ? 'publish' : 'draft',
				),
				true
			);
		}
		if ( 'home' === $do ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );

			return true;
		}

		return wp_trash_post( $id );
	}

	/**
	 * The sentence of the history for an action.
	 *
	 * @param string $do    The action.
	 * @param string $name  The page's name before the action.
	 * @param string $title The new name, for `rename`.
	 */
	private static function change( string $do, string $name, string $title ): string {
		if ( 'rename' === $do ) {
			/* translators: 1: old page name, 2: new page name. */
			return sprintf( __( 'Page renamed: "%1$s" is now "%2$s"', 'wpbun-ai-builder' ), $name, $title );
		}
		if ( 'publish' === $do || 'draft' === $do ) {
			/* translators: %s: page name. */
			return sprintf( 'publish' === $do ? __( 'Page published: %s', 'wpbun-ai-builder' ) : __( 'Page moved to draft: %s', 'wpbun-ai-builder' ), $name );
		}
		if ( 'home' === $do ) {
			/* translators: %s: page name. */
			return sprintf( __( 'Home page is now: %s', 'wpbun-ai-builder' ), $name );
		}

		/* translators: %s: page name. */
		return sprintf( __( 'Page moved to the trash: %s', 'wpbun-ai-builder' ), $name );
	}
}
