<?php
/**
 * The terms a site file carries (the part `terms`): the categories and tags, and the categories of the owner's
 * content types, each with its name, address, description, parent and SEO fields.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Terms of a site file.
 */
final class WPBun_AI_Builder_Transfer_Collect_Terms {

	/**
	 * The term meta carried: the SEO fields of a category or tag.
	 */
	const META = array( WPBun_AI_Builder_Options::META_SEO_TITLE, WPBun_AI_Builder_Options::META_SEO_DESCRIPTION, WPBun_AI_Builder_Options::META_SEO_NOINDEX );

	/**
	 * The taxonomies carried.
	 *
	 * @return string[]
	 */
	public static function taxonomies(): array {
		$out = array( 'category', 'post_tag' );
		if ( class_exists( 'WPBun_AI_Builder_Content_Types' ) ) {
			foreach ( WPBun_AI_Builder_Content_Types::all() as $slug => $type ) {
				if ( ! empty( $type['categories'] ) ) {
					$out[] = WPBun_AI_Builder_Content_Types::taxonomy( (string) $slug );
				}
			}
		}

		return $out;
	}

	/**
	 * Every term, parents before children.
	 *
	 * @return array[]
	 */
	public static function rows(): array {
		$rows = array();
		foreach ( self::taxonomies() as $taxonomy ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => WPBun_AI_Builder_Transfer::MAX_ROWS,
					'orderby'    => 'term_id',
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				if ( $term instanceof WP_Term && ! ( 'category' === $taxonomy && (int) get_option( 'default_category' ) === (int) $term->term_id && 0 === (int) $term->count ) ) {
					$rows[] = self::row( $term );
				}
			}
		}

		return self::parents_first( $rows );
	}

	/**
	 * One term as a row.
	 *
	 * @param WP_Term $term The term.
	 * @return array
	 */
	private static function row( WP_Term $term ): array {
		$meta = array();
		foreach ( self::META as $key ) {
			$value = get_term_meta( $term->term_id, $key, true );
			if ( is_string( $value ) && '' !== $value ) {
				$meta[ $key ] = $value;
			}
		}

		return array(
			'id'          => (int) $term->term_id,
			'taxonomy'    => (string) $term->taxonomy,
			'slug'        => (string) $term->slug,
			'name'        => (string) $term->name,
			'description' => (string) $term->description,
			'parent'      => (int) $term->parent,
			'meta'        => $meta,
		);
	}

	/**
	 * The rows with every parent before its children.
	 *
	 * @param array[] $rows The rows.
	 * @return array[]
	 */
	public static function parents_first( array $rows ): array {
		$out  = array();
		$seen = array();
		for ( $round = 0; $round < 10 && count( $out ) < count( $rows ); $round++ ) {
			foreach ( $rows as $row ) {
				$id = (int) $row['id'];
				if ( ! isset( $seen[ $id ] ) && ( 0 === (int) $row['parent'] || isset( $seen[ (int) $row['parent'] ] ) || 9 === $round ) ) {
					$out[]       = $row;
					$seen[ $id ] = true;
				}
			}
		}

		return $out;
	}
}
