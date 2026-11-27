<?php
/**
 * The upload of a site file, in pieces of at most 2 MB, so the server's upload limit never decides how large a site
 * may be. The pieces are written one after the other into the job's folder; nothing is read from the file until
 * the last piece is in (WPBun_AI_Builder_Transfer_Inspect).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upload in pieces.
 */
final class WPBun_AI_Builder_Transfer_Upload {

	/**
	 * Take one piece.
	 *
	 * @param string $job    The job; '' with the first piece.
	 * @param int    $offset Where the piece starts in the file.
	 * @param int    $total  The size of the whole file (with the first piece).
	 * @param string $bytes  The piece.
	 * @return array|WP_Error `job`, `got`, `total`, `done`.
	 */
	public static function chunk( string $job, int $offset, int $total, string $bytes ) {
		$bad = static function ( string $message, int $status = 422 ): WP_Error {
			return new WP_Error( 'wpbun_transfer_upload', $message, array( 'status' => $status ) );
		};
		if ( strlen( $bytes ) < 1 || strlen( $bytes ) > WPBun_AI_Builder_Transfer::CHUNK ) {
			return $bad( __( 'The upload sent a piece of the wrong size. Reload the page, then try again.', 'wpbun-ai-builder' ) );
		}
		if ( '' === $job ) {
			if ( 0 !== $offset || "PK\x03\x04" !== substr( $bytes, 0, 4 ) ) {
				return $bad( __( 'This is not a zip file. Choose the .zip file exported from WPBun AI Builder > Settings > Import and export.', 'wpbun-ai-builder' ) );
			}
			if ( $total < 1 || $total > WPBun_AI_Builder_Transfer::MAX_ZIP ) {
				return $bad( __( 'This file is larger than 512 MB. Export the site again with "Without photos", then import that smaller file.', 'wpbun-ai-builder' ) );
			}
			$state = WPBun_AI_Builder_Transfer_Jobs::create(
				'import',
				array(
					'total' => $total,
					'got'   => 0,
				)
			);
		} else {
			$state = WPBun_AI_Builder_Transfer_Jobs::get( $job, 'import' );
		}
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		if ( $offset !== (int) $state['got'] || $offset + strlen( $bytes ) > (int) $state['total'] || ! empty( $state['inspected'] ) ) {
			return $bad( __( 'The upload got out of step. Choose the file again.', 'wpbun-ai-builder' ), 409 );
		}
		$written = file_put_contents( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/upload.zip', $bytes, FILE_APPEND ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( strlen( $bytes ) !== $written ) {
			return $bad( __( 'The file could not be stored on this site. Check the free disk space and that WordPress can write to wp-content/uploads.', 'wpbun-ai-builder' ), 500 );
		}
		$state['got'] = (int) $state['got'] + $written;
		WPBun_AI_Builder_Transfer_Jobs::save( $state );

		return array(
			'job'   => (string) $state['id'],
			'got'   => (int) $state['got'],
			'total' => (int) $state['total'],
			'done'  => (int) $state['got'] === (int) $state['total'],
		);
	}

	/**
	 * Start an import job from a file already on this server (the MCP tool's download), moved into the job.
	 *
	 * @param string $file The zip, in a folder of this plugin.
	 * @return array|WP_Error The job's state.
	 */
	public static function adopt( string $file ) {
		$size = is_file( $file ) ? (int) filesize( $file ) : 0;
		if ( $size < 1 || $size > WPBun_AI_Builder_Transfer::MAX_ZIP ) {
			return new WP_Error( 'wpbun_transfer_upload', __( 'The site file is empty or larger than 512 MB.', 'wpbun-ai-builder' ), array( 'status' => 422 ) );
		}
		$state = WPBun_AI_Builder_Transfer_Jobs::create(
			'import',
			array(
				'total' => $size,
				'got'   => $size,
			)
		);
		if ( ! is_wp_error( $state ) && ! rename( $file, WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/upload.zip' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
			return new WP_Error( 'wpbun_transfer_upload', __( 'The site file could not be stored on this site.', 'wpbun-ai-builder' ), array( 'status' => 500 ) );
		}

		return $state;
	}
}
