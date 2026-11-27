<?php
/**
 * Options of the header and footer that hold across every design: how wide the logo is drawn, whether the footer
 * shows it, a header that stays at the top while the visitor scrolls, and a top bar above the header with a line
 * of text and a phone link. Kept in one option (set_site `parts`) and applied each time the plugin writes the
 * design's header or footer (WPBun_AI_Builder_Site_Parts::write_part), so the part stays the plugin's: a page that
 * goes live later still updates the footer's links. Markup a person wrote (set_component, the Site Editor) is
 * never touched.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Header and footer options.
 */
final class WPBun_AI_Builder_Part_Options {

	/**
	 * The fields.
	 */
	const FIELDS = array( 'logo_width', 'footer_logo', 'sticky_header', 'top_bar' );

	/**
	 * Kept beside the fields, set only by set_menu (place "footer"): the menu the footer's links come from
	 * (WPBun_AI_Builder_Menu::footer_menu()). In this option so a version of the history holds it.
	 */
	const FOOTER_MENU = 'footer_menu';

	/**
	 * The handle the front-end styles of these options hang on.
	 */
	const STYLE = 'wpbun-ai-builder-part-options';

	/**
	 * The options as stored.
	 *
	 * @return array
	 */
	public static function stored(): array {
		$stored = get_option( WPBun_AI_Builder_Options::PART_OPTIONS, array() );

		return is_array( $stored ) ? array_intersect_key( $stored, array_flip( array_merge( self::FIELDS, array( self::FOOTER_MENU ) ) ) ) : array();
	}

	/**
	 * Stored options with a change merged in: a null field is taken out.
	 *
	 * @param array $change The checked change.
	 * @return array
	 */
	public static function merged( array $change ): array {
		$out = array_merge( self::stored(), $change );

		return array_filter(
			$out,
			static function ( $value ) {
				return null !== $value;
			}
		);
	}

	/**
	 * The design's header or footer markup with the options applied.
	 *
	 * @param string     $part    `header` or `footer`.
	 * @param string     $markup  The markup as the design renders it.
	 * @param array|null $options The options; the stored ones when null.
	 * @return string
	 */
	public static function apply( string $part, string $markup, $options = null ): string {
		$options = is_array( $options ) ? $options : self::stored();
		if ( isset( $options['logo_width'] ) ) {
			$markup = self::logo_width( $markup, (int) $options['logo_width'] );
		}
		if ( 'footer' === $part && false === ( $options['footer_logo'] ?? true ) ) {
			$markup = (string) preg_replace( '#<!-- wp:site-logo(?: \{[^}]*\})? /-->\s*#', '', $markup );
		}
		if ( 'header' !== $part ) {
			return $markup;
		}
		if ( ! empty( $options['sticky_header'] ) ) {
			$markup = self::add_class( $markup, 'wpbun-sticky-header' );
		}
		if ( is_array( $options['top_bar'] ?? null ) ) {
			$markup = (string) preg_replace( '#^(\s*<!-- wp:group\b[^\n]*?-->\s*<div\b[^>]*>)#', '$1' . self::bar( $options['top_bar'] ), $markup, 1 );
		}

		return $markup;
	}

	/**
	 * Markup with every site-logo block at a width.
	 *
	 * @param string $markup Block markup.
	 * @param int    $width  Pixels.
	 * @return string
	 */
	public static function logo_width( string $markup, int $width ): string {
		$markup = (string) preg_replace( '#(<!-- wp:site-logo \{[^}]*"width":)\d+#', '${1}' . $width, $markup );
		$markup = (string) preg_replace( '#(<!-- wp:site-logo \{)(?![^}]*"width":)#', '${1}"width":' . $width . ',', $markup );

		return (string) preg_replace( '#<!-- wp:site-logo /-->#', '<!-- wp:site-logo {"width":' . $width . '} /-->', $markup );
	}

	/**
	 * The root group with one class more, in its comment and on its div.
	 *
	 * @param string $markup The markup.
	 * @param string $class  The class.
	 * @return string
	 */
	private static function add_class( string $markup, string $class ): string {
		$markup = (string) preg_replace( '#^(\s*<!-- wp:group \{"className":")#', '${1}' . $class . ' ', $markup, 1, $count );
		if ( 0 === $count ) {
			$markup = (string) preg_replace( '#^(\s*<!-- wp:group) (\{)#', '$1 {"className":"' . $class . '",', $markup, 1, $count );
		}
		if ( 0 === $count ) {
			$markup = (string) preg_replace( '#^(\s*<!-- wp:group)( /?-->|-->)#', '$1 {"className":"' . $class . '"}$2', $markup, 1, $count );
		}

		return 0 === $count ? $markup : (string) preg_replace( '#(<div class="wp-block-group)#', '$1 ' . $class, $markup, 1 );
	}

	/**
	 * The top bar as blocks: a group with a paragraph, the phone link and a link.
	 *
	 * @param array $bar The bar.
	 * @return string
	 */
	private static function bar( array $bar ): string {
		$items = array( '<span class="wpbun-top-bar__text">' . esc_html( (string) $bar['text'] ) . '</span>' );
		if ( ! empty( $bar['phone'] ) ) {
			$items[] = '<a class="wpbun-top-bar__phone" href="tel:' . esc_attr( (string) preg_replace( '/[^0-9+]/', '', (string) $bar['phone'] ) ) . '">' . esc_html( (string) $bar['phone'] ) . '</a>';
		}
		if ( ! empty( $bar['link'] ) ) {
			$items[] = '<a class="wpbun-top-bar__link" href="' . esc_url( (string) $bar['link'] ) . '">' . esc_html( (string) $bar['link_text'] ) . '</a>';
		}

		return '<!-- wp:group {"className":"wpbun-top-bar","layout":{"type":"default"}} -->' . "\n"
			. '<div class="wp-block-group wpbun-top-bar"><!-- wp:paragraph {"className":"wpbun-top-bar__line"} -->' . "\n"
			. '<p class="wpbun-top-bar__line">' . implode( ' ', $items ) . '</p>' . "\n"
			. '<!-- /wp:paragraph --></div>' . "\n" . '<!-- /wp:group -->' . "\n\n";
	}

	/**
	 * The styles of a sticky header and a top bar, printed on the site when one is used. Weightless where a design
	 * may want to draw its own; the colours follow the design's text and background.
	 */
	public static function enqueue(): void {
		$options = self::stored();
		$css     = '';
		if ( ! empty( $options['sticky_header'] ) ) {
			// The template part around the header is what sticks: the group inside it is only as tall as itself. The
			// header's own element is named too, so a header written by hand (without the class) sticks as well.
			$at   = '.wp-site-blocks > header.wp-block-template-part,.wp-site-blocks > header:has(.wpbun-sticky-header),.wp-site-blocks > .wp-block-template-part:has(.wpbun-sticky-header)';
			$bar  = '.admin-bar .wp-site-blocks > header.wp-block-template-part,.admin-bar .wp-site-blocks > header:has(.wpbun-sticky-header),.admin-bar .wp-site-blocks > .wp-block-template-part:has(.wpbun-sticky-header)';
			$css .= $at . '{position:sticky;top:0;z-index:40}'
				. $bar . '{top:var(--wp-admin--admin-bar--height,32px)}'
				// Below 600 px WordPress's admin bar scrolls away with the page.
				. '@media (max-width:600px){' . $bar . '{top:0}}';
		}
		if ( is_array( $options['top_bar'] ?? null ) ) {
			$css .= ':where(.wpbun-top-bar){padding:8px 24px;font-size:0.875rem;line-height:1.4;text-align:center;color:var(--color-surface,#fff);background:var(--color-ink,#111827)}'
				. ':where(.wpbun-top-bar) p{margin:0}'
				. ':where(.wpbun-top-bar) a{margin-left:12px;white-space:nowrap;color:inherit;font-weight:600;text-decoration:underline;text-underline-offset:3px}';
		}
		if ( '' === $css ) {
			return;
		}
		wp_register_style( self::STYLE, false, array(), WPBUN_AI_BUILDER_VERSION );
		wp_enqueue_style( self::STYLE );
		wp_add_inline_style( self::STYLE, $css );
	}
}
