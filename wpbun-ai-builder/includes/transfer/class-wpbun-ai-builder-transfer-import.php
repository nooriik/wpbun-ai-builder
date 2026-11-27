<?php
/**
 * An import, in steps after the preview: the design (downloaded from WPBun when this site lacks it), the owner's
 * content types (WPBun_AI_Builder_Transfer_Types), the media a
 * few at a time, the terms, the posts in two passes (place, then fill with every id remapped), the settings, the
 * add-ons' settings, and the end (one version of the history and the record for "Undo import").
 *
 * A step that fails stops the import there and says what was done; "Undo import" can take back what was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Import.
 */
final class WPBun_AI_Builder_Transfer_Import {

	/**
	 * The steps, in order.
	 */
	const PHASES = array( 'design', 'types', 'media', 'terms', 'place', 'fill', 'options', 'finish' );

	/**
	 * Posts placed or filled in one step.
	 */
	const POSTS_STEP = 40;

	/**
	 * The choices the owner may make for a page of the same address: replace it, keep both, or skip the file's.
	 */
	const SAME = array( 'replace', 'both', 'skip' );

	/**
	 * Run the next step.
	 *
	 * @param mixed $id      The job.
	 * @param array $choices With the first step: `same` (replace, both or skip).
	 * @return array|WP_Error The progress.
	 */
	public static function step( $id, array $choices ) {
		$state = WPBun_AI_Builder_Transfer_Jobs::get( $id, 'import' );
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		if ( empty( $state['inspected'] ) ) {
			return new WP_Error( 'wpbun_transfer_preview', __( 'Check the file first: the preview comes before the import.', 'wpbun-ai-builder' ), array( 'status' => 409 ) );
		}
		if ( ! empty( $state['failed'] ) || ! empty( $state['done'] ) ) {
			return self::progress( $state );
		}
		if ( empty( $state['started'] ) ) {
			$same = (string) ( $choices['same'] ?? 'replace' );
			if ( ! in_array( $same, self::SAME, true ) ) {
				return new WP_Error( 'wpbun_transfer_choice', __( 'Choose what happens to pages with the same address: replace, keep both or skip.', 'wpbun-ai-builder' ), array( 'status' => 422 ) );
			}
			$state = self::start( $state, $same );
		}
		WPBun_AI_Builder_Transfer::more_time();
		try {
			self::run( $state );
		} catch ( Throwable $e ) {
			$state['failed'] = $e->getMessage();
			// What was done until here can still be undone.
			WPBun_AI_Builder_Transfer_Undo::finish( $state );
		}
		WPBun_AI_Builder_Transfer_Jobs::save( $state );

		return self::progress( $state );
	}

	/**
	 * The first step: the maps, the record of the site before, the choices.
	 *
	 * @param array  $state The job.
	 * @param string $same  The choice for pages of the same address.
	 * @return array
	 */
	private static function start( array $state, string $same ): array {
		$open             = WPBun_AI_Builder_Transfer_Zip::open( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/upload.zip' );
		$state['entries'] = is_wp_error( $open ) ? array() : $open['entries'];
		if ( ! is_wp_error( $open ) ) {
			$open['zip']->close();
		}
		$state['started']  = time();
		$state['choices']  = array( 'same' => $same );
		$state['phase']    = 'design';
		$state['cursor']   = 0;
		$state['before']   = array();
		$state['created']  = array(
			'posts' => array(),
			'media' => array(),
			'terms' => array(),
		);
		$state['replaced'] = array();
		$state['kept']     = array();
		$state['problems'] = array();
		$state['maps']     = array(
			'media'   => array(),
			'posts'   => array(),
			'terms'   => array(),
			'files'   => array(),
			'exact'   => array(),
			'home'    => array( (string) $state['manifest']['site'] => WPBun_AI_Builder_Transfer::home() ),
			'uploads' => array( (string) $state['manifest']['uploads'] => WPBun_AI_Builder_Transfer::uploads_url() ),
		);
		WPBun_AI_Builder_Transfer_Undo::begin( $state );

		return $state;
	}

	/**
	 * A part as the check kept it.
	 *
	 * @param array  $state The job.
	 * @param string $name  The part.
	 * @return array
	 */
	private static function part( array $state, string $name ): array {
		$file = WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/part-' . $name . '.json';
		$data = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Run steps for up to 20 seconds.
	 *
	 * The job is changed in place, so a step that fails keeps what it did before (for "Undo import").
	 *
	 * @param array $state The job (changed).
	 */
	private static function run( array &$state ): void {
		$until = microtime( true ) + 20;
		do {
			$phase = (string) $state['phase'];
			self::phase( $phase, $state );
		} while ( empty( $state['done'] ) && microtime( true ) < $until && 'media' !== $phase );
	}

	/**
	 * One step of one phase. Moves to the next phase when this one is through.
	 *
	 * @param string $phase The phase.
	 * @param array  $state The job (changed).
	 */
	private static function phase( string $phase, array &$state ): void {
		$cursor = (int) $state['cursor'];
		$next   = true;
		if ( 'design' === $phase ) {
			self::design( $state );
		} elseif ( 'types' === $phase ) {
			// The owner's content types before their categories and entries, so both have somewhere to go.
			WPBun_AI_Builder_Transfer_Types::write( self::part( $state, 'options' ), $state );
		} elseif ( 'media' === $phase ) {
			$next = self::media( $state, $cursor );
		} elseif ( 'terms' === $phase ) {
			WPBun_AI_Builder_Transfer_Write_Site::terms( self::part( $state, 'terms' ), $state );
		} elseif ( 'place' === $phase || 'fill' === $phase ) {
			$next = self::posts( $phase, $state, $cursor );
		} elseif ( 'options' === $phase ) {
			$remap = new WPBun_AI_Builder_Transfer_Remap( $state['maps'] );
			WPBun_AI_Builder_Transfer_Write_Site::options( self::part( $state, 'options' ), $remap, $state );
			WPBun_AI_Builder_Transfer_Write_Site::addons( self::part( $state, 'addons' ), $remap, $state );
		} else {
			$state = self::finish( $state );
			return;
		}
		if ( $next ) {
			$state['phase']  = self::PHASES[ (int) array_search( $phase, self::PHASES, true ) + 1 ];
			$state['cursor'] = 0;
		}
	}

	/**
	 * The design the old site used, from WPBun when this site does not have it.
	 *
	 * @param array $state The job (changed).
	 */
	private static function design( array &$state ): void {
		$design = (array) ( $state['preview']['design'] ?? array() );
		$slug   = (string) ( $design['slug'] ?? '' );
		if ( '' === $slug || null !== WPBun_AI_Builder_Designs::get( $slug ) ) {
			return;
		}
		$done = WPBun_AI_Builder_Design_Sources::install( $slug, (string) ( $design['version'] ?? '' ) );
		if ( empty( $done['ok'] ) ) {
			/* translators: 1: a design's name, 2: why. */
			$state['problems'][] = sprintf( __( 'The design %1$s could not be added to this site: %2$s The pages are there, but look plain until it is installed.', 'wpbun-ai-builder' ), $slug, (string) ( $done['message'] ?? '' ) );
		} else {
			WPBun_AI_Builder_Designs::reset();
		}
	}

	/**
	 * The next media files. True when every one is in.
	 *
	 * @param array $state  The job (changed).
	 * @param int   $cursor Where to go on.
	 */
	private static function media( array &$state, int $cursor ): bool {
		$rows = self::part( $state, 'media' );
		$end  = min( count( $rows ), $cursor + WPBun_AI_Builder_Transfer::MEDIA_STEP );
		$zip  = new ZipArchive();
		if ( true !== $zip->open( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/upload.zip', defined( 'ZipArchive::RDONLY' ) ? ZipArchive::RDONLY : 0 ) ) {
			throw new RuntimeException( __( 'The uploaded file is not there any more.', 'wpbun-ai-builder' ) );
		}
		for ( $i = $cursor; $i < $end; $i++ ) {
			WPBun_AI_Builder_Transfer_Write_Media::one( $rows[ $i ], $zip, $state );
		}
		$zip->close();
		$state['cursor'] = $end;

		return $end >= count( $rows );
	}

	/**
	 * The next posts of a pass. True when the pass is through.
	 *
	 * @param string $pass   `place` or `fill`.
	 * @param array  $state  The job (changed).
	 * @param int    $cursor Where to go on.
	 */
	private static function posts( string $pass, array &$state, int $cursor ): bool {
		$rows  = self::part( $state, 'content' );
		$end   = min( count( $rows ), $cursor + self::POSTS_STEP );
		if ( 'fill' === $pass && ! isset( $state['maps']['nav'] ) ) {
			$state['maps']['nav'] = self::fallback_menu( $rows, $state );
		}
		$remap = 'fill' === $pass ? new WPBun_AI_Builder_Transfer_Remap( $state['maps'] ) : null;
		for ( $i = $cursor; $i < $end; $i++ ) {
			if ( isset( $state['skip'][ $rows[ $i ]['id'] ] ) || ! post_type_exists( (string) $rows[ $i ]['type'] ) ) {
				continue;
			}
			if ( null === $remap ) {
				WPBun_AI_Builder_Transfer_Write_Posts::place( $rows[ $i ], $state );
			} else {
				WPBun_AI_Builder_Transfer_Write_Posts::fill( $rows[ $i ], $remap, $state );
			}
		}
		$state['cursor'] = $end;

		return $end >= count( $rows );
	}

	/**
	 * The new id of the menu WordPress showed on the old site for a menu block that names none: its newest
	 * published menu. 0 when it had none.
	 *
	 * @param array $rows  The part `content`.
	 * @param array $state The job.
	 */
	private static function fallback_menu( array $rows, array $state ): int {
		$newest = null;
		foreach ( $rows as $row ) {
			if ( 'wp_navigation' === $row['type'] && 'publish' === $row['status'] && ( null === $newest || strcmp( (string) $row['date'], (string) $newest['date'] ) > 0 ) ) {
				$newest = $row;
			}
		}

		return null === $newest ? 0 : (int) ( $state['maps']['posts'][ (int) $newest['id'] ] ?? 0 );
	}

	/**
	 * The end: the history's version, the undo record, the zip removed.
	 *
	 * @param array $state The job.
	 * @return array
	 */
	private static function finish( array $state ): array {
		$state['version'] = WPBun_AI_Builder_Transfer_Undo::finish( $state );
		$state['done']    = time();
		flush_rewrite_rules( false );
		if ( is_file( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/upload.zip' ) ) {
			wp_delete_file( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/upload.zip' );
		}

		return $state;
	}

	/**
	 * Where an import is, and at the end what it did.
	 *
	 * @param array $state The job.
	 * @return array
	 */
	public static function progress( array $state ): array {
		return WPBun_AI_Builder_Transfer_Result::progress( $state );
	}
}
