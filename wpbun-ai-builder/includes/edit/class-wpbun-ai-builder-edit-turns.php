<?php
/**
 * The undo list of "Edit with AI": one entry per chat turn (one request of protocol 2), however many things the
 * turn changed.
 *
 * Since round 5 a turn is a version of the history (WPBun_AI_Builder_Edit_History): the turn's id is the version's
 * id, and this class is the door the older callers keep using. `undo_turn` of protocol 2, POST /edit/undo and the
 * `undo` of an `edit_with_ai` entry in the plugin's own undo list (WPBun_AI_Builder_Plugin::OPTION_LOG, the
 * Overview screen) all end in undo() here.
 *
 * Turns made before round 5 are in the option OPTION, with what each document held before. They can still be taken
 * back (undo_legacy()); nothing new is written there.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turn log.
 */
final class WPBun_AI_Builder_Edit_Turns {

	/**
	 * Where turns were kept before the history. Read only.
	 */
	const OPTION = WPBun_AI_Builder_Options::TURNS;

	/**
	 * Turns listed for the screen.
	 */
	const SIZE = 20;

	/**
	 * Turns of before the history, newest first.
	 *
	 * @return array[]
	 */
	private static function legacy(): array {
		$turns = get_option( self::OPTION, array() );

		return is_array( $turns ) ? array_values( array_filter( $turns, 'is_array' ) ) : array();
	}

	/**
	 * The newest turns without what they replaced: for a screen.
	 *
	 * @return array[]
	 */
	public static function listing(): array {
		$out = array();
		foreach ( WPBun_AI_Builder_Edit_History::all() as $version ) {
			if ( 'outside' === ( $version['kind'] ?? '' ) ) {
				continue;
			}
			$slots = array();
			foreach ( array_keys( $version['things'] ) as $key ) {
				if ( 0 !== strpos( (string) $key, 'option:' ) ) {
					$slots[] = (string) $key;
				}
			}
			$out[] = array(
				'id'      => (string) $version['id'],
				'at'      => (int) ( $version['at'] ?? 0 ),
				'undone'  => ! empty( $version['undone'] ),
				'changes' => array_values( (array) ( $version['changes'] ?? array() ) ),
				'slots'   => $slots,
				'by'      => (string) ( $version['by'] ?? 'ai' ),
				'kind'    => (string) ( $version['kind'] ?? 'turn' ),
			);
			if ( count( $out ) >= self::SIZE ) {
				break;
			}
		}

		return $out;
	}

	/**
	 * Remember a turn from what each changed thing held before. Kept for callers that have snapshots; protocol 2
	 * records its turns with WPBun_AI_Builder_Edit_History::record() directly.
	 *
	 * @param array[]  $snapshots What each changed thing held before (WPBun_AI_Builder_Edit_Target::snapshot()).
	 * @param string[] $handler   Undo ids of protocol-1 instructions that ran inside the turn, in order.
	 * @param string[] $changes   One plain sentence per change, for the list a person reads.
	 * @param array    $options   Options the turn changed: name => earlier value.
	 * @return string The turn's id.
	 */
	public static function record( array $snapshots, array $handler, array $changes, array $options = array() ): string {
		$things = array();
		foreach ( $snapshots as $shot ) {
			$key = (string) ( $shot['slot'] ?? '' );
			if ( '' === $key ) {
				continue;
			}
			$things[ $key ] = array(
				'before' => self::state_of( $shot ),
				'after'  => WPBun_AI_Builder_Edit_History::state( $key ),
			);
		}
		foreach ( $options as $option => $value ) {
			$things[ 'option:' . $option ] = array(
				'before' => array(
					'value' => $value,
					'hash'  => md5( (string) wp_json_encode( $value ) ),
				),
				'after'  => WPBun_AI_Builder_Edit_History::state( 'option:' . $option ),
			);
		}

		return WPBun_AI_Builder_Edit_History::record(
			array(
				'things'  => $things,
				'handler' => $handler,
				'changes' => $changes,
			)
		);
	}

	/**
	 * A snapshot as a state of the history.
	 *
	 * @param array $shot What WPBun_AI_Builder_Edit_Target::snapshot() gave, or the record of a created post.
	 * @return array
	 */
	public static function state_of( array $shot ): array {
		if ( ! empty( $shot['created'] ) ) {
			return WPBun_AI_Builder_Edit_History::gone();
		}
		$content = (string) ( $shot['content'] ?? '' );
		if ( '' !== (string) ( $shot['part'] ?? '' ) ) {
			return (int) ( $shot['post'] ?? 0 ) < 1
				? array(
					'file' => true,
					'hash' => md5( $content ),
				)
				: array(
					'file'    => false,
					'hash'    => md5( $content ),
					'content' => $content,
				);
		}
		$post  = get_post( (int) ( $shot['post'] ?? 0 ) );
		$state = array(
			'gone'   => false,
			'status' => $post instanceof WP_Post ? (string) $post->post_status : '',
			'type'   => $post instanceof WP_Post ? (string) $post->post_type : '',
			'title'  => $post instanceof WP_Post ? (string) $post->post_title : '',
			'hash'   => md5( $content ),
			'meta'   => array(
				'hash' => (string) ( $shot['hash'] ?? '' ),
				'sent' => (string) ( $shot['sent'] ?? '' ),
			),
		);
		if ( ! empty( $shot['rev'] ) ) {
			$state['rev'] = (int) $shot['rev'];
		} else {
			$state['content'] = $content;
		}

		return $state;
	}

	/**
	 * Take one turn back: every page, header and footer gets the content it had before the turn, a page or post the
	 * turn made goes to the bin, and the protocol-1 changes of the turn are undone newest first.
	 *
	 * @param string $id       The turn.
	 * @param bool   $from_log True when the plugin's own undo list asked (it marks its own entry).
	 * @return array|WP_Error `changed`, `slots` (what was put back).
	 */
	public static function undo( string $id, bool $from_log = false ) {
		$done = WPBun_AI_Builder_Edit_History::undo( $id, $from_log );
		if ( is_wp_error( $done ) && 'wpbun_undo_not_found' === $done->get_error_code() ) {
			foreach ( self::legacy() as $turn ) {
				if ( ( $turn['id'] ?? '' ) === $id ) {
					return self::undo_legacy( $id, $from_log );
				}
			}
		}

		return $done;
	}

	/**
	 * Whether the current user may take a turn back: the same rights the turn needed.
	 *
	 * @param array $turn The turn.
	 */
	private static function may_undo( array $turn ): bool {
		foreach ( (array) ( $turn['snapshots'] ?? array() ) as $shot ) {
			$part = (string) ( $shot['part'] ?? '' );
			if ( '' !== $part ? ! current_user_can( 'edit_theme_options' ) : ! current_user_can( 'edit_post', (int) ( $shot['post'] ?? 0 ) ) ) {
				return false;
			}
		}
		if ( array() !== (array) ( $turn['handler'] ?? array() ) || array() !== (array) ( $turn['options'] ?? array() ) ) {
			return current_user_can( 'edit_theme_options' );
		}

		return true;
	}

	/**
	 * Take back a turn of before the history, from what the option holds.
	 *
	 * @param string $id       The turn.
	 * @param bool   $from_log True when the plugin's own undo list asked (it marks its own entry).
	 * @return array|WP_Error `changed`, `slots` (what was put back).
	 */
	private static function undo_legacy( string $id, bool $from_log = false ) {
		$turns = self::legacy();
		$index = null;
		foreach ( $turns as $i => $turn ) {
			if ( ( $turn['id'] ?? '' ) === $id ) {
				$index = $i;
				break;
			}
		}
		if ( null === $index ) {
			return new WP_Error( 'wpbun_undo_not_found', __( 'That change is no longer in the undo list. The list keeps the last 20 changes. The page\'s own revisions in the editor still have the earlier versions.', 'wpbun-ai-builder' ) );
		}
		$turn = $turns[ $index ];
		if ( ! empty( $turn['undone'] ) ) {
			return array(
				'changed' => false,
				'slots'   => array(),
			);
		}
		if ( ! self::may_undo( $turn ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to undo this.', 'wpbun-ai-builder' ) );
		}

		$slots = array();
		foreach ( array_reverse( (array) ( $turn['handler'] ?? array() ) ) as $entry ) {
			WPBun_AI_Builder_Handler::handle(
				array(
					'protocol'     => 1,
					'id'           => 'undo-' . $id,
					'instructions' => array(
						array(
							'do'    => 'undo',
							'entry' => (string) $entry,
						),
					),
				)
			);
		}
		foreach ( array_reverse( (array) ( $turn['snapshots'] ?? array() ) ) as $shot ) {
			WPBun_AI_Builder_Edit_Target::restore( $shot );
			$slots[] = (string) ( $shot['slot'] ?? '' );
		}
		foreach ( (array) ( $turn['options'] ?? array() ) as $option => $value ) {
			if ( in_array( $option, array( 'page_for_posts', 'show_on_front', 'page_on_front' ), true ) ) {
				update_option( $option, $value );
			}
		}

		$turns[ $index ]['undone'] = true;
		update_option( self::OPTION, $turns, false );

		if ( ! $from_log ) {
			WPBun_AI_Builder_Undo_Log::mark_turn_undone( $id );
		}

		return array(
			'changed' => true,
			'slots'   => array_values( array_unique( $slots ) ),
		);
	}
}
