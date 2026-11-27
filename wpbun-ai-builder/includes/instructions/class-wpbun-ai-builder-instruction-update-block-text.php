<?php
/**
 * update_block_text: change the words of one heading, paragraph, list item or button of a page.
 *
 * The change starts from the page as it is now, so edits made by hand stay. No pattern is built again.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction update_block_text.
 */
final class WPBun_AI_Builder_Instruction_Update_Block_Text implements WPBun_AI_Builder_Instruction {

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		$page = get_page_by_path( $in['page'], OBJECT, 'page' );
		if ( ! $page instanceof WP_Post || 'trash' === $page->post_status ) {
			/* translators: %s: page address. */
			return new WP_Error( 'wpbun_page_not_found', sprintf( __( 'There is no page at %s.', 'wpbun-ai-builder' ), $in['page'] ) );
		}
		if ( ! current_user_can( 'edit_post', $page->ID ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to edit this page.', 'wpbun-ai-builder' ) );
		}

		$replaced = WPBun_AI_Builder_Blocks::replace_text( $page->post_content, $in['key'], esc_html( $in['text'] ) );
		if ( 0 === $replaced['count'] ) {
			/* translators: 1: text key, 2: page address. */
			return new WP_Error( 'wpbun_key_not_found', sprintf( __( 'The page %2$s has no text with the key %1$s. It may have been removed in the editor.', 'wpbun-ai-builder' ), $in['key'], $in['page'] ) );
		}
		if ( array() !== WPBun_AI_Builder_Blocks::check( $replaced['markup'] )['errors'] ) {
			return new WP_Error( 'wpbun_bad_markup', 'The page would not open in the editor after this change, so nothing was saved.' );
		}
		if ( $dry || $replaced['markup'] === $page->post_content ) {
			return array( 'changed' => false );
		}

		$saved = wp_update_post(
			wp_slash(
				array(
					'ID'           => $page->ID,
					'post_content' => $replaced['markup'],
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return array(
			'changed' => true,
			'page'    => $page->ID,
			'blocks'  => $replaced['count'],
			'undo'    => array(
				'page'    => $page->ID,
				'content' => $page->post_content,
				'title'   => $page->post_title,
				'status'  => $page->post_status,
				'hash'    => $this->fingerprint( $page ),
			),
		);
	}

	/**
	 * Keep the page's fingerprint in step with the change: a page nobody edited by hand stays "not edited" after
	 * it, an edited one stays edited.
	 *
	 * @param WP_Post $page The page as it was before the change.
	 * @return string The fingerprint it had, for undo.
	 */
	private function fingerprint( WP_Post $page ): string {
		$hash = (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_HASH, true );
		// The page is no longer what create_page sent.
		delete_post_meta( $page->ID, WPBun_AI_Builder_Options::META_SENT );
		if ( md5( $page->post_content ) === $hash ) {
			update_post_meta( $page->ID, WPBun_AI_Builder_Options::META_HASH, md5( (string) get_post_field( 'post_content', $page->ID, 'raw' ) ) );
		}

		return $hash;
	}
}
