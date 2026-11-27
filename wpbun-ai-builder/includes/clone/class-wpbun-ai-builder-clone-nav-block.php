<?php
/**
 * Round 11, the site clone: the menu of the source's header as a navigation block, with its dropdowns as submenus.
 * Where the source hid its menu behind a button (a narrow screen), the block shows its own menu button instead.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The navigation block of a cloned header.
 */
final class WPBun_AI_Builder_Clone_Nav_Block {

	/**
	 * The block.
	 *
	 * @param array                             $node   The menu's node.
	 * @param WPBun_AI_Builder_Clone_Style_Book $styles The part's stylesheet.
	 * @param callable                          $link   fn( string $href ): string.
	 */
	public static function markup( array $node, WPBun_AI_Builder_Clone_Style_Book $styles, callable $link ): string {
		$m      = 'WPBun_AI_Builder_Clone_Markup';
		$views  = $node['s'];
		$extra  = array();
		$hidden = false;
		foreach ( $views as $v => $map ) {
			if ( 'none' === ( $map['display'] ?? '' ) && ! $hidden ) {
				$hidden = true;
				unset( $views[ $v ]['display'] );
				// The source's own menu button stood at the end of the row; the block's button takes that place.
				$views[ $v ]['order'] = '99';
				$extra[]              = array( $v, ' .wp-block-navigation__responsive-container:not(.is-menu-open)', array( 'display' => 'none' ) );
				$extra[]              = array( $v, ' .wp-block-navigation__responsive-container-open', array( 'display' => 'flex' ) );
			} elseif ( $hidden ) {
				unset( $views[ $v ]['display'] );
			}
			$views[ $v ] = array_diff_key( $views[ $v ], array_flip( array( 'height', 'width', 'overflow-x', 'overflow-y' ) ) );
		}
		$look = array();
		foreach ( (array) ( $node['link'] ?? array() ) as $prop => $value ) {
			$clean = is_string( $value ) ? WPBun_AI_Builder_Clone_Css::value( (string) $prop, $value ) : null;
			if ( null !== $clean ) {
				$look[ $prop ] = $clean;
			}
		}
		$extra[] = array(
			0,
			' .wp-block-navigation__container',
			array(
				'column-gap' => max( 0, min( 80, (int) ( $node['gap'] ?? 24 ) ) ) . 'px',
				'row-gap'    => '8px',
			),
		);
		$extra[] = array( 0, ' .wp-block-navigation-item__content', $look );
		$class   = $m::classes( 'wpc', $styles->cls( 'nav', $views, $extra ) );
		$items   = self::items( $node['items'], $link );
		$attrs = array(
			'overlayMenu' => 'mobile',
			'className'   => $class,
			'layout'      => array(
				'type'        => 'flex',
				'orientation' => 'horizontal',
			),
		);

		return $m::open( 'navigation', $attrs ) . "\n" . $items . $m::close( 'navigation' );
	}

	/**
	 * The links of the menu, a dropdown as a submenu.
	 *
	 * @param array[]  $list The menu's items.
	 * @param callable $link fn( string $href ): string.
	 */
	private static function items( array $list, callable $link ): string {
		$m     = 'WPBun_AI_Builder_Clone_Markup';
		$items = '';
		foreach ( $list as $item ) {
			$attrs = array(
				'label' => $item['label'],
				'url'   => '' !== $item['href'] ? (string) $link( $item['href'] ) : '#',
				'kind'  => 'custom',
			);
			$inner = '';
			foreach ( $item['children'] ?? array() as $child ) {
				$inner .= $m::open(
					'navigation-link',
					array(
						'label' => $child['label'],
						'url'   => (string) $link( $child['href'] ),
						'kind'  => 'custom',
					),
					true
				) . "\n";
			}
			$items .= '' === $inner
				? $m::open( 'navigation-link', $attrs + array( 'isTopLevelLink' => true ), true ) . "\n"
				: $m::open( 'navigation-submenu', $attrs + array( 'isTopLevelSubmenu' => true ) ) . "\n" . $inner . $m::close( 'navigation-submenu' ) . "\n";
		}

		return $items;
	}
}
