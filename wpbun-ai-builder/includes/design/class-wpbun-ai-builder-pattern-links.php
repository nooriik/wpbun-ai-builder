<?php
/**
 * The links a pattern file writes: an address for an href, a link inside a text, and a row of buttons. One of the
 * classes WPBun_AI_Builder_Pattern hands on to.
 *
 * Uses esc_html, esc_attr and esc_url from WordPress (stubbed in WPBun's tests).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Links and buttons of a pattern.
 */
final class WPBun_AI_Builder_Pattern_Links {

	/**
	 * The key of the section, for example `home.hero`, or ''.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Set up for one section.
	 *
	 * @param string $key The section key, or ''.
	 */
	public function __construct( string $key = '' ) {
		$this->key = $key;
	}

	/**
	 * An address for an href attribute. WordPress escapes `&` as `&#038;`; the block editor saves it as `&amp;`.
	 * Written the editor's way, a page saved in the editor without a change stays byte for byte what was built.
	 *
	 * @param mixed $href The address.
	 */
	public static function href( $href ): string {
		return str_replace( '&#038;', '&amp;', esc_url( WPBun_AI_Builder_Content::safe_href( $href ) ) );
	}

	/**
	 * A link as HTML, for use inside html() and bullets().
	 *
	 * @param string $label The words.
	 * @param mixed  $href  Where it goes.
	 */
	public function link( string $label, $href ): string {
		return '<a href="' . self::href( $href ) . '">' . esc_html( $label ) . '</a>';
	}

	/**
	 * A row of buttons. Each button is array( label, href, class, name ); one without a label or address is left out.
	 *
	 * @param array[] $buttons The buttons.
	 * @param string  $class   Class names of the row.
	 */
	public function buttons( array $buttons, string $class = '' ): string {
		$inner = array();
		foreach ( $buttons as $button ) {
			$label = isset( $button[0] ) && is_scalar( $button[0] ) ? trim( (string) $button[0] ) : '';
			$href  = isset( $button[1] ) && is_string( $button[1] ) ? $button[1] : '';
			$extra = isset( $button[2] ) ? (string) $button[2] : '';
			$name  = isset( $button[3] ) ? (string) $button[3] : '';
			if ( '' === $label || '' === $href ) {
				continue;
			}
			$attrs = array();
			if ( '' !== $extra ) {
				$attrs['className'] = $extra;
			}
			if ( '' !== WPBun_AI_Builder_Pattern_Text::key_of( $this->key, $name ) ) {
				$attrs['metadata'] = array( 'wpbun' => WPBun_AI_Builder_Pattern_Text::key_of( $this->key, $name ) );
			}
			$inner[] = WPBun_AI_Builder_Blocks::open( 'button', $attrs ) . "\n"
				. '<div class="' . esc_attr( trim( 'wp-block-button ' . $extra ) ) . '"><a class="wp-block-button__link wp-element-button" href="' . self::href( $href ) . '">' . esc_html( $label ) . '</a></div>' . "\n"
				. WPBun_AI_Builder_Blocks::close( 'button' );
		}
		if ( array() === $inner ) {
			return '';
		}

		return WPBun_AI_Builder_Blocks::open( 'buttons', '' === $class ? array() : array( 'className' => $class ) ) . "\n"
			. '<div class="' . esc_attr( trim( 'wp-block-buttons ' . $class ) ) . '">' . WPBun_AI_Builder_Pattern_Layout::join( $inner ) . '</div>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'buttons' );
	}
}
