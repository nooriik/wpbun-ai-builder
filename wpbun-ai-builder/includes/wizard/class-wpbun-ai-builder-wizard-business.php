<?php
/**
 * The business step of the setup wizard: name, kind, language, description; how people get in touch; the logo.
 * What its three cards show is read here; the markup is views/business.php and its three parts.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard, the business step.
 */
final class WPBun_AI_Builder_Wizard_Business {

	/**
	 * The fields of the step that show a problem under them.
	 */
	const ERRORS = array( 'name', 'business', 'business_type', 'business_other', 'language', 'description', 'services', 'notes', 'phone', 'email', 'street', 'city', 'postcode', 'country', 'hours', 'area', 'logo' );

	/**
	 * The step, as HTML.
	 *
	 * @param array $fields The wizard's kept fields.
	 * @param array $brief  The stored brief.
	 */
	public static function html( array $fields, array $brief ): string {
		$data     = WPBun_AI_Builder_Admin_Brief::data();
		$values   = WPBun_AI_Builder_Wizard_Parts::values( $fields, $brief );
		$language = $values['language'];

		$view = array(
			'values'      => $values,
			'limits'      => $data['limits'],
			'kinds'       => $data['kinds'],
			'countries'   => $data['countries'],
			'language'    => '' === $language ? (string) $data['default_language'] : $language,
			'languages'   => WPBun_AI_Builder_Admin_Brief::language_options(),
			'services'    => isset( $fields['services'] ) && is_string( $fields['services'] ) ? $fields['services'] : implode( ', ', array_map( 'strval', (array) ( $brief['services'] ?? array() ) ) ),
			'head_html'   => WPBun_AI_Builder_Wizard_Parts::head( 'business', __( 'Tell us about your business', 'wpbun-ai-builder' ) ),
			'foot_html'   => WPBun_AI_Builder_Wizard_Parts::foot( __( 'Back', 'wpbun-ai-builder' ), __( 'Continue', 'wpbun-ai-builder' ) ),
			'errors_html' => WPBun_AI_Builder_Wizard_Parts::errors( self::ERRORS ),
		);

		return WPBun_AI_Builder_Wizard_Parts::view( 'business', $view + self::kind( $fields, $brief, $data ) + self::logo( $fields, $values ) );
	}

	/**
	 * The kind of business picked: a pill (`kind`), a type of the long list (`more` + business_type) or own words
	 * (`other`). Answers `pick`, `type` and `label`.
	 *
	 * @param array $fields The wizard's kept fields.
	 * @param array $brief  The stored brief.
	 * @param array $data   The lists of the brief.
	 */
	private static function picked( array $fields, array $brief, array $data ): array {
		$business = is_array( $brief['business'] ?? null ) ? $brief['business'] : array();
		$pick     = $fields['business_pick'] ?? ( 'kind' === ( $business['mode'] ?? '' ) ? (string) ( $business['kind'] ?? '' ) : ( 'type' === ( $business['mode'] ?? '' ) ? 'more' : ( 'other' === ( $business['mode'] ?? '' ) ? 'other' : '' ) ) );
		$type     = $fields['business_type'] ?? (string) ( $business['type'] ?? '' );
		$other    = $fields['business_other'] ?? (string) ( $business['other'] ?? '' );
		$label    = '';
		if ( 'more' === $pick ) {
			$row = WPBun_AI_Builder_Admin_Brief::find( 'types', 'type', $type );
			if ( null !== $row && '' !== WPBun_AI_Builder_Admin_Brief::business_stand_in( $row ) ) {
				$pick = WPBun_AI_Builder_Admin_Brief::business_stand_in( $row );
			} elseif ( null !== $row ) {
				$label = (string) $row['label'];
			} else {
				$pick = '';
			}
		} elseif ( 'other' === $pick ) {
			$label = trim( $other );
			$pick  = '' === $label ? '' : 'other';
		}
		if ( ! in_array( $pick, array( '', 'more', 'other' ), true ) && ! in_array( $pick, array_map( 'strval', array_column( $data['kinds'], 'key' ) ), true ) ) {
			$pick = '';
		}

		return array(
			'pick'  => $pick,
			'type'  => $type,
			'label' => $label,
		);
	}

	/**
	 * What the dropdown of the kind of business shows: the common kinds first, then the full list; typing a kind that
	 * is not listed keeps the owner's own words. The select has no name: the three fields under it are what is saved
	 * and posted, as with the old pills.
	 *
	 * @param array $fields The wizard's kept fields.
	 * @param array $brief  The stored brief.
	 * @param array $data   The lists of the brief.
	 */
	private static function kind( array $fields, array $brief, array $data ): array {
		$picked  = self::picked( $fields, $brief, $data );
		$current = '';
		if ( 'more' === $picked['pick'] ) {
			$current = 'type:' . $picked['type'];
		} elseif ( 'other' === $picked['pick'] ) {
			$current = 'other';
		} elseif ( '' !== $picked['pick'] ) {
			$current = 'kind:' . $picked['pick'];
		}
		$also = array();
		$full = array();
		foreach ( WPBun_AI_Builder_Admin_Brief::business_options() as $option ) {
			if ( '' !== $option['kind'] ) {
				$also[ $option['kind'] ] = $option['also'];
			} else {
				$full[] = $option;
			}
		}

		return $picked + array(
			'current' => $current,
			'also'    => $also,
			'full'    => $full,
		);
	}

	/**
	 * The logo: the way picked, the picture kept, and who draws a mark made here.
	 *
	 * @param array $fields The wizard's kept fields.
	 * @param array $values The starting value of every field.
	 */
	private static function logo( array $fields, array $values ): array {
		$mode = in_array( $values['logo_mode'], array( 'none', 'upload', 'generated' ), true ) ? $values['logo_mode'] : 'generated';
		$id   = (int) $values['logo_id'];
		$url  = $id > 0 && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_url( $id ) : '';
		if ( '' === $url && 'upload' === $mode ) {
			$id = 0;
		}
		// Round 7: on a site connected to WPBun, WPBun's AI designs the mark unless the owner picks the initials.
		$ai_logo = WPBun_AI_Builder_Wizard::ai_ready();

		return array(
			'mode'    => $mode,
			'modes'   => array(
				'generated' => __( 'Make one for me', 'wpbun-ai-builder' ),
				'upload'    => __( 'Upload mine', 'wpbun-ai-builder' ),
				'none'      => __( 'No logo yet', 'wpbun-ai-builder' ),
			),
			'id'      => $id,
			'url'     => $url,
			'shape'   => 'circle' === ( $fields['mark_shape'] ?? '' ) ? 'circle' : 'square',
			'ai_logo' => $ai_logo,
			'style'   => $ai_logo && 'initials' !== ( $fields['logo_style'] ?? '' ) ? 'ai' : 'initials',
			'mark'    => 'generated' === $mode && $id > 0 ? WPBun_AI_Builder_Admin_Brief::mark_of( $id ) : '',
		);
	}
}
