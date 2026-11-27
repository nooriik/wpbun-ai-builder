<?php
/**
 * The media a site file carries (the part `media`): every picture, PDF and video of the media library, and the font
 * files of the font library. Each is its original upload only; the new site makes the smaller sizes itself.
 *
 * A row says where the file was (its path under uploads, so the new site keeps the same addresses where it can) and
 * what WordPress keeps with it (title, alt text, caption, description). `entry` is its name in the zip, '' for a file
 * left out ("without photos": the import downloads it from `url` while the old site is online).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Media of a site file.
 */
final class WPBun_AI_Builder_Transfer_Collect_Media {

	/**
	 * The rows: the library's files first, the fonts after.
	 *
	 * @param bool $files Whether the files go in the zip (false: "without photos"; the fonts always go).
	 * @return array[]
	 */
	public static function rows( bool $files ): array {
		$rows = array();
		$ids  = get_posts(
			array(
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'numberposts'      => WPBun_AI_Builder_Transfer::MAX_ROWS,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'fields'           => 'ids',
				'suppress_filters' => true,
			)
		);
		foreach ( $ids as $id ) {
			$row = self::attachment( (int) $id, $files );
			if ( null !== $row ) {
				$rows[] = $row;
			}
		}

		return array_merge( $rows, self::fonts() );
	}

	/**
	 * One file of the library, or null when it is not of a kind carried or its file is missing.
	 *
	 * @param int  $id    The attachment.
	 * @param bool $files Whether the file goes in the zip.
	 * @return array|null
	 */
	private static function attachment( int $id, bool $files ) {
		$attached = (string) get_post_meta( $id, '_wp_attached_file', true );
		$path     = function_exists( 'wp_get_original_image_path' ) ? (string) wp_get_original_image_path( $id ) : '';
		$path     = '' !== $path && is_file( $path ) ? $path : (string) get_attached_file( $id );
		$ext      = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
		if ( '' === $attached || ! is_file( $path ) || ! isset( WPBun_AI_Builder_Transfer::MEDIA_TYPES[ $ext ] ) || filesize( $path ) > WPBun_AI_Builder_Transfer::MAX_MEDIA ) {
			return null;
		}
		$post = get_post( $id );
		$name = sanitize_file_name( basename( $path ) );

		return array(
			'id'          => $id,
			'kind'        => 'library',
			'file'        => ltrim( $attached, '/' ),
			'original'    => $name,
			'mime'        => WPBun_AI_Builder_Transfer::MEDIA_TYPES[ $ext ],
			'title'       => $post instanceof WP_Post ? (string) $post->post_title : '',
			'caption'     => $post instanceof WP_Post ? (string) $post->post_excerpt : '',
			'description' => $post instanceof WP_Post ? (string) $post->post_content : '',
			'alt'         => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'photo'       => (string) get_post_meta( $id, WPBun_AI_Builder_Options::META_PHOTO, true ),
			// The site icon gets the icon sizes (32, 180, 192, 270) again on the new site.
			'context'     => (int) get_option( 'site_icon' ) === $id ? 'site-icon' : '',
			'url'         => (string) wp_get_attachment_url( $id ),
			'bytes'       => (int) filesize( $path ),
			'entry'       => $files ? 'media/' . $id . '-' . $name : '',
			'path'        => $path,
		);
	}

	/**
	 * The font files of the font library (wp_font_face posts), always in the zip: the new site cannot download them
	 * from elsewhere.
	 *
	 * @return array[]
	 */
	private static function fonts(): array {
		if ( ! function_exists( 'wp_get_font_dir' ) ) {
			return array();
		}
		$dir  = wp_get_font_dir();
		$rows = array();
		$ids  = get_posts(
			array(
				'post_type'   => 'wp_font_face',
				'post_status' => 'publish',
				'numberposts' => 500,
				'fields'      => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			foreach ( (array) get_post_meta( (int) $id, '_wp_font_face_file' ) as $file ) {
				$name = sanitize_file_name( basename( (string) $file ) );
				$path = untrailingslashit( (string) $dir['path'] ) . '/' . $name;
				$ext  = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
				if ( '' === $name || ! is_file( $path ) || ! in_array( $ext, array( 'woff2', 'woff', 'ttf' ), true ) ) {
					continue;
				}
				$rows[] = array(
					'id'       => (int) $id,
					'kind'     => 'font',
					'file'     => $name,
					'original' => $name,
					'mime'     => WPBun_AI_Builder_Transfer::MEDIA_TYPES[ $ext ],
					'url'      => untrailingslashit( (string) $dir['url'] ) . '/' . $name,
					'bytes'    => (int) filesize( $path ),
					'entry'    => 'media/fonts/' . $name,
					'path'     => $path,
				);
			}
		}

		return $rows;
	}
}
