<?php
/**
 * undo: take one change of the undo list back. What goes back, and how, is WPBun_AI_Builder_Undo_Restorer's.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction undo.
 */
final class WPBun_AI_Builder_Instruction_Undo implements WPBun_AI_Builder_Instruction {

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		$entry = null;
		foreach ( WPBun_AI_Builder_Undo_Log::entries() as $one ) {
			if ( ( $one['id'] ?? '' ) === $in['entry'] ) {
				$entry = $one;
				break;
			}
		}
		if ( null === $entry ) {
			return new WP_Error( 'wpbun_undo_not_found', __( 'That change is no longer in the undo list. The list keeps the last 20 changes.', 'wpbun-ai-builder' ) );
		}
		if ( ! empty( $entry['undone'] ) ) {
			return array( 'changed' => false );
		}
		// Taking a change back needs what making it needed.
		$needs = WPBun_AI_Builder_Instructions::CAPABILITIES[ $entry['do'] ] ?? 'manage_options';
		if ( ! current_user_can( $needs ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to undo this.', 'wpbun-ai-builder' ) );
		}
		if ( $dry ) {
			return array( 'changed' => false );
		}

		$failed = WPBun_AI_Builder_Undo_Restorer::restore( is_array( $entry['undo'] ?? null ) ? $entry['undo'] : array() );
		if ( is_wp_error( $failed ) ) {
			return $failed;
		}
		// The list is read again for the mark: the steps above may have changed it themselves (a turn of Edit with AI
		// takes back its own protocol-1 entries, each marked undone in the list). Writing the copy read at the start
		// lost those marks (audit 1), and a second undo of such an entry put old values back.
		WPBun_AI_Builder_Undo_Log::mark_undone( $in['entry'] );

		return array(
			'changed' => true,
			'undid'   => $entry['do'],
		);
	}
}
