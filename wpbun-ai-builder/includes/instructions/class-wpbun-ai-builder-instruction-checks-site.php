<?php
/**
 * The checks of the instructions about the site as a whole: set_menu, publish_site and undo.
 * Pure PHP: no WordPress function is used here.
 *
 * Every check takes the instruction, where it is in the request, the function that records an error, and the known
 * designs (design slug => list of pattern names). It answers the clean fields.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks set_menu, publish_site and undo.
 */
final class WPBun_AI_Builder_Instruction_Checks_Site {

	/**
	 * Check set_menu.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function set_menu( array $in, string $at, callable $fail, array $designs ): array {
		$out   = array(
			'name'  => isset( $in['name'] ) ? WPBun_AI_Builder_Instruction_Check_Helpers::text( $in['name'], 80, $at . '.name', $fail ) : 'Main menu',
			'items' => array(),
		);
		$items = $in['items'] ?? null;
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_filled_list( $items, 30 ) ) {
			$fail( $at . '.items', 'malformed', 'items must be a list of 1 to 30 menu items.' );

			return $out;
		}
		foreach ( $items as $index => $item ) {
			$clean = self::menu_item( $item, $at . '.items.' . $index, $fail, 2 );
			if ( null !== $clean ) {
				$out['items'][] = $clean;
			}
		}
		// Where the menu is shown, when a site has more than one (WPBun_AI_Builder_Menu_Places).
		if ( isset( $in['place'] ) ) {
			if ( ! in_array( $in['place'], WPBun_AI_Builder_Menu_Places::PLACES, true ) ) {
				$fail( $at . '.place', 'bad_value', 'place must be header, footer or none.' );
			} else {
				$out['place'] = $in['place'];
			}
		}
		// Round 8: the menu made from the pages, which then follows them (WPBun_AI_Builder_Menu).
		if ( isset( $in['follow_pages'] ) ) {
			if ( ! is_bool( $in['follow_pages'] ) ) {
				$fail( $at . '.follow_pages', 'bad_value', 'follow_pages must be true or false.' );
			} else {
				$out['follow_pages'] = $in['follow_pages'];
			}
		}

		return $out;
	}

	/**
	 * Check one menu item: `label` with `page` or `url`, and a dropdown of items (`children`) while levels are left
	 * (three levels in all).
	 *
	 * @param mixed    $item  The item.
	 * @param string   $here  Where it is in the request.
	 * @param callable $fail  Records an error.
	 * @param int      $below How many levels may still be below it.
	 * @return array|null The clean item, or null.
	 */
	private static function menu_item( $item, string $here, callable $fail, int $below ) {
		$top    = $below > 0;
		$fields = $top ? array( 'label', 'page', 'url', 'children' ) : array( 'label', 'page', 'url' );
		if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_object( $item ) || array() !== array_diff( array_keys( $item ), $fields ) ) {
			$fail( $here, 'malformed', 'A menu item is {"label": "...", "page": "about"} or {"label": "...", "url": "/#reviews"}' . ( $top ? ', with "children": [ items ] for a dropdown.' : '; a menu has three levels at most.' ) );
			return null;
		}
		$clean = array( 'label' => WPBun_AI_Builder_Instruction_Check_Helpers::text( $item['label'] ?? null, 80, $here . '.label', $fail ) );
		if ( isset( $item['page'] ) === isset( $item['url'] ) ) {
			$fail( $here, 'bad_value', 'A menu item needs page or url, not both.' );
			return null;
		}
		if ( isset( $item['page'] ) ) {
			$clean['page'] = WPBun_AI_Builder_Instruction_Check_Helpers::page_slug( $item['page'], $here . '.page', $fail );
		} else {
			$url = WPBun_AI_Builder_Content::safe_href( $item['url'] );
			if ( '#' === $url && '#' !== $item['url'] ) {
				$fail( $here . '.url', 'bad_url', 'url must be a path on this site (/contact/), an anchor, or an http, https, mailto or tel address.' );
			}
			$clean['url'] = $url;
		}
		if ( isset( $item['children'] ) ) {
			$children = $item['children'];
			if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_filled_list( $children, 30 ) ) {
				$fail( $here . '.children', 'malformed', 'children must be a list of 1 to 30 menu items.' );
				return null;
			}
			$clean['children'] = array();
			foreach ( $children as $index => $child ) {
				$one = self::menu_item( $child, $here . '.children.' . $index, $fail, $below - 1 );
				if ( null !== $one ) {
					$clean['children'][] = $one;
				}
			}
		}

		return $clean;
	}

	/**
	 * Check publish_site. Both fields are optional: without `pages` every page the builder made is meant, and
	 * without `front_page` the home page of the design in use becomes the front page.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function publish_site( array $in, string $at, callable $fail, array $designs ): array {
		$out = array(
			'pages'      => null,
			'front_page' => null,
			// publish: put the built pages live. draft: take them offline again.
			'status'     => $in['status'] ?? 'publish',
		);
		if ( ! in_array( $out['status'], array( 'publish', 'draft' ), true ) ) {
			$fail( $at . '.status', 'bad_value', 'status must be publish or draft.' );
		}
		if ( 'draft' === $out['status'] && isset( $in['front_page'] ) ) {
			$fail( $at . '.front_page', 'bad_value', 'front_page goes with status publish only.' );
		}
		if ( isset( $in['pages'] ) ) {
			$pages = $in['pages'];
			if ( ! WPBun_AI_Builder_Instruction_Check_Helpers::is_filled_list( $pages, 100 ) ) {
				$fail( $at . '.pages', 'malformed', 'pages must be a list of 1 to 100 page addresses, or left out for every page the builder made.' );
			} else {
				$out['pages'] = array();
				foreach ( $pages as $index => $page ) {
					$out['pages'][] = WPBun_AI_Builder_Instruction_Check_Helpers::page_slug( $page, $at . '.pages.' . $index, $fail );
				}
			}
		}
		if ( array_key_exists( 'front_page', $in ) && null !== $in['front_page'] ) {
			// false: leave the front page setting alone. A page address: that page becomes the front page.
			if ( false === $in['front_page'] ) {
				$out['front_page'] = false;
			} else {
				$out['front_page'] = WPBun_AI_Builder_Instruction_Check_Helpers::page_slug( $in['front_page'], $at . '.front_page', $fail );
				if ( is_string( $out['front_page'] ) && false !== strpos( $out['front_page'], '/' ) ) {
					$fail( $at . '.front_page', 'bad_value', 'The front page cannot be a child page.' );
				}
			}
		}

		return $out;
	}

	/**
	 * Check undo.
	 *
	 * @param array    $in      The instruction.
	 * @param string   $at      Where it is in the request.
	 * @param callable $fail    Records an error.
	 * @param array    $designs Known designs.
	 */
	public static function undo( array $in, string $at, callable $fail, array $designs ): array {
		$entry = $in['entry'] ?? null;
		if ( ! is_string( $entry ) || 1 !== preg_match( '/^[a-f0-9]{12,32}$/', $entry ) ) {
			$fail( $at . '.entry', 'bad_value', 'entry must be the undo id an earlier answer gave.' );
		}

		return array( 'entry' => $entry );
	}
}
