<?php
/**
 * The settings a site file carries (the parts `options` and `addons`): a few of WordPress's own (the site's name,
 * the home and posts page, the logo, the icon), the plugin's settings of the site (design, colours, look, the site's
 * facts, the header and footer options, SEO, redirects, the blog and the content types, the contact form), the
 * plugin's preferences, and the settings and texts of each add-on.
 *
 * The allow-list is the same on both sides: an import reads no other name. Never on it: the connection to WPBun,
 * the Claude key, the MCP tokens, apps, connections and their log, the version history and its pins, the build's
 * brief and log, the form's messages and its failed-mail note, the SEO hit counts and 404 log, the wizard's state,
 * the add-on catalogue. MCP (its on/off switch) stays as it is on the new site.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings of a site file.
 */
final class WPBun_AI_Builder_Transfer_Collect_Options {

	/**
	 * WordPress's own options carried.
	 */
	// Not blog_public: whether search engines may list the site belongs to the site it is on (a staging copy must not
	// open itself to them).
	const WORDPRESS = array( 'blogname', 'blogdescription', 'show_on_front', 'page_on_front', 'page_for_posts', 'wp_page_for_privacy_policy', 'site_logo', 'site_icon', 'posts_per_page', 'default_comment_status', 'timezone_string', 'date_format', 'rss_use_excerpt' );

	/**
	 * The plugin's options carried.
	 */
	const PLUGIN = array(
		WPBun_AI_Builder_Options::DESIGN,
		WPBun_AI_Builder_Options::BRAND,
		WPBun_AI_Builder_Options::LOOK,
		WPBun_AI_Builder_Options::SITE,
		WPBun_AI_Builder_Options::PARTS,
		WPBun_AI_Builder_Options::PART_OPTIONS,
		WPBun_AI_Builder_Options::SEO,
		WPBun_AI_Builder_Options::SEO_RULES,
		WPBun_AI_Builder_Options::SEO_REDIRECTS,
		WPBun_AI_Builder_Options::DYNAMIC,
		WPBun_AI_Builder_Options::TYPES,
		WPBun_AI_Builder_Options::TYPES_RULES,
		WPBun_AI_Builder_Options::FORM,
	);

	/**
	 * Options that hold the id of a page or post.
	 */
	const POST_IDS = array( 'page_on_front', 'page_for_posts', 'wp_page_for_privacy_policy' );

	/**
	 * Options that hold the id of a picture.
	 */
	const MEDIA_IDS = array( 'site_logo', 'site_icon' );

	/**
	 * Preferences never carried: they decide what reaches the site from outside.
	 */
	const SETTINGS_KEPT = array( 'mcp_enabled' );

	/**
	 * Every option name an import may write.
	 *
	 * @return string[]
	 */
	public static function names(): array {
		return array_merge( self::WORDPRESS, self::PLUGIN, array( WPBun_AI_Builder_Options::SETTINGS ) );
	}

	/**
	 * The part `options`: name => value, for the names that have a value on this site.
	 *
	 * @return array
	 */
	public static function options(): array {
		$out = array();
		foreach ( array_merge( self::WORDPRESS, self::PLUGIN ) as $name ) {
			$value = get_option( $name, null );
			if ( null !== $value && false !== $value && ( is_scalar( $value ) || is_array( $value ) ) ) {
				$out[ $name ] = $value;
			}
		}
		$settings = array_diff_key( WPBun_AI_Builder_Settings::all(), array_flip( self::SETTINGS_KEPT ) );
		$out[ WPBun_AI_Builder_Options::SETTINGS ] = $settings;
		$design = (string) get_option( WPBun_AI_Builder_Options::DESIGN, '' );
		$out['_design']   = self::design( $design );
		$out['_theme']    = (string) get_stylesheet();

		return $out;
	}

	/**
	 * The design in use, by name and version: its files are never in the site file (they hold PHP), the new site
	 * downloads them from WPBun.
	 *
	 * @param string $slug The design.
	 * @return array `slug`, `version`.
	 */
	private static function design( string $slug ): array {
		$design = '' === $slug ? null : WPBun_AI_Builder_Designs::get( $slug );

		return array(
			'slug'    => $slug,
			'version' => null === $design ? '' : $design->version(),
		);
	}

	/**
	 * The part `addons`: for each add-on that is on, its version, its settings (a field named like a secret is left
	 * out) and the texts written for its slots. An add-on adds what else it keeps with the filter
	 * `wpbun_ai_builder_transfer_addon_data`.
	 *
	 * @return array slug => {name, version, settings, texts, data}.
	 */
	public static function addons(): array {
		$out  = array();
		$here = WPBun_AI_Builder_Core_Above::addons();
		foreach ( '' !== $here ? $here::all() : array() as $slug => $addon ) {
			$slug     = (string) $slug;
			$settings = array();
			foreach ( $here::settings( $slug ) as $key => $value ) {
				if ( ! WPBun_AI_Builder_Transfer::holds_secret( array( (string) $key => 1 ) ) ) {
					$settings[ (string) $key ] = $value;
				}
			}
			$texts = array();
			foreach ( array_keys( (array) ( $addon['copy'] ?? array() ) ) as $key ) {
				$texts[ (string) $key ] = $here::text( $slug, (string) $key );
			}
			/**
			 * More of an add-on's own data for a site file: plain values only (no object, no secret, no
			 * personal data of a visitor). The import hands it back with `wpbun_ai_builder_transfer_addon_import`.
			 *
			 * @param array  $data Empty.
			 * @param string $slug The add-on.
			 */
			$data         = apply_filters( 'wpbun_ai_builder_transfer_addon_data', array(), $slug );
			$out[ $slug ] = array(
				'name'     => (string) ( $addon['name'] ?? $slug ),
				'version'  => (string) ( $addon['version'] ?? '' ),
				'settings' => $settings,
				'texts'    => $texts,
				'data'     => is_array( $data ) && ! WPBun_AI_Builder_Transfer::holds_secret( $data ) ? $data : array(),
			);
		}

		return $out;
	}
}
