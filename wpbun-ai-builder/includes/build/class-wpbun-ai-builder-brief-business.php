<?php
/**
 * The kind of business of a brief: one of the kinds (the pills), one of the longer list of types (the search behind
 * "Other…"), or the customer's own words. One radio group sends it: a kind's key, `more` with `business_type`, or
 * `other` with `business_other`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The kind of business of a brief.
 */
final class WPBun_AI_Builder_Brief_Business {

	/**
	 * The kind of business: one of the kinds, one of the longer list of types, or the customer's own words.
	 *
	 * @param array $raw    The posted fields.
	 * @param array $errors Errors so far; added to.
	 * @return array mode, kind, type, other, label.
	 */
	public static function clean( array $raw, array &$errors ): array {
		list( $mode, $kind, $type, $other ) = self::picked( $raw );
		$out                                = array(
			'mode'  => '',
			'kind'  => '',
			'type'  => '',
			'other' => '',
			'label' => '',
		);

		if ( 'kind' === $mode && null !== WPBun_AI_Builder_Brief_Data::find( 'kinds', 'key', $kind ) ) {
			$row = WPBun_AI_Builder_Brief_Data::find( 'kinds', 'key', $kind );

			return array(
				'mode'  => 'kind',
				'kind'  => $kind,
				'type'  => (string) ( $row['type'] ?? '' ),
				'label' => (string) ( $row['label'] ?? '' ),
			) + $out;
		}
		if ( 'type' === $mode && null !== WPBun_AI_Builder_Brief_Data::find( 'types', 'type', $type ) ) {
			return array(
				'mode'  => 'type',
				'type'  => $type,
				'label' => (string) WPBun_AI_Builder_Brief_Data::find( 'types', 'type', $type )['label'],
			) + $out;
		}
		if ( 'other' === $mode && '' !== $other ) {
			if ( WPBun_AI_Builder_Text::length( $other ) > WPBun_AI_Builder_Brief_Data::limit( 'other_max' ) ) {
				/* translators: %d: number of characters. */
				$errors['business_other'] = sprintf( __( 'Keep the kind of business under %d characters.', 'wpbun-ai-builder' ), WPBun_AI_Builder_Brief_Data::limit( 'other_max' ) );
			}

			return array(
				'mode'  => 'other',
				'other' => $other,
				'label' => $other,
			) + $out;
		}

		if ( 'other' === $mode ) {
			$errors['business_other'] = __( 'Type what kind of business it is, or pick one from the list.', 'wpbun-ai-builder' );
		} elseif ( 'type' === $mode ) {
			$errors['business_type'] = __( 'Pick the kind of business from the list.', 'wpbun-ai-builder' );
		} else {
			$errors['business'] = __( 'Pick the kind of business.', 'wpbun-ai-builder' );
		}

		return $out;
	}

	/**
	 * What was picked, as it was posted: the mode (kind, type, other), the kind's key, the type and the own words.
	 * Own words that are a kind of the lists ("dentist", "Florist") are that kind, not a new one.
	 *
	 * @param array $raw The posted fields.
	 * @return array mode, kind, type, other, in this order.
	 */
	private static function picked( array $raw ): array {
		// One radio group: a kind's key, `more` (a type picked in the search behind "Other…", sent as
		// business_type) or `other` (the customer's own words, sent as business_other).
		$pick  = sanitize_key( is_string( $raw['business_pick'] ?? null ) ? $raw['business_pick'] : '' );
		$mode  = in_array( $pick, array( 'more', 'other' ), true ) ? ( 'more' === $pick ? 'type' : 'other' ) : 'kind';
		$kind  = 'kind' === $mode ? $pick : '';
		$type  = sanitize_text_field( is_string( $raw['business_type'] ?? null ) ? $raw['business_type'] : '' );
		$other = WPBun_AI_Builder_Brief_Validators::line( $raw['business_other'] ?? '' );

		if ( 'other' === $mode && '' !== $other ) {
			foreach ( WPBun_AI_Builder_Brief_Data::business_options() as $option ) {
				if ( in_array( WPBun_AI_Builder_Text::lower( $other ), array_map( array( 'WPBun_AI_Builder_Text', 'lower' ), array_merge( array( $option['label'] ), $option['also'] ) ), true ) ) {
					$mode = '' !== $option['kind'] ? 'kind' : 'type';
					$kind = $option['kind'];
					$type = '' !== $option['kind'] ? $type : $option['type'];
					break;
				}
			}
		}

		return array( $mode, $kind, $type, $other );
	}
}
