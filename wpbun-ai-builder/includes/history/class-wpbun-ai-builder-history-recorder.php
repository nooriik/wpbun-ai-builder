<?php
/**
 * Writes a version of the history.
 *
 * Every change made on the screen is one version: a chat turn of the AI, texts edited by hand in the preview, a
 * section moved or removed by hand, an undo, a restore. A version says who made it, when, what changed in plain
 * words, and for every thing it touched the state before and the state after.
 *
 * What was changed outside the screen since the last version gets a version of its own first ("Edited outside this
 * screen"), so no version passes over work that is in none.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Records versions.
 */
final class WPBun_AI_Builder_History_Recorder {

	/**
	 * Tell the next version who makes it.
	 *
	 * @param array $context `by` (`ai` or `you`), `origin` (the page open on the screen), `summary`, `kind`.
	 */
	public static function context( array $context ): void {
		WPBun_AI_Builder_History_Memory::now()->context = $context;
	}

	/**
	 * Store a version. Nothing is stored when nothing changed.
	 *
	 * @param array $args `by`, `kind`, `summary`, `changes`, `things` (key => before, after), `handler`, `origin`,
	 *                    `undid`, `log` (false to leave the plugin's own undo list alone).
	 * @return string The version's id, or ''.
	 */
	public static function record( array $args ): string {
		$things  = self::changed( (array) ( $args['things'] ?? array() ) );
		$handler = array_values( array_map( 'strval', (array) ( $args['handler'] ?? array() ) ) );
		if ( array() === $things && array() === $handler ) {
			return '';
		}
		$context = WPBun_AI_Builder_History_Memory::now()->context;
		WPBun_AI_Builder_History_Memory::now()->context = array();
		$kind    = (string) ( $args['kind'] ?? $context['kind'] ?? 'turn' );
		if ( 'outside' !== $kind ) {
			// What was changed elsewhere since the last version gets a version of its own first.
			self::record_outside( self::drift( $things ) );
		}

		$changes = array_values( array_filter( array_map( 'strval', (array) ( $args['changes'] ?? array() ) ), 'strlen' ) );
		$summary = self::summary( (string) ( $args['summary'] ?? $context['summary'] ?? '' ), $changes );
		$id      = 't' . bin2hex( random_bytes( 8 ) );
		$by      = (string) ( $args['by'] ?? $context['by'] ?? 'ai' );
		$data    = array(
			'id'      => $id,
			'at'      => time(),
			'user'    => get_current_user_id(),
			'by'      => 'you' === $by ? 'you' : 'ai',
			'kind'    => $kind,
			'origin'  => (int) ( $args['origin'] ?? $context['origin'] ?? 0 ),
			'summary' => $summary,
			'changes' => $changes,
			'things'  => $things,
			'handler' => $handler,
			'undone'  => false,
			'undid'   => array_values( array_map( 'strval', (array) ( $args['undid'] ?? array() ) ) ),
		);
		if ( ! WPBun_AI_Builder_History_Store::add( $data ) ) {
			return '';
		}

		if ( 'outside' !== $kind && false !== ( $args['log'] ?? true ) ) {
			// The same version in the plugin's own undo list, so the Overview shows it and can take it back.
			WPBun_AI_Builder_Undo_Log::add( 'edit_with_ai', array( 'turn' => $id ) );
		}

		return $id;
	}

	/**
	 * The things of a version that did change: a pair whose two states are the same on both sides is left out.
	 *
	 * @param array $given key => before, after, as the caller gave them.
	 * @return array key => before, after.
	 */
	private static function changed( array $given ): array {
		$things = array();
		foreach ( $given as $key => $pair ) {
			if ( ! is_array( $pair ) || ! is_array( $pair['before'] ?? null ) || ! is_array( $pair['after'] ?? null ) ) {
				continue;
			}
			if ( WPBun_AI_Builder_History_State::changed( $pair['before'], $pair['after'] ) ) {
				$things[ (string) $key ] = array(
					'before' => $pair['before'],
					'after'  => $pair['after'],
				);
			}
		}

		return $things;
	}

	/**
	 * What was changed outside this screen between the last version and the "before" of a new one.
	 *
	 * @param array $things The things of the new version.
	 * @return array key => before (what the last version left), after (what the new version found).
	 */
	private static function drift( array $things ): array {
		$drift = array();
		foreach ( $things as $key => $pair ) {
			$last = WPBun_AI_Builder_History_Store::last_after( (string) $key );
			if ( null !== $last && WPBun_AI_Builder_History_State::differs( $last, $pair['before'], 'content' ) ) {
				$drift[ $key ] = array(
					'before' => $last,
					'after'  => $pair['before'],
				);
			}
		}

		return $drift;
	}

	/**
	 * The one line a version is listed with: the one given, or else the first change and how many more, as plain
	 * text of at most 140 characters.
	 *
	 * @param string   $summary The summary the caller or the context gave, or ''.
	 * @param string[] $changes The changes, one sentence each.
	 */
	private static function summary( string $summary, array $changes ): string {
		if ( '' === $summary ) {
			$summary = (string) ( $changes[0] ?? __( 'A change', 'wpbun-ai-builder' ) );
			if ( count( $changes ) > 1 ) {
				/* translators: 1: the first change, 2: how many more. */
				$summary = sprintf( _n( '%1$s, and %2$d more change', '%1$s, and %2$d more changes', count( $changes ) - 1, 'wpbun-ai-builder' ), $summary, count( $changes ) - 1 );
			}
		}
		$summary = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $summary ) ) );
		if ( ( function_exists( 'mb_strlen' ) ? mb_strlen( $summary ) : strlen( $summary ) ) > 140 ) {
			$summary = rtrim( function_exists( 'mb_substr' ) ? mb_substr( $summary, 0, 137 ) : substr( $summary, 0, 137 ) ) . '…';
		}

		return $summary;
	}

	/**
	 * Record what was changed outside this screen as a version of its own.
	 *
	 * @param array $drift key => before (what the last version left), after (what is there now, restorable).
	 * @return string[] What was changed, as a person calls it.
	 */
	public static function record_outside( array $drift ): array {
		if ( array() === $drift ) {
			return array();
		}
		$names   = array();
		$changes = array();
		foreach ( $drift as $key => $pair ) {
			$name = WPBun_AI_Builder_History_Labels::label( $key, $pair['after'] );
			if ( '' === $name ) {
				continue;
			}
			$names[] = $name;
			/* translators: %s: "Home", "the header". */
			$changes[] = sprintf( __( '%s was changed outside this screen', 'wpbun-ai-builder' ), WPBun_AI_Builder_History_Labels::upper( $name ) );
		}
		self::record(
			array(
				'by'      => 'you',
				'kind'    => 'outside',
				/* translators: %s: what was changed: "Home, the header". */
				'summary' => sprintf( __( 'Edited outside this screen: %s', 'wpbun-ai-builder' ), implode( ', ', array_unique( $names ) ) ),
				'changes' => array_values( array_unique( $changes ) ),
				'things'  => $drift,
				'log'     => false,
			)
		);

		return array_values( array_unique( $names ) );
	}
}
