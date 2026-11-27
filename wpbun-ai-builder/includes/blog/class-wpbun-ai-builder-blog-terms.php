<?php
/**
 * Categories and tags kept by the owner: made, renamed, moved under another category, merged into another, and
 * removed. A term is one thing of the version history, `term:<id>`, kept whole: its name, address, description,
 * parent, SEO fields and the posts that carry it. Putting back a term that was removed makes it again with the same
 * name and address (WordPress gives it a new id) and gives its posts back to it; putting back "not there" removes
 * a term a change made.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Terms.
 */
final class WPBun_AI_Builder_Blog_Terms {

	/**
	 * At most this many posts are kept in a term's state.
	 */
	const POSTS = 2000;

	/**
	 * A term as a row.
	 *
	 * @param WP_Term $term The term.
	 */
	public static function row( WP_Term $term ): array {
		$link = get_term_link( $term );

		return array(
			'id'          => (int) $term->term_id,
			'taxonomy'    => (string) $term->taxonomy,
			'name'        => (string) $term->name,
			'slug'        => (string) $term->slug,
			'description' => (string) $term->description,
			'parent'      => (int) $term->parent,
			'posts'       => (int) $term->count,
			'address'     => is_string( $link ) ? $link : '',
			'seo'         => WPBun_AI_Builder_Seo_Terms::fields( (int) $term->term_id ),
		);
	}

	/**
	 * The ids of the posts that carry a term.
	 *
	 * @param WP_Term $term The term.
	 * @return int[]
	 */
	public static function posts( WP_Term $term ): array {
		$ids = get_objects_in_term( (int) $term->term_id, $term->taxonomy );
		$ids = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
		sort( $ids );

		return array_slice( $ids, 0, self::POSTS );
	}

	/**
	 * Give a term posts, or take them away.
	 *
	 * @param int[]  $posts    The posts.
	 * @param int    $term     The term.
	 * @param string $taxonomy Its kind.
	 * @param bool   $add      True to add, false to take away.
	 */
	public static function link( array $posts, int $term, string $taxonomy, bool $add ): void {
		foreach ( $posts as $post ) {
			if ( $add ) {
				wp_set_object_terms( (int) $post, array( $term ), $taxonomy, true );
			} else {
				wp_remove_object_terms( (int) $post, array( $term ), $taxonomy );
			}
		}
	}

	/**
	 * The history's state.
	 *
	 * @param string $name The term's id.
	 */
	public static function state( string $name ): array {
		$term = get_term( (int) $name );
		if ( ! $term instanceof WP_Term ) {
			return array( 'value' => null, 'hash' => '' );
		}
		$value = array(
			'taxonomy'    => (string) $term->taxonomy,
			'name'        => (string) $term->name,
			'slug'        => (string) $term->slug,
			'description' => (string) $term->description,
			'parent'      => (int) $term->parent,
			'seo'         => WPBun_AI_Builder_Seo_Terms::fields( (int) $term->term_id ),
			'posts'       => self::posts( $term ),
		);

		return array( 'value' => $value, 'hash' => md5( (string) wp_json_encode( $value ) ) );
	}

	/**
	 * Put a state back.
	 *
	 * @param string $name  The term's id.
	 * @param array  $state What state() gave.
	 */
	public static function put( string $name, array $state ): void {
		$want = $state['value'] ?? null;
		$term = get_term( (int) $name );
		if ( ! is_array( $want ) ) {
			if ( $term instanceof WP_Term ) {
				wp_delete_term( (int) $term->term_id, $term->taxonomy );
			}

			return;
		}
		$args = array(
			'name'        => (string) $want['name'],
			'slug'        => (string) $want['slug'],
			'description' => (string) $want['description'],
			'parent'      => get_term( (int) $want['parent'] ) ? (int) $want['parent'] : 0,
		);
		if ( $term instanceof WP_Term ) {
			wp_update_term( (int) $term->term_id, $term->taxonomy, $args );
			$id  = (int) $term->term_id;
			$now = self::posts( $term );
		} else {
			$made = wp_insert_term( $args['name'], (string) $want['taxonomy'], $args );
			if ( ! is_array( $made ) ) {
				return;
			}
			$id  = (int) $made['term_id'];
			$now = array();
		}
		$posts = array_map( 'intval', (array) $want['posts'] );
		self::link( array_diff( $posts, $now ), $id, (string) $want['taxonomy'], true );
		self::link( array_diff( $now, $posts ), $id, (string) $want['taxonomy'], false );
		WPBun_AI_Builder_Seo_Terms::save( $id, (array) $want['seo'] );
	}

	/**
	 * What a person calls it.
	 *
	 * @param string $name The term's id.
	 */
	public static function label( string $name ): string {
		$term = get_term( (int) $name );

		/* translators: %s: name of a category or tag. */
		return $term instanceof WP_Term ? sprintf( __( 'the category or tag "%s"', 'wpbun-ai-builder' ), $term->name ) : __( 'a category or tag', 'wpbun-ai-builder' );
	}

	/**
	 * Make a term or change one.
	 *
	 * @param string       $taxonomy category or post_tag.
	 * @param WP_Term|null $term     The term, or null for a new one.
	 * @param array        $fields   name, slug, description, parent (a category's id, 0 for none).
	 * @return int|WP_Error The term's id.
	 */
	public static function save( string $taxonomy, $term, array $fields ) {
		$args = array();
		foreach ( array( 'name', 'slug', 'description' ) as $field ) {
			if ( isset( $fields[ $field ] ) ) {
				$args[ $field ] = 'slug' === $field ? sanitize_title( (string) $fields[ $field ] ) : trim( sanitize_text_field( (string) $fields[ $field ] ) );
			}
		}
		if ( isset( $fields['parent'] ) ) {
			$parent = (int) $fields['parent'];
			if ( 'category' !== $taxonomy || ( $parent > 0 && ! get_term( $parent, 'category' ) ) || ( null !== $term && $parent === (int) $term->term_id ) ) {
				return new WP_Error( 'wpbun_bad_parent', 'parent is the id of another category (tags have none); 0 for none.' );
			}
			$args['parent'] = $parent;
		}
		if ( isset( $args['name'] ) && '' === $args['name'] ) {
			return new WP_Error( 'wpbun_bad_term', 'name may not be empty.' );
		}
		$done = null === $term ? wp_insert_term( (string) ( $args['name'] ?? '' ), $taxonomy, $args ) : wp_update_term( (int) $term->term_id, $taxonomy, $args );
		if ( is_wp_error( $done ) ) {
			return new WP_Error( 'wpbun_bad_term', $done->get_error_message() );
		}

		return (int) $done['term_id'];
	}

	/**
	 * Merge terms into one: their posts get the one, then they are removed.
	 *
	 * @param WP_Term[] $from The terms to merge.
	 * @param WP_Term   $into The one they become.
	 * @return string[] What changed.
	 */
	public static function merge( array $from, WP_Term $into ): array {
		$changes = array();
		foreach ( $from as $term ) {
			$posts = self::posts( $term );
			self::link( $posts, (int) $into->term_id, $into->taxonomy, true );
			wp_delete_term( (int) $term->term_id, $term->taxonomy );
			/* translators: 1: a category or tag, 2: another, 3: a number. */
			$changes[] = sprintf( '"%1$s" merged into "%2$s" (%3$d posts)', $term->name, $into->name, count( $posts ) );
		}

		return $changes;
	}
}
