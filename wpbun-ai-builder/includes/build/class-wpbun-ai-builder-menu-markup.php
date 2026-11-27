<?php
/**
 * The navigation blocks of a menu (WPBun_AI_Builder_Menu): each link as a `core/navigation-link`, a link with pages
 * under it as a `core/navigation-submenu`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The markup of a menu.
 */
final class WPBun_AI_Builder_Menu_Markup {

	/**
	 * The navigation blocks of a list of links: a link, or a dropdown with its links. An address of a live page is
	 * written as a link to that page, so WordPress marks the page the visitor is on and follows a renamed address.
	 *
	 * @param array[] $items Each `label` with `url` or `page`, and `children`.
	 */
	public static function markup( array $items ): string {
		$content = '';
		foreach ( $items as $item ) {
			$attrs = self::link_attrs( $item );
			if ( null === $attrs ) {
				continue;
			}
			// A dropdown may hold dropdowns of its own (set_menu takes three levels).
			$inner    = self::markup( is_array( $item['children'] ?? null ) ? $item['children'] : array() );
			$content .= '' === $inner
				? WPBun_AI_Builder_Blocks::open( 'navigation-link', $attrs, true ) . "\n"
				: WPBun_AI_Builder_Blocks::open( 'navigation-submenu', $attrs ) . "\n" . $inner . WPBun_AI_Builder_Blocks::close( 'navigation-submenu' ) . "\n";
		}

		return $content;
	}

	/**
	 * The attributes of one link, or null when it points at a page that does not exist.
	 *
	 * @param array $item `label` with `page` or `url`.
	 * @return array|null
	 */
	private static function link_attrs( array $item ) {
		$label = (string) ( $item['label'] ?? '' );
		if ( isset( $item['page'] ) ) {
			$target = get_page_by_path( (string) $item['page'], OBJECT, 'page' );
			if ( ! $target instanceof WP_Post || 'trash' === $target->post_status ) {
				return null;
			}

			return array(
				'label' => $label,
				'type'  => 'page',
				'id'    => $target->ID,
				'url'   => get_permalink( $target ),
				'kind'  => 'post-type',
			);
		}
		$url  = (string) ( $item['url'] ?? '' );
		$live = WPBun_AI_Builder_Menu::live_page_at( $url );
		if ( $live > 0 ) {
			// The same address as asked: WordPress marks it as the current page in the menu.
			return array(
				'label' => $label,
				'type'  => 'page',
				'id'    => $live,
				'url'   => $url,
				'kind'  => 'post-type',
			);
		}

		return array(
			'label' => $label,
			'url'   => $url,
			'kind'  => 'custom',
		);
	}
}
