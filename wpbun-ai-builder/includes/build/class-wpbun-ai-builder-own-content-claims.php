<?php
/**
 * Sentences that state a number or make a claim the owner never wrote, or (for another trade) use a word of the
 * sample's trade: found and dropped from every text of a content tree. The sample name, phone and email swapped
 * for the owner's, and the labels beside a rating emptied (WPBun_AI_Builder_Own_Content, steps 3, 5 and 6).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Claims the owner never made.
 */
final class WPBun_AI_Builder_Own_Content_Claims {

	/**
	 * Claims a sentence may only make when the owner made them: the plugin's copy of WPBun's Copy\FactCheck.
	 */
	const CLAIMS = array(
		'licen[sc]',
		'certif',
		'insur',
		'accredit',
		'registered',
		'qualified|qualification',
		'chartered',
		'guarant',
		'warrant',
		'award',
		'free(?![a-z-])|no[ -]obligation|no (?:call[ -]?out )?(?:fee|charge)',
		'emergenc',
		'same[ -]day|within the hour|within an hour|around the clock|day or night|any time of day|24[ -]hours?|24/7',
		'family[ -](?:run|owned)|for generations',
		'years of experience|years in business|decades?|since we (?:started|opened|began)|established',
		'(?:hundreds|thousands|dozens) of',
		'number one|no\.? ?1|best in|leading (?:local|provider|name|choice|firm|company|team)|top[ -]rated|five[ -]star|award[ -]winning|most trusted|trusted by',
		'one van|our vans|twelve|go-to',
	);

	/**
	 * Keys whose values are not text for a reader.
	 */
	const NOT_TEXT = array( 'src', 'href', 'icon', 'mark', 'pattern', 'key', 'anchor', 'rating', 'slug', 'exclude', 'level', 'id' );

	/**
	 * Whether a text holds a number or a claim the owner never wrote, or (with terms) a word of the sample's trade.
	 *
	 * @param string   $text  A sentence.
	 * @param string   $said  WPBun_AI_Builder_Own_Content_Facts::said().
	 * @param string[] $terms Words of the sample's trade.
	 */
	public static function claims( string $text, string $said, array $terms = array() ): bool {
		$lower = WPBun_AI_Builder_Text::lower( $text );
		if ( preg_match_all( '/(?<![\p{L}\p{N}])\d[\d.,:\/]*\d|(?<![\p{L}\p{N}])\d/u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $hit ) {
				$after = substr( $text, $hit[1] + strlen( $hit[0] ), 1 );
				$bare  = rtrim( $hit[0], '.,:/' );
				if ( 1 !== preg_match( '/^\p{L}/u', $after ) && '' !== $bare && 1 !== preg_match( '/(?<![\p{N}])' . preg_quote( $bare, '/' ) . '(?![\p{N}])/u', $said ) ) {
					return true;
				}
			}
		}
		foreach ( self::CLAIMS as $pattern ) {
			if ( preg_match( '~(?<![\p{L}-])(?:' . $pattern . ')~u', $lower ) && ! preg_match( '~(?<![\p{L}-])(?:' . $pattern . ')~u', $said ) ) {
				return true;
			}
		}
		foreach ( $terms as $term ) {
			if ( '' !== $term && false !== strpos( $lower, WPBun_AI_Builder_Text::lower( (string) $term ) ) && false === strpos( $said, WPBun_AI_Builder_Text::lower( (string) $term ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Every text of a tree with its sentences that make a claim dropped. Paths in $keep were written by the design's
	 * neutral texts and are left as they are.
	 *
	 * @param array    $tree  The tree.
	 * @param string   $said  WPBun_AI_Builder_Own_Content_Facts::said().
	 * @param string[] $terms Words of the sample's trade.
	 * @param array    $keep  path => true.
	 * @param string   $at    The path of this node.
	 * @return array
	 */
	public static function scrub_tree( array $tree, string $said, array $terms, array $keep, string $at = '' ): array {
		foreach ( $tree as $key => $value ) {
			$path = '' === $at ? (string) $key : $at . '.' . $key;
			if ( isset( $keep[ $path ] ) || ( is_string( $key ) && in_array( $key, self::NOT_TEXT, true ) ) ) {
				continue;
			}
			if ( is_array( $value ) ) {
				$tree[ $key ] = self::scrub_tree( $value, $said, $terms, $keep, $path );
			} elseif ( is_string( $value ) && '' !== $value && ! preg_match( '#^(?:/|https?:|mailto:|tel:|\#)#', $value ) ) {
				$kept = array();
				foreach ( (array) preg_split( '/(?<=[.!?])\s+/u', $value ) as $sentence ) {
					if ( ! self::claims( (string) $sentence, $said, $terms ) ) {
						$kept[] = (string) $sentence;
					}
				}
				$tree[ $key ] = implode( ' ', $kept );
			}
		}

		return $tree;
	}

	/**
	 * The sample name, phone and email swapped in every text (find => replace; null drops the sentence).
	 *
	 * @param mixed $value The tree.
	 * @param array $swaps The swaps.
	 * @return mixed
	 */
	public static function swap_tree( $value, array $swaps ) {
		if ( is_string( $value ) ) {
			foreach ( $swaps as $find => $replace ) {
				if ( null === $replace && false !== strpos( $value, (string) $find ) ) {
					if ( 1 === preg_match( '/^(tel|mailto):/i', $value ) ) {
						return '';
					}
					$kept = array();
					foreach ( (array) preg_split( '/(?<=[.!?])\s+/', $value ) as $sentence ) {
						if ( false === strpos( (string) $sentence, (string) $find ) ) {
							$kept[] = (string) $sentence;
						}
					}
					$value = implode( ' ', $kept );
				}
			}
			$swaps = array_filter(
				$swaps,
				static function ( $replace ): bool {
					return null !== $replace;
				}
			);

			return array() === $swaps ? $value : strtr( $value, $swaps );
		}
		if ( ! is_array( $value ) ) {
			return $value;
		}
		foreach ( $value as $key => $item ) {
			if ( is_string( $key ) && in_array( $key, array( 'pattern', 'key', 'anchor', 'src' ), true ) ) {
				continue;
			}
			$value[ $key ] = self::swap_tree( $item, $swaps );
		}

		return $value;
	}

	/**
	 * Every text beside a `rating` emptied: stars and a number are a claim the owner has to make.
	 *
	 * @param array $tree The tree, changed in place.
	 */
	public static function blank_ratings( array &$tree ): void {
		if ( array_key_exists( 'rating', $tree ) ) {
			foreach ( $tree as $key => $value ) {
				if ( is_string( $value ) && 'rating' !== $key ) {
					$tree[ $key ] = '';
				}
			}
		}
		foreach ( $tree as $key => $value ) {
			if ( is_array( $value ) ) {
				self::blank_ratings( $tree[ $key ] );
			}
		}
	}
}
