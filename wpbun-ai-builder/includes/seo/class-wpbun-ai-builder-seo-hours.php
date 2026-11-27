<?php
/**
 * Opening hours as people write them ("Mon–Fri 8am–5pm, Sat 9–1, Sun closed", "24/7") turned into the form the
 * structured data reads ("Monday to Friday 08:00 to 17:00; Saturday 09:00 to 13:00"). Every part of the text must
 * be understood: a text with anything left over gives '' and is refused, so nothing is guessed. Pure PHP.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hours in the plugin's form.
 */
final class WPBun_AI_Builder_Seo_Hours {

	/**
	 * The days, in order, by the first three letters.
	 */
	const DAYS = array(
		'mon' => 'Monday',
		'tue' => 'Tuesday',
		'wed' => 'Wednesday',
		'thu' => 'Thursday',
		'fri' => 'Friday',
		'sat' => 'Saturday',
		'sun' => 'Sunday',
	);

	/**
	 * A day as people write it.
	 */
	const DAY = '(?:mon(?:day)?|tue(?:s|sday)?|wed(?:nesday)?|thu(?:r|rs|rsday)?|fri(?:day)?|sat(?:urday)?|sun(?:day)?)\.?';

	/**
	 * A time as people write it: 8, 8am, 8:30 a.m., 17:00, noon, midnight.
	 */
	const TIME = '(?:noon|midday|midnight|\d{1,2}(?:[:.]\d{2})?\s*(?:[ap]\.?m\.?)?)';

	/**
	 * The text in the plugin's form, or '' when a part of it is not understood.
	 *
	 * @param string $text The hours as given.
	 */
	public static function normal( string $text ): string {
		$text = strtolower( trim( str_replace( array( "\u{2013}", "\u{2014}", "\u{2012}" ), '-', $text ) ) );
		$text = (string) preg_replace( array( '/\bweekdays\b/', '/\bweekends?\b/', '/\b(?:daily|every\s*day|7\s*days(?:\s*a\s*week)?)\b/' ), array( 'mon-fri', 'sat-sun', 'mon-sun' ), $text );
		if ( 1 === preg_match( '/^(?:open\s+)?(?:24\s*\/\s*7|24\s*hours(?:\s*a\s*day)?(?:,?\s*7\s*days(?:\s*a\s*week)?)?)$/', $text ) ) {
			return 'Open 24 hours';
		}
		$dash  = '\s*(?:-|to|through|thru|until|till)\s*';
		$days  = self::DAY . '(?:' . $dash . self::DAY . '|(?:\s*(?:,|&|and|\/)\s*' . self::DAY . ')+)?';
		$entry = '/(' . $days . ')\s*:?\s*(?:(closed)|(' . self::TIME . ')' . $dash . '(' . self::TIME . '))/';
		if ( ! preg_match_all( $entry, $text, $found, PREG_SET_ORDER ) ) {
			return '';
		}
		$rest = (string) preg_replace( $entry, '', $text );
		if ( '' !== trim( $rest, " \t\n,;|." ) ) {
			return '';
		}
		$out = array();
		foreach ( $found as $one ) {
			if ( '' !== ( $one[2] ?? '' ) ) {
				continue;
			}
			$times = self::times( $one[3], $one[4] );
			if ( null === $times ) {
				return '';
			}
			foreach ( self::spans( $one[1], $dash ) as $span ) {
				$out[] = $span . ' ' . $times[0] . ' to ' . $times[1];
			}
		}

		return implode( '; ', $out );
	}

	/**
	 * The days of an entry as "Monday" or "Monday to Friday", one string per run of days.
	 *
	 * @param string $days The days as written.
	 * @param string $dash The pattern of a range.
	 * @return string[]
	 */
	private static function spans( string $days, string $dash ): array {
		$names = array_keys( self::DAYS );
		if ( 1 === preg_match( '/^(' . self::DAY . ')' . $dash . '(' . self::DAY . ')$/', $days, $range ) ) {
			$from = array_search( substr( $range[1], 0, 3 ), $names, true );
			$to   = array_search( substr( $range[2], 0, 3 ), $names, true );
			if ( false !== $from && false !== $to && $to > $from ) {
				return array( self::DAYS[ $names[ $from ] ] . ' to ' . self::DAYS[ $names[ $to ] ] );
			}
			// A week that runs over Sunday (Sat - Mon) is written as single days.
			$list = false === $from || false === $to ? array() : array_merge( array_slice( $names, $from ), array_slice( $names, 0, $to + 1 ) );
		} else {
			preg_match_all( '/' . self::DAY . '/', $days, $each );
			$list = array_map(
				static function ( string $day ): string {
					return substr( $day, 0, 3 );
				},
				$each[0]
			);
		}

		return array_values(
			array_map(
				static function ( string $day ): string {
					return self::DAYS[ $day ];
				},
				array_unique( $list )
			)
		);
	}

	/**
	 * Opening and closing as HH:MM. A time without am or pm takes the other's when that keeps the opening first;
	 * "9-5" is 09:00 to 17:00. Null when a time is not one.
	 *
	 * @param string $opens  As written.
	 * @param string $closes As written.
	 * @return string[]|null
	 */
	private static function times( string $opens, string $closes ) {
		$a = self::time( $opens );
		$b = self::time( $closes );
		if ( null === $a || null === $b ) {
			return null;
		}
		if ( null === $a[1] && 'pm' === $b[1] && $a[0] < 12 && $a[0] + 12 < $b[0] ) {
			$a[0] += 12;
		}
		if ( null === $b[1] && $b[0] < 12 && $b[0] * 60 + $b[2] <= $a[0] * 60 + $a[2] ) {
			$b[0] += 12;
		}
		if ( 24 === $a[0] ) {
			$a = array( 0, null, $a[2] );
		}
		if ( 24 === $b[0] ) {
			$b = array( 23, null, 59 );
		}

		return array( sprintf( '%02d:%02d', $a[0], $a[2] ), sprintf( '%02d:%02d', $b[0], $b[2] ) );
	}

	/**
	 * One time: hour (0–24), am/pm or null, minutes. Null when it is not a time.
	 *
	 * @param string $time As written.
	 * @return array|null
	 */
	private static function time( string $time ) {
		$time = str_replace( array( '.', ' ' ), array( ':', '' ), trim( $time ) );
		$time = str_replace( array( 'a:m:', 'p:m:', 'a:m', 'p:m' ), array( 'am', 'pm', 'am', 'pm' ), $time );
		if ( in_array( $time, array( 'noon', 'midday' ), true ) ) {
			return array( 12, 'pm', 0 );
		}
		if ( 'midnight' === $time ) {
			return array( 24, null, 0 );
		}
		if ( 1 !== preg_match( '/^(\d{1,2})(?::(\d{2}))?(am|pm)?:?$/', $time, $part ) ) {
			return null;
		}
		$hour   = (int) $part[1];
		$minute = (int) ( '' === ( $part[2] ?? '' ) ? 0 : $part[2] );
		$half   = '' === ( $part[3] ?? '' ) ? null : $part[3];
		if ( $minute > 59 || $hour > 24 || ( null !== $half && ( $hour < 1 || $hour > 12 ) ) ) {
			return null;
		}
		if ( null !== $half ) {
			$hour = 'am' === $half ? ( 12 === $hour ? 0 : $hour ) : ( 12 === $hour ? 12 : $hour + 12 );
		}

		return array( $hour, $half, $minute );
	}
}
