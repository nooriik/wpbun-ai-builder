<?php
/**
 * Taking one version back: everything it changed gets the state it had before. This is the "Undo this change" of
 * the chat, the `undo_turn` of protocol 2 and the Undo of the plugin's Overview. An undo is itself a new version.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Undoes a version.
 */
final class WPBun_AI_Builder_History_Undo {

	/**
	 * Mark versions as taken back or as in effect again, here and in the plugin's own undo list.
	 *
	 * @param string[] $ids    Version ids.
	 * @param bool     $undone True when they were taken back.
	 * @param bool     $log    False to leave the plugin's own undo list alone (it is being written by the caller).
	 */
	public static function mark( array $ids, bool $undone, bool $log = true ): void {
		if ( array() === $ids ) {
			return;
		}
		foreach ( WPBun_AI_Builder_History_Store::all() as $version ) {
			if ( in_array( $version['id'], $ids, true ) && ! empty( $version['undone'] ) !== $undone ) {
				WPBun_AI_Builder_History_Store::update( $version, array( 'undone' => $undone ) );
			}
		}
		if ( $log ) {
			WPBun_AI_Builder_Undo_Log::mark_turns( $ids, $undone );
		}
	}

	/**
	 * Take one version back.
	 *
	 * @param string $id       The version.
	 * @param bool   $from_log True when the plugin's own undo list asked (it marks and saves its own entry).
	 * @return array|WP_Error `changed`, `slots` (the pages and parts put back).
	 */
	public static function undo( string $id, bool $from_log = false ) {
		$version = WPBun_AI_Builder_History_Store::find( $id );
		if ( null === $version ) {
			return new WP_Error(
				'wpbun_undo_not_found',
				/* translators: %d: how many versions are kept. */
				sprintf( __( 'That change is no longer in the history. The history keeps the last %d changes. The page\'s own revisions in the editor still have the earlier versions.', 'wpbun-ai-builder' ), WPBun_AI_Builder_History_Store::keep() )
			);
		}
		if ( ! empty( $version['undone'] ) ) {
			return array(
				'changed' => false,
				'slots'   => array(),
			);
		}
		$sides = self::sides( $version );
		if ( is_wp_error( $sides ) ) {
			return $sides;
		}
		$before = self::before( $version );
		self::handler_back( $version, $id );
		$changes = self::put_back( $version, $sides );
		$after   = self::after( $before );

		self::mark( array( $id ), true, ! $from_log );
		self::mark( array_map( 'strval', (array) ( $version['undid'] ?? array() ) ), false, ! $from_log );
		WPBun_AI_Builder_History_Recorder::record(
			array(
				'by'      => 'you',
				'kind'    => 'undo',
				'origin'  => (int) ( $version['origin'] ?? 0 ),
				/* translators: %s: what the change was. */
				'summary' => sprintf( __( 'Undid: %s', 'wpbun-ai-builder' ), (string) ( $version['summary'] ?? '' ) ),
				'changes' => array_values( array_unique( array_filter( $changes, 'strlen' ) ) ),
				'things'  => $after['things'],
				'undid'   => array( $id ),
				'log'     => ! $from_log,
			)
		);

		return array(
			'changed' => true,
			'slots'   => array_values( array_unique( $after['slots'] ) ),
		);
	}

	/**
	 * The sides of things a version changed, when the current user may put every one of them back.
	 *
	 * @param array $version The version.
	 * @return array[]|WP_Error Each: key, aspect.
	 */
	private static function sides( array $version ) {
		$sides = array();
		foreach ( $version['things'] as $key => $pair ) {
			foreach ( array( 'status', 'content' ) as $aspect ) {
				if ( WPBun_AI_Builder_History_State::differs( $pair['before'], $pair['after'], $aspect ) ) {
					if ( ! WPBun_AI_Builder_History_Restore::may( $key, $aspect, $pair['before'] ) ) {
						return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to undo this.', 'wpbun-ai-builder' ) );
					}
					$sides[] = array( $key, $aspect );
				}
			}
		}
		if ( array() !== (array) ( $version['handler'] ?? array() ) && ! current_user_can( 'edit_theme_options' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to undo this.', 'wpbun-ai-builder' ) );
		}

		return $sides;
	}

	/**
	 * What every thing of a version holds now, also when it was changed elsewhere since: an undo can be taken back
	 * too. What was changed elsewhere is recorded as a version of its own first.
	 *
	 * @param array $version The version.
	 * @return array key => state, restorable.
	 */
	private static function before( array $version ): array {
		$before = array();
		$drift  = array();
		foreach ( $version['things'] as $key => $pair ) {
			$before[ $key ] = WPBun_AI_Builder_History_State::state( $key );
			$last           = WPBun_AI_Builder_History_Store::last_after( $key );
			if ( null !== $last && WPBun_AI_Builder_History_State::differs( $last, $before[ $key ], 'content' ) ) {
				$drift[ $key ] = array(
					'before' => $last,
					'after'  => $before[ $key ],
				);
			}
		}
		WPBun_AI_Builder_History_Recorder::record_outside( $drift );

		return $before;
	}

	/**
	 * The changes protocol 1 made inside the turn are taken back by its own handler, newest first.
	 *
	 * @param array  $version The version.
	 * @param string $id      Its id.
	 */
	private static function handler_back( array $version, string $id ): void {
		foreach ( array_reverse( (array) ( $version['handler'] ?? array() ) ) as $entry ) {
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
	}

	/**
	 * Give every changed side the state it had before the version, unless it already has it or WordPress no longer
	 * has the content.
	 *
	 * @param array   $version The version.
	 * @param array[] $sides   What sides() gave.
	 * @return string[] What was done, one sentence each ('' for what a person does not need to read).
	 */
	private static function put_back( array $version, array $sides ): array {
		$changes = array();
		foreach ( $sides as $side ) {
			list( $key, $aspect ) = $side;
			$want                 = $version['things'][ $key ]['before'];
			$now                  = WPBun_AI_Builder_History_State::state( $key, false );
			if ( ! WPBun_AI_Builder_History_State::differs( $want, $now, $aspect ) || WPBun_AI_Builder_History_State::lost( $key, $aspect, $want ) ) {
				continue;
			}
			$changes[] = WPBun_AI_Builder_History_Apply::apply(
				array(
					'key'    => $key,
					'aspect' => $aspect,
					'want'   => $want,
					'now'    => $now,
				)
			);
		}

		return $changes;
	}

	/**
	 * Before and after of every thing the undo looked at, and the pages and parts it put back.
	 *
	 * @param array $before What before() gave.
	 * @return array `things` (key => before, after), `slots`.
	 */
	private static function after( array $before ): array {
		$things = array();
		$slots  = array();
		foreach ( $before as $key => $state ) {
			$things[ $key ] = array(
				'before' => $state,
				'after'  => WPBun_AI_Builder_History_State::state( $key ),
			);
			if ( ! WPBun_AI_Builder_History_State::whole( $key ) && WPBun_AI_Builder_History_State::changed( $state, $things[ $key ]['after'] ) ) {
				$slots[] = $key;
			}
		}

		return array(
			'things' => $things,
			'slots'  => $slots,
		);
	}
}
