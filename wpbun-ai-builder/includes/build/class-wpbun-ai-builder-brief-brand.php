<?php
/**
 * The logo and the colours of a brief: what was picked (checked as brandLogic.js of the app checks it), what the
 * site has right now, and the signature of a logo made from the initials.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The logo and the colours of a brief.
 */
final class WPBun_AI_Builder_Brief_Brand {

	/**
	 * The logo and the colours. Also used on its own when they are changed after the build.
	 *
	 * @param array $raw    The posted fields.
	 * @param array $errors Errors so far; added to.
	 * @return array logo_mode (none, upload, generated), logo_id, colour_mode (design, own), primary, accent.
	 */
	public static function clean_brand( array $raw, array &$errors ): array {
		$logo_mode   = sanitize_key( is_string( $raw['logo_mode'] ?? null ) ? $raw['logo_mode'] : '' );
		$colour_mode = sanitize_key( is_string( $raw['colour_mode'] ?? null ) ? $raw['colour_mode'] : '' );
		$out         = array(
			'logo_mode'   => in_array( $logo_mode, array( 'upload', 'generated' ), true ) ? $logo_mode : 'none',
			'logo_id'     => 0,
			'colour_mode' => 'own' === $colour_mode ? 'own' : 'design',
			'primary'     => '',
			'accent'      => '',
		);
		// Round 8: a font pairing (set_brand `fonts`); the instruction keeps it only when the design offers it.
		$fonts = sanitize_key( is_string( $raw['fonts'] ?? null ) ? $raw['fonts'] : '' );
		if ( '' !== $fonts ) {
			$out['fonts'] = $fonts;
		}

		if ( 'none' !== $out['logo_mode'] ) {
			$logo_id = absint( is_scalar( $raw['logo_id'] ?? null ) ? $raw['logo_id'] : 0 );
			if ( $logo_id > 0 && wp_attachment_is_image( $logo_id ) ) {
				$out['logo_id'] = $logo_id;
			} else {
				$errors['logo'] = 'upload' === $out['logo_mode']
					? __( 'Choose your logo from the media library, or pick another option above.', 'wpbun-ai-builder' )
					: __( 'The logo was not saved to the media library yet. Press "Use this logo", or pick No logo yet.', 'wpbun-ai-builder' );
			}
		}

		if ( 'own' === $out['colour_mode'] ) {
			$primary = trim( is_string( $raw['primary'] ?? null ) ? sanitize_text_field( $raw['primary'] ) : '' );
			$accent  = trim( is_string( $raw['accent'] ?? null ) ? sanitize_text_field( $raw['accent'] ) : '' );
			if ( '' === $primary ) {
				$errors['primary'] = __( "Pick your main colour, or keep the design's colours.", 'wpbun-ai-builder' );
			} elseif ( null === WPBun_AI_Builder_Brief_Validators::hex( $primary ) ) {
				$errors['primary'] = __( 'Write the main colour as a hex code, like #1a6fe0.', 'wpbun-ai-builder' );
			} else {
				$out['primary'] = (string) WPBun_AI_Builder_Brief_Validators::hex( $primary );
			}
			if ( '' !== $accent && null === WPBun_AI_Builder_Brief_Validators::hex( $accent ) ) {
				$errors['accent'] = __( 'Write the second colour as a hex code, like #fdd835, or leave it empty.', 'wpbun-ai-builder' );
			} elseif ( '' !== $accent ) {
				$out['accent'] = (string) WPBun_AI_Builder_Brief_Validators::hex( $accent );
			}
		}

		return $out;
	}

	/**
	 * The logo and colours the site has right now, in clean_brand()'s shape. The flow and the overview start from
	 * this, not from the stored answers, so a change that was undone (or made in the Site Editor, or by WPBun) is
	 * what the fields show and what a second build keeps. Before the first build there is nothing on the site to
	 * read, so the stored answers stand.
	 *
	 * @param array $brief The stored brief.
	 * @return array logo_mode, logo_id, mark (the signature of a logo made from the initials, or ''), colour_mode,
	 *               primary, accent.
	 */
	public static function current_brand( array $brief ): array {
		$brand  = is_array( $brief['brand'] ?? null ) ? $brief['brand'] : array();
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design || ! WPBun_AI_Builder_Build_Status::has_build() ) {
			return $brand + array( 'mark' => self::mark_of( (int) ( $brand['logo_id'] ?? 0 ) ) );
		}

		$logo_id = (int) get_option( 'site_logo', 0 );
		$logo_id = $logo_id > 0 && wp_attachment_is_image( $logo_id ) ? $logo_id : 0;
		$mark    = self::mark_of( $logo_id );
		$stored  = get_option( WPBun_AI_Builder_Options::BRAND, null );
		$colours = WPBun_AI_Builder_Build_Instructions::design_colours( $design );
		$own     = is_array( $stored ) && is_string( $stored['primary'] ?? null ) && '' !== $stored['primary'];
		// A reset to the design's colours stores the design's own two: that is "the design's colours" again.
		if ( $own && $colours['primary'] === $stored['primary'] && $colours['accent'] === (string) ( $stored['accent'] ?? $colours['accent'] ) ) {
			$own = false;
		}

		return array(
			'logo_mode'   => 0 === $logo_id ? 'none' : ( '' !== $mark ? 'generated' : 'upload' ),
			'logo_id'     => $logo_id,
			'mark'        => $mark,
			'colour_mode' => $own ? 'own' : 'design',
			'primary'     => $own ? (string) $stored['primary'] : '',
			'accent'      => $own ? (string) ( $stored['accent'] ?? '' ) : '',
		);
	}

	/**
	 * What a logo made from the initials was drawn from (`KS|#1a6fe0|square`), or '' for any other picture.
	 *
	 * @param int $attachment_id A picture of the media library.
	 */
	public static function mark_of( int $attachment_id ): string {
		$mark = $attachment_id > 0 ? get_post_meta( $attachment_id, WPBun_AI_Builder_Options::META_MARK, true ) : '';

		return is_string( $mark ) && null !== self::mark_signature( $mark ) ? $mark : '';
	}

	/**
	 * A mark's signature when it has the right shape (initials, colour, shape), else null.
	 *
	 * @param string $value What was sent or stored.
	 * @return string|null
	 */
	public static function mark_signature( string $value ) {
		return 1 === preg_match( '/^[^|<>"\'&\\\\\x00-\x1F]{1,8}\|#[0-9a-f]{6}\|(square|circle)$/u', $value ) ? $value : null;
	}
}
