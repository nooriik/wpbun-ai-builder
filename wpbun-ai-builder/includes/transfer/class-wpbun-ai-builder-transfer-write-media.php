<?php
/**
 * Bringing one media file of a site file into this site: copied out of the zip (or, for a file exported "without
 * photos", downloaded from the old site through the clone's guarded fetch: public addresses only, the old site's
 * own uploads only, one size cap), checked by its real type (wp_check_filetype_and_ext, and getimagesize for a
 * picture), placed under the same year and month folder where it can be so its address stays the same, and added
 * to the library with its title, alt text, caption and description. WordPress makes the smaller sizes again.
 *
 * A file brought in before by an import (the same sha256) is used again, not copied twice.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Media of an import.
 */
final class WPBun_AI_Builder_Transfer_Write_Media {

	/**
	 * The meta field that remembers the sha256 of a file an import brought.
	 */
	const META_SHA = '_wpbun_transfer_sha256';

	/**
	 * Bring one row in. Fills `media` and `files` of the maps, `created.media` and `problems` of the state.
	 *
	 * @param array      $row   A media row.
	 * @param ZipArchive $zip   The site file.
	 * @param array      $state The import (changed).
	 */
	public static function one( array $row, ZipArchive $zip, array &$state ): void {
		$tmp = WPBun_AI_Builder_Transfer_Jobs::dir( $state['id'] ) . '/media.tmp';
		$why = self::fetch( $row, $zip, $state, $tmp );
		$why = '' !== $why ? $why : self::why_type( $tmp, $row );
		if ( '' !== $why ) {
			/* translators: 1: a file name, 2: why it was left out. */
			$why                 = rtrim( $why );
			$state['problems'][] = sprintf( __( 'The file %1$s was left out: %2$s', 'wpbun-ai-builder' ), (string) $row['original'], $why . ( 1 === preg_match( '/[.?!]$/', $why ) ? '' : '.' ) );
			if ( is_file( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			return;
		}
		if ( 'font' === $row['kind'] ) {
			self::font( $row, $tmp, $state );
			return;
		}
		$sha  = (string) hash_file( 'sha256', $tmp );
		$same = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'meta_key'    => self::META_SHA, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $sha, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		$id   = isset( $same[0] ) ? (int) $same[0] : self::add( $row, $tmp, $sha, $state );
		if ( is_file( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		if ( $id > 0 ) {
			$state['maps']['media'][ (int) $row['id'] ] = $id;
			self::file_map( $row, $id, $state );
		}
	}

	/**
	 * Put the file in $tmp. '' when it is there, else why not.
	 *
	 * @param array      $row   A media row.
	 * @param ZipArchive $zip   The site file.
	 * @param array      $state The import.
	 * @param string     $tmp   Where to put it.
	 */
	private static function fetch( array $row, ZipArchive $zip, array $state, string $tmp ): string {
		if ( '' !== (string) $row['entry'] ) {
			$entries = (array) $state['entries'];
			$sha     = (string) ( $state['manifest']['files'][ $row['entry'] ]['sha256'] ?? '' );
			$ok      = isset( $entries[ $row['entry'] ] ) && '' !== $sha && WPBun_AI_Builder_Transfer_Zip::copy( $zip, $entries[ $row['entry'] ], $tmp, $sha );

			return $ok ? '' : __( 'it could not be read from the file, or it was changed after the export', 'wpbun-ai-builder' );
		}
		$url     = (string) $row['url'];
		$uploads = (string) $state['manifest']['uploads'];
		if ( '' === $url || 0 !== strpos( $url, $uploads . '/' ) || false !== strpos( substr( $url, strlen( $uploads ) ), '..' ) ) {
			return __( 'its address is not in the old site’s uploads folder', 'wpbun-ai-builder' );
		}
		$got = WPBun_AI_Builder_Clone_Fetch::get( $url, WPBun_AI_Builder_Transfer::MAX_MEDIA, 30 );
		if ( is_wp_error( $got ) ) {
			/* translators: %s: why the download failed. */
			return sprintf( __( 'it could not be downloaded from the old site (%s). Is the old site still online?', 'wpbun-ai-builder' ), $got->get_error_message() );
		}

		return false === file_put_contents( $tmp, (string) $got['body'] ) ? __( 'it could not be stored', 'wpbun-ai-builder' ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * Why a file is not of the kind its row says, judged by its content.
	 *
	 * @param string $tmp The file.
	 * @param array  $row Its row.
	 */
	public static function why_type( string $tmp, array $row ): string {
		$name = (string) $row['original'];
		$ext  = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
		$head = (string) file_get_contents( $tmp, false, null, 0, 8 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( 'font' === $row['kind'] ) {
			$ok = ( 'woff2' === $ext && 'wOF2' === substr( $head, 0, 4 ) ) || ( 'woff' === $ext && 'wOFF' === substr( $head, 0, 4 ) ) || ( 'ttf' === $ext && in_array( substr( $head, 0, 4 ), array( "\0\1\0\0", 'true', 'OTTO' ), true ) );

			return $ok ? '' : __( 'it is not a font file', 'wpbun-ai-builder' );
		}
		if ( ! function_exists( 'wp_check_filetype_and_ext' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$checked = wp_check_filetype_and_ext( $tmp, $name );
		if ( empty( $checked['type'] ) || ( WPBun_AI_Builder_Transfer::MEDIA_TYPES[ $ext ] ?? '' ) !== $checked['type'] ) {
			return __( 'its content is not what its name says, or this site does not take that kind of file', 'wpbun-ai-builder' );
		}
		if ( 0 === strpos( (string) $checked['type'], 'image/' ) && false === wp_getimagesize( $tmp ) ) {
			return __( 'it is not a picture', 'wpbun-ai-builder' );
		}

		return '';
	}

	/**
	 * Add a file to the library, under the year and month folder it had when that is free.
	 *
	 * @param array  $row   A media row.
	 * @param string $tmp   The file.
	 * @param string $sha   Its sha256.
	 * @param array  $state The import (changed).
	 * @return int The attachment, or 0.
	 */
	private static function add( array $row, string $tmp, string $sha, array &$state ): int {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$folder = dirname( (string) $row['file'] );
		$time   = 1 === preg_match( '#^\d{4}/\d{2}$#D', $folder ) ? $folder : null;
		$file   = array(
			'name'     => (string) $row['original'],
			'tmp_name' => $tmp,
			'size'     => (int) filesize( $tmp ),
			'error'    => 0,
		);
		$moved  = wp_handle_sideload(
			$file,
			array(
				'test_form' => false,
				'test_type' => true,
			),
			$time
		);
		if ( ! is_array( $moved ) || isset( $moved['error'] ) ) {
			/* translators: 1: a file name, 2: why. */
			$state['problems'][] = sprintf( __( 'The file %1$s was left out: %2$s', 'wpbun-ai-builder' ), (string) $row['original'], (string) ( $moved['error'] ?? '' ) );
			return 0;
		}
		$id = wp_insert_attachment(
			wp_slash(
				array(
					'post_mime_type' => (string) $moved['type'],
					'post_title'     => (string) $row['title'],
					'post_excerpt'   => (string) ( $row['caption'] ?? '' ),
					'post_content'   => (string) ( $row['description'] ?? '' ),
					'post_status'    => 'inherit',
					'post_author'    => get_current_user_id(),
				)
			),
			(string) $moved['file'],
			0,
			true
		);
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		wp_update_attachment_metadata( (int) $id, self::metadata( (int) $id, (string) $moved['file'], 'site-icon' === ( $row['context'] ?? '' ) ) );
		update_post_meta( (int) $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( (string) ( $row['alt'] ?? '' ) ) ) );
		update_post_meta( (int) $id, self::META_SHA, $sha );
		if ( '' !== (string) ( $row['photo'] ?? '' ) ) {
			update_post_meta( (int) $id, WPBun_AI_Builder_Options::META_PHOTO, wp_slash( sanitize_text_field( (string) $row['photo'] ) ) );
		}
		$state['created']['media'][] = (int) $id;

		return (int) $id;
	}

	/**
	 * When a file's name or folder changed, the old address (without size and extension) => the new one.
	 *
	 * @param array $row   A media row.
	 * @param int   $id    Its attachment here.
	 * @param array $state The import (changed).
	 */
	private static function file_map( array $row, int $id, array &$state ): void {
		$new_file = (string) get_post_meta( $id, '_wp_attached_file', true );
		$old_base = dirname( (string) $row['file'] ) . '/' . pathinfo( (string) $row['original'], PATHINFO_FILENAME );
		$new_path = function_exists( 'wp_get_original_image_path' ) ? (string) wp_get_original_image_path( $id ) : '';
		$new_name = '' !== $new_path ? basename( $new_path ) : basename( $new_file );
		$new_base = dirname( $new_file ) . '/' . pathinfo( $new_name, PATHINFO_FILENAME );
		if ( '' !== $new_file && ltrim( (string) $row['file'], './' ) !== $new_file ) {
			$state['maps']['exact'][ $state['manifest']['uploads'] . '/' . ltrim( (string) $row['file'], './' ) ] = WPBun_AI_Builder_Transfer::uploads_url() . '/' . $new_file;
		}
		if ( '' !== $new_file && $old_base !== $new_base ) {
			$state['maps']['files'][ $state['manifest']['uploads'] . '/' . ltrim( $old_base, './' ) ] = WPBun_AI_Builder_Transfer::uploads_url() . '/' . ltrim( $new_base, './' );
		}
	}

	/**
	 * A font file into the font library's folder, under its own name when that is free.
	 *
	 * @param array  $row   A media row.
	 * @param string $tmp   The file.
	 * @param array  $state The import (changed).
	 */
	private static function font( array $row, string $tmp, array &$state ): void {
		$dir  = wp_get_font_dir();
		$path = untrailingslashit( (string) $dir['path'] );
		$name = sanitize_file_name( (string) $row['original'] );
		if ( ! wp_mkdir_p( $path ) ) {
			return;
		}
		if ( is_file( $path . '/' . $name ) ) {
			// The same font is already here; a different file of the same name is never overwritten.
			if ( ! hash_equals( (string) hash_file( 'sha256', $path . '/' . $name ), (string) hash_file( 'sha256', $tmp ) ) ) {
				/* translators: %s: a file name. */
				$state['problems'][] = sprintf( __( 'The font file %s was left out: this site has another file of that name in its font library.', 'wpbun-ai-builder' ), $name );
			}
			wp_delete_file( $tmp );
			return;
		}
		rename( $tmp, $path . '/' . $name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		$state['created']['fonts'][] = $name;
	}

	/**
	 * The sizes of a new attachment; for the site icon also the icon sizes WordPress makes when one is cropped.
	 *
	 * @param int    $id   The attachment.
	 * @param string $file Its file.
	 * @param bool   $icon Whether it is the site icon.
	 * @return array
	 */
	private static function metadata( int $id, string $file, bool $icon ): array {
		$sizes = null;
		if ( $icon ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
			update_post_meta( $id, '_wp_attachment_context', 'site-icon' );
			$sizes = array( new WP_Site_Icon(), 'additional_sizes' );
			add_filter( 'intermediate_image_sizes_advanced', $sizes );
		}
		$meta = wp_generate_attachment_metadata( $id, $file );
		if ( null !== $sizes ) {
			remove_filter( 'intermediate_image_sizes_advanced', $sizes );
		}

		return is_array( $meta ) ? $meta : array();
	}
}
