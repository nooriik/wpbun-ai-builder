<?php
/**
 * Round 11, the site clone: the pages of the source by kind, in the order they would be built. The home page; the
 * main pages; services; regions; towns; other pages; blog posts are never cloned (the blog's front page is). The
 * caps: 20 main pages, 30 services, 24 regions, 30 towns, 12 others, 110 in all. What is over a cap is counted.
 * No WordPress function is called.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Which pages a clone knows.
 */
final class WPBun_AI_Builder_Clone_Plan {

	const CAPS = array(
		'main'    => 20,
		'service' => 30,
		'region'  => 24,
		'town'    => 30,
		'other'   => 12,
	);

	/** The most pages of one site. */
	const PAGES = 110;

	const BLOG_ROOTS    = array( 'blog', 'news', 'articles', 'posts', 'journal', 'knowledge-base', 'tips', 'resources' );
	const SERVICE_ROOTS = array( 'services', 'service', 'our-services', 'what-we-do' );
	const AREA_ROOTS    = array( 'service-areas', 'service-area', 'areas', 'areas-we-serve', 'areas-served', 'locations', 'towns', 'cities' );

	/** Addresses that are not pages to clone: feeds, files, sign-in, search, a shop's basket. */
	const SKIP = '#(^|/)(wp-admin|wp-login|wp-json|wp-content|wp-includes|feed|cart|checkout|account|my-account|login|search|tag|category|author|cdn-cgi)(/|$)|\.(xml|txt|pdf|jpe?g|png|webp|gif|svg|zip|json|ics|css|js)$#i';

	/**
	 * The kind of a path: main, service, region, town, other, or post.
	 *
	 * @param string $path The path, no slash at either end.
	 */
	public static function kind( string $path ): string {
		$bits = explode( '/', $path );
		if ( 1 === count( $bits ) ) {
			return 'main';
		}
		if ( in_array( $bits[0], self::BLOG_ROOTS, true ) ) {
			return 'post';
		}
		if ( in_array( $bits[0], self::SERVICE_ROOTS, true ) && 2 === count( $bits ) ) {
			return 'service';
		}
		if ( in_array( $bits[0], self::AREA_ROOTS, true ) && count( $bits ) <= 3 ) {
			return 2 === count( $bits ) ? 'region' : 'town';
		}

		return 'other';
	}

	/**
	 * The plan from the paths of the source.
	 *
	 * @param string[] $paths  The paths (no slash at either end), in the source's order; the home page is not among them.
	 * @param string[] $titles Path => the name a menu of the source gave it.
	 * @return array pages (path, kind, title, menu), left (towns, posts, other).
	 */
	public static function from( array $paths, array $titles = array() ): array {
		$kinds = array_fill_keys( array_keys( self::CAPS ), array() );
		$left  = array(
			'towns' => 0,
			'posts' => 0,
			'other' => 0,
		);
		$seen  = array();
		foreach ( $paths as $path ) {
			$path = trim( strtolower( (string) $path ), '/' );
			if ( '' === $path || isset( $seen[ $path ] ) || strlen( $path ) > 190 || 1 !== preg_match( '#^[a-z0-9][a-z0-9/_-]*$#', $path ) || 1 === preg_match( self::SKIP, $path ) ) {
				continue;
			}
			$seen[ $path ] = true;
			$kind          = self::kind( $path );
			if ( 'post' === $kind ) {
				++$left['posts'];
			} elseif ( count( $kinds[ $kind ] ) >= self::CAPS[ $kind ] ) {
				++$left[ 'town' === $kind ? 'towns' : 'other' ];
			} else {
				$kinds[ $kind ][] = $path;
			}
		}
		// A page is built after the page above it; one whose parent is not known is left out.
		$pages = array(
			array(
				'path'  => '',
				'kind'  => 'home',
				'title' => 'Home',
				'menu'  => true,
			),
		);
		$have  = array( '' => true );
		foreach ( array( 'main', 'service', 'region', 'other', 'town' ) as $kind ) {
			foreach ( $kinds[ $kind ] as $path ) {
				$above = false !== strpos( $path, '/' ) ? substr( $path, 0, (int) strrpos( $path, '/' ) ) : '';
				if ( ! isset( $have[ $above ] ) || count( $pages ) >= self::PAGES ) {
					++$left[ 'town' === $kind ? 'towns' : 'other' ];
					continue;
				}
				$have[ $path ] = true;
				$pages[]       = array(
					'path'  => $path,
					'kind'  => $kind,
					'title' => isset( $titles[ $path ] ) && '' !== $titles[ $path ] ? $titles[ $path ] : self::title( $path ),
					'menu'  => isset( $titles[ $path ] ),
				);
			}
		}

		return array(
			'pages' => $pages,
			'left'  => $left,
		);
	}

	/**
	 * A name for a page before it is read, from the last part of its address.
	 *
	 * @param string $path The path.
	 */
	public static function title( string $path ): string {
		$last = (string) preg_replace( '/-(nj|ny|pa|ca|tx|fl|uk)$/', '', basename( $path ) );

		return substr( ucwords( str_replace( array( '-', '_' ), ' ', $last ) ), 0, 60 );
	}

	/**
	 * The pages a new site needs, by plain rules: the home page, the main pages of the menu, the services page and
	 * every service, the page of the areas, contact, about, and the legal pages. Not the long tail: regions, towns
	 * and other pages are left for the owner to tick.
	 *
	 * @param array[] $pages The plan's pages.
	 * @return string[] Their paths.
	 */
	public static function suggested( array $pages ): array {
		$menu = 0;
		foreach ( $pages as $page ) {
			$menu += 'main' === $page['kind'] && ! empty( $page['menu'] ) ? 1 : 0;
		}
		$out  = array();
		$main = 0;
		foreach ( $pages as $page ) {
			$path = (string) $page['path'];
			$need = 1 === preg_match( '#^(contact|contact-us|about|about-us|privacy|privacy-policy|terms|terms-of-service|terms-and-conditions|legal|imprint|impressum|cookies|cookie-policy|accessibility)$#', $path )
				|| in_array( $path, self::SERVICE_ROOTS, true ) || in_array( $path, self::AREA_ROOTS, true );
			if ( 'home' === $page['kind'] || 'service' === $page['kind'] || ( 'main' === $page['kind'] && $need ) ) {
				$out[] = $path;
			} elseif ( 'main' === $page['kind'] && ( ! empty( $page['menu'] ) || 0 === $menu ) && $main < 8 && 1 !== preg_match( '#^(sitemap|site-map|blog|news|thank-you|thanks)$#', $path ) ) {
				$out[] = $path;
				++$main;
			}
		}

		return $out;
	}
}
