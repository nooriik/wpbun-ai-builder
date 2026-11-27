<?php
/**
 * Internal links: which live pages a page could link to and does not, and which pages no other page links to.
 * Read only (suggest_links); the AI or the owner writes the link where it reads well.
 *
 * A page is a good target when its title, or its focus phrase, is said in the page's words and the page does not
 * link there yet. The words are plain text from the blocks; nothing is fetched.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Internal-link suggestions.
 */
final class WPBun_AI_Builder_Seo_Links {

	/**
	 * At most this many live pages and posts are read.
	 */
	const MOST = 300;

	/**
	 * The live pages and posts: id => `post`, `path` (relative address), `phrases` (title and focus, lower case).
	 *
	 * @return array[]
	 */
	public static function live(): array {
		$out = array();
		foreach ( get_posts( array( 'post_type' => WPBun_AI_Builder_Seo_Fields::post_types(), 'post_status' => 'publish', 'numberposts' => self::MOST, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $post ) {
			$phrases = array();
			foreach ( array( (string) $post->post_title, (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_SEO_FOCUS, true ) ) as $phrase ) {
				$phrase = WPBun_AI_Builder_Text::lower( trim( wp_strip_all_tags( $phrase ) ) );
				if ( WPBun_AI_Builder_Text::length( $phrase ) >= 4 && ! in_array( $phrase, array( 'home', 'contact', 'about', 'blog', 'sitemap' ), true ) ) {
					$phrases[] = $phrase;
				}
			}
			$out[ (int) $post->ID ] = array(
				'post'    => $post,
				'path'    => self::path( (string) get_permalink( $post ) ),
				'phrases' => array_values( array_unique( $phrases ) ),
			);
		}

		return $out;
	}

	/**
	 * An address of this site as a path ("/services/roofing/"), or '' for another site.
	 *
	 * @param string $url The address.
	 */
	public static function path( string $url ): string {
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( '' !== $host && strtolower( $host ) !== strtolower( $home ) ) {
			return '';
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );

		return '/' . trim( $path, '/' ) . ( '' === trim( $path, '/' ) ? '' : '/' );
	}

	/**
	 * The paths a page's content links to on this site.
	 *
	 * @param string $content Block markup.
	 * @return string[]
	 */
	public static function links_of( string $content ): array {
		$out = array();
		if ( preg_match_all( '/<a\b[^>]*\bhref="([^"#]*)/i', $content, $found ) ) {
			foreach ( $found[1] as $href ) {
				$path = self::path( html_entity_decode( $href ) );
				if ( '' !== $path ) {
					$out[] = $path;
				}
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * For one page: the pages it names and could link to, and the pages that link to it.
	 *
	 * @param WP_Post $post The page.
	 * @return array `suggest` (each id, title, address, phrase), `links_to` (count), `linked_from` (ids).
	 */
	public static function for_page( WP_Post $post ): array {
		$live  = self::live();
		$text  = WPBun_AI_Builder_Text::lower( WPBun_AI_Builder_Seo_Llms::plain( (string) $post->post_content ) );
		$links = self::links_of( (string) $post->post_content );
		$own   = $live[ (int) $post->ID ]['path'] ?? self::path( (string) get_permalink( $post ) );
		$out   = array();
		foreach ( $live as $id => $page ) {
			if ( $id === (int) $post->ID || in_array( $page['path'], $links, true ) ) {
				continue;
			}
			foreach ( $page['phrases'] as $phrase ) {
				if ( 1 === preg_match( '/(^|[^\p{L}\p{N}])' . preg_quote( $phrase, '/' ) . '($|[^\p{L}\p{N}])/u', $text ) ) {
					$out[] = array(
						'id'      => $id,
						'title'   => (string) $page['post']->post_title,
						'address' => $page['path'],
						'phrase'  => $phrase,
					);
					break;
				}
			}
		}
		$from = array();
		foreach ( $live as $id => $page ) {
			if ( $id !== (int) $post->ID && in_array( $own, self::links_of( (string) $page['post']->post_content ), true ) ) {
				$from[] = $id;
			}
		}

		return array(
			'suggest'     => array_slice( $out, 0, 20 ),
			'links_to'    => count( $links ),
			'linked_from' => $from,
		);
	}

	/**
	 * The live pages no other page's words link to (the menu, header and footer are not counted: a search engine
	 * weighs links in the text), the front page left out.
	 *
	 * @return array[] Each id, title, address.
	 */
	public static function orphans(): array {
		$live   = self::live();
		$linked = array();
		foreach ( $live as $page ) {
			$linked = array_merge( $linked, self::links_of( (string) $page['post']->post_content ) );
		}
		$linked = array_flip( $linked );
		$front  = (int) get_option( 'page_on_front', 0 );
		$out    = array();
		foreach ( $live as $id => $page ) {
			if ( $id !== $front && ! isset( $linked[ $page['path'] ] ) ) {
				$out[] = array(
					'id'      => $id,
					'title'   => (string) $page['post']->post_title,
					'address' => $page['path'],
				);
			}
		}

		return array_slice( $out, 0, 50 );
	}
}
