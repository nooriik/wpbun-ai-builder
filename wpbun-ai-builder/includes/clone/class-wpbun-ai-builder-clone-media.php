<?php
/**
 * Round 11, the site clone: the pictures, drawings and font files of a clone, kept on this site. A picture goes to
 * the media library with its alt text and the address it came from (`_wpbun_clone_source`), once: a file whose bytes
 * are already there (`_wpbun_clone_hash`) is used again. A drawing (SVG) is rebuilt by WPBun_AI_Builder_Svg and
 * saved as a file under uploads/wpbun-clone; a font file must be a woff2. Nothing is ever linked from the source.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The files of a clone.
 */
final class WPBun_AI_Builder_Clone_Media {

	const META_SOURCE = '_wpbun_clone_source';
	const META_HASH   = '_wpbun_clone_hash';

	const PICTURE_BYTES = 6000000;
	const FONT_BYTES    = 600000;

	/** The most files of one page. */
	const FILES = 220;

	const FOLDER = 'wpbun-clone';

	const PICTURES = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
		'image/gif'  => 'gif',
		'image/avif' => 'avif',
	);

	/**
	 * Keep one file. Returns what it is on this site, or null when it is not a file a clone may keep.
	 *
	 * @param string $key   The file's key.
	 * @param string $bytes Its bytes.
	 * @param array  $about `kind`, `alt`, `source` from the page's list.
	 * @return array|null `url`, and `id` for a picture in the media library.
	 */
	public static function keep( string $key, string $bytes, array $about ) {
		if ( '' === $bytes || 1 !== preg_match( '/^[0-9a-f]{40}$/', $key ) ) {
			return null;
		}
		if ( 'font' === ( $about['kind'] ?? '' ) ) {
			return strlen( $bytes ) <= self::FONT_BYTES && 0 === strpos( $bytes, 'wOF2' ) ? self::file( 'fonts/' . $key . '.woff2', $bytes ) : null;
		}
		if ( strlen( $bytes ) > self::PICTURE_BYTES ) {
			return null;
		}
		if ( 1 === preg_match( '/^\s*<svg\b/', substr( $bytes, 0, 200 ) ) ) {
			$clean = WPBun_AI_Builder_Svg::clean( $bytes );

			return is_string( $clean ) && '' !== $clean ? self::file( 'drawings/' . sha1( $clean ) . '.svg', $clean ) : null;
		}

		return self::picture( $key, $bytes, $about );
	}

	/**
	 * A file this site already keeps: a picture by the address it came from, a font by its name.
	 *
	 * @param array $about kind, source.
	 * @return array|null `url`, and `id` for a picture.
	 */
	public static function have( array $about ) {
		$source = esc_url_raw( (string) ( $about['source'] ?? '' ), array( 'http', 'https' ) );
		if ( '' === $source || 'svg' === ( $about['kind'] ?? '' ) ) {
			return null;
		}
		if ( 'font' === $about['kind'] ) {
			$uploads = wp_upload_dir( null, false );
			$name    = self::FOLDER . '/fonts/' . sha1( (string) $about['source'] ) . '.woff2';

			return is_file( trailingslashit( (string) $uploads['basedir'] ) . $name ) ? array( 'url' => trailingslashit( (string) $uploads['baseurl'] ) . $name ) : null;
		}
		$found = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => self::META_SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once per picture of a page.
				'meta_value'  => $source, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		return array() !== $found && is_string( wp_get_attachment_url( (int) $found[0] ) ) ? array(
			'id'  => (int) $found[0],
			'url' => (string) wp_get_attachment_url( (int) $found[0] ),
		) : null;
	}

	/**
	 * A picture into the media library, or the one that is already there.
	 *
	 * @param string $key   The file's key.
	 * @param string $bytes Its bytes.
	 * @param array  $about `alt`, `source`.
	 * @return array|null
	 */
	private static function picture( string $key, string $bytes, array $about ) {
		$hash  = sha1( $bytes );
		$found = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => self::META_HASH, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once per new picture of a build.
				'meta_value'  => $hash, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( array() !== $found && is_string( wp_get_attachment_url( (int) $found[0] ) ) ) {
			return array(
				'id'  => (int) $found[0],
				'url' => (string) wp_get_attachment_url( (int) $found[0] ),
			);
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( $key );
		if ( ! $tmp || false === file_put_contents( $tmp, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A temporary file from wp_tempnam().
			return null;
		}
		// What the file really is, whatever its name says.
		$mime = (string) wp_get_image_mime( $tmp );
		if ( ! isset( self::PICTURES[ $mime ] ) ) {
			wp_delete_file( $tmp );

			return null;
		}
		$id = media_handle_sideload(
			array(
				'name'     => self::name( (string) ( $about['source'] ?? '' ), $key ) . '.' . self::PICTURES[ $mime ],
				'tmp_name' => $tmp,
			),
			0
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );

			return null;
		}
		update_post_meta( $id, self::META_HASH, $hash );
		update_post_meta( $id, self::META_SOURCE, esc_url_raw( (string) ( $about['source'] ?? '' ), array( 'http', 'https' ) ) );
		if ( '' !== trim( (string) ( $about['alt'] ?? '' ) ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( (string) $about['alt'] ) ) );
		}

		return array(
			'id'  => (int) $id,
			'url' => (string) wp_get_attachment_url( (int) $id ),
		);
	}

	/**
	 * A file name for a picture from the last part of its address.
	 *
	 * @param string $source The address at the source.
	 * @param string $key    The file's key, for a picture without a usable name.
	 */
	private static function name( string $source, string $key ): string {
		$base = (string) preg_replace( '/\.[A-Za-z0-9]{2,5}$/', '', basename( (string) wp_parse_url( $source, PHP_URL_PATH ) ) );
		$base = substr( sanitize_title( $base ), 0, 60 );

		return '' !== $base ? $base : 'picture-' . substr( $key, 0, 10 );
	}

	/**
	 * A drawing or a font file under uploads/wpbun-clone.
	 *
	 * @param string $relative The file's place in that folder.
	 * @param string $bytes    Its bytes.
	 * @return array|null
	 */
	private static function file( string $relative, string $bytes ) {
		$uploads = wp_upload_dir( null, false );
		$path    = trailingslashit( (string) $uploads['basedir'] ) . self::FOLDER . '/' . $relative;
		if ( ! empty( $uploads['error'] ) || ! wp_mkdir_p( dirname( $path ) ) ) {
			return null;
		}
		if ( ! is_file( $path ) && false === file_put_contents( $path, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A checked file under uploads.
			return null;
		}

		return array( 'url' => trailingslashit( (string) $uploads['baseurl'] ) . self::FOLDER . '/' . $relative );
	}

	/**
	 * Markup or a stylesheet with every picture of the clone at its address on this site. A picture that could not
	 * be kept becomes WordPress's own empty picture, never an address of the source.
	 *
	 * @param string $text Markup or CSS.
	 * @param array  $urls key => address on this site.
	 */
	public static function place( string $text, array $urls ): string {
		$blank = includes_url( 'images/blank.gif' );

		return (string) preg_replace_callback(
			'#' . preg_quote( WPBun_AI_Builder_Clone_Check::TOKEN, '#' ) . '([0-9a-f]{40})\.[a-z0-9]{2,5}#',
			static function ( array $m ) use ( $urls, $blank ): string {
				return isset( $urls[ $m[1] ] ) ? (string) $urls[ $m[1] ] : $blank;
			},
			$text
		);
	}

	/**
	 * While a clone imports its pictures, WordPress makes no smaller copies of them: the pages use each picture
	 * as it was, and a page of sixty pictures would not be done in time otherwise.
	 */
	public static function fast(): void {
		add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 99 );
		add_filter( 'big_image_size_threshold', '__return_false', 99 );
	}
}
