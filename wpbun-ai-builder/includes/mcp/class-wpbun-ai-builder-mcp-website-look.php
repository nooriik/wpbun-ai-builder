<?php
/**
 * Connect Claude: the look of another website as far as its stylesheets say it without a browser, for read_website:
 * which colours, font families and corner sizes its rules name most often. It is a count over the text of the
 * styles, not a measurement of what a visitor sees; the answer says so. The stylesheets are fetched through the
 * same guarded fetch as the page, three at most.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads colours, fonts and corners out of a page's styles.
 */
final class WPBun_AI_Builder_Mcp_Website_Look {

	const SHEETS      = 3;
	const SHEET_BYTES = 600000;

	const GENERIC = array( 'inherit', 'initial', 'unset', 'sans-serif', 'serif', 'monospace', 'system-ui', 'ui-sans-serif', 'ui-serif', 'ui-monospace', 'cursive', '-apple-system', 'blinkmacsystemfont', 'segoe ui', 'arial', 'helvetica', 'helvetica neue', 'roboto', 'apple color emoji', 'segoe ui emoji', 'segoe ui symbol', 'noto color emoji', 'dashicons', 'var' );

	/**
	 * The look of a page.
	 *
	 * @param string $html The page as it came.
	 * @param string $base Its address.
	 * @return array `colours`, `fonts`, `corners`, `named` (custom properties with a telling name), `note`.
	 */
	public static function of( string $html, string $base ): array {
		$css = '';
		if ( preg_match_all( '#<style\b[^>]*>(.*?)</style\s*>#is', $html, $found ) ) {
			$css = substr( implode( "\n", $found[1] ), 0, self::SHEET_BYTES );
		}
		$asked = 0;
		if ( preg_match_all( '#<link\b[^>]*>#i', $html, $links ) ) {
			foreach ( $links[0] as $link ) {
				if ( $asked >= self::SHEETS || 1 !== preg_match( '#rel=["\']?[^"\'>]*stylesheet#i', $link ) || 1 !== preg_match( '#href=["\']([^"\']+)["\']#i', $link, $href ) ) {
					continue;
				}
				$url = WPBun_AI_Builder_Clone_Fetch::join( $base, html_entity_decode( $href[1], ENT_QUOTES ) );
				// Only the website's own stylesheets: not a font service, not a plugin's CDN.
				if ( '' === $url || strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) !== strtolower( (string) wp_parse_url( $base, PHP_URL_HOST ) ) ) {
					continue;
				}
				++$asked;
				$got  = WPBun_AI_Builder_Clone_Fetch::get( $url, self::SHEET_BYTES, 8 );
				$css .= is_wp_error( $got ) ? '' : "\n" . $got['body'];
			}
		}

		return array(
			'colours' => self::colours( $css ),
			'fonts'   => self::fonts( $css ),
			'corners' => self::top( $css, '/border-radius\s*:\s*(\d{1,3})px/i', 4, 'px' ),
			'named'   => (object) self::named( $css ),
			'note'    => 'Counted in the text of the stylesheets, most used first. It is a hint at the look, not what a visitor sees: check it against the page or ask the owner.',
		);
	}

	/**
	 * The values a pattern finds, most frequent first.
	 *
	 * @param string $css    The styles.
	 * @param string $regex  A pattern with one group.
	 * @param int    $most   How many to answer.
	 * @param string $suffix Added to each value.
	 * @return string[]
	 */
	private static function top( string $css, string $regex, int $most, string $suffix = '' ): array {
		$count = array();
		if ( preg_match_all( $regex, $css, $found ) ) {
			foreach ( $found[1] as $value ) {
				$value           = strtolower( trim( $value ) );
				$count[ $value ] = ( $count[ $value ] ?? 0 ) + 1;
			}
		}
		arsort( $count );
		$out = array();
		foreach ( array_slice( array_keys( $count ), 0, $most ) as $value ) {
			$out[] = $value . $suffix;
		}

		return $out;
	}

	/**
	 * The colours named most often, as #rrggbb, without plain black, white and greys.
	 *
	 * @param string $css The styles.
	 * @return array[] `colour`, `times`.
	 */
	private static function colours( string $css ): array {
		$count = array();
		if ( preg_match_all( '/#([0-9a-f]{6}|[0-9a-f]{3})\b/i', $css, $found ) ) {
			foreach ( $found[1] as $hex ) {
				$hex = strtolower( $hex );
				$hex = 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;
				$rgb = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
				if ( max( $rgb ) - min( $rgb ) < 18 ) {
					continue;
				}
				$count[ '#' . $hex ] = ( $count[ '#' . $hex ] ?? 0 ) + 1;
			}
		}
		arsort( $count );
		$out = array();
		foreach ( array_slice( $count, 0, 8, true ) as $colour => $times ) {
			$out[] = array(
				'colour' => (string) $colour,
				'times'  => $times,
			);
		}

		return $out;
	}

	/**
	 * The font families named most often, without the system's own.
	 *
	 * @param string $css The styles.
	 * @return string[]
	 */
	private static function fonts( string $css ): array {
		$count = array();
		if ( preg_match_all( '/font-family\s*:\s*([^;}{]{2,200})/i', $css, $found ) ) {
			foreach ( $found[1] as $list ) {
				$first = strtolower( trim( (string) strtok( $list, ',' ), " \t\n\r\"'" ) );
				if ( '' === $first || in_array( $first, self::GENERIC, true ) || 0 === strpos( $first, 'var(' ) || 1 !== preg_match( '/^[a-z0-9 _-]{2,40}$/', $first ) ) {
					continue;
				}
				$count[ $first ] = ( $count[ $first ] ?? 0 ) + 1;
			}
		}
		arsort( $count );

		return array_slice( array_keys( $count ), 0, 4 );
	}

	/**
	 * Custom properties whose name says what they are for ("--primary", "--brand-color") and whose value is a colour.
	 *
	 * @param string $css The styles.
	 * @return array Name => colour, ten at most.
	 */
	private static function named( string $css ): array {
		$out = array();
		if ( preg_match_all( '/(--[a-z0-9-]*(?:primary|secondary|brand|accent|main|theme)[a-z0-9-]*)\s*:\s*(#[0-9a-f]{3,6})\b/i', $css, $found, PREG_SET_ORDER ) ) {
			foreach ( $found as $one ) {
				$name = strtolower( substr( $one[1], 0, 60 ) );
				if ( ! isset( $out[ $name ] ) && count( $out ) < 10 ) {
					$out[ $name ] = strtolower( $one[2] );
				}
			}
		}

		return $out;
	}
}
