<?php
/**
 * The files of the active design a page loads: its stylesheet on the site and in the editor, and the scripts for
 * its sliders and tabs on the site. WPBun_AI_Builder_Plugin::enqueue_design, on `enqueue_block_assets`, hands on to
 * enqueue().
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stylesheet and scripts of the active design.
 */
final class WPBun_AI_Builder_Design_Assets {

	/**
	 * The active design's stylesheet (front end and editor) and the small script for its sliders and tabs (front
	 * end only: in the editor every card and tab stays visible so it can be edited).
	 */
	public static function enqueue(): void {
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		// The design's files are served from its own folder (a downloaded design: under uploads), with its version
		// in the address, so a newer version of the template is never mixed with a cached older file.
		$ver = '' === $design->version() ? WPBUN_AI_BUILDER_VERSION : $design->version();
		// design.css is the design's Tailwind build (made at packaging time, see the design's tailwind.css) and goes
		// with the shared adapter for core blocks. Until a design has one, its hand-written style.css stands in.
		// This hook runs on the site and inside the editor, so both show the same stylesheet.
		if ( is_file( $design->dir() . '/design.css' ) ) {
			wp_enqueue_style( 'wpbun-ai-builder-adapter', $base . '/blocks-adapter.css', array(), WPBUN_AI_BUILDER_VERSION );
			wp_enqueue_style( 'wpbun-ai-builder-design', $design->file_url( 'design.css' ), array( 'wpbun-ai-builder-adapter' ), $ver );
		} elseif ( is_file( $design->dir() . '/style.css' ) ) {
			wp_enqueue_style( 'wpbun-ai-builder-design', $design->file_url( 'style.css' ), array(), $ver );
		}
		if ( is_admin() ) {
			self::editor_title_style();
		}
		if ( ! is_admin() ) {
			wp_enqueue_script( 'wpbun-ai-builder-view', $base . '/view.js', array(), WPBUN_AI_BUILDER_VERSION, true );
			// A sticky header and a top bar (header and footer options) carry a few lines of style.
			WPBun_AI_Builder_Part_Options::enqueue();
			// The design's own script (slider, tabs, reviews). Without it those sections stay in their no-script state.
			if ( is_file( $design->dir() . '/view.js' ) ) {
				wp_enqueue_script( 'wpbun-ai-builder-design-view', $design->file_url( 'view.js' ), array(), $ver, true );
			}
		}
	}

	/**
	 * In the editor, a built page that uses the template without a title ("Full width, no title") still gets the
	 * editor's large title field above the first section, which the site never shows. It becomes a small field
	 * with a note that says so. The title is still editable: it names the page in menus and in the browser tab.
	 */
	private static function editor_title_style(): void {
		$post = get_post();
		if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || 'wpbun-canvas' !== get_page_template_slug( $post )
			|| '' === (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_PAGE, true ) || ! wp_style_is( 'wpbun-ai-builder-adapter', 'enqueued' ) ) {
			return;
		}
		// The note is text in a CSS string: backslashes, quotes and line ends are taken out, nothing else can end it.
		$note = (string) preg_replace( '/[\\\\"\'<>\r\n]/', '', __( 'Page title. Not shown on this page: it names the page in menus and in the browser tab.', 'wpbun-ai-builder' ) );
		$css  = '.editor-styles-wrapper .editor-visual-editor__post-title-wrapper,.editor-styles-wrapper .edit-post-visual-editor__post-title-wrapper{margin:0;padding:12px 24px;background:#f6f7f7;border-bottom:1px solid #dcdcde;}'
			. '.editor-styles-wrapper .editor-visual-editor__post-title-wrapper::before,.editor-styles-wrapper .edit-post-visual-editor__post-title-wrapper::before{content:"' . $note . '";display:block;margin-bottom:4px;font:400 12px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#50575e;}'
			. '.editor-styles-wrapper .editor-visual-editor__post-title-wrapper .editor-post-title,.editor-styles-wrapper .edit-post-visual-editor__post-title-wrapper .editor-post-title{margin:0;max-width:none;font:600 16px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#1d2327;text-align:start;}';
		wp_add_inline_style( 'wpbun-ai-builder-adapter', $css );
	}
}
