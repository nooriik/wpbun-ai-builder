<?php
/**
 * Connect Claude: the look set_look writes. A look has fourteen fields that must all be there (WPBun_AI_Builder_Look);
 * Claude sends only the ones it wants to change. They are laid over the look in use, or over a plain one made from
 * the design's own colours, and the whole is checked by the same rules as "Start from a design".
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds a whole look from the fields a tool call gave.
 */
final class WPBun_AI_Builder_Mcp_Look {

	/**
	 * The heading sizes by name: how much larger or smaller than the design's own.
	 */
	const SIZES = array(
		'small'      => 0.9,
		'regular'    => 1,
		'large'      => 1.15,
		'very-large' => 1.3,
	);

	/**
	 * Whether a design takes a look: it has font pairings to choose from. A ready-made design does not; only its
	 * two brand colours change.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function takes( WPBun_AI_Builder_Design $design ): bool {
		return array() !== WPBun_AI_Builder_Look::env( $design )['pairings'];
	}

	/**
	 * The look of a design nobody changed: its own page and brand colours, its first font pairing.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 */
	public static function plain( WPBun_AI_Builder_Design $design ): array {
		$tokens = $design->generated( 'tokens' );
		$colour = static function ( string $name, string $else ) use ( $tokens ): string {
			$value = WPBun_AI_Builder_Colour::hex( $tokens['colors'][ $name ]['value'] ?? null );

			return null === $value ? $else : strtolower( $value );
		};
		$env     = WPBun_AI_Builder_Look::env( $design );
		$fonts   = (string) ( array_keys( $env['pairings'] )[0] ?? '' );
		$range   = $env['pairings'][ $fonts ] ?? array( 600, 600 );
		$primary = $colour( 'brand', '#24524a' );

		return array(
			'v'         => WPBun_AI_Builder_Look::VERSION,
			'page'      => $colour( 'cream', '#ffffff' ),
			'panel'     => $colour( 'soft', '#f4f2ee' ),
			'radius'    => 12,
			'primary'   => $primary,
			'secondary' => $colour( 'accent', $primary ),
			'gradient'  => null,
			'button'    => self::button( array( 'colour' => $primary ), array() ),
			'heading'   => array(
				'scale'    => 1,
				'weight'   => (int) ( 50 * round( max( $range[0], min( $range[1], 600 ) ) / 50 ) ),
				'tracking' => -0.02,
			),
			'fonts'     => $fonts,
			'cards'     => 'flat',
			'spacing'   => 'regular',
			'footer'    => 'plain',
			'hero'      => 'statement',
		);
	}

	/**
	 * The words that can be read on a colour: the lighter or the darker of the two a look may use.
	 *
	 * @param string $colour A colour as #rrggbb.
	 */
	public static function ink( string $colour ): string {
		$inks = WPBun_AI_Builder_Look::INKS;
		$hex  = WPBun_AI_Builder_Look_Check::is_hex( $colour ) ? $colour : '#000000';

		return WPBun_AI_Builder_Colour::contrast( $inks[0], $hex ) >= WPBun_AI_Builder_Colour::contrast( $inks[1], $hex ) ? $inks[0] : $inks[1];
	}

	/**
	 * The buttons: what was given over what there was, the label colours worked out when they were not given.
	 *
	 * @param array $given `shape`, `colour`, `second` and maybe the two label colours.
	 * @param array $was   The buttons of the look so far.
	 */
	private static function button( array $given, array $was, bool $exact = false ): array {
		$colour = strtolower( (string) ( $given['colour'] ?? ( $was['colour'] ?? '#1f4f46' ) ) );
		$second = strtolower( (string) ( $given['second'] ?? ( $was['second'] ?? '#ffffff' ) ) );

		return array(
			'shape'      => (string) ( $given['shape'] ?? ( $was['shape'] ?? 'rounded' ) ),
			'colour'     => $colour,
			'ink'        => (string) ( $given['ink'] ?? self::label( $colour, isset( $given['colour'] ) ? null : ( $was['ink'] ?? null ), $was['ink'] ?? null, $exact ) ),
			'second'     => $second,
			'second_ink' => (string) ( $given['second_ink'] ?? self::label( $second, isset( $given['second'] ) ? null : ( $was['second_ink'] ?? null ), $was['second_ink'] ?? null, $exact ) ),
		);
	}

	/**
	 * The label colour of a button: the one it had when its colour stays; else the more readable of the two. A look
	 * that keeps its colours exactly keeps the label it had (white on an orange button) while it reads at 3 to 1.
	 *
	 * @param string      $colour The button's colour.
	 * @param string|null $kept   The label when the button's colour did not change.
	 * @param string|null $had    The label the button had.
	 * @param bool        $exact  True for a look that keeps its colours exactly.
	 */
	private static function label( string $colour, $kept, $had, bool $exact ): string {
		if ( null !== $kept ) {
			return $kept;
		}
		if ( $exact && is_string( $had ) && WPBun_AI_Builder_Look_Check::is_hex( $colour ) && WPBun_AI_Builder_Colour::contrast( $had, $colour ) >= 3.0 ) {
			return $had;
		}

		return self::ink( $colour );
	}

	/**
	 * The whole look after a tool call.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param array                   $in     The fields given.
	 * @return array The look, in the order of its fields.
	 */
	public static function merged( WPBun_AI_Builder_Design $design, array $in ): array {
		$look = WPBun_AI_Builder_Look::stored();
		$look = null === $look ? self::plain( $design ) : $look;
		foreach ( array( 'page', 'panel', 'primary', 'secondary' ) as $key ) {
			if ( isset( $in[ $key ] ) ) {
				$look[ $key ] = strtolower( (string) $in[ $key ] );
			}
		}
		foreach ( array( 'radius', 'fonts', 'cards', 'spacing', 'footer', 'hero' ) as $key ) {
			if ( isset( $in[ $key ] ) ) {
				$look[ $key ] = $in[ $key ];
			}
		}
		// A new main colour is the buttons' colour too, unless the call says otherwise.
		$button = array();
		foreach ( array( 'shape', 'colour', 'second' ) as $key ) {
			if ( isset( $in[ 'button_' . $key ] ) ) {
				$button[ $key ] = $in[ 'button_' . $key ];
			}
		}
		if ( isset( $in['primary'] ) && ! isset( $button['colour'] ) ) {
			$button['colour'] = $look['primary'];
		}
		$exact           = isset( $in['exact_colour'] ) ? true === $in['exact_colour'] : WPBun_AI_Builder_Look_Check::exact( $look );
		$look['button']  = self::button( $button, (array) $look['button'], $exact );
		$look['heading'] = self::heading( $design, $look, $in );
		if ( true === ( $in['no_gradient'] ?? false ) ) {
			$look['gradient'] = null;
		} elseif ( isset( $in['gradient'] ) ) {
			$look['gradient'] = self::gradient( $in['gradient'] );
		}
		$out = array();
		foreach ( WPBun_AI_Builder_Look::KEYS as $key ) {
			$out[ $key ] = $look[ $key ];
		}
		if ( $exact ) {
			$out['exact'] = true;
		}

		return $out;
	}

	/**
	 * The headings: the size asked for, and a weight the font pairing has (the nearest one when it has not).
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param array                   $look   The look so far, with the font pairing it will have.
	 * @param array                   $in     The fields given.
	 */
	private static function heading( WPBun_AI_Builder_Design $design, array $look, array $in ): array {
		$heading = (array) $look['heading'];
		$range   = WPBun_AI_Builder_Look::env( $design )['pairings'][ (string) $look['fonts'] ] ?? null;
		$weight  = (int) ( $in['heading_weight'] ?? ( $heading['weight'] ?? 600 ) );
		if ( null !== $range ) {
			$weight = max( $range[0], min( $range[1], $weight ) );
		}

		return array(
			'scale'    => self::SIZES[ (string) ( $in['heading_size'] ?? '' ) ] ?? ( $heading['scale'] ?? 1 ),
			'weight'   => (int) ( 50 * round( $weight / 50 ) ),
			'tracking' => $heading['tracking'] ?? -0.02,
		);
	}

	/**
	 * A look as get_site and set_look tell it: the fields set_look takes.
	 *
	 * @param array|null $look The look, or null for the design's own.
	 * @return array|null
	 */
	public static function told( $look ) {
		if ( ! is_array( $look ) ) {
			return null;
		}
		$size = array_search( (float) ( $look['heading']['scale'] ?? 1 ), array_map( 'floatval', self::SIZES ), true );

		return array(
			'page'           => $look['page'],
			'panel'          => $look['panel'],
			'primary'        => $look['primary'],
			'secondary'      => $look['secondary'],
			'radius'         => $look['radius'],
			'button_shape'   => $look['button']['shape'] ?? '',
			'button_colour'  => $look['button']['colour'] ?? '',
			'button_second'  => $look['button']['second'] ?? '',
			'heading_size'   => false === $size ? 'custom' : $size,
			'heading_weight' => $look['heading']['weight'] ?? 600,
			'fonts'          => $look['fonts'],
			'gradient'       => is_array( $look['gradient'] ) ? array_intersect_key( $look['gradient'], array_flip( array( 'stops', 'angle' ) ) ) : null,
			'cards'          => $look['cards'],
			'spacing'        => $look['spacing'],
			'footer'         => $look['footer'],
			'hero'           => $look['hero'],
			'exact_colour'   => WPBun_AI_Builder_Look_Check::exact( $look ),
		);
	}

	/**
	 * What to tell when small text in the brand colour is not the colour given. Buttons and bands of colour take
	 * the look's colour as it is; eyebrow lines and links are text on the page, and the design keeps them at the
	 * lightness it was checked with (WPBun_AI_Builder_Brand_Palette), so they stay readable.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param array                   $look   The look.
	 * @return string[]
	 */
	public static function text_note( WPBun_AI_Builder_Design $design, array $look ): array {
		if ( WPBun_AI_Builder_Look_Check::exact( $look ) ) {
			return WPBun_AI_Builder_Look_Check::warnings( $look );
		}
		$adjusted = self::adjusted( $design, $look );
		if ( null === $adjusted ) {
			return array();
		}

		return array( 'Buttons and bands of colour use ' . $adjusted['asked'] . ' exactly. Small lines above headings and links are text in the brand colour, and they are shown as ' . $adjusted['used'] . ', the same hue at the lightness the design was checked with (' . $adjusted['asked'] . ' on the page colour has a contrast of ' . $adjusted['ratio'] . ' to 1; text needs 4.5 to 1). This keeps small text readable; "adjusted" in the answer has both colours. exact_colour true keeps ' . $adjusted['asked'] . ' for small text too, with a warning.' );
	}

	/**
	 * The brand colour as small text shows it, when that is not the colour given: asked, used, ratio (of the colour
	 * given on the page colour), where. Null when the text shows the colour given.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param array                   $look   The look.
	 * @return array|null
	 */
	public static function adjusted( WPBun_AI_Builder_Design $design, array $look ) {
		if ( WPBun_AI_Builder_Look_Check::exact( $look ) ) {
			return null;
		}
		$worked = WPBun_AI_Builder_Brand_Palette::apply( $design->generated( 'tokens' ), $look['primary'], $look['secondary'] );
		$used   = WPBun_AI_Builder_Colour::hex( $worked['changed']['brand']['to'] ?? null );
		$asked  = WPBun_AI_Builder_Colour::hex( $look['primary'] );
		if ( null === $used || null === $asked || $used === $asked ) {
			return null;
		}

		return array(
			'asked' => $asked,
			'used'  => $used,
			'ratio' => number_format( WPBun_AI_Builder_Colour::contrast( $asked, (string) $look['page'] ), 1 ),
			'where' => 'small text in the brand colour: eyebrow lines and links. Buttons and bands of colour use the colour asked.',
		);
	}

	/**
	 * A gradient as a look holds it; false or nothing takes it off.
	 *
	 * @param mixed $given `stops` (two to four colours), maybe `angle` and `ink`.
	 * @return array|null
	 */
	private static function gradient( $given ) {
		if ( ! is_array( $given ) || ! is_array( $given['stops'] ?? null ) || array() === $given['stops'] ) {
			return null;
		}
		$stops = array_values( array_map( 'strtolower', array_map( 'strval', $given['stops'] ) ) );

		return array(
			'stops' => $stops,
			'angle' => (int) ( $given['angle'] ?? 135 ),
			'ink'   => (string) ( $given['ink'] ?? self::ink( $stops[0] ) ),
		);
	}
}
