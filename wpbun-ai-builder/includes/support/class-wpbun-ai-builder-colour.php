<?php
/**
 * Colour sums for brand colours: hex in and out, relative luminance and contrast as WCAG 2 defines them, and a
 * colour of a given hue at a given luminance.
 *
 * The same sums as WPBun's Astro builder (app/Services/Builder/Brand/Colour.php), so a customer's colours come out
 * the same on both. Pure PHP: no WordPress function is used here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Colour helpers.
 */
final class WPBun_AI_Builder_Colour {

	/**
	 * `#1a2b3c` from `#1A2B3C`, `1a2b3c` or `#abc`; null for anything else.
	 *
	 * @param mixed $value What was sent.
	 * @return string|null
	 */
	public static function hex( $value ) {
		if ( ! is_string( $value ) || 1 !== preg_match( '/^\s*#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})\s*$/', $value, $m ) ) {
			return null;
		}
		$hex = strtolower( $m[1] );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		return '#' . $hex;
	}

	/**
	 * Red, green and blue, 0 to 255.
	 *
	 * @param string $hex A colour.
	 * @return int[]
	 */
	public static function rgb( string $hex ): array {
		$clean = self::hex( $hex );
		$hex   = ltrim( null === $clean ? '#000000' : $clean, '#' );

		return array( (int) hexdec( substr( $hex, 0, 2 ) ), (int) hexdec( substr( $hex, 2, 2 ) ), (int) hexdec( substr( $hex, 4, 2 ) ) );
	}

	/**
	 * A hex colour from red, green and blue.
	 *
	 * @param int $r Red.
	 * @param int $g Green.
	 * @param int $b Blue.
	 */
	public static function from_rgb( int $r, int $g, int $b ): string {
		return sprintf( '#%02x%02x%02x', max( 0, min( 255, $r ) ), max( 0, min( 255, $g ) ), max( 0, min( 255, $b ) ) );
	}

	/**
	 * Relative luminance, 0 (black) to 1 (white).
	 *
	 * @param string $hex A colour.
	 */
	public static function luminance( string $hex ): float {
		$parts = array();
		foreach ( self::rgb( $hex ) as $channel ) {
			$v       = $channel / 255;
			$parts[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}

		return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
	}

	/**
	 * The WCAG contrast ratio of two colours, 1 to 21.
	 *
	 * @param string $a One colour.
	 * @param string $b The other.
	 */
	public static function contrast( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );

		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Hue 0 to 360, saturation and lightness 0 to 1.
	 *
	 * @param string $hex A colour.
	 * @return float[]
	 */
	public static function hsl( string $hex ): array {
		list( $r, $g, $b ) = self::rgb( $hex );
		$r                /= 255;
		$g                /= 255;
		$b                /= 255;
		$max               = max( $r, $g, $b );
		$min               = min( $r, $g, $b );
		$l                 = ( $max + $min ) / 2;
		$d                 = $max - $min;
		if ( $d < 1e-9 ) {
			return array( 0.0, 0.0, $l );
		}
		$s = $d / ( 1 - abs( 2 * $l - 1 ) );
		if ( $max === $r ) {
			$h = fmod( ( $g - $b ) / $d, 6 );
		} elseif ( $max === $g ) {
			$h = ( $b - $r ) / $d + 2;
		} else {
			$h = ( $r - $g ) / $d + 4;
		}
		$h *= 60;

		return array( $h < 0 ? $h + 360 : $h, min( 1.0, $s ), $l );
	}

	/**
	 * A hex colour from hue, saturation and lightness.
	 *
	 * @param float $h Hue, 0 to 360.
	 * @param float $s Saturation, 0 to 1.
	 * @param float $l Lightness, 0 to 1.
	 */
	public static function from_hsl( float $h, float $s, float $l ): string {
		$h = fmod( fmod( $h, 360 ) + 360, 360 );
		$s = max( 0.0, min( 1.0, $s ) );
		$l = max( 0.0, min( 1.0, $l ) );
		$c = ( 1 - abs( 2 * $l - 1 ) ) * $s;
		$x = $c * ( 1 - abs( fmod( $h / 60, 2 ) - 1 ) );
		$m = $l - $c / 2;

		switch ( (int) floor( $h / 60 ) ) {
			case 0:
				$rgb = array( $c, $x, 0.0 );
				break;
			case 1:
				$rgb = array( $x, $c, 0.0 );
				break;
			case 2:
				$rgb = array( 0.0, $c, $x );
				break;
			case 3:
				$rgb = array( 0.0, $x, $c );
				break;
			case 4:
				$rgb = array( $x, 0.0, $c );
				break;
			default:
				$rgb = array( $c, 0.0, $x );
		}

		return self::from_rgb( (int) round( ( $rgb[0] + $m ) * 255 ), (int) round( ( $rgb[1] + $m ) * 255 ), (int) round( ( $rgb[2] + $m ) * 255 ) );
	}

	/**
	 * The colour of this hue and saturation whose luminance is as close to the target as eight bits a channel allow.
	 *
	 * @param float $h      Hue.
	 * @param float $s      Saturation.
	 * @param float $target Luminance wanted, 0 to 1.
	 */
	public static function at_luminance( float $h, float $s, float $target ): string {
		$target = max( 0.0, min( 1.0, $target ) );
		$low    = 0.0;
		$high   = 1.0;
		for ( $i = 0; $i < 24; $i++ ) {
			$mid = ( $low + $high ) / 2;
			if ( self::luminance( self::from_hsl( $h, $s, $mid ) ) < $target ) {
				$low = $mid;
			} else {
				$high = $mid;
			}
		}
		$best = self::from_hsl( $h, $s, $low );
		foreach ( array( self::from_hsl( $h, $s, $high ), self::from_hsl( $h, $s, ( $low + $high ) / 2 ) ) as $other ) {
			if ( abs( self::luminance( $other ) - $target ) < abs( self::luminance( $best ) - $target ) ) {
				$best = $other;
			}
		}

		return $best;
	}

	/**
	 * White or near-black, whichever reads better on this background. Always at least 4.5 to 1.
	 *
	 * @param string $background A colour.
	 */
	public static function readable_on( string $background ): string {
		return self::contrast( '#ffffff', $background ) >= self::contrast( '#050505', $background ) ? '#ffffff' : '#050505';
	}
}
