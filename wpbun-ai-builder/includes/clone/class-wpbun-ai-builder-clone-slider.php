<?php
/**
 * Round 11, the site clone: a row that scrolled sideways at the source (a slider, a carousel of reviews). Its track
 * becomes a grid of as many columns as slides were in view, its cards equally tall, and the rest of the slides are
 * left out. (A row that really scrolls sideways is not written yet.)
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sliders of a snapshot.
 */
final class WPBun_AI_Builder_Clone_Slider {

	/**
	 * The box of a slider with its track as a grid.
	 *
	 * @param array $node The box.
	 */
	public static function shape( array $node ): array {
		$book         = 'WPBun_AI_Builder_Clone_Style_Book';
		$node['slid'] = true;
		$at           = &$node;
		for ( $depth = 0; $depth < 5; $depth++ ) {
			$kids = array();
			foreach ( $at['c'] ?? array() as $child ) {
				if ( 'box' === $child['k'] && array() !== ( $child['c'] ?? array() ) ) {
					$kids[] = $child;
				}
			}
			if ( count( $kids ) >= 3 || array() === $kids ) {
				break;
			}
			// Fades over the edges and other empty layers go; the one child with content is followed.
			$at['c'] = array( $kids[0] );
			$at      = &$at['c'][0];
		}
		$slides = array();
		foreach ( $at['c'] ?? array() as $child ) {
			if ( ( $child['r'][0][2] ?? 0 ) > 40 ) {
				$slides[] = $child;
			}
		}
		if ( count( $slides ) < 3 ) {
			return $node;
		}
		$first = 0;
		foreach ( $node['r'] as $v => $box ) {
			$gap   = (float) ( $book::at( $at['s'], 'column-gap', $v ) ?? 0 );
			$cols  = max( 1, min( 6, (int) floor( ( $box[2] + $gap ) / max( 1, $slides[0]['r'][ $v ][2] + $gap ) + 0.3 ) ) );
			$first = 0 === $v ? $cols : $first;
			foreach ( array( 'display' => 'grid', 'grid-template-columns' => 'repeat(' . $cols . ', minmax(0, 1fr))', 'align-items' => 'stretch', 'width' => '100%', 'transform' => 'none', 'translate' => 'none', 'max-width' => 'none' ) as $prop => $value ) {
				$at['s'] = $book::put( $at['s'], $prop, $v, $value );
			}
			foreach ( $slides as $i => $slide ) {
				foreach ( array( 'width' => 'auto', 'min-width' => '0', 'max-width' => 'none', 'flex-shrink' => '1' ) as $prop => $value ) {
					$slides[ $i ]['s'] = $book::put( $slides[ $i ]['s'], $prop, $v, $value );
				}
				// A slide that only holds its card (its padding is the gap of the row): the card fills the slide,
				// never wider than its column, and all cards of the row are as tall as the tallest.
				if ( 1 === count( $slide['c'] ?? array() ) && 'box' === $slide['c'][0]['k'] ) {
					$slides[ $i ]['s']         = $book::put( $slides[ $i ]['s'], 'display', $v, 'grid' );
					$slides[ $i ]['c'][0]['s'] = $book::put( $slides[ $i ]['c'][0]['s'], 'max-width', $v, '100%' );
					$slides[ $i ]['c'][0]['s'] = $book::put( $slides[ $i ]['c'][0]['s'], 'width', $v, 'auto' );
				}
				if ( $i >= $cols && $i < $first ) {
					$slides[ $i ]['s'] = $book::put( $slides[ $i ]['s'], 'display', $v, 'none' );
				}
			}
		}
		$at['c'] = array_slice( $slides, 0, $first );
		unset( $at );
		foreach ( array( 'overflow-x', 'overflow-y' ) as $prop ) {
			$node['s'] = $book::put( $node['s'], $prop, 0, 'visible' );
		}

		return $node;
	}
}
