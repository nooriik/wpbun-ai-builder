<?php
/**
 * Reading and writing a site file. A site file is never unpacked as it is: each entry's name is checked first, and
 * an entry is only ever read into memory (a JSON part) or copied into a file whose name the plugin chose (a media
 * file). So a name with "..", an absolute path or a link can never write outside the job's folder; such a file is
 * refused whole all the same, as is an entry of a kind a site file never holds (a .php, a .htaccess), an encrypted
 * entry, and an entry larger than its limit or packed suspiciously small.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site file zip.
 */
final class WPBun_AI_Builder_Transfer_Zip {

	/**
	 * Most an entry may be unpacked to, per byte it takes in the zip, once it is over a megabyte.
	 */
	const RATIO = 100;

	/**
	 * Why an entry's name is refused, or '' when it is one a site file may hold. `$part` tells the caller what it is:
	 * `manifest`, `part`, `other-part` (a part this version does not know: ignored with a note), `media`, `folder`.
	 *
	 * @param mixed  $name The name in the zip.
	 * @param string $part Set to what the entry is.
	 */
	public static function why_name( $name, string &$part = '' ): string {
		$part = '';
		if ( ! is_string( $name ) || '' === $name || strlen( $name ) > 220 || 1 !== preg_match( '//u', $name ) ) {
			return __( 'an entry has no name or a name that cannot be read', 'wpbun-ai-builder' );
		}
		if ( false !== strpos( $name, "\0" ) || false !== strpos( $name, '\\' ) || '/' === $name[0] || 1 === preg_match( '#^[A-Za-z]:#', $name ) ) {
			/* translators: %s: the entry's name. */
			return sprintf( __( 'the entry "%s" has an absolute path', 'wpbun-ai-builder' ), self::shown( $name ) );
		}
		foreach ( explode( '/', rtrim( $name, '/' ) ) as $segment ) {
			if ( '' === $segment || '.' === $segment || '..' === $segment ) {
				/* translators: %s: the entry's name. */
				return sprintf( __( 'the entry "%s" points outside the file (..)', 'wpbun-ai-builder' ), self::shown( $name ) );
			}
		}
		if ( 1 === preg_match( '#^(parts/|media/|media/fonts/)$#', $name ) ) {
			$part = 'folder';
		} elseif ( 'manifest.json' === $name ) {
			$part = 'manifest';
		} elseif ( 1 === preg_match( '#^parts/([a-z0-9-]{1,40})\.json$#', $name, $m ) ) {
			$part = in_array( $m[1], WPBun_AI_Builder_Transfer::PARTS, true ) ? 'part' : 'other-part';
		} elseif ( 1 === preg_match( '#^media/(fonts/)?[A-Za-z0-9][A-Za-z0-9._-]{0,180}\.([a-z0-9]{2,5})$#', $name, $m ) && isset( WPBun_AI_Builder_Transfer::MEDIA_TYPES[ $m[2] ] ) ) {
			$part = 'media';
		} else {
			/* translators: %s: the entry's name. */
			return sprintf( __( 'the entry "%s" is not a kind of file a site file holds', 'wpbun-ai-builder' ), self::shown( $name ) );
		}

		return '';
	}

	/**
	 * A name as a message shows it.
	 *
	 * @param string $name The name.
	 */
	private static function shown( string $name ): string {
		return substr( (string) preg_replace( '/[^\x20-\x7E]/', '?', $name ), 0, 80 );
	}

	/**
	 * Open a site file and check every entry. Nothing is read beyond the zip's own directory.
	 *
	 * @param string $file The zip.
	 * @return array|WP_Error `zip` (open ZipArchive), `entries` (name => {index, size, part}), `notes`.
	 */
	public static function open( string $file ) {
		$refuse = static function ( string $why ): WP_Error {
			/* translators: %s: what is wrong with the file. */
			return new WP_Error( 'wpbun_transfer_file', sprintf( __( 'This file cannot be imported: %s. Nothing was changed. Choose a file exported from WPBun AI Builder > Settings > Import and export.', 'wpbun-ai-builder' ), $why ), array( 'status' => 422 ) );
		};
		if ( ! WPBun_AI_Builder_Transfer::ready() ) {
			return new WP_Error( 'wpbun_transfer_zip', __( 'This server’s PHP cannot read zip files (the zip extension is off). Ask your host to switch it on.', 'wpbun-ai-builder' ), array( 'status' => 500 ) );
		}
		if ( ! is_file( $file ) || filesize( $file ) > WPBun_AI_Builder_Transfer::MAX_ZIP ) {
			return $refuse( __( 'it is larger than 512 MB', 'wpbun-ai-builder' ) );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $file, defined( 'ZipArchive::RDONLY' ) ? ZipArchive::RDONLY : 0 ) ) {
			return $refuse( __( 'it is not a zip file', 'wpbun-ai-builder' ) );
		}
		if ( $zip->numFiles > WPBun_AI_Builder_Transfer::MAX_ENTRIES ) {
			$zip->close();

			return $refuse( __( 'it holds more than 4000 files', 'wpbun-ai-builder' ) );
		}
		$checked = self::entries( $zip );
		if ( is_string( $checked ) ) {
			$zip->close();

			return $refuse( $checked );
		}

		return array( 'zip' => $zip ) + $checked;
	}

	/**
	 * Check every entry of an open zip.
	 *
	 * @param ZipArchive $zip The zip.
	 * @return array|string `entries` and `notes`, or why the file is refused.
	 */
	private static function entries( ZipArchive $zip ) {
		$entries = array();
		$notes   = array();
		$total   = 0;
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$stat = $zip->statIndex( $i );
			$part = '';
			$why  = is_array( $stat ) ? self::why_name( $stat['name'] ?? null, $part ) : __( 'an entry cannot be read', 'wpbun-ai-builder' );
			$why  = '' !== $why ? $why : self::why_entry( $zip, $i, (array) $stat, $part );
			if ( '' !== $why ) {
				return $why;
			}
			if ( 'folder' === $part ) {
				continue;
			}
			if ( 'other-part' === $part ) {
				/* translators: %s: the entry's name. */
				$notes[] = sprintf( __( '%s is a part this version of the plugin does not know. It was left out.', 'wpbun-ai-builder' ), $stat['name'] );
				continue;
			}
			$total += (int) $stat['size'];
			if ( isset( $entries[ $stat['name'] ] ) || $total > WPBun_AI_Builder_Transfer::MAX_ZIP * 2 ) {
				return __( 'it holds a name twice, or more than its size allows', 'wpbun-ai-builder' );
			}
			$entries[ (string) $stat['name'] ] = array(
				'index' => $i,
				'size'  => (int) $stat['size'],
				'part'  => $part,
			);
		}

		return array(
			'entries' => $entries,
			'notes'   => $notes,
		);
	}

	/**
	 * Why one entry is refused for what it is (not its name): a link, encrypted, too large, packed too small.
	 *
	 * @param ZipArchive $zip  The zip.
	 * @param int        $i    The entry.
	 * @param array      $stat Its statIndex().
	 * @param string     $part What its name says it is.
	 */
	private static function why_entry( ZipArchive $zip, int $i, array $stat, string $part ): string {
		$name = self::shown( (string) $stat['name'] );
		$os   = 0;
		$attr = 0;
		if ( $zip->getExternalAttributesIndex( $i, $os, $attr ) && ZipArchive::OPSYS_UNIX === $os && 0120000 === ( ( $attr >> 16 ) & 0170000 ) ) {
			/* translators: %s: the entry's name. */
			return sprintf( __( 'the entry "%s" is a link', 'wpbun-ai-builder' ), $name );
		}
		if ( ! empty( $stat['encryption_method'] ) ) {
			/* translators: %s: the entry's name. */
			return sprintf( __( 'the entry "%s" is encrypted', 'wpbun-ai-builder' ), $name );
		}
		$size  = (int) ( $stat['size'] ?? 0 );
		$limit = 'media' === $part ? WPBun_AI_Builder_Transfer::MAX_MEDIA : WPBun_AI_Builder_Transfer::MAX_PART;
		if ( $size > $limit ) {
			/* translators: 1: the entry's name, 2: its limit in MB. */
			return sprintf( __( 'the entry "%1$s" is larger than %2$d MB', 'wpbun-ai-builder' ), $name, (int) ( $limit / 1048576 ) );
		}
		if ( $size > 1048576 && $size > self::RATIO * max( 1, (int) ( $stat['comp_size'] ?? 0 ) ) ) {
			/* translators: %s: the entry's name. */
			return sprintf( __( 'the entry "%s" is packed suspiciously small', 'wpbun-ai-builder' ), $name );
		}

		return '';
	}

	/**
	 * One JSON entry, read into memory and checked against the manifest's sha256.
	 *
	 * @param ZipArchive $zip    The zip.
	 * @param array      $entry  Its row of open()'s `entries`.
	 * @param string     $sha256 What the manifest says ('' for the manifest itself).
	 * @return array|string The decoded JSON, or why it was refused.
	 */
	public static function json( ZipArchive $zip, array $entry, string $sha256 ) {
		$text = $zip->getFromIndex( (int) $entry['index'], WPBun_AI_Builder_Transfer::MAX_PART + 1 );
		if ( ! is_string( $text ) || strlen( $text ) !== (int) $entry['size'] ) {
			return __( 'a part could not be read', 'wpbun-ai-builder' );
		}
		if ( '' !== $sha256 && ! hash_equals( $sha256, hash( 'sha256', $text ) ) ) {
			return __( 'a part was changed after the export (its checksum does not match)', 'wpbun-ai-builder' );
		}
		$data = json_decode( $text, true, 64 );

		return is_array( $data ) ? $data : __( 'a part is not valid JSON', 'wpbun-ai-builder' );
	}

	/**
	 * Copy one media entry into a file of the job's folder, and check its sha256.
	 *
	 * @param ZipArchive $zip    The zip.
	 * @param array      $entry  Its row of open()'s `entries`.
	 * @param string     $to     The file to write (named by the plugin).
	 * @param string     $sha256 What the manifest says.
	 */
	public static function copy( ZipArchive $zip, array $entry, string $to, string $sha256 ): bool {
		$in  = $zip->getStream( (string) $zip->getNameIndex( (int) $entry['index'] ) );
		$out = fopen( $to, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( false === $in || false === $out ) {
			return false;
		}
		$size = (int) stream_copy_to_stream( $in, $out, WPBun_AI_Builder_Transfer::MAX_MEDIA + 1 );
		fclose( $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		return $size === (int) $entry['size'] && hash_equals( $sha256, (string) hash_file( 'sha256', $to ) );
	}
}
