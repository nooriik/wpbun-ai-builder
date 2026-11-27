<?php
/**
 * The check of the block markup a site file brings: the same rules the MCP server holds custom sections to, for
 * what may never reach a site through a file. No script, frame, object, form field outside the contact form block,
 * no event attribute, no script or data address, no inline style that reaches outside the page; every block must
 * be one this site has (else the add-on it needs is missing); a custom section's stylesheet passes the custom
 * sections' CSS check, a cloned page's stylesheet the clone's.
 *
 * Global styles and the font library's JSON go through WordPress's own filter for people without unfiltered_html
 * (WP_Theme_JSON::remove_insecure_properties).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Markup checks.
 */
final class WPBun_AI_Builder_Transfer_Markup {

	/**
	 * Refused anywhere in markup, with the reason (%s: what was found).
	 */
	const BANNED = array(
		'#<\s*/?\s*(script|iframe|object|embed|style|link|meta|base|form|input|textarea|select|math|frame|frameset|applet|template|noscript|portal)\b#i' => 'the element <%s>',
		'#<[^>]*\s(on[a-z]+)\s*=#i' => 'the event attribute %s',
		'#(?:href|src|action|poster|srcset|xlink:href|formaction)\s*=\s*["\']?\s*((?:javascript|vbscript|data|file|blob)\s*:)#i' => 'an address that starts with %s',
		'#<[^>]*\sstyle\s*=\s*"[^"]*(expression|behavior|@import|javascript:|-moz-binding)#i' => 'an inline style with %s',
	);

	/**
	 * Blocks a page may hold whatever this site has registered: the comment form's parts are fine, the rest must be
	 * registered.
	 *
	 * @param string $name A block's name.
	 */
	private static function known( string $name ): bool {
		$full = false === strpos( $name, '/' ) ? 'core/' . $name : $name;

		return class_exists( 'WP_Block_Type_Registry' ) && WP_Block_Type_Registry::get_instance()->is_registered( $full );
	}

	/**
	 * Why a piece of markup may not be written, or ''.
	 *
	 * @param string $markup The post's content.
	 * @return string
	 */
	public static function why( string $markup ): string {
		foreach ( self::BANNED as $pattern => $reason ) {
			if ( 1 === preg_match( $pattern, $markup, $m ) ) {
				/* translators: %s: what was found, such as "the element <script>". */
				return sprintf( __( 'it holds %s, which a site file may not bring', 'wpbun-ai-builder' ), sprintf( $reason, strtolower( $m[1] ) ) );
			}
		}
		preg_match_all( '#<!--\s+wp:([a-z][a-z0-9-]*/)?([a-z][a-z0-9-]*)[\s/]#', $markup, $found, PREG_SET_ORDER );
		$names = array();
		foreach ( $found as $block ) {
			$names[ ( '' === $block[1] ? '' : $block[1] ) . $block[2] ] = true;
		}
		foreach ( array_keys( $names ) as $name ) {
			if ( ! self::known( (string) $name ) ) {
				/* translators: %s: a block name. */
				return sprintf( __( 'it uses the block %s, which this site does not have (an add-on may be missing)', 'wpbun-ai-builder' ), $name );
			}
		}

		return self::why_css( $markup );
	}

	/**
	 * The stylesheets custom sections keep in their metadata.
	 *
	 * @param string $markup The markup.
	 */
	private static function why_css( string $markup ): string {
		if ( false === strpos( $markup, 'wpbunCss' ) ) {
			return '';
		}
		$why = '';
		foreach ( self::css_of( parse_blocks( $markup ) ) as $css ) {
			$why = '' !== $why ? $why : WPBun_AI_Builder_Protocol2_Custom_Css::why( $css );
		}

		/* translators: %s: what is wrong with the stylesheet. */
		return '' === $why ? '' : sprintf( __( 'the stylesheet of a custom section is refused: %s', 'wpbun-ai-builder' ), $why );
	}

	/**
	 * Every stylesheet in the blocks' metadata.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return string[]
	 */
	private static function css_of( array $blocks ): array {
		$out = array();
		foreach ( $blocks as $block ) {
			if ( is_string( $block['attrs']['metadata']['wpbunCss'] ?? null ) ) {
				$out[] = $block['attrs']['metadata']['wpbunCss'];
			}
			$out = array_merge( $out, self::css_of( (array) ( $block['innerBlocks'] ?? array() ) ) );
		}

		return $out;
	}

	/**
	 * Why a whole row of the part `content` may not be written, or ''.
	 *
	 * @param array $row The row.
	 */
	public static function why_row( array $row ): string {
		$type = (string) $row['type'];
		if ( in_array( $type, array( 'wp_global_styles', 'wp_font_family', 'wp_font_face' ), true ) ) {
			return is_array( json_decode( (string) $row['content'], true ) ) || '' === trim( (string) $row['content'] ) ? '' : __( 'its settings are not valid JSON', 'wpbun-ai-builder' );
		}
		$why = self::why( (string) $row['content'] );
		$css = $row['meta']['_wpbun_clone_css'] ?? null;
		if ( '' === $why && is_string( $css ) && '' !== $css && class_exists( 'WPBun_AI_Builder_Clone_Check' ) ) {
			$why = WPBun_AI_Builder_Clone_Check::css( $css );
		}
		foreach ( array( 'title', 'excerpt' ) as $field ) {
			$why = '' !== $why ? $why : self::why( (string) ( $row[ $field ] ?? '' ) );
		}

		return $why;
	}

	/**
	 * Global styles or a font's settings, made safe the way WordPress makes them for a person without
	 * unfiltered_html.
	 *
	 * @param string $json The JSON text.
	 * @return string
	 */
	public static function safe_json( string $json ): string {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) ) {
			return '';
		}
		if ( isset( $data['settings'] ) || isset( $data['styles'] ) ) {
			$data = WP_Theme_JSON::remove_insecure_properties( $data );
			if ( ! isset( $data['version'] ) && class_exists( 'WP_Theme_JSON' ) ) {
				$data['version'] = WP_Theme_JSON::LATEST_SCHEMA;
			}
			$data['isGlobalStylesUserThemeJSON'] = true;
		}

		return (string) wp_json_encode( $data );
	}
}
