<?php
/**
 * upload_image (rows in WPBun_AI_Builder_Mcp_Defs_Site). The bytes go through the clone's media keeper
 * (WPBun_AI_Builder_Clone_Media::keep), which sniffs what the file really is, keeps only JPEG, PNG, WebP, GIF and
 * AVIF of at most 6 MB, and gives the same id for the same bytes. An address goes through import_image's fetch
 * (public addresses only).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Site {

	/**
	 * Upload a picture.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function upload_image( array $in ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'The user of this connection may not add pictures to the site.' );
		}
		if ( isset( $in['data'] ) === isset( $in['url'] ) ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Send the picture as "data" (base64, with "filename") or as "url", one of the two.' );
		}
		$alt = trim( sanitize_text_field( (string) ( $in['alt'] ?? '' ) ) );
		$dry = true === ( $in['dry_run'] ?? false );
		$got = isset( $in['url'] ) ? self::from_url( (string) $in['url'], $alt, $dry ) : self::from_data( $in, $alt, $dry );
		WPBun_AI_Builder_Mcp_Run::touched( 'media' );
		if ( is_wp_error( $got ) ) {
			return $got;
		}
		$id = (int) $got['id'];
		if ( ! $dry && $id > 0 ) {
			if ( '' !== $alt && '' === (string) get_post_meta( $id, WPBun_AI_Builder_Seo_Alt::META, true ) ) {
				update_post_meta( $id, WPBun_AI_Builder_Seo_Alt::META, wp_slash( $alt ) );
			}
			if ( isset( $in['title'] ) ) {
				wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => sanitize_text_field( (string) $in['title'] ) ) ) );
			}
		}
		$warnings = array();
		if ( '' === $alt && $id > 0 && '' === (string) get_post_meta( $id, WPBun_AI_Builder_Seo_Alt::META, true ) ) {
			$warnings[] = 'The picture has no alt text: set_alt_texts gives it one.';
		}
		if ( ! empty( $got['new'] ) && ! $dry ) {
			$warnings[] = 'A picture in the media library is not part of the version history: undo_change does not take it out. The owner can delete it under Media.';
		}

		return array(
			'ok'       => true,
			'dry_run'  => $dry,
			'changed'  => ! empty( $got['new'] ) && ! $dry ? array( 'Picture added to the media library' ) : array(),
			'version'  => null,
			'warnings' => $warnings,
			'media'    => array(
				'id'  => $id,
				'url' => (string) $got['url'],
				'new' => ! empty( $got['new'] ),
				'alt' => $id > 0 ? (string) get_post_meta( $id, WPBun_AI_Builder_Seo_Alt::META, true ) : $alt,
			),
			'use'      => 'In a section\'s content a picture is {"id": <id>, "alt": "..."}. set_image takes the id as "media", create_post and update_post as "image", start_site as "logo".',
		);
	}

	/**
	 * A picture at a public address.
	 *
	 * @param string $url The address.
	 * @param string $alt What it shows.
	 * @param bool   $dry Check only.
	 * @return array|WP_Error
	 */
	private static function from_url( string $url, string $alt, bool $dry ) {
		$url = WPBun_AI_Builder_Mcp_Tools_Source::address( $url );

		return is_wp_error( $url ) ? $url : WPBun_AI_Builder_Mcp_Media::one( $url, $alt, $dry );
	}

	/**
	 * A picture sent as base64.
	 *
	 * @param array  $in  The arguments.
	 * @param string $alt What it shows.
	 * @param bool   $dry Check only.
	 * @return array|WP_Error
	 */
	private static function from_data( array $in, string $alt, bool $dry ) {
		$name = sanitize_file_name( (string) ( $in['filename'] ?? '' ) );
		if ( '' === $name ) {
			return new WP_Error( 'wpbun_no_name', 'Send "filename" with the data, like "porch.jpg".' );
		}
		$data  = (string) preg_replace( '#^data:[a-z0-9.+/-]+;base64,#i', '', trim( (string) $in['data'] ) );
		$bytes = base64_decode( (string) preg_replace( '/\s+/', '', $data ), true );
		if ( false === $bytes || '' === $bytes ) {
			return new WP_Error( 'wpbun_bad_data', 'data is not base64. Send the picture\'s bytes as base64, nothing else.' );
		}
		if ( strlen( $bytes ) > WPBun_AI_Builder_Clone_Media::PICTURE_BYTES ) {
			return new WP_Error( 'wpbun_too_big', 'The picture is ' . round( strlen( $bytes ) / 1000000, 1 ) . ' MB; at most 6 MB is taken. Make it smaller first.' );
		}
		$head = substr( $bytes, 0, 16 );
		$kind = 0 === strpos( $head, "\xFF\xD8\xFF" ) || 0 === strpos( $head, "\x89PNG" ) || 0 === strpos( $head, 'GIF8' ) || ( 0 === strpos( $head, 'RIFF' ) && 'WEBP' === substr( $head, 8, 4 ) ) || 'ftyp' === substr( $head, 4, 4 );
		if ( ! $kind ) {
			return new WP_Error( 'wpbun_not_a_picture', 'That file is not a JPEG, PNG, WebP, GIF or AVIF picture. Drawings (SVG) and other files are not taken.' );
		}
		if ( $dry ) {
			return array( 'id' => 0, 'url' => '', 'new' => true );
		}
		WPBun_AI_Builder_Mcp_Memory::now()->importing = true;
		$kept = WPBun_AI_Builder_Clone_Media::keep(
			sha1( $bytes ),
			$bytes,
			array(
				'kind'   => 'picture',
				'alt'    => $alt,
				'source' => home_url( 'wpbun-upload/' . $name ),
			)
		);
		WPBun_AI_Builder_Mcp_Memory::now()->importing = false;
		if ( null === $kept || empty( $kept['id'] ) ) {
			return new WP_Error( 'wpbun_not_a_picture', 'WordPress did not take that file as a JPEG, PNG, WebP, GIF or AVIF picture, so it was not added.' );
		}

		return array( 'id' => (int) $kept['id'], 'url' => (string) $kept['url'], 'new' => true );
	}
}
