<?php
/**
 * What the script of the one-page form and the overview is given when the screen opens
 * (window.wpbunAiBuilderAdmin).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The builder's screens, the data of their script.
 */
final class WPBun_AI_Builder_Admin_Script_Data {

	/**
	 * What the script needs: where to send requests, the lists, and every sentence it can show.
	 */
	public static function data(): array {
		$data = WPBun_AI_Builder_Admin_Brief::data();

		return array(
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( WPBun_AI_Builder_Admin_Ajax::NONCE ),
			'canUpload' => current_user_can( 'upload_files' ),
			'themeNote' => WPBun_AI_Builder_Plugin::theme_ready() ? '' : __( 'Your site switches to the Hello WPBun theme, which the designs need.', 'wpbun-ai-builder' ),
			'urls'      => array(
				'pages'    => admin_url( 'edit.php?post_type=page' ),
				'overview' => WPBun_AI_Builder_Admin::url(),
			),
			'limits'    => $data['limits'],
			'networks'  => $data['networks'],
			'languages' => self::languages( $data ),
			'designs'   => self::designs(),
			'strings'   => WPBun_AI_Builder_Admin_Strings::all(),
		);
	}

	/**
	 * The designs on this site as the script needs them, by slug: the name, the colours and the pages.
	 */
	private static function designs(): array {
		$designs = array();
		foreach ( WPBun_AI_Builder_Designs::all() as $design ) {
			$designs[ $design->slug() ] = array(
				'name'    => $design->name(),
				'colours' => WPBun_AI_Builder_Admin_Plan::design_colours( $design ),
				'pages'   => array_column( $design->plan(), 'title' ),
				// Round 8: pages built only for an owner who serves several places (design.json `needs`
				// "@site.serviceArea.N", Volt's "Areas we cover"), as title => the fewest places. The sample serves
				// several, so plan() has them; the review leaves them out for an owner with fewer.
				'byAreas' => self::pages_by_areas( $design ),
				// Pages built as drafts for the owner to write (terms). Round 7: the privacy policy is written from
				// the owner's facts and published, so it is not one of them.
				'toWrite' => array_column(
					array_filter(
						$design->placeholder_pages(),
						static function ( array $page ): bool {
							return '' === $page['from_facts'];
						}
					),
					'title'
				),
			);
		}

		return $designs;
	}

	/**
	 * The languages a site may be written in, by code: the name, the direction and whether the fonts cover it.
	 *
	 * @param array $data The lists of the brief.
	 */
	private static function languages( array $data ): array {
		$languages = array();
		foreach ( $data['languages'] as $language ) {
			$languages[ (string) $language['code'] ] = array(
				'name'  => (string) ( $language['name'] ?? '' ),
				'rtl'   => ! empty( $language['rtl'] ),
				'fonts' => ! empty( $language['fonts'] ),
			);
		}

		return $languages;
	}

	/**
	 * The pages of a design's plan built only when the owner serves N + 1 places or more (`needs`
	 * "@site.serviceArea.N"), as title => N + 1.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array<string, int>
	 */
	private static function pages_by_areas( WPBun_AI_Builder_Design $design ): array {
		$fewest = array();
		foreach ( (array) ( $design->manifest()['pages'] ?? array() ) as $page ) {
			if ( is_array( $page ) && is_string( $page['slug'] ?? null ) && 1 === preg_match( '/^@site\.serviceArea\.(\d+)$/', (string) ( $page['needs'] ?? '' ), $m ) ) {
				$fewest[ $page['slug'] ] = (int) $m[1] + 1;
			}
		}
		$out = array();
		foreach ( $design->plan() as $page ) {
			if ( isset( $fewest[ $page['slug'] ] ) ) {
				$out[ (string) $page['title'] ] = $fewest[ $page['slug'] ];
			}
		}

		return $out;
	}
}
