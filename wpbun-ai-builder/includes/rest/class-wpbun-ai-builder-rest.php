<?php
/**
 * The REST routes, under /wp-json/wpbun-ai-builder/v1/: the MCP endpoint and its sign-in, and what other modules add
 * on the action `wpbun_ai_builder_rest_routes` (a WPBun account adds the signed GET /status and POST /instructions).
 * status_data() is what this site has: versions, theme, designs, the design in use, recent changes.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST routes and the site's status.
 */
final class WPBun_AI_Builder_Rest {

	const ROUTE_NAMESPACE = 'wpbun-ai-builder/v1';

	/**
	 * Register the routes.
	 */
	public static function register(): void {
		// Round 12, Connect Claude: the MCP endpoint, the sign-in routes and the routes of the settings card.
		WPBun_AI_Builder_Mcp::register( self::ROUTE_NAMESPACE );
		/**
		 * More routes under the plugin's namespace (the signed /status and /instructions of a WPBun account).
		 *
		 * @param string $namespace The namespace.
		 */
		do_action( 'wpbun_ai_builder_rest_routes', self::ROUTE_NAMESPACE );
	}

	/**
	 * What this site has.
	 */
	public static function status_data(): array {
		$active = WPBun_AI_Builder_Plugin::active_design();
		$link   = WPBun_AI_Builder_Account_Status::get();

		return array(
			'plugin'        => WPBUN_AI_BUILDER_VERSION,
			'protocol'      => WPBun_AI_Builder_Instructions::PROTOCOL,
			// The instructions this copy of the plugin knows. publish_site was added after the first release of
			// protocol 1, so a client asks here before it sends one.
			'instructions'  => array_keys( WPBun_AI_Builder_Instructions::FIELDS ),
			'wordpress'     => get_bloginfo( 'version' ),
			'php'           => PHP_VERSION,
			// WPBun may send signed requests (a WPBun account, WPBun_AI_Builder_Account_Status).
			'connected'     => $link['signed'],
			// Connected to WPBun (Connect WPBun account, or WPBun's install): the AI features can run.
			'account'       => $link['account'],
			'theme'         => array(
				'stylesheet' => get_stylesheet(),
				'template'   => get_template(),
				'block'      => function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(),
				'ready'      => WPBun_AI_Builder_Plugin::theme_ready(),
				'installed'  => wp_get_theme( 'hello-wpbun' )->exists(),
			),
			'design'        => null === $active ? null : $active->slug(),
			'designs'       => self::designs(),
			'page_builders' => self::page_builders(),
			'changes'       => self::changes(),
			// The blog, the search, the content types and their templates (round 5).
			'dynamic'       => WPBun_AI_Builder_Dynamic::summary(),
			// SEO: the instructions and fields this copy knows, and whether another SEO plugin prints the tags.
			'seo'           => WPBun_AI_Builder_Protocol2_Seo::status(),
		);
	}

	/**
	 * The designs on this site, each with the patterns it has.
	 */
	private static function designs(): array {
		$designs = array();
		foreach ( WPBun_AI_Builder_Designs::all() as $design ) {
			$designs[] = array(
				'slug'     => $design->slug(),
				'name'     => $design->name(),
				'summary'  => $design->summary(),
				'patterns' => WPBun_AI_Builder_Designs::known()[ $design->slug() ],
			);
		}

		return $designs;
	}

	/**
	 * The page builders that are active on this site, by name.
	 */
	private static function page_builders(): array {
		$builders = array();
		$found    = array(
			'Elementor'      => defined( 'ELEMENTOR_VERSION' ),
			'Divi'           => defined( 'ET_BUILDER_VERSION' ),
			'Beaver Builder' => defined( 'FL_BUILDER_VERSION' ),
			'WPBakery'       => defined( 'WPB_VC_VERSION' ),
			'Bricks'         => defined( 'BRICKS_VERSION' ),
			'Oxygen'         => defined( 'CT_VERSION' ),
			'Breakdance'     => defined( 'BREAKDANCE_VERSION' ),
		);
		foreach ( $found as $name => $active ) {
			if ( $active ) {
				$builders[] = $name;
			}
		}

		return $builders;
	}

	/**
	 * The recent changes of the builder: id, what was done, when, and whether it was undone.
	 */
	private static function changes(): array {
		$changes = array();
		foreach ( WPBun_AI_Builder_Handler::entries() as $entry ) {
			$changes[] = array(
				'id'     => (string) ( $entry['id'] ?? '' ),
				'do'     => (string) ( $entry['do'] ?? '' ),
				'at'     => (int) ( $entry['at'] ?? 0 ),
				'undone' => ! empty( $entry['undone'] ),
			);
		}

		return $changes;
	}
}
