<?php
/**
 * The numbers of a popup: how often it was shown, closed, and its form sent. Counts only: nothing about the visitor
 * is sent or kept (no address, no cookie, no id). The script sends one word per event (navigator.sendBeacon).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Counts what happens to popups.
 */
final class WPBun_AI_Builder_Popup_Numbers {

	/**
	 * What is counted.
	 */
	const EVENTS = array( 'shown', 'closed', 'sent' );

	/**
	 * The route the script sends to.
	 */
	public static function route(): void {
		register_rest_route(
			'wpbun-ai-builder/v1',
			'/popup-numbers',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'count' ),
				// Every visitor's browser sends these; a count is all that is kept.
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'    => array(
						'type'     => 'integer',
						'required' => true,
					),
					'event' => array(
						'type'     => 'string',
						'enum'     => self::EVENTS,
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Count one event of a live popup.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return array
	 */
	public static function count( $request ): array {
		$id    = (int) $request->get_param( 'id' );
		$event = (string) $request->get_param( 'event' );
		$post  = get_post( $id );
		if ( ! $post instanceof WP_Post || WPBun_AI_Builder_Options::POSTS_POPUP !== $post->post_type || 'publish' !== $post->post_status || ! in_array( $event, self::EVENTS, true ) ) {
			return array( 'ok' => false );
		}
		$numbers           = self::of( $id );
		$numbers[ $event ] = $numbers[ $event ] + 1;
		update_post_meta( $id, WPBun_AI_Builder_Options::META_POPUP_NUMBERS, $numbers );

		return array( 'ok' => true );
	}

	/**
	 * A popup's numbers.
	 *
	 * @param int $id The popup.
	 * @return int[] shown, closed, sent.
	 */
	public static function of( int $id ): array {
		$stored = get_post_meta( $id, WPBun_AI_Builder_Options::META_POPUP_NUMBERS, true );
		$out    = array();
		foreach ( self::EVENTS as $event ) {
			$out[ $event ] = is_array( $stored ) && isset( $stored[ $event ] ) ? max( 0, (int) $stored[ $event ] ) : 0;
		}

		return $out;
	}
}
