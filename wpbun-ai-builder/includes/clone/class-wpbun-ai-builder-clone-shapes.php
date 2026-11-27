<?php
/**
 * Round 11, the site clone: the shapes of the source that need more than "a box is a group". Each is found by what
 * the element is, not by a class name of the source:
 * - a picture with no width of its own gets the width it was drawn at;
 * - a link around a whole card becomes a link on its first words, stretched over the card;
 * - a button that opens a panel (an accordion) becomes a details block (WPBun_AI_Builder_Clone_Folds);
 * - a list of plain lines becomes a list block;
 * - a row that scrolls sideways stays one (WPBun_AI_Builder_Clone_Slider).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The shapes of a snapshot's nodes.
 */
final class WPBun_AI_Builder_Clone_Shapes {

	/**
	 * A node, made ready for the writer.
	 *
	 * @param array $node A cleaned node.
	 */
	public static function prepare( array $node ): array {
		if ( 'img' === $node['k'] || 'svg' === $node['k'] ) {
			return self::sized( $node );
		}
		if ( 'box' !== $node['k'] ) {
			return $node;
		}
		if ( isset( $node['slider'] ) && ! isset( $node['slid'] ) ) {
			$node = WPBun_AI_Builder_Clone_Slider::shape( $node );
		}
		if ( isset( $node['href'] ) && ! isset( $node['linked'] ) ) {
			$node = self::stretched( $node );
		}
		$details = true === ( $node['details'] ?? null ) ? WPBun_AI_Builder_Clone_Folds::native( $node ) : ( isset( $node['details'] ) ? $node['details'] : WPBun_AI_Builder_Clone_Folds::details( $node ) );
		unset( $node['details'] );
		if ( is_array( $details ) ) {
			$node['details'] = $details;
		}
		$items = $node['c'] ?? array();
		// A row that spread its children apart and kept one of them only (the other moved, or was left out): the
		// one that is left stood at the far end, and stays there.
		if ( 1 === count( $items ) && 'flex' === ( $node['s'][0]['display'] ?? '' ) && 'space-between' === ( $node['s'][0]['justify-content'] ?? '' )
			&& ! isset( $items[0]['s'][0]['margin-left'] ) && ( $items[0]['r'][0][0] ?? 0 ) - ( $node['r'][0][0] ?? 0 ) > 40 ) {
			$node['c'][0]['s'] = WPBun_AI_Builder_Clone_Style_Book::put( $items[0]['s'], 'margin-left', 0, 'auto' );
			$items             = $node['c'];
		}
		if ( in_array( $node['t'], array( 'ul', 'ol' ), true ) && array() !== $items ) {
			$plain = true;
			foreach ( $items as $item ) {
				$plain = $plain && 'text' === $item['k'] && 'li' === $item['t'];
			}
			if ( $plain ) {
				$node['list'] = true;
			}
		}

		return $node;
	}

	/**
	 * A list item that is one link with a tall tap target (a footer link 44 pixels high): the item keeps that height
	 * with its words in the middle, as the link's own box gave it at the source.
	 *
	 * @param array $node The item.
	 */
	public static function tap_line( array $node ): array {
		$runs = $node['runs'] ?? array();
		if ( 'li' !== ( $node['t'] ?? '' ) || 1 !== count( $runs ) || ! isset( $runs[0]['href'], $runs[0]['t'] ) ) {
			return $node;
		}
		foreach ( $node['r'] as $view => $rect ) {
			if ( $rect[3] >= 36 && $rect[3] <= 64 && ! isset( $node['s'][0]['height'], $node['s'][0]['padding-top'] ) ) {
				$node['s'] = WPBun_AI_Builder_Clone_Style_Book::put( $node['s'], 'min-height', $view, $rect[3] . 'px' );
				$node['s'] = WPBun_AI_Builder_Clone_Style_Book::put( $node['s'], 'display', $view, 'flex' );
				$node['s'] = WPBun_AI_Builder_Clone_Style_Book::put( $node['s'], 'align-items', $view, 'center' );
			}
		}

		return $node;
	}

	/**
	 * Whether a link or a button looks like a button: painted, with padding.
	 *
	 * @param array $node The node.
	 */
	public static function is_button( array $node ): bool {
		$s       = $node['s'][0] ?? array();
		$painted = ( isset( $s['background-color'] ) && ! in_array( $s['background-color'], array( 'rgba(0, 0, 0, 0)', 'transparent', 'initial' ), true ) )
			|| ( isset( $s['background-image'] ) && 'none' !== $s['background-image'] )
			|| isset( $s['border-top'] ) || isset( $s['border-bottom'] );

		return $painted && ( isset( $s['padding-left'] ) || isset( $s['padding-top'] ) );
	}

	/**
	 * A picture whose width is its own: the width it had at each capture.
	 *
	 * @param array $node The picture.
	 */
	private static function sized( array $node ): array {
		$book = 'WPBun_AI_Builder_Clone_Style_Book';
		foreach ( $node['r'] as $v => $box ) {
			$width = $book::at( $node['s'], 'width', $v );
			$own   = $book::at( $node['s'], 'wpc-own-width', $v );
			if ( ( null === $width || 'auto' === $width || 'initial' === $width || '1' === $own ) && $box[2] > 0 && 'none' !== $book::at( $node['s'], 'display', $v ) ) {
				$node['s'] = $book::put( $node['s'], 'width', $v, $box[2] . 'px' );
				$node['s'] = $book::put( $node['s'], 'wpc-own-width', $v, '1' );
			}
		}
		foreach ( $node['s'] as $v => $map ) {
			unset( $node['s'][ $v ]['wpc-own-width'] );
		}
		if ( isset( $node['s'][0]['width'] ) && ! isset( $node['s'][0]['max-width'] ) ) {
			$node['s'][0]['max-width'] = '100%';
		}

		return $node;
	}

	/**
	 * A link around a card: the first words inside carry the link, and the link is stretched over the card.
	 *
	 * @param array $node The card.
	 */
	private static function stretched( array $node ): array {
		$node['linked'] = true;
		$done           = false;
		$href           = $node['href'];
		$walk           = static function ( array $n ) use ( &$walk, &$done, $href ): array {
			if ( $done ) {
				return $n;
			}
			$free = 'text' === $n['k'] && ! isset( $n['href'] ) && '' !== WPBun_AI_Builder_Clone_Markup::plain( $n['runs'] );
			foreach ( 'text' === $n['k'] ? $n['runs'] : array() as $run ) {
				$free = $free && ! isset( $run['href'] );
			}
			if ( $free || 'img' === $n['k'] ) {
				$n['wrap'] = $href;
				$n['mark'] = array_merge( $n['mark'] ?? array(), $free ? array( 'wpc-stretch' ) : array() );
				$done      = true;

				return $n;
			}
			foreach ( $n['c'] ?? array() as $i => $child ) {
				$n['c'][ $i ] = $walk( $child );
			}

			return $n;
		};
		foreach ( $node['c'] ?? array() as $i => $child ) {
			$node['c'][ $i ] = $walk( $child );
		}
		if ( $done && in_array( WPBun_AI_Builder_Clone_Style_Book::at( $node['s'], 'position', 0 ), array( null, 'static', 'initial' ), true ) ) {
			$node['s'][0]['position'] = 'relative';
		}

		return $node;
	}
}
