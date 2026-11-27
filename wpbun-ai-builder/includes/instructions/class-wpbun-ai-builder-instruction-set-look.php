<?php
/**
 * set_look (round 9): the look of the site (WPBun_AI_Builder_Look). Checked against the design in use, kept in its
 * option, its colours written into the global styles with its font pairing. Everything it changed goes back with
 * undo.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction set_look.
 */
final class WPBun_AI_Builder_Instruction_Set_Look implements WPBun_AI_Builder_Instruction {

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design ) {
			return new WP_Error( 'wpbun_no_design', __( 'Apply a design first. A look is worked into the design that is in use.', 'wpbun-ai-builder' ) );
		}
		$look     = $in['look'];
		$problems = null === $look ? array() : WPBun_AI_Builder_Look::check( $look, WPBun_AI_Builder_Look::env( $design ) );
		if ( array() !== $problems ) {
			return new WP_Error( 'wpbun_bad_look', __( 'This look cannot be used with the design of this site, so nothing was changed.', 'wpbun-ai-builder' ), array( 'problems' => array_slice( $problems, 0, 10 ) ) );
		}
		$before = WPBun_AI_Builder_Look::stored();
		if ( $dry || $before === $look ) {
			return array(
				'changed' => false,
				'undo'    => array(),
			);
		}

		$undo   = array(
			'look'  => $before,
			'brand' => get_option( WPBun_AI_Builder_Options::BRAND, null ),
		);
		$brand  = $this->store( $design, $look );
		$styles = $this->styles( $design, $look, $brand, $undo );
		if ( is_wp_error( $styles ) ) {
			return $styles;
		}
		$undo += $styles;
		// The footer follows the look (plain or centred).
		if ( WPBun_AI_Builder_Plugin::theme_ready() ) {
			$undo += WPBun_AI_Builder_Site_Parts::footer_undo( $design );
		}

		return array(
			'changed' => true,
			'look'    => null === $look ? null : array(
				'fonts' => $look['fonts'],
				'hero'  => $look['hero'],
			),
			'undo'    => $undo,
		);
	}

	/**
	 * Keep the look and the colours that go with it, or take both off.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param array|null              $look   The look; null takes it off.
	 * @return array The colours the styles are written with: `primary`, `accent`.
	 */
	private function store( WPBun_AI_Builder_Design $design, $look ): array {
		if ( null === $look ) {
			// The look is taken off: the design's own colours and its first pairing come back.
			$colours = WPBun_AI_Builder_Admin_Plan::design_colours( $design );
			delete_option( WPBun_AI_Builder_Options::LOOK );
			delete_option( WPBun_AI_Builder_Options::BRAND );

			return array(
				'primary' => $colours['primary'],
				'accent'  => '' !== $colours['accent'] ? $colours['accent'] : null,
			);
		}
		$brand = array(
			'primary' => $look['primary'],
			'accent'  => $look['secondary'],
		);
		update_option( WPBun_AI_Builder_Options::LOOK, $look, true );
		update_option( WPBun_AI_Builder_Options::BRAND, $brand, true );

		return $brand;
	}

	/**
	 * Write the global styles: the pairing first (tree() keeps the pairing it finds), then the colours with the
	 * look's own over them. When they cannot be written, the look and the colours go back as they were, and so
	 * does a pairing that was just written.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @param array|null              $look   The look.
	 * @param array                   $brand  The colours.
	 * @param array                   $undo   `look` and `brand` as they were.
	 * @return array|WP_Error What undo needs: `styles` => the styles as they were, or nothing when none changed.
	 */
	private function styles( WPBun_AI_Builder_Design $design, $look, array $brand, array $undo ) {
		$pairing = null === $look ? (string) array_key_first( (array) ( $design->manifest()['font_pairings'] ?? array( 'clean' => 1 ) ) ) : $look['fonts'];
		$fonts   = WPBun_AI_Builder_Global_Styles::apply( WPBun_AI_Builder_Global_Styles::fonts( $design, $pairing ) );
		$styles  = is_wp_error( $fonts ) ? $fonts : WPBun_AI_Builder_Global_Styles::apply( WPBun_AI_Builder_Global_Styles::tree( $design, $brand ) );
		if ( is_wp_error( $styles ) ) {
			$this->put_back( $undo );
			if ( ! is_wp_error( $fonts ) && $fonts['changed'] ) {
				WPBun_AI_Builder_Global_Styles::restore( $fonts['previous'] );
			}

			return $styles;
		}
		if ( $fonts['changed'] ) {
			return array( 'styles' => $fonts['previous'] );
		}

		return $styles['changed'] ? array( 'styles' => $styles['previous'] ) : array();
	}

	/**
	 * Put the look and the colours back as they were.
	 *
	 * @param array $undo `look` and `brand` as they were; null for none.
	 */
	private function put_back( array $undo ): void {
		null === $undo['look'] ? delete_option( WPBun_AI_Builder_Options::LOOK ) : update_option( WPBun_AI_Builder_Options::LOOK, $undo['look'], true );
		null === $undo['brand'] ? delete_option( WPBun_AI_Builder_Options::BRAND ) : update_option( WPBun_AI_Builder_Options::BRAND, $undo['brand'], true );
	}
}
