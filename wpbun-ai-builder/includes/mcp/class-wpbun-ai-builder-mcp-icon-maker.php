<?php
/**
 * Makes a square site icon of 512 pixels out of a picture, with GD, in the plugin's own code:
 *
 *   the part      the whole picture; a rectangle (x, y, w, h in per cent); a square (x, y, size, the older form);
 *                 "trim" (the picture without its plain or see-through edges); "auto" (the left-most thing on
 *                 the picture: the mark of a logo that has its name beside it, found by the gap of plain colour
 *                 between them)
 *   the square    a part that is not square is put on a square with a margin, see-through ("transparent", the
 *                 picture's own transparency kept) or of a colour
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site icon maker.
 */
final class WPBun_AI_Builder_Mcp_Icon_Maker {

	const SIDE = 512;

	/**
	 * The icon as a GD picture, with the part used.
	 *
	 * @param string     $file     The picture's file.
	 * @param array|null $crop     mode (auto, trim) or x, y, w, h, or x, y, size; null for the whole picture.
	 * @param array|null $pad      colour (#rrggbb or transparent), margin (per cent); null when not asked.
	 * @param string[]   $warnings What to tell.
	 * @return array|WP_Error `image` (GD), `box` (x, y, w, h in pixels).
	 */
	public static function make( string $file, $crop, $pad, array &$warnings ) {
		if ( ! function_exists( 'imagecreatefromstring' ) ) {
			return self::bad( 'This server has no GD to make an icon. Upload a square picture of at least 512 pixels instead.' );
		}
		$source = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore -- A file of the media library; a broken one only says no.
		if ( false === $source ) {
			return self::bad( 'The picture could not be read.' );
		}
		imagepalettetotruecolor( $source );
		$box = self::box( $source, is_array( $crop ) ? $crop : array(), $warnings );
		if ( is_wp_error( $box ) ) {
			return $box;
		}
		$colour = (string) ( $pad['colour'] ?? 'transparent' );
		if ( 'transparent' !== $colour && 1 !== preg_match( '/^#[0-9a-fA-F]{6}$/', $colour ) ) {
			return self::bad( 'pad.colour is "transparent" or a colour like #ffffff.' );
		}
		$margin = null === $pad && $box['w'] === $box['h'] ? 0 : max( 0, min( 30, (int) ( $pad['margin'] ?? 10 ) ) );
		$room   = (int) round( self::SIDE * ( 100 - 2 * $margin ) / 100 );
		$scale  = min( $room / $box['w'], $room / $box['h'] );
		$w      = max( 1, (int) round( $box['w'] * $scale ) );
		$h      = max( 1, (int) round( $box['h'] * $scale ) );
		$canvas = imagecreatetruecolor( self::SIDE, self::SIDE );
		imagealphablending( $canvas, false );
		imagesavealpha( $canvas, true );
		$fill = 'transparent' === $colour ? imagecolorallocatealpha( $canvas, 0, 0, 0, 127 ) : imagecolorallocate( $canvas, (int) hexdec( substr( $colour, 1, 2 ) ), (int) hexdec( substr( $colour, 3, 2 ) ), (int) hexdec( substr( $colour, 5, 2 ) ) );
		imagefilledrectangle( $canvas, 0, 0, self::SIDE - 1, self::SIDE - 1, $fill );
		imagealphablending( $canvas, true );
		imagecopyresampled( $canvas, $source, (int) ( ( self::SIDE - $w ) / 2 ), (int) ( ( self::SIDE - $h ) / 2 ), $box['x'], $box['y'], $w, $h, $box['w'], $box['h'] );
		if ( $scale > 1.05 ) {
			$warnings[] = 'The part used is ' . $box['w'] . ' by ' . $box['h'] . ' pixels and was enlarged ' . round( $scale, 1 ) . ' times: it may look soft. A larger picture of the mark looks sharper.';
		}
		if ( min( $w, $h ) < 64 ) {
			$warnings[] = 'The part is thin on the square (' . $w . ' by ' . $h . ' pixels): a wide logo reads badly as an icon. crop "mode": "auto" takes only its mark.';
		}

		return array(
			'image' => $canvas,
			'box'   => $box,
		);
	}

	/**
	 * A refusal.
	 *
	 * @param string $message What to do.
	 */
	private static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_icon', $message . ' Nothing was changed.' );
	}

	/**
	 * The part of the picture to use, in pixels.
	 *
	 * @param GdImage|resource $img      The picture.
	 * @param array            $crop     What was asked.
	 * @param string[]         $warnings What to tell.
	 * @return array|WP_Error x, y, w, h.
	 */
	private static function box( $img, array $crop, array &$warnings ) {
		$width  = imagesx( $img );
		$height = imagesy( $img );
		$mode   = (string) ( $crop['mode'] ?? '' );
		if ( 'auto' === $mode || 'trim' === $mode ) {
			$box = self::found( $img, $width, $height, 'auto' === $mode, $warnings );
		} elseif ( isset( $crop['w'] ) || isset( $crop['h'] ) ) {
			$x   = (int) round( $width * self::per( $crop['x'] ?? 0 ) );
			$y   = (int) round( $height * self::per( $crop['y'] ?? 0 ) );
			$box = array(
				'x' => $x,
				'y' => $y,
				'w' => min( $width - $x, (int) round( $width * self::per( $crop['w'] ?? 100 ) ) ),
				'h' => min( $height - $y, (int) round( $height * self::per( $crop['h'] ?? 100 ) ) ),
			);
		} elseif ( array() !== $crop ) {
			$side = (int) round( min( $width, $height ) * self::per( $crop['size'] ?? 100 ) );
			$box  = array(
				'x' => (int) round( ( $width - $side ) * self::per( $crop['x'] ?? 0 ) ),
				'y' => (int) round( ( $height - $side ) * self::per( $crop['y'] ?? 50 ) ),
				'w' => $side,
				'h' => $side,
			);
		} else {
			$box = array( 'x' => 0, 'y' => 0, 'w' => $width, 'h' => $height );
		}
		if ( $box['w'] < 8 || $box['h'] < 8 ) {
			return self::bad( 'The part to use is too small (' . $box['w'] . ' by ' . $box['h'] . ' pixels). Give a larger crop.' );
		}

		return $box;
	}

	/**
	 * A share from per cent, 0 to 1.
	 *
	 * @param mixed $value Per cent.
	 */
	private static function per( $value ): float {
		return max( 0, min( 100, (float) $value ) ) / 100;
	}

	/**
	 * The part that is not background: all of it (trim), or its left-most thing (auto).
	 *
	 * @param GdImage|resource $img      The picture.
	 * @param int              $width    Its width.
	 * @param int              $height   Its height.
	 * @param bool             $first    True for the left-most thing only.
	 * @param string[]         $warnings What to tell.
	 * @return array|WP_Error
	 */
	private static function found( $img, int $width, int $height, bool $first, array &$warnings ) {
		$step = max( 1, (int) floor( max( $width, $height ) / 600 ) );
		$back = self::background( $img, $width, $height );
		$cols = array();
		$rows = array();
		for ( $x = 0; $x < $width; $x += $step ) {
			for ( $y = 0; $y < $height; $y += $step ) {
				if ( self::ink( imagecolorsforindex( $img, imagecolorat( $img, $x, $y ) ), $back ) ) {
					$cols[ $x ][] = $y;
				}
			}
		}
		if ( array() === $cols ) {
			return self::bad( 'The picture is one plain colour: there is nothing to make an icon of.' );
		}
		$xs  = array_keys( $cols );
		$end = end( $xs );
		if ( $first ) {
			// The mark ends where a gap of plain colour begins: 6% of the height (2% of the width at most, 3 pixels at least).
			$gap  = max( 3, (int) round( min( $width * 0.02, $height * 0.06 ) ) );
			$last = $xs[0];
			foreach ( $xs as $x ) {
				if ( $x - $last > $gap ) {
					break;
				}
				$last = $x;
			}
			if ( $last === $end ) {
				$warnings[] = 'No gap was found between a mark and the rest, so the whole logo was used. Give crop x, y, w, h to pick the part.';
			}
			$end = $last;
		}
		foreach ( $cols as $x => $ys ) {
			if ( $x <= $end ) {
				$rows = array_merge( $rows, array( min( $ys ), max( $ys ) ) );
			}
		}
		$x0 = $xs[0];
		$y0 = min( $rows );

		return array(
			'x' => $x0,
			'y' => $y0,
			'w' => min( $width - $x0, $end - $x0 + $step ),
			'h' => min( $height - $y0, max( $rows ) - $y0 + $step ),
		);
	}

	/**
	 * The background: the colour most found along the edges (a mark may touch one edge, the background has most).
	 *
	 * @param GdImage|resource $img    The picture.
	 * @param int              $width  Its width.
	 * @param int              $height Its height.
	 * @return array red, green, blue, alpha.
	 */
	private static function background( $img, int $width, int $height ): array {
		$seen = array();
		$px   = array();
		$step = max( 1, (int) floor( ( $width + $height ) / 400 ) );
		for ( $i = 0; $i < $width + $height; $i += $step ) {
			$points = $i < $width ? array( array( $i, 0 ), array( $i, $height - 1 ) ) : array( array( 0, $i - $width ), array( $width - 1, $i - $width ) );
			foreach ( $points as $point ) {
				$c   = imagecolorsforindex( $img, imagecolorat( $img, $point[0], $point[1] ) );
				$key = $c['alpha'] > 100 ? 'clear' : ( $c['red'] >> 4 ) . '-' . ( $c['green'] >> 4 ) . '-' . ( $c['blue'] >> 4 );
				$seen[ $key ] = ( $seen[ $key ] ?? 0 ) + 1;
				$px[ $key ]   = $c;
			}
		}
		arsort( $seen );

		return $px[ (string) array_key_first( $seen ) ];
	}

	/**
	 * Whether a pixel is part of something: not see-through, and not the colour of the corner.
	 *
	 * @param array $px   The pixel (red, green, blue, alpha 0 to 127).
	 * @param array $back The corner's pixel.
	 */
	private static function ink( array $px, array $back ): bool {
		if ( $px['alpha'] > 100 ) {
			return false;
		}
		if ( $back['alpha'] > 100 ) {
			return true;
		}

		return abs( $px['red'] - $back['red'] ) + abs( $px['green'] - $back['green'] ) + abs( $px['blue'] - $back['blue'] ) > 60;
	}
}
