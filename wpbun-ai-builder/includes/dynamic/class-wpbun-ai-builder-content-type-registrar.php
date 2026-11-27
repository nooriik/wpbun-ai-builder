<?php
/**
 * The content types the owner added, registered with WordPress: the post type, its categories and its fields, and
 * the rewrite rules their addresses need.
 *
 * WordPress keeps rewrite rules in the database, so they are written again once when the definitions change, never
 * on every page view: WPBun_AI_Builder_Content_Types::RULES holds a fingerprint of the definitions the stored rules
 * were made for.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registering the builder's content types.
 */
final class WPBun_AI_Builder_Content_Type_Registrar {

	/**
	 * Register every stored type with WordPress: the post type, its categories and its fields.
	 */
	public static function register(): void {
		foreach ( WPBun_AI_Builder_Content_Types::all() as $slug => $def ) {
			self::register_one( $slug, $def );
		}
	}

	/**
	 * Register one type. Also called right after a type is added, so the same request can write its entries.
	 *
	 * @param string $slug The slug.
	 * @param array  $def  The definition.
	 */
	public static function register_one( string $slug, array $def ): void {
		if ( ! function_exists( 'register_post_type' ) ) {
			return;
		}
		$taxonomy = WPBun_AI_Builder_Content_Types::taxonomy( $slug );
		if ( ! empty( $def['categories'] ) && function_exists( 'register_taxonomy' ) ) {
			self::categories( $slug, $taxonomy, $def );
		}
		register_post_type(
			$slug,
			array(
				'labels'       => array(
					'name'          => $def['plural'],
					'singular_name' => $def['singular'],
					/* translators: %s: name of one entry, "Project". */
					'add_new_item'  => sprintf( __( 'Add %s', 'wpbun-ai-builder' ), $def['singular'] ),
					/* translators: %s: name of one entry, "Project". */
					'edit_item'     => sprintf( __( 'Edit %s', 'wpbun-ai-builder' ), $def['singular'] ),
					/* translators: %s: name of the content type, "Projects". */
					'all_items'     => sprintf( __( 'All %s', 'wpbun-ai-builder' ), $def['plural'] ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => ! empty( $def['archive'] ) ? $def['path'] : false,
				'rewrite'      => array(
					'slug'       => $def['path'],
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-index-card',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
				'taxonomies'   => ! empty( $def['categories'] ) ? array( $taxonomy ) : array(),
			)
		);
		if ( ! function_exists( 'register_post_meta' ) ) {
			return;
		}
		foreach ( (array) ( $def['fields'] ?? array() ) as $field ) {
			self::field( $slug, $field );
		}
	}

	/**
	 * The categories of a type.
	 *
	 * @param string $slug     The type's slug.
	 * @param string $taxonomy The taxonomy that holds them.
	 * @param array  $def      The definition.
	 */
	private static function categories( string $slug, string $taxonomy, array $def ): void {
		register_taxonomy(
			$taxonomy,
			array( $slug ),
			array(
				'labels'            => array(
					/* translators: %s: name of the content type, "Projects". */
					'name'          => sprintf( __( '%s categories', 'wpbun-ai-builder' ), $def['singular'] ),
					/* translators: %s: name of one entry, "Project". */
					'singular_name' => sprintf( __( '%s category', 'wpbun-ai-builder' ), $def['singular'] ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => sanitize_title( $slug ) . '-category',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * One field of a type, as post meta the editor and the REST API may read and write.
	 *
	 * @param string $slug  The type's slug.
	 * @param array  $field `name`, `label`, `kind`.
	 */
	private static function field( string $slug, $field ): void {
		$kind = (string) ( $field['kind'] ?? 'text' );
		register_post_meta(
			$slug,
			WPBun_AI_Builder_Content_Types::meta_key( $slug, (string) $field['name'] ),
			array(
				'type'              => 'string',
				'label'             => (string) $field['label'],
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static function ( $value ) use ( $kind ) {
					return (string) WPBun_AI_Builder_Content_Types::clean_value( $kind, $value );
				},
				'auth_callback'     => static function ( $allowed, $key, $post_id ) {
					return current_user_can( 'edit_post', (int) $post_id );
				},
			)
		);
	}

	/**
	 * Write the rewrite rules again when the definitions are not the ones they were written for: after a type was
	 * added, changed or removed, also by an undo or by switching the plugin on again.
	 */
	public static function rules(): void {
		$want = self::fingerprint();
		if ( (string) get_option( WPBun_AI_Builder_Options::TYPES_RULES, '' ) === $want ) {
			return;
		}
		update_option( WPBun_AI_Builder_Options::TYPES_RULES, $want, true );
		flush_rewrite_rules( false );
	}

	/**
	 * What the rewrite rules depend on.
	 */
	private static function fingerprint(): string {
		$parts = array();
		foreach ( WPBun_AI_Builder_Content_Types::all() as $slug => $def ) {
			$parts[] = $slug . ':' . $def['path'] . ':' . ( $def['archive'] ? 'a' : '-' ) . ( $def['categories'] ? 'c' : '-' );
		}

		return array() === $parts ? 'none' : md5( implode( '|', $parts ) );
	}
}
