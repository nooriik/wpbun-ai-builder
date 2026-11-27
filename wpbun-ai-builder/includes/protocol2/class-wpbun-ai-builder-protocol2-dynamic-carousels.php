<?php
/**
 * add_carousel of protocol 2: a section that slides. Quotes, logos and photos are sent with the instruction; a
 * slider of cards is filled in by WordPress, like a list (WPBun_AI_Builder_Protocol2_Dynamic_Listing_Content).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds a slider.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Carousels {

	/**
	 * An error of a carousel.
	 *
	 * @param string $message What is wrong.
	 */
	private static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_carousel', $message );
	}

	/**
	 * Add a section that slides: quotes, logos, photos, or cards WordPress fills in.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function add( array $in, string $id, bool $dry ) {
		$kind  = $in['kind'] ?? null;
		$names = array(
			'quotes' => __( 'a slider of quotes', 'wpbun-ai-builder' ),
			'logos'  => __( 'a slider of logos', 'wpbun-ai-builder' ),
			'photos' => __( 'a slider of photos', 'wpbun-ai-builder' ),
			'cards'  => __( 'a slider of cards', 'wpbun-ai-builder' ),
		);
		if ( ! is_string( $kind ) || ! isset( $names[ $kind ] ) ) {
			return self::bad( 'kind is quotes, logos, photos or cards (posts or entries of a content type).' );
		}
		$pattern = WPBun_AI_Builder_Protocol2_Dynamic_Support::pattern( 'carousel.' . $kind, $names[ $kind ] );
		if ( is_wp_error( $pattern ) ) {
			return $pattern;
		}
		if ( isset( $in['autoplay'] ) && ! is_bool( $in['autoplay'] ) ) {
			return self::bad( 'autoplay is true or false. Leave it out unless the owner asked for slides that move by themselves.' );
		}
		$content = 'cards' === $kind ? self::cards( $in ) : self::sent( $in, $kind );
		if ( is_wp_error( $content ) ) {
			return $content;
		}
		if ( true === ( $in['autoplay'] ?? false ) ) {
			$content['autoplay'] = true;
		}
		$made = WPBun_AI_Builder_Protocol2_Dynamic_Support::add_section( $in, $pattern, $content, $id, $dry );
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		$made['pattern'] = $pattern;
		/* translators: %s: the section's heading. */
		$made['change'] = sprintf( __( 'Slider added: %s', 'wpbun-ai-builder' ), $content['title'] );

		return $made;
	}

	/**
	 * The content of a slider of cards: what WordPress fills it with.
	 *
	 * @param array $in The instruction.
	 * @return array|WP_Error
	 */
	private static function cards( array $in ) {
		if ( isset( $in['items'] ) ) {
			return self::bad( __( 'A slider of cards is filled in by WordPress: say which type it shows, not the items.', 'wpbun-ai-builder' ) );
		}
		$content = WPBun_AI_Builder_Protocol2_Dynamic_Listing_Content::of( $in, 12, 8 );
		if ( is_wp_error( $content ) ) {
			return $content;
		}
		unset( $content['_taxonomy'] );

		return $content;
	}

	/**
	 * The content of a slider whose items come with the instruction: quotes, logos or photos.
	 *
	 * @param array  $in   The instruction.
	 * @param string $kind quotes, logos or photos.
	 * @return array|WP_Error
	 */
	private static function sent( array $in, string $kind ) {
		if ( array() !== array_intersect_key( $in, array_flip( array( 'type', 'count', 'order', 'category' ) ) ) ) {
			return self::bad( __( 'type, count, order and category belong to a slider of cards. This kind takes items.', 'wpbun-ai-builder' ) );
		}
		$items = $in['items'] ?? null;
		if ( ! is_array( $items ) || array_values( $items ) !== $items || count( $items ) < 2 || count( $items ) > 16 ) {
			return self::bad( __( 'A slider needs 2 to 16 items.', 'wpbun-ai-builder' ) );
		}
		$content = WPBun_AI_Builder_Protocol2_Dynamic_Support::texts(
			$in,
			array(
				'eyebrow' => 40,
				'title'   => 80,
				'intro'   => 240,
			)
		);
		if ( '' === ( $content['title'] ?? '' ) ) {
			return self::bad( __( 'The section needs a heading: send title.', 'wpbun-ai-builder' ) );
		}
		$list = array();
		foreach ( $items as $item ) {
			$one = 'quotes' === $kind ? self::quote( $item ) : ( 'logos' === $kind ? self::logo( $item ) : self::photo( $item ) );
			if ( is_wp_error( $one ) ) {
				return $one;
			}
			$list[] = $one;
		}
		$keys                      = array(
			'quotes' => 'items',
			'logos'  => 'logos',
			'photos' => 'photos',
		);
		$content[ $keys[ $kind ] ] = $list;

		return $content;
	}

	/**
	 * One item of a slider of quotes.
	 *
	 * @param mixed $item What was sent.
	 * @return array|WP_Error
	 */
	private static function quote( $item ) {
		$quote = is_array( $item ) ? WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $item['quote'] ?? '', 320 ) : '';
		if ( '' === $quote ) {
			return self::bad( 'An item of a quotes slider is { quote, name?, detail? }.' );
		}

		return array_filter(
			array(
				'quote'  => $quote,
				'name'   => WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $item['name'] ?? '', 60 ),
				'detail' => WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $item['detail'] ?? '', 60 ),
			),
			'strlen'
		);
	}

	/**
	 * One item of a slider of logos.
	 *
	 * @param mixed $item What was sent: { name } or a name.
	 * @return array|WP_Error
	 */
	private static function logo( $item ) {
		$name = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( is_array( $item ) ? ( $item['name'] ?? '' ) : $item, 24 );

		return '' === $name ? self::bad( 'An item of a logo slider is { name } or a name.' ) : array( 'name' => $name );
	}

	/**
	 * One item of a slider of photos: a picture of the media library or a photo of the design, with its description.
	 *
	 * @param mixed $item What was sent.
	 * @return array|WP_Error
	 */
	private static function photo( $item ) {
		$photo = array();
		if ( is_array( $item ) && is_int( $item['attachment_id'] ?? null ) && wp_attachment_is_image( $item['attachment_id'] ) ) {
			$photo['id'] = $item['attachment_id'];
		} elseif ( is_array( $item ) && is_string( $item['src'] ?? null ) && null !== WPBun_AI_Builder_Designs::bundled_file( WPBun_AI_Builder_Plugin::active_design(), $item['src'] ) ) {
			$photo['src'] = $item['src'];
		} else {
			return self::bad( __( 'An item of a photo slider is a picture of the media library ({ attachment_id, alt }) or a photo of the design ({ src, alt }).', 'wpbun-ai-builder' ) );
		}
		$alt = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $item['alt'] ?? '', 200 );
		if ( '' === $alt && isset( $photo['id'] ) ) {
			$alt = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( get_post_meta( $photo['id'], '_wp_attachment_image_alt', true ), 200 );
		}
		$photo['alt'] = $alt;

		return $photo;
	}
}
