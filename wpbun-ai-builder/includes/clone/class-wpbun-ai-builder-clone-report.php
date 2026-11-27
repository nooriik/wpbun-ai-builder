<?php
/**
 * Round 11, the site clone: what a build counted, for the owner and for a check afterwards. Per page: the blocks
 * of each kind, what was left out (a map or a video shown as a link, a drawing that was refused, a picture WPBun
 * did not have), the fonts that were replaced by a font of the design, and how many sections a model cleaned up.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The counts of a clone.
 */
final class WPBun_AI_Builder_Clone_Report {

	/**
	 * Add one page to the report.
	 *
	 * @param array  $report The report so far.
	 * @param string $path   The page's path.
	 * @param int    $id     The page.
	 * @param array  $got    The payload.
	 */
	public static function add( array $report, string $path, int $id, array $got ): array {
		$numbers = static function ( $list ): array {
			$out = array();
			foreach ( is_array( $list ) ? $list : array() as $name => $count ) {
				if ( is_string( $name ) && 1 === preg_match( '#^[a-z][a-z0-9_/-]{0,40}$#', $name ) && is_int( $count ) ) {
					$out[ $name ] = $count;
				}
			}

			return $out;
		};
		$mapped = array();
		foreach ( is_array( $got['mapped'] ?? null ) ? $got['mapped'] : array() as $from => $to ) {
			if ( is_string( $from ) && is_string( $to ) ) {
				$mapped[ sanitize_text_field( $from ) ] = sanitize_text_field( $to );
			}
		}
		$report['pages']          = is_array( $report['pages'] ?? null ) ? $report['pages'] : array();
		$report['pages'][ $path ] = array(
			'id'       => $id,
			'counts'   => $numbers( $got['counts'] ?? null ),
			'left'     => $numbers( $got['left'] ?? null ),
			'polished' => (int) ( $got['polished'] ?? 0 ),
			// Seconds: fetching and preparing the page, drawing it in the browser, measuring it at each width, the whole
			// capture, converting it, fetching its files, writing it.
			'time'     => array_map( 'floatval', array_intersect_key( is_array( $got['time'] ?? null ) ? $got['time'] : array(), array_flip( array( 'fetch', 'load', 'wide', 'tablet', 'phone', 'capture', 'convert', 'import', 'write' ) ) ) ),
		);
		$report['mapped']         = array_merge( is_array( $report['mapped'] ?? null ) ? $report['mapped'] : array(), $mapped );

		return $report;
	}
}
