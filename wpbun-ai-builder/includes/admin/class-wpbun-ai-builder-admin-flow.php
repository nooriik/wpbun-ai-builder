<?php
/**
 * The flow of "WPBun AI Builder": five steps on one screen, in the order of WPBun's own Create step.
 *
 *   Business -> Contact -> Design -> Logo and colours -> Review and build
 *
 * Plain markup with WordPress's admin classes, in views/flow.php and a file for each step; this class reads what
 * they show. assets/admin.js shows one step at a time, checks each step before
 * the next, and runs the build one request at a time. Nothing is saved until "Build my website" is pressed.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The flow screen.
 */
final class WPBun_AI_Builder_Admin_Flow {


	/**
	 * The fields of the form that show a problem next to them (the logo and the colours name their own).
	 */
	const ERRORS = array( 'name', 'business', 'business_type', 'business_other', 'language', 'description', 'email', 'phone', 'street', 'city', 'postcode', 'country', 'social_count', 'design' );

	/**
	 * The steps: key => the short name in the step list.
	 */
	public static function steps(): array {
		return array(
			'business' => __( 'Business', 'wpbun-ai-builder' ),
			'contact'  => __( 'Contact', 'wpbun-ai-builder' ),
			'design'   => __( 'Design', 'wpbun-ai-builder' ),
			'brand'    => __( 'Logo and colours', 'wpbun-ai-builder' ),
			'review'   => __( 'Review and build', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * A design's picture for the picker: the one design.json names (`preview`), a preview file in the design's
	 * folder, or the first of its photos.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string An address, or '' when the design has no picture.
	 */
	public static function preview_url( WPBun_AI_Builder_Design $design ): string {
		return WPBun_AI_Builder_Design_Preview::url( $design );
	}

	/**
	 * Who a design is for, in a few words: `best_for` of design.json, else its summary.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function best_for( WPBun_AI_Builder_Design $design ): string {
		$manifest = $design->manifest();

		return is_string( $manifest['best_for'] ?? null ) && '' !== trim( $manifest['best_for'] ) ? trim( $manifest['best_for'] ) : $design->summary();
	}

	/**
	 * The place a field's problem is shown, next to the field.
	 *
	 * @param string $field The field's name.
	 */
	public static function error( string $field ): void {
		echo WPBun_AI_Builder_Admin_Views::error( $field ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in its view.
	}

	/**
	 * The screen.
	 */
	public static function render(): void {
		$data    = WPBun_AI_Builder_Admin_Brief::data();
		$brief   = WPBun_AI_Builder_Admin_Brief::stored();
		$contact = is_array( $brief['contact'] ?? null ) ? $brief['contact'] : array();
		$steps   = array();
		foreach ( self::steps() as $key => $label ) {
			$steps[] = array(
				'key'    => $key,
				'label'  => $label,
				'number' => count( $steps ) + 1,
			);
		}
		$view = array(
			'icon_url'          => WPBun_AI_Builder_Assets::url( 'wpbun-icon-white.svg' ),
			'blockers'          => WPBun_AI_Builder_Admin::blockers( true ),
			'steps'             => $steps,
			'limits'            => $data['limits'],
			'kinds'             => $data['kinds'],
			'countries'         => $data['countries'],
			'name'              => (string) ( $brief['name'] ?? '' ),
			'language'          => (string) ( $brief['language'] ?? $data['default_language'] ),
			'languages'         => WPBun_AI_Builder_Admin_Brief::language_options(),
			'description'       => (string) ( $brief['description'] ?? '' ),
			'options'           => WPBun_AI_Builder_Admin_Brief::business_options(),
			'contact'           => $contact,
			// The logo and colours the site has now (after a build), so an undone change is not picked again.
			'brand_fields_html' => WPBun_AI_Builder_Brand_Fields::html( WPBun_AI_Builder_Admin_Brief::current_brand( $brief ) ),
			'provider_note'     => WPBun_AI_Builder_Admin_Plan::provider()->note( $brief ),
			'dialog_html'       => WPBun_AI_Builder_Admin_Views::dialog(),
			'errors_html'       => WPBun_AI_Builder_Admin_Views::errors( self::ERRORS ),
		);
		$view = $view + self::business( $brief ) + self::designs( $brief ) + self::social( $contact, $data['networks'] );

		echo WPBun_AI_Builder_Admin_Views::view( 'flow', $view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the views.
	}

	/**
	 * The designs on this site as the cards show them, and the one picked: the one of the last answers, else the
	 * one in use, else the only one there is.
	 *
	 * @param array $brief The stored brief.
	 */
	private static function designs( array $brief ): array {
		$designs = WPBun_AI_Builder_Designs::all();
		$active  = WPBun_AI_Builder_Plugin::active_design();
		$picked  = (string) ( $brief['design'] ?? ( null === $active ? '' : $active->slug() ) );
		if ( '' === $picked && 1 === count( $designs ) ) {
			$picked = array_values( $designs )[0]->slug();
		}
		$cards = array();
		foreach ( $designs as $design ) {
			$cards[] = array(
				'slug'     => $design->slug(),
				'name'     => $design->name(),
				'best_for' => self::best_for( $design ),
				'search'   => strtolower( $design->name() . ' ' . self::best_for( $design ) ),
				'preview'  => self::preview_url( $design ),
			);
		}

		return array(
			'designs' => $cards,
			'picked'  => $picked,
		);
	}

	/**
	 * The rows of the social media links: one for each link kept, and an empty one the script copies.
	 *
	 * @param array $contact  The contact details of the stored brief.
	 * @param array $networks The networks list.
	 */
	private static function social( array $contact, array $networks ): array {
		$rows = array();
		foreach ( array_values( array_filter( (array) ( $contact['social'] ?? array() ), 'is_string' ) ) as $link ) {
			$rows[] = self::social_row( $networks, WPBun_AI_Builder_Admin_Brief::detect_network( $link ), $link );
		}

		return array(
			'social_rows_html'     => $rows,
			'social_template_html' => self::social_row( $networks, '', '' ),
		);
	}

	/**
	 * The kind of business picked before: `pick` (the pill) and `chosen` (the kind found through "Other").
	 *
	 * @param array $brief The stored brief.
	 */
	private static function business( array $brief ): array {
		// The kind of business. A stored answer is a pill (`kind`), a type of the long list (`type`) or the
		// customer's own words (`other`). A type that a pill now stands in for opens as that pill.
		$business = is_array( $brief['business'] ?? null ) ? $brief['business'] : array();
		$mode     = (string) ( $business['mode'] ?? '' );
		$pick     = 'kind' === $mode ? (string) ( $business['kind'] ?? '' ) : '';
		$chosen   = array(
			'pick'  => '',
			'type'  => '',
			'other' => '',
			'label' => '',
		);
		if ( 'type' === $mode ) {
			$row = WPBun_AI_Builder_Admin_Brief::find( 'types', 'type', (string) ( $business['type'] ?? '' ) );
			if ( null !== $row && '' !== WPBun_AI_Builder_Admin_Brief::business_stand_in( $row ) ) {
				$pick = WPBun_AI_Builder_Admin_Brief::business_stand_in( $row );
			} elseif ( null !== $row ) {
				$pick   = 'more';
				$chosen = array(
					'pick'  => 'more',
					'type'  => (string) $row['type'],
					'label' => (string) $row['label'],
				) + $chosen;
			}
		} elseif ( 'other' === $mode && '' !== trim( (string) ( $business['other'] ?? '' ) ) ) {
			$pick   = 'other';
			$chosen = array(
				'pick'  => 'other',
				'other' => (string) $business['other'],
				'label' => (string) $business['other'],
			) + $chosen;
		}

		return array(
			'pick'   => $pick,
			'chosen' => $chosen,
		);
	}

	/**
	 * One row of the social media links.
	 *
	 * @param array  $networks The networks list.
	 * @param string $network  The row's network, or ''.
	 * @param string $url      The row's address.
	 */
	private static function social_row( array $networks, string $network, string $url ): string {
		return WPBun_AI_Builder_Admin_Views::view(
			'social-row',
			array(
				'networks' => $networks,
				'network'  => $network,
				'url'      => $url,
				'other'    => WPBun_AI_Builder_Admin_Brief::OTHER_NETWORK,
			)
		);
	}
}
