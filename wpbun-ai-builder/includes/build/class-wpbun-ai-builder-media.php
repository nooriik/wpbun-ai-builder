<?php
/**
 * Pictures: a design's own photos and a customer's logo, added to the media library with WordPress's own upload
 * functions, so WordPress checks the file type, makes the sizes and writes the attachment.
 *
 * Nothing is downloaded here. A file comes either from this plugin's own folder or from the body of a checked
 * request.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Media library helper.
 */
final class WPBun_AI_Builder_Media {

	/**
	 * A photo resolver for pages that are saved: a design photo is imported into the media library once and reused
	 * after that; `{id: 12}` names a picture already there.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return callable fn( array $photo ): array with `url` and `id`.
	 */
	public static function library_photos( WPBun_AI_Builder_Design $design ): callable {
		return static function ( array $photo ) use ( $design ): array {
			$none = array(
				'url' => '',
				'id'  => 0,
			);

			if ( isset( $photo['id'] ) && is_int( $photo['id'] ) && $photo['id'] > 0 ) {
				$url = wp_attachment_is_image( $photo['id'] ) ? wp_get_attachment_url( $photo['id'] ) : false;

				return $url ? array(
					'url' => $url,
					'id'  => $photo['id'],
				) : $none;
			}

			$file = WPBun_AI_Builder_Designs::bundled_file( $design, $photo['src'] ?? null );
			if ( null === $file ) {
				// An address on another site is used as it is. It is never fetched.
				return call_user_func( WPBun_AI_Builder_Designs::bundled_photos( $design, '' ), $photo );
			}

			$id = self::import_bundled( $design, $file, isset( $photo['alt'] ) && is_string( $photo['alt'] ) ? $photo['alt'] : '' );
			if ( is_wp_error( $id ) ) {
				return $none;
			}

			return array(
				'url' => (string) wp_get_attachment_url( $id ),
				'id'  => $id,
			);
		};
	}

	/**
	 * A design photo as an attachment: the one imported earlier, or a new one.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $file   The photo in the design's assets/images folder.
	 * @param string                  $alt    The words a screen reader says for it.
	 * @return int|WP_Error The attachment id.
	 */
	public static function import_bundled( WPBun_AI_Builder_Design $design, string $file, string $alt ) {
		$mark  = $design->slug() . '/' . basename( $file );
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => WPBun_AI_Builder_Plugin::META_PHOTO, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup per photo while a page is built.
				'meta_value'     => $mark, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( ! empty( $found ) ) {
			return (int) $found[0];
		}

		// media_handle_sideload moves the file it is given, so it gets a copy.
		self::load_upload_functions();
		$copy = wp_tempnam( basename( $file ) );
		if ( ! $copy || ! copy( $file, $copy ) ) {
			return new WP_Error( 'wpbun_copy_failed', __( 'A design photo could not be copied.', 'wpbun-ai-builder' ) );
		}

		$id = self::sideload( $copy, basename( $file ), $alt );
		if ( ! is_wp_error( $id ) ) {
			update_post_meta( $id, WPBun_AI_Builder_Plugin::META_PHOTO, $mark );
		}

		return $id;
	}

	/**
	 * A logo sent inside a request, as an attachment.
	 *
	 * @param string $base64   The file as base64 (already checked for shape and size).
	 * @param string $filename A simple file name ending in .png, .jpg or .webp (already checked).
	 * @param string $alt      The words a screen reader says for it.
	 * @return int|WP_Error The attachment id.
	 */
	public static function import_logo( string $base64, string $filename, string $alt ) {
		$bytes = base64_decode( $base64, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- A picture carried in JSON.
		if ( false === $bytes || '' === $bytes || strlen( $bytes ) > WPBun_AI_Builder_Instructions::MAX_LOGO_BYTES ) {
			return new WP_Error( 'wpbun_bad_logo', __( 'The logo could not be read, or is larger than 200 KB.', 'wpbun-ai-builder' ) );
		}

		self::load_upload_functions();
		$tmp = wp_tempnam( $filename );
		if ( ! $tmp || false === file_put_contents( $tmp, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A temporary file from wp_tempnam().
			return new WP_Error( 'wpbun_bad_logo', __( 'The logo could not be saved on this server.', 'wpbun-ai-builder' ) );
		}

		// What the file really is, whatever its name says.
		$mime = wp_get_image_mime( $tmp );
		if ( ! in_array( $mime, array( 'image/png', 'image/jpeg', 'image/webp' ), true ) ) {
			wp_delete_file( $tmp );

			return new WP_Error( 'wpbun_bad_logo', __( 'The logo must be a PNG, JPEG or WebP picture.', 'wpbun-ai-builder' ) );
		}

		return self::sideload( $tmp, $filename, $alt );
	}

	/**
	 * WordPress loads its upload functions (wp_tempnam, media_handle_sideload, the image sizes) in wp-admin only.
	 * A REST request, WP-CLI and the front end need them loaded by hand, before the first of them is called.
	 */
	private static function load_upload_functions(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	/**
	 * Hand a temporary file to WordPress's upload handling.
	 *
	 * @param string $tmp  The temporary file.
	 * @param string $name The file name to store it under.
	 * @param string $alt  The alternative text.
	 * @return int|WP_Error The attachment id.
	 */
	private static function sideload( string $tmp, string $name, string $alt ) {
		self::load_upload_functions();

		$id = media_handle_sideload(
			array(
				'name'     => sanitize_file_name( $name ),
				'tmp_name' => $tmp,
			),
			0
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );

			return $id;
		}
		if ( '' !== $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $alt ) ) );
		}

		return (int) $id;
	}
}
