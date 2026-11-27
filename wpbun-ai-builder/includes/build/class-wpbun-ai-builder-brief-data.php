<?php
/**
 * The lists a brief is checked against (kinds of business, languages, countries, social networks, length limits).
 * They are not written here: they are read from assets/data/admin-brief-data.json, which
 * wordpress/tools/sync-brief-data.php writes from the app's source.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The lists of the brief.
 */
final class WPBun_AI_Builder_Brief_Data {

	/**
	 * The lists of assets/data/admin-brief-data.json, read once a request (WPBun_AI_Builder_Build_Memory).
	 */
	public static function data(): array {
		$memory = WPBun_AI_Builder_Build_Memory::now();
		if ( null === $memory->lists ) {
			$file = WPBun_AI_Builder_Assets::path( 'admin-brief-data.json' );
			$raw  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file of this plugin.
			$raw  = is_array( $raw ) ? $raw : array();

			$memory->lists = array(
				'default_language' => (string) ( $raw['default_language'] ?? 'en' ),
				'limits'           => (array) ( $raw['limits'] ?? array() ) + array(
					'name_max'        => 80,
					'other_max'       => 60,
					'description_max' => 2000,
					'social_max'      => 8,
				),
				'kinds'            => array_values( array_filter( (array) ( $raw['kinds'] ?? array() ), 'is_array' ) ),
				'types'            => array_values( array_filter( (array) ( $raw['types'] ?? array() ), 'is_array' ) ),
				'languages'        => array_values( array_filter( (array) ( $raw['languages'] ?? array() ), 'is_array' ) ),
				'countries'        => array_values( array_filter( (array) ( $raw['countries'] ?? array() ), 'is_string' ) ),
				'networks'         => array_values( array_filter( (array) ( $raw['networks'] ?? array() ), 'is_array' ) ),
			);
		}

		return $memory->lists;
	}

	/**
	 * One limit of the lists (name_max, other_max, description_max, social_max).
	 *
	 * @param string $name The limit.
	 */
	public static function limit( string $name ): int {
		return (int) ( self::data()['limits'][ $name ] ?? 0 );
	}

	/**
	 * A row of a list by one of its fields, or null.
	 *
	 * @param string $list  kinds, types, languages or networks.
	 * @param string $field The field to match.
	 * @param string $value The value looked for.
	 * @return array|null
	 */
	public static function find( string $list, string $field, string $value ) {
		foreach ( self::data()[ $list ] ?? array() as $row ) {
			if ( isset( $row[ $field ] ) && (string) $row[ $field ] === $value ) {
				return $row;
			}
		}

		return null;
	}

	/**
	 * The languages for the select: the default one first, the rest A to Z by their English name.
	 *
	 * @return array[] Each: code, label.
	 */
	public static function language_options(): array {
		$first = array();
		$rest  = array();
		foreach ( self::data()['languages'] as $language ) {
			$name   = (string) ( $language['name'] ?? '' );
			$own    = (string) ( $language['own'] ?? '' );
			$option = array(
				'code'  => (string) ( $language['code'] ?? '' ),
				'label' => '' !== $own && $own !== $name ? $name . ' · ' . $own : $name,
				'name'  => $name,
			);
			if ( $option['code'] === self::data()['default_language'] ) {
				$first[] = $option;
			} else {
				$rest[] = $option;
			}
		}
		usort(
			$rest,
			static function ( array $a, array $b ): int {
				return strcmp( $a['name'], $b['name'] );
			}
		);

		return array_merge( $first, $rest );
	}

	/**
	 * The kinds of business for the search behind the last pill ("Other…"), each one once.
	 *
	 * The long list of types repeats some of the pills in other words ("Gym" next to the pill "Gym or fitness
	 * studio", "Bakery" next to "Café or bakery"). Such a type is left out here, and its label becomes a search word
	 * of the pill that stands in for it, so typing "bakery" still finds the pill. What is left is sorted A to Z.
	 * The JSON itself is the app's list and is not changed.
	 *
	 * @return array[] Each: label, type (a type of the long list, or ''), kind (a pill's key, or ''), also (other
	 *                 labels this row answers to). The types come first, A to Z; then the pills, in their order.
	 */
	public static function business_options(): array {
		$types = array();
		$also  = array();
		foreach ( self::data()['types'] as $type ) {
			$label = (string) ( $type['label'] ?? '' );
			$kind  = self::business_stand_in( $type );
			if ( '' !== $kind ) {
				$also[ $kind ][] = $label;
			} elseif ( '' !== $label && ! isset( $types[ WPBun_AI_Builder_Text::lower( $label ) ] ) ) {
				$types[ WPBun_AI_Builder_Text::lower( $label ) ] = array(
					'label' => $label,
					'type'  => (string) ( $type['type'] ?? '' ),
					'kind'  => '',
					'also'  => array(),
				);
			}
		}
		ksort( $types, SORT_STRING );

		$kinds = array();
		foreach ( self::data()['kinds'] as $kind ) {
			$label   = (string) ( $kind['label'] ?? '' );
			$key     = (string) ( $kind['key'] ?? '' );
			$kinds[] = array(
				'label' => $label,
				'type'  => '',
				'kind'  => $key,
				'also'  => array_values( array_diff( array_unique( $also[ $key ] ?? array() ), array( $label ) ) ),
			);
		}

		return array_merge( array_values( $types ), $kinds );
	}

	/**
	 * The pill that stands in for a type of the long list, or '' when the type is a kind of its own.
	 *
	 * A pill stands in when the two labels share a name ("Café or coffee shop" and "Café or bakery"; "Bakery" and
	 * "Café or bakery"), or when the type is the pill's own type and one name holds the other ("Medical clinic"
	 * and "Clinic or health practice"). "Online business" is the type of the pill "Directory or listings" but
	 * shares no name with it, so it stays in the list.
	 *
	 * @param array $type A row of `types`.
	 */
	public static function business_stand_in( array $type ): string {
		$names = self::business_names( (string) ( $type['label'] ?? '' ) );
		foreach ( self::data()['kinds'] as $kind ) {
			$own = (string) ( $kind['type'] ?? '' ) === (string) ( $type['type'] ?? '-' );
			foreach ( self::business_names( (string) ( $kind['label'] ?? '' ) ) as $name ) {
				foreach ( $names as $other ) {
					if ( $name === $other || ( $own && ( false !== strpos( $name, $other ) || false !== strpos( $other, $name ) ) ) ) {
						return (string) ( $kind['key'] ?? '' );
					}
				}
			}
		}

		return '';
	}

	/**
	 * The names in a label: "Spa or beauty salon" is "spa" and "beauty salon". A note in brackets is left out.
	 *
	 * @param string $label A label of a kind or a type.
	 * @return string[]
	 */
	private static function business_names( string $label ): array {
		$label = WPBun_AI_Builder_Text::lower( (string) preg_replace( '/\s*\([^)]*\)/', '', $label ) );

		return array_values( array_filter( array_map( 'trim', explode( ' or ', $label ) ), 'strlen' ) );
	}
}
