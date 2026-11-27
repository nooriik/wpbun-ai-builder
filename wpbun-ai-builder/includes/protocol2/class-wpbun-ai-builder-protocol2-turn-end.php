<?php
/**
 * How a request of protocol 2 ends.
 *
 * The working copies that are still waiting are stored. A turn that failed is then put back whole: the entries of
 * protocol 1's undo list, the pages and posts, the options, the SEO fields. A turn that went through becomes one
 * version of the history, with every thing it stored before and after. Either way the answer says what happened.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores, puts back or records a turn.
 */
final class WPBun_AI_Builder_Protocol2_Turn_End {

	/**
	 * Store the working copies, then either put everything back (a turn that failed) or write the turn into the
	 * history, and make the answer.
	 *
	 * @param array  $turn    The turn WPBun_AI_Builder_Protocol2_Request ran.
	 * @param string $id      The request's id.
	 * @param bool   $dry     True to check only.
	 * @param mixed  $capture What the history captured before the request ran, or null.
	 * @return array The answer.
	 */
	public static function finish( array $turn, string $id, bool $dry, $capture ): array {
		$answer = array(
			'protocol' => WPBun_AI_Builder_Protocol2::PROTOCOL,
			'id'       => $id,
			'ok'       => $turn['ok'],
			'dry_run'  => $dry,
			'turn'     => null,
			'results'  => $turn['results'],
			'changed'  => array(),
		);

		// Store the working copies that are still waiting.
		if ( $turn['ok'] && ! $dry ) {
			$saved = WPBun_AI_Builder_Protocol2_Workspace::flush();
			if ( is_wp_error( $saved ) ) {
				$turn['ok']          = false;
				$answer['ok']        = false;
				$answer['results'][] = array(
					'do'    => 'save',
					'ok'    => false,
					'error' => array(
						'code'    => 'save_failed',
						'message' => $saved->get_error_message(),
					),
				);
			}
		}
		$answer['changed'] = WPBun_AI_Builder_Protocol2_Workspace::changed();
		$snapshots         = array_values( WPBun_AI_Builder_Protocol2_Workspace::stored() );
		foreach ( $turn['created'] as $post_id ) {
			$snapshots[] = array(
				'slot'    => 'post:' . (int) $post_id,
				'post'    => (int) $post_id,
				'part'    => '',
				'created' => true,
			);
		}

		if ( ! $turn['ok'] && ! $dry ) {
			self::roll_back( $turn, $snapshots, $id );
			$answer['rolled_back'] = true;
			$answer['changed']     = array();
		} elseif ( ! $dry && ( array() !== $snapshots || array() !== $turn['handler'] || array() !== $turn['options'] || array() !== $turn['extra'] ) ) {
			$recorded       = self::record( $turn, $snapshots, $id, $capture );
			$answer['turn'] = '' === $recorded ? null : $recorded;
		}
		$answer['changes'] = $turn['ok'] ? $turn['changes'] : array();

		return $answer;
	}

	/**
	 * Never half a turn: what the earlier instructions stored is put back.
	 *
	 * @param array  $turn      The turn.
	 * @param array  $snapshots What each stored or created thing held before.
	 * @param string $id        The request's id.
	 */
	private static function roll_back( array $turn, array $snapshots, string $id ): void {
		$targets = WPBun_AI_Builder_Protocol2_Above::target();
		$history = WPBun_AI_Builder_Protocol2_Above::history();
		WPBun_AI_Builder_Protocol2_Legacy_Bridge::take_back( $turn['handler'], $id );
		foreach ( array_reverse( $snapshots ) as $shot ) {
			$targets::restore( $shot );
		}
		foreach ( $turn['options'] as $option => $value ) {
			update_option( $option, $value );
		}
		foreach ( $turn['extra'] as $thing => $state ) {
			$history::put( (string) $thing, (array) $state );
		}
	}

	/**
	 * One version of the history: every thing the request stored, before and after.
	 *
	 * @param array  $turn      The turn.
	 * @param array  $snapshots What each stored or created thing held before.
	 * @param string $id        The request's id.
	 * @param mixed  $capture   What the history captured before the request ran, or null.
	 * @return mixed The id of the version, '' when the history kept none.
	 */
	private static function record( array $turn, array $snapshots, string $id, $capture ) {
		$history = WPBun_AI_Builder_Protocol2_Above::history();
		$turns   = WPBun_AI_Builder_Protocol2_Above::turns();
		$things  = array();
		foreach ( $snapshots as $shot ) {
			$key            = (string) $shot['slot'];
			$before         = empty( $shot['created'] ) ? WPBun_AI_Builder_Protocol2_Workspace::before( $key ) : null;
			$things[ $key ] = array(
				'before' => null !== $before ? $before : $turns::state_of( $shot ),
				'after'  => $history::state( $key ),
			);
		}
		foreach ( $turn['extra'] as $thing => $state ) {
			$things[ (string) $thing ] = array(
				'before' => (array) $state,
				'after'  => $history::state( (string) $thing ),
			);
		}
		if ( null !== $capture ) {
			$things += $history::captured( $capture, array_keys( $things ) );
		}
		// The screen's own buttons (move or remove a section) send their requests with an id that starts with
		// "screen-": those are changes made by hand.
		$by_hand = 0 === strpos( $id, 'screen-' );

		return $history::record(
			array(
				'things'  => $things,
				'handler' => $turn['handler'],
				'changes' => $turn['changes'],
			) + ( $by_hand ? array(
				'by'   => 'you',
				'kind' => 'direct',
			) : array() )
		);
	}
}
