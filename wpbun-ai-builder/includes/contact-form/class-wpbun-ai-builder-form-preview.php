<?php
/**
 * The contact form in the preview of Edit with WPBun: its words are marked so they can be typed over, and a text
 * typed over is put back into the block's attributes.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The words of a form in the preview.
 */
final class WPBun_AI_Builder_Form_Preview {

	/**
	 * The mark of a block being drawn in the preview (WPBun_AI_Builder_Page_Outline::marked), or null outside it.
	 *
	 * @param mixed $block The block.
	 * @return array|null
	 */
	public static function mark( $block ) {
		return $block instanceof WP_Block && is_array( $block->parsed_block['attrs']['wpbunMark'] ?? null ) ? $block->parsed_block['attrs']['wpbunMark'] : null;
	}

	/**
	 * A text of the form, marked so it can be typed over in the preview of Edit with WPBun. Outside the preview,
	 * the escaped text.
	 *
	 * @param array|null $mark The block's mark, or null.
	 * @param string     $name The attribute.
	 * @param string     $text The text.
	 */
	public static function text( $mark, string $name, string $text ): string {
		$html = esc_html( $text );
		if ( ! is_array( $mark ) || ! isset( $mark['ref'], $mark['target'] ) || ! method_exists( 'WPBun_AI_Builder_Edit_Preview', 'add_text' ) ) {
			return $html;
		}
		$target = (string) $mark['target'];
		if ( 'page' !== $target || ! WPBun_AI_Builder_Edit_Preview::add_text( $target, $mark['ref'] . '#' . $name, $html, WPBun_AI_Builder_Edit_Inline::was( $html ) ) ) {
			return $html;
		}
		$labels = array(
			'submitLabel' => __( 'Contact form: button', 'wpbun-ai-builder' ),
			'successNote' => __( 'Contact form: message after sending', 'wpbun-ai-builder' ),
			'privacyNote' => __( 'Contact form: privacy line', 'wpbun-ai-builder' ),
		);

		return '<span class="wpbun-form__text" data-wpbun-edit="plain" data-wpbun-target="' . esc_attr( $target ) . '" data-wpbun-ref="' . esc_attr( $mark['ref'] . '#' . $name ) . '" data-wpbun-section="' . esc_attr( (string) ( $mark['section'] ?? '' ) ) . '" data-wpbun-kind="form text" data-wpbun-label="' . esc_attr( $labels[ $name ] ?? __( 'Contact form: label', 'wpbun-ai-builder' ) ) . '">' . $html . '</span>';
	}

	/**
	 * A text of a form typed over in the preview (WPBun_AI_Builder_Edit_Inline::save, refs `<block ref>#<attribute>`).
	 *
	 * @param array  $block The parsed block.
	 * @param string $name  The attribute.
	 * @param string $html  What was typed.
	 * @param string $was   The fingerprint of the words that were typed over.
	 * @return array|WP_Error|null `block` (the changed block, or null when nothing changed), `html`, `change`; null
	 *                             when the ref does not name a text of a form, or the words changed meanwhile.
	 */
	public static function inline_edit( array $block, string $name, string $html, string $was ) {
		if ( WPBun_AI_Builder_Contact_Form::NAME !== ( $block['blockName'] ?? '' ) || ! isset( WPBun_AI_Builder_Contact_Form::TEXTS[ $name ] ) ) {
			return null;
		}
		$settings = WPBun_AI_Builder_Form_Settings::settings( $block['attrs'] ?? array() );
		$old      = esc_html( $settings[ $name ] );
		if ( ! hash_equals( WPBun_AI_Builder_Edit_Inline::was( $old ), $was ) ) {
			return null;
		}
		$text = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( array( '<br>', '<br/>', '<br />' ), ' ', $html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		if ( '' === $text ) {
			return new WP_Error( 'wpbun_empty_text', __( 'A text cannot be left empty, so nothing was saved. Type something, or press Escape in that text to get the old words back.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		$text = WPBun_AI_Builder_Text::cut( $text, WPBun_AI_Builder_Contact_Form::TEXTS[ $name ] );
		$new  = esc_html( $text );
		if ( $new === $old ) {
			return array(
				'block'  => null,
				'html'   => $old,
				'change' => '',
			);
		}
		$block['attrs']          = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
		$block['attrs'][ $name ] = $text;

		return array(
			'block'  => $block,
			'html'   => $new,
			/* translators: 1: the old words, 2: the new words. */
			'change' => sprintf( __( 'Contact form: “%1$s” is now “%2$s”', 'wpbun-ai-builder' ), $settings[ $name ], $text ),
		);
	}
}
