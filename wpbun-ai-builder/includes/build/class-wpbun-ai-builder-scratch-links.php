<?php
/**
 * Round 10, "Start from a website": the links code adds to the sections of a planned site. A model never writes an
 * address: the service rows and cards get their service page here, the link block of the home page its columns
 * (the services, the areas, the main pages), and the contact details one line about the areas with a link to the
 * page that lists them.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The links of a planned site's sections.
 */
final class WPBun_AI_Builder_Scratch_Links {

	/**
	 * The key of the home page's link block (the kind `site-links`).
	 */
	const HOME_KEY = 'home.siteLinks';

	/**
	 * The most links in one column of the home page's link block.
	 */
	const COLUMN_MAX = 12;

	/**
	 * The items of a list of services, each with the address of its service page: by its name, or by its place when
	 * the list has one item for every service.
	 *
	 * @param array $items    The items (`title`, `text`).
	 * @param array $services The services (title, slug).
	 * @return array[] The items that have a title.
	 */
	public static function service_items( array $items, array $services ): array {
		$out = array();
		foreach ( array_values( $items ) as $index => $item ) {
			if ( ! is_array( $item ) || '' === (string) ( $item['title'] ?? '' ) ) {
				continue;
			}
			foreach ( $services as $at => $service ) {
				if ( WPBun_AI_Builder_Text::lower( trim( $service['title'] ) ) === WPBun_AI_Builder_Text::lower( trim( (string) $item['title'] ) ) || ( count( $services ) === count( $items ) && $at === $index ) ) {
					$item['href'] = '/' . $service['slug'] . '/';
					break;
				}
			}
			$out[] = $item;
		}

		return $out;
	}

	/**
	 * What the contact details say about the areas of a site that has a page for each: the first names, how many
	 * more there are, and a link to the page that lists them all. Empty for a site without area pages.
	 *
	 * @param array $brief The checked brief.
	 * @return array `text`, `link` (`label`, `href`), or empty.
	 */
	public static function areas_line( array $brief ): array {
		$names = array_column( WPBun_AI_Builder_Scratch_Areas::regions( $brief ), 'title' );
		if ( array() === $names ) {
			return array();
		}
		$more = count( $names ) - 2;
		if ( $more < 2 ) {
			$text = implode( ', ', $names ) . '.';
		} else {
			/* translators: 1: two place names, 2: how many more places. */
			$text = sprintf( __( '%1$s and %2$d more areas.', 'wpbun-ai-builder' ), $names[0] . ', ' . $names[1], $more );
		}

		return array(
			'text' => $text,
			'link' => array(
				'label' => __( 'See all service areas', 'wpbun-ai-builder' ),
				'href'  => '/' . WPBun_AI_Builder_Scratch_Areas::HUB . '/',
			),
		);
	}

	/**
	 * The assembled pages with the columns of the home page's link block: the services, the areas (the regions) and
	 * the main pages, each a column of links to pages that are built. With fewer than two columns the block is left
	 * out: one short list under a heading is not a section.
	 *
	 * @param array[] $pages    The assembled pages.
	 * @param array[] $menu     The main pages (`label`, `url`).
	 * @param array[] $services The services that are built (title, slug).
	 * @param array   $brief    The checked brief.
	 * @param array   $labels   The design's words for the columns (`services`, `service-areas`).
	 */
	public static function home_links( array $pages, array $menu, array $services, array $brief, array $labels ): array {
		$groups = array();
		$links  = array();
		foreach ( array_slice( $services, 0, self::COLUMN_MAX ) as $service ) {
			$links[] = array(
				'label' => $service['title'],
				'href'  => '/' . $service['slug'] . '/',
			);
		}
		if ( array() !== $links ) {
			$groups[] = array(
				'title' => (string) ( $labels['services'] ?? 'Services' ),
				'links' => $links,
			);
		}
		$areas = WPBun_AI_Builder_Scratch_Areas::has( $brief ) ? array_slice( WPBun_AI_Builder_Scratch_Areas::hub_groups( $brief )[0]['links'], 0, self::COLUMN_MAX ) : array();
		if ( array() !== $areas ) {
			$groups[] = array(
				'title' => (string) ( $labels[ WPBun_AI_Builder_Scratch_Areas::HUB ] ?? 'Service areas' ),
				'links' => $areas,
			);
		}
		$main = array();
		foreach ( $menu as $item ) {
			if ( '/' !== (string) ( $item['url'] ?? '/' ) && '' !== (string) ( $item['label'] ?? '' ) ) {
				$main[] = array(
					'label' => (string) $item['label'],
					'href'  => (string) $item['url'],
				);
			}
		}
		if ( array() !== $main ) {
			$groups[] = array(
				'title' => __( 'Pages', 'wpbun-ai-builder' ),
				'links' => array_slice( $main, 0, self::COLUMN_MAX ),
			);
		}
		foreach ( $pages as $p => $page ) {
			foreach ( (array) ( $page['sections'] ?? array() ) as $s => $section ) {
				if ( self::HOME_KEY !== ( $section['key'] ?? '' ) ) {
					continue;
				}
				$pages[ $p ]['sections'][ $s ]['content']['groups'] = $groups;
				if ( count( $groups ) < 2 ) {
					unset( $pages[ $p ]['sections'][ $s ] );
					$pages[ $p ]['sections'] = array_values( $pages[ $p ]['sections'] );
				}
			}
		}

		return $pages;
	}
}
