<?php
/**
 * The fields of the builder's content types shown on the site through block bindings: a date field in the site's
 * own date format, and a row that shows a field left out when the entry has no value for it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block bindings of the dynamic parts of a site.
 */
final class WPBun_AI_Builder_Dynamic_Bindings {

	/**
	 * What a paragraph of a template can be bound to besides post meta: a date field, shown in the site's own
	 * date format. The callback is the door, WPBun_AI_Builder_Dynamic, as before.
	 */
	public static function register(): void {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'wpbun-ai-builder/date',
			array(
				'label'              => __( 'Date field', 'wpbun-ai-builder' ),
				'get_value_callback' => array( 'WPBun_AI_Builder_Dynamic', 'date_value' ),
				'uses_context'       => array( 'postId' ),
			)
		);
	}

	/**
	 * A date field of the entry in view, in the site's date format. Only fields of the builder's own content types
	 * are read, so the binding cannot be pointed at other post meta.
	 *
	 * @param mixed $args  `key`: the post meta key.
	 * @param mixed $block The block.
	 * @return string|null
	 */
	public static function date_value( $args, $block ) {
		$key  = is_array( $args ) && is_string( $args['key'] ?? null ) ? $args['key'] : '';
		$post = is_object( $block ) && isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
		if ( '' === $key || $post < 1 || ! self::is_field( (string) get_post_type( $post ), $key ) || ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'read_post', $post ) ) ) {
			return null;
		}
		$value = (string) get_post_meta( $post, $key, true );
		$time  = '' === $value ? false : strtotime( $value . ' 12:00:00' );

		return false === $time ? '' : esc_html( wp_date( (string) get_option( 'date_format', 'j F Y' ), $time ) );
	}

	/**
	 * Whether a post meta key is a field of a content type of this plugin.
	 *
	 * @param string $type The post type.
	 * @param string $key  The meta key.
	 */
	public static function is_field( string $type, string $key ): bool {
		$def = WPBun_AI_Builder_Content_Types::get( $type );
		foreach ( null === $def ? array() : $def['fields'] as $field ) {
			if ( WPBun_AI_Builder_Content_Types::meta_key( $type, (string) $field['name'] ) === $key ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * A row that shows a field (a group with the class `wpbun-field`) is left out when the entry in view has no
	 * value for it, so a card never shows a label with nothing beside it.
	 *
	 * @param mixed $html  The rendered group.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function hide_empty_field( $html, $block ) {
		$class = is_array( $block ) && is_string( $block['attrs']['className'] ?? null ) ? ' ' . $block['attrs']['className'] . ' ' : '';
		if ( false === strpos( $class, ' wpbun-field ' ) ) {
			return $html;
		}
		$key = self::bound_key( (array) ( $block['innerBlocks'] ?? array() ) );
		if ( '' === $key ) {
			return $html;
		}
		$post = (int) get_the_ID();

		return $post > 0 && '' === trim( (string) get_post_meta( $post, $key, true ) ) ? '' : $html;
	}

	/**
	 * The post meta key the first bound block of a list of blocks reads.
	 *
	 * @param array $blocks Parsed blocks.
	 */
	private static function bound_key( array $blocks ): string {
		foreach ( $blocks as $block ) {
			foreach ( (array) ( $block['attrs']['metadata']['bindings'] ?? array() ) as $binding ) {
				if ( is_array( $binding ) && is_string( $binding['args']['key'] ?? null ) ) {
					return $binding['args']['key'];
				}
			}
			$inner = self::bound_key( (array) ( $block['innerBlocks'] ?? array() ) );
			if ( '' !== $inner ) {
				return $inner;
			}
		}

		return '';
	}
}
