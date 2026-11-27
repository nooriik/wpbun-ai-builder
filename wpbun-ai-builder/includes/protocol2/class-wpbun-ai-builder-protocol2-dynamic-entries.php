<?php
/**
 * create_entry of protocol 2: one entry of a content type, or a blog post with a picture.
 *
 * Everything the instruction carries is checked before anything is written: the fields against their kind, the
 * picture, the categories. The text itself is written by create_post, which knows the blocks a post may hold; the
 * fields, the categories and the picture are put on the post it made.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes an entry.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Entries {

	/**
	 * Write one entry of a content type (or a blog post), with its fields, categories and picture.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function create( array $in, string $id, bool $dry ) {
		$types = WPBun_AI_Builder_Protocol2_Above::types();
		$type  = $in['type'] ?? null;
		$def   = 'post' === $type ? null : $types::get( $type );
		if ( 'post' !== $type && null === $def ) {
			return WPBun_AI_Builder_Protocol2_Dynamic_Support::listable( is_string( $type ) && 'page' !== $type ? $type : '?' );
		}
		$object = get_post_type_object( (string) $type );
		if ( null === $object || ! current_user_can( $object->cap->edit_posts ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to write this.', 'wpbun-ai-builder' ) );
		}
		$title = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['title'] ?? '', 200 );
		$meta  = self::meta( $in['fields'] ?? array(), $def, (string) $type );
		if ( is_wp_error( $meta ) ) {
			return $meta;
		}
		$image = self::image( $in['image'] ?? null );
		if ( is_wp_error( $image ) ) {
			return $image;
		}
		$categories = $in['categories'] ?? array();
		$taxonomy   = null === $def ? 'category' : ( $def['categories'] ? $types::taxonomy( (string) $type ) : '' );
		if ( ! is_array( $categories ) || count( $categories ) > 5 || ( array() !== $categories && '' === $taxonomy ) ) {
			return new WP_Error( 'wpbun_bad_categories', __( 'categories is a list of up to 5 names, and this content type must have categories switched on.', 'wpbun-ai-builder' ) );
		}
		// An entry with this title is there already: say so instead of writing it twice.
		$twin = '' !== $title && ! $dry ? self::twin( (string) $type, $title ) : null;
		if ( null !== $twin ) {
			return $twin;
		}
		$made = self::write( $in, null === $def ? null : (string) $type, $id, $dry );
		if ( is_wp_error( $made ) || $dry ) {
			return $made;
		}
		$post = (int) $made['post'];
		self::fill( $post, $meta, $categories, $taxonomy );
		self::picture( $post, $image );
		$made['view'] = (string) get_permalink( $post );
		$made['type'] = (string) $type;
		if ( null !== $def ) {
			$made['change'] = sprintf(
				/* translators: 1: name of one entry ("Project"), 2: its title. */
				'publish' === $made['status'] ? __( '%1$s published: %2$s', 'wpbun-ai-builder' ) : __( '%1$s written as a draft: %2$s', 'wpbun-ai-builder' ),
				$def['singular'],
				$title
			);
		}

		return $made;
	}

	/**
	 * The fields of an entry, each checked against its kind: meta key => clean value.
	 *
	 * @param mixed      $fields What was sent: name => value.
	 * @param array|null $def    The content type; null for a blog post, which has no fields.
	 * @param string     $type   The type's short name.
	 * @return array|WP_Error
	 */
	private static function meta( $fields, ?array $def, string $type ) {
		if ( ! is_array( $fields ) || ( array() !== $fields && null === $def ) ) {
			return new WP_Error( 'wpbun_bad_fields', __( 'A blog post has no fields of its own. Fields belong to a content type.', 'wpbun-ai-builder' ) );
		}
		$types = WPBun_AI_Builder_Protocol2_Above::types();
		$kinds = array();
		foreach ( null === $def ? array() : $def['fields'] as $field ) {
			$kinds[ (string) $field['name'] ] = $field;
		}
		$meta = array();
		foreach ( $fields as $name => $value ) {
			if ( ! is_string( $name ) || ! isset( $kinds[ $name ] ) ) {
				/* translators: 1: field name, 2: list of field names. */
				return new WP_Error( 'wpbun_bad_fields', sprintf( __( 'This content type has no field "%1$s". Its fields are: %2$s.', 'wpbun-ai-builder' ), is_string( $name ) ? $name : '?', array() === $kinds ? __( 'none', 'wpbun-ai-builder' ) : implode( ', ', array_keys( $kinds ) ) ) );
			}
			$clean = $types::clean_value( (string) $kinds[ $name ]['kind'], $value );
			if ( null === $clean ) {
				$hints = array(
					'number' => __( 'a number', 'wpbun-ai-builder' ),
					'date'   => __( 'a date written as 2026-03-31', 'wpbun-ai-builder' ),
					'link'   => __( 'a web address', 'wpbun-ai-builder' ),
					'text'   => __( 'a short text', 'wpbun-ai-builder' ),
				);

				/* translators: 1: field label, 2: what it takes. */
				return new WP_Error( 'wpbun_bad_fields', sprintf( __( 'The field "%1$s" takes %2$s.', 'wpbun-ai-builder' ), $kinds[ $name ]['label'], $hints[ $kinds[ $name ]['kind'] ] ?? $hints['text'] ) );
			}
			$meta[ $types::meta_key( $type, $name ) ] = $clean;
		}

		return $meta;
	}

	/**
	 * The picture of an entry, checked: one of the media library, or a photo of the design.
	 *
	 * @param mixed $image What was sent.
	 * @return array|null|WP_Error The picture as it was sent, null when there is none.
	 */
	private static function image( $image ) {
		if ( null !== $image && ( ! is_array( $image ) || ( ! is_int( $image['attachment_id'] ?? null ) && ! is_string( $image['src'] ?? null ) ) ) ) {
			return new WP_Error( 'wpbun_bad_image', 'image is { "attachment_id": <number> } or { "src": "/images/<a photo of the design>", "alt": "…" }.' );
		}
		if ( is_array( $image ) && is_int( $image['attachment_id'] ?? null ) && ! wp_attachment_is_image( $image['attachment_id'] ) ) {
			return new WP_Error( 'wpbun_bad_image', __( 'That picture is not in the media library of this site.', 'wpbun-ai-builder' ) );
		}
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( is_array( $image ) && ! isset( $image['attachment_id'] ) && ( null === $design || null === WPBun_AI_Builder_Designs::bundled_file( $design, $image['src'] ) ) ) {
			return new WP_Error( 'wpbun_bad_image', __( 'That picture is not one of the design\'s photos. Name a picture of the media library instead.', 'wpbun-ai-builder' ) );
		}

		return $image;
	}

	/**
	 * What the instruction answers when an entry with this title is there already, or null.
	 *
	 * @param string $type  The post type.
	 * @param string $title The title.
	 * @return array|null
	 */
	private static function twin( string $type, string $title ): ?array {
		$twin = get_posts(
			array(
				'post_type'      => $type,
				'title'          => $title,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( array() === $twin ) {
			return null;
		}

		return array(
			'changed' => false,
			'post'    => (int) $twin[0],
			'status'  => (string) get_post_status( $twin[0] ),
			'view'    => (string) get_permalink( $twin[0] ),
			'edit'    => (string) get_edit_post_link( $twin[0], 'raw' ),
		);
	}

	/**
	 * The text of the entry, built by create_post, which knows the blocks a post may hold.
	 *
	 * @param array       $in   The instruction.
	 * @param string|null $type The content type, null for a blog post.
	 * @param string      $id   The request's id.
	 * @param bool        $dry  True to check only.
	 * @return array|WP_Error What create_post answered.
	 */
	private static function write( array $in, ?string $type, string $id, bool $dry ) {
		return WPBun_AI_Builder_Protocol2_Request::step(
			array_filter(
				array(
					'do'      => 'create_post',
					'title'   => $in['title'] ?? null,
					'blocks'  => $in['blocks'] ?? null,
					'excerpt' => $in['excerpt'] ?? null,
					'status'  => $in['status'] ?? null,
					'_type'   => $type,
				),
				static function ( $value ): bool {
					return null !== $value;
				}
			),
			$id,
			$dry
		);
	}

	/**
	 * Put the fields and the categories on a new entry.
	 *
	 * @param int    $post       The entry.
	 * @param array  $meta       Meta key => value.
	 * @param array  $categories Names of categories.
	 * @param string $taxonomy   The taxonomy they belong to.
	 */
	private static function fill( int $post, array $meta, array $categories, string $taxonomy ): void {
		foreach ( $meta as $key => $value ) {
			if ( '' !== $value ) {
				update_post_meta( $post, $key, wp_slash( $value ) );
			}
		}
		$terms = array();
		foreach ( $categories as $name ) {
			$name = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $name, 80 );
			if ( '' === $name || ! current_user_can( 'manage_categories' ) ) {
				continue;
			}
			$term = term_exists( $name, $taxonomy );
			$term = $term ? $term : wp_insert_term( $name, $taxonomy );
			if ( is_array( $term ) ) {
				$terms[] = (int) $term['term_id'];
			}
		}
		if ( array() !== $terms ) {
			wp_set_object_terms( $post, $terms, $taxonomy );
		}
	}

	/**
	 * Give a new entry its picture.
	 *
	 * @param int        $post  The entry.
	 * @param array|null $image The picture as image() checked it.
	 */
	private static function picture( int $post, ?array $image ): void {
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( is_array( $image ) && null !== $design ) {
			$found = call_user_func( WPBun_AI_Builder_Media::library_photos( $design ), isset( $image['attachment_id'] ) ? array( 'id' => $image['attachment_id'] ) : $image );
			if ( (int) ( $found['id'] ?? 0 ) > 0 ) {
				set_post_thumbnail( $post, (int) $found['id'] );
			}
		} elseif ( is_array( $image ) && isset( $image['attachment_id'] ) ) {
			set_post_thumbnail( $post, $image['attachment_id'] );
		}
	}
}
