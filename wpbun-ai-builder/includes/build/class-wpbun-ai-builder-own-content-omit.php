<?php
/**
 * What a build without AI leaves out: the sections and pages that only show a list the owner did not give, the
 * sections that are nothing but a fact, and the links of the menu and the footer that lead to nothing built
 * (WPBun_AI_Builder_Own_Content, steps 2, 3 and 7).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * What a build without AI leaves out.
 */
final class WPBun_AI_Builder_Own_Content_Omit {

	/**
	 * Sections whose content is a list that is only true when it is real.
	 */
	const FACT_LISTS = array( 'logos', 'clients', 'reviews', 'testimonials' );

	/**
	 * The addresses a link may point at once these pages are built: each page, and the anchors of the front page's
	 * sections; the footer's service area column when the owner gave an area.
	 *
	 * @param array[] $pages The pages of the build (slug, front_page, sections with anchor).
	 * @param bool    $areas Whether the owner gave an area served.
	 * @return array address => true
	 */
	public static function routes( array $pages, bool $areas ): array {
		$routes = $areas ? array( '/#service-area' => true ) : array();
		foreach ( $pages as $page ) {
			$front = ! empty( $page['front_page'] );
			$routes[ $front ? '/' : '/' . trim( (string) ( $page['slug'] ?? '' ), '/' ) . '/' ] = true;
			foreach ( $front ? (array) ( $page['sections'] ?? array() ) : array() as $section ) {
				if ( is_string( $section['anchor'] ?? null ) && '' !== $section['anchor'] ) {
					$routes[ '/#' . $section['anchor'] ] = true;
				}
			}
		}

		return $routes;
	}

	/**
	 * The links of a list (the menu, the footer's links) that lead to something built. A link to another site, an
	 * email or a phone number stays.
	 *
	 * @param array $links  Each `label` with `href` or `url`.
	 * @param array $routes What routes() returned.
	 * @return array
	 */
	public static function keep_links( array $links, array $routes ): array {
		return array_values(
			array_filter(
				$links,
				static function ( $link ) use ( $routes ): bool {
					$to = is_array( $link ) ? (string) ( $link['href'] ?? ( $link['url'] ?? '' ) ) : '';
					if ( '' === $to ) {
						return false;
					}
					if ( '/' !== $to[0] ) {
						return true;
					}

					return isset( $routes[ $to ] ) || isset( $routes[ rtrim( $to, '/' ) . '/' ] );
				}
			)
		);
	}

	/**
	 * The sections whose content shows the item list: the services row, the services page, the item pages.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $each   The list's path.
	 * @return string[]
	 */
	public static function sections_over( WPBun_AI_Builder_Design $design, string $each ): array {
		$out       = array();
		$templates = (array) ( $design->manifest()['content'] ?? array() );
		$sources   = (array) ( $design->generated( 'pages' )['pages'] ?? array() );
		$shared    = array();
		foreach ( (array) ( $design->manifest()['pages'] ?? array() ) as $page ) {
			if ( is_array( $page ) && ! isset( $page['each'] ) && isset( $page['source'] ) ) {
				foreach ( (array) ( $sources[ $page['source'] ]['sections'] ?? array() ) as $section ) {
					$shared[ (string) ( $section['key'] ?? '' ) ] = true;
				}
			}
		}
		foreach ( (array) ( $design->manifest()['pages'] ?? array() ) as $page ) {
			if ( ! is_array( $page ) || ! isset( $page['source'] ) ) {
				continue;
			}
			foreach ( (array) ( $sources[ $page['source'] ]['sections'] ?? array() ) as $section ) {
				$key = (string) ( $section['key'] ?? '' );
				// An item page's own sections go with the list; a section it shares with another page (a "Why choose
				// us") stays on that page.
				$uses = ( isset( $page['each'] ) && ! isset( $shared[ $key ] ) ) || 'pages.' . $key === substr( $each, 0, strlen( 'pages.' . $key ) ) || false !== strpos( (string) wp_json_encode( $templates[ $key ] ?? '' ), '@' . $each );
				if ( $uses && '' !== $key ) {
					$out[] = $key;
				}
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * The pages (not the front page, not the item pages) that exist to show the item list: the services page.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string[]                $over   The sections over the list.
	 * @return string[] Page addresses.
	 */
	public static function pages_over( WPBun_AI_Builder_Design $design, array $over ): array {
		$out     = array();
		$sources = (array) ( $design->generated( 'pages' )['pages'] ?? array() );
		foreach ( (array) ( $design->manifest()['pages'] ?? array() ) as $page ) {
			if ( ! is_array( $page ) || isset( $page['each'] ) || ! empty( $page['front_page'] ) || ! isset( $page['slug'], $page['source'] ) ) {
				continue;
			}
			foreach ( (array) ( $sources[ $page['source'] ]['sections'] ?? array() ) as $section ) {
				if ( in_array( (string) ( $section['key'] ?? '' ), $over, true ) ) {
					$out[] = (string) $page['slug'];
					break;
				}
			}
		}

		return $out;
	}

	/**
	 * The sections a build from the setup wizard leaves out whatever the owner typed: the design's own list
	 * (neutral.json `omit`) and every section that is only a fact the wizard never asks for (client logos, reviews).
	 * The app's copy route leaves out the same (FactSlots). The Pages step lists the sections without them.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string[] Section keys.
	 */
	public static function always_left_out( WPBun_AI_Builder_Design $design ): array {
		return array_values( array_unique( array_merge( (array) ( WPBun_AI_Builder_Own_Content_Facts::neutral( $design )['omit'] ?? array() ), self::fact_sections( $design ) ) ) );
	}

	/**
	 * The sections of the design whose sample content holds a list that is only true when real (logos, reviews).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string[]
	 */
	public static function fact_sections( WPBun_AI_Builder_Design $design ): array {
		$out = array();
		foreach ( $design->plan() as $page ) {
			foreach ( $page['sections'] as $section ) {
				foreach ( self::FACT_LISTS as $name ) {
					if ( ! empty( $section['content'][ $name ] ) && is_array( $section['content'][ $name ] ) ) {
						$out[] = (string) $section['key'];
					}
				}
			}
		}

		return array_values( array_unique( $out ) );
	}
}
