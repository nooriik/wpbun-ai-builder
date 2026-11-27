<?php
/**
 * What is wrong with a look (WPBun_AI_Builder_Look::check): the same rules as WPBun's
 * App\Services\WordPressBuilder\Design\SiteLook::problems, in the same order; the main test suite holds the two
 * equal. The limits and the lists are the constants of WPBun_AI_Builder_Look.
 *
 * Pure PHP: no WordPress function is used here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The check of a look.
 */
final class WPBun_AI_Builder_Look_Check {

	/**
	 * What is wrong with a look; an empty list when it may be applied.
	 *
	 * @param mixed $look The look.
	 * @param array $env  From WPBun_AI_Builder_Look::env().
	 * @return string[]
	 */
	public static function problems( $look, array $env ): array {
		if ( ! is_array( $look ) || WPBun_AI_Builder_Text::is_list( $look ) ) {
			return array( 'look: must be an object' );
		}
		$keys = array_keys( $look );
		if ( array() !== array_diff( $keys, WPBun_AI_Builder_Look::KEYS, WPBun_AI_Builder_Look::OPTIONAL ) || array() !== array_diff( WPBun_AI_Builder_Look::KEYS, $keys ) ) {
			return array( 'look: must hold exactly ' . implode( ', ', WPBun_AI_Builder_Look::KEYS ) );
		}
		$out = array();
		if ( WPBun_AI_Builder_Look::VERSION !== $look['v'] ) {
			$out[] = 'look.v: must be ' . WPBun_AI_Builder_Look::VERSION;
		}
		// The plugin's own field, which WPBun's look never has: true keeps the brand colours exactly as given.
		if ( array_key_exists( 'exact', $look ) && true !== $look['exact'] ) {
			$out[] = 'look.exact: must be true, or left out';
		}

		return array_merge( $out, self::colours( $look, $env ), self::gradient( $look['gradient'] ), self::button( $look['button'], self::exact( $look ) ), self::type( $look, $env ), self::choices( $look ) );
	}

	/**
	 * Whether a look keeps its brand colours exactly: small text in them is not made darker, and a button label may
	 * be read at 3 to 1 (large text) instead of 4.5 to 1. warnings() says what that costs.
	 *
	 * @param mixed $look The look.
	 */
	public static function exact( $look ): bool {
		return is_array( $look ) && true === ( $look['exact'] ?? null );
	}

	/**
	 * What an exact look costs in readability, as sentences: a button label under 4.5 to 1, small text in the brand
	 * colour under 4.5 to 1 on the page. Empty for a look that is not exact.
	 *
	 * @param array $look A checked look.
	 * @return string[]
	 */
	public static function warnings( array $look ): array {
		if ( ! self::exact( $look ) ) {
			return array();
		}
		$out = array();
		foreach ( array( array( 'colour', 'ink', 'main' ), array( 'second', 'second_ink', 'second' ) ) as $pair ) {
			$ratio = WPBun_AI_Builder_Colour::contrast( $look['button'][ $pair[1] ], $look['button'][ $pair[0] ] );
			if ( $ratio < WPBun_AI_Builder_Look::AA ) {
				$out[] = 'The ' . $pair[2] . ' button\'s label is ' . $look['button'][ $pair[1] ] . ' on ' . $look['button'][ $pair[0] ] . ', a contrast of ' . number_format( $ratio, 1 ) . ' to 1. Text needs 4.5 to 1, so some visitors will find the label hard to read. Use it only with a large, bold label, or turn exact_colour off.';
			}
		}
		$ratio = WPBun_AI_Builder_Colour::contrast( $look['primary'], $look['page'] );
		if ( $ratio < WPBun_AI_Builder_Look::AA ) {
			$out[] = 'Small text in the brand colour (lines above headings, links) is ' . $look['primary'] . ' on the page colour ' . $look['page'] . ', a contrast of ' . number_format( $ratio, 1 ) . ' to 1. Text needs 4.5 to 1, so some visitors will find it hard to read. Turn exact_colour off to show it a shade darker.';
		}

		return $out;
	}

	/**
	 * Whether a value is a colour written as #rrggbb, lower case.
	 *
	 * @param mixed $value The value.
	 */
	public static function is_hex( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/^#[0-9a-f]{6}$/', $value );
	}

	/**
	 * The colours of the page and the panels, the two brand colours, and the corner radius.
	 *
	 * @param array $look The look.
	 * @param array $env  The design's text colours.
	 * @return string[]
	 */
	private static function colours( array $look, array $env ): array {
		$out = array();
		foreach ( array( 'page', 'panel', 'primary', 'secondary' ) as $key ) {
			if ( ! self::is_hex( $look[ $key ] ) ) {
				$out[] = "look.{$key}: must be a colour such as #1a6fe0";
			}
		}
		foreach ( array( 'page', 'panel' ) as $key ) {
			if ( self::is_hex( $look[ $key ] ) && min( WPBun_AI_Builder_Colour::contrast( $env['ink'], $look[ $key ] ), WPBun_AI_Builder_Colour::contrast( $env['muted'], $look[ $key ] ) ) < WPBun_AI_Builder_Look::AA ) {
				$out[] = "look.{$key}: the text cannot be read on it";
			}
		}
		if ( ! is_int( $look['radius'] ) || $look['radius'] < WPBun_AI_Builder_Look::RADIUS[0] || $look['radius'] > WPBun_AI_Builder_Look::RADIUS[1] ) {
			$out[] = 'look.radius: must be a whole number from ' . WPBun_AI_Builder_Look::RADIUS[0] . ' to ' . WPBun_AI_Builder_Look::RADIUS[1];
		}

		return $out;
	}

	/**
	 * The gradient: none, or two to four colours, an angle and the colour of the words on it.
	 *
	 * @param mixed $gradient `gradient` of the look.
	 * @return string[]
	 */
	private static function gradient( $gradient ): array {
		$out = array();
		if ( null !== $gradient ) {
			$stops = is_array( $gradient ) ? ( $gradient['stops'] ?? null ) : null;
			if ( ! is_array( $gradient ) || array( 'stops', 'angle', 'ink' ) !== array_keys( $gradient ) || ! is_array( $stops ) || ! WPBun_AI_Builder_Text::is_list( $stops ) || count( $stops ) < 2 || count( $stops ) > 4
				|| count( array_filter( $stops, array( __CLASS__, 'is_hex' ) ) ) !== count( $stops ) || ! is_int( $gradient['angle'] ) || $gradient['angle'] < 0 || $gradient['angle'] > 359 || ! in_array( $gradient['ink'], WPBun_AI_Builder_Look::INKS, true ) ) {
				$out[] = 'look.gradient: must be null or {stops: two to four colours, angle: 0 to 359, ink}';
			} else {
				foreach ( $stops as $stop ) {
					if ( WPBun_AI_Builder_Colour::contrast( $gradient['ink'], $stop ) < WPBun_AI_Builder_Look::AA ) {
						$out[] = "look.gradient: the words cannot be read on {$stop}";
					}
				}
			}
		}

		return $out;
	}

	/**
	 * The buttons: their shape, the colour of each of the two and of its label.
	 *
	 * @param mixed $button `button` of the look.
	 * @param bool  $exact  True when the look keeps its colours exactly: a label needs 3 to 1.
	 * @return string[]
	 */
	private static function button( $button, bool $exact = false ): array {
		$out = array();
		if ( ! is_array( $button ) || array( 'shape', 'colour', 'ink', 'second', 'second_ink' ) !== array_keys( $button ) || ! in_array( $button['shape'], WPBun_AI_Builder_Look::SHAPES, true )
			|| ! self::is_hex( $button['colour'] ) || ! self::is_hex( $button['second'] ) || ! in_array( $button['ink'], WPBun_AI_Builder_Look::INKS, true ) || ! in_array( $button['second_ink'], WPBun_AI_Builder_Look::INKS, true ) ) {
			$out[] = 'look.button: must be {shape, colour, ink, second, second_ink}';
		} else {
			foreach ( array( array( 'colour', 'ink' ), array( 'second', 'second_ink' ) ) as $pair ) {
				if ( WPBun_AI_Builder_Colour::contrast( $button[ $pair[1] ], $button[ $pair[0] ] ) < ( $exact ? 3.0 : WPBun_AI_Builder_Look::AA ) ) {
					$out[] = "look.button.{$pair[1]}: the label cannot be read on the button";
				}
			}
		}

		return $out;
	}

	/**
	 * The type: a font pairing of the design, and the size, weight and letter spacing of the headings.
	 *
	 * @param array $look The look.
	 * @param array $env  The design's font pairings.
	 * @return string[]
	 */
	private static function type( array $look, array $env ): array {
		$out   = array();
		$fonts = $look['fonts'];
		$range = is_string( $fonts ) ? ( $env['pairings'][ $fonts ] ?? null ) : null;
		if ( null === $range ) {
			$out[] = 'look.fonts: must be a font pairing of the design';
		}
		$heading   = $look['heading'];
		$is_number = static function ( $value ): bool {
			return is_int( $value ) || is_float( $value );
		};
		if ( ! is_array( $heading ) || array( 'scale', 'weight', 'tracking' ) !== array_keys( $heading ) || ! $is_number( $heading['scale'] ) || ! is_int( $heading['weight'] ) || ! $is_number( $heading['tracking'] ) ) {
			$out[] = 'look.heading: must be {scale, weight, tracking}';
		} else {
			if ( $heading['scale'] < WPBun_AI_Builder_Look::SCALE[0] || $heading['scale'] > WPBun_AI_Builder_Look::SCALE[1] ) {
				$out[] = 'look.heading.scale: must be from ' . WPBun_AI_Builder_Look::SCALE[0] . ' to ' . WPBun_AI_Builder_Look::SCALE[1];
			}
			if ( $heading['weight'] < WPBun_AI_Builder_Look::WEIGHT[0] || $heading['weight'] > WPBun_AI_Builder_Look::WEIGHT[1] || 0 !== $heading['weight'] % 50
				|| ( null !== $range && ( $heading['weight'] < $range[0] || $heading['weight'] > $range[1] ) ) ) {
				$out[] = 'look.heading.weight: must be a weight the font pairing has';
			}
			if ( $heading['tracking'] < WPBun_AI_Builder_Look::TRACKING[0] || $heading['tracking'] > WPBun_AI_Builder_Look::TRACKING[1] ) {
				$out[] = 'look.heading.tracking: must be from ' . WPBun_AI_Builder_Look::TRACKING[0] . ' to ' . WPBun_AI_Builder_Look::TRACKING[1];
			}
		}

		return $out;
	}

	/**
	 * The choices from short lists: cards, spacing, footer, hero.
	 *
	 * @param array $look The look.
	 * @return string[]
	 */
	private static function choices( array $look ): array {
		$out   = array();
		$lists = array(
			'cards'   => WPBun_AI_Builder_Look::CARDS,
			'spacing' => WPBun_AI_Builder_Look::SPACING,
			'footer'  => WPBun_AI_Builder_Look::FOOTERS,
			'hero'    => WPBun_AI_Builder_Look::HEROES,
		);
		foreach ( $lists as $key => $list ) {
			if ( ! is_string( $look[ $key ] ) || ! in_array( $look[ $key ], $list, true ) ) {
				$out[] = "look.{$key}: must be one of " . implode( ', ', $list );
			}
		}

		return $out;
	}
}
