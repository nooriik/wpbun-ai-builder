<?php
/**
 * The live preview of the Colours step: the first sections of a template's home page, drawn by the same patterns
 * the build uses, with the design's own stylesheet and the chosen colours, as a page of its own for a frame.
 *
 * Nothing is saved and nothing is created: no page, no menu, no media. The header is a plain strip drawn here (the
 * site's own header is a template part with a navigation block, which would make a menu post). Sample text and the
 * design's bundled photos, with the business name put in, as the build does.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Template preview page.
 */
final class WPBun_AI_Builder_Wizard_Preview {

	/**
	 * How many sections of the home page are drawn.
	 */
	const SECTIONS = 3;

	/**
	 * The page's markup.
	 *
	 * @param array $args design, primary, accent, name, logo (attachment id).
	 * @return string '' when the design is not there.
	 */
	public static function html( array $args ): string {
		$design = WPBun_AI_Builder_Designs::get( (string) ( $args['design'] ?? '' ) );
		if ( null === $design ) {
			return '';
		}
		$primary = WPBun_AI_Builder_Colour::hex( $args['primary'] ?? null );
		$accent  = WPBun_AI_Builder_Colour::hex( $args['accent'] ?? null );
		$name    = trim( (string) ( $args['name'] ?? '' ) );
		$brief   = array(
			'name'     => $name,
			'design'   => $design->slug(),
			'contact'  => array(),
			'business' => array(),
			'language' => '',
		);

		$provider = WPBun_AI_Builder_Admin_Plan::provider();
		$site     = $provider->site( $design, $brief );
		$facts    = is_array( $site ) && is_array( $site['facts'] ?? null ) ? $site['facts'] : $design->sample_site();
		if ( '' !== $name ) {
			$facts['name'] = $name;
		}
		$logo = '';
		$id   = (int) ( $args['logo'] ?? 0 );
		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			$logo = (string) wp_get_attachment_image_url( $id, 'medium' );
		}
		$view = self::colours( $design, $primary, $accent ) + array(
			'body_html' => self::sections( $design, $provider, $brief, $facts ),
			'logo'      => $logo,
			'styles'    => self::styles( $design ),
			'initials'  => self::initials( '' !== $name ? $name : (string) ( $facts['name'] ?? '' ) ),
			'label'     => '' !== $name ? $name : (string) ( $facts['name'] ?? $design->name() ),
			'language'  => get_bloginfo( 'language' ),
			'slug'      => $design->slug(),
		);

		return WPBun_AI_Builder_Wizard_Parts::view( 'preview', $view );
	}

	/**
	 * The colours of the page: every colour token of the design as a custom property (`vars`), and the two of the
	 * button.
	 *
	 * @param WPBun_AI_Builder_Design $design  The template.
	 * @param string|null             $primary The main colour chosen, or null.
	 * @param string|null             $accent  The second colour chosen, or null.
	 */
	private static function colours( WPBun_AI_Builder_Design $design, $primary, $accent ): array {
		// The colours: every colour token of the design, after the brand step's rules (Brand_Palette), as the presets
		// the design's stylesheet reads. Without a choice the design's own values stand.
		$colours = WPBun_AI_Builder_Brand_Palette::apply( $design->generated( 'tokens' ), $primary, $accent );
		$vars    = '';
		foreach ( (array) ( $colours['colors'] ?? array() ) as $token => $hex ) {
			$hex = WPBun_AI_Builder_Colour::hex( $hex );
			if ( null !== $hex && 1 === preg_match( '/^[a-z0-9-]+$/', (string) $token ) ) {
				$vars .= '--wp--preset--color--' . $token . ':' . $hex . ';';
			}
		}
		$button     = (string) ( $colours['colors']['button'] ?? ( $primary ?? '#1a6fe0' ) );
		$button_ink = (string) ( $colours['colors']['button-ink'] ?? '#ffffff' );

		return array(
			'vars'       => $vars,
			'button'     => (string) WPBun_AI_Builder_Colour::hex( $button ),
			'button_ink' => (string) WPBun_AI_Builder_Colour::hex( $button_ink ),
		);
	}

	/**
	 * The first sections of the home page, rendered by WordPress's block renderer: the same markup the build saves.
	 *
	 * @param WPBun_AI_Builder_Design           $design   The template.
	 * @param WPBun_AI_Builder_Content_Provider $provider Where the words come from.
	 * @param array                             $brief    The brief the preview is drawn for.
	 * @param array                             $facts    The facts of the site.
	 */
	private static function sections( WPBun_AI_Builder_Design $design, $provider, array $brief, array $facts ): string {
		$pages = $provider->pages( $design, $brief );
		$home  = array();
		foreach ( is_array( $pages ) ? $pages : array() as $page ) {
			if ( ! empty( $page['front_page'] ) ) {
				$home = $page;
				break;
			}
		}
		$photos = WPBun_AI_Builder_Designs::bundled_photos( $design );
		$body   = '';
		foreach ( array_slice( (array) ( $home['sections'] ?? array() ), 0, self::SECTIONS ) as $section ) {
			if ( ! is_array( $section ) || ! is_string( $section['pattern'] ?? null ) ) {
				continue;
			}
			$result = WPBun_AI_Builder_Designs::render( $design, $section['pattern'], (array) ( $section['content'] ?? array() ), $facts, $photos, (string) ( $section['key'] ?? '' ), (string) ( $section['anchor'] ?? '' ) );
			if ( array() === $result['errors'] ) {
				$body .= do_blocks( $result['markup'] );
			}
		}

		return $body;
	}

	/**
	 * The addresses of the stylesheets the page loads: WordPress's blocks and the template's own.
	 *
	 * @param WPBun_AI_Builder_Design $design The template.
	 */
	private static function styles( WPBun_AI_Builder_Design $design ): array {
		$base   = WPBun_AI_Builder_Assets::base();
		$styles = array( includes_url( 'css/dist/block-library/style.min.css' ) );
		if ( is_file( $design->dir() . '/design.css' ) ) {
			$styles[] = $base . '/blocks-adapter.css?ver=' . WPBun_AI_Builder_Assets::plain();
			$styles[] = $design->file_url( 'design.css' ) . '?ver=' . rawurlencode( '' !== $design->version() ? $design->version() : WPBun_AI_Builder_Assets::plain() );
		} elseif ( is_file( $design->dir() . '/style.css' ) ) {
			$styles[] = $design->file_url( 'style.css' ) . '?ver=' . rawurlencode( '' !== $design->version() ? $design->version() : WPBun_AI_Builder_Assets::plain() );
		}

		return $styles;
	}

	/**
	 * Send the page (from the admin-ajax request).
	 *
	 * @param array $args See html().
	 */
	public static function send( array $args ): void {
		$html = self::html( $args );
		nocache_headers();
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Content-Type: text/html; charset=utf-8' );
		if ( '' === $html ) {
			status_header( 404 );
			echo esc_html__( 'This template is not in the plugin.', 'wpbun-ai-builder' );
			return;
		}
		status_header( 200 );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in html().
	}

	/**
	 * Up to two capital letters of a name.
	 *
	 * @param string $name The name.
	 */
	public static function initials( string $name ): string {
		$words = preg_split( '/[\s\-_&]+/u', trim( $name ), -1, PREG_SPLIT_NO_EMPTY );
		$out   = '';
		foreach ( array_slice( is_array( $words ) ? $words : array(), 0, 2 ) as $word ) {
			$out .= function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $word, 0, 1, 'UTF-8' ), 'UTF-8' ) : strtoupper( substr( $word, 0, 1 ) );
		}

		return '' === $out ? 'W' : $out;
	}
}
