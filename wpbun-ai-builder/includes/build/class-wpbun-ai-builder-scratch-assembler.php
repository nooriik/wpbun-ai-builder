<?php
/**
 * Round 8, "Start from scratch": a plan (WPBun's, or the plain one) as the pages, the menu and the footer links of
 * the build, in the shape of WPBun's kept copy. One assembler for both paths. Links are code's work, never the
 * model's: the menu and the footer lead to the pages built.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A plan as the pages of a build.
 */
final class WPBun_AI_Builder_Scratch_Assembler {

	/**
	 * A plan as the pages, the menu and the footer links of the build, in the shape of WPBun's kept copy.
	 * The pages every site has (home, about, contact, and with services the services page and one page per
	 * service) come from the plan, or from the plain plan when the plan left one out.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @param array                   $plan   A plan (clean_plan() or offline()).
	 * @return array `design`, `pages`, `menu`, `links`, `tagline`, `seo`, `plan`.
	 */
	public static function assemble( WPBun_AI_Builder_Design $design, array $brief, array $plan ): array {
		$block    = WPBun_AI_Builder_Scratch::block( $design );
		$services = WPBun_AI_Builder_Scratch::services( $brief );
		$wanted   = self::wanted( $design, $brief, $plan, $services, self::offered( $design, $brief, $services ) );

		// Pages the owner turned off are not built, and nothing links to them.
		$off      = array_map( 'strval', (array) ( $brief['pages_off'] ?? array() ) );
		$services = array_values(
			array_filter(
				$services,
				static function ( array $service ) use ( $off ): bool {
					return ! in_array( $service['slug'], $off, true );
				}
			)
		);
		$wanted   = array_values(
			array_filter(
				$wanted,
				static function ( array $entry ) use ( $off, $design, $brief ): bool {
					$slug = null !== $entry[1] ? $entry[1]['slug'] : WPBun_AI_Builder_Scratch::page_slug( $design, $brief, $entry[0] );

					return 'home' === $entry[0] || ! in_array( $slug, $off, true );
				}
			)
		);

		list( $pages, $menu, $seo ) = self::pages( $design, $brief, $wanted, $services, array() !== $services && ! in_array( 'services', $off, true ) );

		$tagline = (string) ( $plan['tagline'] ?? '' );
		// A design whose menu is made from its pages (design.json `menu.from: pages`, WPBun_AI_Builder_Menu): the same
		// links in the design's order, with the service pages in the dropdown of Services.
		$rule = WPBun_AI_Builder_Menu::rule( $design );
		if ( null !== $rule ) {
			$menu = WPBun_AI_Builder_Menu::items( $rule, $pages );
		}

		return array(
			'design'  => $design->slug(),
			'pages'   => $pages,
			'menu'    => $menu,
			// The footer's links: the menu without Home and without the dropdowns.
			'links'   => WPBun_AI_Builder_Menu::footer_of( $menu ),
			'tagline' => '' !== $tagline ? $tagline : WPBun_AI_Builder_Scratch_Offline::offline( $design, $brief )['tagline'],
			'seo'     => $seo,
			'cta'     => self::header_label( $pages ),
		);
	}

	/**
	 * The pages this business is offered: the ones every site has, with services the services page and one page per
	 * service, with two towns or more the areas page, and the optional pages of the family of the business.
	 *
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param array                   $brief    The checked brief.
	 * @param array                   $services The services (title, slug).
	 * @return string[] Page ids.
	 */
	private static function offered( WPBun_AI_Builder_Design $design, array $brief, array $services ): array {
		$block   = WPBun_AI_Builder_Scratch::block( $design );
		$offered = array( 'home', 'about', 'contact' );
		if ( array() !== $services ) {
			array_push( $offered, 'services', 'service' );
		}
		if ( WPBun_AI_Builder_Scratch::has_areas( $design, $brief ) ) {
			$offered[] = 'areas';
		}
		foreach ( (array) ( WPBun_AI_Builder_Scratch::family( $design, $brief )['optional'] ?? array() ) as $optional ) {
			if ( is_string( $optional ) && isset( $block['pages'][ $optional ] ) ) {
				$offered[] = $optional;
			}
		}

		return $offered;
	}

	/**
	 * The pages to build, in menu order: the planned pages by id (a service page by its service), with the plain plan
	 * behind the ones every site has.
	 *
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param array                   $brief    The checked brief.
	 * @param array                   $plan     A plan.
	 * @param array                   $services The services (title, slug).
	 * @param string[]                $offered  What offered() returned.
	 * @return array[] Each: the page's id, its service (or null), the planned page.
	 */
	private static function wanted( WPBun_AI_Builder_Design $design, array $brief, array $plan, array $services, array $offered ): array {
		$block   = WPBun_AI_Builder_Scratch::block( $design );
		$by      = array();
		$offline = null;
		foreach ( (array) ( $plan['pages'] ?? array() ) as $page ) {
			$id = (string) ( $page['page'] ?? '' );
			if ( in_array( $id, $offered, true ) ) {
				$by[ $id . ':' . self::lower( (string) ( $page['service'] ?? '' ) ) ] ??= $page;
			}
		}
		$wanted = array();
		foreach ( WPBun_AI_Builder_Scratch::PAGES as $id ) {
			if ( ! in_array( $id, $offered, true ) ) {
				continue;
			}
			foreach ( 'service' === $id ? $services : array( null ) as $service ) {
				$key  = $id . ':' . ( null === $service ? '' : self::lower( $service['title'] ) );
				$page = $by[ $key ] ?? null;
				if ( null === $page && ! ( $block['pages'][ $id ]['optional'] ?? false ) ) {
					$offline = $offline ?? WPBun_AI_Builder_Scratch_Offline::offline( $design, $brief );
					foreach ( $offline['pages'] as $plain ) {
						if ( ( $plain['page'] ?? '' ) === $id && self::lower( (string) ( $plain['service'] ?? '' ) ) === ( null === $service ? '' : self::lower( $service['title'] ) ) ) {
							$page = $plain;
						}
					}
				}
				if ( null !== $page ) {
					$wanted[] = array( $id, $service, $page );
				}
				// Round 10: under the areas page, a page for each region and town, made from the plan's templates.
				if ( null !== $page && 'areas' === $id ) {
					$wanted = array_merge( $wanted, WPBun_AI_Builder_Scratch_Areas::entries( $design, $brief, $plan ) );
				}
			}
		}

		return $wanted;
	}

	/**
	 * The wanted pages as create_page takes them, with the menu and the search descriptions that go with them.
	 *
	 * @param WPBun_AI_Builder_Design $design       The design.
	 * @param array                   $brief        The checked brief.
	 * @param array[]                 $wanted       What wanted() returned, without the pages turned off.
	 * @param array                   $services     The services that are built (title, slug).
	 * @param bool                    $has_services Whether the site has a services page.
	 * @return array The pages, the menu, the search descriptions by address, in this order.
	 */
	private static function pages( WPBun_AI_Builder_Design $design, array $brief, array $wanted, array $services, bool $has_services ): array {
		$block    = WPBun_AI_Builder_Scratch::block( $design );
		$kinds    = (array) ( $block['kinds'] ?? array() );
		$pages    = array();
		$menu     = array();
		$seo      = array();
		$pictures = WPBun_AI_Builder_Scratch_Pictures::pictures( $design, $brief );
		$nth      = 0;
		$ids      = array();
		foreach ( $wanted as $entry ) {
			list( $id, $service, $page ) = $entry; // phpcs:ignore -- a plain list.
			$default = (string) ( $block['pages'][ $id ]['title'] ?? ucfirst( $id ) );
			// Round 10: the hub of the region and town pages is named for what is under it, in the menu and the footer.
			if ( 'areas' === $id && WPBun_AI_Builder_Scratch_Areas::has( $brief ) ) {
				$page['title'] = (string) ( $block['offline']['labels'][ WPBun_AI_Builder_Scratch_Areas::HUB ] ?? 'Service areas' );
			}
			$slug    = 'home' === $id ? 'home' : ( null !== $service ? $service['slug'] : WPBun_AI_Builder_Scratch::page_slug( $design, $brief, $id ) );
			$title   = null !== $service ? $service['title'] : ( '' !== (string) ( $page['title'] ?? '' ) ? (string) $page['title'] : $default );
			$built   = WPBun_AI_Builder_Scratch_Sections::sections( $id, $title, (array) ( $page['sections'] ?? array() ), $kinds, $services, $has_services, $design, $brief );
			if ( array() === $built ) {
				continue;
			}
			$built   = WPBun_AI_Builder_Scratch_Pictures::with_picture( $id, $built, $pictures, in_array( $id, array( 'service', 'town' ), true ) ? $nth++ : 0 );
			$built   = WPBun_AI_Builder_Scratch_Pictures::extras( $id, $built, $pictures );
			$pages[] = array(
				'slug'       => $slug,
				'title'      => $title,
				'front_page' => 'home' === $id,
				'sections'   => $built,
			);
			if ( '' !== (string) ( $page['seo'] ?? '' ) ) {
				$seo[ $slug ] = array( 'description' => (string) $page['seo'] );
			}
			if ( null === $service ) {
				$ids[ $id ] = 'home' === $id ? '/' : '/' . $slug . '/';
				$menu[]     = array(
					'label' => $title,
					'url'   => 'home' === $id ? '/' : '/' . $slug . '/',
				);
			}
		}

		// Round 10: the page that lists every page of the site, kept right by the plugin (WPBun_AI_Builder_Site_Map).
		$sitemap = WPBun_AI_Builder_Site_Map::page( $design, (string) ( $brief['name'] ?? '' ) );
		if ( null !== $sitemap && ! in_array( $sitemap['slug'], array_map( 'strval', (array) ( $brief['pages_off'] ?? array() ) ), true ) ) {
			$pages[]                 = $sitemap;
			$seo[ $sitemap['slug'] ] = array( 'description' => WPBun_AI_Builder_Site_Map::description( (string) ( $brief['name'] ?? '' ) ) );
		}

		// Round 10: the link block of the home page lists the pages that are built.
		$pages = WPBun_AI_Builder_Scratch_Links::home_links( $pages, $menu, $services, $brief, (array) ( $block['offline']['labels'] ?? array() ) );

		// Every button gets the address of a page that is built (never of one left out or turned off).
		return array( WPBun_AI_Builder_Scratch_Targets::resolve( $pages, $ids ), $menu, $seo );
	}

	/**
	 * A name as it is compared: lower case, without the space around it.
	 *
	 * @param string $text Text.
	 */
	private static function lower( string $text ): string {
		return WPBun_AI_Builder_Text::lower( trim( $text ) );
	}

	/**
	 * The words of the header's button: the home hero's first button, else the design's.
	 *
	 * @param array[] $pages The assembled pages.
	 */
	private static function header_label( array $pages ): string {
		foreach ( $pages as $page ) {
			if ( ! empty( $page['front_page'] ) && isset( $page['sections'][0]['content']['primary']['label'] ) ) {
				return (string) $page['sections'][0]['content']['primary']['label'];
			}
		}

		return '';
	}
}
