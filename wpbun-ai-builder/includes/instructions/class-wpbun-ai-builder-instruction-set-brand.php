<?php
/**
 * set_brand: the customer's colours, font pairing and logo.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction set_brand.
 */
final class WPBun_AI_Builder_Instruction_Set_Brand implements WPBun_AI_Builder_Instruction {

	/**
	 * What it was before, for the undo list.
	 *
	 * @var array
	 */
	private $undo = array();

	/**
	 * The answer so far.
	 *
	 * @var array
	 */
	private $out = array( 'changed' => false );

	/**
	 * Carry the instruction out: the colours, then the fonts, then the logo. The first that fails ends it.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$failed = null;
		if ( isset( $in['colours'] ) ) {
			$failed = $this->colours( $design, $in['colours'], $dry );
		}
		if ( null === $failed && isset( $in['fonts'] ) ) {
			$failed = $this->fonts( $design, $in['fonts'], $dry );
		}
		if ( null === $failed && array_key_exists( 'logo', $in ) && ! $dry ) {
			$failed = $this->logo( $in['logo'] );
		}
		if ( null !== $failed ) {
			return $failed;
		}
		$this->out['undo'] = $this->undo;

		return $this->out;
	}

	/**
	 * The colours, worked into the design that is in use and written into the global styles.
	 *
	 * @param WPBun_AI_Builder_Design|null $design  The design in use.
	 * @param array                        $colours `primary` and `accent`.
	 * @param bool                         $dry     True to check only.
	 * @return WP_Error|null
	 */
	private function colours( $design, array $colours, bool $dry ) {
		if ( null === $design ) {
			return new WP_Error( 'wpbun_no_design', __( 'Apply a design first. Colours are worked into the design that is in use.', 'wpbun-ai-builder' ) );
		}
		$worked               = WPBun_AI_Builder_Brand_Palette::apply( $design->generated( 'tokens' ), $colours['primary'], $colours['accent'] );
		$this->out['colours'] = $worked['changed'];
		if ( $dry ) {
			return null;
		}
		$styles = WPBun_AI_Builder_Global_Styles::apply( WPBun_AI_Builder_Global_Styles::tree( $design, $colours ) );
		if ( is_wp_error( $styles ) ) {
			return $styles;
		}
		$this->undo['brand']  = get_option( WPBun_AI_Builder_Options::BRAND, null );
		$this->undo['styles'] = $styles['changed'] ? $styles['previous'] : null;
		update_option( WPBun_AI_Builder_Options::BRAND, $colours, true );
		$this->look_follows( $design, $colours );
		// Whether this instruction changed something is what the first write of the styles says.
		$this->out['changed'] = $styles['changed'];

		return null;
	}

	/**
	 * Round 9: with a look in use, its accents and buttons follow the colours picked now (the page, the panels, the
	 * gradient, the shapes and the type stay), and the styles are written once more with them.
	 *
	 * @param WPBun_AI_Builder_Design $design  The design in use.
	 * @param array                   $colours `primary` and `accent`.
	 */
	private function look_follows( WPBun_AI_Builder_Design $design, array $colours ): void {
		$look = WPBun_AI_Builder_Look::stored();
		if ( null === $look ) {
			return;
		}
		$this->undo['look'] = $look;
		update_option( WPBun_AI_Builder_Options::LOOK, WPBun_AI_Builder_Look::with_colours( $look, $colours['primary'], $colours['accent'] ), true );
		$again = WPBun_AI_Builder_Global_Styles::apply( WPBun_AI_Builder_Global_Styles::tree( $design, $colours ) );
		if ( ! is_wp_error( $again ) && $again['changed'] ) {
			$this->undo['styles'] = $this->undo['styles'] ?? $again['previous'];
		}
	}

	/**
	 * Round 8: a font pairing of the design, set in the global styles (WPBun_AI_Builder_Global_Styles::fonts).
	 *
	 * @param WPBun_AI_Builder_Design|null $design The design in use.
	 * @param string                       $name   The pairing.
	 * @param bool                         $dry    True to check only.
	 * @return WP_Error|null
	 */
	private function fonts( $design, string $name, bool $dry ) {
		if ( null === $design || ! is_array( $design->manifest()['font_pairings'][ $name ] ?? null ) ) {
			return new WP_Error( 'wpbun_bad_fonts', __( 'The design in use has no font pairing of that name.', 'wpbun-ai-builder' ) );
		}
		if ( ! $dry ) {
			$styles = WPBun_AI_Builder_Global_Styles::apply( WPBun_AI_Builder_Global_Styles::fonts( $design, $name ) );
			if ( is_wp_error( $styles ) ) {
				return $styles;
			}
			if ( $styles['changed'] && ! isset( $this->undo['styles'] ) ) {
				$this->undo['styles'] = $styles['previous'];
			}
			$this->out['changed'] = $this->out['changed'] || $styles['changed'];
		}
		$this->out['fonts'] = $name;

		return null;
	}

	/**
	 * The logo: a picture of the media library, a file sent with the instruction, or none.
	 *
	 * @param array|null $logo `attachment_id`, or `data`, `filename` and `alt`; null takes the logo off.
	 * @return WP_Error|null
	 */
	private function logo( $logo ) {
		$before = (int) get_option( 'site_logo', 0 );
		$id     = $this->logo_id( $logo );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( $id !== $before ) {
			// The Site Logo block and the theme's custom logo both read this option.
			0 === $id ? delete_option( 'site_logo' ) : update_option( 'site_logo', $id );
			$this->undo['logo']   = $before;
			$this->out['changed'] = true;
			$this->icon_follows( $id, $before );
		}
		$this->out['logo'] = $id;

		return null;
	}

	/**
	 * The attachment a logo is: the one named, or the file sent, put into the media library.
	 *
	 * @param array|null $logo The logo of the instruction.
	 * @return int|WP_Error 0 for no logo.
	 */
	private function logo_id( $logo ) {
		if ( null === $logo ) {
			return 0;
		}
		if ( isset( $logo['attachment_id'] ) ) {
			if ( ! wp_attachment_is_image( $logo['attachment_id'] ) ) {
				return new WP_Error( 'wpbun_bad_logo', __( 'That logo is not a picture in the media library of this site.', 'wpbun-ai-builder' ) );
			}

			return $logo['attachment_id'];
		}
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to upload files.', 'wpbun-ai-builder' ) );
		}

		return WPBun_AI_Builder_Media::import_logo( $logo['data'], $logo['filename'], (string) $logo['alt'] );
	}

	/**
	 * The logo is also the site icon (the browser tab, the phone's home screen) while the site has none, or still
	 * has the logo this replaces. Only a square-ish picture: a wide wordmark would be unreadable.
	 *
	 * @param int $id     The new logo, 0 for none.
	 * @param int $before The logo it replaces, 0 for none.
	 */
	private function icon_follows( int $id, int $before ): void {
		$icon = (int) get_option( 'site_icon', 0 );
		$size = $id > 0 ? wp_get_attachment_image_src( $id, 'full' ) : false;
		$fits = is_array( $size ) && $size[1] > 0 && $size[2] > 0 && max( $size[1], $size[2] ) / min( $size[1], $size[2] ) <= 1.25;
		if ( ( 0 === $icon || ( $before > 0 && $icon === $before ) ) && ( $fits || ( 0 === $id && $icon > 0 ) ) ) {
			$fits ? update_option( 'site_icon', $id ) : delete_option( 'site_icon' );
			$this->undo['site_icon'] = $icon;
		}
	}
}
