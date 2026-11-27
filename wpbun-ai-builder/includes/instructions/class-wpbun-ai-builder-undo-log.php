<?php
/**
 * The undo list: the last changes the builder made, newest first, each with what it takes to put things back.
 * One option (WPBun_AI_Builder_Options::LOG), and this class is its only writer.
 *
 * An entry: `id`, `do` (the instruction, or `edit_with_ai` for a turn of Edit with AI), `at`, `user`, `undone`,
 * and `undo` (what it was before; for a turn: array( 'turn' => its id )).
 *
 * Who writes: the handler when an instruction changed something and when one is undone, the version history when
 * a turn is recorded or marked, and the turns of Edit with AI when one is undone from the chat.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The undo list.
 */
final class WPBun_AI_Builder_Undo_Log {

	/**
	 * How many entries are kept.
	 */
	const SIZE = 20;

	/**
	 * The entries, newest first. Anything in the option that is not an entry is left out.
	 *
	 * @return array[]
	 */
	public static function entries(): array {
		$log = get_option( WPBun_AI_Builder_Options::LOG, array() );

		return is_array( $log ) ? array_values( array_filter( $log, 'is_array' ) ) : array();
	}

	/**
	 * Put a change at the top of the list; the oldest entries beyond SIZE fall off.
	 *
	 * @param string $what The instruction, or `edit_with_ai`.
	 * @param array  $undo What it was before.
	 * @return string The id of the entry.
	 */
	public static function add( string $what, array $undo ): string {
		$id  = bin2hex( random_bytes( 8 ) );
		$log = self::entries();
		array_unshift(
			$log,
			array(
				'id'     => $id,
				'do'     => $what,
				'at'     => time(),
				'user'   => get_current_user_id(),
				'undone' => false,
				'undo'   => $undo,
			)
		);
		update_option( WPBun_AI_Builder_Options::LOG, array_slice( $log, 0, self::SIZE ), false );

		return $id;
	}

	/**
	 * Mark one entry as taken back. The list is read again first: undoing may have changed it (a turn of Edit with
	 * AI takes back its own entries, each marked in the list).
	 *
	 * @param mixed $id The entry's id, compared as it is: an id that is not the stored string marks nothing.
	 */
	public static function mark_undone( $id ): void {
		$log = self::entries();
		foreach ( $log as $i => $entry ) {
			if ( ( $entry['id'] ?? '' ) === $id ) {
				$log[ $i ]['undone'] = true;
			}
		}
		update_option( WPBun_AI_Builder_Options::LOG, $log, false );
	}

	/**
	 * Mark the entries of some turns of Edit with AI as taken back, or as in place again. Written only when an
	 * entry changed.
	 *
	 * @param string[] $turns  The ids of the turns.
	 * @param bool     $undone True for taken back.
	 */
	public static function mark_turns( array $turns, bool $undone ): void {
		$entries = self::entries();
		$dirty   = false;
		foreach ( $entries as $i => $entry ) {
			if ( in_array( (string) ( $entry['undo']['turn'] ?? '' ), $turns, true ) && ! empty( $entry['undone'] ) !== $undone ) {
				$entries[ $i ]['undone'] = $undone;
				$dirty                   = true;
			}
		}
		if ( $dirty ) {
			update_option( WPBun_AI_Builder_Options::LOG, $entries, false );
		}
	}

	/**
	 * Mark the entry of one turn as taken back, the way the turns of Edit with AI always did: the option is read
	 * and written as it is stored, also what is not an entry, and written whether or not anything changed.
	 *
	 * @param string $turn The id of the turn.
	 */
	public static function mark_turn_undone( string $turn ): void {
		$log = get_option( WPBun_AI_Builder_Options::LOG, array() );
		foreach ( is_array( $log ) ? $log : array() as $i => $entry ) {
			if ( is_array( $entry ) && ( $entry['undo']['turn'] ?? '' ) === $turn ) {
				$log[ $i ]['undone'] = true;
			}
		}
		update_option( WPBun_AI_Builder_Options::LOG, $log, false );
	}
}
