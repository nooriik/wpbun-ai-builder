<?php
/**
 * What the round 5 instructions of protocol 2 share: a text made safe, the design in use and the pattern it names
 * for something, what a list can show, a term by its name, where a section goes.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Small helpers of the round 5 instructions.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Support {

	/**
	 * A text a person typed for a heading or a line: tags and odd spaces out, cut to a length. '' when not a text.
	 *
	 * @param mixed $text The text.
	 * @param int   $max  The most characters.
	 */
	public static function text( $text, int $max = 240 ): string {
		$text = is_scalar( $text ) && ! is_bool( $text ) ? trim( sanitize_text_field( (string) $text ) ) : '';

		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * The texts of an instruction that a section shows, each made safe and cut to its length. A field the
	 * instruction does not carry is left out.
	 *
	 * @param array $in    The instruction.
	 * @param array $sizes Field => the most characters.
	 * @return array Field => text.
	 */
	public static function texts( array $in, array $sizes ): array {
		$out = array();
		foreach ( $sizes as $field => $size ) {
			if ( isset( $in[ $field ] ) ) {
				$out[ $field ] = self::text( $in[ $field ], $size );
			}
		}

		return $out;
	}

	/**
	 * Lower case, for a name inside a sentence.
	 *
	 * Not WPBun_AI_Builder_Text::lower(): that one always reads the text as UTF-8, this one as the site's own
	 * encoding (WordPress sets PHP's from the `blog_charset` setting). On a site that is not UTF-8 the two differ.
	 *
	 * @param string $text The name.
	 */
	public static function lower( string $text ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
	}

	/**
	 * The design in use, or an error a person can act on.
	 *
	 * @return WPBun_AI_Builder_Design|WP_Error
	 */
	public static function design() {
		$design = WPBun_AI_Builder_Plugin::active_design();

		return null === $design ? new WP_Error( 'wpbun_no_design', __( 'This site has no design from the AI builder yet. Build the website first.', 'wpbun-ai-builder' ) ) : $design;
	}

	/**
	 * The pattern the design uses for something (`dynamic` of design.json), or an error.
	 *
	 * @param string $path For example `listing.grid`.
	 * @param string $what What it is, for the message: "a list in rows".
	 * @return string|WP_Error
	 */
	public static function pattern( string $path, string $what ) {
		$design = self::design();
		if ( is_wp_error( $design ) ) {
			return $design;
		}
		$name = $design->dynamic( $path );
		if ( ! is_string( $name ) || null === $design->pattern_file( $name ) ) {
			/* translators: 1: design name, 2: what was asked for. */
			return new WP_Error( 'wpbun_not_in_design', sprintf( __( 'The design %1$s has no section for %2$s.', 'wpbun-ai-builder' ), $design->name(), $what ) );
		}

		return $name;
	}

	/**
	 * What a list can show: `post`, `page`, or one of the builder's content types. Returns what the listing needs
	 * to know about it, or an error.
	 *
	 * @param mixed $type The type asked for.
	 * @return array|WP_Error `type`, `plural`, `taxonomy` ('' when it has none), `fields`, `archive` (a path or '').
	 */
	public static function listable( $type ) {
		$type = null === $type ? 'post' : $type;
		if ( 'post' === $type ) {
			$dynamic = WPBun_AI_Builder_Protocol2_Above::dynamic();
			$blog    = $dynamic::summary()['blog'];

			return array(
				'type'     => 'post',
				'plural'   => __( 'posts', 'wpbun-ai-builder' ),
				'taxonomy' => 'category',
				'fields'   => array(),
				'archive'  => (string) $blog['path'],
			);
		}
		if ( 'page' === $type ) {
			return array(
				'type'     => 'page',
				'plural'   => __( 'pages', 'wpbun-ai-builder' ),
				'taxonomy' => '',
				'fields'   => array(),
				'archive'  => '',
			);
		}
		$types = WPBun_AI_Builder_Protocol2_Above::types();
		$def   = $types::get( $type );
		if ( null === $def ) {
			$names = array_merge( array( 'post', 'page' ), array_keys( $types::all() ) );

			/* translators: %s: list of names. */
			return new WP_Error( 'wpbun_unknown_type', sprintf( __( 'This site has no such kind of content. It has: %s. Add the content type first.', 'wpbun-ai-builder' ), implode( ', ', $names ) ) );
		}
		$fields = array();
		foreach ( $def['fields'] as $field ) {
			$fields[ (string) $field['name'] ] = array(
				'key'   => $types::meta_key( $def['slug'], (string) $field['name'] ),
				'label' => (string) $field['label'],
				'kind'  => (string) $field['kind'],
			);
		}

		return array(
			'type'     => $def['slug'],
			'plural'   => self::lower( $def['plural'] ),
			'taxonomy' => $def['categories'] ? $types::taxonomy( $def['slug'] ) : '',
			'fields'   => $fields,
			'archive'  => $def['archive'] ? '/' . $def['path'] . '/' : '',
		);
	}

	/**
	 * A term of a taxonomy by its slug or its name, or an error that lists the ones there are.
	 *
	 * @param string $taxonomy The taxonomy.
	 * @param mixed  $name     Slug or name.
	 * @return int|WP_Error The term id.
	 */
	public static function term( string $taxonomy, $name ) {
		$name = self::text( $name, 80 );
		$term = '' === $name || ! taxonomy_exists( $taxonomy ) ? false : get_term_by( 'slug', sanitize_title( $name ), $taxonomy );
		$term = $term ? $term : ( '' === $name || ! taxonomy_exists( $taxonomy ) ? false : get_term_by( 'name', $name, $taxonomy ) );
		if ( $term instanceof WP_Term ) {
			return (int) $term->term_id;
		}
		$have  = array();
		$found = taxonomy_exists( $taxonomy ) ? get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 20,
			)
		) : array();
		foreach ( is_array( $found ) ? $found : array() as $other ) {
			$have[] = $other->name;
		}

		return new WP_Error(
			'wpbun_unknown_category',
			array() === $have
				/* translators: %s: the name asked for. */
				? sprintf( __( 'There is no category or tag "%s" yet, and none to pick from. Create an entry in it first.', 'wpbun-ai-builder' ), $name )
				/* translators: 1: the name asked for, 2: list of names. */
				: sprintf( __( 'There is no category or tag "%1$s". There are: %2$s.', 'wpbun-ai-builder' ), $name, implode( ', ', $have ) )
		);
	}

	/**
	 * The fields of an instruction that say where a section goes, handed on to add_section as they are.
	 *
	 * @param array $in The instruction.
	 * @return array
	 */
	public static function place( array $in ): array {
		return array_intersect_key( $in, array_flip( array( 'page', 'post', 'key', 'anchor', 'after', 'before', 'expect' ) ) );
	}

	/**
	 * Add a section made from a pattern of the design, where the instruction says, through add_section.
	 *
	 * @param array  $in      The instruction (for where the section goes).
	 * @param string $pattern The pattern.
	 * @param array  $content Its content.
	 * @param string $id      The request's id.
	 * @param bool   $dry     True to check only.
	 * @return array|WP_Error What add_section answered.
	 */
	public static function add_section( array $in, string $pattern, array $content, string $id, bool $dry ) {
		return WPBun_AI_Builder_Protocol2_Request::step(
			self::place( $in ) + array(
				'do'      => 'add_section',
				'pattern' => $pattern,
				'content' => $content,
			),
			$id,
			$dry
		);
	}
}
