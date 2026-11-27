<?php
/**
 * Prints the stylesheet of a custom section in front of it, scoped to the section: the group block gets a class of
 * its own and `.section` in the stylesheet becomes that class. The stylesheet is checked again here, because the
 * block's metadata can be edited by hand after it was kept.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The stylesheets of custom sections, on the page, and the plugin's icons and behaviours where a block asks for one.
 */
final class WPBun_AI_Builder_Protocol2_Custom_Styles {

	/**
	 * The stylesheet of the plugin's icons (assets/src/kit/).
	 */
	const KIT = 'wpbun-ai-builder-kit';

	/**
	 * Register the hook.
	 */
	public static function boot(): void {
		add_filter( 'render_block_core/group', array( __CLASS__, 'render' ), 10, 2 );
	}

	/**
	 * The classes that switch a behaviour of the kit on (assets/src/kit/behave.js). Tabs and the carousel are not
	 * here: the plugin's view.js, on every page of a design, has driven those since the first designs.
	 */
	const BEHAVIOURS = array( 'wpbun-compare', 'wpbun-sticky-bar' );

	/**
	 * Load the plugin's icons and behaviours, only on a page that uses one. Tabs and a carousel take the stylesheet
	 * only (the look of plain tabs, the scrolling row); view.js drives them.
	 *
	 * @param string $html A group block as drawn.
	 */
	private static function kit( string $html ): void {
		$script = false;
		foreach ( self::BEHAVIOURS as $class ) {
			$script = $script || false !== strpos( $html, $class );
		}
		if ( ! $script && false === strpos( $html, 'wpbun-i' ) && false === strpos( $html, 'wpbun-stars' ) && false === strpos( $html, 'wpbun-tabs' ) && false === strpos( $html, 'wpbun-carousel' ) ) {
			return;
		}
		wp_enqueue_style( self::KIT, WPBun_AI_Builder_Assets::url( 'kit.css' ), array(), WPBun_AI_Builder_Assets::version( 'kit.css' ) );
		if ( ! $script || wp_script_is( self::KIT, 'enqueued' ) ) {
			return;
		}
		wp_enqueue_script( self::KIT, WPBun_AI_Builder_Assets::url( 'kit.js' ), array(), WPBun_AI_Builder_Assets::version( 'kit.js' ), true );
		wp_localize_script(
			self::KIT,
			'wpbunKit',
			array(
				'before'   => __( 'Before', 'wpbun-ai-builder' ),
				'after'    => __( 'After', 'wpbun-ai-builder' ),
				'compare'  => __( 'Show more of the picture before or after', 'wpbun-ai-builder' ),
				'close'    => __( 'Close', 'wpbun-ai-builder' ),
			)
		);
	}

	/**
	 * A group block with a stylesheet of its own.
	 *
	 * @param mixed $html  The block as drawn.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function render( $html, $block ) {
		if ( is_string( $html ) ) {
			self::kit( $html );
		}
		$css = is_array( $block ) ? ( $block['attrs']['metadata']['wpbunCss'] ?? '' ) : '';
		if ( ! is_string( $css ) || '' === $css || ! is_string( $html ) || '' !== WPBun_AI_Builder_Protocol2_Custom_Css::why( $css ) ) {
			return $html;
		}
		$class = 'wpbun-c-' . substr( md5( $css ), 0, 10 );
		$html  = (string) preg_replace( '/^(\s*<[a-z0-9]+\b[^>]*?\sclass=")/i', '$1' . $class . ' ', $html, 1, $done );

		return 1 === $done ? '<style>' . WPBun_AI_Builder_Protocol2_Custom_Css::scoped( $css, $class ) . '</style>' . $html : $html;
	}
}
