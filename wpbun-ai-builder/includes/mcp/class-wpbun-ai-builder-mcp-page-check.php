<?php
/**
 * What check_page reads in a page as drawn on the server: the heading outline, the pictures, example text left
 * over, and in the CSS of custom sections the rules that make a page scroll sideways or text that cannot be read.
 * Pure PHP on strings, so it is checked without WordPress (tests/mcp-check-group.php).
 *
 * What it cannot see: the page in a browser. Whether it really scrolls sideways at 390 or 1440 pixels, and how a
 * design's own rules meet a custom section, needs a browser (the owner's eyes, or tests/browser/).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The checks of check_page.
 */
final class WPBun_AI_Builder_Mcp_Page_Check {

	/**
	 * Words that only example content carries.
	 */
	const LEFTOVERS = array( 'lorem ipsum', 'dolor sit amet', 'sampletown', 'sample text', 'sample page', 'example.com', 'your business name', 'your company', 'hello world', 'placeholder', '555-0100', 'john doe', 'jane doe' );

	/**
	 * The headings of the html in order, and what is wrong with their order.
	 *
	 * @param string $html The page as drawn.
	 * @return array `headings` [ "h2 Text" ], `problems` [ sentence ].
	 */
	public static function outline( string $html ): array {
		preg_match_all( '#<h([1-6])\b[^>]*>(.*?)</h\1>#is', $html, $found, PREG_SET_ORDER );
		$rows     = array();
		$problems = array();
		$last     = 0;
		$ones     = 0;
		foreach ( $found as $heading ) {
			$level = (int) $heading[1];
			$text  = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $heading[2] ), ENT_QUOTES, 'UTF-8' ) ) );
			$rows[] = 'h' . $level . ' ' . $text;
			$ones  += 1 === $level ? 1 : 0;
			if ( '' === $text ) {
				$problems[] = 'An h' . $level . ' heading has no words.';
			}
			if ( $last > 0 && $level > $last + 1 ) {
				$problems[] = 'The heading "' . $text . '" (h' . $level . ') follows an h' . $last . ': a level is skipped.';
			}
			$last = $level;
		}
		if ( 0 === $ones ) {
			$problems[] = 'The page has no h1 heading: the first section\'s headline should be one.';
		} elseif ( $ones > 1 ) {
			$problems[] = 'The page has ' . $ones . ' h1 headings: keep one, make the others h2.';
		}

		return array(
			'headings' => array_slice( $rows, 0, 80 ),
			'problems' => $problems,
		);
	}

	/**
	 * The pictures of the html: each with its attachment id when it has one, and what is wrong with it.
	 *
	 * @param string $html The page as drawn.
	 * @return array[] [ src, id, alt, srcset, sized, problems ]
	 */
	public static function images( string $html ): array {
		preg_match_all( '#<img\b[^>]*>#i', $html, $found );
		$out = array();
		foreach ( $found[0] as $tag ) {
			$src      = self::attribute( $tag, 'src' );
			$alt      = self::attribute( $tag, 'alt' );
			$problems = array();
			if ( null === $alt ) {
				$problems[] = 'no alt text';
			} elseif ( '' === trim( $alt ) && 'presentation' !== self::attribute( $tag, 'role' ) && 'true' !== self::attribute( $tag, 'aria-hidden' ) ) {
				$problems[] = 'empty alt text (fine only for a picture that says nothing)';
			}
			if ( null === self::attribute( $tag, 'width' ) || null === self::attribute( $tag, 'height' ) ) {
				$problems[] = 'no width and height, so the page jumps while it loads';
			}
			$out[] = array(
				'src'      => (string) $src,
				'id'       => 1 === preg_match( '#\bwp-image-(\d+)\b#', $tag, $id ) ? (int) $id[1] : 0,
				'alt'      => (string) $alt,
				'srcset'   => null !== self::attribute( $tag, 'srcset' ),
				'problems' => $problems,
			);
		}

		return $out;
	}

	/**
	 * Example text left over in the words of the page.
	 *
	 * @param string $html The page as drawn.
	 * @return string[] The phrases found.
	 */
	public static function leftovers( string $html ): array {
		$text  = strtolower( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
		$found = array();
		foreach ( self::LEFTOVERS as $phrase ) {
			if ( false !== strpos( $text, $phrase ) ) {
				$found[] = $phrase;
			}
		}

		return $found;
	}

	/**
	 * What in a custom section's CSS may make the page scroll sideways or leave text unreadable.
	 *
	 * @param string $css The section's CSS as stored (selectors start with .section).
	 * @return string[] Sentences.
	 */
	public static function css_risks( string $css ): array {
		$out = array();
		// Rules inside @media (min-width: …) are for wide windows only; take them out before looking for widths.
		$wide = (string) preg_replace( '#@media[^{]*min-width[^{]*\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}#i', '', $css );
		preg_match_all( '#([^{}@]+)\{([^{}]*)\}#', $wide, $rules, PREG_SET_ORDER );
		foreach ( $rules as $rule ) {
			$selector = trim( $rule[1] );
			$body     = strtolower( $rule[2] );
			if ( 1 === preg_match( '#(?:^|;)\s*(?:min-)?width\s*:\s*(\d{3,})px#', $body, $px ) && (int) $px[1] > 390 && false === strpos( $body, 'max-width' ) ) {
				$out[] = $selector . ' is ' . (int) $px[1] . ' px wide with no max-width: wider than a phone (390 px), so the page scrolls sideways there. Use max-width, or a width inside @media (min-width: …).';
			}
			if ( 1 === preg_match( '#(?:^|;)\s*(?:min-)?width\s*:\s*100vw#', $body ) ) {
				$out[] = $selector . ' is 100vw wide: with a scroll bar that is wider than the page, so it scrolls sideways. Use "align":"full" on the group, or width:100%.';
			}
		}
		preg_match_all( '#([^{}@]+)\{([^{}]*)\}#', $css, $all, PREG_SET_ORDER );
		foreach ( $all as $rule ) {
			$ink  = self::colour( $rule[2], '(?<![-\w])color' );
			$back = self::colour( $rule[2], 'background(?:-color)?' );
			if ( null === $ink || null === $back ) {
				continue;
			}
			$ratio = self::contrast( $ink, $back );
			if ( $ratio < 4.5 ) {
				$out[] = trim( $rule[1] ) . ': text ' . $ink . ' on ' . $back . ' has a contrast of ' . number_format( $ratio, 1 ) . ' to 1; text needs 4.5 (3 for large headings).';
			}
		}

		return $out;
	}

	/**
	 * A colour of a declaration as #rrggbb, or null when it is not a plain hex colour or white or black.
	 *
	 * @param string $body     The declarations of a rule.
	 * @param string $property A regex of the property.
	 * @return string|null
	 */
	private static function colour( string $body, string $property ) {
		if ( 1 !== preg_match( '#(?:^|;|\s)' . $property . '\s*:\s*(\#[0-9a-f]{3}(?:[0-9a-f]{3})?|white|black|\#fff\b|\#000\b)\s*(?:!important)?\s*(?:;|$)#i', $body, $found ) ) {
			return null;
		}
		$value = strtolower( $found[1] );
		$value = array(
			'white' => '#ffffff',
			'black' => '#000000',
		)[ $value ] ?? $value;
		if ( 4 === strlen( $value ) ) {
			$value = '#' . $value[1] . $value[1] . $value[2] . $value[2] . $value[3] . $value[3];
		}

		return $value;
	}

	/**
	 * The WCAG contrast ratio of two #rrggbb colours.
	 *
	 * @param string $one A colour.
	 * @param string $two Another.
	 * @return float
	 */
	public static function contrast( string $one, string $two ): float {
		$light = array( self::luminance( $one ), self::luminance( $two ) );
		rsort( $light );

		return ( $light[0] + 0.05 ) / ( $light[1] + 0.05 );
	}

	/**
	 * Relative luminance of #rrggbb.
	 *
	 * @param string $hex The colour.
	 * @return float
	 */
	private static function luminance( string $hex ): float {
		$out = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $n => $weight ) {
			$c    = hexdec( substr( $hex, 1 + 2 * $n, 2 ) ) / 255;
			$c    = $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
			$out += $weight * $c;
		}

		return $out;
	}

	/**
	 * The value of an attribute of a tag, or null when it has none.
	 *
	 * @param string $tag  The tag.
	 * @param string $name The attribute.
	 * @return string|null
	 */
	private static function attribute( string $tag, string $name ) {
		return 1 === preg_match( '#\s' . preg_quote( $name, '#' ) . '\s*=\s*("([^"]*)"|\'([^\']*)\')#i', $tag, $found ) ? html_entity_decode( $found[2] . ( $found[3] ?? '' ), ENT_QUOTES, 'UTF-8' ) : null;
	}
}
