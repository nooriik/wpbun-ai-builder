<?php
/**
 * Round 9, "Start from a design": the screenshot the owner uploads in the setup wizard, a page whose layout and
 * look WPBun follows (docs/wordpress-builder/round-9-from-screenshot.md).
 *
 * The upload is never used as it came. It is read as a picture (PNG, JPG or WebP by its own bytes, not by its name),
 * drawn again at most 1024 pixels wide and saved as a JPEG, which also drops whatever a camera or an editor wrote
 * into the file. That copy is kept in one option, never in the media library and never under a public address, and
 * only until WPBun has planned the site: then the picture is dropped and its fingerprint stays, so the kept plan
 * still belongs to these answers. WPBun reads the picture for that one request and does not keep it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The reference screenshot of a build.
 */
final class WPBun_AI_Builder_Reference {

	const OPTION = WPBun_AI_Builder_Options::REFERENCE;

	/**
	 * The largest file taken, in bytes, and the most pixels in it.
	 */
	const MAX_UPLOAD = 12582912;
	const MAX_PIXELS = 60000000;

	/**
	 * The copy that is sent: at most this wide, this tall and this many bytes (WPBun takes 900,000).
	 */
	const WIDTH     = 1024;
	const HEIGHT    = 12544;
	const MAX_BYTES = 880000;

	/**
	 * The kinds of picture taken (PHP's IMAGETYPE_* numbers: JPEG, PNG, WebP).
	 */
	const TYPES = array( 2, 3, 18 );

	/**
	 * Read an uploaded file, draw it again and keep the copy.
	 *
	 * @param string $path The uploaded file.
	 * @return array|WP_Error state().
	 */
	public static function keep( string $path ) {
		$not_a_picture = new WP_Error( 'wpbun_bad_reference', __( 'That file is not a PNG, JPG or WebP picture. Save your screenshot as one of these, then upload it again.', 'wpbun-ai-builder' ) );
		if ( ! is_file( $path ) || ! is_readable( $path ) ) {
			return $not_a_picture;
		}
		if ( filesize( $path ) > self::MAX_UPLOAD ) {
			return new WP_Error( 'wpbun_big_reference', __( 'That picture is over 12 MB. Save a smaller copy, then upload it again.', 'wpbun-ai-builder' ) );
		}
		$size = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a file that is no picture answers false.
		if ( ! is_array( $size ) || ! in_array( (int) $size[2], self::TYPES, true ) ) {
			return $not_a_picture;
		}
		list( $width, $height ) = $size;
		if ( $width < 200 || $height < 200 ) {
			return new WP_Error( 'wpbun_small_reference', __( 'That picture is too small to read a design from. Upload a screenshot at least 200 pixels wide and tall.', 'wpbun-ai-builder' ) );
		}
		if ( $width * $height > self::MAX_PIXELS ) {
			return new WP_Error( 'wpbun_big_reference', __( 'That picture is too large to read here. Save a smaller copy, then upload it again.', 'wpbun-ai-builder' ) );
		}

		$bytes = null;
		$cut   = false;
		// A smaller copy each time, until it fits the request.
		foreach ( array( array( self::WIDTH, 82 ), array( self::WIDTH, 68 ), array( 832, 68 ), array( 640, 62 ) ) as $try ) {
			$drawn = self::draw( $path, $try[0], $try[1] );
			if ( is_wp_error( $drawn ) ) {
				return $drawn;
			}
			$cut = $drawn['cut'];
			if ( strlen( $drawn['bytes'] ) <= self::MAX_BYTES ) {
				$bytes = $drawn;
				break;
			}
		}
		if ( null === $bytes ) {
			return new WP_Error( 'wpbun_big_reference', __( 'That picture is too detailed to send. Upload a screenshot of one page, not a photo.', 'wpbun-ai-builder' ) );
		}

		update_option(
			self::OPTION,
			array(
				'hash'   => sha1( $bytes['bytes'] ),
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a picture as text, for the option and the request.
				'data'   => base64_encode( $bytes['bytes'] ),
				'width'  => $bytes['width'],
				'height' => $bytes['height'],
				'cut'    => $cut,
				'at'     => time(),
			),
			false
		);

		return self::state();
	}

	/**
	 * The picture drawn again as a JPEG of at most this width (and HEIGHT tall: a longer page is cut at the bottom).
	 *
	 * @param string $path    The file.
	 * @param int    $width   The most pixels wide.
	 * @param int    $quality The JPEG quality.
	 * @return array|WP_Error `bytes`, `width`, `height`, `cut`.
	 */
	private static function draw( string $path, int $width, int $quality ) {
		$failed = new WP_Error( 'wpbun_bad_reference', __( 'This site could not read that picture. Save it as a JPG, then upload it again.', 'wpbun-ai-builder' ) );
		$editor = wp_get_image_editor( $path );
		if ( is_wp_error( $editor ) ) {
			return $failed;
		}
		$size = $editor->get_size();
		$cut  = false;
		if ( (int) $size['width'] > $width ) {
			$editor->resize( $width, null, false );
			$size = $editor->get_size();
		}
		if ( (int) $size['height'] > self::HEIGHT ) {
			$editor->crop( 0, 0, (int) $size['width'], self::HEIGHT );
			$size = $editor->get_size();
			$cut  = true;
		}
		$editor->set_quality( $quality );
		$file  = wp_tempnam( 'wpbun-reference' );
		$saved = $editor->save( $file, 'image/jpeg' );
		// The editor may add `.jpg` to the name: both are removed.
		$written = is_array( $saved ) && is_string( $saved['path'] ?? null ) ? $saved['path'] : '';
		$bytes   = '' !== $written && is_file( $written ) ? (string) file_get_contents( $written ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local temporary file.
		foreach ( array_unique( array( $file, $written ) ) as $temp ) {
			if ( '' !== $temp && is_file( $temp ) ) {
				wp_delete_file( $temp );
			}
		}
		if ( '' === $bytes ) {
			return $failed;
		}

		return array(
			'bytes'  => $bytes,
			'width'  => (int) $size['width'],
			'height' => (int) $size['height'],
			'cut'    => $cut,
		);
	}

	/**
	 * What is kept, or null.
	 *
	 * @return array|null `hash`, `width`, `height`, `cut`, `at`, and `data` while the picture is still here.
	 */
	private static function kept() {
		$kept = function_exists( 'get_option' ) ? get_option( self::OPTION, null ) : null;

		return is_array( $kept ) && is_string( $kept['hash'] ?? null ) && 1 === preg_match( '/^[a-f0-9]{40}$/', $kept['hash'] ) ? $kept : null;
	}

	/**
	 * The fingerprint of the screenshot of this build, or '' when it has none. Part of the key of the kept plan.
	 */
	public static function hash(): string {
		$kept = self::kept();

		return null === $kept ? '' : $kept['hash'];
	}

	/**
	 * The picture as it travels with the plan request, or null when there is none (or it was sent already).
	 *
	 * @return array|null `type`, `data` (base64).
	 */
	public static function payload() {
		$kept = self::kept();
		if ( null === $kept || ! is_string( $kept['data'] ?? null ) || '' === $kept['data'] ) {
			return null;
		}

		return array(
			'type' => 'image/jpeg',
			'data' => $kept['data'],
		);
	}

	/**
	 * WPBun planned the site: the picture is dropped, its fingerprint stays.
	 */
	public static function spent(): void {
		$kept = self::kept();
		if ( null !== $kept && isset( $kept['data'] ) ) {
			unset( $kept['data'] );
			$kept['sent'] = time();
			update_option( self::OPTION, $kept, false );
		}
	}

	/**
	 * No screenshot any more (the owner took it away, or started another way).
	 */
	public static function forget(): void {
		delete_option( self::OPTION );
	}

	/**
	 * What the wizard shows: whether there is a screenshot, its size, and whether WPBun has read it already.
	 *
	 * @return array `has`, `width`, `height`, `cut`, `sent`.
	 */
	public static function state(): array {
		$kept = self::kept();

		return array(
			'has'    => null !== $kept,
			'width'  => null === $kept ? 0 : (int) ( $kept['width'] ?? 0 ),
			'height' => null === $kept ? 0 : (int) ( $kept['height'] ?? 0 ),
			'cut'    => null !== $kept && ! empty( $kept['cut'] ),
			'sent'   => null !== $kept && ! isset( $kept['data'] ),
		);
	}
}
