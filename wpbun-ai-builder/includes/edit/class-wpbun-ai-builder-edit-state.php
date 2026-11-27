<?php
/**
 * What the "Edit with AI" screen shows about one page (GET /edit/state, and the `state` of the other answers): the
 * page, the other pages and posts with what this user may do to each, the undo list, the preview address, the blog.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The state of the screen.
 */
final class WPBun_AI_Builder_Edit_State {

	/**
	 * GET /edit/state.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function state( $request ) {
		$target = WPBun_AI_Builder_Edit_Permission::target( $request['post'] );
		if ( is_wp_error( $target ) ) {
			return $target;
		}

		return rest_ensure_response( self::data( $target ) );
	}

	/**
	 * How many sections (top-level blocks the outline counts) a page has.
	 *
	 * @param int $post_id The page.
	 */
	public static function section_count( int $post_id ): int {
		$count = 0;
		foreach ( WPBun_AI_Builder_Page_Outline::index( parse_blocks( (string) get_post_field( 'post_content', $post_id ) ) ) as $where ) {
			$count += empty( $where['top'] ) ? 0 : 1;
		}

		return $count;
	}

	/**
	 * The rows of the Pages panel: the pages, then the newest posts.
	 *
	 * @param array $site  What WPBun_AI_Builder_Edit_Context::site() says.
	 * @param int   $front The home page, or 0.
	 * @param int   $blog  The page that lists the posts, or 0.
	 * @return array[]
	 */
	private static function pages( array $site, int $front, int $blog ): array {
		$pages = array();
		foreach ( $site['pages'] as $page ) {
			$pages[] = array(
				'id'     => $page['id'],
				'title'  => '' === $page['title'] ? __( '(no title)', 'wpbun-ai-builder' ) : $page['title'],
				'path'   => $page['path'],
				'status' => $page['status'],
				'link'   => (string) get_permalink( $page['id'] ),
				// For the Pages panel: which page is the home page or lists the posts, and what this user may do to it.
				'home'   => $front === (int) $page['id'],
				'order'  => (int) get_post_field( 'menu_order', (int) $page['id'] ),
				'blog'   => $blog === (int) $page['id'],
				// How many sections the page has, for its row in the Pages panel.
				'sections' => self::section_count( (int) $page['id'] ),
				'can'    => array(
					'edit'    => current_user_can( 'edit_post', (int) $page['id'] ),
					'publish' => current_user_can( 'publish_post', (int) $page['id'] ),
					'trash'   => current_user_can( 'delete_post', (int) $page['id'] ),
				),
			);
		}
		foreach ( $site['posts'] as $entry ) {
			$pages[] = array(
				'id'     => $entry['id'],
				/* translators: %s: post title. */
				'title'  => sprintf( __( 'Post: %s', 'wpbun-ai-builder' ), $entry['title'] ),
				'path'   => '',
				'status' => $entry['status'],
				'link'   => (string) get_permalink( $entry['id'] ),
			);
		}

		return $pages;
	}

	/**
	 * What the screen shows about one page.
	 *
	 * @param WPBun_AI_Builder_Edit_Target $target The page.
	 * @return array
	 */
	public static function data( WPBun_AI_Builder_Edit_Target $target ): array {
		$post    = get_post( $target->id() );
		$status  = (string) $post->post_status;
		$site    = WPBun_AI_Builder_Edit_Context::site();
		$front   = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$blog    = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts' ) : 0;
		$count   = wp_count_posts( 'post' );
		$pages   = self::pages( $site, $front, $blog );
		$preview = 'publish' === $status ? (string) get_permalink( $post ) : (string) get_preview_post_link( $post );

		$settings = WPBun_AI_Builder_Edit_Above::settings();

		return array(
			'post'      => $target->id(),
			'type'      => (string) $post->post_type,
			'title'     => '' === $post->post_title ? __( '(no title)', 'wpbun-ai-builder' ) : (string) $post->post_title,
			'status'    => $status,
			'live'      => 'publish' === $status,
			'preview'   => add_query_arg( WPBun_AI_Builder_Edit_Preview::PARAM, '1', $preview ),
			'view'      => $preview,
			'edit'      => (string) get_edit_post_link( $post, 'raw' ),
			'pages'     => $pages,
			'turns'     => WPBun_AI_Builder_Edit_Turns::listing(),
			'connected' => WPBun_AI_Builder_Account_Status::get()['account'],
			// "Connect WPBun account" in the notice: the Settings connect flow, for those who may connect the site.
			'connect'   => '' !== $settings ? $settings::connect_url() : '',
			// Without a WPBun account: "Add your Claude key" (Settings > AI), for those who may change the settings.
			'key_url'   => '' !== $settings ? $settings::key_url() : '',
			'parts'     => current_user_can( 'edit_theme_options' ),
			'site_name' => $site['name'],
			'blog'      => array(
				'page'      => $blog,
				'posts'     => (int) ( $count->publish ?? 0 ) + (int) ( $count->draft ?? 0 ),
				'can_setup' => current_user_can( 'manage_options' ) && current_user_can( 'publish_pages' ),
			),
			'may'       => array(
				'home' => current_user_can( 'manage_options' ),
			),
		);
	}
}
