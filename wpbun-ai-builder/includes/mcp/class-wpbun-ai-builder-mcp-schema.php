<?php
/**
 * The schemas of the tools' arguments, written as arrays, and the check of what a client sent against them:
 * types, required fields, no unknown field, lengths, bounds, choices. The first problem is answered as one
 * sentence that names the field. Pure PHP: no WordPress function is used here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * JSON Schema, as far as the tools need it.
 */
final class WPBun_AI_Builder_Mcp_Schema {

	/**
	 * A text.
	 *
	 * @param string $about What it is.
	 * @param int    $most  Most characters.
	 * @param int    $least Fewest characters.
	 */
	public static function text( string $about, int $most = 200, int $least = 0 ): array {
		return array(
			'type'        => 'string',
			'description' => $about,
			'maxLength'   => $most,
		) + ( $least > 0 ? array( 'minLength' => $least ) : array() );
	}

	/**
	 * One of a few words.
	 *
	 * @param string   $about   What it is.
	 * @param string[] $choices The words.
	 */
	public static function choice( string $about, array $choices ): array {
		return array(
			'type'        => 'string',
			'description' => $about,
			'enum'        => $choices,
		);
	}

	/**
	 * A whole number.
	 *
	 * @param string $about What it is.
	 * @param int    $least The smallest.
	 * @param int    $most  The largest.
	 */
	public static function number( string $about, int $least, int $most ): array {
		return array(
			'type'        => 'integer',
			'description' => $about,
			'minimum'     => $least,
			'maximum'     => $most,
		);
	}

	/**
	 * True or false.
	 *
	 * @param string $about What it is.
	 */
	public static function flag( string $about ): array {
		return array(
			'type'        => 'boolean',
			'description' => $about,
		);
	}

	/**
	 * A list.
	 *
	 * @param string $about What it is.
	 * @param array  $items The schema of one row.
	 * @param int    $least Fewest rows.
	 * @param int    $most  Most rows.
	 */
	public static function rows( string $about, array $items, int $least, int $most ): array {
		return array(
			'type'        => 'array',
			'description' => $about,
			'items'       => $items,
			'minItems'    => $least,
			'maxItems'    => $most,
		);
	}

	/**
	 * An object with named fields and no others.
	 *
	 * @param array    $fields   Field => schema.
	 * @param string[] $required The fields it needs.
	 * @param string   $about    What it is.
	 */
	public static function fields( array $fields, array $required = array(), string $about = '' ): array {
		return array( 'type' => 'object' ) + ( '' === $about ? array() : array( 'description' => $about ) ) + array(
			'properties'           => array() === $fields ? new stdClass() : $fields,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	/**
	 * An object whose fields another check knows (the content of a section).
	 *
	 * @param string $about What it is.
	 */
	public static function open( string $about ): array {
		return array(
			'type'        => 'object',
			'description' => $about,
		);
	}

	/**
	 * The first thing wrong with a value, or null.
	 *
	 * @param array  $schema The schema.
	 * @param mixed  $value  The value.
	 * @param string $at     Where it is, for the sentence.
	 * @return string|null
	 */
	public static function problem( array $schema, $value, string $at = '' ) {
		$name = '' === $at ? 'The arguments' : $at;
		switch ( $schema['type'] ?? '' ) {
			case 'string':
				return self::text_problem( $schema, $value, $name );
			case 'integer':
				if ( ! is_int( $value ) ) {
					return $name . ' must be a whole number.';
				}
				if ( $value < (int) $schema['minimum'] || $value > (int) $schema['maximum'] ) {
					return $name . ' must be between ' . $schema['minimum'] . ' and ' . $schema['maximum'] . '.';
				}

				return null;
			case 'boolean':
				return is_bool( $value ) ? null : $name . ' must be true or false.';
			case 'array':
				return self::rows_problem( $schema, $value, $name );
			case 'object':
				return self::fields_problem( $schema, $value, $at );
		}

		return null;
	}

	/**
	 * A text against its schema.
	 *
	 * @param array  $schema The schema.
	 * @param mixed  $value  The value.
	 * @param string $name   What to call it.
	 * @return string|null
	 */
	private static function text_problem( array $schema, $value, string $name ) {
		if ( ! is_string( $value ) ) {
			return $name . ' must be text.';
		}
		if ( isset( $schema['enum'] ) && ! in_array( $value, $schema['enum'], true ) ) {
			return $name . ' must be one of: ' . implode( ', ', $schema['enum'] ) . '.';
		}
		$length = function_exists( 'mb_strlen' ) ? (int) mb_strlen( $value, 'UTF-8' ) : strlen( $value );
		if ( isset( $schema['maxLength'] ) && $length > (int) $schema['maxLength'] ) {
			return $name . ' is ' . $length . ' characters, the limit is ' . (int) $schema['maxLength'] . '.';
		}
		if ( isset( $schema['minLength'] ) && $length < (int) $schema['minLength'] ) {
			return $name . ' is empty or too short.';
		}

		return null;
	}

	/**
	 * A list against its schema.
	 *
	 * @param array  $schema The schema.
	 * @param mixed  $value  The value.
	 * @param string $name   What to call it.
	 * @return string|null
	 */
	private static function rows_problem( array $schema, $value, string $name ) {
		if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
			return $name . ' must be a list.';
		}
		if ( count( $value ) < (int) ( $schema['minItems'] ?? 0 ) || count( $value ) > (int) ( $schema['maxItems'] ?? PHP_INT_MAX ) ) {
			return $name . ' has ' . count( $value ) . ' rows, it takes ' . (int) ( $schema['minItems'] ?? 0 ) . ' to ' . (int) $schema['maxItems'] . '.';
		}
		foreach ( $value as $n => $row ) {
			$why = self::problem( (array) $schema['items'], $row, $name . '[' . ( $n + 1 ) . ']' );
			if ( null !== $why ) {
				return $why;
			}
		}

		return null;
	}

	/**
	 * An object against its schema.
	 *
	 * @param array  $schema The schema.
	 * @param mixed  $value  The value.
	 * @param string $at     Where it is.
	 * @return string|null
	 */
	private static function fields_problem( array $schema, $value, string $at ) {
		$name = '' === $at ? 'The arguments' : $at;
		if ( ! is_array( $value ) || ( array() !== $value && array_values( $value ) === $value ) ) {
			return $name . ' must be an object.';
		}
		if ( ! isset( $schema['properties'] ) ) {
			return null;
		}
		$fields = (array) $schema['properties'];
		foreach ( array_keys( $value ) as $key ) {
			if ( ! isset( $fields[ $key ] ) ) {
				return ( '' === $at ? 'There is no argument "' : $at . ' has no field "' ) . substr( (string) preg_replace( '/[^A-Za-z0-9_.-]/', '?', (string) $key ), 0, 40 ) . '". Allowed: ' . implode( ', ', array_keys( $fields ) ) . '.';
			}
		}
		foreach ( (array) ( $schema['required'] ?? array() ) as $key ) {
			if ( ! array_key_exists( $key, $value ) ) {
				return ( '' === $at ? '' : $at . '.' ) . $key . ' is missing.';
			}
		}
		foreach ( $value as $key => $inner ) {
			$why = self::problem( (array) $fields[ $key ], $inner, ( '' === $at ? '' : $at . '.' ) . $key );
			if ( null !== $why ) {
				return $why;
			}
		}

		return null;
	}
}
