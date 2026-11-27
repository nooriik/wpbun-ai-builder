<?php
/**
 * The ready-made popups offered on WPBun AI Builder > Popups when the owner adds one: the same set Claude picks from
 * in set_popup (WPBun_AI_Builder_Popup_Designs), plus a blank popup. A design with a picture (offer, lightbox)
 * starts with the newest picture of the media library, which the owner changes in the block editor; without any
 * picture it is offered greyed out with the reason.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The designs on Add new.
 */
final class WPBun_AI_Builder_Popups_Designs_Offer {

	/**
	 * The designs to pick from: key => name, about, kind, picture (needs one), ready (false when it cannot start).
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$picture = self::picture();
		$out     = array(
			'blank' => array(
				'name'  => __( 'Blank popup', 'wpbun-ai-builder' ),
				'about' => __( 'A heading and a line in a centred box. Fill it with any blocks.', 'wpbun-ai-builder' ),
				'kind'  => 'modal',
				'ready' => true,
			),
		);
		foreach ( WPBun_AI_Builder_Popup_Designs::all() as $key => $design ) {
			$needs       = in_array( $key, array( 'offer', 'lightbox' ), true );
			$out[ $key ] = array(
				'name'  => (string) $design['about'],
				'about' => $needs && 0 === $picture ? __( 'Needs a picture. Add one to the Media Library first.', 'wpbun-ai-builder' ) : self::line( $design ),
				'kind'  => (string) ( $design['settings']['kind'] ?? 'modal' ),
				'ready' => ! $needs || $picture > 0,
			);
		}

		return $out;
	}

	/**
	 * The line under a design's name: its heading or its text, or what it is for.
	 *
	 * @param array $design A design of WPBun_AI_Builder_Popup_Designs::all().
	 */
	private static function line( array $design ): string {
		$words = (string) ( $design['texts']['heading'] ?? $design['texts']['text'] ?? '' );

		return '' !== $words ? $words : __( 'One picture with its caption, opened from a link.', 'wpbun-ai-builder' );
	}

	/**
	 * A new popup's title, body and settings.
	 *
	 * @param string $design A key of all().
	 * @return array|WP_Error `title`, `content`, `settings`.
	 */
	public static function make( string $design ) {
		$all = self::all();
		if ( ! isset( $all[ $design ] ) || ! $all[ $design ]['ready'] ) {
			return new WP_Error( 'wpbun_bad_popup', __( 'That design cannot be used. Pick another one.', 'wpbun-ai-builder' ) );
		}
		if ( 'blank' === $design ) {
			$made = array(
				'markup'   => "<!-- wp:group {\"className\":\"x-popup\"} -->\n<div class=\"wp-block-group x-popup\"><!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html__( 'Your heading', 'wpbun-ai-builder' ) . "</h2>\n<!-- /wp:heading -->\n<!-- wp:paragraph -->\n<p>" . esc_html__( 'Say what this popup is for in one line.', 'wpbun-ai-builder' ) . "</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->",
				'css'      => '',
				'settings' => array(),
			);
		} else {
			$made = WPBun_AI_Builder_Popup_Designs::make( $design, in_array( $design, array( 'offer', 'lightbox' ), true ) ? array( 'image' => self::picture() ) : array() );
			if ( is_wp_error( $made ) ) {
				return $made;
			}
		}
		$title   = $all[ $design ]['name'];
		$content = WPBun_AI_Builder_Protocol2_Custom::build(
			array(
				'markup' => $made['markup'],
				'css'    => $made['css'],
				'name'   => $title,
			),
			''
		);
		if ( is_wp_error( $content ) ) {
			return $content;
		}
		$checked = WPBun_AI_Builder_Popup_Settings::check( array(), $made['settings'] );

		return array(
			'title'    => $title,
			'content'  => $content,
			'settings' => $checked['settings'],
		);
	}

	/**
	 * The newest picture of the media library, or 0.
	 */
	private static function picture(): int {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'numberposts'    => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);

		return (int) ( $ids[0] ?? 0 );
	}
}
