<?php
/**
 * What robots.txt says besides WordPress's own lines: the owner's extra lines (checked, and never one that shuts the
 * whole site out unless confirmed), and a choice per AI crawler (allow or block), with the sitemap's address.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * robots.txt rules.
 */
final class WPBun_AI_Builder_Seo_Robots_Rules {

	/**
	 * The robots settings checked.
	 *
	 * @param mixed $value extra (lines), ai (crawler => allow or block), block_site (true to confirm a Disallow: /).
	 * @param array $now   The ones kept.
	 * @return array|WP_Error
	 */
	public static function clean( $value, array $now ) {
		$now += array(
			'extra' => '',
			'ai'    => array(),
		);
		if ( ! is_array( $value ) || array() !== array_diff( array_keys( $value ), array( 'extra', 'ai', 'block_site' ) ) ) {
			return WPBun_AI_Builder_Seo_Settings_More::bad( 'robots is an object: extra (lines for robots.txt), ai (crawler => "allow" or "block"), block_site (true only to confirm lines that shut the whole site out).' );
		}
		if ( isset( $value['extra'] ) ) {
			$extra = self::extra( $value['extra'], true === ( $value['block_site'] ?? false ) );
			if ( is_wp_error( $extra ) ) {
				return $extra;
			}
			$now['extra'] = $extra;
		}
		if ( isset( $value['ai'] ) ) {
			if ( ! is_array( $value['ai'] ) ) {
				return WPBun_AI_Builder_Seo_Settings_More::bad( 'robots.ai is an object: crawler => "allow" or "block". The crawlers: ' . implode( ', ', array_keys( WPBun_AI_Builder_Seo_Settings_More::AI_BOTS ) ) . '.' );
			}
			foreach ( $value['ai'] as $bot => $choice ) {
				if ( ! isset( WPBun_AI_Builder_Seo_Settings_More::AI_BOTS[ $bot ] ) || ! in_array( $choice, array( 'allow', 'block', '' ), true ) ) {
					return WPBun_AI_Builder_Seo_Settings_More::bad( 'robots.ai: each crawler is "allow", "block" or "" (no line). The crawlers: ' . implode( ', ', array_keys( WPBun_AI_Builder_Seo_Settings_More::AI_BOTS ) ) . '.' );
				}
				if ( '' === $choice ) {
					unset( $now['ai'][ $bot ] );
				} else {
					$now['ai'][ $bot ] = $choice;
				}
			}
		}

		return $now;
	}

	/**
	 * Extra lines, checked: only the fields robots.txt knows, and no Disallow: / for every crawler unless confirmed.
	 *
	 * @param mixed $lines   The lines.
	 * @param bool  $confirm Whether shutting the site out was confirmed.
	 * @return string|WP_Error
	 */
	private static function extra( $lines, bool $confirm ) {
		if ( ! is_string( $lines ) || strlen( $lines ) > 2000 ) {
			return WPBun_AI_Builder_Seo_Settings_More::bad( 'robots.extra is text of at most 2000 characters, one rule a line.' );
		}
		$out   = array();
		$agent = '';
		foreach ( preg_split( '/\r\n|\r|\n/', trim( $lines ) ) as $n => $line ) {
			$line = trim( $line );
			if ( '' === $line || 0 === strpos( $line, '#' ) ) {
				$out[] = $line;
				continue;
			}
			if ( 1 !== preg_match( '/^(User-agent|Disallow|Allow|Crawl-delay|Sitemap)\s*:\s*(\S*)$/i', $line, $m ) ) {
				return WPBun_AI_Builder_Seo_Settings_More::bad( 'robots.extra line ' . ( $n + 1 ) . ' is not a robots.txt rule. A line is "User-agent: name", "Disallow: /path/", "Allow: /path/", "Crawl-delay: 5" or "Sitemap: https://...".' );
			}
			$agent = 0 === strcasecmp( $m[1], 'User-agent' ) ? $m[2] : $agent;
			if ( 0 === strcasecmp( $m[1], 'Disallow' ) && '/' === $m[2] && '*' === $agent && ! $confirm ) {
				return WPBun_AI_Builder_Seo_Settings_More::bad( 'robots.extra shuts every search engine out of the whole site (User-agent: * with Disallow: /). The site would drop out of Google. If the owner really wants that, send it again with "block_site": true; to hide the site while it is built, set_settings "search_engines": "hidden" is the usual way.' );
			}
			$out[] = ucfirst( strtolower( $m[1] ) ) . ': ' . $m[2];
		}

		return trim( implode( "\n", $out ) );
	}

	/**
	 * robots.txt with the owner's lines, the AI crawlers and the sitemap.
	 *
	 * @param string $output   What WordPress wrote.
	 * @param array  $settings The SEO settings.
	 * @param string $sitemap  The sitemap's address, '' for none.
	 */
	public static function txt( string $output, array $settings, string $sitemap ): string {
		$robots = (array) ( $settings['robots'] ?? array() );
		foreach ( (array) ( $robots['ai'] ?? array() ) as $bot => $choice ) {
			$output = rtrim( $output ) . "\n\nUser-agent: " . $bot . "\n" . ( 'block' === $choice ? 'Disallow: /' : 'Allow: /' ) . "\n";
		}
		if ( '' !== (string) ( $robots['extra'] ?? '' ) ) {
			$output = rtrim( $output ) . "\n\n" . $robots['extra'] . "\n";
		}
		if ( '' !== $sitemap && false === stripos( $output, 'sitemap:' ) ) {
			$output = rtrim( $output ) . "\n\nSitemap: " . esc_url_raw( $sitemap ) . "\n";
		}

		return $output;
	}
}
