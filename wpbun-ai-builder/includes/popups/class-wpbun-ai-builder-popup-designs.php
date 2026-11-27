<?php
/**
 * Ready-made popups to start from: the owner picks one on Add new, Claude names one in set_popup (`design`) and
 * changes what it needs (`texts`, `settings`, or its own markup later). Each is block markup the block editor opens
 * as it is, with a section stylesheet drawn from the design's tokens (--color-brand, --color-ink, --radius-lg...,
 * with WordPress's presets and plain values behind them), so it fits any design.
 *
 *   estimate    a modal with a heading, a line and the contact form: "Get a free estimate"
 *   newsletter  a box in the lower right corner with the contact form for a name and an email address
 *   offer       a modal with a picture beside the words and a button: for an offer when the visitor is leaving
 *   bar         a bar across the bottom with one line and a button: news, opening times, a sale
 *   lightbox    a large modal with one picture and its caption, opened from a link
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The ready-made popups.
 */
final class WPBun_AI_Builder_Popup_Designs {

	/**
	 * Each design: what it is for, its settings, and its words when none are given.
	 */
	public static function all(): array {
		return array(
			'estimate'   => array(
				'about'    => __( 'Estimate or contact form in a modal', 'wpbun-ai-builder' ),
				'settings' => array( 'kind' => 'modal' ),
				'texts'    => array(
					'heading' => __( 'Get a free estimate', 'wpbun-ai-builder' ),
					'text'    => __( 'Tell us what you need. We reply within one working day.', 'wpbun-ai-builder' ),
					'button'  => __( 'Ask for my estimate', 'wpbun-ai-builder' ),
				),
			),
			'newsletter' => array(
				'about'    => __( 'Newsletter box in a corner', 'wpbun-ai-builder' ),
				'settings' => array(
					'kind'  => 'corner',
					'delay' => 20,
				),
				'texts'    => array(
					'heading' => __( 'News and offers by email', 'wpbun-ai-builder' ),
					'text'    => __( 'One short email a month. Leave any time.', 'wpbun-ai-builder' ),
					'button'  => __( 'Sign me up', 'wpbun-ai-builder' ),
				),
			),
		) + self::more();
	}

	/**
	 * The designs with a picture or a link.
	 */
	private static function more(): array {
		return array(
			'offer'      => array(
				'about'    => __( 'Offer with a picture when a visitor leaves', 'wpbun-ai-builder' ),
				'settings' => array(
					'kind'      => 'modal',
					'size'      => 'large',
					'padding'   => 'none',
					'exit'      => true,
					'frequency' => 'days',
					'days'      => 7,
				),
				'texts'    => array(
					'heading' => __( 'Before you go: 10% off your first job', 'wpbun-ai-builder' ),
					'text'    => __( 'Book this month and mention this offer.', 'wpbun-ai-builder' ),
					'button'  => __( 'Book now', 'wpbun-ai-builder' ),
					'link'    => '/contact/',
				),
			),
			'bar'        => array(
				'about'    => __( 'Announcement bar at the bottom', 'wpbun-ai-builder' ),
				'settings' => array(
					'kind' => 'bottom',
					'load' => true,
				),
				'texts'    => array(
					'text'   => __( 'Open on Saturdays this month, 9 to 1.', 'wpbun-ai-builder' ),
					'button' => __( 'See opening times', 'wpbun-ai-builder' ),
					'link'   => '/contact/',
				),
			),
			'lightbox'   => array(
				'about'    => __( 'Picture in a large modal (lightbox)', 'wpbun-ai-builder' ),
				'settings' => array(
					'kind'    => 'modal',
					'size'    => 'large',
					'padding' => 'none',
				),
				'texts'    => array( 'text' => '' ),
			),
		);
	}

	/**
	 * A design's markup and stylesheet with the words given (the rest its own).
	 *
	 * @param mixed $design Its name.
	 * @param array $texts  heading, text, button, link, image (a picture's id in the media library).
	 * @return array|WP_Error `markup`, `css`, `settings`.
	 */
	public static function make( $design, array $texts ) {
		$all = self::all();
		if ( ! is_string( $design ) || ! isset( $all[ $design ] ) ) {
			return new WP_Error( 'wpbun_bad_popup', 'design is one of ' . implode( ', ', array_keys( $all ) ) . '.' );
		}
		$words = array();
		foreach ( array_merge( $all[ $design ]['texts'], $texts ) as $key => $value ) {
			if ( ! is_string( $value ) && ! is_int( $value ) ) {
				return new WP_Error( 'wpbun_bad_popup', 'texts.' . $key . ' is a text.' );
			}
			$words[ $key ] = is_int( $value ) ? $value : trim( wp_strip_all_tags( $value ) );
		}
		$picture = self::picture( $words['image'] ?? 0, $design );
		if ( is_wp_error( $picture ) ) {
			return $picture;
		}

		if ( 'estimate' === $design || 'newsletter' === $design ) {
			$words['_form'] = WPBun_AI_Builder_Popup_Form::attrs( $design, $words );
			if ( is_wp_error( $words['_form'] ) ) {
				return $words['_form'];
			}
		}
		$colour = (string) ( $words['button_colour'] ?? '' );
		if ( '' !== $colour && 1 !== preg_match( '/^#[0-9a-fA-F]{6}$/', $colour ) ) {
			return new WP_Error( 'wpbun_bad_popup', 'texts.button_colour is a colour like #2f92fa; leave it out to use the site\'s button colour (set_look).' );
		}

		return array(
			'markup'   => self::wrap( $design, self::inner( $design, $words, $picture ) ),
			'css'      => WPBun_AI_Builder_Popup_Design_Css::css( $design ) . ( '' === $colour ? '' : '.section .wp-block-button__link,.section .wpbun-form__button:not(#wpbun){background:' . strtolower( $colour ) . '}' ),
			'settings' => $all[ $design ]['settings'],
		);
	}

	/**
	 * The picture block of a design, '' when it has none.
	 *
	 * @param mixed  $id     The picture's id.
	 * @param string $design The design.
	 * @return string|WP_Error
	 */
	private static function picture( $id, string $design ) {
		if ( ! in_array( $design, array( 'offer', 'lightbox' ), true ) ) {
			return '';
		}
		$url = is_int( $id ) && $id > 0 ? wp_get_attachment_image_url( $id, 'large' ) : false;
		if ( ! $url ) {
			return new WP_Error( 'wpbun_bad_popup', 'The ' . $design . ' design shows a picture: give texts.image, the id of a picture in the media library (list_media, import_image).' );
		}
		$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );

		return '<!-- wp:image {"id":' . $id . ',"sizeSlug":"large","className":"x-picture"} -->' . "\n"
			. '<figure class="wp-block-image size-large x-picture"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $id . '"/></figure>' . "\n"
			. '<!-- /wp:image -->';
	}

	/**
	 * The blocks inside the design's group.
	 *
	 * @param string $design  The design.
	 * @param array  $words   Its words.
	 * @param string $picture Its picture block.
	 */
	private static function inner( string $design, array $words, string $picture ): string {
		$heading = isset( $words['heading'] ) && '' !== $words['heading'] ? "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $words['heading'] ) . "</h2>\n<!-- /wp:heading -->" : '';
		$text    = isset( $words['text'] ) && '' !== $words['text'] ? "<!-- wp:paragraph -->\n<p>" . esc_html( $words['text'] ) . "</p>\n<!-- /wp:paragraph -->" : '';
		$button  = isset( $words['button'] ) && '' !== $words['button'] ? self::button( $words['button'], (string) ( $words['link'] ?? '#' ) ) : '';
		if ( 'estimate' === $design || 'newsletter' === $design ) {
			return $heading . $text . '<!-- wp:wpbun/contact-form ' . wp_json_encode( $words['_form'] ) . ' /-->';
		}
		if ( 'offer' === $design ) {
			return $picture . self::group( 'x-words', $heading . $text . $button );
		}
		if ( 'lightbox' === $design ) {
			return $picture . $text;
		}

		return $text . $button;
	}

	/**
	 * A button.
	 *
	 * @param string $label Its words.
	 * @param string $link  Where it goes.
	 */
	private static function button( string $label, string $link ): string {
		return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . esc_url( $link ) . '">' . esc_html( $label ) . "</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";
	}

	/**
	 * A group with a class around blocks.
	 *
	 * @param string $class  The class.
	 * @param string $blocks The blocks.
	 */
	private static function group( string $class, string $blocks ): string {
		return '<!-- wp:group {"className":"' . $class . '"} -->' . "\n" . '<div class="wp-block-group ' . $class . '">' . $blocks . "</div>\n<!-- /wp:group -->";
	}

	/**
	 * The design's one group around everything.
	 *
	 * @param string $design The design.
	 * @param string $blocks Its blocks.
	 */
	private static function wrap( string $design, string $blocks ): string {
		return self::group( 'x-popup x-popup-' . $design, $blocks );
	}
}
