<?php
/**
 * /llms-full.txt: the words of every live page, as Markdown, for an AI assistant that wants the whole site in one
 * read (the llmstxt.org proposal's companion file). /llms.txt links to it while it is on (`llms.full`, on by default
 * while llms.txt is). Made from the pages each time it is asked for; nothing is kept.
 *
 * The pages the owner left out (`llms.exclude`) are left out here too. A page is read from its blocks: headings
 * become Markdown headings, paragraphs and list items lines, everything else (pictures, forms, markup) is dropped.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The site's llms-full.txt.
 */
final class WPBun_AI_Builder_Seo_Llms_Full {

	/**
	 * At most this many pages, and this many bytes in all: a big site still answers quickly.
	 */
	const MOST_PAGES = 150;

	const MOST_BYTES = 500000;

	/**
	 * The text of llms-full.txt.
	 */
	public static function text(): string {
		$name  = WPBun_AI_Builder_Seo_Llms::plain( (string) get_bloginfo( 'name' ) );
		$lines = array( '# ' . ( '' !== $name ? $name : WPBun_AI_Builder_Seo_Llms::plain( (string) home_url() ) ), '' );
		$intro = WPBun_AI_Builder_Seo_Llms::plain( (string) WPBun_AI_Builder_Seo_Llms::options()['intro'] );
		if ( '' !== $intro ) {
			array_push( $lines, '> ' . $intro, '' );
		}
		$lines[] = 'The words of every page of ' . ( '' !== $name ? $name : 'this website' ) . ', one page after another. The list of pages is in ' . esc_url_raw( home_url( '/llms.txt' ) ) . '.';
		$lines[] = '';
		$text    = implode( "\n", $lines );
		$left    = WPBun_AI_Builder_Seo_Llms::left_out();
		$count   = 0;
		foreach ( WPBun_AI_Builder_Site_Map::pages() as $page ) {
			if ( in_array( $page['href'], $left, true ) || WPBun_AI_Builder_Site_Map::SLUG === $page['path'] ) {
				continue;
			}
			$post = get_post( $page['id'] );
			$body = $post instanceof WP_Post ? self::words( (string) $post->post_content ) : '';
			$part = "\n---\n\n## " . WPBun_AI_Builder_Seo_Llms::plain( $page['title'] ) . "\n\nAddress: " . esc_url_raw( home_url( $page['href'] ) ) . "\n\n" . ( '' !== $body ? $body . "\n" : '' );
			if ( ++$count > self::MOST_PAGES || strlen( $text ) + strlen( $part ) > self::MOST_BYTES ) {
				$text .= "\n---\n\nMore pages are listed in " . esc_url_raw( home_url( '/llms.txt' ) ) . ".\n";
				break;
			}
			$text .= $part;
		}

		return $text;
	}

	/**
	 * The words of a page's blocks as Markdown lines: headings (one level under the page's own), paragraphs, list
	 * items, quotes and buttons' labels. Markup, pictures and empty lines are dropped.
	 *
	 * @param string $content Block markup.
	 */
	public static function words( string $content ): string {
		$html = (string) preg_replace( '/<!--.*?-->/s', '', $content );
		$html = (string) preg_replace( '#<(script|style|form|svg|noscript)\b.*?</\1>#is', '', $html );
		$html = (string) preg_replace_callback(
			'#<h([1-6])\b[^>]*>(.*?)</h\1>#is',
			static function ( array $m ): string {
				return "\n" . str_repeat( '#', min( 6, max( 3, (int) $m[1] + 1 ) ) ) . ' ' . WPBun_AI_Builder_Seo_Llms::plain( $m[2] ) . "\n";
			},
			$html
		);
		$html = (string) preg_replace( '#<li\b[^>]*>#i', "\n- ", $html );
		// "<strong>Phone</strong><a>(973)…" reads "Phone (973)…".
		$html = (string) preg_replace( '#(</(?:strong|b|em|i|span|small|mark|label)>)(?=<)#i', '$1 ', $html );
		$html = (string) preg_replace( '#<(br|/p|/li|/blockquote|/div|/figcaption|/a)\b[^>]*>#i', "\n", $html );
		$out  = array();
		foreach ( explode( "\n", wp_specialchars_decode( wp_strip_all_tags( $html, false ), ENT_QUOTES ) ) as $line ) {
			$line = trim( (string) preg_replace( '/[ \t\x{00A0}]+/u', ' ', $line ) );
			if ( '' === $line || '-' === $line || ( array() !== $out && end( $out ) === $line ) ) {
				continue;
			}
			$out[] = 0 === strpos( $line, '#' ) && array() !== $out ? "\n" . $line : $line;
		}

		return trim( implode( "\n", $out ) );
	}
}
