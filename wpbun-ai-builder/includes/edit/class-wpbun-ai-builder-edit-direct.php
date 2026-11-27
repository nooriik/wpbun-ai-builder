<?php
/**
 * The changes of "Edit with AI" that do not go through the chat: a turn taken back, texts typed over in the preview,
 * a section moved or removed by hand on the screen, and a request of protocol 2 from WPBun or a signed-in user.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The routes of changes made by hand, and of protocol 2.
 */
final class WPBun_AI_Builder_Edit_Direct {

	/**
	 * What the screen may send to /edit/direct. Everything else is asked for in the chat.
	 */
	const ALLOWED = array( 'move_section', 'remove_section', 'remove_block', 'update_block_text', 'set_image' );

	/**
	 * POST /edit/undo.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function undo( $request ) {
		$body = $request->get_json_params();
		$turn = is_array( $body ) && is_string( $body['turn'] ?? null ) ? $body['turn'] : '';
		$done = WPBun_AI_Builder_Edit_Turns::undo( $turn );
		if ( is_wp_error( $done ) ) {
			$done->add_data( array( 'status' => 'wpbun_forbidden' === $done->get_error_code() ? 403 : 404 ) );

			return $done;
		}

		return rest_ensure_response(
			array(
				'ok'      => true,
				'changed' => $done['changed'],
				'turns'   => WPBun_AI_Builder_Edit_Turns::listing(),
			)
		);
	}

	/**
	 * POST /edit/inline: `{ post, edits: [ { slot, ref, html, was } ] }`, from the preview's own script.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function inline( $request ) {
		$body   = $request->get_json_params();
		$body   = is_array( $body ) ? $body : array();
		$target = WPBun_AI_Builder_Edit_Permission::target( $body['post'] ?? 0 );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$done = WPBun_AI_Builder_Inline_Save::save( $target->id(), $body['edits'] ?? null );
		if ( is_wp_error( $done ) ) {
			return $done;
		}

		return rest_ensure_response( array( 'ok' => true ) + $done );
	}

	/**
	 * POST /edit/direct: `{ post, instructions: [ … ] }`. A change the user made by hand on the screen, not through
	 * the chat: a few instructions of protocol 2 on the open page or its header and footer. One version, by you.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function direct( $request ) {
		$body   = $request->get_json_params();
		$body   = is_array( $body ) ? $body : array();
		$target = WPBun_AI_Builder_Edit_Permission::target( $body['post'] ?? 0 );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$list = $body['instructions'] ?? null;
		if ( ! is_array( $list ) || array() === $list || count( $list ) > 20 || array_values( $list ) !== $list ) {
			return new WP_Error( 'wpbun_bad_instructions', __( 'Nothing to change was sent. Reload the screen and try again.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		foreach ( $list as $one ) {
			$here = is_array( $one ) && ( isset( $one['part'] ) ? in_array( $one['part'], array( 'header', 'footer' ), true ) : (int) ( $one['post'] ?? 0 ) === $target->id() );
			if ( ! $here || ! in_array( $one['do'] ?? '', self::ALLOWED, true ) ) {
				return new WP_Error( 'wpbun_bad_instructions', __( 'That change cannot be made from here. Ask for it in the chat instead.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
			}
		}
		$answer = WPBun_AI_Builder_Protocol2::handle(
			array(
				'protocol'     => WPBun_AI_Builder_Protocol2::PROTOCOL,
				'id'           => 'screen-direct-' . bin2hex( random_bytes( 6 ) ),
				'instructions' => $list,
			)
		);
		$after  = WPBun_AI_Builder_Edit_Permission::target( $target->id() );

		return rest_ensure_response(
			$answer + array( 'state' => is_wp_error( $after ) ? null : WPBun_AI_Builder_Edit_State::data( $after ) ) + WPBun_AI_Builder_Edit_History::listing( $target->id() )
		);
	}

	/**
	 * POST /v2/instructions.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function instructions( $request ) {
		$body = (string) $request->get_body();
		if ( strlen( $body ) > (int) constant( WPBun_AI_Builder_Edit_Above::rest() . '::MAX_BODY' ) ) {
			return new WP_Error( 'wpbun_too_large', __( 'The request is larger than 1 MB. Send fewer instructions at a time.', 'wpbun-ai-builder' ), array( 'status' => 413 ) );
		}
		$data = json_decode( $body, true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'wpbun_malformed', __( 'The request must be JSON.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		$answer   = WPBun_AI_Builder_Protocol2::handle( $data );
		$response = rest_ensure_response( $answer );
		if ( ! $answer['ok'] && array() === $answer['results'] ) {
			$response->set_status( 422 );
		}

		return $response;
	}
}
