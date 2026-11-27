<?php
/**
 * Round 11, the site clone: what folds open. A box that holds a button which opens a panel beside it (an
 * accordion), and a `details` element of the source, both become a details block: the summary's words, the look
 * the button had, and the answer's blocks inside.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Accordions and details elements of a snapshot.
 */
final class WPBun_AI_Builder_Clone_Folds {

	const SUMMARY_PROPS = array(
		'color', 'font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'letter-spacing', 'text-transform', 'text-align',
		'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'background-color', 'border-top', 'border-right', 'border-bottom', 'border-left',
	);

	/**
	 * A box that holds a button which opens a panel beside it.
	 *
	 * @param array $node The box.
	 * @return array|null summary, open, inner, chain.
	 */
	public static function details( array $node ) {
		$children = $node['c'] ?? array();
		if ( count( $children ) < 2 || count( $children ) > 4 ) {
			return null;
		}
		foreach ( $children as $i => $child ) {
			$chain = array( $child );
			$at    = $child;
			for ( $depth = 0; $depth < 3 && ! isset( $at['sum'] ) && isset( $at['c'][0] ); $depth++ ) {
				$at      = $at['c'][0];
				$chain[] = $at;
			}
			if ( ! isset( $at['sum'] ) ) {
				continue;
			}
			foreach ( $children as $j => $panel ) {
				if ( $j !== $i && ( $panel['panel'] ?? null ) === $at['sum'] ) {
					$summary = self::words( $at );

					return '' === $summary ? null : array(
						'summary' => $summary,
						'open'    => ! empty( $at['open'] ),
						'inner'   => array( $panel ),
						'chain'   => $chain,
					);
				}
			}
		}

		return null;
	}

	/**
	 * A details element of the source: its summary and what is under it.
	 *
	 * @param array $node The element.
	 * @return array|null
	 */
	public static function native( array $node ) {
		$children = $node['c'] ?? array();
		$first    = $children[0] ?? null;
		if ( ! is_array( $first ) || 'summary' !== $first['t'] || '' === self::words( $first ) ) {
			return null;
		}

		return array(
			'summary' => self::words( $first ),
			'open'    => false,
			'inner'   => array_slice( $children, 1 ),
			'chain'   => array( $first ),
		);
	}

	/**
	 * The plain words of a node and everything in it.
	 *
	 * @param array $node The node.
	 */
	public static function words( array $node ): string {
		if ( 'text' === $node['k'] ) {
			return WPBun_AI_Builder_Clone_Markup::plain( $node['runs'] );
		}
		$text = '';
		foreach ( $node['c'] ?? array() as $child ) {
			$text .= ' ' . self::words( $child );
		}

		return trim( $text );
	}

	/**
	 * The rules of a details block's summary: the type, colour, padding and lines of the button it was.
	 *
	 * @param array[] $chain From the box that held the button down to the button.
	 * @return array[] Each: width index, what follows the class, declarations.
	 */
	public static function summary_rules( array $chain ): array {
		$last = end( $chain );
		if ( is_array( $last ) && 'box' === $last['k'] && isset( $last['c'][0] ) ) {
			$chain[] = $last['c'][0];
		}
		$rules  = array();
		$height = 0;
		foreach ( array_keys( $chain[0]['s'] ) as $v ) {
			$map = array();
			foreach ( $chain as $link ) {
				$map = array_merge( $map, array_intersect_key( $link['s'][ $v ] ?? array(), array_flip( self::SUMMARY_PROPS ) ) );
			}
			// The button was as tall as the tallest thing in it (often a round mark the summary does not have).
			$tall = 0;
			foreach ( $chain as $link ) {
				$tall = isset( $link['sum'] ) ? (int) ( $link['r'][ $v ][3] ?? 0 ) : $tall;
			}
			if ( $tall > 0 && $tall !== $height ) {
				$map['min-height'] = $tall . 'px';
				$height            = $tall;
			}
			$rules[] = array( $v, ' > summary', $map + ( 0 === $v ? array( 'cursor' => 'pointer' ) : array() ) );
		}

		return $rules;
	}
}
