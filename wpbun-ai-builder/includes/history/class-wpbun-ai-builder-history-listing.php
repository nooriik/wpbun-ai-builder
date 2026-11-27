<?php
/**
 * The history of one page, as the screen shows it: which versions belong to the page, which sides of a thing a
 * restore from that page puts back, and what was changed outside the screen since the newest version.
 *
 * Something changed outside this screen (block editor, Site Editor, settings) is noticed by its md5: the list says
 * so, and it is recorded as a version of its own ("Edited outside this screen") before the next version that touches
 * the same thing and before a restore (WPBun_AI_Builder_History_Recorder), so a restore never replaces work that is
 * in no version.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The list of versions of a page.
 */
final class WPBun_AI_Builder_History_Listing {

	/**
	 * Whether a thing belongs to the whole site (header, footer, menu, styles, settings), not to one page.
	 *
	 * @param string $key  The thing.
	 * @param array  $pair Its `before` and `after` in a version.
	 */
	private static function site_wide( string $key, array $pair ): bool {
		if ( 0 === strpos( $key, 'seo:' ) ) {
			// The SEO fields of one page belong to that page.
			return false;
		}
		if ( 0 !== strpos( $key, 'post:' ) ) {
			return true;
		}
		$type = (string) ( $pair['after']['type'] ?? $pair['before']['type'] ?? '' );

		return in_array( $type, WPBun_AI_Builder_History_State::SITE_TYPES, true );
	}

	/**
	 * Whether a version belongs in the history of one page: it touched the page, something site-wide, or which
	 * pages exist or are live, or it was made from that page.
	 *
	 * @param array $version The version.
	 * @param int   $post    The page.
	 */
	public static function visible( array $version, int $post ): bool {
		if ( (int) ( $version['origin'] ?? 0 ) === $post ) {
			return true;
		}
		foreach ( $version['things'] as $key => $pair ) {
			if ( 'post:' . $post === $key || 'seo:' . $post === $key || self::site_wide( $key, $pair ) || WPBun_AI_Builder_History_State::differs( $pair['before'], $pair['after'], 'status' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Which sides of a thing a restore from one page puts back: everything of the page itself and of the menu and
	 * styles, the content of header, footer and settings, and of another page only whether it exists and is live.
	 *
	 * @param string $key  The thing.
	 * @param array  $pair Its `before` and `after` in a version.
	 * @param int    $post The page.
	 * @return string[]
	 */
	public static function scope( string $key, array $pair, int $post ): array {
		if ( 0 === strpos( $key, 'seo:' ) ) {
			// A restore from one page puts back that page's SEO fields, never another page's.
			return 'seo:' . $post === $key ? array( 'content' ) : array();
		}
		if ( 0 !== strpos( $key, 'post:' ) ) {
			return array( 'content' );
		}

		return 'post:' . $post === $key || self::site_wide( $key, $pair ) ? array( 'status', 'content' ) : array( 'status' );
	}

	/**
	 * What was changed outside this screen since the newest version, among the things the history of a page shows.
	 *
	 * @param int  $post The page.
	 * @param bool $keep True to get restorable states.
	 * @return array key => before (what the last version left), after (now).
	 */
	public static function drift( int $post, bool $keep ): array {
		$seen = array();
		$out  = array();
		foreach ( WPBun_AI_Builder_History_Store::all() as $version ) {
			foreach ( $version['things'] as $key => $pair ) {
				if ( isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ] = true;
				if ( ! in_array( 'content', self::scope( $key, $pair, $post ), true ) ) {
					continue;
				}
				$now = WPBun_AI_Builder_History_State::state( $key, false );
				if ( WPBun_AI_Builder_History_State::differs( $pair['after'], $now, 'content' ) ) {
					$out[ $key ] = array(
						'before' => $pair['after'],
						'after'  => $keep ? WPBun_AI_Builder_History_State::state( $key ) : $now,
					);
				}
			}
		}

		return $out;
	}

	/**
	 * The history of one page, for the screen.
	 *
	 * @param int $post The page.
	 * @return array `versions` (newest first), `edited_elsewhere` (names).
	 */
	public static function listing( int $post ): array {
		WPBun_AI_Builder_History_Memory::now()->memo = array();
		$drift   = self::drift( $post, false );
		$outside = array();
		foreach ( $drift as $key => $pair ) {
			$name = WPBun_AI_Builder_History_Labels::label( $key, $pair['after'] );
			if ( '' !== $name ) {
				$outside[] = $name;
			}
		}
		$versions = array();
		foreach ( WPBun_AI_Builder_History_Store::all() as $version ) {
			if ( self::visible( $version, $post ) ) {
				$versions[] = self::row( $version, $post, array() === $versions, array() !== $drift );
			}
		}

		WPBun_AI_Builder_History_Memory::now()->memo = null;

		return array(
			'versions'         => $versions,
			'edited_elsewhere' => array_values( array_unique( $outside ) ),
		);
	}

	/**
	 * One version as the screen lists it.
	 *
	 * @param array $version The version.
	 * @param int   $post    The page the history is shown for.
	 * @param bool  $newest  True for the first one listed.
	 * @param bool  $drifted True when something was changed outside this screen since the newest version.
	 * @return array
	 */
	private static function row( array $version, int $post, bool $newest, bool $drifted ): array {
		$user = get_userdata( (int) ( $version['user'] ?? 0 ) );
		if ( $newest && ! $drifted ) {
			$can = false;
		} else {
			$plan = WPBun_AI_Builder_History_Restore::plan( $version, $post );
			// With outside edits a restore first records them, so it always has something to put back.
			$can = ! is_wp_error( $plan ) && ( array() !== $plan || $drifted );
		}

		return array(
			'id'          => (string) $version['id'],
			'at'          => (int) $version['at'],
			'by'          => 'you' === ( $version['by'] ?? '' ) ? 'you' : 'ai',
			'user'        => $user ? (string) $user->display_name : '',
			'kind'        => (string) ( $version['kind'] ?? 'turn' ),
			'summary'     => (string) ( $version['summary'] ?? '' ),
			'changes'     => array_values( (array) ( $version['changes'] ?? array() ) ),
			'current'     => $newest && ! $drifted,
			'can_restore' => $can,
		);
	}
}
