<?php
/**
 * The steps of a build, in order, made from a checked brief: where the words come from (the content provider),
 * whether WPBun still has to write them, the look, the pages turned off and the menu.
 *
 * The browser only ever names a step ("page:about"). The instruction for it is made on the server
 * (WPBun_AI_Builder_Build_Instructions).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The steps of a build.
 */
final class WPBun_AI_Builder_Build_Steps {

	/**
	 * The shape of a step name.
	 */
	const STEP = '/^(copy|site|design|brand|look|menu|publish|page:[a-z0-9][a-z0-9\/-]{0,190}|clone|clone:\/[a-z0-9\/_-]{0,190})$/';

	/**
	 * Where the words come from. A filter can hand in another provider. Otherwise: WPBun's AI when the brief asked
	 * for it and WPBun's answer for this brief is kept (WPBun_AI_Builder_Ai_Copy), else the design's own text made
	 * neutral with the owner's facts (WPBun_AI_Builder_Sample_Content_Provider).
	 *
	 * @param array $brief The checked brief; empty for the stored one.
	 */
	public static function provider( array $brief = array() ): WPBun_AI_Builder_Content_Provider {
		$provider = apply_filters( 'wpbun_ai_builder_content_provider', null );
		if ( $provider instanceof WPBun_AI_Builder_Content_Provider ) {
			return $provider;
		}
		$brief = array() === $brief ? WPBun_AI_Builder_Brief_Store::stored() : $brief;
		$copy  = 'ai' === ( $brief['copy'] ?? '' ) ? WPBun_AI_Builder_Ai_Copy::stored( $brief ) : null;
		// Round 8: a site started from scratch is built from its plan: WPBun's when kept, else the plain one.
		if ( WPBun_AI_Builder_Scratch::is_scratch( WPBun_AI_Builder_Designs::get( (string) ( $brief['design'] ?? '' ) ) ) ) {
			return new WPBun_AI_Builder_Scratch_Content_Provider( $copy );
		}

		return null !== $copy ? new WPBun_AI_Builder_Wpbun_Content_Provider( $copy ) : new WPBun_AI_Builder_Sample_Content_Provider();
	}

	/**
	 * Whether this brief still needs its words from WPBun before the pages can be planned.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function needs_copy( array $brief ): bool {
		return 'ai' === ( $brief['copy'] ?? '' ) && null === WPBun_AI_Builder_Ai_Copy::stored( $brief );
	}

	/**
	 * The steps of a build, in order.
	 *
	 * @param array $brief The checked brief.
	 * @return array[]|WP_Error Each: `id` and `label` (what is being done, in plain words).
	 */
	public static function steps( array $brief ) {
		$design = WPBun_AI_Builder_Designs::get( (string) ( $brief['design'] ?? '' ) );
		if ( null === $design ) {
			return new WP_Error( 'wpbun_no_design', __( 'Pick a design first.', 'wpbun-ai-builder' ) );
		}
		// Round 11: a site that copies the owner's website closely has steps of its own, one per page of the source.
		if ( WPBun_AI_Builder_Clone_Build::wanted( $brief ) ) {
			return WPBun_AI_Builder_Clone_Build::steps( $brief, $design );
		}
		// WPBun writes the words first; the pages, and so the rest of the steps, follow from its answer.
		if ( self::needs_copy( $brief ) ) {
			return array(
				array(
					'id'    => 'copy',
					'label' => __( 'Writing the words of your pages with WPBun’s AI', 'wpbun-ai-builder' ),
				),
			);
		}
		$pages = self::provider( $brief )->pages( $design, $brief );
		if ( is_wp_error( $pages ) ) {
			return $pages;
		}

		$steps = self::first_steps( $design, $brief );
		$off   = self::pages_off( $brief );
		foreach ( $pages as $page ) {
			if ( in_array( (string) $page['slug'], $off, true ) ) {
				continue;
			}
			$steps[] = array(
				'id'    => 'page:' . $page['slug'],
				/* translators: %s: page title. */
				'label' => sprintf( __( 'Building the page %s', 'wpbun-ai-builder' ), $page['title'] ),
			);
		}
		$menu = self::menu_items( $design, $brief );
		if ( is_array( $menu ) && array() !== $menu ) {
			$steps[] = array(
				'id'    => 'menu',
				'label' => __( 'Setting the menu', 'wpbun-ai-builder' ),
			);
		}
		// The build ends with a live site, unless the customer asked for drafts on a site that is already in use.
		if ( empty( $brief['as_drafts'] ) ) {
			$steps[] = array(
				'id'    => 'publish',
				'label' => __( 'Putting your website online', 'wpbun-ai-builder' ),
			);
		}

		return $steps;
	}

	/**
	 * The steps before the pages: the site's details, the design, the logo and colours when there is one to set,
	 * and the look when there is one to set or to take off.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array[] Each: `id` and `label`.
	 */
	private static function first_steps( WPBun_AI_Builder_Design $design, array $brief ): array {
		$steps = array(
			array(
				'id'    => 'site',
				'label' => __( 'Saving your business name and contact details', 'wpbun-ai-builder' ),
			),
			array(
				'id'    => 'design',
				'label' => WPBun_AI_Builder_Plugin::theme_ready()
					/* translators: %s: design name. */
					? sprintf( __( 'Applying the design %s', 'wpbun-ai-builder' ), $design->name() )
					/* translators: %s: design name. */
					: sprintf( __( 'Switching to the Hello WPBun theme and applying the design %s', 'wpbun-ai-builder' ), $design->name() ),
			),
		);
		if ( null !== WPBun_AI_Builder_Build_Instructions::brand_instruction( $design, is_array( $brief['brand'] ?? null ) ? $brief['brand'] : array(), false ) ) {
			$steps[] = array(
				'id'    => 'brand',
				'label' => __( 'Setting your logo and colours', 'wpbun-ai-builder' ),
			);
		}
		// Round 9, Start from a design: the look WPBun read from the screenshot, after the logo and colours (it sets
		// its own colours). A site rebuilt without a screenshot gets the plain look back.
		$look = self::look( $brief );
		if ( false !== $look ) {
			$steps[] = array(
				'id'    => 'look',
				'label' => self::look_label( $look, $brief ),
			);
		}

		return $steps;
	}

	/**
	 * The words of the look step: the look is taken off, or it follows the owner's website (round 10) or screenshot.
	 *
	 * @param array|null $look  The look of this build.
	 * @param array      $brief The checked brief.
	 */
	private static function look_label( $look, array $brief ): string {
		if ( null === $look ) {
			return __( 'Going back to the plain look', 'wpbun-ai-builder' );
		}

		return is_array( $brief['website'] ?? null ) ? __( 'Matching the look of your website', 'wpbun-ai-builder' ) : __( 'Matching the look of your screenshot', 'wpbun-ai-builder' );
	}

	/**
	 * Round 9: the look of this build. The one WPBun read from the owner's screenshot (kept with the plan), null
	 * when the site has a look and this build has none (it is taken off), false when there is nothing to do.
	 *
	 * @param array $brief The checked brief.
	 * @return array|null|false
	 */
	public static function look( array $brief ) {
		if ( ! WPBun_AI_Builder_Scratch::is_scratch( WPBun_AI_Builder_Designs::get( (string) ( $brief['design'] ?? '' ) ) ) ) {
			return false;
		}
		$copy = 'ai' === ( $brief['copy'] ?? '' ) ? WPBun_AI_Builder_Ai_Copy::stored( $brief ) : null;
		if ( is_array( $copy['look'] ?? null ) ) {
			return $copy['look'];
		}

		return null === WPBun_AI_Builder_Look::stored() ? false : null;
	}

	/**
	 * The pages the customer turned off in the setup wizard (the brief's `pages_off`).
	 *
	 * @param array $brief The checked brief.
	 * @return string[] Page addresses.
	 */
	public static function pages_off( array $brief ): array {
		return array_values( array_filter( (array) ( $brief['pages_off'] ?? array() ), 'is_string' ) );
	}

	/**
	 * The menu of the build: the provider's, without the links to pages that were turned off.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array|WP_Error
	 */
	public static function menu_items( WPBun_AI_Builder_Design $design, array $brief ) {
		$items = self::provider( $brief )->menu( $design, $brief );
		$off   = self::pages_off( $brief );
		if ( ! is_array( $items ) || array() === $off ) {
			return $items;
		}

		$keep = static function ( $item ) use ( $off ): bool {
			$url = is_array( $item ) && is_string( $item['url'] ?? null ) ? $item['url'] : '';

			return ! in_array( trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' ), $off, true );
		};
		$items = array_values( array_filter( $items, $keep ) );
		// The pages of a dropdown the same way (round 8); a dropdown left empty is a plain link.
		foreach ( $items as $i => $item ) {
			if ( is_array( $item['children'] ?? null ) ) {
				$items[ $i ]['children'] = array_values( array_filter( $item['children'], $keep ) );
				if ( array() === $items[ $i ]['children'] ) {
					unset( $items[ $i ]['children'] );
				}
			}
		}

		return $items;
	}
}
