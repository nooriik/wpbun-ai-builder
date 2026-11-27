<?php
/**
 * Round 10 (docs/wordpress-builder/round-10-from-website.md): /llms.txt, a plain-text guide to the site for AI
 * assistants, in the Markdown layout of the llmstxt.org proposal:
 *
 *   # Name
 *   > one line about the site
 *   a few facts (what is under each address)
 *   ## Main pages, ## Services, ## Service areas ...   each a list of `- [Title](URL): one line`
 *   ## Contact
 *
 * It is made from the site's own live pages (WPBun_AI_Builder_Site_Map) and stored facts each time it is asked for,
 * so it is always current and nothing is kept. Served only on a site this plugin built, while the switch in the SEO
 * settings is on (it is by default), and never in place of someone else's: a real llms.txt file in the web root,
 * another SEO plugin, or a rewrite rule for the address all win.
 *
 * The one hook is on `parse_request`, outside wp-admin: any other request pays one comparison of its address.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The site's llms.txt.
 */
final class WPBun_AI_Builder_Seo_Llms {

	/**
	 * Add the hook.
	 */
	public static function boot(): void {
		add_action( 'parse_request', array( __CLASS__, 'serve' ), 1 );
	}

	/**
	 * Which of the two files this request asks for: `llms.txt`, `llms-full.txt`, or ''.
	 */
	public static function file(): string {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared, never printed.
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$home = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
		foreach ( array( 'llms.txt', 'llms-full.txt' ) as $file ) {
			if ( '' !== $path && $home . '/' . $file === $path ) {
				return $file;
			}
		}

		return '';
	}

	/**
	 * Whether this request asks for the site's /llms.txt.
	 */
	public static function asked(): bool {
		return 'llms.txt' === self::file();
	}

	/**
	 * The settings of the two files: on, full, intro, exclude.
	 *
	 * @return array
	 */
	public static function options(): array {
		$set = WPBun_AI_Builder_Seo_Settings::settings()['llms'] ?? array();

		return ( is_array( $set ) ? $set : array( 'on' => ! empty( $set ) ) ) + WPBun_AI_Builder_Seo_Settings_More::defaults()['llms'];
	}

	/**
	 * Whether this plugin serves llms.txt: the switch is on, the site was built with the plugin, and nobody else
	 * has the address.
	 */
	public static function enabled( string $file = 'llms.txt' ): bool {
		$options = self::options();
		if ( empty( $options['on'] ) || ( 'llms-full.txt' === $file && empty( $options['full'] ) ) || ! WPBun_AI_Builder_Seo::active() || null === WPBun_AI_Builder_Plugin::active_design() ) {
			return false;
		}
		if ( file_exists( ABSPATH . $file ) ) {
			return false;
		}
		foreach ( array_keys( (array) get_option( 'rewrite_rules', array() ) ) as $rule ) {
			if ( false !== strpos( (string) $rule, 'llms.txt' === $file ? 'llms' : 'llms-full' ) ) {
				return false;
			}
		}

		return (bool) apply_filters( 'wpbun_ai_builder_llms_txt', true );
	}

	/**
	 * Answer a request for /llms.txt, and end it. Any other request goes on untouched.
	 */
	public static function serve(): void {
		$file = self::file();
		if ( '' === $file || ! self::enabled( $file ) ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		echo 'llms.txt' === $file ? self::text() : WPBun_AI_Builder_Seo_Llms_Full::text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text, sent as text/plain.
		exit;
	}

	/**
	 * The text of llms.txt.
	 */
	public static function text(): string {
		$design  = WPBun_AI_Builder_Plugin::active_design();
		$facts   = null === $design ? array() : WPBun_AI_Builder_Plugin::site_facts( $design );
		$name    = self::plain( (string) get_bloginfo( 'name' ) );
		$tagline = self::plain( (string) get_bloginfo( 'description' ) );
		$lines   = array( '# ' . ( '' !== $name ? $name : self::plain( (string) home_url() ) ), '' );
		if ( '' !== $tagline ) {
			array_push( $lines, '> ' . $tagline, '' );
		}
		$options = self::options();
		$groups  = WPBun_AI_Builder_Site_Map::groups( false );
		if ( '' !== $options['intro'] ) {
			array_push( $lines, self::plain( $options['intro'] ), '' );
		}
		$lines[] = 'This file lists the pages of ' . ( '' !== $name ? $name : 'this website' ) . ' and how to reach the business. Every address below is a page of this website.';
		if ( ! empty( $options['full'] ) && self::enabled( 'llms-full.txt' ) ) {
			$lines[] = 'The words of every page are in ' . esc_url_raw( home_url( '/llms-full.txt' ) ) . '.';
		}
		$lines[] = '';
		foreach ( $groups as $at => $group ) {
			$lines = array_merge( $lines, self::section( 0 === $at ? 'Main pages' : $group['title'], $group['links'] ) );
			foreach ( $group['links'] as $link ) {
				if ( ! empty( $link['children'] ) ) {
					$lines = array_merge( $lines, self::section( $group['title'] . ': ' . $link['label'], $link['children'] ) );
				}
			}
		}
		$contact = self::contact( $facts );
		if ( array() !== $contact ) {
			$lines = array_merge( $lines, array( '## Contact', '' ), $contact, array( '' ) );
		}

		return implode( "\n", $lines );
	}

	/**
	 * One section: a heading and its list of pages.
	 *
	 * @param string  $title The heading.
	 * @param array[] $links Each `label`, `href`.
	 * @return string[] Lines.
	 */
	private static function section( string $title, array $links ): array {
		$lines = array( '## ' . self::plain( $title ), '' );
		$left  = self::left_out();
		foreach ( $links as $link ) {
			if ( in_array( (string) $link['href'], $left, true ) ) {
				continue;
			}
			$about   = self::about( (string) $link['href'] );
			$lines[] = '- [' . str_replace( array( '[', ']' ), '', self::plain( (string) $link['label'] ) ) . '](' . esc_url_raw( home_url( (string) $link['href'] ) ) . ')' . ( '' !== $about ? ': ' . $about : '' );
		}
		$lines[] = '';

		return $lines;
	}

	/**
	 * The addresses (`/about/`) of the pages the owner left out of llms.txt and llms-full.txt.
	 *
	 * @return string[]
	 */
	public static function left_out(): array {
		$ids = array_map( 'intval', (array) self::options()['exclude'] );
		if ( array() === $ids ) {
			return array();
		}
		$out = array();
		foreach ( WPBun_AI_Builder_Site_Map::pages() as $page ) {
			if ( in_array( $page['id'], $ids, true ) ) {
				$out[] = $page['href'];
			}
		}

		return $out;
	}

	/**
	 * One line about a page: its search description, when it has one.
	 *
	 * @param string $href The page's path (`/about/`).
	 */
	private static function about( string $href ): string {
		$path = trim( $href, '/' );
		$page = '' === $path ? get_post( (int) get_option( 'page_on_front', 0 ) ) : get_page_by_path( $path, OBJECT, 'page' );

		return $page instanceof WP_Post ? self::plain( (string) get_post_meta( $page->ID, WPBun_AI_Builder_Seo_Fields::FIELDS['description'][0], true ) ) : '';
	}

	/**
	 * The contact details of the site's facts, as list lines.
	 *
	 * @param array $facts The site's facts.
	 * @return string[]
	 */
	private static function contact( array $facts ): array {
		$lines = array();
		foreach ( array( 'phone' => 'Phone', 'email' => 'Email', 'address' => 'Address', 'hours' => 'Hours' ) as $key => $label ) {
			$value = is_string( $facts[ $key ] ?? null ) ? self::plain( $facts[ $key ] ) : '';
			if ( '' !== $value ) {
				$lines[] = '- ' . $label . ': ' . $value;
			}
		}
		$areas = array_filter( array_map( array( __CLASS__, 'plain' ), array_filter( (array) ( $facts['serviceArea'] ?? array() ), 'is_string' ) ), 'strlen' );
		if ( array() !== $areas ) {
			$lines[] = '- Areas served: ' . implode( ', ', $areas );
		}

		return $lines;
	}

	/**
	 * Text on one line, without markup.
	 *
	 * @param string $text Text.
	 */
	public static function plain( string $text ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', wp_specialchars_decode( wp_strip_all_tags( $text ), ENT_QUOTES ) ) );
	}
}
