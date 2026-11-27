<?php
/**
 * The REST routes of the SEO tools, under /wp-json/wpbun-ai-builder/v1/seo/.
 *
 *   GET  /seo/page?post=ID     the fields of a page, what they come to, the search result preview
 *   POST /seo/page             save fields: { post, fields }. ONE version in the history, by "you"
 *   POST /seo/preview          the preview for fields that are being typed: { post, fields }. Saves nothing
 *   GET  /seo/check?post=ID    the check of a page
 *   GET  /seo/site             the summary of the whole site
 *   GET  /seo/settings         the site-wide settings
 *   POST /seo/settings         save them: { settings }. ONE version in the history
 *   GET  /seo/media?search=    pictures of the media library, for a screen without the media window
 *   GET  /seo/terms, POST /seo/term, GET /seo/alts, POST /seo/alts, GET /seo/find   see WPBun_AI_Builder_Seo_Rest_More
 *
 * All of them need the WordPress cookie with the REST nonce (X-WP-Nonce: without it WordPress treats the caller as
 * signed out), a user who can edit pages or posts, and `edit_post` for the page named. Saving the settings needs
 * `manage_options`. Errors are WordPress errors: { code, message, data: { status } }, the message a sentence that
 * says what to do.
 *
 * This class is the door: the routes, who may call, and the names the rest of the plugin calls. The routes of a page
 * are carried out by WPBun_AI_Builder_Seo_Rest_Page, those of the site by WPBun_AI_Builder_Seo_Rest_Site.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST controller of the SEO tools.
 */
final class WPBun_AI_Builder_Seo_Rest {

	const ROUTE_NAMESPACE = 'wpbun-ai-builder/v1';

	/**
	 * Register the routes.
	 */
	public static function register(): void {
		$routes = array(
			array( '/seo/page', 'GET', 'page' ),
			array( '/seo/page', 'POST', 'save_page' ),
			array( '/seo/preview', 'POST', 'preview_route' ),
			array( '/seo/check', 'GET', 'check' ),
			array( '/seo/site', 'GET', 'site' ),
			array( '/seo/settings', 'GET', 'settings' ),
			array( '/seo/settings', 'POST', 'save_settings' ),
			array( '/seo/media', 'GET', 'media' ),
			array( '/seo/terms', 'GET', 'terms', 'WPBun_AI_Builder_Seo_Rest_More' ),
			array( '/seo/term', 'POST', 'save_term', 'WPBun_AI_Builder_Seo_Rest_More' ),
			array( '/seo/alts', 'GET', 'alts', 'WPBun_AI_Builder_Seo_Rest_More' ),
			array( '/seo/alts', 'POST', 'save_alts', 'WPBun_AI_Builder_Seo_Rest_More' ),
			array( '/seo/find', 'GET', 'find', 'WPBun_AI_Builder_Seo_Rest_More' ),
		);
		foreach ( $routes as $route ) {
			register_rest_route(
				self::ROUTE_NAMESPACE,
				$route[0],
				array(
					'methods'             => $route[1],
					'callback'            => array( $route[3] ?? __CLASS__, $route[2] ),
					'permission_callback' => array( __CLASS__, 'permission' ),
				)
			);
		}
	}

	/**
	 * Who may call: a signed-in user (cookie and nonce) who can edit pages or posts.
	 *
	 * @return true|WP_Error
	 */
	public static function permission() {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'rest_not_logged_in', __( 'You are signed out. Sign in to WordPress again, then reload this screen.', 'wpbun-ai-builder' ), array( 'status' => 401 ) );
		}
		if ( ! current_user_can( 'edit_pages' ) && ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account is not allowed to change SEO settings. Ask an administrator of this site.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * The post a request names, when the user may edit it.
	 *
	 * @param mixed $id The post id.
	 * @return WP_Post|WP_Error
	 */
	public static function post( $id ) {
		$post = is_numeric( $id ) ? get_post( (int) $id ) : null;
		if ( ! $post instanceof WP_Post || 'trash' === $post->post_status || ! in_array( $post->post_type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ) {
			return new WP_Error( 'wpbun_page_not_found', __( 'That page is not on this site any more. Go back to the list of pages and open another one.', 'wpbun-ai-builder' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account is not allowed to change this page. Ask an administrator of this site.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}

		return $post;
	}

	/**
	 * The JSON body of a request.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return array
	 */
	public static function body( $request ): array {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = json_decode( (string) $request->get_body(), true );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * A search result and a shared link as they would look, for a post with its stored fields or with a draft.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields being typed.
	 * @return array
	 */
	public static function preview( WP_Post $post, $draft = null ): array {
		return WPBun_AI_Builder_Seo_Rest_Page::preview( $post, $draft );
	}

	/**
	 * Everything the "Page" tab shows.
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	public static function page_data( WP_Post $post ): array {
		return WPBun_AI_Builder_Seo_Rest_Page::page_data( $post );
	}

	/**
	 * GET /seo/page.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function page( $request ) {
		return WPBun_AI_Builder_Seo_Rest_Page::page( $request );
	}

	/**
	 * POST /seo/preview.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function preview_route( $request ) {
		return WPBun_AI_Builder_Seo_Rest_Page::preview_route( $request );
	}

	/**
	 * Store fields of a post as ONE version of the history.
	 *
	 * @param WP_Post $post   The post.
	 * @param array   $fields Clean fields.
	 * @param string  $by     `you` or `ai`.
	 * @return array `changed` (field names), `version` (id or null), `changes` (sentences).
	 */
	public static function store( WP_Post $post, array $fields, string $by = 'you' ): array {
		return WPBun_AI_Builder_Seo_Rest_Page::store( $post, $fields, $by );
	}

	/**
	 * POST /seo/page.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_page( $request ) {
		return WPBun_AI_Builder_Seo_Rest_Page::save_page( $request );
	}

	/**
	 * GET /seo/check.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function check( $request ) {
		return WPBun_AI_Builder_Seo_Rest_Page::check( $request );
	}

	/**
	 * GET /seo/site.
	 *
	 * @return WP_REST_Response
	 */
	public static function site() {
		return WPBun_AI_Builder_Seo_Rest_Site::site();
	}

	/**
	 * GET /seo/settings.
	 *
	 * @return WP_REST_Response
	 */
	public static function settings() {
		return WPBun_AI_Builder_Seo_Rest_Site::settings();
	}

	/**
	 * Store the site-wide settings as ONE version of the history.
	 *
	 * @param array  $in     The settings sent (any subset).
	 * @param int    $origin The page open on the screen, or 0.
	 * @param string $by     `you` or `ai`.
	 * @return array|WP_Error `changed` (bool), `version`.
	 */
	public static function store_settings( array $in, int $origin = 0, string $by = 'you' ) {
		return WPBun_AI_Builder_Seo_Rest_Site::store_settings( $in, $origin, $by );
	}

	/**
	 * POST /seo/settings.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_settings( $request ) {
		return WPBun_AI_Builder_Seo_Rest_Site::save_settings( $request );
	}

	/**
	 * GET /seo/media: the newest pictures of the media library.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function media( $request ) {
		return WPBun_AI_Builder_Seo_Rest_Site::media( $request );
	}
}
