<?php
/**
 * Round 11, the site clone: the styles of a clone, on the site and in the editor. The plugin's own `clone.css` (the
 * reset every cloned section stands on) first, then, inline: the fonts the clone hosts, the stylesheet of the
 * cloned header and footer, and the stylesheet of the page that is shown. Every rule was checked when it was stored
 * (WPBun_AI_Builder_Clone_Check::css) and stands under `.wpbun-clone`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prints the styles of a clone.
 */
final class WPBun_AI_Builder_Clone_Styles {

	const HANDLE = 'wpbun-ai-builder-clone';

	/**
	 * The hook: `enqueue_block_assets`, so the editor's canvas gets the same styles as the site.
	 */
	public static function boot(): void {
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue' ), 20 );
	}

	/**
	 * Print the styles when this site holds a clone.
	 */
	public static function enqueue(): void {
		$state = WPBun_AI_Builder_Clone_State::get();
		if ( empty( $state['built'] ) ) {
			return;
		}
		wp_enqueue_style( self::HANDLE, WPBun_AI_Builder_Assets::url( 'clone.css' ), array(), WPBun_AI_Builder_Assets::version( 'clone.css' ) );
		$faces = is_array( $state['fonts'] ?? null ) ? $state['fonts'] : array();
		$page  = '';
		$post  = get_post();
		if ( $post instanceof WP_Post && ( is_admin() || is_singular() ) ) {
			$page = (string) get_post_meta( $post->ID, WPBun_AI_Builder_Clone_Pages::META_CSS, true );
			$own  = get_post_meta( $post->ID, WPBun_AI_Builder_Clone_Pages::META_FONTS, true );
			$seen = array_column( $faces, 'key' );
			// The faces only this page uses, after the site's (the header's and the footer's).
			foreach ( is_array( $own ) ? $own : array() as $face ) {
				if ( is_array( $face ) && ! in_array( $face['key'] ?? '', $seen, true ) && count( $faces ) < 16 ) {
					$faces[] = $face;
				}
			}
		}
		$css = self::faces( $faces ) . (string) ( $state['css']['header'] ?? '' ) . (string) ( $state['css']['footer'] ?? '' ) . $page;
		if ( '' !== $css ) {
			// Checked when stored; a `<` cannot be in it, and is taken out here once more.
			wp_add_inline_style( self::HANDLE, str_replace( '<', '', $css ) );
		}
	}

	/**
	 * The `@font-face` rules of the fonts this site hosts for the clone.
	 *
	 * @param array[] $faces family, weight, style, range, url.
	 */
	public static function faces( array $faces ): string {
		$css = '';
		foreach ( WPBun_AI_Builder_Clone_Check::faces( $faces ) as $i => $face ) {
			$url = esc_url_raw( (string) ( $faces[ $i ]['url'] ?? '' ), array( 'http', 'https' ) );
			if ( '' === $url || 1 === preg_match( '/["\'()\\\\<>\s]/', $url ) ) {
				continue;
			}
			$css .= '@font-face{font-family:"' . $face['family'] . '";font-style:' . $face['style'] . ';font-weight:' . $face['weight'] . ';font-display:swap;src:url("' . $url . '") format("woff2")'
				. ( '' !== $face['range'] ? ';unicode-range:' . $face['range'] : '' ) . "}\n";
		}

		return $css;
	}
}
