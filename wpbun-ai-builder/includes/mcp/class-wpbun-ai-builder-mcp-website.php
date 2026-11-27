<?php
/**
 * Connect Claude: what read_website answers. Another website is read through the clone's guarded fetch
 * (WPBun_AI_Builder_Clone_Fetch: public addresses only, every redirect checked again, byte and time caps) and given
 * to Claude as plain data: the pages by kind, the facts the page states, and one page as an outline of headings,
 * paragraphs, lists, buttons and pictures. No markup, no script and no style of the source is passed on.
 *
 * The exact-design clone (round 11) measures the page in the owner's browser and is not this: here Claude gets the
 * words, the pictures and the look, and builds the pages from the design's own sections.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads another website for read_website.
 */
final class WPBun_AI_Builder_Mcp_Website {

	/**
	 * Outline rows given in one answer, and kept of one page in all.
	 */
	const ROWS = 80;
	const MOST = 480;

	/**
	 * Characters kept of one text.
	 */
	const TEXT = 700;

	const SKIPPED = array( 'script', 'style', 'noscript', 'svg', 'iframe', 'template', 'select', 'option', 'head', 'canvas', 'video', 'audio', 'form' );
	const BLOCKS  = array( 'p', 'div', 'section', 'article', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'blockquote', 'img', 'figure', 'header', 'footer', 'nav', 'main', 'aside', 'form', 'picture' );

	/**
	 * The website as a whole: its pages by kind and what its home page says about the business.
	 *
	 * @param string $url    The address.
	 * @param int    $offset Pages to skip.
	 * @return array|WP_Error
	 */
	public static function site( string $url, int $offset ) {
		$read = WPBun_AI_Builder_Clone_Site::read( $url );
		if ( is_wp_error( $read ) ) {
			return $read;
		}
		$pages = array();
		foreach ( (array) $read['plan']['pages'] as $page ) {
			$pages[] = array(
				'path'  => '' === $page['path'] ? '/' : (string) $page['path'],
				'kind'  => (string) $page['kind'],
				'title' => self::line( (string) $page['title'], 120 ),
				'menu'  => ! empty( $page['menu'] ),
			);
		}
		$found = (array) $read['found'];

		return array(
			'source'      => (string) $read['url'],
			'readable'    => ! empty( $read['plan']['ready'] ),
			'facts'       => array_filter(
				array(
					'name'        => self::line( (string) ( $found['name'] ?? '' ), 120 ),
					'description' => self::line( (string) ( $found['description'] ?? '' ), 600 ),
					'phone'       => self::line( (string) ( $found['phone'] ?? '' ), 40 ),
					'email'       => self::line( (string) ( $found['email'] ?? '' ), 120 ),
				),
				'strlen'
			),
			'pages'       => array_slice( $pages, $offset, self::ROWS ),
			'pages_total' => count( $pages ),
			'not_listed'  => (array) $read['plan']['left'],
			'next_offset' => $offset + self::ROWS < count( $pages ) ? $offset + self::ROWS : null,
		);
	}

	/**
	 * One page of the website as an outline.
	 *
	 * @param string $url    The page's address.
	 * @param int    $offset Rows to skip.
	 * @return array|WP_Error
	 */
	public static function page( string $url, int $offset ) {
		$got = WPBun_AI_Builder_Clone_Fetch::get( $url, WPBun_AI_Builder_Clone_Html::PAGE_BYTES, 20 );
		if ( is_wp_error( $got ) ) {
			return $got;
		}
		if ( ! class_exists( 'DOMDocument' ) || false === strpos( (string) $got['type'], 'html' ) ) {
			return new WP_Error( 'wpbun_not_a_page', 'That address did not answer with a web page this site can read.' );
		}
		$dom = new DOMDocument();
		$old = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8">' . (string) preg_replace( '#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $got['body'] ), LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $old );
		$rows  = array();
		$body  = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( $body instanceof DOMElement ) {
			self::walk( $body, (string) $got['url'], $rows );
		}
		$title = $dom->getElementsByTagName( 'title' )->item( 0 );

		return array(
			'address'     => (string) $got['url'],
			'title'       => self::line( $title ? (string) $title->textContent : '', 200 ),
			'facts'       => (object) WPBun_AI_Builder_Mcp_Website_Facts::of( (string) $got['body'], $dom ),
			'logo'        => self::logo( $rows ),
			'look'        => 0 === $offset ? WPBun_AI_Builder_Mcp_Website_Look::of( (string) $got['body'], (string) $got['url'] ) : null,
			'outline'     => array_slice( $rows, $offset, self::ROWS ),
			'rows_total'  => count( $rows ),
			'next_offset' => $offset + self::ROWS < count( $rows ) ? $offset + self::ROWS : null,
		);
	}

	/**
	 * The picture that is the website's logo: one in the header that says so, else the header's first picture, else
	 * any picture that says so.
	 *
	 * @param array[] $rows The whole outline.
	 * @return array|null `src`, `alt`, and how sure this is.
	 */
	private static function logo( array $rows ) {
		$found = array();
		foreach ( $rows as $row ) {
			if ( 'picture' !== $row['kind'] ) {
				continue;
			}
			$rank = ( 'header' === $row['in'] ? 2 : 0 ) + ( empty( $row['logo'] ) ? 0 : 1 );
			if ( $rank > 0 && ! isset( $found[ $rank ] ) ) {
				$found[ $rank ] = $row;
			}
		}
		if ( array() === $found ) {
			return null;
		}
		$rank = max( array_keys( $found ) );

		return array(
			'src'  => $found[ $rank ]['src'],
			'alt'  => $found[ $rank ]['alt'],
			'sure' => 3 === $rank ? 'named a logo, in the header' : ( 2 === $rank ? 'the first picture of the header' : 'named a logo, not in the header' ),
			'use'  => 'import_image, then start_site with "logo" set to its id.',
		);
	}

	/**
	 * A text on one line, cut to a length.
	 *
	 * @param string $text The text.
	 * @param int    $most Characters.
	 */
	public static function line( string $text, int $most ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );

		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $most ) : substr( $text, 0, $most );
	}

	/**
	 * Where an element is on the page: the header, the footer or the content.
	 *
	 * @param DOMElement $node The element.
	 */
	private static function part( DOMElement $node ): string {
		for ( $at = $node; $at instanceof DOMElement; $at = $at->parentNode ) {
			$tag = strtolower( $at->tagName );
			if ( 'header' === $tag || 'nav' === $tag ) {
				return 'header';
			}
			if ( 'footer' === $tag ) {
				return 'footer';
			}
		}

		return 'content';
	}

	/**
	 * Add the rows of an element and what is in it, in the page's order.
	 *
	 * @param DOMElement $node The element.
	 * @param string     $base The page's address.
	 * @param array[]    $rows The rows so far.
	 */
	private static function walk( DOMElement $node, string $base, array &$rows ): void {
		foreach ( $node->childNodes as $child ) {
			if ( count( $rows ) >= self::MOST ) {
				return;
			}
			if ( ! $child instanceof DOMElement || in_array( strtolower( $child->tagName ), self::SKIPPED, true ) ) {
				continue;
			}
			$row = WPBun_AI_Builder_Mcp_Website_Rows::of( $child, $base );
			if ( null !== $row ) {
				if ( array() !== $row ) {
					$rows[] = array( 'in' => self::part( $child ) ) + $row;
				}
				continue;
			}
			self::walk( $child, $base, $rows );
		}
	}
}
