<?php
/**
 * Round 10, "Start from a website": the design of the owner's website, as WPBun read it
 * (docs/wordpress-builder/round-10-from-website.md). Two things come with the answer:
 *
 * - `design`: a few plain values read from the page's code (its colours, corners, button shape, font names, and the
 *   outline of the home page's sections). Kept with what was read and sent back with the plan request.
 * - `shot`: a picture of the home page, when WPBun could take one. It is handed to the screenshot of "Start from a
 *   design" (WPBun_AI_Builder_Reference), drawn again and sized there like any upload, and travels once with the
 *   plan request. A small copy of its top is kept for the wizard's preview; it is shown in wp-admin only.
 *
 * The design is a guide for layout and look. No word, photo, logo or font file of the source is kept or used.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The design read from the owner's website.
 */
final class WPBun_AI_Builder_Website_Design {

	/**
	 * What a section of the outline may be, and how a hero may be laid out (WPBun's PageOutline).
	 */
	const TYPES = array( 'hero', 'services', 'cards', 'points', 'steps', 'faq', 'reviews', 'gallery', 'logos', 'numbers', 'about', 'areas', 'form', 'map', 'cta', 'text', 'pair', 'links' );
	const FORMS = array( 'centred', 'split', 'picture', 'picture-centred', 'card', 'plain' );

	/**
	 * The most sections of an outline, and the most characters of a picture as it arrives (base64).
	 */
	const SECTIONS_MAX = 14;
	const SHOT_MAX     = 1250000;

	/**
	 * The preview kept for the wizard: the top of the page, this wide and tall at most.
	 */
	const THUMB_WIDTH  = 360;
	const THUMB_HEIGHT = 450;

	/**
	 * A design in its one shape, or null: colours, numbers, listed words and plain font names only (the same rules
	 * as WPBun's SiteDesign::clean).
	 *
	 * @param mixed $raw What WPBun sent.
	 * @return array|null
	 */
	public static function clean( $raw ) {
		if ( ! is_array( $raw ) || 1 !== ( $raw['v'] ?? null ) ) {
			return null;
		}
		$colours = is_array( $raw['colours'] ?? null ) ? $raw['colours'] : array();
		$fonts   = is_array( $raw['fonts'] ?? null ) ? $raw['fonts'] : array();
		$button  = is_array( $raw['button'] ?? null ) ? $raw['button'] : array();
		$outline = array();
		foreach ( array_slice( is_array( $raw['outline'] ?? null ) ? array_values( $raw['outline'] ) : array(), 0, self::SECTIONS_MAX ) as $entry ) {
			if ( ! is_array( $entry ) || ! in_array( $entry['type'] ?? null, self::TYPES, true ) ) {
				continue;
			}
			$one = array( 'type' => $entry['type'] );
			if ( 'hero' === $entry['type'] ) {
				$one['form'] = self::word( $entry['form'] ?? null, self::FORMS );
			}
			if ( isset( $entry['items'] ) ) {
				$one['items']    = self::number( $entry['items'], 0, 12 );
				$one['pictures'] = true === ( $entry['pictures'] ?? false );
			}
			$outline[] = $one;
		}
		$page = self::colour( $colours['page'] ?? null );
		$text = self::colour( $colours['text'] ?? null );

		return array(
			'v'       => 1,
			'dark'    => true === ( $raw['dark'] ?? false ),
			'colours' => array(
				'page'      => '' !== $page ? $page : '#ffffff',
				'text'      => '' !== $text ? $text : '#111111',
				'primary'   => self::colour( $colours['primary'] ?? null ),
				'secondary' => self::colour( $colours['secondary'] ?? null ),
			),
			'radius'  => self::number( $raw['radius'] ?? -1, -1, 40 ),
			'button'  => array(
				'shape' => self::word( $button['shape'] ?? null, array( 'rounded', 'pill', 'square' ) ),
				'style' => self::word( $button['style'] ?? null, array( 'filled', 'outline' ) ),
			),
			'fonts'   => array(
				'heading' => self::name( $fonts['heading'] ?? null ),
				'body'    => self::name( $fonts['body'] ?? null ),
				'kind'    => self::word( $fonts['kind'] ?? null, array( 'sans', 'serif', 'rounded' ) ),
				'weight'  => (int) ( round( self::number( $fonts['weight'] ?? 700, 100, 900 ) / 100 ) * 100 ),
				'size'    => self::number( $fonts['size'] ?? 0, 0, 200 ),
			),
			'outline' => $outline,
		);
	}

	/**
	 * A colour as #rrggbb, or ''.
	 *
	 * @param mixed $value The value.
	 */
	private static function colour( $value ): string {
		$hex = is_string( $value ) ? WPBun_AI_Builder_Colour::hex( $value ) : null;

		return is_string( $hex ) ? $hex : '';
	}

	/**
	 * One word of a list; the first of the list for anything else.
	 *
	 * @param mixed    $value The value.
	 * @param string[] $list  The words allowed.
	 */
	private static function word( $value, array $list ): string {
		return is_string( $value ) && in_array( $value, $list, true ) ? $value : $list[0];
	}

	/**
	 * A whole number inside a range.
	 *
	 * @param mixed $value The value.
	 * @param int   $low   The least.
	 * @param int   $high  The most.
	 */
	private static function number( $value, int $low, int $high ): int {
		return is_int( $value ) || is_float( $value ) ? max( $low, min( $high, (int) round( $value ) ) ) : $low;
	}

	/**
	 * The name of a font: letters, digits, spaces and hyphens, 40 at most.
	 *
	 * @param mixed $value The value.
	 */
	private static function name( $value ): string {
		return is_string( $value ) ? substr( trim( (string) preg_replace( '/[^A-Za-z0-9 \-]/', '', $value ) ), 0, 40 ) : '';
	}

	/**
	 * Keep the picture WPBun took: checked as a JPEG, written to a temporary file and handed to the screenshot of
	 * "Start from a design", which draws it again. Answers what the website's record keeps of it.
	 *
	 * @param mixed $shot WPBun's `shot`: `type`, `data` (base64).
	 * @return array `hash` ('' when there is no picture), `thumb` (base64 JPEG or '').
	 */
	public static function keep_shot( $shot ): array {
		$none = array(
			'hash'  => '',
			'thumb' => '',
		);
		if ( ! is_array( $shot ) || 'image/jpeg' !== ( $shot['type'] ?? '' ) || ! is_string( $shot['data'] ?? null ) || strlen( $shot['data'] ) > self::SHOT_MAX ) {
			return $none;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- a picture that travelled as text.
		$bytes = base64_decode( $shot['data'], true );
		if ( ! is_string( $bytes ) || 0 !== strpos( $bytes, "\xFF\xD8\xFF" ) ) {
			return $none;
		}
		$file = wp_tempnam( 'wpbun-website-shot' );
		if ( ! is_string( $file ) || '' === $file || false === file_put_contents( $file, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a local temporary file.
			return $none;
		}
		$kept  = WPBun_AI_Builder_Reference::keep( $file );
		$thumb = is_wp_error( $kept ) ? '' : self::thumb( $file );
		wp_delete_file( $file );

		return is_wp_error( $kept ) ? $none : array(
			'hash'  => WPBun_AI_Builder_Reference::hash(),
			'thumb' => $thumb,
		);
	}

	/**
	 * The top of the picture as a small JPEG (base64), for the wizard's preview; '' when it cannot be made.
	 *
	 * @param string $path The picture.
	 */
	private static function thumb( string $path ): string {
		$editor = wp_get_image_editor( $path );
		if ( is_wp_error( $editor ) ) {
			return '';
		}
		$editor->resize( self::THUMB_WIDTH, null, false );
		$size = $editor->get_size();
		if ( (int) $size['height'] > self::THUMB_HEIGHT ) {
			$editor->crop( 0, 0, (int) $size['width'], self::THUMB_HEIGHT );
		}
		$editor->set_quality( 70 );
		$file    = wp_tempnam( 'wpbun-website-thumb' );
		$saved   = $editor->save( $file, 'image/jpeg' );
		$written = is_array( $saved ) && is_string( $saved['path'] ?? null ) ? $saved['path'] : '';
		$bytes   = '' !== $written && is_file( $written ) ? (string) file_get_contents( $written ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local temporary file.
		foreach ( array_unique( array( $file, $written ) ) as $temp ) {
			if ( '' !== $temp && is_file( $temp ) ) {
				wp_delete_file( $temp );
			}
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a picture as text, for the option.
		return '' === $bytes || strlen( $bytes ) > 120000 ? '' : base64_encode( $bytes );
	}

	/**
	 * The picture of a website that is forgotten goes with it, when the kept screenshot is that picture.
	 *
	 * @param array $kept What was kept of the website.
	 */
	public static function drop_shot( array $kept ): void {
		$hash = is_string( $kept['shot'] ?? null ) ? $kept['shot'] : '';
		if ( '' !== $hash && WPBun_AI_Builder_Reference::hash() === $hash ) {
			WPBun_AI_Builder_Reference::forget();
		}
	}

	/**
	 * What the wizard shows of the design: the values, the preview, and whether the owner chose the plain look.
	 *
	 * @param array $kept What was kept of the website.
	 * @return array `design` (or null), `thumb` (a data address or ''), `shot` (whether there is a picture), `plain`.
	 */
	public static function state( array $kept ): array {
		$design = self::clean( $kept['design'] ?? null );
		$thumb  = is_string( $kept['thumb'] ?? null ) && 1 === preg_match( '#^[A-Za-z0-9+/=]+$#', $kept['thumb'] ) ? $kept['thumb'] : '';

		return array(
			'design' => $design,
			'thumb'  => '' !== $thumb ? 'data:image/jpeg;base64,' . $thumb : '',
			'shot'   => is_string( $kept['shot'] ?? null ) && '' !== $kept['shot'] && WPBun_AI_Builder_Reference::hash() === $kept['shot'],
			'plain'  => ! empty( $kept['plain'] ),
		);
	}

	/**
	 * Whether a brief follows the design of its website: it started from one, a design was read and the owner did
	 * not choose the plain look.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function follows( array $brief ): bool {
		return is_array( $brief['website'] ?? null ) && empty( $brief['website']['plain'] );
	}
}
