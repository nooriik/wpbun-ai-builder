<?php
/**
 * What a post holds beside its words and status: its title (the history's `post:<id>` restores only the words and
 * the status), the excerpt, the address (slug), the date, the author, the
 * categories, the tags, the featured image, whether it is sticky and whether comments are open.
 *
 * The version history keeps the words and status of a post as `post:<id>`; these are one thing of their own,
 * `post-extra:<id>`, kept whole in the state, so update_post is one version that undo_change takes back whole.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A post's extras.
 */
final class WPBun_AI_Builder_Blog_Extra {

	/**
	 * The fields, in the order they are read.
	 */
	const FIELDS = array( 'title', 'excerpt', 'slug', 'date', 'author', 'categories', 'tags', 'image', 'sticky', 'comments' );

	/**
	 * A post's extras as they are now.
	 *
	 * @param int $id The post.
	 * @return array|null Null when there is no such post.
	 */
	public static function read( int $id ) {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post ) {
			return null;
		}
		$sticky = (array) get_option( 'sticky_posts', array() );

		return array(
			'title'      => (string) $post->post_title,
			'excerpt'    => (string) $post->post_excerpt,
			'slug'       => (string) $post->post_name,
			'date'       => (string) $post->post_date,
			'author'     => (int) $post->post_author,
			'categories' => self::term_ids( $id, 'category' ),
			'tags'       => self::term_ids( $id, 'post_tag' ),
			'image'      => (int) get_post_thumbnail_id( $id ),
			'sticky'     => in_array( $id, array_map( 'intval', $sticky ), true ),
			'comments'   => 'closed' === (string) ( $post->comment_status ?? 'open' ) ? 'closed' : 'open',
		);
	}

	/**
	 * The ids of the terms of a kind a post carries, smallest first.
	 *
	 * @param int    $id       The post.
	 * @param string $taxonomy category or post_tag.
	 * @return int[]
	 */
	public static function term_ids( int $id, string $taxonomy ): array {
		$ids = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) );
		$ids = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
		sort( $ids );

		return $ids;
	}

	/**
	 * Write the fields given; the others are left alone. The values are clean (WPBun_AI_Builder_Blog_Input).
	 *
	 * @param int   $id     The post.
	 * @param array $fields Field => value of FIELDS.
	 */
	public static function write( int $id, array $fields ): void {
		$post = array( 'ID' => $id );
		$map  = array(
			'title'    => 'post_title',
			'excerpt'  => 'post_excerpt',
			'slug'     => 'post_name',
			'author'   => 'post_author',
			'comments' => 'comment_status',
		);
		foreach ( $map as $field => $column ) {
			if ( array_key_exists( $field, $fields ) ) {
				$post[ $column ] = $fields[ $field ];
			}
		}
		if ( isset( $fields['date'] ) && '' !== $fields['date'] ) {
			$post['post_date']     = $fields['date'];
			$post['post_date_gmt'] = get_gmt_from_date( $fields['date'] );
			$post['edit_date']     = true;
		}
		if ( count( $post ) > 1 ) {
			wp_update_post( wp_slash( $post ) );
		}
		if ( isset( $fields['categories'] ) ) {
			wp_set_object_terms( $id, array_map( 'intval', (array) $fields['categories'] ), 'category' );
		}
		if ( isset( $fields['tags'] ) ) {
			wp_set_object_terms( $id, array_map( 'intval', (array) $fields['tags'] ), 'post_tag' );
		}
		if ( isset( $fields['image'] ) ) {
			if ( (int) $fields['image'] > 0 ) {
				set_post_thumbnail( $id, (int) $fields['image'] );
			} else {
				delete_post_thumbnail( $id );
			}
		}
		if ( isset( $fields['sticky'] ) ) {
			if ( $fields['sticky'] ) {
				stick_post( $id );
			} else {
				unstick_post( $id );
			}
		}
	}

	/**
	 * The history's state.
	 *
	 * @param string $name The post's id.
	 */
	public static function state( string $name ): array {
		$value = self::read( (int) $name );

		return array(
			'value' => $value,
			'hash'  => null === $value ? '' : md5( (string) wp_json_encode( $value ) ),
		);
	}

	/**
	 * Put a state back. A post that is not there, or a state of a post that was not there yet, is left alone: the
	 * post itself (`post:<id>`) goes to the Trash or comes back.
	 *
	 * @param string $name  The post's id.
	 * @param array  $state What state() gave.
	 */
	public static function put( string $name, array $state ): void {
		$value = $state['value'] ?? null;
		if ( ! is_array( $value ) || ! get_post( (int) $name ) instanceof WP_Post ) {
			return;
		}
		$keep = array();
		foreach ( (array) $value['categories'] as $term ) {
			if ( get_term( (int) $term, 'category' ) ) {
				$keep[] = (int) $term;
			}
		}
		$value['categories'] = $keep;
		self::write( (int) $name, array_intersect_key( $value, array_flip( self::FIELDS ) ) );
	}

	/**
	 * What a person calls it.
	 *
	 * @param string $name The post's id.
	 */
	public static function label( string $name ): string {
		$title = (string) get_post_field( 'post_title', (int) $name, 'raw' );

		/* translators: %s: post title. */
		return sprintf( __( 'the details of %s (title, excerpt, address, date, author, categories, tags, picture)', 'wpbun-ai-builder' ), '' === $title ? __( '(no title)', 'wpbun-ai-builder' ) : $title );
	}
}
