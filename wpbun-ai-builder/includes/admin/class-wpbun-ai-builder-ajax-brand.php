<?php
/**
 * The request about the logo: keep a logo that was drawn in the browser (`logo_mark`). The logo and colours of a built
 * site are changed in Edit with AI, the setup wizard and MCP (start_site, set_look). The door is
 * WPBun_AI_Builder_Admin_Ajax.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The builder's requests, logo and colours.
 */
final class WPBun_AI_Builder_Ajax_Brand {

	/**
	 * Save a logo the screen drew from the initials (a PNG) to the media library, through WordPress's own upload
	 * handling. The file's real type and size are checked there again.
	 */
	public static function logo_mark(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( WPBun_AI_Builder_Admin_Ajax::NONCE, 'upload_files' );

		$data = WPBun_AI_Builder_Ajax_Reply::field( 'data' );
		$max  = (int) ceil( WPBun_AI_Builder_Instructions::MAX_LOGO_BYTES * 4 / 3 ) + 4;
		if ( '' === $data || strlen( $data ) > $max || 1 !== preg_match( '/^[A-Za-z0-9+\/]+={0,2}$/', $data ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'The logo could not be read. Pick the option again, or upload a logo of your own.', 'wpbun-ai-builder' ), 'bad_logo', 422 );
		}
		$name = sanitize_text_field( WPBun_AI_Builder_Ajax_Reply::field( 'name' ) );
		/* translators: %s: business name. */
		$alt = '' === $name ? __( 'Logo', 'wpbun-ai-builder' ) : sprintf( __( '%s logo', 'wpbun-ai-builder' ), $name );

		// What the mark was drawn from (initials, colour, shape). The same mark is saved once: a second build, or a
		// second press, gets the picture that is already in the media library.
		$signature = WPBun_AI_Builder_Admin_Brief::mark_signature( sanitize_text_field( WPBun_AI_Builder_Ajax_Reply::field( 'signature' ) ) );
		$existing  = null === $signature ? array() : get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => 1,
				'fields'      => 'ids',
				'orderby'     => 'ID',
				'order'       => 'DESC',
				'meta_key'    => WPBun_AI_Builder_Options::META_MARK, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup per saved logo.
				'meta_value'  => $signature, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( array() !== $existing && wp_attachment_is_image( (int) $existing[0] ) ) {
			wp_send_json_success(
				array(
					'id'     => (int) $existing[0],
					'url'    => esc_url_raw( (string) wp_get_attachment_url( (int) $existing[0] ) ),
					'reused' => true,
				)
			);
		}

		$attachment = WPBun_AI_Builder_Media::import_logo( $data, 'logo-mark.png', $alt );
		if ( is_wp_error( $attachment ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( $attachment->get_error_message(), 'bad_logo', 422 );
		}
		if ( null !== $signature ) {
			update_post_meta( (int) $attachment, WPBun_AI_Builder_Options::META_MARK, wp_slash( $signature ) );
		}
		// A mark WPBun designed (round 7): the SVG it was drawn from is kept with it, checked here again, and only
		// when it is the picture the signature names.
		$svg = null !== $signature && '@' === $signature[0] ? WPBun_AI_Builder_Svg::clean( WPBun_AI_Builder_Ajax_Reply::field( 'svg' ) ) : null;
		if ( null !== $svg && 0 === strpos( $signature, '@' . substr( md5( $svg ), 0, 7 ) . '|' ) ) {
			update_post_meta( (int) $attachment, WPBun_AI_Builder_Ai_Logo::META_SVG, wp_slash( $svg ) );
		}

		wp_send_json_success(
			array(
				'id'  => (int) $attachment,
				'url' => esc_url_raw( (string) wp_get_attachment_url( $attachment ) ),
			)
		);
	}
}
