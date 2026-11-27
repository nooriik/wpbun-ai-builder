<?php
/**
 * The SEO panel of the block editor's document settings (assets/build/editor-seo-panel.js): the script, and what
 * it is told about the fields.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The block editor's SEO panel.
 */
final class WPBun_AI_Builder_Seo_Editor_Assets {

	/**
	 * Load the panel on the editor of a post type that carries the fields.
	 */
	public static function enqueue(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$type   = $screen && isset( $screen->post_type ) ? (string) $screen->post_type : '';
		if ( ! in_array( $type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ) {
			return;
		}
		$file = WPBun_AI_Builder_Assets::path( 'editor-seo-panel.js' );
		wp_enqueue_script(
			'wpbun-ai-builder-editor-seo',
			WPBun_AI_Builder_Assets::url( 'editor-seo-panel.js' ),
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-data', 'wp-components', 'wp-core-data', 'wp-i18n' ),
			WPBUN_AI_BUILDER_VERSION . '-' . (string) ( is_file( $file ) ? filemtime( $file ) : 0 ),
			true
		);
		$keys = array();
		foreach ( WPBun_AI_Builder_Seo_Fields::FIELDS as $field => $def ) {
			$keys[ $field ] = $def[0];
		}
		wp_add_inline_script(
			'wpbun-ai-builder-editor-seo',
			'window.wpbunAiBuilderSeo = ' . wp_json_encode(
				array(
					'keys'        => $keys,
					'titleMax'    => WPBun_AI_Builder_Seo_Text::TITLE_CHARS,
					'descMax'     => WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS,
					'otherPlugin' => WPBun_AI_Builder_Seo::other_plugin(),
					'types'       => WPBun_AI_Builder_Seo_Fields::post_types(),
				)
			) . ';',
			'before'
		);
	}
}
