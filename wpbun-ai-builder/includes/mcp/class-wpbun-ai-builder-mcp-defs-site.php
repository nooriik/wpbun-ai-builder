<?php
/**
 * Tools that keep the site beside its pages' sections (WPBun_AI_Builder_Mcp_Tools says what a row holds): pictures
 * sent from the conversation. Carried out by WPBun_AI_Builder_Mcp_Tools_Site.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * upload_image.
 */
final class WPBun_AI_Builder_Mcp_Defs_Site {

	/**
	 * The longest base64 text taken: a picture of 6 MB.
	 */
	const BASE64 = 8000016;

	/**
	 * The largest picture one request can carry as base64, in words ("750 KB").
	 */
	public static function sent_most(): string {
		$bytes = (int) min( WPBun_AI_Builder_Clone_Media::PICTURE_BYTES, floor( ( WPBun_AI_Builder_Mcp_Endpoint::MAX_UPLOAD - 4096 ) * 3 / 4 ) );

		return $bytes >= 1000000 ? round( $bytes / 1000000, 1 ) . ' MB' : (int) round( $bytes / 1000 ) . ' KB';
	}

	/**
	 * The rows.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$s    = 'WPBun_AI_Builder_Mcp_Schema';
		$rows = array(
			'upload_image' => array(
				'title'  => 'Upload a picture',
				'about'  => 'Add a picture to the media library: one the owner gave in the conversation, as base64 in "data" with a file name, or one at a public address in "url". JPEG, PNG, WebP, GIF or AVIF, at most 6 MB. As base64, a picture of up to ' . self::sent_most() . ' fits in one request (a request of any other tool holds 1 MB); a bigger one goes by url. What the file really is decides, not its name. A photo wider than 1920 px is scaled down to that. The same picture sent again gives the same id. alt says what the picture shows (for people who cannot see it, and for search engines); title names it in the media library. Answers the id: use it as {"id": ..., "alt": "..."} in a section, as "media" in set_image, as "image" of a post, as "logo" in start_site. Upload only pictures the owner has the right to use.',
				'scope'  => 'edit',
				'kind'   => 'write',
				'again'  => true,
				'fields' => array(
					'data'     => $s::text( 'The picture as base64 (a "data:image/...;base64," start is taken too).', self::BASE64, 8 ),
					'filename' => $s::text( 'Its file name, like "porch.jpg", with data.', 120, 1 ),
					'url'      => $s::text( 'A public address of the picture, in place of data.', 600, 8 ),
					'alt'      => $s::text( 'What the picture shows.', WPBun_AI_Builder_Seo_Alt::CHARS ),
					'title'    => $s::text( 'Its name in the media library.', 200, 1 ),
				),
			),
		);
		foreach ( $rows as $name => $row ) {
			$rows[ $name ] = $row + array( 'run' => array( 'WPBun_AI_Builder_Mcp_Tools_Site', $name ) );
		}

		return $rows;
	}
}
