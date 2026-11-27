<?php
/**
 * An export, in steps so a large site never runs into a time or memory limit: start() writes the parts, each
 * step() adds a few media files, the last step writes manifest.json (what is inside, the counts, a sha256 per file)
 * and closes the zip. The zip waits in the job's folder for its download, an hour at most.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Export.
 */
final class WPBun_AI_Builder_Transfer_Export {

	/**
	 * Start an export: read the site into the parts and put them in the zip.
	 *
	 * @param bool $photos Whether the media files go in the zip ("without photos": they are downloaded on import).
	 * @return array|WP_Error The progress (see progress()).
	 */
	public static function start( bool $photos ) {
		if ( ! WPBun_AI_Builder_Transfer::ready() ) {
			return new WP_Error( 'wpbun_transfer_zip', __( 'This server’s PHP cannot write zip files (the zip extension is off). Ask your host to switch it on.', 'wpbun-ai-builder' ), array( 'status' => 500 ) );
		}
		WPBun_AI_Builder_Transfer::more_time();
		$media = WPBun_AI_Builder_Transfer_Collect_Media::rows( $photos );
		$state = WPBun_AI_Builder_Transfer_Jobs::create(
			'export',
			array(
				'photos' => $photos,
				'media'  => $media,
				'next'   => 0,
				'files'  => array(),
				'counts' => array(),
			)
		);
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		$parts = array(
			'media'   => array_map( array( __CLASS__, 'public_row' ), $media ),
			'terms'   => WPBun_AI_Builder_Transfer_Collect_Terms::rows(),
			'content' => WPBun_AI_Builder_Transfer_Collect_Content::rows(),
			'options' => WPBun_AI_Builder_Transfer_Collect_Options::options(),
			'addons'  => WPBun_AI_Builder_Transfer_Collect_Options::addons(),
		);
		$zip = self::zip( $state['id'], true );
		if ( null === $zip ) {
			return new WP_Error( 'wpbun_transfer_zip', __( 'The plugin could not write the zip file. Check that WordPress can write to wp-content/uploads, then try again.', 'wpbun-ai-builder' ), array( 'status' => 500 ) );
		}
		foreach ( $parts as $name => $rows ) {
			$text = (string) wp_json_encode( $rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$zip->addFromString( 'parts/' . $name . '.json', $text );
			$state['files'][ 'parts/' . $name . '.json' ] = array(
				'sha256' => hash( 'sha256', $text ),
				'bytes'  => strlen( $text ),
			);
			$state['counts'][ $name ] = 'options' === $name ? count( $rows ) - 2 : count( $rows );
		}
		$zip->close();
		WPBun_AI_Builder_Transfer_Jobs::save( $state );

		return self::progress( $state );
	}

	/**
	 * A media row as the file shows it: never the path on this server.
	 *
	 * @param array $row The row.
	 * @return array
	 */
	public static function public_row( array $row ): array {
		unset( $row['path'] );

		return $row;
	}

	/**
	 * The job's zip, open for writing.
	 *
	 * @param string $id     The job.
	 * @param bool   $create Whether to make it.
	 * @return ZipArchive|null
	 */
	private static function zip( string $id, bool $create ) {
		$zip = new ZipArchive();

		return true === $zip->open( WPBun_AI_Builder_Transfer_Jobs::dir( $id ) . '/site.zip', $create ? ZipArchive::CREATE | ZipArchive::OVERWRITE : 0 ) ? $zip : null;
	}

	/**
	 * Add the next media files; the last step writes the manifest and closes the file.
	 *
	 * @param mixed $id The job.
	 * @return array|WP_Error The progress.
	 */
	public static function step( $id ) {
		$state = WPBun_AI_Builder_Transfer_Jobs::get( $id, 'export' );
		if ( is_wp_error( $state ) || ! empty( $state['done'] ) ) {
			return is_wp_error( $state ) ? $state : self::progress( $state );
		}
		WPBun_AI_Builder_Transfer::more_time();
		$zip = self::zip( $state['id'], false );
		if ( null === $zip ) {
			return new WP_Error( 'wpbun_transfer_zip', __( 'The zip file of this export is not there any more. Start the export again.', 'wpbun-ai-builder' ), array( 'status' => 410 ) );
		}
		$end = min( count( $state['media'] ), (int) $state['next'] + WPBun_AI_Builder_Transfer::MEDIA_STEP );
		for ( $i = (int) $state['next']; $i < $end; $i++ ) {
			$row = $state['media'][ $i ];
			if ( '' !== (string) $row['entry'] && is_file( (string) $row['path'] ) ) {
				$zip->addFile( (string) $row['path'], (string) $row['entry'] );
				$state['files'][ (string) $row['entry'] ] = array(
					'sha256' => (string) hash_file( 'sha256', (string) $row['path'] ),
					'bytes'  => (int) filesize( (string) $row['path'] ),
				);
			}
		}
		$state['next'] = $end;
		if ( $end >= count( $state['media'] ) ) {
			$zip->addFromString( 'manifest.json', (string) wp_json_encode( self::manifest( $state ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
			$state['done'] = time();
			$state['name'] = self::file_name();
		}
		$zip->close();
		if ( ! empty( $state['done'] ) ) {
			$state['size'] = (int) filesize( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/site.zip' );
			wp_schedule_single_event( time() + WPBun_AI_Builder_Transfer_Jobs::ZIP_LIFE, 'wpbun_ai_builder_transfer_expire', array( $state['id'] ) );
		}
		WPBun_AI_Builder_Transfer_Jobs::save( $state );

		return self::progress( $state );
	}

	/**
	 * What manifest.json says.
	 *
	 * @param array $state The job.
	 * @return array
	 */
	private static function manifest( array $state ): array {
		return array(
			'plugin'  => 'wpbun-ai-builder',
			'kind'    => 'site',
			'format'  => WPBun_AI_Builder_Transfer::FORMAT,
			'version' => defined( 'WPBUN_AI_BUILDER_VERSION' ) ? WPBUN_AI_BUILDER_VERSION : '',
			'site'    => WPBun_AI_Builder_Transfer::home(),
			'uploads' => WPBun_AI_Builder_Transfer::uploads_url(),
			'name'    => (string) get_bloginfo( 'name' ),
			'made'    => gmdate( 'c' ),
			'photos'  => (bool) $state['photos'],
			'counts'  => $state['counts'],
			'files'   => $state['files'],
		);
	}

	/**
	 * The name the download gets: wpbun-site-<host>-<date>.zip.
	 */
	public static function file_name(): string {
		$host = sanitize_file_name( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		return 'wpbun-site-' . ( '' !== $host ? $host : 'site' ) . '-' . gmdate( 'Y-m-d' ) . '.zip';
	}

	/**
	 * Where an export is.
	 *
	 * @param array $state The job.
	 * @return array `job`, `done` (bool), `files` (done), `total`, `percent`, `counts`, `size`, `name`.
	 */
	public static function progress( array $state ): array {
		$total = max( 1, count( (array) $state['media'] ) );

		return array(
			'job'     => (string) $state['id'],
			'done'    => ! empty( $state['done'] ),
			'files'   => (int) $state['next'],
			'total'   => count( (array) $state['media'] ),
			'percent' => ! empty( $state['done'] ) ? 100 : (int) floor( 5 + 90 * (int) $state['next'] / $total ),
			'counts'  => (array) $state['counts'],
			'size'    => (int) ( $state['size'] ?? 0 ),
			'name'    => (string) ( $state['name'] ?? '' ),
		);
	}
}
