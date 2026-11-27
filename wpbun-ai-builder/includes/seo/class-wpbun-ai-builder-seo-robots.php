<?php
/**
 * What search engines are told they may do: the robots directives of a page (WordPress prints the one tag, through
 * `wp_robots`, and "Discourage search engines" wins), and the line of robots.txt that names the sitemap.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Robots directives and robots.txt.
 */
final class WPBun_AI_Builder_Seo_Robots {

	/**
	 * The robots directives. WordPress prints the one tag; a site that discourages search engines stays hidden.
	 *
	 * @param mixed $robots The directives so far.
	 * @return mixed
	 */
	public static function directives( $robots ) {
		if ( ! is_array( $robots ) || ! WPBun_AI_Builder_Seo::active() || is_admin() ) {
			return $robots;
		}
		if ( '0' === (string) get_option( 'blog_public', '1' ) ) {
			return $robots;
		}
		$context = WPBun_AI_Builder_Seo_Head_Context::context();
		if ( $context['noindex'] ) {
			unset( $robots['index'], $robots['max-image-preview'], $robots['max-snippet'], $robots['max-video-preview'] );
			$robots['noindex'] = true;
			if ( ! $context['nofollow'] && empty( $robots['nofollow'] ) ) {
				$robots['follow'] = true;
			}
		} elseif ( empty( $robots['noindex'] ) ) {
			$robots['index'] = true;
		}
		if ( $context['nofollow'] ) {
			unset( $robots['follow'] );
			$robots['nofollow'] = true;
		} elseif ( empty( $robots['nofollow'] ) ) {
			$robots['follow'] = true;
		}

		return $robots;
	}

	/**
	 * robots.txt names the sitemap. WordPress adds the line itself on a site search engines may list; it is added
	 * here only when it is missing.
	 *
	 * @param mixed $output The file.
	 * @param mixed $public Whether search engines may list the site.
	 * @return mixed
	 */
	public static function txt( $output, $public ) {
		if ( ! is_string( $output ) || ! $public || ! WPBun_AI_Builder_Seo::active() ) {
			return $output;
		}
		$settings = WPBun_AI_Builder_Seo_Settings::settings();
		$url      = function_exists( 'get_sitemap_url' ) && ! empty( $settings['sitemap']['on'] ) ? (string) get_sitemap_url( 'index' ) : '';

		return WPBun_AI_Builder_Seo_Robots_Rules::txt( $output, $settings, $url );
	}
}
