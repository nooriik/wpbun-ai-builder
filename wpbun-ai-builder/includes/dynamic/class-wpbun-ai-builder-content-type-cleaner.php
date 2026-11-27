<?php
/**
 * The check of a content type someone asks for, and of a value of one of its fields: what comes back is clean, or
 * says what is wrong. The limits and the reserved names are the constants of WPBun_AI_Builder_Content_Types.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definitions and field values, checked.
 */
final class WPBun_AI_Builder_Content_Type_Cleaner {

	/**
	 * Check a definition someone asks for, and give it back clean.
	 *
	 * @param mixed $in       `slug`, `singular`, `plural`, `path?`, `fields?`, `categories?`, `archive?`.
	 * @param bool  $existing True when the type is being changed, so its own slug and address are not "taken".
	 * @return array|WP_Error
	 */
	public static function clean( $in, bool $existing = false ) {
		if ( ! is_array( $in ) ) {
			return new WP_Error( 'wpbun_bad_type', 'A content type is { slug, singular, plural, path?, fields?, categories?, archive? }.' );
		}
		$slug  = is_string( $in['slug'] ?? null ) ? $in['slug'] : '';
		$error = self::slug_error( $slug );
		if ( null !== $error ) {
			return $error;
		}
		$mine = WPBun_AI_Builder_Content_Types::all();
		if ( ! $existing && ! isset( $mine[ $slug ] ) && ( post_type_exists( $slug ) || taxonomy_exists( $slug ) ) ) {
			/* translators: %s: the name asked for. */
			return new WP_Error( 'wpbun_reserved_name', sprintf( __( 'Another plugin or the theme already uses the name "%s". Pick another short name for this content type.', 'wpbun-ai-builder' ), $slug ) );
		}
		$singular = self::label( $in['singular'] ?? null );
		$plural   = self::label( $in['plural'] ?? null );
		if ( '' === $singular || '' === $plural ) {
			return new WP_Error( 'wpbun_bad_type', __( 'A content type needs a name for one entry and a name for many, 2 to 40 characters each. For example: Project and Projects.', 'wpbun-ai-builder' ) );
		}
		$path = self::path( $in, $slug, $plural, $mine );
		if ( is_wp_error( $path ) ) {
			return $path;
		}
		$fields = self::fields( $in['fields'] ?? array() );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}

		return array(
			'slug'       => $slug,
			'singular'   => $singular,
			'plural'     => $plural,
			'path'       => $path,
			'fields'     => $fields,
			'categories' => true === ( $in['categories'] ?? false ),
			'archive'    => false !== ( $in['archive'] ?? true ),
		);
	}

	/**
	 * What is wrong with a short name by itself: its shape, or a name WordPress or this plugin keep. Null when fine.
	 *
	 * @param string $slug The short name asked for.
	 * @return WP_Error|null
	 */
	private static function slug_error( string $slug ) {
		if ( ! WPBun_AI_Builder_Content_Types::slug_ok( $slug ) ) {
			return new WP_Error( 'wpbun_bad_type', __( 'The short name of a content type is 3 to 20 lower-case letters, digits or underscores, and starts with a letter. For example: project.', 'wpbun-ai-builder' ) );
		}
		if ( in_array( $slug, WPBun_AI_Builder_Content_Types::RESERVED, true ) || 0 === strpos( $slug, 'wp_' ) || 0 === strpos( $slug, 'wpbun' ) ) {
			/* translators: %s: the name asked for. */
			return new WP_Error( 'wpbun_reserved_name', sprintf( __( 'WordPress keeps the name "%s" for itself. Pick another short name for this content type.', 'wpbun-ai-builder' ), $slug ) );
		}

		return null;
	}

	/**
	 * The address of a type: the one asked for, or else made from the name for many. An address that is reserved,
	 * that another type has, or that is a page of the site is refused.
	 *
	 * @param array   $in     What was asked for.
	 * @param string  $slug   The type's short name.
	 * @param string  $plural The name for many.
	 * @param array[] $mine   The types that exist.
	 * @return string|WP_Error
	 */
	private static function path( array $in, string $slug, string $plural, array $mine ) {
		$reserved = WPBun_AI_Builder_Content_Types::RESERVED;
		$path     = isset( $in['path'] ) && is_string( $in['path'] ) && '' !== trim( $in['path'] ) ? sanitize_title( $in['path'] ) : sanitize_title( $plural );
		if ( '' === $path || strlen( $path ) > 40 || in_array( $path, $reserved, true ) || in_array( str_replace( '-', '_', $path ), $reserved, true ) ) {
			/* translators: %s: the address asked for. */
			return new WP_Error( 'wpbun_reserved_name', sprintf( __( 'The address /%s/ cannot be used for a content type. Pick another one.', 'wpbun-ai-builder' ), $path ) );
		}
		foreach ( $mine as $other => $def ) {
			if ( $other !== $slug && ( $def['path'] === $path || sanitize_title( $other ) . '-category' === $path ) ) {
				/* translators: 1: the address, 2: name of the other content type. */
				return new WP_Error( 'wpbun_path_taken', sprintf( __( 'The address /%1$s/ already belongs to %2$s. Pick another one.', 'wpbun-ai-builder' ), $path, $def['plural'] ) );
			}
		}
		$page = get_page_by_path( $path, OBJECT, 'page' );
		if ( $page instanceof WP_Post && 'trash' !== $page->post_status ) {
			/* translators: 1: the address, 2: page title. */
			return new WP_Error( 'wpbun_path_taken', sprintf( __( 'The address /%1$s/ is the page "%2$s". Pick another address for this content type, or move that page first.', 'wpbun-ai-builder' ), $path, $page->post_title ) );
		}

		return $path;
	}

	/**
	 * The fields of a type, each `name`, `label`, `kind`.
	 *
	 * @param mixed $list The fields asked for.
	 * @return array[]|WP_Error
	 */
	private static function fields( $list ) {
		if ( ! is_array( $list ) || count( $list ) > WPBun_AI_Builder_Content_Types::MAX_FIELDS ) {
			/* translators: %d: how many fields a content type may have. */
			return new WP_Error( 'wpbun_bad_fields', sprintf( __( 'A content type has at most %d fields of its own.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Content_Types::MAX_FIELDS ) );
		}
		$fields = array();
		foreach ( $list as $field ) {
			$name = is_array( $field ) && is_string( $field['name'] ?? null ) ? $field['name'] : '';
			$kind = is_array( $field ) ? ( $field['kind'] ?? 'text' ) : '';
			$text = is_array( $field ) ? self::label( $field['label'] ?? null ) : '';
			if ( 1 !== preg_match( '/^[a-z][a-z0-9_]{1,24}$/', $name ) || ! in_array( $kind, WPBun_AI_Builder_Content_Types::KINDS, true ) || '' === $text || isset( $fields[ $name ] ) ) {
				return new WP_Error( 'wpbun_bad_fields', __( 'A field is { name, label, kind }: the name in lower-case letters, digits or underscores, used once; the kind one of text, number, date or link.', 'wpbun-ai-builder' ) );
			}
			$fields[ $name ] = array(
				'name'  => $name,
				'label' => $text,
				'kind'  => $kind,
			);
		}

		return array_values( $fields );
	}

	/**
	 * A name a person reads, or '' when it is not one.
	 *
	 * @param mixed $text The name.
	 */
	private static function label( $text ): string {
		$text = is_string( $text ) ? trim( sanitize_text_field( $text ) ) : '';
		$size = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );

		return $size < 2 || $size > 40 ? '' : $text;
	}

	/**
	 * A field's value as it is stored, or null when it is not a value of that kind.
	 *
	 * @param string $kind  The kind.
	 * @param mixed  $value The value.
	 * @return string|null
	 */
	public static function clean_value( string $kind, $value ) {
		if ( ! is_scalar( $value ) ) {
			return null;
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( 'number' === $kind ) {
			return is_numeric( $value ) && strlen( $value ) <= 20 ? $value : null;
		}
		if ( 'date' === $kind ) {
			$parts = 1 === preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ? $m : null;

			return null !== $parts && checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ? $value : null;
		}
		if ( 'link' === $kind ) {
			$safe = WPBun_AI_Builder_Content::safe_href( $value );

			return '#' === $safe || strlen( $value ) > 500 ? null : esc_url_raw( $safe );
		}
		$value = sanitize_text_field( $value );

		return strlen( $value ) > 400 ? null : $value;
	}
}
