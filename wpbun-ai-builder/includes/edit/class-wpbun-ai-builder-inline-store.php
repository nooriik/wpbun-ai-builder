<?php
/**
 * The end of a save of texts typed in the preview of "Edit with AI": everything is checked before anything is
 * stored (the editor must still be able to open each changed page), every changed page and part is stored, and the
 * save is recorded as one version of the history, made by "you".
 *
 * WPBun_AI_Builder_Inline_Save reads and takes the edits and hands its working copies over.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Storing and recording a save of inline edits.
 */
final class WPBun_AI_Builder_Inline_Store {

	/**
	 * Everything is checked before anything is stored: the editor must still be able to open each changed page.
	 *
	 * @param array[] $open The working copies: slot => array( target, blocks, index, dirty ).
	 * @return array[]|WP_Error The working copies, each changed one with its `content` to store.
	 */
	private static function checked( array $open ) {
		foreach ( $open as $slot => $copy ) {
			if ( ! $copy['dirty'] ) {
				continue;
			}
			$open[ $slot ]['content'] = serialize_blocks( $copy['blocks'] );
			if ( array() !== WPBun_AI_Builder_Blocks::check( $open[ $slot ]['content'] )['errors'] ) {
				return new WP_Error( 'wpbun_bad_markup', __( 'The page would not open in the editor after this change, so nothing was saved. Press Escape in the text you changed last and try again.', 'wpbun-ai-builder' ), array( 'status' => 422 ) );
			}
		}

		return $open;
	}

	/**
	 * Store every changed page and part. When one cannot be stored, the ones stored before it are put back.
	 *
	 * @param array[] $open The working copies: slot => array( target, blocks, index, dirty ).
	 * @return array|WP_Error `things` (what changed, for the history: key => before, after), `places` (their names),
	 *                        `in` (whether the page itself changed, not only the header or footer).
	 */
	public static function store( array $open ) {
		$open = self::checked( $open );
		if ( is_wp_error( $open ) ) {
			return $open;
		}
		$things = array();
		$places = array();
		$undo   = array();
		foreach ( $open as $slot => $copy ) {
			if ( ! $copy['dirty'] ) {
				continue;
			}
			$key    = $copy['target']->slot();
			$before = WPBun_AI_Builder_Edit_History::state( $key );
			$shot   = $copy['target']->snapshot();
			$saved  = $copy['target']->save( $copy['content'] );
			if ( is_wp_error( $saved ) ) {
				foreach ( array_reverse( $undo ) as $earlier ) {
					WPBun_AI_Builder_Edit_Target::restore( $earlier );
				}
				$saved->add_data( array( 'status' => 500 ) );

				return $saved;
			}
			$undo[]         = $shot;
			$things[ $key ] = array(
				'before' => $before,
				'after'  => WPBun_AI_Builder_Edit_History::state( $copy['target']->slot() ),
			);
			$places[]       = 'page' === $slot ? WPBun_AI_Builder_Edit_History::label( $key ) : $copy['target']->label();
		}

		return array(
			'things' => $things,
			'places' => $places,
			'in'     => isset( $open['page'] ) && $open['page']['dirty'],
		);
	}

	/**
	 * Record the save as one version of the history, and answer.
	 *
	 * @param int      $post_id The page the preview shows.
	 * @param array    $stored  What store() answered.
	 * @param string[] $changes The sentences of the history, one per saved text.
	 * @param array[]  $texts   The stored words of each saved text, for the preview.
	 * @return array `version`, `saved`, `changes`, `texts`.
	 */
	public static function record( int $post_id, array $stored, array $changes, array $texts ): array {
		$places = $stored['places'];
		$where  = count( $places ) > 1
			/* translators: 1: "Home, the header", 2: "the footer". */
			? sprintf( __( '%1$s and %2$s', 'wpbun-ai-builder' ), implode( ', ', array_slice( $places, 0, -1 ) ), end( $places ) )
			: (string) $places[0];
		$count   = count( $texts );
		$version = WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => 'you',
				'kind'    => 'inline',
				'origin'  => $post_id,
				'summary' => $stored['in']
					/* translators: 1: number of texts, 2: where: "Home", "Home and the footer". */
					? sprintf( _n( 'Edited %1$d text on %2$s', 'Edited %1$d texts on %2$s', $count, 'wpbun-ai-builder' ), $count, $where )
					/* translators: 1: number of texts, 2: where: "the header", "the header and the footer". */
					: sprintf( _n( 'Edited %1$d text in %2$s', 'Edited %1$d texts in %2$s', $count, 'wpbun-ai-builder' ), $count, $where ),
				'changes' => $changes,
				'things'  => $stored['things'],
			)
		);

		return array(
			'version' => '' === $version ? null : $version,
			'saved'   => $count,
			'changes' => $changes,
			'texts'   => $texts,
		);
	}
}
