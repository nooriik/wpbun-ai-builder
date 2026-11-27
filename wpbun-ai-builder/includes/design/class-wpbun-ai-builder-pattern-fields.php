<?php
/**
 * The blocks a pattern file binds to a field of the entry in view (post meta of a content type): a paragraph and a
 * button. One of the classes WPBun_AI_Builder_Pattern hands on to.
 *
 * Uses esc_html and esc_attr from WordPress (stubbed in WPBun's tests).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field blocks of a pattern.
 */
final class WPBun_AI_Builder_Pattern_Fields {

	/**
	 * A paragraph that shows a field of the entry in view (a block binding to post meta, WordPress 6.5 and later).
	 * Nothing is stored in the paragraph itself, so with the plugin off it is empty, never wrong.
	 *
	 * @param string $key    The post meta key.
	 * @param string $class  Class names.
	 * @param string $source `core/post-meta`, or a source of this plugin (`wpbun-ai-builder/date`).
	 */
	public function field( string $key, string $class = '', string $source = 'core/post-meta' ): string {
		if ( 1 !== preg_match( '/^[a-z][a-z0-9_]{1,60}$/', $key ) || 1 !== preg_match( '/^(core\/post-meta|wpbun-ai-builder\/[a-z][a-z-]{1,40})$/', $source ) ) {
			return '';
		}
		$attrs = array();
		if ( '' !== trim( $class ) ) {
			$attrs['className'] = trim( $class );
		}
		$attrs['metadata'] = array(
			'bindings' => array(
				'content' => array(
					'source' => $source,
					'args'   => array( 'key' => $key ),
				),
			),
		);

		return WPBun_AI_Builder_Blocks::open( 'paragraph', $attrs ) . "\n"
			. '<p' . ( '' === trim( $class ) ? '' : ' class="' . esc_attr( trim( $class ) ) . '"' ) . '></p>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'paragraph' );
	}

	/**
	 * A button whose address is a field of the entry in view (a block binding to post meta).
	 *
	 * @param string $label The words on the button.
	 * @param string $key   The post meta key that holds the address.
	 * @param string $class Class names of the button.
	 * @param string $row   Class names of the row.
	 */
	public function field_button( string $label, string $key, string $class = '', string $row = '' ): string {
		if ( '' === $label || 1 !== preg_match( '/^[a-z][a-z0-9_]{1,60}$/', $key ) ) {
			return '';
		}
		$attrs = array();
		if ( '' !== trim( $class ) ) {
			$attrs['className'] = trim( $class );
		}
		$attrs['metadata'] = array(
			'bindings' => array(
				'url' => array(
					'source' => 'core/post-meta',
					'args'   => array( 'key' => $key ),
				),
			),
		);
		$button = WPBun_AI_Builder_Blocks::open( 'button', $attrs ) . "\n"
			. '<div class="' . esc_attr( trim( 'wp-block-button ' . $class ) ) . '"><a class="wp-block-button__link wp-element-button">' . esc_html( $label ) . '</a></div>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'button' );

		return WPBun_AI_Builder_Blocks::open( 'buttons', '' === trim( $row ) ? array() : array( 'className' => trim( $row ) ) ) . "\n"
			. '<div class="' . esc_attr( trim( 'wp-block-buttons ' . $row ) ) . '">' . $button . '</div>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'buttons' );
	}
}
