<?php
/**
 * "Let WPBun design one" in the setup wizard (round 7, docs/wordpress-builder/round-7.md).
 *
 * When the owner uploaded no logo, WPBun's AI draws the logo mark (the copy route, `mode: logo`, one small model
 * call). The answer is an SVG, cleaned on WPBun and again here (WPBun_AI_Builder_Svg). The wizard draws it onto a
 * 512 x 512 canvas and saves that PNG through the same path as the initials mark (wpbun_ai_builder_logo_mark), so
 * it lands in the media library, becomes the site logo and, being square, the site icon, and the build's undo puts
 * the earlier logo back. The cleaned SVG is kept on the picture as post meta (META_SVG).
 *
 * The business name beside the mark is the site title in the header and footer, set in the design's own font.
 *
 * Any failure (not connected, no credit, a refused key, a picture that does not pass the checks) answers an error;
 * the wizard then uses the initials mark it already drew.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The AI logo of the setup wizard.
 */
final class WPBun_AI_Builder_Ai_Logo {

	/**
	 * Designs already made for an exact set of answers, so the same answers never pay twice (at most KEEP).
	 */
	const OPTION = WPBun_AI_Builder_Options::AI_LOGOS;

	const KEEP = 8;

	/**
	 * Post meta on the saved PNG: the cleaned SVG it was drawn from.
	 */
	const META_SVG = '_wpbun_ai_builder_logo_svg';

	/**
	 * A logo mark for these answers.
	 *
	 * @param array $in name, kind, description, primary, accent, design, variant.
	 * @return array|WP_Error `svg` (cleaned), `signature` (`@<7 hex>|#colour|square`, the mark meta of the PNG), `reused`.
	 */
	public static function design( array $in ) {
		$asked = self::asked( $in );
		if ( is_wp_error( $asked ) ) {
			return $asked;
		}
		list( $payload, $primary ) = $asked;

		$key   = md5( (string) wp_json_encode( $payload ) );
		$kept  = get_option( self::OPTION, array() );
		$kept  = is_array( $kept ) ? $kept : array();
		$found = isset( $kept[ $key ]['svg'] ) ? WPBun_AI_Builder_Svg::clean( $kept[ $key ]['svg'] ) : null;
		if ( null !== $found ) {
			return array(
				'svg'       => $found,
				'signature' => self::signature( $found, $primary ),
				'reused'    => true,
			);
		}

		$client = WPBun_AI_Builder_Build_Above::client();
		$answer = $client::copy( $payload );
		if ( is_wp_error( $answer ) ) {
			return new WP_Error( $answer->get_error_code(), self::message( $answer ) );
		}
		$svg = WPBun_AI_Builder_Svg::clean( $answer['svg'] ?? null );
		if ( null === $svg ) {
			return new WP_Error( 'wpbun_logo_unsafe', __( 'WPBun could not design a logo this time, so your initials logo is used.', 'wpbun-ai-builder' ) );
		}
		$kept[ $key ] = array(
			'svg' => $svg,
			'at'  => time(),
		);
		update_option( self::OPTION, array_slice( $kept, -self::KEEP, null, true ), false );

		return array(
			'svg'       => $svg,
			'signature' => self::signature( $svg, $primary ),
			'reused'    => false,
		);
	}

	/**
	 * What is sent to WPBun for these answers, or why nothing can be sent.
	 *
	 * @param array $in name, kind, description, primary, accent, design, variant.
	 * @return array|WP_Error The request (the key of a kept design is made from it) and the main colour, in this order.
	 */
	private static function asked( array $in ) {
		$name    = sanitize_text_field( (string) ( $in['name'] ?? '' ) );
		$kind    = sanitize_text_field( (string) ( $in['kind'] ?? '' ) );
		$about   = sanitize_textarea_field( (string) ( $in['description'] ?? '' ) );
		$primary = WPBun_AI_Builder_Brief_Validators::hex( (string) ( $in['primary'] ?? '' ) );
		$accent  = WPBun_AI_Builder_Brief_Validators::hex( (string) ( $in['accent'] ?? '' ) );
		$design  = WPBun_AI_Builder_Designs::get( sanitize_key( (string) ( $in['design'] ?? '' ) ) );
		$variant = max( 0, min( 9, (int) ( $in['variant'] ?? 0 ) ) );
		if ( null === $primary && null !== $design ) {
			// No colour from the screen (a template whose colours the page did not have yet): the template's own
			// main colour, instead of refusing and using the initials (audit 1).
			$primary = WPBun_AI_Builder_Brief_Validators::hex( WPBun_AI_Builder_Build_Instructions::design_colours( $design )['primary'] );
			$accent  = $accent ?? WPBun_AI_Builder_Brief_Validators::hex( WPBun_AI_Builder_Build_Instructions::design_colours( $design )['accent'] );
		}
		if ( '' === $name || null === $design || null === $primary ) {
			return new WP_Error( 'wpbun_logo_input', __( 'Fill in the website name and pick a template first.', 'wpbun-ai-builder' ) );
		}
		$client = WPBun_AI_Builder_Build_Above::client();
		if ( ! $client::ready() ) {
			return new WP_Error( 'wpbun_not_connected', __( 'This site is not connected to WPBun, so your initials logo is used.', 'wpbun-ai-builder' ) );
		}

		$payload = array(
			'v'       => 1,
			'mode'    => 'logo',
			'design'  => $design->slug(),
			'brief'   => array(
				'name'        => mb_substr( $name, 0, 80 ),
				'kind'        => mb_substr( $kind, 0, 80 ),
				'description' => mb_substr( $about, 0, 400 ),
			),
			'colours' => array_filter(
				array(
					'primary' => $primary,
					'accent'  => $accent,
				)
			),
			'variant' => $variant,
		);

		return array( $payload, $primary );
	}

	/**
	 * The mark meta of the PNG made from this SVG (WPBun_AI_Builder_Admin_Brief::mark_signature() shape): `@` and
	 * seven characters of its md5 where the initials go, so the same design is saved once.
	 *
	 * @param string $svg     The cleaned SVG.
	 * @param string $primary The main colour.
	 */
	public static function signature( string $svg, string $primary ): string {
		return '@' . substr( md5( $svg ), 0, 7 ) . '|' . $primary . '|square';
	}

	/**
	 * The one sentence for a failure. Every one of them ends with the initials logo being used.
	 *
	 * @param WP_Error $error What went wrong.
	 */
	public static function message( WP_Error $error ): string {
		$data = $error->get_error_data();
		switch ( $error->get_error_code() ) {
			case 'wpbun_own_key':
				return 'own_key_no_credit' === ( is_array( $data ) ? ( $data['code'] ?? '' ) : '' )
					? __( 'Your Claude API key has no credit left at Anthropic, so WPBun could not design a logo. Your initials logo is used. You can switch to WPBun credits in WPBun AI Builder > Settings.', 'wpbun-ai-builder' )
					: __( 'Anthropic did not accept your Claude API key, so WPBun could not design a logo. Your initials logo is used. Check the key in WPBun AI Builder > Settings.', 'wpbun-ai-builder' );
			case 'wpbun_no_credits':
				return __( 'Your WPBun account has no AI credits left, so your initials logo is used.', 'wpbun-ai-builder' );
			case 'wpbun_not_connected':
				return __( 'WPBun did not accept this site’s connection, so your initials logo is used.', 'wpbun-ai-builder' );
			case 'wpbun_needs_key':
				return __( 'Add your Claude API key in WPBun AI Builder > Settings > AI to get a logo designed. Your initials logo is used.', 'wpbun-ai-builder' );
		}

		return __( 'WPBun could not design a logo this time, so your initials logo is used.', 'wpbun-ai-builder' );
	}
}
