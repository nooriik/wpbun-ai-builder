<?php
/**
 * The SEO fields of a page, a post or an entry: which they are, where they are stored, how a value is cleaned or
 * refused, and how they are read and written.
 *
 * Each field is registered post meta (in REST, typed, cleaned, `edit_post` to write):
 *
 *   title, description, canonical, noindex, nofollow, social_title, social_description, social_image (an
 *   attachment id), focus (the phrase the check looks for; never printed), schema (what kind of page it is for
 *   structured data: '', service, area, faq, about, contact)
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * SEO fields.
 */
final class WPBun_AI_Builder_Seo_Fields {

	/**
	 * Field => post meta key, type, longest value.
	 */
	const FIELDS = array(
		'title'              => array( WPBun_AI_Builder_Options::META_SEO_TITLE, 'string', 200 ),
		'description'        => array( WPBun_AI_Builder_Options::META_SEO_DESCRIPTION, 'string', 400 ),
		'canonical'          => array( WPBun_AI_Builder_Options::META_SEO_CANONICAL, 'string', 500 ),
		'noindex'            => array( WPBun_AI_Builder_Options::META_SEO_NOINDEX, 'boolean', 0 ),
		'nofollow'           => array( WPBun_AI_Builder_Options::META_SEO_NOFOLLOW, 'boolean', 0 ),
		'social_title'       => array( WPBun_AI_Builder_Options::META_SEO_OG_TITLE, 'string', 200 ),
		'social_description' => array( WPBun_AI_Builder_Options::META_SEO_OG_DESCRIPTION, 'string', 400 ),
		'social_image'       => array( WPBun_AI_Builder_Options::META_SEO_OG_IMAGE, 'integer', 0 ),
		'focus'              => array( WPBun_AI_Builder_Options::META_SEO_FOCUS, 'string', 80 ),
		'schema'             => array( WPBun_AI_Builder_Options::META_SEO_SCHEMA, 'string', 20 ),
	);

	const SCHEMAS = array( '', 'service', 'area', 'faq', 'about', 'contact' );

	/**
	 * The post types that carry the fields: pages, posts and the content types the builder registered, as far as
	 * they have a public address.
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		$types = array();
		foreach ( WPBun_AI_Builder_Edit_Target::post_types() as $type ) {
			if ( is_string( $type ) && post_type_exists( $type ) && is_post_type_viewable( $type ) ) {
				$types[] = $type;
			}
		}

		/**
		 * The post types that get SEO fields.
		 *
		 * @param string[] $types Post type names.
		 */
		return array_values( array_unique( array_filter( (array) apply_filters( 'wpbun_ai_builder_seo_post_types', $types ), 'is_string' ) ) );
	}

	/**
	 * The empty value of a field of a type.
	 *
	 * @param string $type boolean, integer or string.
	 * @return string|bool|int
	 */
	public static function nothing( string $type ) {
		return 'boolean' === $type ? false : ( 'integer' === $type ? 0 : '' );
	}

	/**
	 * Register the fields as post meta.
	 */
	public static function register_meta(): void {
		foreach ( self::post_types() as $type ) {
			foreach ( self::FIELDS as $field => $def ) {
				register_post_meta(
					$type,
					$def[0],
					array(
						'type'              => $def[1],
						'single'            => true,
						'default'           => self::nothing( $def[1] ),
						'show_in_rest'      => true,
						'sanitize_callback' => static function ( $value ) use ( $field ) {
							return WPBun_AI_Builder_Seo_Fields::clean_field( $field, $value );
						},
						'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
							return current_user_can( 'edit_post', (int) $post_id );
						},
					)
				);
			}
		}
	}

	/**
	 * One field's value, cleaned. Never refuses: what cannot be kept becomes the empty value.
	 *
	 * @param string $field The field.
	 * @param mixed  $value What was sent.
	 * @return string|bool|int
	 */
	public static function clean_field( string $field, $value ) {
		$def = self::FIELDS[ $field ] ?? null;
		if ( null === $def ) {
			return '';
		}
		if ( 'boolean' === $def[1] ) {
			return true === $value || 1 === $value || '1' === $value || 'true' === $value;
		}
		if ( 'integer' === $def[1] ) {
			$id = is_numeric( $value ) ? max( 0, (int) $value ) : 0;

			return $id > 0 && wp_attachment_is_image( $id ) ? $id : 0;
		}
		$text = is_scalar( $value ) ? (string) $value : '';
		if ( 'canonical' === $field ) {
			return self::clean_canonical( $text, $def[2] );
		}
		if ( 'schema' === $field ) {
			return in_array( $text, self::SCHEMAS, true ) ? $text : '';
		}
		$text = trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( $text ) ) );

		return WPBun_AI_Builder_Text::length( $text ) > $def[2] ? rtrim( WPBun_AI_Builder_Seo_Text::part( $text, 0, $def[2] ) ) : $text;
	}

	/**
	 * A canonical address, cleaned: a whole http(s) address, or '' when it is not one.
	 *
	 * @param string $text What was sent.
	 * @param int    $max  The longest address kept.
	 */
	private static function clean_canonical( string $text, int $max ): string {
		$text = trim( $text );
		if ( '' === $text ) {
			return '';
		}
		// A path of this site is completed; anything else must be a whole http(s) address.
		if ( '/' === $text[0] && '/' !== substr( $text, 1, 1 ) ) {
			$text = home_url( $text );
		}
		$url = esc_url_raw( $text, array( 'http', 'https' ) );

		return 1 === preg_match( '#^https?://[^\s/]+#i', $url ) && strlen( $url ) <= $max ? $url : '';
	}

	/**
	 * Fields someone sent, checked. Unlike clean_field() this says what is wrong, so a screen or the AI can put it
	 * right instead of seeing a value silently dropped.
	 *
	 * @param mixed $in Field => value.
	 * @return array|WP_Error The clean fields that were sent.
	 */
	public static function check_fields( $in ) {
		if ( ! is_array( $in ) || array() === $in ) {
			return self::bad( __( 'Send at least one SEO field to save.', 'wpbun-ai-builder' ) );
		}
		$out = array();
		foreach ( $in as $field => $value ) {
			if ( ! is_string( $field ) || ! isset( self::FIELDS[ $field ] ) ) {
				/* translators: %s: field name. */
				return self::bad( sprintf( __( 'There is no SEO field called %s.', 'wpbun-ai-builder' ), is_string( $field ) ? $field : '?' ) );
			}
			$clean = self::check_field( $field, $value );
			if ( is_wp_error( $clean ) ) {
				return $clean;
			}
			$out[ $field ] = $clean;
		}

		return $out;
	}

	/**
	 * One field someone sent, checked.
	 *
	 * @param string $field A field of FIELDS.
	 * @param mixed  $value What was sent.
	 * @return string|bool|int|WP_Error The clean value.
	 */
	private static function check_field( string $field, $value ) {
		$def = self::FIELDS[ $field ];
		if ( 'boolean' === $def[1] ) {
			/* translators: %s: field name. */
			return is_bool( $value ) ? $value : self::bad( sprintf( __( '%s must be true or false.', 'wpbun-ai-builder' ), $field ) );
		}
		if ( 'integer' === $def[1] ) {
			if ( ! is_int( $value ) || $value < 0 || ( $value > 0 && ! wp_attachment_is_image( $value ) ) ) {
				return self::bad( __( 'The social image must be a picture from the media library of this site. Pick one there, or leave it empty.', 'wpbun-ai-builder' ) );
			}

			return $value;
		}
		if ( ! is_string( $value ) ) {
			/* translators: %s: field name. */
			return self::bad( sprintf( __( '%s must be text.', 'wpbun-ai-builder' ), $field ) );
		}
		$clean = self::clean_field( $field, $value );
		if ( 'canonical' === $field && '' !== trim( $value ) && '' === $clean ) {
			return self::bad( __( 'The canonical address must be a full web address that starts with https://, or a path of this site that starts with /. Leave it empty to use the page\'s own address.', 'wpbun-ai-builder' ) );
		}
		if ( 'schema' === $field && $clean !== $value ) {
			return self::bad( __( 'The page kind is one of: service, area, faq, about, contact, or empty.', 'wpbun-ai-builder' ) );
		}
		if ( WPBun_AI_Builder_Text::length( trim( $value ) ) > $def[2] ) {
			/* translators: 1: field name, 2: number of characters. */
			return self::bad( sprintf( __( '%1$s is too long. Keep it under %2$d characters.', 'wpbun-ai-builder' ), $field, $def[2] ) );
		}

		return $clean;
	}

	/**
	 * A refusal, with the sentence that says what to do.
	 *
	 * @param string $message The sentence.
	 */
	private static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_seo', $message, array( 'status' => 400 ) );
	}

	/**
	 * The stored fields of a post.
	 *
	 * @param int $post_id The post.
	 * @return array
	 */
	public static function fields( int $post_id ): array {
		$out = array();
		foreach ( self::FIELDS as $field => $def ) {
			$value = get_post_meta( $post_id, $def[0], true );
			if ( 'boolean' === $def[1] ) {
				$out[ $field ] = true === $value || '1' === $value || 1 === $value;
			} elseif ( 'integer' === $def[1] ) {
				$out[ $field ] = (int) $value;
			} else {
				$out[ $field ] = is_string( $value ) ? $value : '';
			}
		}

		return $out;
	}

	/**
	 * Store fields of a post. An empty value removes the meta, so an untouched page carries none.
	 *
	 * @param int   $post_id The post.
	 * @param array $fields  Clean fields (check_fields()).
	 * @return string[] The fields whose value changed.
	 */
	public static function save( int $post_id, array $fields ): array {
		$now     = self::fields( $post_id );
		$changed = array();
		foreach ( $fields as $field => $value ) {
			if ( ! isset( self::FIELDS[ $field ] ) || $now[ $field ] === $value ) {
				continue;
			}
			$key = self::FIELDS[ $field ][0];
			if ( '' === $value || false === $value || 0 === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, true === $value ? '1' : wp_slash( $value ) );
			}
			$changed[] = $field;
		}

		return $changed;
	}

	/**
	 * What a person calls a field.
	 *
	 * @param string $field The field.
	 */
	public static function label( string $field ): string {
		$labels = array(
			'title'              => __( 'SEO title', 'wpbun-ai-builder' ),
			'description'        => __( 'Meta description', 'wpbun-ai-builder' ),
			'canonical'          => __( 'Canonical address', 'wpbun-ai-builder' ),
			'noindex'            => __( 'Hide from search engines', 'wpbun-ai-builder' ),
			'nofollow'           => __( 'Links not followed', 'wpbun-ai-builder' ),
			'social_title'       => __( 'Social title', 'wpbun-ai-builder' ),
			'social_description' => __( 'Social description', 'wpbun-ai-builder' ),
			'social_image'       => __( 'Social image', 'wpbun-ai-builder' ),
			'focus'              => __( 'Focus phrase', 'wpbun-ai-builder' ),
			'schema'             => __( 'Page kind', 'wpbun-ai-builder' ),
		);

		return $labels[ $field ] ?? $field;
	}

	/**
	 * One plain sentence a field change, for the History.
	 *
	 * @param string[] $changed Field names.
	 * @param array    $fields  Their new values.
	 * @return string[]
	 */
	public static function changes( array $changed, array $fields ): array {
		$out = array();
		foreach ( $changed as $field ) {
			$value = $fields[ $field ] ?? '';
			if ( is_bool( $value ) ) {
				if ( 'noindex' === $field ) {
					$out[] = $value ? __( 'Hidden from search engines', 'wpbun-ai-builder' ) : __( 'Shown to search engines again', 'wpbun-ai-builder' );
				} else {
					$out[] = $value ? __( 'Search engines told not to follow the links', 'wpbun-ai-builder' ) : __( 'Search engines may follow the links again', 'wpbun-ai-builder' );
				}
			} elseif ( '' === $value || 0 === $value ) {
				/* translators: %s: field name, "SEO title". */
				$out[] = sprintf( __( '%s cleared', 'wpbun-ai-builder' ), self::label( $field ) );
			} elseif ( is_int( $value ) ) {
				/* translators: %s: field name. */
				$out[] = sprintf( __( '%s changed', 'wpbun-ai-builder' ), self::label( $field ) );
			} else {
				/* translators: 1: field name, 2: the new words. */
				$out[] = sprintf( __( '%1$s is now "%2$s"', 'wpbun-ai-builder' ), self::label( $field ), WPBun_AI_Builder_Seo_Text::trim_words( (string) $value, 70 ) );
			}
		}

		return $out;
	}
}
