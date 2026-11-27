<?php
/**
 * set_site_icon through a connection: the favicon from a picture of the media library. A square picture is used as
 * it is; a wide logo is made square by the plugin's own code with WordPress's image editor, either by cutting out a
 * part (crop: x, y and size in per cent of the picture, so the mark of a wide logo can be picked) or by putting the
 * whole picture on a square of a colour (pad). The square is saved at 512 by 512 pixels as a new picture of the
 * media library. WordPress prints the icon itself (the browser tab, the phone's home screen, apple-touch-icon).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * set_site_icon.
 */
final class WPBun_AI_Builder_Mcp_Tools_Icon {

	/**
	 * The side of the icon WordPress asks for.
	 */
	const SIDE = 512;

	/**
	 * Set, make or remove the site icon.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_site_icon( array $in ) {
		$warnings = array();
		$more     = array();
		if ( true === ( $in['remove'] ?? false ) ) {
			$icon = 0;
		} else {
			$icon = self::square( (int) ( $in['image'] ?? 0 ), $in, $warnings, $more );
			if ( is_wp_error( $icon ) ) {
				return $icon;
			}
			if ( isset( $more['preview'] ) ) {
				// A preview only: nothing is kept and the icon is not changed.
				return array(
					'ok'       => true,
					'dry_run'  => true,
					'changed'  => array(),
					'version'  => null,
					'warnings' => $warnings,
				) + $more;
			}
		}
		$answer = WPBun_AI_Builder_Mcp_Run::turn(
			array(
				array(
					'do'   => 'set_site_icon',
					'icon' => $icon,
				),
			),
			$in,
			'site icon'
		);
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$url = (int) get_option( 'site_icon', 0 ) > 0 ? (string) wp_get_attachment_image_url( (int) get_option( 'site_icon', 0 ), 'full' ) : '';

		return WPBun_AI_Builder_Mcp_Run::written( $answer, $more + array( 'site_icon' => self::describe(), 'icon_url' => $url ), $warnings );
	}

	/**
	 * The id of a square picture of at least 512 pixels: the one given, or one made from it. A dry run makes the
	 * icon as a preview file only (its address is in the answer), so nothing is added to the media library.
	 *
	 * @param int      $id       The picture.
	 * @param array    $in       crop, pad, dry_run.
	 * @param string[] $warnings What to tell.
	 * @param array    $more     What else the answer says (preview, part).
	 * @return int|WP_Error
	 */
	private static function square( int $id, array $in, array &$warnings, array &$more ) {
		$meta = $id > 0 ? wp_get_attachment_metadata( $id ) : false;
		if ( ! is_array( $meta ) || ! wp_attachment_is_image( $id ) ) {
			return new WP_Error( 'wpbun_bad_icon', 'image is the id of a picture in the media library (list_media; bring one in with import_image first). Nothing was changed.' );
		}
		$width  = (int) ( $meta['width'] ?? 0 );
		$height = (int) ( $meta['height'] ?? 0 );
		if ( ! isset( $in['crop'] ) && ! isset( $in['pad'] ) ) {
			if ( $width === $height && $width >= self::SIDE ) {
				return $id;
			}
			return new WP_Error( 'wpbun_bad_icon', 'Picture ' . $id . ' is ' . $width . ' by ' . $height . ' pixels. A site icon is square and at least ' . self::SIDE . ' by ' . self::SIDE . ' (WordPress\'s size for the browser tab and a phone\'s home screen). Send "crop" to take a part of it: {"mode": "auto"} finds the mark at the left of a logo, {"mode": "trim"} drops plain edges, or x, y, w, h in per cent; a part that is not square is put on a square ("pad": {"colour": "transparent" or "#ffffff", "margin": 8}). Try with "dry_run": true first: the answer has a preview address. Nothing was changed.' );
		}
		$file = get_attached_file( $id );
		if ( ! is_string( $file ) || ! is_file( $file ) ) {
			return new WP_Error( 'wpbun_bad_icon', 'The file of picture ' . $id . ' is not on the server. Nothing was changed.' );
		}
		$made = WPBun_AI_Builder_Mcp_Icon_Maker::make( $file, isset( $in['crop'] ) ? (array) $in['crop'] : null, isset( $in['pad'] ) ? (array) $in['pad'] : null, $warnings );
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		$more['part'] = $made['box'];
		$dry          = true === ( $in['dry_run'] ?? false );
		$path         = self::file( $dry, $id );
		imagepng( $made['image'], $path['path'] );
		if ( $dry ) {
			$more['preview'] = $path['url'];
			$more['next']    = 'Look at the preview. When it is right, send the same call without dry_run.';
			return $id;
		}

		return self::save( $id, $path['path'], isset( $in['crop'] ) ? 'part' : 'square' );
	}

	/**
	 * Where a made icon is written: the uploads folder, or for a dry run a folder of previews that keeps the last 10.
	 *
	 * @param bool $dry Whether it is a preview.
	 * @param int  $id  The picture it is made from.
	 * @return array path, url.
	 */
	private static function file( bool $dry, int $id ): array {
		$uploads = wp_upload_dir();
		$dir     = $uploads['path'];
		$url     = $uploads['url'];
		if ( $dry ) {
			$dir = trailingslashit( $uploads['basedir'] ) . 'wpbun-icon-previews';
			$url = trailingslashit( $uploads['baseurl'] ) . 'wpbun-icon-previews';
			wp_mkdir_p( $dir );
			$old = glob( $dir . '/preview-*.png' );
			if ( is_array( $old ) && count( $old ) >= 10 ) {
				usort( $old, static fn( $a, $b ) => filemtime( $a ) <=> filemtime( $b ) );
				foreach ( array_slice( $old, 0, count( $old ) - 9 ) as $gone ) {
					wp_delete_file( $gone );
				}
			}
		}
		$name = $dry ? 'preview-' . $id . '-' . wp_generate_password( 8, false ) . '.png' : wp_unique_filename( $dir, 'site-icon-' . $id . '.png' );

		return array(
			'path' => trailingslashit( $dir ) . $name,
			'url'  => trailingslashit( $url ) . $name,
		);
	}

	/**
	 * Keep a made icon as a new picture of the media library, with WordPress's icon sizes.
	 *
	 * @param int    $id   The picture it was made from.
	 * @param string $path The made file.
	 * @param string $how  How it was made, for its title.
	 * @return int|WP_Error
	 */
	private static function save( int $id, string $path, string $how ) {
		$saved = array( 'path' => $path );
		$made  = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'Site icon (' . $how . ' of picture ' . $id . ')',
				'post_status'    => 'inherit',
			),
			$saved['path']
		);
		if ( is_wp_error( $made ) || 0 === (int) $made ) {
			return new WP_Error( 'wpbun_bad_icon', 'The square picture could not be saved in the media library. Nothing was changed.' );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		// WordPress's own icon sizes (32, 180, 192, 270), as the Customizer makes them.
		$sizes = null;
		if ( is_file( ABSPATH . 'wp-admin/includes/class-wp-site-icon.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
			$sizes = array( new WP_Site_Icon(), 'additional_sizes' );
			add_filter( 'intermediate_image_sizes_advanced', $sizes );
		}
		wp_update_attachment_metadata( (int) $made, wp_generate_attachment_metadata( (int) $made, $saved['path'] ) );
		if ( null !== $sizes ) {
			remove_filter( 'intermediate_image_sizes_advanced', $sizes );
		}
		update_post_meta( (int) $made, '_wp_attachment_context', 'site-icon' );

		return (int) $made;
	}

	/**
	 * The site icon in words, for get_site and check_site.
	 */
	public static function describe(): string {
		$id   = (int) get_option( 'site_icon', 0 );
		$meta = $id > 0 ? wp_get_attachment_metadata( $id ) : false;
		if ( ! is_array( $meta ) ) {
			return 'None: browsers show a blank tab icon. set_site_icon makes one from the logo or another picture.';
		}

		return 'Picture ' . $id . ', ' . (int) ( $meta['width'] ?? 0 ) . ' by ' . (int) ( $meta['height'] ?? 0 ) . ' pixels.';
	}
}
