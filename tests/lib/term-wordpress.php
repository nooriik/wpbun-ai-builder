<?php
/**
 * Categories and tags in the WordPress in memory (tests/lib/fake-wordpress.php): terms, their meta, and which
 * posts carry them. Loaded after fake-wordpress.php, whose get_terms() and wp_set_object_terms() ask here.
 *
 * fake_terms_reset() empties the store; every term has a term_id, name, slug, taxonomy, description, parent, count.
 *
 * @package WPBun_AI_Builder
 */

if ( ! class_exists( 'WP_Term' ) ) {
	/** Test stub of WP_Term. */
	class WP_Term {
		public $term_id = 0;
		public $name = '';
		public $slug = '';
		public $taxonomy = '';
		public $description = '';
		public $parent = 0;
		public $count = 0;
		public $term_taxonomy_id = 0;

		public function __construct( array $data ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}
	}
}

if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) {
		return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $title ) ), '-' );
	}
}

function fake_terms_reset(): void {
	$GLOBALS['fake_terms'] = array(
		'terms' => array(),
		'meta'  => array(),
		'links' => array(),
		'next'  => 1,
	);
}
fake_terms_reset();

/** The posts carrying a term are counted from the links. */
function fake_terms_count( int $id ): int {
	$n = 0;
	foreach ( $GLOBALS['fake_terms']['links'] as $post => $ids ) {
		$n += in_array( $id, $ids, true ) && get_post( (int) $post ) ? 1 : 0;
	}

	return $n;
}

function fake_terms_get( array $args ): array {
	$out = array();
	foreach ( $GLOBALS['fake_terms']['terms'] as $term ) {
		$taxonomies = (array) ( $args['taxonomy'] ?? array() );
		if ( array() !== $taxonomies && ! in_array( $term->taxonomy, $taxonomies, true ) ) {
			continue;
		}
		if ( isset( $args['include'] ) && ! in_array( $term->term_id, array_map( 'intval', (array) $args['include'] ), true ) ) {
			continue;
		}
		if ( isset( $args['search'] ) && '' !== $args['search'] && false === stripos( $term->name, (string) $args['search'] ) ) {
			continue;
		}
		$term->count = fake_terms_count( $term->term_id );
		if ( ! empty( $args['hide_empty'] ) && 0 === $term->count ) {
			continue;
		}
		$out[] = clone $term;
	}
	if ( 'count' === ( $args['orderby'] ?? '' ) ) {
		usort( $out, static fn( $a, $b ) => $b->count <=> $a->count ?: $a->term_id <=> $b->term_id );
	}
	if ( ! empty( $args['number'] ) ) {
		$out = array_slice( $out, (int) ( $args['offset'] ?? 0 ), (int) $args['number'] );
	}
	if ( 'ids' === ( $args['fields'] ?? '' ) ) {
		return array_map( static fn( $t ) => $t->term_id, $out );
	}

	return $out;
}

function taxonomy_exists( $taxonomy ) {
	return in_array( $taxonomy, array( 'category', 'post_tag' ), true );
}

function get_term( $id, $taxonomy = '' ) {
	$term = $GLOBALS['fake_terms']['terms'][ (int) ( is_object( $id ) ? $id->term_id : $id ) ] ?? null;
	if ( ! $term || ( '' !== $taxonomy && $term->taxonomy !== $taxonomy ) ) {
		return null;
	}
	$term        = clone $term;
	$term->count = fake_terms_count( $term->term_id );

	return $term;
}

function get_term_by( $field, $value, $taxonomy = '' ) {
	foreach ( $GLOBALS['fake_terms']['terms'] as $term ) {
		$match = 'id' === $field || 'term_id' === $field ? $term->term_id === (int) $value : ( 'name' === $field ? 0 === strcasecmp( $term->name, (string) $value ) : $term->slug === (string) $value );
		if ( $match && ( '' === $taxonomy || $term->taxonomy === $taxonomy ) ) {
			return get_term( $term->term_id );
		}
	}

	return false;
}

function term_exists( $term, $taxonomy = '', $parent = null ) {
	$found = is_int( $term ) ? get_term( $term, $taxonomy ) : ( get_term_by( 'slug', sanitize_title( (string) $term ), $taxonomy ) ?: get_term_by( 'name', (string) $term, $taxonomy ) );

	return $found ? array( 'term_id' => $found->term_id, 'term_taxonomy_id' => $found->term_id ) : null;
}

function get_term_link( $term, $taxonomy = '' ) {
	$term = is_object( $term ) ? $term : get_term( (int) $term );

	return $term ? home_url( ( 'category' === $term->taxonomy ? 'category/' : 'tag/' ) . $term->slug . '/' ) : new WP_Error( 'invalid_term', 'Empty Term.' );
}

function wp_insert_term( $name, $taxonomy, $args = array() ) {
	$name = trim( (string) $name );
	if ( '' === $name ) {
		return new WP_Error( 'empty_term_name', 'A name is required for this term.' );
	}
	$slug = sanitize_title( (string) ( $args['slug'] ?? $name ) );
	if ( get_term_by( 'slug', $slug, $taxonomy ) || get_term_by( 'name', $name, $taxonomy ) ) {
		return new WP_Error( 'term_exists', 'A term with the name provided already exists.' );
	}
	$id = $GLOBALS['fake_terms']['next']++;
	$GLOBALS['fake_terms']['terms'][ $id ] = new WP_Term(
		array(
			'term_id'          => $id,
			'term_taxonomy_id' => $id,
			'name'             => $name,
			'slug'             => $slug,
			'taxonomy'         => (string) $taxonomy,
			'description'      => (string) ( $args['description'] ?? '' ),
			'parent'           => (int) ( $args['parent'] ?? 0 ),
		)
	);

	return array( 'term_id' => $id, 'term_taxonomy_id' => $id );
}

function wp_update_term( $id, $taxonomy, $args = array() ) {
	$term = $GLOBALS['fake_terms']['terms'][ (int) $id ] ?? null;
	if ( ! $term ) {
		return new WP_Error( 'invalid_term', 'Empty Term.' );
	}
	foreach ( array( 'name', 'slug', 'description', 'parent' ) as $key ) {
		if ( isset( $args[ $key ] ) ) {
			$term->$key = 'parent' === $key ? (int) $args[ $key ] : (string) $args[ $key ];
		}
	}

	return array( 'term_id' => (int) $id, 'term_taxonomy_id' => (int) $id );
}

function wp_delete_term( $id, $taxonomy, $args = array() ) {
	if ( ! isset( $GLOBALS['fake_terms']['terms'][ (int) $id ] ) ) {
		return false;
	}
	unset( $GLOBALS['fake_terms']['terms'][ (int) $id ], $GLOBALS['fake_terms']['meta'][ (int) $id ] );
	foreach ( $GLOBALS['fake_terms']['links'] as $post => $ids ) {
		$GLOBALS['fake_terms']['links'][ $post ] = array_values( array_diff( $ids, array( (int) $id ) ) );
	}

	return true;
}

function get_term_meta( $id, $key = '', $single = false ) {
	$value = $GLOBALS['fake_terms']['meta'][ (int) $id ][ $key ] ?? null;

	return $single ? ( null === $value ? '' : $value ) : ( null === $value ? array() : array( $value ) );
}

function update_term_meta( $id, $key, $value ) {
	$GLOBALS['fake_terms']['meta'][ (int) $id ][ $key ] = $value;

	return true;
}

function delete_term_meta( $id, $key ) {
	unset( $GLOBALS['fake_terms']['meta'][ (int) $id ][ $key ] );

	return true;
}

/** Which terms of a kind a post carries. */
function fake_terms_of( int $post, string $taxonomy ): array {
	$out = array();
	foreach ( $GLOBALS['fake_terms']['links'][ $post ] ?? array() as $id ) {
		$term = get_term( $id, $taxonomy );
		if ( $term ) {
			$out[] = $term;
		}
	}

	return $out;
}

function fake_terms_set( $post, $terms, $taxonomy, $append = false ): array {
	$ids = array();
	foreach ( (array) $terms as $term ) {
		$found = is_int( $term ) ? get_term( $term, $taxonomy ) : ( get_term_by( 'slug', (string) $term, $taxonomy ) ?: get_term_by( 'name', (string) $term, $taxonomy ) );
		if ( ! $found && is_string( $term ) && '' !== trim( $term ) ) {
			$made  = wp_insert_term( $term, $taxonomy );
			$found = is_array( $made ) ? get_term( $made['term_id'] ) : null;
		}
		if ( $found ) {
			$ids[] = $found->term_id;
		}
	}
	$keep = array();
	foreach ( $GLOBALS['fake_terms']['links'][ (int) $post ] ?? array() as $id ) {
		$term = $GLOBALS['fake_terms']['terms'][ $id ] ?? null;
		if ( $term && ( $append || $term->taxonomy !== $taxonomy ) ) {
			$keep[] = $id;
		}
	}
	$GLOBALS['fake_terms']['links'][ (int) $post ] = array_values( array_unique( array_merge( $keep, $ids ) ) );

	return $ids;
}

function wp_get_object_terms( $post, $taxonomy, $args = array() ) {
	$terms = fake_terms_of( (int) ( is_object( $post ) ? $post->ID : $post ), (string) $taxonomy );

	return 'ids' === ( $args['fields'] ?? '' ) ? array_map( static fn( $t ) => $t->term_id, $terms ) : $terms;
}

function get_the_terms( $post, $taxonomy ) {
	$terms = fake_terms_of( (int) ( is_object( $post ) ? $post->ID : $post ), (string) $taxonomy );

	return array() === $terms ? false : $terms;
}

function wp_set_post_terms( $post, $terms = '', $taxonomy = 'post_tag', $append = false ) {
	return fake_terms_set( $post, is_string( $terms ) ? array_filter( array_map( 'trim', explode( ',', $terms ) ) ) : $terms, $taxonomy, $append );
}

function wp_set_post_categories( $post, $ids = array(), $append = false ) {
	return fake_terms_set( $post, array_map( 'intval', (array) $ids ), 'category', $append );
}
