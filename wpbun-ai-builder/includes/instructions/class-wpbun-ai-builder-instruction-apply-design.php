<?php
/**
 * apply_design: make a design the site's design. Its colours, fonts and spacing go into the global styles, its
 * header and footer into the theme's template parts.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction apply_design.
 */
final class WPBun_AI_Builder_Instruction_Apply_Design implements WPBun_AI_Builder_Instruction {

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		$design = WPBun_AI_Builder_Designs::get( $in['design'] );
		$undo   = array(
			'design' => (string) get_option( WPBun_AI_Builder_Options::DESIGN, '' ),
			'styles' => null,
			'parts'  => array(),
			'theme'  => null,
		);

		$theme = $this->theme( (bool) $in['activate_theme'], $dry );
		if ( is_wp_error( $theme ) ) {
			return $theme;
		}
		$undo['theme'] = $theme;
		if ( $dry ) {
			return array( 'changed' => false );
		}

		$brand  = get_option( WPBun_AI_Builder_Options::BRAND, null );
		$styles = WPBun_AI_Builder_Global_Styles::apply( WPBun_AI_Builder_Global_Styles::tree( $design, is_array( $brand ) ? $brand : null ) );
		if ( is_wp_error( $styles ) ) {
			return $styles;
		}
		$undo['styles'] = $styles['changed'] ? $styles['previous'] : null;
		update_option( WPBun_AI_Builder_Options::DESIGN, $design->slug(), true );
		$changed = $styles['changed'] || null !== $undo['theme'] || $undo['design'] !== $design->slug();

		$parts = $in['template_parts'] ? $this->parts( $design ) : $this->no_parts();
		if ( is_wp_error( $parts ) ) {
			return $parts;
		}
		$undo['parts'] = $parts['undo'];

		return array(
			'changed' => $changed || $parts['changed'],
			'design'  => $design->slug(),
			'parts'   => $parts['written'],
			// Parts the customer edited in the Site Editor: left as they are.
			'kept'    => $parts['kept'],
			'undo'    => $undo,
		);
	}

	/**
	 * The Hello WPBun theme, which a design needs: switched to when the instruction says so and the account may.
	 *
	 * @param bool $activate Whether the instruction allows the switch.
	 * @param bool $dry      True to check only.
	 * @return string|WP_Error|null The theme that was in use before the switch; null when nothing was switched.
	 */
	private function theme( bool $activate, bool $dry ) {
		if ( WPBun_AI_Builder_Plugin::theme_ready() ) {
			return null;
		}
		$theme = wp_get_theme( 'hello-wpbun' );
		if ( ! $activate ) {
			return new WP_Error( 'wpbun_theme_not_active', __( 'This design needs the Hello WPBun theme. Activate it under Appearance, Themes, then try again. Pages you already have are not changed by this.', 'wpbun-ai-builder' ) );
		}
		if ( ! $theme->exists() ) {
			return new WP_Error( 'wpbun_theme_missing', __( 'The Hello WPBun theme is not installed on this site. Install it, then try again.', 'wpbun-ai-builder' ) );
		}
		if ( ! current_user_can( 'switch_themes' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to change the theme.', 'wpbun-ai-builder' ) );
		}
		if ( $dry ) {
			return null;
		}
		$before = get_stylesheet();
		switch_theme( 'hello-wpbun' );

		return $before;
	}

	/**
	 * Write the design's header and footer.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array|WP_Error `written` and `kept` (names of parts), `changed`, `undo` (part => what it was).
	 */
	private function parts( WPBun_AI_Builder_Design $design ) {
		$out = $this->no_parts();
		foreach ( array( 'header', 'footer' ) as $part ) {
			$written = WPBun_AI_Builder_Site_Parts::write_part( $design, $part );
			if ( is_wp_error( $written ) ) {
				return $written;
			}
			if ( null !== $written && ! empty( $written['kept'] ) ) {
				$out['kept'][] = $part;
			} elseif ( null !== $written ) {
				$out['written'][]     = $part;
				$out['changed']       = $out['changed'] || $written['changed'];
				$out['undo'][ $part ] = $written;
			}
		}

		return $out;
	}

	/**
	 * The answer of parts() when no part was written.
	 */
	private function no_parts(): array {
		return array(
			'written' => array(),
			'kept'    => array(),
			'changed' => false,
			'undo'    => array(),
		);
	}
}
