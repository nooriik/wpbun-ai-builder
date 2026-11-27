<?php
/**
 * One chat message of "Edit with AI" (POST /edit/chat): what is sent to WPBun, the rounds in which WPBun may ask
 * for more pages, and the answer the screen gets. The instructions of the answer are carried out as one turn by
 * WPBun_AI_Builder_Edit_Chat_Turn.
 *
 * The request to WPBun is signed and sent from this site's PHP (WPBun_AI_Builder_Wpbun_Client): the browser never
 * talks to WPBun and never sees the site key.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The chat route.
 */
final class WPBun_AI_Builder_Edit_Chat {

	/**
	 * The sentence for a problem, by its code. One idea a sentence, and what to do next.
	 *
	 * @param string $code The code.
	 */
	public static function sentence( string $code ): string {
		$sentences = array(
			'not_connected'        => __( 'Connect your WPBun account to use AI: WPBun AI Builder > Settings. Then send your message again.', 'wpbun-ai-builder' ),
			// No WPBun account and no usable key on this site.
			'needs_key'            => __( 'Add your Claude API key in WPBun AI Builder > Settings > AI. Then send your message again.', 'wpbun-ai-builder' ),
			'unreachable'          => __( 'WPBun did not answer. Your page was not changed. Check that this site can reach the internet, then send your message again.', 'wpbun-ai-builder' ),
			'out_of_credits'       => __( 'Your WPBun account is out of AI credits, so nothing was changed. Add credits in WPBun, then send your message again.', 'wpbun-ai-builder' ),
			'provider_unavailable' => __( 'The AI is not answering right now. Your page was not changed. Try again in a few minutes.', 'wpbun-ai-builder' ),
			'refused'              => __( "I can't help with this request, so I left your page as it was.", 'wpbun-ai-builder' ),
			'too_large'            => __( 'This page is too long to send to the AI in one go. Pick one section in the preview and ask about that.', 'wpbun-ai-builder' ),
			'bad_request'          => __( 'WPBun could not read the request. Your page was not changed. Reload this screen and try again.', 'wpbun-ai-builder' ),
			'wpbun_error'          => __( 'Something broke on WPBun\'s side, not on your site. Nothing was changed. Try again, and tell WPBun support if it keeps happening.', 'wpbun-ai-builder' ),
			'nothing_matched'      => __( 'I could not find that part of the page any more. It may have been changed in the editor. Reload the preview, pick it again and ask once more.', 'wpbun-ai-builder' ),
			'page_changed'         => __( 'This page was changed somewhere else while I was working, so I did not touch it. Reload the preview and ask again.', 'wpbun-ai-builder' ),
			'forbidden'            => __( 'Your WordPress account is not allowed to make this change. Ask an administrator of this site.', 'wpbun-ai-builder' ),
			'invalid_blocks'       => __( 'That change would have left a block the editor cannot open, so I took it back. Your page is as it was. Ask in other words, or for a smaller change.', 'wpbun-ai-builder' ),
			// Round 7: the site's own Claude key was refused. Never a silent switch to WPBun credits.
			'own_key_rejected'     => __( 'Anthropic did not accept your Claude API key, so nothing was changed. Check the key in WPBun AI Builder > Settings, or switch to WPBun credits.', 'wpbun-ai-builder' ),
			'own_key_no_credit'    => __( 'Your Claude API key has no credit left at Anthropic, so nothing was changed. Add credit in your Anthropic account, or switch to WPBun credits.', 'wpbun-ai-builder' ),
		);

		if ( 0 === strpos( $code, 'own_key_' ) && WPBun_AI_Builder_Wpbun_Client::free() ) {
			// No WPBun account: there are no credits to switch to.
			$sentences[ $code ] = __( 'Anthropic did not accept your Claude API key, or it has no credit left, so nothing was changed. Check the key in WPBun AI Builder > Settings > AI.', 'wpbun-ai-builder' );
		}

		return $sentences[ $code ] ?? __( 'That did not work, and your page was not changed. Try again.', 'wpbun-ai-builder' );
	}

	/**
	 * The answer for a turn that changed nothing because something went wrong.
	 *
	 * @param string                       $code   Why.
	 * @param WPBun_AI_Builder_Edit_Target $target The page.
	 * @param array                        $usage  What the model calls cost so far.
	 * @return array
	 */
	public static function failed( string $code, WPBun_AI_Builder_Edit_Target $target, array $usage = array() ): array {
		$out = array(
			'ok'      => false,
			'status'  => 'refused' === $code ? 'refused' : 'failed',
			'code'    => $code,
			'message' => self::sentence( $code ),
			'changes' => array(),
			'turn'    => null,
			'usage'   => $usage,
		);
		// No key: the screen links to Settings > AI for someone who may change the settings.
		if ( 'needs_key' === $code ) {
			$settings       = WPBun_AI_Builder_Edit_Above::settings();
			$out['key_url'] = '' !== $settings ? $settings::key_url() : '';
		}
		// The own key was refused: the screen offers "Use WPBun credits" to someone who may change the settings.
		if ( 0 === strpos( $code, 'own_key_' ) && ! WPBun_AI_Builder_Wpbun_Client::free() ) {
			$out['offer'] = current_user_can( constant( WPBun_AI_Builder_Edit_Above::admin() . '::CAPABILITY' ) ) ? 'use_credits' : '';
		}

		return $out;
	}

	/**
	 * POST /edit/chat.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function chat( $request ) {
		// The chat spends the site's AI credits (or the owner's own key). Like the screen it lives on, it is for
		// those who may edit pages; a post author could otherwise call it on a draft of their own (audit 1).
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account is not allowed to use Edit with AI. Ask an administrator of this site.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}
		$body    = $request->get_json_params();
		$body    = is_array( $body ) ? $body : array();
		$message = isset( $body['message'] ) && is_string( $body['message'] ) ? trim( $body['message'] ) : '';
		if ( '' === $message ) {
			return new WP_Error( 'wpbun_no_message', __( 'Type what you want to change first.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		$target = WPBun_AI_Builder_Edit_Permission::target( $body['post'] ?? 0 );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		if ( function_exists( 'set_time_limit' ) ) {
			// The model may take a minute or two for a new page. phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		$asked = self::ask( self::payload( $message, $body, $target ), $target );
		if ( null === $asked['answer'] ) {
			return rest_ensure_response( $asked['failed'] );
		}
		$answer       = $asked['answer'];
		$instructions = is_array( $answer['instructions'] ?? null ) ? array_values( $answer['instructions'] ) : array();
		$out          = array(
			'ok'      => true,
			'status'  => 'done',
			'reply'   => is_string( $answer['reply'] ?? null ) ? sanitize_textarea_field( $answer['reply'] ) : '',
			'changes' => array(),
			'turn'    => null,
			'check'   => array(),
			'links'   => array(),
			'usage'   => $asked['usage'],
		);
		if ( array() !== $instructions ) {
			$applied = WPBun_AI_Builder_Edit_Chat_Turn::apply( $instructions, $target, $message );
			if ( ! $applied['ok'] ) {
				return rest_ensure_response( WPBun_AI_Builder_Edit_Chat_Turn::refused( $applied, $target, $asked['usage'] ) );
			}
			$out = WPBun_AI_Builder_Edit_Chat_Turn::report( $out, $applied );
		}
		$out['state'] = WPBun_AI_Builder_Edit_State::data( WPBun_AI_Builder_Edit_Permission::target( $target->id() ) );

		return rest_ensure_response( $out );
	}

	/**
	 * The turns of the conversation so far that are sent along: the last eight, each cut at 6000 characters.
	 *
	 * @param array $body The request's body.
	 * @return array[] Each: `role`, `text`.
	 */
	private static function history( array $body ): array {
		$history = array();
		foreach ( array_slice( is_array( $body['history'] ?? null ) ? $body['history'] : array(), -8 ) as $turn ) {
			if ( is_array( $turn ) && in_array( $turn['role'] ?? '', array( 'user', 'assistant' ), true ) && is_string( $turn['text'] ?? null ) ) {
				$history[] = array(
					'role' => $turn['role'],
					'text' => substr( $turn['text'], 0, 6000 ),
				);
			}
		}

		return $history;
	}

	/**
	 * What the user picked in the preview, at most five things.
	 *
	 * @param array $body The request's body.
	 * @return array[] Each: `target`, `ref`, `section`, `kind`, `label`.
	 */
	private static function picked( array $body ): array {
		$picked = array();
		foreach ( array_slice( is_array( $body['picked'] ?? null ) ? $body['picked'] : array(), 0, 5 ) as $pick ) {
			if ( is_array( $pick ) && is_string( $pick['ref'] ?? null ) && in_array( $pick['target'] ?? '', array( 'page', 'header', 'footer' ), true ) ) {
				$picked[] = array(
					'target'  => $pick['target'],
					'ref'     => substr( $pick['ref'], 0, 200 ),
					'section' => substr( (string) ( $pick['section'] ?? '' ), 0, 200 ),
					'kind'    => sanitize_text_field( substr( (string) ( $pick['kind'] ?? '' ), 0, 30 ) ),
					'label'   => sanitize_text_field( substr( (string) ( $pick['label'] ?? '' ), 0, 120 ) ),
				);
			}
		}

		return $picked;
	}

	/**
	 * What is sent to WPBun: the message, what was picked, the conversation, the page, the site, and the header and
	 * footer when the user may change them.
	 *
	 * @param string                       $message The message.
	 * @param array                        $body    The request's body.
	 * @param WPBun_AI_Builder_Edit_Target $target  The page.
	 * @return array
	 */
	private static function payload( string $message, array $body, WPBun_AI_Builder_Edit_Target $target ): array {
		$history = self::history( $body );
		$picked  = self::picked( $body );
		$payload = array(
			'v'       => 1,
			'site'    => array(
				'url'      => home_url( '/' ),
				'plugin'   => WPBUN_AI_BUILDER_VERSION,
				'protocol' => WPBun_AI_Builder_Protocol2::PROTOCOL,
			),
			'message' => substr( $message, 0, WPBun_AI_Builder_Editor_Ai::MAX_MESSAGE ),
			'picked'  => $picked,
			'history' => $history,
			'current' => WPBun_AI_Builder_Edit_Context::describe( $target ),
			'context' => WPBun_AI_Builder_Edit_Context::site(),
			'reads'   => array(),
		);
		foreach ( WPBun_AI_Builder_Edit_Target::PARTS as $part ) {
			$found = WPBun_AI_Builder_Edit_Permission::part( $part );
			if ( null !== $found ) {
				$payload[ $part ] = WPBun_AI_Builder_Edit_Context::describe( $found );
			}
		}

		return $payload;
	}

	/**
	 * Send the message to WPBun, again with more pages when it asks for them, at most MAX_ROUNDS times.
	 *
	 * @param array                        $payload What is sent.
	 * @param WPBun_AI_Builder_Edit_Target $target  The page.
	 * @return array `answer` (WPBun's answer with status `done`, or null), `failed` (the answer for the screen when
	 *               there is none), `usage` (what the model calls cost).
	 */
	private static function ask( array $payload, WPBun_AI_Builder_Edit_Target $target ): array {
		$usage  = array();
		$answer = null;
		$failed = static function ( array $out ) use ( &$usage ): array {
			return array(
				'answer' => null,
				'failed' => $out,
				'usage'  => $usage,
			);
		};
		for ( $round = 0; $round < WPBun_AI_Builder_Editor_Ai::MAX_ROUNDS; $round++ ) {
			$answer = WPBun_AI_Builder_Wpbun_Client::edit( $payload );
			if ( is_wp_error( $answer ) ) {
				return $failed( self::failed( preg_replace( '/^wpbun_/', '', (string) $answer->get_error_code() ), $target ) );
			}
			if ( is_array( $answer['usage'] ?? null ) ) {
				$usage[] = $answer['usage'];
			}
			if ( 'needs' !== $answer['status'] ) {
				break;
			}
			// WPBun asks for more pages: send the same message again with their outlines.
			$more = self::more_pages( $answer, $target );
			if ( array() === $more ) {
				return $failed( self::failed( 'nothing_matched', $target, $usage ) );
			}
			$payload['reads'] = array_merge( $payload['reads'], $more );
		}
		if ( 'done' !== ( $answer['status'] ?? '' ) ) {
			$code = is_string( $answer['code'] ?? null ) ? $answer['code'] : ( 'needs' === ( $answer['status'] ?? '' ) ? 'provider_unavailable' : 'unknown' );

			return $failed( self::failed( $code, $target, $usage ) );
		}

		return array(
			'answer' => $answer,
			'failed' => null,
			'usage'  => $usage,
		);
	}

	/**
	 * The outlines of the pages WPBun asked for, at most four: the ones the user may edit, but the open page.
	 *
	 * @param array                        $answer WPBun's answer, with `reads` (paths).
	 * @param WPBun_AI_Builder_Edit_Target $target The open page.
	 * @return array[]
	 */
	private static function more_pages( array $answer, WPBun_AI_Builder_Edit_Target $target ): array {
		$pages = array();
		foreach ( array_slice( is_array( $answer['reads'] ?? null ) ? $answer['reads'] : array(), 0, 4 ) as $path ) {
			$more = is_string( $path ) ? WPBun_AI_Builder_Edit_Target::find( array( 'page' => $path ) ) : null;
			if ( $more instanceof WPBun_AI_Builder_Edit_Target && $more->can_edit() && $more->id() !== $target->id() ) {
				$pages[] = WPBun_AI_Builder_Edit_Context::describe( $more );
			}
		}

		return $pages;
	}
}
