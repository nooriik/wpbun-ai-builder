<?php
/**
 * Round 11, the site clone: what this site keeps about its clone (one option). The pages WPBun planned to copy and
 * what is left out, the switch for new words, where each imported file is, the fonts it hosts, the stylesheets of
 * the cloned header and footer, and what the build counted. Nothing of it is read from the request.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The state of a clone.
 */
final class WPBun_AI_Builder_Clone_State {

	const OPTION = WPBun_AI_Builder_Options::SITE_CLONE;

	const KINDS = array( 'home', 'main', 'service', 'region', 'town', 'other' );

	/** The most pages of one clone (WPBun's own limit is the same). */
	const PAGES = 110;

	/**
	 * @return array The kept state, or an empty array.
	 */
	public static function get(): array {
		$kept = get_option( self::OPTION, array() );

		return is_array( $kept ) ? $kept : array();
	}

	/**
	 * Keep some values and leave the rest.
	 *
	 * @param array $values What changes.
	 */
	public static function set( array $values ): array {
		$state = array_merge( self::get(), $values );
		update_option( self::OPTION, $state, true );

		return $state;
	}

	public static function forget(): void {
		delete_option( self::OPTION );
	}

	/**
	 * What WPBun said about a clone of the link (`clone` in the answer of `mode: website`), with nothing in it but
	 * what the wizard and the build read.
	 *
	 * @param mixed $plan What WPBun answered.
	 * @return array ready, polish, note, pages (path, kind, title), left (towns, posts, other).
	 */
	public static function plan( $plan ): array {
		$plan  = is_array( $plan ) ? $plan : array();
		$pages = array();
		$seen  = array();
		foreach ( array_slice( is_array( $plan['pages'] ?? null ) ? array_values( $plan['pages'] ) : array(), 0, self::PAGES ) as $page ) {
			$path = is_array( $page ) && is_string( $page['path'] ?? null ) ? $page['path'] : null;
			if ( null === $path || isset( $seen[ $path ] ) || ( '' !== $path && 1 !== preg_match( '#^[a-z0-9][a-z0-9/_-]{0,190}$#', $path ) ) ) {
				continue;
			}
			$seen[ $path ] = true;
			$title         = WPBun_AI_Builder_Clone_Pages::line( $page['title'] ?? '', 60 );
			$pages[]       = array(
				'path'  => $path,
				'kind'  => in_array( $page['kind'] ?? '', self::KINDS, true ) ? $page['kind'] : 'other',
				'title' => '' !== $title ? $title : ( '' === $path ? 'Home' : ucwords( str_replace( array( '-', '_' ), ' ', basename( $path ) ) ) ),
				'menu'  => ! empty( $page['menu'] ),
			);
		}
		$left = array();
		foreach ( array( 'towns', 'posts', 'other' ) as $kind ) {
			$left[ $kind ] = max( 0, min( 100000, (int) ( $plan['left'][ $kind ] ?? 0 ) ) );
		}

		return array(
			'ready'  => ! empty( $plan['ready'] ) && isset( $seen[''] ),
			'polish' => ! empty( $plan['polish'] ),
			'note'   => WPBun_AI_Builder_Clone_Pages::line( $plan['note'] ?? '', 200 ),
			'pages'  => $pages,
			'left'   => $left,
		);
	}

	/**
	 * What the wizard shows of a plan: whether a close copy can be made, how many pages of each kind, what is left.
	 *
	 * @param array $kept The stored website (WPBun_AI_Builder_Website_Store::stored()).
	 */
	public static function for_wizard( array $kept ): array {
		$plan   = self::plan( $kept['clone'] ?? null );
		$counts = array_fill_keys( self::KINDS, 0 );
		foreach ( $plan['pages'] as $page ) {
			++$counts[ $page['kind'] ];
		}

		return array(
			'clone' => array(
				'ready'  => $plan['ready'],
				'polish' => $plan['polish'],
				'note'   => $plan['note'],
				'pages'  => count( $plan['pages'] ),
				'counts' => $counts,
				'left'   => $plan['left'],
				// Round 11: each page with whether it is chosen and done, for the list of pages to copy.
				'queue'  => WPBun_AI_Builder_Clone_Queue::state(),
			),
		);
	}
}
