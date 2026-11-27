<?php
/**
 * The SEO of a category or a tag: its own title, description and noindex, kept as term meta under the same keys a
 * page's fields use. The list of a category or tag shows them (WPBun_AI_Builder_Seo_Head_Context): the title in
 * place of the title pattern's, the description in place of the term's own text, noindex over the site-wide switch
 * for tags or categories (true keeps it out, false lets it in).
 *
 * A term's SEO is one thing of the history (`term-seo:<id>`), so set_term_seo is a version undo_change takes back.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Category and tag SEO.
 */
final class WPBun_AI_Builder_Seo_Terms {

	/**
	 * The kinds of term that have SEO fields.
	 */
	const TAXONOMIES = array( 'category', 'post_tag' );

	/**
	 * Field => meta key.
	 */
	const META = array(
		'title'       => WPBun_AI_Builder_Options::META_SEO_TITLE,
		'description' => WPBun_AI_Builder_Options::META_SEO_DESCRIPTION,
		'noindex'     => WPBun_AI_Builder_Options::META_SEO_NOINDEX,
	);

	/**
	 * Hand the history its kinds of thing: a term's SEO, and a picture's alt text (WPBun_AI_Builder_Seo_Alt).
	 */
	public static function hand(): void {
		WPBun_AI_Builder_History_Above::kind_with( 'term-seo', array( __CLASS__, 'state' ), array( __CLASS__, 'put' ), array( __CLASS__, 'label' ) );
		WPBun_AI_Builder_Seo_Alt::hand();
	}

	/**
	 * A term of a kind with SEO, by id, slug or name.
	 *
	 * @param string $taxonomy category or post_tag.
	 * @param mixed  $term     Its id, slug or name.
	 * @return WP_Term|WP_Error
	 */
	public static function find( string $taxonomy, $term ) {
		if ( ! in_array( $taxonomy, self::TAXONOMIES, true ) ) {
			return new WP_Error( 'wpbun_bad_taxonomy', 'taxonomy is category or post_tag.' );
		}
		$found = null;
		if ( is_int( $term ) || ( is_string( $term ) && 1 === preg_match( '/^\d{1,12}$/', $term ) ) ) {
			$found = get_term( (int) $term, $taxonomy );
		}
		foreach ( array( 'slug', 'name' ) as $by ) {
			if ( ! $found instanceof WP_Term && is_string( $term ) && '' !== trim( $term ) ) {
				$found = get_term_by( $by, trim( $term ), $taxonomy );
			}
		}

		return $found instanceof WP_Term ? $found : new WP_Error( 'wpbun_term_not_found', 'There is no ' . ( 'category' === $taxonomy ? 'category' : 'tag' ) . ' "' . ( is_scalar( $term ) ? substr( (string) $term, 0, 60 ) : '?' ) . '". get_seo with terms lists them.' );
	}

	/**
	 * A term's fields as stored.
	 *
	 * @param int $term_id The term.
	 * @return array title, description, noindex ("" for the site-wide switch, true or false).
	 */
	public static function fields( int $term_id ): array {
		$noindex = (string) get_term_meta( $term_id, self::META['noindex'], true );

		return array(
			'title'       => (string) get_term_meta( $term_id, self::META['title'], true ),
			'description' => (string) get_term_meta( $term_id, self::META['description'], true ),
			'noindex'     => '' === $noindex ? '' : '1' === $noindex,
		);
	}

	/**
	 * Fields checked: a title of at most 60 characters, a description of at most 155, noindex true, false or "".
	 *
	 * @param mixed $in Field => value.
	 * @return array|WP_Error
	 */
	public static function clean( $in ) {
		if ( ! is_array( $in ) || array() === $in || array() !== array_diff( array_keys( $in ), array_keys( self::META ) ) ) {
			return new WP_Error( 'wpbun_bad_seo', 'Send at least one of title, description, noindex.' );
		}
		$out = array();
		foreach ( array( 'title' => WPBun_AI_Builder_Seo_Text::TITLE_CHARS, 'description' => WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS ) as $field => $most ) {
			if ( array_key_exists( $field, $in ) ) {
				$text = is_string( $in[ $field ] ) ? trim( sanitize_text_field( $in[ $field ] ) ) : null;
				if ( null === $text || WPBun_AI_Builder_Text::length( $text ) > $most ) {
					return new WP_Error( 'wpbun_bad_seo', $field . ' is text of at most ' . $most . ' characters; "" uses what the site makes.' );
				}
				$out[ $field ] = $text;
			}
		}
		if ( array_key_exists( 'noindex', $in ) ) {
			if ( ! is_bool( $in['noindex'] ) && '' !== $in['noindex'] ) {
				return new WP_Error( 'wpbun_bad_seo', 'noindex is true (kept out of search results), false (listed), or "" (the site-wide switch for its kind).' );
			}
			$out['noindex'] = $in['noindex'];
		}

		return $out;
	}

	/**
	 * Store fields; an empty one is removed.
	 *
	 * @param int   $term_id The term.
	 * @param array $fields  Clean fields.
	 */
	public static function save( int $term_id, array $fields ): void {
		foreach ( $fields as $field => $value ) {
			if ( '' === $value ) {
				delete_term_meta( $term_id, self::META[ $field ] );
			} else {
				update_term_meta( $term_id, self::META[ $field ], is_bool( $value ) ? ( $value ? '1' : '0' ) : $value );
			}
		}
	}

	/**
	 * The history's state of a term's SEO.
	 *
	 * @param string $name The term's id.
	 */
	public static function state( string $name ): array {
		$fields = self::fields( (int) $name );

		return array(
			'value' => $fields,
			'hash'  => md5( (string) wp_json_encode( $fields ) ),
		);
	}

	/**
	 * Put a state back.
	 *
	 * @param string $name  The term's id.
	 * @param array  $state What state() gave.
	 */
	public static function put( string $name, array $state ): void {
		$fields = (array) ( $state['value'] ?? array() );
		if ( get_term( (int) $name ) instanceof WP_Term ) {
			self::save( (int) $name, array_intersect_key( $fields + array( 'title' => '', 'description' => '', 'noindex' => '' ), self::META ) );
		}
	}

	/**
	 * What a person calls it.
	 *
	 * @param string $name The term's id.
	 */
	public static function label( string $name ): string {
		$term = get_term( (int) $name );

		/* translators: %s: name of a category or tag. */
		return $term instanceof WP_Term ? sprintf( __( 'the SEO of "%s"', 'wpbun-ai-builder' ), $term->name ) : __( 'the SEO of a category or tag', 'wpbun-ai-builder' );
	}

	/**
	 * The list of a term in view, with the term's own fields laid over it.
	 *
	 * @param array   $context  The context of the archive.
	 * @param WP_Term $term     The term.
	 * @return array
	 */
	public static function context( array $context, WP_Term $term ): array {
		$fields = self::fields( (int) $term->term_id );
		if ( '' !== $fields['title'] ) {
			$context['title'] = $fields['title'];
		}
		if ( '' !== $fields['description'] ) {
			$context['description'] = $fields['description'];
		}
		if ( is_bool( $fields['noindex'] ) ) {
			$context['noindex'] = $fields['noindex'];
		}

		return $context;
	}

	/**
	 * The categories and tags with their SEO, for get_seo: the most used first.
	 *
	 * @param int $most At most this many of each kind.
	 * @return array[] taxonomy => rows of id, name, slug, posts, fields, address.
	 */
	public static function listing( int $most = 50 ): array {
		$out = array();
		foreach ( self::TAXONOMIES as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => $most,
					'orderby'    => 'count',
					'order'      => 'DESC',
				)
			);
			$rows  = array();
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$link   = get_term_link( $term );
				$rows[] = array(
					'id'      => (int) $term->term_id,
					'name'    => (string) $term->name,
					'slug'    => (string) $term->slug,
					'posts'   => (int) $term->count,
					'address' => is_string( $link ) ? $link : '',
				) + self::fields( (int) $term->term_id );
			}
			$out[ 'category' === $taxonomy ? 'categories' : 'tags' ] = $rows;
		}

		return $out;
	}
}
