<?php
/**
 * The check of an uploaded site file and the preview of what its import would do. Nothing on the site changes here.
 *
 * In order: every entry's name and size (WPBun_AI_Builder_Transfer_Zip), the manifest (a site file of this format,
 * every entry listed with its sha256 and every listed entry there), each part (its sha256, then its shape:
 * WPBun_AI_Builder_Transfer_Schema), no secret in the settings, each page's markup (WPBun_AI_Builder_Transfer_Markup:
 * a page that fails is left out with the reason, the rest can still be imported). The answer is the preview:
 * WPBun_AI_Builder_Transfer_Preview.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inspect a site file.
 */
final class WPBun_AI_Builder_Transfer_Inspect {

	/**
	 * Check the uploaded file of a job and answer the preview.
	 *
	 * @param mixed $id The job.
	 * @return array|WP_Error
	 */
	public static function inspect( $id ) {
		$state = WPBun_AI_Builder_Transfer_Jobs::get( $id, 'import' );
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		if ( (int) $state['got'] !== (int) $state['total'] ) {
			return new WP_Error( 'wpbun_transfer_upload', __( 'The file is not fully uploaded yet. Choose it again.', 'wpbun-ai-builder' ), array( 'status' => 409 ) );
		}
		if ( ! empty( $state['started'] ) ) {
			return new WP_Error( 'wpbun_transfer_started', __( 'This import has already started.', 'wpbun-ai-builder' ), array( 'status' => 409 ) );
		}
		WPBun_AI_Builder_Transfer::more_time();
		$read = self::read( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/upload.zip' );
		if ( is_wp_error( $read ) ) {
			return $read;
		}
		// The checked parts, kept beside the zip so the steps of the import do not read the zip's JSON again.
		foreach ( $read['parts'] as $name => $data ) {
			file_put_contents( WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/part-' . $name . '.json', (string) wp_json_encode( $data ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		$state['inspected'] = time();
		$state['manifest']  = $read['manifest'];
		$state['skip']      = $read['skip'];
		$state['notes']     = $read['notes'];
		$state['preview']   = WPBun_AI_Builder_Transfer_Preview::preview( $read['parts'], $read['manifest'], $read['skip'], $read['notes'] );
		WPBun_AI_Builder_Transfer_Jobs::save( $state );

		return array( 'job' => (string) $state['id'] ) + $state['preview'];
	}

	/**
	 * Open and check a site file.
	 *
	 * @param string $file The zip.
	 * @return array|WP_Error `manifest`, `parts` (name => data), `skip` (content ids left out => why), `notes`.
	 */
	public static function read( string $file ) {
		$open = WPBun_AI_Builder_Transfer_Zip::open( $file );
		if ( is_wp_error( $open ) ) {
			return $open;
		}
		$zip     = $open['zip'];
		$checked = self::checked( $zip, $open['entries'] );
		$zip->close();
		if ( is_string( $checked ) ) {
			/* translators: %s: what is wrong with the file. */
			return new WP_Error( 'wpbun_transfer_file', sprintf( __( 'This file cannot be imported: %s. Nothing was changed.', 'wpbun-ai-builder' ), $checked ), array( 'status' => 422 ) );
		}
		$skip = array();
		// Checked as it will be written: the old site's addresses already this site's (a custom section's url()
		// may only name this site's media library).
		$moved = new WPBun_AI_Builder_Transfer_Remap(
			array(
				'home'    => array( (string) $checked['manifest']['site'] => WPBun_AI_Builder_Transfer::home() ),
				'uploads' => array( (string) $checked['manifest']['uploads'] => WPBun_AI_Builder_Transfer::uploads_url() ),
			)
		);
		// The kinds a site file carries, the file's own content types too: the import sets them up first.
		$kinds = array_merge( WPBun_AI_Builder_Transfer_Collect_Content::types(), WPBun_AI_Builder_Transfer_Types::slugs( (array) ( $checked['parts']['options'] ?? array() ) ) );
		foreach ( (array) ( $checked['parts']['content'] ?? array() ) as $row ) {
			$why = in_array( (string) $row['type'], $kinds, true )
				? WPBun_AI_Builder_Transfer_Markup::why_row( $moved->value( $row ) )
				/* translators: %s: a post type. */
				: sprintf( __( 'a site file does not carry content of the kind %s', 'wpbun-ai-builder' ), (string) $row['type'] );
			if ( '' !== $why ) {
				$skip[ (int) $row['id'] ] = $why;
			}
		}

		return $checked + array(
			'skip'  => $skip,
			'notes' => $open['notes'],
		);
	}

	/**
	 * The manifest and the parts, each checked.
	 *
	 * @param ZipArchive $zip     The zip.
	 * @param array      $entries Its entries.
	 * @return array|string `manifest`, `parts`; or why the file is refused.
	 */
	private static function checked( ZipArchive $zip, array $entries ) {
		if ( ! isset( $entries['manifest.json'] ) ) {
			return __( 'it has no manifest.json, so it is not a site file of WPBun AI Builder', 'wpbun-ai-builder' );
		}
		$manifest = WPBun_AI_Builder_Transfer_Zip::json( $zip, $entries['manifest.json'], '' );
		$why      = is_string( $manifest ) ? $manifest : self::why_manifest( $manifest, $entries );
		if ( '' !== $why ) {
			return $why;
		}
		$parts = array();
		foreach ( WPBun_AI_Builder_Transfer::PARTS as $name ) {
			$entry = 'parts/' . $name . '.json';
			if ( ! isset( $entries[ $entry ] ) ) {
				/* translators: %s: a part's name. */
				return sprintf( __( 'the part %s is missing', 'wpbun-ai-builder' ), $name );
			}
			$data = WPBun_AI_Builder_Transfer_Zip::json( $zip, $entries[ $entry ], (string) $manifest['files'][ $entry ]['sha256'] );
			$why  = is_string( $data ) ? $data : WPBun_AI_Builder_Transfer_Schema::why( $data, WPBun_AI_Builder_Transfer_Schema::of( $name ), $name );
			if ( '' === $why && in_array( $name, array( 'options', 'addons' ), true ) && WPBun_AI_Builder_Transfer::holds_secret( $data ) ) {
				$why = __( 'its settings hold a key or a password, which a site file never carries', 'wpbun-ai-builder' );
			}
			if ( '' !== $why ) {
				return $why;
			}
			$parts[ $name ] = $data;
		}
		$why = self::why_media( $parts['media'], $entries );

		return '' !== $why ? $why : array(
			'manifest' => $manifest,
			'parts'    => $parts,
		);
	}

	/**
	 * Why the manifest does not describe this file, or ''.
	 *
	 * @param array $manifest The manifest.
	 * @param array $entries  The zip's entries.
	 */
	private static function why_manifest( array $manifest, array $entries ): string {
		if ( 'wpbun-ai-builder' !== ( $manifest['plugin'] ?? '' ) || 'site' !== ( $manifest['kind'] ?? '' ) ) {
			return __( 'it is not a site file of WPBun AI Builder (a settings file is imported under Settings)', 'wpbun-ai-builder' );
		}
		if ( WPBun_AI_Builder_Transfer::FORMAT !== ( $manifest['format'] ?? null ) ) {
			return __( 'it was made by another version of the plugin. Update the plugin on both sites, then export again', 'wpbun-ai-builder' );
		}
		foreach ( array( 'site', 'uploads' ) as $key ) {
			if ( ! is_string( $manifest[ $key ] ?? null ) || 1 !== preg_match( '#^https?://[^\s"\'<>]{1,300}$#D', $manifest[ $key ] ) ) {
				return __( 'its manifest does not say which site it came from', 'wpbun-ai-builder' );
			}
		}
		$files = $manifest['files'] ?? null;
		if ( ! is_array( $files ) ) {
			return __( 'its manifest lists no files', 'wpbun-ai-builder' );
		}
		foreach ( $entries as $name => $entry ) {
			$row = $files[ $name ] ?? null;
			if ( 'manifest.json' !== $name && ( ! is_array( $row ) || ! is_string( $row['sha256'] ?? null ) || 1 !== preg_match( '/^[a-f0-9]{64}$/D', $row['sha256'] ) || (int) ( $row['bytes'] ?? -1 ) !== (int) $entry['size'] ) ) {
				/* translators: %s: an entry's name. */
				return sprintf( __( 'the file %s is not listed in its manifest, or has another size', 'wpbun-ai-builder' ), $name );
			}
		}

		return '';
	}

	/**
	 * Why the media list and the media files do not match, or ''.
	 *
	 * @param array $media   The part `media`.
	 * @param array $entries The zip's entries.
	 */
	private static function why_media( array $media, array $entries ): string {
		$listed = array();
		foreach ( $media as $row ) {
			if ( '' !== $row['entry'] ) {
				if ( ! isset( $entries[ $row['entry'] ] ) || 'media' !== $entries[ $row['entry'] ]['part'] ) {
					/* translators: %s: an entry's name. */
					return sprintf( __( 'the picture %s is listed but not in the file', 'wpbun-ai-builder' ), $row['entry'] );
				}
				$ext = strtolower( (string) pathinfo( (string) $row['entry'], PATHINFO_EXTENSION ) );
				if ( ( WPBun_AI_Builder_Transfer::MEDIA_TYPES[ $ext ] ?? '' ) !== $row['mime'] ) {
					/* translators: %s: an entry's name. */
					return sprintf( __( 'the file %s is not of the kind its list says', 'wpbun-ai-builder' ), $row['entry'] );
				}
				$listed[ $row['entry'] ] = true;
			}
		}
		foreach ( $entries as $name => $entry ) {
			if ( 'media' === $entry['part'] && ! isset( $listed[ $name ] ) ) {
				/* translators: %s: an entry's name. */
				return sprintf( __( 'the file %s is in the zip but not in its list of media', 'wpbun-ai-builder' ), $name );
			}
		}

		return '';
	}
}
