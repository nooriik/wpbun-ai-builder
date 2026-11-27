<?php
/**
 * What an import answers after each step: where it is, and at the end what it did, with links to the pages.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Import progress and result.
 */
final class WPBun_AI_Builder_Transfer_Result {

	/**
	 * What each phase is called on the screen.
	 *
	 * @return array
	 */
	private static function labels(): array {
		return array(
			'design'  => __( 'Getting the design', 'wpbun-ai-builder' ),
			'types'   => __( 'Adding your content types', 'wpbun-ai-builder' ),
			'media'   => __( 'Bringing in the photos', 'wpbun-ai-builder' ),
			'terms'   => __( 'Adding categories and tags', 'wpbun-ai-builder' ),
			'place'   => __( 'Making the pages', 'wpbun-ai-builder' ),
			'fill'    => __( 'Writing the pages', 'wpbun-ai-builder' ),
			'options' => __( 'Applying the settings', 'wpbun-ai-builder' ),
			'finish'  => __( 'Saving a version for undo', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The progress.
	 *
	 * @param array $state The job.
	 * @return array `job`, `done`, `failed`, `phase`, `label`, `percent`, `problems`, and at the end `pages`, `counts`.
	 */
	public static function progress( array $state ): array {
		$phase  = (string) ( $state['phase'] ?? 'design' );
		$index  = (int) array_search( $phase, WPBun_AI_Builder_Transfer_Import::PHASES, true );
		$media  = max( 1, (int) ( $state['preview']['counts']['media'] ?? 0 ) );
		$inside = 'media' === $phase ? min( 1, (int) $state['cursor'] / $media ) : 0;
		$out    = array(
			'job'      => (string) $state['id'],
			'done'     => ! empty( $state['done'] ),
			'failed'   => (string) ( $state['failed'] ?? '' ),
			'phase'    => $phase,
			'label'    => (string) ( self::labels()[ $phase ] ?? '' ),
			'percent'  => ! empty( $state['done'] ) ? 100 : (int) floor( 100 * ( $index + $inside ) / count( WPBun_AI_Builder_Transfer_Import::PHASES ) ),
			'problems' => array_values( array_map( 'strval', (array) ( $state['problems'] ?? array() ) ) ),
		);
		if ( '' !== $out['failed'] ) {
			/* translators: 1: the step, 2: what went wrong. */
			$out['message'] = sprintf( __( 'The import stopped at “%1$s”: %2$s. What was done before stays; use “Undo import” to take it back.', 'wpbun-ai-builder' ), $out['label'], $out['failed'] );
		}
		if ( $out['done'] ) {
			$out += self::summary( $state );
		}

		return $out;
	}

	/**
	 * At the end: the pages with their links, and the counts.
	 *
	 * @param array $state The job.
	 * @return array
	 */
	private static function summary( array $state ): array {
		$pages = array();
		// Pages, posts and the entries of the owner's own content types: what has an address to look at.
		$kinds = array_merge( array( 'page', 'post' ), class_exists( 'WPBun_AI_Builder_Content_Types' ) ? array_keys( WPBun_AI_Builder_Content_Types::all() ) : array() );
		$kept  = array_map( 'intval', (array) ( $state['kept'] ?? array() ) );
		foreach ( (array) ( $state['maps']['posts'] ?? array() ) as $old => $new ) {
			$post = in_array( (int) $old, $kept, true ) ? null : get_post( (int) $new );
			if ( $post instanceof WP_Post && in_array( $post->post_type, $kinds, true ) && count( $pages ) < 60 ) {
				$pages[] = array(
					'title'  => '' !== $post->post_title ? (string) $post->post_title : __( '(no title)', 'wpbun-ai-builder' ),
					'type'   => (string) $post->post_type,
					'status' => (string) $post->post_status,
					'url'    => (string) get_permalink( $post ),
					'edit'   => (string) get_edit_post_link( $post->ID, 'raw' ),
				);
			}
		}

		return array(
			'pages'   => $pages,
			'counts'  => array(
				'posts'    => count( (array) ( $state['maps']['posts'] ?? array() ) ),
				'media'    => count( (array) ( $state['maps']['media'] ?? array() ) ),
				'added'    => count( (array) ( $state['created']['posts'] ?? array() ) ),
				'replaced' => count( (array) ( $state['replaced'] ?? array() ) ),
				'kept'     => count( $kept ),
			),
			'home'    => home_url( '/' ),
			'message' => empty( $state['problems'] )
				? __( 'The site is imported. Look at the pages below; “Undo import” takes everything back.', 'wpbun-ai-builder' )
				: __( 'The site is imported, with the notes below. Look at the pages; “Undo import” takes everything back.', 'wpbun-ai-builder' ),
		);
	}
}
