<?php
/**
 * Round 9, "Start from a design": the look of a site, as a small set of design tokens and variant choices
 * (docs/wordpress-builder/round-9-from-screenshot.md).
 *
 * WPBun reads the owner's reference screenshot and answers with a look: colours, a corner radius, an optional
 * gradient, the shape and colours of the buttons, the size, weight and letter spacing of headings, a font pairing of
 * the design, and a few choices from short lists. It is never CSS. This class checks a look (the same rules as
 * WPBun's App\Services\WordPressBuilder\Design\SiteLook::problems; the main test suite holds the two equal), keeps
 * it in one option, and turns it into what the design reads:
 *
 *   palette()  the colours that are presets of the design (page, panel, buttons), written into the global styles, so
 *              the Styles panel shows them and the owner can change them there.
 *   css()      everything else as CSS custom properties (`--look-…`) on the root, printed after the design's
 *              stylesheet on the site and in the editor. The design's CSS reads each with its own value as the
 *              fallback, so a site without a look is drawn exactly as before.
 *
 * check(), palette() and css() are pure PHP: no WordPress function is used in them.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The look of the site.
 */
final class WPBun_AI_Builder_Look {

	const OPTION = WPBun_AI_Builder_Options::LOOK;

	const VERSION = 1;

	/**
	 * The least contrast of text on its background (WCAG AA, normal text).
	 */
	const AA = 4.5;

	const RADIUS   = array( 0, 40 );
	const SCALE    = array( 0.85, 1.35 );
	const WEIGHT   = array( 300, 800 );
	const TRACKING = array( -0.06, 0.02 );
	const SHAPES   = array( 'pill', 'rounded' );
	const CARDS    = array( 'flat', 'shadow', 'outline' );
	const SPACING  = array( 'tight', 'regular', 'airy' );
	const FOOTERS  = array( 'plain', 'centred' );
	const HEROES   = array( 'statement', 'centred', 'card' );
	const INKS     = array( '#ffffff', '#050505' );
	const KEYS     = array( 'v', 'page', 'panel', 'radius', 'primary', 'secondary', 'gradient', 'button', 'heading', 'fonts', 'cards', 'spacing', 'footer', 'hero' );
	// The plugin's own field a look may have besides KEYS (WPBun's look never has it): exact, true to keep the
	// brand colours as given (WPBun_AI_Builder_Look_Check::exact).
	const OPTIONAL = array( 'exact' );

	/**
	 * Add the hooks: the look's custom properties after the design's stylesheet, on the site and in the editor.
	 */
	public static function boot(): void {
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue' ), 11 );
	}

	/**
	 * Print the custom properties of the stored look.
	 */
	public static function enqueue(): void {
		$look = self::stored();
		if ( null !== $look && wp_style_is( 'wpbun-ai-builder-design', 'enqueued' ) ) {
			wp_add_inline_style( 'wpbun-ai-builder-design', self::css( $look ) );
		}
	}

	/**
	 * What a look is checked against: the design's font pairings (name => lightest and heaviest heading weight its
	 * font file has) and its text colours.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array `pairings`, `ink`, `muted`.
	 */
	public static function env( WPBun_AI_Builder_Design $design ): array {
		$pairings = array();
		foreach ( (array) ( $design->manifest()['font_pairings'] ?? array() ) as $name => $pairing ) {
			if ( ! is_string( $name ) || ! is_array( $pairing ) ) {
				continue;
			}
			$range             = is_array( $pairing['heading_weights'] ?? null ) ? array_values( $pairing['heading_weights'] ) : array();
			$own               = (int) ( $pairing['heading_weight'] ?? 600 );
			$pairings[ $name ] = 2 === count( $range ) ? array( (int) $range[0], (int) $range[1] ) : array( $own, $own );
		}
		$tokens = $design->generated( 'tokens' );
		$colour = static function ( string $name, string $else ) use ( $tokens ): string {
			$value = WPBun_AI_Builder_Colour::hex( $tokens['colors'][ $name ]['value'] ?? null );

			return null === $value ? $else : $value;
		};

		return array(
			'pairings' => $pairings,
			'ink'      => $colour( 'ink', '#17191c' ),
			'muted'    => $colour( 'muted', '#575e66' ),
		);
	}

	/**
	 * The look in use, or null. Only a look that still has the shape of one is returned.
	 *
	 * @return array|null
	 */
	public static function stored() {
		// Read by code that is otherwise plain PHP (the tree of the global styles): no WordPress, no look.
		$look = function_exists( 'get_option' ) ? get_option( self::OPTION, null ) : null;

		return is_array( $look ) && array() === array_diff( self::KEYS, array_keys( $look ) ) ? $look : null;
	}

	/**
	 * What is wrong with a look; an empty list when it may be applied.
	 *
	 * @param mixed $look The look.
	 * @param array $env  From env().
	 * @return string[]
	 */
	public static function check( $look, array $env ): array {
		return WPBun_AI_Builder_Look_Check::problems( $look, $env );
	}

	/**
	 * The colours of a checked look that are presets of the design: palette slug => colour.
	 *
	 * @param array $look A checked look.
	 * @param array $env  From env().
	 * @return array
	 */
	public static function palette( array $look, array $env ): array {
		$button = $look['button'];

		return array(
			'cream'              => $look['page'],
			'surface'            => $look['panel'],
			// A quiet panel on the page and the hairline: the page colour with a little of the ink in it.
			'soft'               => self::mix( $look['page'], $env['ink'], 0.045 ),
			'line'               => self::mix( $look['page'], $env['ink'], 0.12 ),
			'button'             => $button['colour'],
			'button-ink'         => $button['ink'],
			'button-hover'       => self::mix( $button['colour'], $button['ink'], 0.12 ),
			'button-light'       => $button['second'],
			'button-light-ink'   => $button['second_ink'],
			'button-light-hover' => self::mix( $button['second'], $button['second_ink'], 0.12 ),
		);
	}

	/**
	 * A checked look as CSS: custom properties on the root. Every value is a colour, a number or a keyword made
	 * here from a checked field, so nothing of a request is ever printed as it came.
	 *
	 * @param array $look A checked look.
	 */
	public static function css( array $look ): string {
		$radius = max( self::RADIUS[0], min( self::RADIUS[1], (int) $look['radius'] ) );
		$vars   = array(
			'--look-radius'                  => $radius . 'px',
			'--look-radius-sm'               => (int) round( $radius * 0.6 ) . 'px',
			'--look-primary'                 => self::colour( $look['primary'] ),
			'--look-primary-ink'             => WPBun_AI_Builder_Colour::readable_on( self::colour( $look['primary'] ) ),
			'--look-secondary'               => self::colour( $look['secondary'] ),
			'--look-secondary-ink'           => WPBun_AI_Builder_Colour::readable_on( self::colour( $look['secondary'] ) ),
			'--look-button-radius'           => 'pill' === $look['button']['shape'] ? '999px' : max( 8, min( 16, (int) round( $radius * 0.5 ) ) ) . 'px',
			'--look-heading-scale'           => self::number( (float) $look['heading']['scale'], self::SCALE, 2 ),
			// The names the design's headings already read (set by a font pairing): the look's own win here.
			'--wp--custom--heading-weight'   => (string) max( self::WEIGHT[0], min( self::WEIGHT[1], (int) $look['heading']['weight'] ) ),
			'--wp--custom--heading-tracking' => self::number( (float) $look['heading']['tracking'], self::TRACKING, 3 ) . 'em',
			'--look-space'                   => array(
				'tight'   => '0.8',
				'regular' => '1',
				'airy'    => '1.2',
			)[ $look['spacing'] ] ?? '1',
		);

		$cards = array(
			'flat'    => array( 'none', '0 solid transparent' ),
			'shadow'  => array( '0 1px 2px rgb(0 0 0 / 0.04), 0 16px 40px -16px rgb(0 0 0 / 0.14)', '0 solid transparent' ),
			'outline' => array( 'none', '1px solid var(--color-line)' ),
		)[ $look['cards'] ] ?? array( 'none', '0 solid transparent' );
		$vars['--look-card-shadow'] = $cards[0];
		$vars['--look-card-border'] = $cards[1];

		if ( is_array( $look['gradient'] ) ) {
			$stops = array_map( array( __CLASS__, 'colour' ), array_slice( array_values( (array) $look['gradient']['stops'] ), 0, 4 ) );
			$angle = ( (int) $look['gradient']['angle'] % 360 + 360 ) % 360;
			$soft  = array();
			foreach ( $stops as $stop ) {
				$soft[] = self::mix( $stop, self::colour( $look['panel'] ), 0.62 );
			}
			$vars['--look-gradient']      = 'linear-gradient(' . $angle . 'deg, ' . implode( ', ', $stops ) . ')';
			$vars['--look-gradient-ink']  = in_array( $look['gradient']['ink'], self::INKS, true ) ? $look['gradient']['ink'] : self::INKS[1];
			$vars['--look-gradient-soft'] = 'linear-gradient(' . $angle . 'deg, ' . implode( ', ', $soft ) . ')';
			// The two buttons on a card of the gradient: the look's own button, and one in the panel colour.
			$vars['--look-glow-button']     = self::colour( $look['button']['colour'] );
			$vars['--look-glow-button-ink'] = in_array( $look['button']['ink'], self::INKS, true ) ? $look['button']['ink'] : self::INKS[1];
			$vars['--look-glow-second']     = self::colour( $look['panel'] );
			$vars['--look-glow-second-ink'] = self::INKS[1];
		}

		if ( 'centred' === $look['footer'] ) {
			$vars['--look-footer-align']   = 'center';
			$vars['--look-footer-justify'] = 'center';
			$vars['--look-footer-block']   = 'block';
		}

		$css = '';
		foreach ( $vars as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}

		// Twice the root: after WordPress's own `:root{--wp--custom--…}` whatever the order of the stylesheets.
		return ':root:root{' . $css . '}';
	}

	/**
	 * A look whose accent and button colours follow new brand colours (the owner picked colours after the look was
	 * applied). The page, the panels, the gradient, the shapes and the type stay.
	 *
	 * @param array       $look    A checked look.
	 * @param string      $primary The main colour.
	 * @param string|null $accent  The second colour, or null to keep the look's.
	 * @return array
	 */
	public static function with_colours( array $look, string $primary, $accent ): array {
		$primary = self::colour( $primary );
		$second  = null === $accent ? self::colour( $look['secondary'] ) : self::colour( $accent );

		$look['primary']   = $primary;
		$look['secondary'] = $second;
		$look['button']    = array(
			'shape'      => $look['button']['shape'],
			'colour'     => $primary,
			'ink'        => WPBun_AI_Builder_Colour::readable_on( $primary ),
			'second'     => $second,
			'second_ink' => WPBun_AI_Builder_Colour::readable_on( $second ),
		);

		return $look;
	}

	/**
	 * A colour as #rrggbb, or black: what is printed is always a colour.
	 *
	 * @param mixed $value A colour.
	 */
	private static function colour( $value ): string {
		$hex = WPBun_AI_Builder_Colour::hex( $value );

		return null === $hex ? '#000000' : $hex;
	}

	/**
	 * A number inside its range, with a fixed count of decimals and a dot.
	 *
	 * @param float $value    The number.
	 * @param array $range    Least and most.
	 * @param int   $decimals Decimals.
	 */
	private static function number( float $value, array $range, int $decimals ): string {
		return rtrim( rtrim( number_format( max( $range[0], min( $range[1], $value ) ), $decimals, '.', '' ), '0' ), '.' );
	}

	/**
	 * Two colours mixed: $share of $b in $a.
	 *
	 * @param string $a     A colour.
	 * @param string $b     A colour.
	 * @param float  $share 0 to 1.
	 */
	public static function mix( string $a, string $b, float $share ): string {
		$from = WPBun_AI_Builder_Colour::rgb( self::colour( $a ) );
		$to   = WPBun_AI_Builder_Colour::rgb( self::colour( $b ) );
		$out  = array();
		foreach ( array( 0, 1, 2 ) as $i ) {
			$out[] = (int) round( $from[ $i ] + ( $to[ $i ] - $from[ $i ] ) * $share );
		}

		return WPBun_AI_Builder_Colour::from_rgb( $out[0], $out[1], $out[2] );
	}
}
