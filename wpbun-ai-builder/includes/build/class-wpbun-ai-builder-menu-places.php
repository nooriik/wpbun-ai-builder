<?php
/**
 * Where a menu is shown, when a site has more than one (set_menu `menu` and `place`).
 *
 * The header's navigation block names no menu, so WordPress shows the newest published one: a menu placed in the
 * header is saved as the newest. The footer's links (WPBun_AI_Builder_Menu::footer_links()) come from the menu
 * placed in the footer, whose id is kept in the header and footer options (WPBun_AI_Builder_Part_Options, so a
 * version of the history holds it). A menu for the footer or for nowhere is dated a second before the newest other
 * menu, so it never becomes the header's.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu places.
 */
final class WPBun_AI_Builder_Menu_Places {

	/**
	 * The places.
	 */
	const PLACES = array( 'header', 'footer', 'none' );

	/**
	 * The date of a menu that must never be the newest, when there is no other menu to date it by.
	 */
	const OLD = '2000-01-01 00:00:00';

	/**
	 * The menu placed in the footer, or null.
	 *
	 * @return WP_Post|null
	 */
	public static function footer_menu() {
		$id   = (int) ( WPBun_AI_Builder_Part_Options::stored()[ WPBun_AI_Builder_Part_Options::FOOTER_MENU ] ?? 0 );
		$menu = $id > 0 ? get_post( $id ) : null;

		return $menu instanceof WP_Post && 'wp_navigation' === $menu->post_type && 'publish' === $menu->post_status ? $menu : null;
	}

	/**
	 * Where a menu is: header (the newest that is not the footer's), footer or none.
	 *
	 * @param WP_Post $menu   The menu.
	 * @param int     $newest The id of the newest menu.
	 */
	public static function place_of( WP_Post $menu, int $newest ): string {
		$footer = self::footer_menu();
		if ( null !== $footer && (int) $footer->ID === (int) $menu->ID ) {
			return 'footer';
		}

		return (int) $menu->ID === $newest ? 'header' : 'none';
	}

	/**
	 * The id of the newest published menu (the header's), or 0.
	 */
	public static function newest(): int {
		$found = get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'post_status' => 'publish',
				'numberposts' => 1,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);

		return empty( $found ) ? 0 : (int) $found[0]->ID;
	}

	/**
	 * Put a menu in a place: the footer's menu id is set or let go, and the date says whether it is the header's.
	 *
	 * @param int    $id    The menu.
	 * @param string $place header, footer or none.
	 */
	public static function put( int $id, string $place ): void {
		$options = WPBun_AI_Builder_Part_Options::stored();
		$was     = (int) ( $options[ WPBun_AI_Builder_Part_Options::FOOTER_MENU ] ?? 0 );
		if ( 'footer' === $place ) {
			$options[ WPBun_AI_Builder_Part_Options::FOOTER_MENU ] = $id;
		} elseif ( $was === $id ) {
			unset( $options[ WPBun_AI_Builder_Part_Options::FOOTER_MENU ] );
		}
		update_option( WPBun_AI_Builder_Options::PART_OPTIONS, $options, true );
		// The header's menu is the newest; any other is dated a second before the newest other menu (or keeps an
		// older date of its own), so it never becomes the header's and its date stays a real one.
		if ( 'header' === $place ) {
			$date = current_time( 'mysql' );
		} else {
			$own   = get_post( $id );
			$date  = $own instanceof WP_Post ? (string) $own->post_date : '';
			$other = self::newest_other( $id );
			if ( '' !== $other && ( '' === $date || strcmp( $date, $other ) >= 0 ) ) {
				$date = gmdate( 'Y-m-d H:i:s', (int) strtotime( $other . ' UTC' ) - 1 );
			}
			$date = '' === $date || '0000-00-00 00:00:00' === $date ? self::OLD : $date;
		}
		wp_update_post(
			array(
				'ID'            => $id,
				'post_date'     => $date,
				'post_date_gmt' => function_exists( 'get_gmt_from_date' ) ? get_gmt_from_date( $date ) : $date,
				'edit_date'     => true,
			)
		);
	}

	/**
	 * The date (the site's time) of the newest published menu other than this one, or "".
	 *
	 * @param int $id The menu left out.
	 */
	private static function newest_other( int $id ): string {
		$found = get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'post_status' => 'publish',
				'numberposts' => 2,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		foreach ( $found as $menu ) {
			if ( (int) $menu->ID !== $id ) {
				return (string) $menu->post_date;
			}
		}

		return '';
	}

	/**
	 * The links of a menu as a tree: label, url, children.
	 *
	 * @param array[] $blocks Parsed navigation blocks.
	 * @return array[]
	 */
	public static function tree( array $blocks ): array {
		$out = array();
		foreach ( $blocks as $block ) {
			$name = (string) ( $block['blockName'] ?? '' );
			if ( ! in_array( $name, array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
				continue;
			}
			$row = array(
				'label' => wp_strip_all_tags( (string) ( $block['attrs']['label'] ?? '' ) ),
				'url'   => WPBun_AI_Builder_Menu::path( (string) ( $block['attrs']['url'] ?? '' ) ),
			);
			if ( 'core/navigation-submenu' === $name ) {
				$row['children'] = self::tree( (array) ( $block['innerBlocks'] ?? array() ) );
			}
			$out[] = $row;
		}

		return $out;
	}

	/**
	 * The footer's link groups from the menu placed in the footer: its plain links as one group under the menu's
	 * name, then one group for each dropdown. Null when no menu is placed there.
	 *
	 * @return array[]|null Each `title`, `href`, `links` (each `label`, `href`, `children`), `areas`.
	 */
	public static function groups() {
		$menu = self::footer_menu();
		if ( null === $menu ) {
			return null;
		}
		$plain = array();
		$more  = array();
		foreach ( self::tree( parse_blocks( (string) $menu->post_content ) ) as $item ) {
			$link = array(
				'label'    => $item['label'],
				'href'     => $item['url'],
				'children' => array(),
			);
			if ( empty( $item['children'] ) ) {
				$plain[] = $link;
				continue;
			}
			$more[] = array(
				'title' => $item['label'],
				'href'  => $item['url'],
				'links' => array_map(
					static function ( array $child ): array {
						return array(
							'label'    => $child['label'],
							'href'     => $child['url'],
							'children' => array(),
						);
					},
					$item['children']
				),
				'areas' => false,
			);
		}
		$first = array() === $plain ? array() : array(
			array(
				'title' => (string) $menu->post_title,
				'href'  => '',
				'links' => $plain,
				'areas' => false,
			),
		);

		return array_merge( $first, $more );
	}

	/**
	 * Every menu of the site, newest first, with its place and links.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$found = get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'post_status' => 'publish',
				'numberposts' => 20,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		$out   = array();
		foreach ( $found as $menu ) {
			$out[] = array(
				'id'      => (int) $menu->ID,
				'name'    => (string) $menu->post_title,
				'place'   => self::place_of( $menu, (int) $found[0]->ID ),
				'follows' => null !== WPBun_AI_Builder_Menu::following() && (int) WPBun_AI_Builder_Menu::following()->ID === (int) $menu->ID,
				'items'   => self::tree( parse_blocks( (string) $menu->post_content ) ),
			);
		}

		return $out;
	}
}
