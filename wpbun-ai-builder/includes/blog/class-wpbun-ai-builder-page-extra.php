<?php
/**
 * What a page holds beside its words and status: its title, its address (slug), the page above it and its place
 * among its sisters. The version history keeps the words and status of a page as `post:<id>`; these are one thing
 * of their own, `page-extra:<id>`, kept whole in the state, so update_page is one version that undo_change takes
 * back whole (WPBun_AI_Builder_Blog::hand()).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A page's extras.
 */
final class WPBun_AI_Builder_Page_Extra {

	/**
	 * The fields: field => column of the post.
	 */
	const FIELDS = array(
		'title'  => 'post_title',
		'slug'   => 'post_name',
		'parent' => 'post_parent',
		'order'  => 'menu_order',
	);

	/**
	 * A page's extras as they are now.
	 *
	 * @param int $id The page.
	 * @return array|null Null when there is no such page.
	 */
	public static function read( int $id ) {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
			return null;
		}

		return array(
			'title'  => (string) $post->post_title,
			'slug'   => (string) $post->post_name,
			'parent' => (int) $post->post_parent,
			'order'  => (int) $post->menu_order,
		);
	}

	/**
	 * Write the fields given; the others are left alone. The values are checked (WPBun_AI_Builder_Page_Ops).
	 *
	 * @param int   $id     The page.
	 * @param array $fields Field => value of FIELDS.
	 */
	public static function write( int $id, array $fields ): void {
		$post = array( 'ID' => $id );
		foreach ( self::FIELDS as $field => $column ) {
			if ( array_key_exists( $field, $fields ) ) {
				$post[ $column ] = in_array( $field, array( 'parent', 'order' ), true ) ? (int) $fields[ $field ] : (string) $fields[ $field ];
			}
		}
		if ( count( $post ) > 1 ) {
			wp_update_post( wp_slash( $post ) );
		}
	}

	/**
	 * The history's state.
	 *
	 * @param string $name The page's id.
	 */
	public static function state( string $name ): array {
		$value = self::read( (int) $name );

		return array(
			'value' => $value,
			'hash'  => null === $value ? '' : md5( (string) wp_json_encode( $value ) ),
		);
	}

	/**
	 * Put a state back. A page that is not there, or a state of a page that was not there yet, is left alone: the
	 * page itself (`post:<id>`) goes to the Trash or comes back. A parent that is gone is not put back.
	 *
	 * @param string $name  The page's id.
	 * @param array  $state What state() gave.
	 */
	public static function put( string $name, array $state ): void {
		$value = $state['value'] ?? null;
		if ( ! is_array( $value ) || null === self::read( (int) $name ) ) {
			return;
		}
		if ( (int) $value['parent'] > 0 && ! get_post( (int) $value['parent'] ) instanceof WP_Post ) {
			unset( $value['parent'] );
		}
		self::write( (int) $name, array_intersect_key( $value, self::FIELDS ) );
	}

	/**
	 * What a person calls it.
	 *
	 * @param string $name The page's id.
	 */
	public static function label( string $name ): string {
		$title = (string) get_post_field( 'post_title', (int) $name, 'raw' );

		/* translators: %s: page title. */
		return sprintf( __( 'the title, address and place of the page %s', 'wpbun-ai-builder' ), '' === $title ? __( '(no title)', 'wpbun-ai-builder' ) : $title );
	}
}
