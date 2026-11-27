<?php
/**
 * Which texts can be typed over in the preview of "Edit with AI": what the preview is told about one block (how
 * it is edited in place, or why it is not), the fingerprint of its stored words, and the blocks around it.
 *
 * The rules are written out in WPBun_AI_Builder_Edit_Inline, the door to this class.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * What a text is, for the inline edits.
 */
final class WPBun_AI_Builder_Inline_Texts {

	/**
	 * What the preview needs to know about one block: how it is edited in place, or why it is not.
	 *
	 * @param array    $block     A parsed block.
	 * @param string[] $ancestors The names of the blocks around it, outermost first.
	 * @return array `edit` (`self`: the block's own tag, `link`: the link of a button, `summary`: the summary of a
	 *               details block), `html` (the stored words), `was`, `breaks`; or `noedit` (a sentence); or empty
	 *               for a block that shows no words of its own.
	 */
	public static function about( array $block, array $ancestors = array() ): array {
		$name  = (string) ( $block['blockName'] ?? '' );
		$fixed = array(
			'core/site-title'   => __( 'The site name is the same on every page. Ask in the chat to change it.', 'wpbun-ai-builder' ),
			'core/site-tagline' => __( 'The tagline is the same on every page. Ask in the chat to change it.', 'wpbun-ai-builder' ),
			'core/site-logo'    => __( 'The logo cannot be changed here. Ask in the chat for another logo.', 'wpbun-ai-builder' ),
			'core/navigation'   => __( 'Menu links cannot be typed over. Ask in the chat to change the menu.', 'wpbun-ai-builder' ),
			'core/image'        => __( 'Pictures cannot be changed here. Ask in the chat for another picture.', 'wpbun-ai-builder' ),
		);
		if ( isset( $fixed[ $name ] ) ) {
			return array( 'noedit' => $fixed[ $name ] );
		}
		if ( ! isset( WPBun_AI_Builder_Page_Outline::TEXT_BLOCKS[ $name ] ) ) {
			return array();
		}
		$text = WPBun_AI_Builder_Page_Outline::words( $block );
		if ( null === $text ) {
			return array();
		}
		if ( array() !== array_intersect( $ancestors, WPBun_AI_Builder_Edit_Inline::REPEATERS ) ) {
			return array( 'noedit' => __( 'This text is repeated for every post or menu entry, so it cannot be typed over here. Open the page in the editor to change it.', 'wpbun-ai-builder' ) );
		}
		$bound = $block['attrs']['metadata']['bindings'] ?? array();
		if ( is_array( $bound ) && array() !== array_intersect( array_keys( $bound ), array( 'content', 'text', '__default' ) ) ) {
			return array( 'noedit' => __( 'WordPress fills in this text itself, so it cannot be typed over.', 'wpbun-ai-builder' ) );
		}
		if ( 'core/list-item' === $name && array() !== WPBun_AI_Builder_Page_Outline::real( (array) ( $block['innerBlocks'] ?? array() ) ) ) {
			return array( 'noedit' => __( 'This list item holds another list. Open the page in the editor to change it.', 'wpbun-ai-builder' ) );
		}
		if ( false !== strpos( $text, '[' ) && function_exists( 'has_shortcode' ) ) {
			foreach ( array_keys( (array) ( $GLOBALS['shortcode_tags'] ?? array() ) ) as $tag ) {
				if ( has_shortcode( $text, (string) $tag ) ) {
					return array( 'noedit' => __( 'This text holds a shortcode. Open the page in the editor to change it.', 'wpbun-ai-builder' ) );
				}
			}
		}

		return array(
			'edit'   => 'core/button' === $name ? 'link' : ( 'core/details' === $name ? 'summary' : 'self' ),
			'html'   => $text,
			'was'    => self::was( $text ),
			'breaks' => in_array( $name, WPBun_AI_Builder_Edit_Inline::BREAKS, true ),
		);
	}

	/**
	 * The fingerprint of a block's stored words: an edit names the words it was typed over with it.
	 *
	 * @param string $text The stored words.
	 */
	public static function was( string $text ): string {
		return substr( md5( $text ), 0, 16 );
	}

	/**
	 * Whether a text has words: something left when the tags and spaces are gone.
	 *
	 * @param string $html A text.
	 */
	public static function has_words( string $html ): bool {
		return '' !== trim( str_replace( array( '&nbsp;', "\xC2\xA0" ), ' ', (string) preg_replace( '/<[^>]*>/', '', $html ) ) );
	}

	/**
	 * The names of the blocks around a block.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param int[] $path   Where the block is.
	 * @return string[]
	 */
	public static function ancestors( array $blocks, array $path ): array {
		$names = array();
		array_pop( $path );
		foreach ( $path as $i ) {
			if ( ! isset( $blocks[ $i ] ) ) {
				break;
			}
			$names[] = (string) ( $blocks[ $i ]['blockName'] ?? '' );
			$blocks  = (array) ( $blocks[ $i ]['innerBlocks'] ?? array() );
		}

		return $names;
	}
}
