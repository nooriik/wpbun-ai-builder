<?php
/**
 * The REST routes of "Edit with AI", under /wp-json/wpbun-ai-builder/v1/. WPBun_AI_Builder_Editor_Ai lists them with
 * what each does.
 *
 * All but /v2/instructions need a signed-in user who can edit pages (WPBun_AI_Builder_Edit_Permission); that one
 * takes a signed request of WPBun or a signed-in user, as /instructions does for protocol 1.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the routes of the screen.
 */
final class WPBun_AI_Builder_Edit_Routes {

	/**
	 * Register the routes, in the order the REST index lists them.
	 */
	public static function register(): void {
		$rest      = WPBun_AI_Builder_Edit_Above::rest();
		$namespace = (string) constant( $rest . '::ROUTE_NAMESPACE' );
		self::route( $namespace, '/edit/state', 'GET', array( 'WPBun_AI_Builder_Edit_State', 'state' ), self::post_arg() );
		self::route( $namespace, '/edit/chat', 'POST', array( 'WPBun_AI_Builder_Edit_Chat', 'chat' ) );
		self::route( $namespace, '/edit/undo', 'POST', array( 'WPBun_AI_Builder_Edit_Direct', 'undo' ) );
		// The version history of a page and the way back to a version: /edit/history and /history.
		WPBun_AI_Builder_History_Rest::register( $namespace );
		self::route( $namespace, '/edit/inline', 'POST', array( 'WPBun_AI_Builder_Edit_Direct', 'inline' ) );
		self::route( $namespace, '/edit/direct', 'POST', array( 'WPBun_AI_Builder_Edit_Direct', 'direct' ) );
		self::route( $namespace, '/edit/page', 'POST', array( 'WPBun_AI_Builder_Edit_Page_Actions', 'page' ) );
		register_rest_route(
			$namespace,
			'/v2/instructions',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'WPBun_AI_Builder_Edit_Direct', 'instructions' ),
				'permission_callback' => array( $rest, 'permission' ),
			)
		);
	}

	/**
	 * The `post` argument of a route that reads one page.
	 *
	 * @return array
	 */
	public static function post_arg(): array {
		return array(
			'post' => array(
				'type'     => 'integer',
				'required' => true,
			),
		);
	}

	/**
	 * One route of the screen: for a signed-in user who can edit pages.
	 *
	 * @param string   $namespace The namespace of the plugin's routes.
	 * @param string   $route     The path.
	 * @param string   $method    `GET` or `POST`.
	 * @param callable $callback  What answers.
	 * @param array    $args      The arguments the route checks itself, if any.
	 */
	public static function route( string $namespace, string $route, string $method, $callback, array $args = array() ): void {
		$options = array(
			'methods'             => $method,
			'callback'            => $callback,
			'permission_callback' => array( 'WPBun_AI_Builder_Edit_Permission', 'permission' ),
		);
		if ( array() !== $args ) {
			$options['args'] = $args;
		}
		register_rest_route( $namespace, $route, $options );
	}
}
