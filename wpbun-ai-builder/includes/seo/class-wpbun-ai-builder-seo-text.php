<?php
/**
 * The plain-text work of the SEO tools: cutting a text on a word boundary, estimating how wide a title is in a
 * search result, and comparing two pages' words. Reading headings, pictures and links out of a page's HTML is in
 * WPBun_AI_Builder_Seo_Text_Outline; what is not about SEO at all (length, lower case, plain words) is in
 * WPBun_AI_Builder_Text.
 *
 * Pure PHP: no WordPress function is called here, so every method is checked without a WordPress
 * (wordpress/tests/seo.php).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text helpers for SEO.
 */
final class WPBun_AI_Builder_Seo_Text {

	/**
	 * What a search result shows before it cuts: characters and pixels, desktop.
	 */
	const TITLE_CHARS = 60;

	const TITLE_PIXELS = 580;

	const DESCRIPTION_CHARS = 155;

	const DESCRIPTION_MIN = 70;

	const DESCRIPTION_PIXELS = 920;

	const DESCRIPTION_PIXELS_PHONE = 680;

	/**
	 * Length in characters, not bytes.
	 *
	 * @param string $text The text.
	 */
	public static function length( string $text ): int {
		return WPBun_AI_Builder_Text::length( $text );
	}

	/**
	 * Part of a text, in characters.
	 *
	 * @param string $text  The text.
	 * @param int    $start Where to start.
	 * @param int    $count How many characters.
	 */
	public static function part( string $text, int $start, int $count ): string {
		return function_exists( 'mb_substr' ) ? (string) mb_substr( $text, $start, $count, 'UTF-8' ) : (string) substr( $text, $start, $count );
	}

	/**
	 * Lower case, also for letters outside ASCII.
	 *
	 * @param string $text The text.
	 */
	public static function lower( string $text ): string {
		return WPBun_AI_Builder_Text::lower( $text );
	}

	/**
	 * HTML as one line of plain words: tags out, entities decoded, white space folded.
	 *
	 * @param string $html The HTML.
	 */
	public static function plain( string $html ): string {
		return WPBun_AI_Builder_Text::plain( $html );
	}

	/**
	 * A text cut to at most $max characters at the end of a word, with an ellipsis when something was left out.
	 * A text that fits comes back as it is.
	 *
	 * @param string $text     The text (plain).
	 * @param int    $max      The most characters, the ellipsis included.
	 * @param string $ellipsis What marks the cut ('' for none).
	 */
	public static function trim_words( string $text, int $max, string $ellipsis = '…' ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		if ( $max < 1 || self::length( $text ) <= $max ) {
			return $text;
		}
		$room = max( 1, $max - self::length( $ellipsis ) );
		$cut  = self::part( $text, 0, $room + 1 );
		$at   = function_exists( 'mb_strrpos' ) ? mb_strrpos( $cut, ' ', 0, 'UTF-8' ) : strrpos( $cut, ' ' );
		// One long word: cut inside it rather than return nothing.
		$cut = false === $at || $at < 1 ? self::part( $text, 0, $room ) : self::part( $cut, 0, (int) $at );

		return rtrim( $cut, " \t,;:.-–—|" ) . $ellipsis;
	}

	/**
	 * About how wide a text is, in pixels, in the font a search result uses (Arial). An estimate from the width of
	 * each kind of character: good to a few percent, which is enough to say "this will be cut".
	 *
	 * @param string $text The text.
	 * @param float  $size The font size in pixels: 20 for a title, 14 for a description.
	 */
	public static function pixels( string $text, float $size = 20.0 ): int {
		$units = 0.0;
		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		foreach ( is_array( $chars ) ? $chars : array() as $char ) {
			if ( ' ' === $char ) {
				$units += 0.278;
			} elseif ( false !== strpos( "iIl.,:;'|!j", $char ) ) {
				$units += 0.25;
			} elseif ( false !== strpos( 'ftr()[]-/"*', $char ) ) {
				$units += 0.333;
			} elseif ( false !== strpos( 'mwMW@%', $char ) ) {
				$units += 0.86;
			} elseif ( 1 === preg_match( '/^[A-Z&]$/', $char ) ) {
				$units += 0.69;
			} elseif ( 1 === preg_match( '/^[\x{2E80}-\x{9FFF}\x{AC00}-\x{D7AF}\x{FF00}-\x{FFEF}]$/u', $char ) ) {
				$units += 1.0;
			} else {
				$units += 0.556;
			}
		}

		return (int) round( $units * $size );
	}

	/**
	 * A text cut to a pixel width on a word boundary, as a search result would show it.
	 *
	 * @param string $text   The text.
	 * @param int    $pixels The room.
	 * @param float  $size   The font size.
	 */
	public static function fit( string $text, int $pixels, float $size = 20.0 ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		if ( self::pixels( $text, $size ) <= $pixels ) {
			return $text;
		}
		$words = explode( ' ', $text );
		$out   = '';
		foreach ( $words as $word ) {
			$next = '' === $out ? $word : $out . ' ' . $word;
			if ( self::pixels( $next . ' …', $size ) > $pixels ) {
				break;
			}
			$out = $next;
		}
		if ( '' === $out ) {
			$out = $words[0];
			while ( self::length( $out ) > 1 && self::pixels( $out . '…', $size ) > $pixels ) {
				$out = self::part( $out, 0, self::length( $out ) - 1 );
			}

			return $out . '…';
		}

		return rtrim( $out, ' ,;:.-–—|' ) . ' …';
	}

	/**
	 * The value of one attribute of a tag, decoded, or null.
	 *
	 * @param string $tag  The tag, `<img ...>`.
	 * @param string $name The attribute.
	 * @return string|null
	 */
	public static function attribute( string $tag, string $name ) {
		return WPBun_AI_Builder_Seo_Text_Outline::attribute( $tag, $name );
	}

	/**
	 * The classes the designs of this site give a role in their design.json (`roles`), or none when the designs are
	 * not loaded.
	 *
	 * @param string $role link_row, old_crumbs or questions.
	 * @return string[]
	 */
	public static function role( string $role ): array {
		return WPBun_AI_Builder_Seo_Text_Outline::role( $role );
	}

	/**
	 * The first paragraph of some HTML that says something: at least 40 characters, and not a line of links or a small
	 * label above a heading.
	 *
	 * @param string $html HTML, or block markup.
	 */
	public static function first_paragraph( string $html ): string {
		return WPBun_AI_Builder_Seo_Text_Outline::first_paragraph( $html );
	}

	/**
	 * What a page's HTML holds, for the check: headings in order, pictures, links, the first paragraph, the words.
	 *
	 * @param string $html The rendered content of the page.
	 * @return array `headings` [{level, text}], `images` [{src, alt, has_alt, width, height, id, hidden}],
	 *               `links` [{href, text}], `first` (first paragraph of some length), `text`, `words`.
	 */
	public static function outline( string $html ): array {
		return WPBun_AI_Builder_Seo_Text_Outline::outline( $html );
	}

	/**
	 * The words of a text for comparing: lower case, no punctuation.
	 *
	 * @param string $text The text.
	 * @return string[]
	 */
	public static function words( string $text ): array {
		$text  = self::lower( $text );
		$text  = (string) preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $text );
		$words = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );

		return is_array( $words ) ? $words : array();
	}

	/**
	 * A text as a set of runs of words ("shingles"), each as a short hash, for telling how much two pages share.
	 *
	 * @param string $text The text.
	 * @param int    $run  Words in a run.
	 * @return array hash => true.
	 */
	public static function shingles( string $text, int $run = 4 ): array {
		$words = self::words( $text );
		$out   = array();
		$count = count( $words );
		if ( $count < $run ) {
			return $count > 0 ? array( substr( md5( implode( ' ', $words ) ), 0, 10 ) => true ) : array();
		}
		for ( $i = 0; $i <= $count - $run; $i++ ) {
			$out[ substr( md5( implode( ' ', array_slice( $words, $i, $run ) ) ), 0, 10 ) ] = true;
		}

		return $out;
	}

	/**
	 * How much two sets of shingles share: 0 (nothing) to 1 (the same words in the same order).
	 *
	 * @param array $a One set.
	 * @param array $b Another.
	 */
	public static function similarity( array $a, array $b ): float {
		if ( array() === $a || array() === $b ) {
			return 0.0;
		}
		$both = count( array_intersect_key( $a, $b ) );

		return $both / max( 1, count( $a ) + count( $b ) - $both );
	}

	/**
	 * A title or description folded for "is this the same as that one": lower case, one space, no punctuation.
	 *
	 * @param string $text The text.
	 */
	public static function fold( string $text ): string {
		return implode( ' ', self::words( $text ) );
	}

	/**
	 * Whether a text holds a phrase, whole words, any case. A phrase's words may be joined by hyphens in the text
	 * (an address: `panel-upgrades`).
	 *
	 * @param string $text   The text.
	 * @param string $phrase The phrase.
	 */
	public static function holds( string $text, string $phrase ): bool {
		$phrase = self::fold( $phrase );

		return '' !== $phrase && false !== strpos( ' ' . self::fold( $text ) . ' ', ' ' . $phrase . ' ' );
	}

	/**
	 * A search-engine verification code as a plain token, or '' when it is not one. A whole meta tag pasted from
	 * the search engine's page is accepted: its content value is taken.
	 *
	 * @param mixed $value What was typed.
	 */
	public static function token( $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( false !== stripos( $value, '<meta' ) ) {
			$inner = self::attribute( $value, 'content' );
			$value = null === $inner ? '' : trim( $inner );
		}

		return 1 === preg_match( '/^[A-Za-z0-9_-]{8,100}$/', $value ) ? $value : '';
	}

	/**
	 * Opening hours as the builder writes them ("Open 24 hours", "Monday to Friday 08:00 to 17:00; Saturday 09:00
	 * to 13:00") as rows for structured data. A text in another form gives no rows: nothing is guessed.
	 *
	 * @param string $text The hours.
	 * @return array[] Each: `days` (English day names), `opens`, `closes` (HH:MM).
	 */
	public static function hours( string $text ): array {
		$week = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
		$rows = array();
		foreach ( preg_split( '/\s*[;\n]\s*/', trim( $text ) ) as $piece ) {
			$piece = trim( (string) $piece, " \t." );
			if ( '' === $piece ) {
				continue;
			}
			if ( 1 === preg_match( '/^open 24 hours$/i', $piece ) ) {
				$rows[] = array(
					'days'   => $week,
					'opens'  => '00:00',
					'closes' => '23:59',
				);
				continue;
			}
			if ( 1 !== preg_match( '/^([A-Za-z]+)(?:\s+to\s+([A-Za-z]+))?\s+(\d{1,2}:\d{2})\s+to\s+(\d{1,2}:\d{2})$/i', $piece, $found ) ) {
				return array();
			}
			$from = array_search( ucfirst( strtolower( $found[1] ) ), $week, true );
			$to   = '' === $found[2] ? $from : array_search( ucfirst( strtolower( $found[2] ) ), $week, true );
			if ( false === $from || false === $to || $to < $from ) {
				return array();
			}
			$rows[] = array(
				'days'   => array_slice( $week, (int) $from, (int) $to - (int) $from + 1 ),
				'opens'  => str_pad( $found[3], 5, '0', STR_PAD_LEFT ),
				'closes' => str_pad( $found[4], 5, '0', STR_PAD_LEFT ),
			);
		}

		return $rows;
	}
}
