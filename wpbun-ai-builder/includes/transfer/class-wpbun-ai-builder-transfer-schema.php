<?php
/**
 * The shape of each part of a site file, checked before anything is written. A part that does not fit is refused
 * with the place it went wrong ("content[12].status"). The values are checked again where they are written (the
 * markup by WPBun_AI_Builder_Transfer_Markup, each option by its own cleaner).
 *
 * A shape is a list: `int`, `bool`, `string` (max length, optional pattern), `enum` (values), `plain` (any JSON
 * value without objects of PHP, nested at most 8 deep), `map` (value shape, most keys), `rows` (fields, most rows),
 * `fields` (name => [shape, required]).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Part shapes.
 */
final class WPBun_AI_Builder_Transfer_Schema {

	const SLUG = '/^[a-z0-9_-]{1,40}$/D';
	const PATH = '#^(?!.*\.\.)[A-Za-z0-9][A-Za-z0-9 _./-]{0,298}$#D';

	/**
	 * The shape of a part.
	 *
	 * @param string $part The part.
	 * @return array
	 */
	public static function of( string $part ): array {
		$max   = WPBun_AI_Builder_Transfer::MAX_ROWS;
		$text  = array( 'string', 10000 );
		$shape = array(
			'media'   => array( 'rows', self::media(), $max * 2 ),
			'terms'   => array(
				'rows',
				array(
					'id'          => array( array( 'int' ), true ),
					'taxonomy'    => array( array( 'string', 32, '/^[a-z0-9_]{1,32}$/D' ), true ),
					'slug'        => array( array( 'string', 200 ), true ),
					'name'        => array( array( 'string', 200 ), true ),
					'description' => array( $text, false ),
					'parent'      => array( array( 'int' ), false ),
					'meta'        => array( array( 'map', array( 'string', 2000 ), 20 ), false ),
				),
				$max,
			),
			'content' => array( 'rows', self::content(), $max ),
			'options' => array( 'map', array( 'plain' ), 60 ),
			'addons'  => array(
				'map',
				array(
					'fields',
					array(
						'name'     => array( array( 'string', 100 ), false ),
						'version'  => array( array( 'string', 40 ), false ),
						'settings' => array( array( 'map', array( 'plain' ), 100 ), false ),
						'texts'    => array( array( 'map', array( 'string', 5000 ), 100 ), false ),
						'data'     => array( array( 'plain' ), false ),
					),
				),
				50,
			),
		);

		return $shape[ $part ] ?? array( 'plain' );
	}

	/**
	 * The fields of a media row.
	 *
	 * @return array
	 */
	private static function media(): array {
		return array(
			'id'          => array( array( 'int' ), true ),
			'kind'        => array( array( 'enum', array( 'library', 'font' ) ), true ),
			'file'        => array( array( 'string', 300, self::PATH ), true ),
			'original'    => array( array( 'string', 200, '/^[A-Za-z0-9][A-Za-z0-9._-]{0,199}$/D' ), true ),
			'mime'        => array( array( 'enum', array_values( array_unique( WPBun_AI_Builder_Transfer::MEDIA_TYPES ) ) ), true ),
			'title'       => array( array( 'string', 1000 ), false ),
			'caption'     => array( array( 'string', 10000 ), false ),
			'description' => array( array( 'string', 10000 ), false ),
			'alt'         => array( array( 'string', 1000 ), false ),
			'photo'       => array( array( 'string', 2000 ), false ),
			'context'     => array( array( 'enum', array( '', 'site-icon' ) ), false ),
			'url'         => array( array( 'string', 2000 ), false ),
			'bytes'       => array( array( 'int' ), false ),
			'entry'       => array( array( 'string', 220 ), true ),
		);
	}

	/**
	 * The fields of a content row.
	 *
	 * @return array
	 */
	private static function content(): array {
		return array(
			'id'       => array( array( 'int' ), true ),
			'type'     => array( array( 'string', 20, '/^[a-z0-9_]{1,20}$/D' ), true ),
			'slug'     => array( array( 'string', 200 ), true ),
			'title'    => array( array( 'string', 1000 ), true ),
			'content'  => array( array( 'string', 4000000 ), true ),
			'excerpt'  => array( array( 'string', 10000 ), false ),
			'status'   => array( array( 'enum', WPBun_AI_Builder_Transfer_Collect_Content::STATUSES ), true ),
			'parent'   => array( array( 'int' ), false ),
			'order'    => array( array( 'int' ), false ),
			'date'     => array( array( 'string', 30, '/^[0-9: -]{0,30}$/D' ), false ),
			'image'    => array( array( 'int' ), false ),
			'sticky'   => array( array( 'bool' ), false ),
			'comments' => array( array( 'bool' ), false ),
			'area'     => array( array( 'string', 40, self::SLUG ), false ),
			'meta'     => array( array( 'map', array( 'plain' ), 200 ), false ),
			'terms'    => array( array( 'map', array( 'rows', array( 'string', 200 ), 200 ), 20 ), false ),
		);
	}

	/**
	 * Why a value does not fit a shape, or '' when it does.
	 *
	 * @param mixed  $value The value.
	 * @param array  $shape The shape.
	 * @param string $at    Where the value is, for the message.
	 * @param int    $depth How deep it is.
	 */
	public static function why( $value, array $shape, string $at, int $depth = 0 ): string {
		$kind = (string) $shape[0];
		$bad  = static function ( string $what ) use ( $at ): string {
			/* translators: 1: where in the file, 2: what was expected. */
			return sprintf( __( '%1$s is not %2$s', 'wpbun-ai-builder' ), $at, $what );
		};
		if ( $depth > 8 ) {
			return $bad( __( 'nested less than 8 deep', 'wpbun-ai-builder' ) );
		}
		if ( 'int' === $kind ) {
			return is_int( $value ) && $value >= 0 ? '' : $bad( __( 'a whole number', 'wpbun-ai-builder' ) );
		}
		if ( 'bool' === $kind ) {
			return is_bool( $value ) ? '' : $bad( __( 'true or false', 'wpbun-ai-builder' ) );
		}
		if ( 'enum' === $kind ) {
			return in_array( $value, (array) $shape[1], true ) ? '' : $bad( __( 'one of the allowed values', 'wpbun-ai-builder' ) );
		}
		if ( 'string' === $kind ) {
			$ok = is_string( $value ) && strlen( $value ) <= (int) $shape[1] && 1 === preg_match( '//u', $value ) && ( ! isset( $shape[2] ) || 1 === preg_match( (string) $shape[2], $value ) );

			return $ok ? '' : $bad( __( 'text of the allowed form and length', 'wpbun-ai-builder' ) );
		}
		if ( 'plain' === $kind ) {
			return self::why_plain( $value, $at, $depth );
		}

		return self::why_list( $value, $shape, $at, $depth );
	}

	/**
	 * `map`, `rows` and `fields`.
	 *
	 * @param mixed  $value The value.
	 * @param array  $shape The shape.
	 * @param string $at    Where.
	 * @param int    $depth How deep.
	 */
	private static function why_list( $value, array $shape, string $at, int $depth ): string {
		$kind = (string) $shape[0];
		if ( ! is_array( $value ) || ( 'rows' === $kind && array_keys( $value ) !== range( 0, count( $value ) - 1 ) && array() !== $value ) || ( 'fields' !== $kind && count( $value ) > (int) $shape[2] ) ) {
			/* translators: %s: where in the file. */
			return sprintf( __( '%s is not a list of the allowed length', 'wpbun-ai-builder' ), $at );
		}
		if ( 'fields' === $kind ) {
			foreach ( (array) $shape[1] as $name => $field ) {
				if ( ! array_key_exists( $name, $value ) ) {
					/* translators: 1: where in the file, 2: a field name. */
					$why = $field[1] ? sprintf( __( '%1$s has no %2$s', 'wpbun-ai-builder' ), $at, $name ) : '';
				} else {
					$why = self::why( $value[ $name ], $field[0], $at . '.' . $name, $depth + 1 );
				}
				if ( '' !== $why ) {
					return $why;
				}
			}

			return '';
		}
		foreach ( $value as $key => $item ) {
			$inner = 'rows' === $kind && is_array( $shape[1] ) && ! isset( $shape[1][0] ) ? array( 'fields', $shape[1] ) : $shape[1];
			$why   = 'map' === $kind && ( ! is_string( $key ) || strlen( $key ) > 100 ) ? $at . ': ' . __( 'a name is too long', 'wpbun-ai-builder' ) : self::why( $item, $inner, $at . ( 'rows' === $kind ? '[' . $key . ']' : '.' . $key ), $depth + 1 );
			if ( '' !== $why ) {
				return $why;
			}
		}

		return '';
	}

	/**
	 * A plain JSON value: null, a number, true or false, text of at most 200 000 characters, or a list of those.
	 *
	 * @param mixed  $value The value.
	 * @param string $at    Where.
	 * @param int    $depth How deep.
	 */
	private static function why_plain( $value, string $at, int $depth ): string {
		if ( null === $value || is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
			return '';
		}
		if ( is_string( $value ) ) {
			/* translators: %s: where in the file. */
			return strlen( $value ) <= 200000 && 1 === preg_match( '//u', $value ) ? '' : sprintf( __( '%s is text that is too long or cannot be read', 'wpbun-ai-builder' ), $at );
		}
		if ( ! is_array( $value ) || $depth > 8 || count( $value ) > 2000 ) {
			/* translators: %s: where in the file. */
			return sprintf( __( '%s is not a plain value', 'wpbun-ai-builder' ), $at );
		}
		foreach ( $value as $key => $item ) {
			$why = self::why_plain( $item, $at . '.' . $key, $depth + 1 );
			if ( '' !== $why ) {
				return $why;
			}
		}

		return '';
	}
}
