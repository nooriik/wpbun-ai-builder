<?php
/**
 * Which plugin does the SEO of the site. While a real SEO plugin is active, this plugin prints no SEO tag of its
 * own and leaves the sitemap alone; its fields stay readable.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Standing down for a real SEO plugin.
 */
final class WPBun_AI_Builder_Seo_Other_Plugin {

	/**
	 * The name of a real SEO plugin that is active, or ''.
	 */
	public static function name(): string {
		$found = '';
		$known = array(
			'Yoast SEO'         => defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options', false ),
			'Rank Math'         => defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath', false ),
			'All in One SEO'    => defined( 'AIOSEO_VERSION' ) || defined( 'AIOSEOP_VERSION' ) || class_exists( 'AIOSEO\\Plugin\\AIOSEO', false ),
			'SEOPress'          => defined( 'SEOPRESS_VERSION' ),
			'The SEO Framework' => defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_PRESENT' ),
		);
		foreach ( $known as $name => $active ) {
			if ( $active ) {
				$found = $name;
				break;
			}
		}

		/**
		 * The SEO plugin this plugin stands down for: its name, or '' to print WPBun's own SEO tags.
		 *
		 * @param string $found The name of the plugin found, or ''.
		 */
		$found = apply_filters( 'wpbun_ai_builder_seo_other_plugin', $found );

		return is_string( $found ) ? $found : '';
	}
}
