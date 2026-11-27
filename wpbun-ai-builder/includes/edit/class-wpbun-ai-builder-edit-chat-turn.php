<?php
/**
 * The instructions of one chat answer of "Edit with AI", carried out as one turn of protocol 2: the version it
 * becomes, what the screen is told when the plugin refused or took the turn back, and what it is told when the
 * turn changed something (the changes, the content to check with the editor's own code, the pages to open).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * One turn of the chat.
 */
final class WPBun_AI_Builder_Edit_Chat_Turn {

	/**
	 * The codes of protocol 2 the chat has a sentence of its own for.
	 */
	const KNOWN = array(
		'key_not_found'    => 'nothing_matched',
		'anchor_not_found' => 'nothing_matched',
		'page_not_found'   => 'nothing_matched',
		'page_changed'     => 'page_changed',
		'forbidden'        => 'forbidden',
	);

	/**
	 * The refusals the plugin words for the customer itself (a page in the way, the site not live yet).
	 */
	const WORDED = array( 'page_exists', 'site_not_live', 'last_section', 'not_built', 'no_design', 'bad_image', 'not_block_theme', 'page_uses_builder', 'nothing_built' );

	/**
	 * Carry the instructions out as one turn. The version this turn becomes is the AI's, made from this page, and
	 * named by what was asked.
	 *
	 * @param array                        $instructions The instructions of WPBun's answer.
	 * @param WPBun_AI_Builder_Edit_Target $target       The open page.
	 * @param string                       $message      What the user asked.
	 * @return array The answer of protocol 2.
	 */
	public static function apply( array $instructions, WPBun_AI_Builder_Edit_Target $target, string $message ): array {
		WPBun_AI_Builder_Edit_History::context(
			array(
				'by'      => 'ai',
				'origin'  => $target->id(),
				'summary' => $message,
			)
		);
		$applied = WPBun_AI_Builder_Protocol2::handle(
			array(
				'protocol'     => WPBun_AI_Builder_Protocol2::PROTOCOL,
				'id'           => 'chat-' . bin2hex( random_bytes( 8 ) ),
				'instructions' => $instructions,
			)
		);
		WPBun_AI_Builder_Edit_History::context( array() );

		return $applied;
	}

	/**
	 * The answer for the screen when the turn was refused or taken back: nothing changed.
	 *
	 * @param array                        $applied The answer of protocol 2, not ok.
	 * @param WPBun_AI_Builder_Edit_Target $target  The open page.
	 * @param array                        $usage   What the model calls cost.
	 * @return array
	 */
	public static function refused( array $applied, WPBun_AI_Builder_Edit_Target $target, array $usage ): array {
		$code = 'unknown';
		$why  = '';
		foreach ( $applied['results'] as $result ) {
			if ( isset( $result['error'] ) ) {
				$code = (string) $result['error']['code'];
				$why  = (string) $result['error']['message'];
			}
		}
		if ( isset( $applied['errors'][0] ) ) {
			error_log( 'WPBun AI Builder: WPBun sent a request this plugin refused: ' . $applied['errors'][0]['at'] . ' ' . $applied['errors'][0]['code'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		if ( 'unknown' !== $code ) {
			// No customer text: the code and the plugin's own sentence.
			error_log( 'WPBun AI Builder: an Edit with AI turn was taken back: ' . $code . ' (' . $why . ')' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		$failed = WPBun_AI_Builder_Edit_Chat::failed( self::KNOWN[ $code ] ?? 'unknown', $target, $usage );
		// A refusal the plugin words for the customer itself (a page in the way, the site not live yet).
		if ( ! isset( self::KNOWN[ $code ] ) && '' !== $why && in_array( $code, self::WORDED, true ) ) {
			/* translators: %s: the reason. */
			$failed['message'] = sprintf( __( 'I did not change anything. %s', 'wpbun-ai-builder' ), $why );
		}

		return $failed;
	}

	/**
	 * What the screen is told about a turn that was carried out.
	 *
	 * @param array $out     The answer so far.
	 * @param array $applied The answer of protocol 2, ok.
	 * @return array The answer with `changes`, `turn`, `check` and `links`.
	 */
	public static function report( array $out, array $applied ): array {
		$out['changes'] = $applied['changes'];
		$out['turn']    = $applied['turn'];
		foreach ( $applied['changed'] as $changed ) {
			$content = '' !== $changed['part']
				? WPBun_AI_Builder_Edit_Target::find( array( 'part' => $changed['part'] ) )
				: WPBun_AI_Builder_Edit_Target::find( array( 'post' => (int) $changed['post'] ) );
			if ( ! is_wp_error( $content ) ) {
				// The screen parses this with the editor's own code and takes the turn back if a block is not valid.
				$out['check'][] = array(
					'slot'    => $changed['slot'],
					'content' => $content->content(),
				);
			}
		}
		foreach ( $applied['results'] as $result ) {
			if ( ! empty( $result['edit'] ) && ! empty( $result['changed'] ) ) {
				$out['links'][] = array(
					'post'  => (int) ( $result['post'] ?? $result['page'] ?? 0 ),
					'title' => (string) get_the_title( (int) ( $result['post'] ?? $result['page'] ?? 0 ) ),
				);
			}
		}
		if ( array() === $out['changes'] && null === $out['turn'] ) {
			// Every instruction found the page already as asked.
			$out['reply'] = __( 'Your page already is that way, so I changed nothing.', 'wpbun-ai-builder' );
		}

		return $out;
	}
}
