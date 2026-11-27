<?php
/**
 * Round 10 (docs/wordpress-builder/round-10-from-website.md): the pages of this site as groups of links, read from
 * the pages that are live. One source for three places, so they never differ:
 *
 *   the footer      link groups for the main pages, the services and the areas, and a "Sitemap" link
 *                   (the site fact `linkGroups`, set when the footer is written: WPBun_AI_Builder_Site_Parts)
 *   the Sitemap page   every page, grouped, drawn when the page is shown (WPBun_AI_Builder_Seo_Sitemap_Page)
 *   llms.txt        the same groups as Markdown (WPBun_AI_Builder_Seo_Llms)
 *
 * A group is a page that has pages under it (Services with its service pages, Service areas with its regions and
 * their towns). A site with few pages has one small group; a site with areas gets the area group. Nothing is
 * stored: a page added, renamed, moved or taken offline changes all three the next time they are made.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The live pages as link groups.
 */
final class WPBun_AI_Builder_Site_Map {

	/**
	 * The address of the page that lists every page.
	 */
	const SLUG = 'sitemap';

	/**
	 * The footer shows the pages two steps under a group (the towns of a region) only up to this many in all, and
	 * at most this many links in one group.
	 */
	const FOOTER_DEEP  = 12;
	const FOOTER_LINKS = 14;

	/**
	 * The Sitemap page of a design that has the `sitemap` pattern, as a page of a build; null for a design without.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $name   The name of the business, for the sentence under the heading.
	 * @return array|null `slug`, `title`, `front_page`, `sections`.
	 */
	public static function page( WPBun_AI_Builder_Design $design, string $name = '' ) {
		if ( null === $design->pattern_file( 'sitemap' ) || null === $design->pattern_file( 'page-header' ) ) {
			return null;
		}

		// The page ends like any other: a band that leads to the contact page (a page every build has).
		$band = null === $design->pattern_file( 'cta-band' ) ? array() : array(
			array(
				'pattern' => 'cta-band',
				'key'     => 'sitemap.ctaBand',
				'content' => array(
					'title'   => 'Not found what you were looking for?',
					'text'    => 'Tell us what you need and we will point you to it.',
					'primary' => array(
						'label' => 'Contact us',
						'href'  => '/contact/',
					),
				),
			),
		);

		return array(
			'slug'       => self::SLUG,
			'title'      => 'Sitemap',
			'front_page' => false,
			'sections'   => array_merge( self::list_sections( $name ), $band ),
		);
	}

	/**
	 * The pages of a build with the Sitemap page after the pages of the plan and before the pages the owner writes
	 * (privacy, terms). Every build of a design with the `sitemap` pattern gets it, whoever wrote its words; a build
	 * that has the page already, or whose owner turned it off, is left as it is.
	 *
	 * @param array[]                 $pages  The pages of the build.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array[]
	 */
	public static function with_page( array $pages, WPBun_AI_Builder_Design $design, array $brief ): array {
		$page = self::page( $design, (string) ( $brief['name'] ?? '' ) );
		if ( null === $page || in_array( self::SLUG, array_map( 'strval', (array) ( $brief['pages_off'] ?? array() ) ), true ) || in_array( self::SLUG, array_map( 'strval', array_column( $pages, 'slug' ) ), true ) ) {
			return $pages;
		}
		$pages[] = $page;

		return $pages;
	}

	/**
	 * What a search engine shows for the Sitemap page.
	 *
	 * @param string $name The name of the business.
	 */
	public static function description( string $name ): string {
		return trim( 'A list of every page of ' . ( '' !== trim( $name ) ? trim( $name ) : 'this website' ) . ': the main pages, each service and each area we cover, with a link to every one.' );
	}

	/**
	 * The header and the list of the Sitemap page.
	 *
	 * @param string $name The name of the business.
	 * @return array[]
	 */
	private static function list_sections( string $name ): array {
		return array(
			array(
				'pattern' => 'page-header',
				'key'     => 'sitemap.pageHeader',
				'content' => array(
					'eyebrow' => 'Sitemap',
					'title'   => 'Every page of this website',
					'text'    => 'All the pages of ' . ( '' !== trim( $name ) ? trim( $name ) : 'this website' ) . ' in one list: the main pages, each service and each area we cover. The list follows the site, so a new page shows up here by itself.',
				),
			),
			array(
				'pattern' => 'sitemap',
				'key'     => 'sitemap.sitemap',
				'content' => array( 'text' => 'The pages are grouped the way the menu is. Pick one to open it.' ),
			),
		);
	}

	/**
	 * The live pages: every published page but the ones still waiting for the owner's words.
	 *
	 * @return array[] path => `title`, `path`, `href`, `id`, `front`.
	 */
	public static function pages(): array {
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0;
		$found = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => 500,
				'orderby'     => 'menu_order ID',
				'order'       => 'ASC',
			)
		);
		$pages = array();
		foreach ( $found as $page ) {
			if ( '' !== (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_PLACEHOLDER, true ) ) {
				continue;
			}
			$path  = $page->ID === $front ? '' : trim( (string) get_page_uri( $page ), '/' );
			$title = trim( wp_strip_all_tags( get_the_title( $page ) ) );
			if ( '' !== $title ) {
				$pages[ $path ] = array(
					'title' => $title,
					'path'  => $path,
					'href'  => '' === $path ? '/' : '/' . $path . '/',
					'id'    => (int) $page->ID,
					'front' => $page->ID === $front,
				);
			}
		}

		return $pages;
	}

	/**
	 * The groups: first the main pages, then one group for each page that has pages under it.
	 *
	 * @param bool $footer True for the footer: no home page, the privacy page left to the legal links, a "Sitemap"
	 *                     link at the end, deep pages only when they are few, a cap on each group.
	 * @return array[] Each `title`, `href` (the group's own page, or ''), `links` (each `label`, `href`, `children`),
	 *                 and `areas` (true for the group of the service areas). In the footer a group that could not
	 *                 show every page under it ends with a link to its own page ("All service areas").
	 */
	public static function groups( bool $footer = false ): array {
		$pages   = self::pages();
		$privacy = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		$under   = array();
		foreach ( $pages as $path => $page ) {
			$slash = strrpos( (string) $path, '/' );
			if ( false !== $slash ) {
				$under[ substr( (string) $path, 0, $slash ) ][] = $page;
			}
		}
		$main  = array();
		$other = array();
		// The home page first, the privacy page last: the order a visitor expects, whatever order they were made in.
		uasort(
			$pages,
			static function ( array $one, array $two ) use ( $privacy ): int {
				$rank = static function ( array $page ) use ( $privacy ): int {
					return $page['front'] ? 0 : ( $page['id'] === $privacy ? 2 : 1 );
				};

				return ( $rank( $one ) <=> $rank( $two ) ) ?: ( $one['id'] <=> $two['id'] );
			}
		);
		foreach ( $pages as $path => $page ) {
			if ( false !== strpos( (string) $path, '/' ) || ( $footer && ( $page['front'] || $page['id'] === $privacy || self::SLUG === $path ) ) ) {
				continue;
			}
			$main[] = self::link( $page );
			if ( ! empty( $under[ $path ] ) ) {
				$other[] = array(
					'title' => $page['title'],
					'href'  => $page['href'],
					'links' => self::children( $under, (string) $path, $footer, $page ),
					'areas' => WPBun_AI_Builder_Scratch_Areas::HUB === $path,
				);
			}
		}
		if ( $footer && isset( $pages[ self::SLUG ] ) ) {
			$main[] = self::link( $pages[ self::SLUG ] );
		}
		if ( array() === $main ) {
			return array();
		}

		return array_merge(
			array(
				array(
					'title' => __( 'Pages', 'wpbun-ai-builder' ),
					'href'  => '',
					'links' => $footer ? array_slice( $main, 0, self::FOOTER_LINKS ) : $main,
				),
			),
			$other
		);
	}

	/**
	 * The pages under a page, each with the pages under it.
	 *
	 * @param array[] $under  parent path => pages.
	 * @param string  $path   The parent.
	 * @param bool    $footer Whether this is for the footer.
	 * @param array   $parent The parent as a page of pages().
	 */
	private static function children( array $under, string $path, bool $footer, array $parent ): array {
		$deep = 0;
		foreach ( $under[ $path ] as $page ) {
			$deep += count( $under[ $page['path'] ] ?? array() );
		}
		$links = array();
		foreach ( $under[ $path ] as $page ) {
			$link = self::link( $page );
			foreach ( $footer && $deep > self::FOOTER_DEEP ? array() : ( $under[ $page['path'] ] ?? array() ) as $inner ) {
				$link['children'][] = self::link( $inner );
			}
			$links[] = $link;
		}
		if ( ! $footer ) {
			return $links;
		}
		// The footer is not the whole list: where pages were left out (too many towns, too many links), the group
		// ends with a link to its own page, which lists them all.
		$short = $deep > self::FOOTER_DEEP || count( $links ) > self::FOOTER_LINKS;
		$links = array_slice( $links, 0, $short ? self::FOOTER_LINKS - 1 : self::FOOTER_LINKS );
		if ( $short ) {
			$links[] = array(
				/* translators: %s: the name of a group of pages in lower case, for example "service areas". */
				'label' => sprintf( __( 'All %s', 'wpbun-ai-builder' ), WPBun_AI_Builder_Content::mid_sentence( $parent['title'] ) ),
				'href'  => $parent['href'],
				'all'   => true,
			);
		}

		return $links;
	}

	/**
	 * One page as a link.
	 *
	 * @param array $page A page of pages().
	 */
	private static function link( array $page ): array {
		return array(
			'label' => $page['title'],
			'href'  => $page['href'],
		);
	}
}
