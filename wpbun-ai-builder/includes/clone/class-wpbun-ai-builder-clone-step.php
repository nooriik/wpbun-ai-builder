<?php
/**
 * Round 11, the site clone: the step that builds one page, on this site and with nothing asked of WPBun. keep()
 * takes the snapshot the owner's browser captured, cleans it, converts it to blocks (WPBun_AI_Builder_Clone_Converter)
 * and checks every piece (WPBun_AI_Builder_Clone_Check); the result waits in a transient of its own. page() then
 * fetches the files the page names (guarded, WPBun_AI_Builder_Clone_Fetch) for as long as the step's time allows,
 * and writes the page, and with the home page the header, the footer, the logo and the icon.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * One page of a clone.
 */
final class WPBun_AI_Builder_Clone_Step {

	const PENDING = 'wpbun_ai_builder_clone_page';

	/** The seconds one request spends on importing files before it answers "again". */
	const SECONDS = 20;

	/**
	 * The name a page's payload waits under, between the capture and the last picture.
	 *
	 * @param string $path The page's path.
	 */
	public static function pending( string $path ): string {
		return self::PENDING . '_' . md5( $path );
	}

	/**
	 * Convert a captured page and keep it for its step. Nothing is written to the site yet.
	 *
	 * @param array    $snapshot The snapshot the owner's browser sent, not yet checked.
	 * @param string   $url      The source's root address.
	 * @param string   $path     The page's path.
	 * @param string[] $paths    The paths of every page the clone knows.
	 * @param array    $time     Seconds the capture took, by part.
	 * @return array|WP_Error What was counted.
	 */
	public static function keep( array $snapshot, string $url, string $path, array $paths, array $time ) {
		$clock = microtime( true );
		try {
			$clean = WPBun_AI_Builder_Clone_Snapshot::clean( $snapshot );
			$got   = null === $clean ? array( 'content' => '' ) : WPBun_AI_Builder_Clone_Converter::page( $clean, $url, $path, $paths );
		} catch ( Throwable $problem ) {
			error_log( 'WPBun AI Builder: a captured page could not be converted: ' . $problem->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return new WP_Error( 'wpbun_clone_snapshot', __( 'This page could not be read in your browser. Skip it, or try it again.', 'wpbun-ai-builder' ) );
		}
		if ( '' === trim( (string) $got['content'] ) ) {
			return new WP_Error( 'wpbun_clone_empty', __( 'Nothing could be read on this page, so it was not copied. Skip it, or try it again.', 'wpbun-ai-builder' ) );
		}
		$refused = self::refusal( $got );
		if ( '' !== $refused ) {
			error_log( 'WPBun AI Builder: a cloned page was refused: ' . $refused ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return new WP_Error( 'wpbun_clone_refused', __( 'This page did not pass the safety check, so it was not copied. Skip it, or try it again.', 'wpbun-ai-builder' ) );
		}
		$time['convert'] = round( microtime( true ) - $clock, 2 );
		set_transient(
			self::pending( $path ),
			array(
				'url'  => $url,
				'path' => $path,
				'page' => $got,
				'urls' => array(),
				'ids'  => array(),
				'done' => array(),
				'time' => $time + array( 'import' => 0 ),
			),
			HOUR_IN_SECONDS
		);

		return array(
			'sections' => substr_count( (string) $got['content'], 'wpc-sec-' ),
			'files'    => count( self::wanted( $got ) ),
			'seconds'  => $time['convert'],
		);
	}

	/**
	 * Build one page from what its capture left, or go on with it.
	 *
	 * @param array  $brief  The stored brief (`website.url`, `as_drafts`).
	 * @param array  $page   path, kind, title.
	 * @param string $design The slug of the design in use.
	 * @return array|WP_Error
	 */
	public static function page( array $brief, array $page, string $design ) {
		$url     = (string) $brief['website']['url'];
		$pending = get_transient( self::pending( $page['path'] ) );
		if ( ! is_array( $pending ) || ( $pending['path'] ?? null ) !== $page['path'] || ( $pending['url'] ?? '' ) !== $url ) {
			return new WP_Error( 'wpbun_clone_no_capture', __( 'This page was not read yet. Keep this window open and try the page again.', 'wpbun-ai-builder' ) );
		}
		$clock   = microtime( true );
		$pending = self::import( $pending );
		$left    = count( array_diff_key( self::wanted( $pending['page'] ), $pending['done'] ) );
		$pending['time']['import'] = round( (float) ( $pending['time']['import'] ?? 0 ) + microtime( true ) - $clock, 2 );
		if ( $left > 0 ) {
			set_transient( self::pending( $page['path'] ), $pending, HOUR_IN_SECONDS );
			return array(
				'again'   => true,
				'left'    => $left,
				/* translators: 1: page title, 2: number of pictures. */
				'message' => sprintf( __( 'Cloning %1$s: %2$s pictures to go', 'wpbun-ai-builder' ), $page['title'], number_format_i18n( $left ) ),
			);
		}
		delete_transient( self::pending( $page['path'] ) );

		$pending['page']['time'] = $pending['time'];
		// What the report says of the page's files: how many it names, and how many could not be had.
		$pending['page']['left'] = array(
			'files'         => count( $pending['done'] ),
			'files_missing' => count( array_diff_key( $pending['done'], $pending['urls'] ) ),
		) + ( is_array( $pending['page']['left'] ?? null ) ? $pending['page']['left'] : array() );

		return self::write( $pending, $page, empty( $brief['as_drafts'] ) ? 'publish' : 'draft', $design );
	}

	/**
	 * Why a payload is not stored, or ''.
	 *
	 * @param array $got The payload.
	 */
	public static function refusal( array $got ): string {
		$pieces = array( array( (string) $got['content'], (string) $got['css'] ) );
		foreach ( array( 'header', 'footer' ) as $part ) {
			if ( is_array( $got[ $part ] ?? null ) ) {
				$pieces[] = array( (string) ( $got[ $part ]['content'] ?? '' ), (string) ( $got[ $part ]['css'] ?? '' ) );
			}
		}
		foreach ( $pieces as $piece ) {
			$why = WPBun_AI_Builder_Clone_Check::markup( $piece[0] );
			$why = '' !== $why ? $why : WPBun_AI_Builder_Clone_Check::css( $piece[1] );
			if ( '' !== $why ) {
				return $why;
			}
		}

		return '';
	}

	/**
	 * The files a page names: its pictures and drawings, and the font files.
	 *
	 * @param array $got The payload.
	 * @return array key => array( kind, alt, source ).
	 */
	public static function wanted( array $got ): array {
		$out = array();
		foreach ( array_slice( is_array( $got['media'] ?? null ) ? $got['media'] : array(), 0, WPBun_AI_Builder_Clone_Media::FILES ) as $file ) {
			$key = is_array( $file ) && is_string( $file['key'] ?? null ) ? $file['key'] : '';
			if ( 1 === preg_match( '/^[0-9a-f]{40}$/', $key ) ) {
				$out[ $key ] = array(
					'kind'   => 'svg' === ( $file['kind'] ?? '' ) ? 'svg' : 'image',
					'alt'    => is_string( $file['alt'] ?? null ) ? $file['alt'] : '',
					'source' => is_string( $file['source'] ?? null ) ? $file['source'] : '',
					'svg'    => is_string( $file['svg'] ?? null ) ? $file['svg'] : '',
				);
			}
		}
		$sources = array();
		foreach ( is_array( $got['fonts'] ?? null ) ? $got['fonts'] : array() as $face ) {
			if ( is_array( $face ) && is_string( $face['key'] ?? null ) && is_string( $face['source'] ?? null ) && sha1( $face['source'] ) === $face['key'] ) {
				$sources[ $face['key'] ] = $face['source'];
			}
		}
		foreach ( WPBun_AI_Builder_Clone_Check::faces( $got['fonts'] ?? null ) as $face ) {
			if ( isset( $sources[ $face['key'] ] ) ) {
				$out[ $face['key'] ] = array(
					'kind'   => 'font',
					'source' => $sources[ $face['key'] ],
				);
			}
		}

		return $out;
	}

	/**
	 * Fetch the files of a page that are not on this site yet, for as long as the step's time allows. Each address
	 * passes the guard (WPBun_AI_Builder_Clone_Fetch); a file that cannot be had is left out of the page.
	 *
	 * @param array $pending What the capture left.
	 * @return array The same, with the files that are done.
	 */
	private static function import( array $pending ): array {
		$wanted = array_diff_key( self::wanted( $pending['page'] ), $pending['done'] );
		$until  = microtime( true ) + self::SECONDS;
		WPBun_AI_Builder_Clone_Media::fast();
		foreach ( $wanted as $key => $about ) {
			if ( microtime( true ) >= $until ) {
				break;
			}
			$kept                    = self::file( $key, $about, true );
			$pending['done'][ $key ] = true;
			if ( null !== $kept && '' !== (string) ( $kept['url'] ?? '' ) ) {
				$pending['urls'][ $key ] = (string) $kept['url'];
				$pending['ids'][ $key ]  = (int) ( $kept['id'] ?? 0 );
			}
		}

		return $pending;
	}

	/**
	 * One file of a page on this site: the one it already keeps, or fetched now. A file that could not be had is
	 * remembered for ten minutes, so it is not asked for again and again; the page's own step asks once more for
	 * a file that was missed while several were fetched side by side.
	 *
	 * @param string $key   The file's key.
	 * @param array  $about kind, source, alt, svg.
	 * @param bool   $again Whether a file missed once is asked for a second time.
	 * @return array|null `url`, and `id` for a picture.
	 */
	private static function file( string $key, array $about, bool $again = false ) {
		$kept = WPBun_AI_Builder_Clone_Media::have( $about );
		$miss = (int) get_transient( self::PENDING . '_miss_' . $key );
		if ( null !== $kept || $miss > ( $again ? 1 : 0 ) ) {
			return $kept;
		}
		$bytes = 'svg' === $about['kind'] ? $about['svg'] : '';
		if ( 'svg' !== $about['kind'] ) {
			$got   = WPBun_AI_Builder_Clone_Fetch::get( $about['source'], 'font' === $about['kind'] ? WPBun_AI_Builder_Clone_Media::FONT_BYTES : WPBun_AI_Builder_Clone_Media::PICTURE_BYTES, 10 );
			$bytes = is_wp_error( $got ) ? '' : $got['body'];
		}
		$kept = WPBun_AI_Builder_Clone_Media::keep( $key, $bytes, $about );
		if ( null === $kept ) {
			set_transient( self::PENDING . '_miss_' . $key, $miss + 1, 10 * MINUTE_IN_SECONDS );
		}

		return $kept;
	}

	/**
	 * Fetch a share of a captured page's files, so that several requests can fetch side by side. Nothing is
	 * written to what the capture left: the page's own step finds the files on the site afterwards.
	 *
	 * @param string $path The page's path.
	 * @param int    $part Which share, from 0.
	 * @param int    $of   How many shares.
	 * @return int How many files of this share are left.
	 */
	public static function files( string $path, int $part, int $of ): int {
		$pending = get_transient( self::pending( $path ) );
		$of      = max( 1, min( 8, $of ) );
		$left    = 0;
		$at      = 0;
		$until   = microtime( true ) + self::SECONDS;
		WPBun_AI_Builder_Clone_Media::fast();
		foreach ( is_array( $pending ) ? self::wanted( $pending['page'] ) : array() as $key => $about ) {
			if ( $at++ % $of !== $part ) {
				continue;
			}
			if ( microtime( true ) >= $until ) {
				++$left;
			} else {
				self::file( (string) $key, $about );
			}
		}

		return $left;
	}

	/**
	 * Write the page, and with the home page the parts of the site. What a page needs later (its stylesheet, its
	 * fonts, what was counted) is kept with the page itself, so pages built side by side do not write over each other.
	 *
	 * @param array  $pending What the capture left, its files fetched.
	 * @param array  $page    path, kind, title.
	 * @param string $status  `publish` or `draft`.
	 * @param string $design  The slug of the design in use.
	 * @return array|WP_Error
	 */
	private static function write( array $pending, array $page, string $status, string $design ) {
		$clock          = microtime( true );
		$got            = $pending['page'];
		$urls           = $pending['urls'];
		$got['content'] = WPBun_AI_Builder_Clone_Media::place( (string) $got['content'], $urls );
		$got['css']     = WPBun_AI_Builder_Clone_Media::place( (string) $got['css'], $urls );
		$id             = WPBun_AI_Builder_Clone_Pages::write( $got, $page['path'], $page['title'], $status, $design );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$fonts = self::fonts( array(), $got, $urls );
		if ( '' === $page['path'] ) {
			$css = array();
			foreach ( array( 'header', 'footer' ) as $part ) {
				if ( is_array( $got[ $part ] ?? null ) && '' !== trim( (string) ( $got[ $part ]['content'] ?? '' ) ) ) {
					$written = WPBun_AI_Builder_Clone_Pages::part( $part, WPBun_AI_Builder_Clone_Media::place( (string) $got[ $part ]['content'], $urls ) );
					if ( is_wp_error( $written ) ) {
						return $written;
					}
					$css[ $part ] = WPBun_AI_Builder_Clone_Media::place( (string) ( $got[ $part ]['css'] ?? '' ), $urls );
				}
			}
			WPBun_AI_Builder_Clone_Pages::marks( (int) ( $pending['ids'][ (string) ( $got['logo'] ?? '' ) ] ?? 0 ), (int) ( $pending['ids'][ (string) ( $got['icon'] ?? '' ) ] ?? 0 ) );
			// The header and the footer are on every page: their styles and fonts are the site's.
			WPBun_AI_Builder_Clone_State::set(
				array(
					'built' => true,
					'css'   => $css,
					'fonts' => $fonts,
				)
			);
		}
		$got['time']['write'] = round( microtime( true ) - $clock, 2 );
		$report               = WPBun_AI_Builder_Clone_Report::add( array(), $page['path'], $id, $got );
		update_post_meta( $id, WPBun_AI_Builder_Clone_Pages::META_FONTS, wp_slash( $fonts ) );
		update_post_meta( $id, WPBun_AI_Builder_Clone_Pages::META_REPORT, wp_slash( $report['pages'][ $page['path'] ] + array( 'mapped' => $report['mapped'] ) ) );

		return array(
			/* translators: %s: page title. */
			'message' => sprintf( __( 'The page %s is cloned.', 'wpbun-ai-builder' ), $page['title'] ),
			'view'    => esc_url_raw( (string) get_permalink( $id ) ),
			'edit'    => esc_url_raw( (string) get_edit_post_link( $id, 'raw' ) ),
			'front'   => '' === $page['path'],
			'time'    => $got['time'],
		);
	}

	/**
	 * The fonts this site hosts for the clone, each face once.
	 *
	 * @param array[] $have The faces kept so far.
	 * @param array   $got  The payload.
	 * @param array   $urls key => address on this site.
	 * @return array[]
	 */
	private static function fonts( array $have, array $got, array $urls ): array {
		$seen = array_column( $have, 'key' );
		foreach ( WPBun_AI_Builder_Clone_Check::faces( $got['fonts'] ?? null ) as $face ) {
			if ( isset( $urls[ $face['key'] ] ) && ! in_array( $face['key'], $seen, true ) && count( $have ) < 24 ) {
				$have[] = $face + array( 'url' => $urls[ $face['key'] ] );
				$seen[] = $face['key'];
			}
		}

		return $have;
	}
}
