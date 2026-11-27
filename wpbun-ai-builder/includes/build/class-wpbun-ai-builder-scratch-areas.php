<?php
/**
 * Round 10, "Start from a website" (docs/wordpress-builder/round-10-from-website.md): the service-area pages of a
 * site whose areas are regions with towns. The hub lives at /service-areas/, each region at
 * /service-areas/<region>/ and each town at /service-areas/<region>/<town>/: real parent pages, so the addresses,
 * the breadcrumbs and the menu's dropdown follow from WordPress itself.
 *
 * A plan does not write a page per town. It carries TEMPLATES: one page for a region and up to three for a town
 * (WPBun's AI writes them once; the plain plan has its own), with the words TOWNNAME and REGIONNAME where the names
 * go. This class makes the pages: it puts the names in, gives neighbouring towns different templates, and adds what
 * is true of each place and no model wrote: the towns of the region, the towns near a town.
 *
 * The first TOWNS_MAX towns, in the order of the source, get a page on the first build. The rest are listed, without
 * a link, on their region's page, so nothing the source said is lost and nothing links to a page that is not there.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Region and town pages from templates.
 */
final class WPBun_AI_Builder_Scratch_Areas {

	/**
	 * The most town pages of a first build.
	 */
	const TOWNS_MAX = 30;

	/**
	 * The address of the hub when the areas are regions.
	 */
	const HUB = 'service-areas';

	/**
	 * The words a template carries where a name goes (the app's Copy\AreaPages).
	 */
	const TOWN   = 'TOWNNAME';
	const REGION = 'REGIONNAME';

	/**
	 * The template pages of a plan, beside the pages of WPBun_AI_Builder_Scratch::PAGES.
	 */
	const TEMPLATES = array( 'region', 'town-a', 'town-b', 'town-c' );

	/**
	 * The most towns listed as "nearby" on a town page.
	 */
	const NEARBY = 8;

	/**
	 * The regions of a brief with their addresses; a town that gets no page has no address.
	 *
	 * @param array $brief The checked brief (`website.regions`).
	 * @return array[] Each `title`, `slug`, `towns` (each `title`, `slug` or '').
	 */
	public static function regions( array $brief ): array {
		$given = is_array( $brief['website']['regions'] ?? null ) ? $brief['website']['regions'] : array();
		$items = array();
		foreach ( $given as $region ) {
			if ( is_array( $region ) && is_string( $region['name'] ?? null ) && '' !== trim( $region['name'] ) ) {
				$items[] = array(
					'title' => trim( $region['name'] ),
					'towns' => array_values( array_filter( (array) ( $region['towns'] ?? array() ), 'is_string' ) ),
				);
			}
		}
		$out   = array();
		$built = 0;
		foreach ( WPBun_AI_Builder_Content::with_slugs( $items ) as $region ) {
			$towns = array();
			$names = array();
			foreach ( $region['towns'] as $name ) {
				$names[] = array( 'title' => trim( $name ) );
			}
			foreach ( WPBun_AI_Builder_Content::with_slugs( $names ) as $town ) {
				$towns[] = array(
					'title' => $town['title'],
					'slug'  => $built < self::TOWNS_MAX ? self::HUB . '/' . $region['slug'] . '/' . $town['slug'] : '',
				);
				++$built;
			}
			$out[] = array(
				'title' => $region['title'],
				'slug'  => self::HUB . '/' . $region['slug'],
				'towns' => $towns,
			);
		}

		return $out;
	}

	/**
	 * Whether a brief has regions: the areas of the site are then a hub, region pages and town pages.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function has( array $brief ): bool {
		return array() !== self::regions( $brief );
	}

	/**
	 * The regions as the link groups of the hub's list.
	 *
	 * @param array $brief The checked brief.
	 * @return array[] One group of links.
	 */
	public static function hub_groups( array $brief ): array {
		$links = array();
		foreach ( self::regions( $brief ) as $region ) {
			$links[] = array(
				'label' => $region['title'],
				'href'  => '/' . $region['slug'] . '/',
			);
		}

		return array( array( 'links' => $links ) );
	}

	/**
	 * The region and town pages to build, in the order they must be made (a region before its towns), each in the
	 * shape of the assembler's wanted pages: the page's id, its place (`title`, `slug`), the planned page.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @param array                   $plan   A plan (it may carry the templates).
	 * @return array[]
	 */
	public static function entries( WPBun_AI_Builder_Design $design, array $brief, array $plan ): array {
		$regions = self::regions( $brief );
		$region  = self::templates( $design, $brief, $plan, array( 'region' ) );
		$town    = self::templates( $design, $brief, $plan, array( 'town-a', 'town-b', 'town-c' ) );
		if ( array() === $regions || array() === $region ) {
			return array();
		}
		$out = array();
		$nth = 0;
		foreach ( $regions as $at => $place ) {
			$groups = array( array( 'links' => self::links( $place['towns'] ) ) );
			$out[]  = array( 'region', $place, self::fill( $region[0], $place['title'], $place['title'], $groups, array() ) );
			foreach ( array() === $town ? array() : $place['towns'] as $index => $spot ) {
				if ( '' === $spot['slug'] ) {
					continue;
				}
				$crumbs = array(
					array(
						'label' => $place['title'],
						'href'  => '/' . $place['slug'] . '/',
					),
				);
				$near   = array( array( 'links' => self::nearby( $regions, $at, $index ) ) );
				$out[]  = array( 'town', $spot, self::fill( $town[ $nth % count( $town ) ], $spot['title'], $place['title'], $near, $crumbs ) );
				++$nth;
			}
		}

		return $out;
	}

	/**
	 * The template pages of the given ids: the plan's own, else the plain ones of the design (`scratch.offline`).
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @param array                   $plan   A plan.
	 * @param string[]                $ids    Template ids.
	 * @return array[] Planned pages (`sections`, `seo`).
	 */
	private static function templates( WPBun_AI_Builder_Design $design, array $brief, array $plan, array $ids ): array {
		$found = array();
		foreach ( (array) ( $plan['pages'] ?? array() ) as $page ) {
			if ( is_array( $page ) && in_array( (string) ( $page['page'] ?? '' ), $ids, true ) && array() !== (array) ( $page['sections'] ?? array() ) ) {
				$found[ (string) $page['page'] ] = $page;
			}
		}
		if ( array() !== $found ) {
			ksort( $found );

			return array_values( $found );
		}
		$offline  = (array) ( WPBun_AI_Builder_Scratch::block( $design )['offline'] ?? array() );
		$services = WPBun_AI_Builder_Scratch::services( $brief );
		$sections = array();
		foreach ( (array) ( $offline[ 'region' === $ids[0] ? 'region' : 'town' ] ?? array() ) as $section ) {
			$kind = is_array( $section ) ? (string) ( $section['kind'] ?? '' ) : '';
			if ( '' === $kind || ( 'service-list' === $kind && array() === $services ) ) {
				continue;
			}
			$sections[] = array(
				'kind'   => $kind,
				'values' => WPBun_AI_Builder_Scratch_Offline::fill_words( (array) ( $section['values'] ?? array() ), $brief, $services, '' ),
			);
		}

		return array() === $sections ? array() : array( array( 'sections' => $sections ) );
	}

	/**
	 * A template with the names of one place in it, the links of its list, and the steps of its breadcrumb.
	 *
	 * @param array   $page   The template page.
	 * @param string  $town   The town (the region, on a region page).
	 * @param string  $region The region.
	 * @param array[] $groups The link groups of the page's `area-links` section.
	 * @param array[] $crumbs The breadcrumb steps between the hub and this page.
	 */
	private static function fill( array $page, string $town, string $region, array $groups, array $crumbs ): array {
		$swap = array(
			self::TOWN   => $town,
			self::REGION => $region,
		);
		$page = self::swap( $page, $swap );
		foreach ( (array) ( $page['sections'] ?? array() ) as $at => $section ) {
			if ( 'area-links' === ( $section['kind'] ?? '' ) ) {
				$page['sections'][ $at ]['values']['groups'] = $groups;
			}
			if ( 'page-header' === ( $section['kind'] ?? '' ) ) {
				$page['sections'][ $at ]['values']['crumbs'] = array_merge(
					array(
						array(
							'label' => 'Service areas',
							'href'  => '/' . self::HUB . '/',
						),
					),
					$crumbs
				);
			}
		}

		return $page;
	}

	/**
	 * Every text of a value with the names put in.
	 *
	 * @param mixed $value A value of a plan.
	 * @param array $swap  word => name.
	 * @return mixed
	 */
	private static function swap( $value, array $swap ) {
		if ( is_string( $value ) ) {
			return strtr( $value, $swap );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $inner ) {
				$value[ $key ] = self::swap( $inner, $swap );
			}
		}

		return $value;
	}

	/**
	 * Towns as links: a town with a page links to it, a town without one is a plain name.
	 *
	 * @param array[] $towns Each `title`, `slug`.
	 * @return array[] Each `label`, and `href` when the town has a page.
	 */
	private static function links( array $towns ): array {
		$links = array();
		foreach ( $towns as $town ) {
			$link = array( 'label' => $town['title'] );
			if ( '' !== $town['slug'] ) {
				$link['href'] = '/' . $town['slug'] . '/';
			}
			$links[] = $link;
		}

		return $links;
	}

	/**
	 * The towns near a town: the towns of its region that have a page, starting after it, then its region's page.
	 *
	 * @param array[] $regions What regions() returned.
	 * @param int     $at      The region.
	 * @param int     $index   The town in the region.
	 * @return array[] Links.
	 */
	private static function nearby( array $regions, int $at, int $index ): array {
		$towns = $regions[ $at ]['towns'];
		$count = count( $towns );
		$near  = array();
		for ( $step = 1; $step < $count && count( $near ) < self::NEARBY; $step++ ) {
			$other = $towns[ ( $index + $step ) % $count ];
			if ( '' !== $other['slug'] ) {
				$near[] = $other;
			}
		}
		$links   = self::links( $near );
		$links[] = array(
			'label' => $regions[ $at ]['title'],
			'href'  => '/' . $regions[ $at ]['slug'] . '/',
		);

		return $links;
	}
}
