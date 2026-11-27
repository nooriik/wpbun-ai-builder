<?php
/**
 * A customer's brand colours worked into a design's colour tokens.
 *
 * Each design lists which of its tokens follow the main colour and which the second one (`brand` in
 * generated/tokens.json, copied from the Astro template's template.json). Each of those tokens gets the customer's
 * hue at the luminance it already had. A contrast ratio depends on luminance alone, so every pairing the design was
 * checked with keeps its ratio, whatever colour is picked: the site cannot come out with words nobody can read.
 *
 * This is the same rule, step for step, as app/Services/Builder/Brand/TokenColours.php on the Astro side; the main
 * test suite holds the two equal (tests/Unit/WordPress). Pure PHP: no WordPress function is used here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brand colours into design tokens.
 */
final class WPBun_AI_Builder_Brand_Palette {

	/**
	 * The button pairs every design has: the words must read on the button.
	 */
	const PAIRS = array(
		array( 'button', 'button-ink' ),
		array( 'button-light', 'button-light-ink' ),
	);

	/**
	 * The design's colours with the customer's colours worked in.
	 *
	 * @param array       $tokens  The design's generated/tokens.json: `colors` (name => value, ref) and `brand`.
	 * @param string|null $primary The main colour, or null to leave it.
	 * @param string|null $accent  The second colour, or null to leave it.
	 * @return array `colors`: name => hex for every token (links followed). `changed`: name => from, to.
	 */
	public static function apply( array $tokens, $primary, $accent ): array {
		$own  = array();
		$refs = array();
		foreach ( (array) ( $tokens['colors'] ?? array() ) as $name => $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			if ( isset( $entry['ref'] ) && is_string( $entry['ref'] ) ) {
				$refs[ (string) $name ] = $entry['ref'];
			} elseif ( null !== WPBun_AI_Builder_Colour::hex( $entry['value'] ?? null ) ) {
				$own[ (string) $name ] = WPBun_AI_Builder_Colour::hex( $entry['value'] );
			}
		}

		$before  = $own;
		$changed = array();
		$picked  = array(
			'primary' => WPBun_AI_Builder_Colour::hex( $primary ),
			'accent'  => WPBun_AI_Builder_Colour::hex( $accent ),
		);

		foreach ( $picked as $family => $colour ) {
			$names = array_values( array_filter( (array) ( $tokens['brand'][ $family ] ?? array() ), 'is_string' ) );
			if ( null === $colour || array() === $names ) {
				continue;
			}
			$own = self::follow( $own, $names, $colour, $changed );
		}

		$own = self::keep_buttons_readable( $before, $own, $refs, $changed );

		$colors = array();
		foreach ( array_keys( (array) ( $tokens['colors'] ?? array() ) ) as $name ) {
			$value = self::resolve( $own, $refs, (string) $name );
			if ( null !== $value ) {
				$colors[ (string) $name ] = $value;
			}
		}

		return array(
			'colors'  => $colors,
			'changed' => $changed,
		);
	}

	/**
	 * The tokens of one family (the main colour, or the second one) given the customer's hue, each at the luminance
	 * it already had.
	 *
	 * @param array    $own     Plain tokens, name => hex.
	 * @param string[] $names   The tokens of the family.
	 * @param string   $colour  The customer's colour.
	 * @param array    $changed By reference: the record of what changed, name => from, to.
	 * @return array The plain tokens.
	 */
	private static function follow( array $own, array $names, string $colour, array &$changed ): array {
		list( $hue, $saturation ) = WPBun_AI_Builder_Colour::hsl( $colour );

		// The first token of the list the design really has is its own brand (or accent) colour.
		$anchor = null;
		foreach ( $names as $name ) {
			if ( isset( $own[ $name ] ) ) {
				$anchor = $own[ $name ];
				break;
			}
		}
		$anchor_saturation = null === $anchor ? 0.0 : WPBun_AI_Builder_Colour::hsl( $anchor )[1];

		foreach ( $names as $name ) {
			if ( ! isset( $own[ $name ] ) ) {
				continue;
			}
			$from             = $own[ $name ];
			$share            = $anchor_saturation < 0.05 ? 1.0 : min( 1.0, WPBun_AI_Builder_Colour::hsl( $from )[1] / $anchor_saturation );
			$to               = WPBun_AI_Builder_Colour::at_luminance( $hue, $saturation * $share, WPBun_AI_Builder_Colour::luminance( $from ) );
			$own[ $name ]     = $to;
			$changed[ $name ] = array(
				'from' => $from,
				'to'   => $to,
			);
		}

		return $own;
	}

	/**
	 * The contrast of each button pair the design defines: pair name => ratio.
	 *
	 * @param array $own  Plain tokens, name => hex.
	 * @param array $refs Linked tokens, name => the token they follow.
	 * @return float[]
	 */
	public static function button_contrast( array $own, array $refs ): array {
		$out = array();
		foreach ( self::PAIRS as $pair ) {
			$a = self::resolve( $own, $refs, $pair[0] );
			$b = self::resolve( $own, $refs, $pair[1] );
			if ( null !== $a && null !== $b ) {
				$out[ $pair[0] ] = WPBun_AI_Builder_Colour::contrast( $a, $b );
			}
		}

		return $out;
	}

	/**
	 * Keeping the luminance keeps a ratio to within a rounding step. When that step takes a button pair that passed
	 * AA (4.5 to 1) under it, the changed colour of the pair is moved a shade away from the other until it passes.
	 *
	 * @param array $before  Plain tokens before the change.
	 * @param array $own     Plain tokens after it.
	 * @param array $refs    Linked tokens.
	 * @param array $changed By reference: the record of what changed.
	 * @return array The plain tokens.
	 */
	private static function keep_buttons_readable( array $before, array $own, array $refs, array &$changed ): array {
		$was = self::button_contrast( $before, $refs );
		foreach ( self::PAIRS as $pair ) {
			$button = $pair[0];
			if ( ( $was[ $button ] ?? 0.0 ) < 4.5 ) {
				// The design's own choice, or not plain colours: not ours to change.
				continue;
			}
			foreach ( array( array( $pair[0], $pair[1] ), array( $pair[1], $pair[0] ) ) as $order ) {
				$token = self::literal( $own, $refs, $order[0] );
				if ( null === $token || ! isset( $changed[ $token ] ) ) {
					continue;
				}
				for ( $i = 0; $i < 40; $i++ ) {
					$now = self::button_contrast( $own, $refs );
					if ( ( $now[ $button ] ?? 4.5 ) >= 4.5 ) {
						break;
					}
					$against       = (string) self::resolve( $own, $refs, $order[1] );
					$hsl           = WPBun_AI_Builder_Colour::hsl( $own[ $token ] );
					$hsl[2]       += WPBun_AI_Builder_Colour::luminance( $own[ $token ] ) >= WPBun_AI_Builder_Colour::luminance( $against ) ? 0.004 : -0.004;
					$own[ $token ] = WPBun_AI_Builder_Colour::from_hsl( $hsl[0], $hsl[1], max( 0.0, min( 1.0, $hsl[2] ) ) );

					$changed[ $token ]['to'] = $own[ $token ];
				}
			}
		}

		return $own;
	}

	/**
	 * The plain token a name ends up at, following links; null when there is none.
	 *
	 * @param array  $own   Plain tokens.
	 * @param array  $refs  Linked tokens.
	 * @param string $name  Token name.
	 * @param int    $depth How many links were followed.
	 * @return string|null
	 */
	private static function literal( array $own, array $refs, string $name, int $depth = 0 ) {
		if ( isset( $own[ $name ] ) ) {
			return $name;
		}
		if ( $depth < 6 && isset( $refs[ $name ] ) ) {
			return self::literal( $own, $refs, $refs[ $name ], $depth + 1 );
		}

		return null;
	}

	/**
	 * The colour a token ends up as, following links.
	 *
	 * @param array  $own  Plain tokens.
	 * @param array  $refs Linked tokens.
	 * @param string $name Token name.
	 * @return string|null
	 */
	private static function resolve( array $own, array $refs, string $name ) {
		$token = self::literal( $own, $refs, $name );

		return null === $token ? null : $own[ $token ];
	}
}
