<?php
/**
 * The routes of the SEO tools that are about the whole site: its summary, the site-wide settings and saving them as
 * ONE version of the history, and the pictures of the media library for a screen without the media window.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * SEO routes of the site.
 */
final class WPBun_AI_Builder_Seo_Rest_Site {

	/**
	 * GET /seo/site.
	 *
	 * @return WP_REST_Response
	 */
	public static function site() {
		return rest_ensure_response( WPBun_AI_Builder_Seo_Check::site() );
	}

	/**
	 * GET /seo/settings.
	 *
	 * @return WP_REST_Response
	 */
	public static function settings() {
		return rest_ensure_response( WPBun_AI_Builder_Seo_Settings::settings_view() );
	}

	/**
	 * Store the site-wide settings as ONE version of the history.
	 *
	 * @param array  $in     The settings sent (any subset).
	 * @param int    $origin The page open on the screen, or 0.
	 * @param string $by     `you` or `ai`.
	 * @return array|WP_Error `changed` (bool), `version`.
	 */
	public static function store_settings( array $in, int $origin = 0, string $by = 'you' ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Only an administrator of this site can change the site-wide SEO settings. Ask one to do it.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}
		$now   = WPBun_AI_Builder_Seo_Settings::settings();
		$clean = WPBun_AI_Builder_Seo_Settings::clean_settings( $in, $now );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		if ( $clean === $now ) {
			return array(
				'changed' => false,
				'version' => null,
			);
		}
		$key    = 'option:' . WPBun_AI_Builder_Seo_Settings::OPTION;
		$before = WPBun_AI_Builder_Edit_History::state( $key );
		update_option( WPBun_AI_Builder_Seo_Settings::OPTION, $clean, true );
		WPBun_AI_Builder_Seo_Check::reset();
		$version = WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => $by,
				'kind'    => 'seo',
				'origin'  => $origin,
				'summary' => __( 'Site-wide SEO settings changed', 'wpbun-ai-builder' ),
				'changes' => array( __( 'Site-wide SEO settings changed', 'wpbun-ai-builder' ) ),
				'things'  => array(
					$key => array(
						'before' => $before,
						'after'  => WPBun_AI_Builder_Edit_History::state( $key ),
					),
				),
			)
		);

		return array(
			'changed' => true,
			'version' => '' === $version ? null : $version,
		);
	}

	/**
	 * POST /seo/settings.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_settings( $request ) {
		$body = WPBun_AI_Builder_Seo_Rest::body( $request );
		if ( ! is_array( $body['settings'] ?? null ) ) {
			return new WP_Error( 'wpbun_bad_seo', __( 'Send the settings to save.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		$stored = WPBun_AI_Builder_Seo_Rest_Site::store_settings( $body['settings'], (int) ( $body['post'] ?? 0 ) );
		if ( is_wp_error( $stored ) ) {
			return $stored;
		}

		return rest_ensure_response(
			array(
				'ok'      => true,
				'changed' => $stored['changed'],
				'version' => $stored['version'],
			) + WPBun_AI_Builder_Seo_Settings::settings_view()
		);
	}

	/**
	 * GET /seo/media: the newest pictures of the media library.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function media( $request ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account cannot see the media library. Ask an administrator of this site.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$found  = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'numberposts'    => 40,
				'orderby'        => 'date',
				'order'          => 'DESC',
				's'              => $search,
			)
		);
		$out    = array();
		foreach ( $found as $image ) {
			$data = WPBun_AI_Builder_Seo_Resolver::image_data( (int) $image->ID );
			if ( null === $data ) {
				continue;
			}
			$thumb  = wp_get_attachment_image_src( (int) $image->ID, 'medium' );
			$out[]  = $data + array(
				'thumb' => is_array( $thumb ) ? (string) $thumb[0] : $data['url'],
				'name'  => basename( (string) get_attached_file( (int) $image->ID ) ),
			);
		}

		return rest_ensure_response( array( 'images' => $out ) );
	}
}
