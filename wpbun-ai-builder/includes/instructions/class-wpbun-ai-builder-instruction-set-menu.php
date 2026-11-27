<?php
/**
 * set_menu: the site's menu. In a block theme a menu is a `wp_navigation` post; a header whose navigation block
 * names no menu shows the newest one.
 *
 * Round 8: a link may carry a dropdown of links (`children`), and `follow_pages` says the menu is the one made from
 * the pages, which then follows them (WPBun_AI_Builder_Menu).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction set_menu.
 */
final class WPBun_AI_Builder_Instruction_Set_Menu implements WPBun_AI_Builder_Instruction {

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() ) {
			return new WP_Error( 'wpbun_not_block_theme', __( 'The AI builder sets menus for block themes only. With this theme, edit the menu under Appearance, Menus.', 'wpbun-ai-builder' ) );
		}
		$missing = $this->missing_page( $in['items'] );
		if ( null !== $missing ) {
			/* translators: %s: page address. */
			return new WP_Error( 'wpbun_page_not_found', sprintf( __( 'A menu item points at the page %s, which does not exist.', 'wpbun-ai-builder' ), $missing ) );
		}
		$content = WPBun_AI_Builder_Menu::markup( $in['items'] );
		$follow  = ! empty( $in['follow_pages'] );
		if ( $dry ) {
			return array( 'changed' => false );
		}

		$name  = sanitize_text_field( $in['name'] );
		$found = get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'title'       => $name,
				'post_status' => 'publish',
				'numberposts' => 1,
			)
		);
		$was   = empty( $found ) ? 'new' : WPBun_AI_Builder_Menu_Places::place_of( $found[0], WPBun_AI_Builder_Menu_Places::newest() );
		$out   = empty( $found ) ? $this->create( $name, $content ) : $this->update( $found[0], $content );
		if ( is_wp_error( $out ) ) {
			return $out;
		}
		// The header shows the newest menu; a menu for the footer or for nowhere is placed after it is saved.
		$place = (string) ( $in['place'] ?? 'header' );
		if ( $was !== $place || ( 'header' !== $place && ! empty( $out['changed'] ) ) ) {
			WPBun_AI_Builder_Menu_Places::put( (int) $out['menu'], $place );
			$out['changed'] = $out['changed'] || ( 'new' !== $was && $was !== $place );
			if ( 'new' !== $was && empty( $out['undo']['created'] ) ) {
				// Its date says where it is (the header's is the newest): undo puts the date back with the links.
				$out['undo'] = ( $out['undo'] ?? array(
					'page'    => (int) $found[0]->ID,
					'content' => $found[0]->post_content,
					'title'   => $found[0]->post_title,
					'status'  => $found[0]->post_status,
				) ) + array(
					'date'     => (string) $found[0]->post_date,
					'date_gmt' => (string) ( $found[0]->post_date_gmt ?? $found[0]->post_date ),
				);
			}
		}
		WPBun_AI_Builder_Menu::mark( $out['menu'], $follow && 'header' === $place );
		// The footer's links are the menu's links (WPBun_AI_Builder_Menu::footer_links()). Written here, inside the
		// instruction (refresh_footer() waits while an instruction runs), with what its undo needs.
		$design = WPBun_AI_Builder_Plugin::active_design();
		$parts  = null !== $design && WPBun_AI_Builder_Plugin::theme_ready() ? WPBun_AI_Builder_Site_Parts::footer_undo( $design ) : array();
		if ( isset( $out['undo'] ) ) {
			$out['undo'] += $parts;
		}

		return $out;
	}

	/**
	 * The first page a menu item, or an item of its dropdown, points at and that is not there.
	 *
	 * @param array $items The menu items.
	 * @return string|null The page's address, or null when every page is there.
	 */
	private function missing_page( array $items ) {
		foreach ( $items as $link ) {
			if ( isset( $link['page'] ) ) {
				$target = get_page_by_path( $link['page'], OBJECT, 'page' );
				if ( ! $target instanceof WP_Post || 'trash' === $target->post_status ) {
					return $link['page'];
				}
			}
			$below = $this->missing_page( is_array( $link['children'] ?? null ) ? $link['children'] : array() );
			if ( null !== $below ) {
				return $below;
			}
		}

		return null;
	}

	/**
	 * Write new links into the menu of that name, unless it holds them already.
	 *
	 * @param WP_Post $menu    The menu.
	 * @param string  $content The markup of the links.
	 * @return array|WP_Error
	 */
	private function update( WP_Post $menu, string $content ) {
		if ( $menu->post_content === $content ) {
			return array(
				'changed' => false,
				'menu'    => $menu->ID,
			);
		}
		$was   = (string) get_post_meta( $menu->ID, WPBun_AI_Builder_Menu::META, true );
		$saved = wp_update_post(
			wp_slash(
				array(
					'ID'            => $menu->ID,
					'post_content'  => $content,
					// Saved as the newest navigation, so a header that names no menu shows this one.
					'post_date'     => current_time( 'mysql' ),
					'post_date_gmt' => current_time( 'mysql', true ),
					'edit_date'     => true,
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return array(
			'changed' => true,
			'menu'    => $menu->ID,
			'undo'    => array(
				'page'    => $menu->ID,
				'content' => $menu->post_content,
				'title'   => $menu->post_title,
				'status'  => $menu->post_status,
				'follow'  => $was,
				// Saving makes it the newest; undo dates it back, so the header shows the menu it showed.
				'date'     => (string) $menu->post_date,
				'date_gmt' => (string) ( $menu->post_date_gmt ?? $menu->post_date ),
			),
		);
	}

	/**
	 * Make the menu.
	 *
	 * @param string $name    Its name.
	 * @param string $content The markup of the links.
	 * @return array|WP_Error
	 */
	private function create( string $name, string $content ) {
		$menu_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'wp_navigation',
					'post_title'   => $name,
					'post_status'  => 'publish',
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $menu_id ) ) {
			return $menu_id;
		}

		return array(
			'changed' => true,
			'menu'    => (int) $menu_id,
			'undo'    => array(
				'page'    => (int) $menu_id,
				'created' => true,
			),
		);
	}
}
