<?php
/**
 * The menus through a connection: set_menu (a menu's links, three levels, its name and its place) and list_menus.
 * set_menu runs as protocol 1's own instruction inside a turn (WPBun_AI_Builder_Instruction_Set_Menu), so it is one
 * version; where a menu shows is WPBun_AI_Builder_Menu_Places.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * set_menu and list_menus.
 */
final class WPBun_AI_Builder_Mcp_Tools_Menus {

	/**
	 * The menus of the site.
	 *
	 * @param array $in The arguments.
	 * @return array
	 */
	public static function list_menus( array $in ): array {
		WPBun_AI_Builder_Mcp_Run::touched( 'menus' );

		return array(
			'menus' => WPBun_AI_Builder_Menu_Places::all(),
			'note'  => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Set the menu.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_menu( array $in ) {
		$items = self::menu_links( (array) $in['items'], 'items', 2 );
		if ( is_wp_error( $items ) ) {
			return $items;
		}
		$follow = true;
		foreach ( (array) $in['items'] as $item ) {
			$follow = $follow && isset( $item['page'] ) && ! isset( $item['children'] );
		}
		$named = isset( $in['menu'] ) && 'Main menu' !== $in['menu'];

		return WPBun_AI_Builder_Mcp_Run::one(
			array(
				'do'           => 'set_menu',
				'items'        => $items,
				// Only the main menu in the header follows the pages by itself.
				'follow_pages' => $follow && ! $named && 'header' === ( $in['place'] ?? 'header' ),
			) + ( isset( $in['menu'] ) ? array( 'name' => (string) $in['menu'] ) : array() ) + ( isset( $in['place'] ) ? array( 'place' => (string) $in['place'] ) : array() ),
			$in,
			'menu'
		);
	}

	/**
	 * The links of a menu, or of a dropdown, for protocol 1, with their dropdowns.
	 *
	 * @param array[] $list  The links.
	 * @param string  $at    Where they are, for the refusal.
	 * @param int     $below How many levels may still be below them.
	 * @return array|WP_Error
	 */
	private static function menu_links( array $list, string $at, int $below ) {
		$out = array();
		foreach ( $list as $n => $item ) {
			$here = $at . '[' . ( $n + 1 ) . ']';
			$one  = self::menu_link( (array) $item, $here );
			if ( is_wp_error( $one ) ) {
				return $one;
			}
			if ( isset( $item['children'] ) ) {
				if ( $below < 1 ) {
					return new WP_Error( 'wpbun_bad_menu', $here . ': a menu has three levels at most. Nothing was changed.' );
				}
				$under = self::menu_links( (array) $item['children'], $here . '.children', $below - 1 );
				if ( is_wp_error( $under ) ) {
					return $under;
				}
				$one['children'] = $under;
			}
			$out[] = $one;
		}

		return $out;
	}

	/**
	 * One link of set_menu for protocol 1: a label with a page or a url.
	 *
	 * @param array  $item The link.
	 * @param string $at   Where it is, for the refusal.
	 * @return array|WP_Error
	 */
	private static function menu_link( array $item, string $at ) {
		$has_page = isset( $item['page'] );
		if ( $has_page === isset( $item['url'] ) ) {
			return new WP_Error( 'wpbun_bad_menu', $at . ' needs a page or a url, one of the two. Nothing was changed.' );
		}

		return array( 'label' => (string) $item['label'] ) + ( $has_page ? array( 'page' => trim( (string) $item['page'], '/' ) ) : array( 'url' => (string) $item['url'] ) );
	}
}
