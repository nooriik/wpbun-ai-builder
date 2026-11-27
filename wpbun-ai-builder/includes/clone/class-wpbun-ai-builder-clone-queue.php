<?php
/**
 * Round 11, the site clone: which pages the owner wants copied, and which of them are still to do. The build copies
 * the home page; the rest of the chosen pages wait here and are copied afterwards, a few at a time, by the owner's
 * browser (the Done screen of the wizard, and "Clone more pages" in wp-admin). Nothing runs in the background: a
 * page is captured in a browser window, so the list simply waits until the owner opens one.
 *
 * What is chosen is kept with what was read of the website (WPBun_AI_Builder_Website's option). Whether a page is
 * done is not kept at all: a page is done when it exists on this site with a clone's stylesheet.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The pages of a clone: chosen, done, to do.
 */
final class WPBun_AI_Builder_Clone_Queue {

	const MODES = array( 'home', 'suggested', 'all', 'own' );

	/** Seconds one page takes, for the estimate the wizard shows (measured: capture, pictures and writing). */
	const SECONDS_PAGE = 12;

	/** How many pages the browser copies at a time. */
	const AT_ONCE = 3;

	/**
	 * The plan of the website that was read, or an empty one.
	 *
	 * @return array ready, pages, left, url.
	 */
	public static function plan(): array {
		$kept = WPBun_AI_Builder_Website_Store::stored();
		$plan = WPBun_AI_Builder_Clone_State::plan( $kept['clone'] ?? null );

		return $plan + array(
			'url'    => (string) ( $kept['url'] ?? '' ),
			'mode'   => in_array( $kept['clone_mode'] ?? '', self::MODES, true ) ? $kept['clone_mode'] : 'home',
			'chosen' => is_array( $kept['clone_chosen'] ?? null ) ? array_map( 'strval', $kept['clone_chosen'] ) : array( '' ),
		);
	}

	/**
	 * Keep the owner's choice.
	 *
	 * @param string   $mode  `home`, `suggested`, `all` or `own`.
	 * @param string[] $paths The ticked paths, for `own`.
	 * @return string[] The chosen paths, the home page first.
	 */
	public static function choose( string $mode, array $paths ): array {
		$kept = WPBun_AI_Builder_Website_Store::stored();
		$plan = self::plan();
		if ( array() === $kept || ! $plan['ready'] ) {
			return array();
		}
		$mode   = in_array( $mode, self::MODES, true ) ? $mode : 'home';
		$known  = array_column( $plan['pages'], 'path' );
		$chosen = array( '' );
		if ( 'suggested' === $mode ) {
			$chosen = WPBun_AI_Builder_Clone_Plan::suggested( $plan['pages'] );
		} elseif ( 'all' === $mode ) {
			$chosen = $known;
		} elseif ( 'own' === $mode ) {
			$chosen = array_merge( array( '' ), array_map( 'strval', $paths ) );
		}
		$chosen = self::whole( array_values( array_intersect( $known, $chosen ) ) );
		$kept['clone_mode']   = $mode;
		$kept['clone_chosen'] = $chosen;
		update_option( WPBun_AI_Builder_Website_Store::OPTION, $kept, false );

		return $chosen;
	}

	/**
	 * Paths with the pages above each of them: a town's page is built under its region's.
	 *
	 * @param string[] $paths The paths.
	 * @return string[]
	 */
	public static function whole( array $paths ): array {
		$out = array( '' => true );
		foreach ( $paths as $path ) {
			$bits = explode( '/', (string) $path );
			for ( $i = 1; $i <= count( $bits ); $i++ ) {
				$out[ implode( '/', array_slice( $bits, 0, $i ) ) ] = true;
			}
		}
		// Parents first.
		$list = array_map( 'strval', array_keys( $out ) );
		usort(
			$list,
			static function ( string $a, string $b ): int {
				return ( '' === $a ? 0 : substr_count( $a, '/' ) + 1 ) <=> ( '' === $b ? 0 : substr_count( $b, '/' ) + 1 );
			}
		);

		return $list;
	}

	/**
	 * The paths of the plan's pages that are on this site as cloned pages.
	 *
	 * @return array<string, int> path => the page's id.
	 */
	public static function cloned(): array {
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
				'posts_per_page' => 400,
				'meta_key'       => WPBun_AI_Builder_Clone_Pages::META_CSS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Asked by wp-admin screens of the clone only.
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$front = (int) get_option( 'page_on_front' );
		$out   = array();
		foreach ( $found as $post ) {
			$out[ (int) $post->ID === $front || ( 'home' === $post->post_name && 0 === (int) $post->post_parent ) ? '' : (string) get_page_uri( $post ) ] = (int) $post->ID;
		}

		return $out;
	}

	/**
	 * Everything a screen shows: each page of the plan with whether it is chosen and done, and what is to do.
	 *
	 * @return array ready, url, mode, pages (path, kind, title, menu, chosen, done, view), todo (paths), counts, seconds, at_once.
	 */
	public static function state(): array {
		$plan      = self::plan();
		$done      = $plan['ready'] ? self::cloned() : array();
		$chosen    = array_flip( $plan['chosen'] );
		$suggested = array_flip( WPBun_AI_Builder_Clone_Plan::suggested( $plan['pages'] ) );
		$pages     = array();
		$todo      = array();
		foreach ( $plan['ready'] ? $plan['pages'] : array() as $page ) {
			$is      = isset( $done[ $page['path'] ] );
			$pages[] = $page + array(
				'chosen'    => isset( $chosen[ $page['path'] ] ),
				'suggested' => isset( $suggested[ $page['path'] ] ),
				'done'      => $is,
				'view'      => $is ? esc_url_raw( (string) get_permalink( $done[ $page['path'] ] ) ) : '',
			);
			if ( ! $is && isset( $chosen[ $page['path'] ] ) ) {
				$todo[] = $page['path'];
			}
		}

		return array(
			'ready'   => $plan['ready'],
			'url'     => $plan['url'],
			'mode'    => $plan['mode'],
			'pages'   => $pages,
			'todo'    => $todo,
			'done'    => count( $done ),
			'left'    => $plan['left'],
			'seconds' => self::SECONDS_PAGE,
			'at_once' => self::AT_ONCE,
		);
	}
}
