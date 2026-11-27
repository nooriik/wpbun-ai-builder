<?php
/**
 * The protocol 1 instruction of one build step, made from the stored brief and the content provider, so nothing
 * typed into a request can become markup, a pattern name or a file: set_site, apply_design, set_brand, set_look,
 * one create_page per page, set_menu, publish_site.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction of a build step.
 */
final class WPBun_AI_Builder_Build_Instructions {

	/**
	 * The instruction of one step.
	 *
	 * @param array  $brief   The checked brief.
	 * @param string $step    The step's name.
	 * @param bool   $replace For a page: build over edits made by hand. Only true after the customer said yes.
	 * @return array|WP_Error An instruction of protocol 1.
	 */
	public static function instruction( array $brief, string $step, bool $replace = false ) {
		$design = WPBun_AI_Builder_Designs::get( (string) ( $brief['design'] ?? '' ) );
		if ( null === $design || 1 !== preg_match( WPBun_AI_Builder_Build_Steps::STEP, $step ) ) {
			return new WP_Error( 'wpbun_unknown_step', __( 'That step is not part of this build. Reload the page and start the build again.', 'wpbun-ai-builder' ) );
		}
		$provider = WPBun_AI_Builder_Build_Steps::provider( $brief );

		if ( 'site' === $step ) {
			$site = $provider->site( $design, $brief );

			return is_wp_error( $site ) ? $site : array( 'do' => 'set_site' ) + $site;
		}
		if ( 'design' === $step ) {
			return array(
				'do'             => 'apply_design',
				'design'         => $design->slug(),
				// Only reached after the customer saw that the theme will be switched (see reasons()).
				'activate_theme' => ! WPBun_AI_Builder_Plugin::theme_ready(),
			);
		}
		if ( 'brand' === $step ) {
			$brand = self::brand_instruction( $design, is_array( $brief['brand'] ?? null ) ? $brief['brand'] : array(), false );

			return null === $brand ? new WP_Error( 'wpbun_unknown_step', __( 'There is no logo or colour to set. Go on to the next step.', 'wpbun-ai-builder' ) ) : $brand;
		}
		if ( 'look' === $step ) {
			$look = WPBun_AI_Builder_Build_Steps::look( $brief );

			return false === $look ? new WP_Error( 'wpbun_unknown_step', __( 'There is no look to set. Go on to the next step.', 'wpbun-ai-builder' ) ) : array(
				'do'   => 'set_look',
				'look' => $look,
			);
		}
		if ( 'menu' === $step ) {
			$items = WPBun_AI_Builder_Build_Steps::menu_items( $design, $brief );

			// Round 8: a menu made from the pages keeps following them after the build (WPBun_AI_Builder_Menu).
			return is_wp_error( $items ) ? $items : array(
				'do'    => 'set_menu',
				'items' => $items,
			) + ( null !== WPBun_AI_Builder_Menu::rule( $design ) ? array( 'follow_pages' => true ) : array() );
		}

		if ( 'publish' === $step ) {
			// The pages were published as they were built; this sets the home page as the front page and puts
			// the footer's links in step with the pages that are live.
			return array( 'do' => 'publish_site' );
		}

		return self::page_instruction( $design, $brief, substr( $step, 5 ), $replace );
	}

	/**
	 * The create_page instruction of one planned page.
	 *
	 * @param WPBun_AI_Builder_Design $design  The design.
	 * @param array                   $brief   The checked brief.
	 * @param string                  $slug    The page's address, for example `services/lighting`.
	 * @param bool                    $replace Build over edits made by hand.
	 * @return array|WP_Error
	 */
	public static function page_instruction( WPBun_AI_Builder_Design $design, array $brief, string $slug, bool $replace ) {
		$pages = WPBun_AI_Builder_Build_Steps::provider( $brief )->pages( $design, $brief );
		if ( is_wp_error( $pages ) ) {
			return $pages;
		}
		foreach ( $pages as $page ) {
			if ( $page['slug'] !== $slug ) {
				continue;
			}
			// A page that is already live stays live: the handler refuses to turn a published page into a draft.
			$existing = get_page_by_path( $slug, OBJECT, 'page' );
			$live     = $existing instanceof WP_Post && 'publish' === $existing->post_status
				&& '' !== (string) get_post_meta( $existing->ID, WPBun_AI_Builder_Options::META_PAGE, true );

			// A page the owner has to write (terms) is always built as a draft. Every other page is published,
			// unless the customer asked for drafts. Round 7: the privacy policy is written from the owner's facts
			// (WPBun_AI_Builder_Privacy_Policy) and published like the rest.
			$facts     = self::from_facts( $design, $slug );
			$own_words = '' === $facts && in_array( $slug, array_column( $design->placeholder_pages(), 'slug' ), true );
			$as_draft  = $own_words || ! empty( $brief['as_drafts'] );
			if ( 'privacy_policy' === $facts ) {
				$page['sections'] = WPBun_AI_Builder_Privacy_Policy::sections( $brief );
			}

			$instruction = array(
				'do'         => 'create_page',
				'slug'       => $page['slug'],
				'title'      => $page['title'],
				'status'     => $live || ! $as_draft ? 'publish' : 'draft',
				'front_page' => ! empty( $page['front_page'] ),
				'design'     => $design->slug(),
				'sections'   => $page['sections'],
			);
			if ( $replace ) {
				$instruction['replace'] = true;
			}

			return $instruction;
		}

		return new WP_Error( 'wpbun_unknown_step', __( 'That page is not part of the design in use, so it cannot be built from here.', 'wpbun-ai-builder' ) );
	}

	/**
	 * What a placeholder page is written from at build time ('privacy_policy'), or '' for a page the owner writes.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $slug   The page's address.
	 */
	public static function from_facts( WPBun_AI_Builder_Design $design, string $slug ): string {
		foreach ( $design->placeholder_pages() as $page ) {
			if ( $page['slug'] === $slug ) {
				return (string) ( $page['from_facts'] ?? '' );
			}
		}

		return '';
	}

	/**
	 * The set_brand instruction for a logo and colours choice, or null when there is nothing to set.
	 *
	 * @param WPBun_AI_Builder_Design $design      The design in use.
	 * @param array                   $brand       What clean_brand() returned.
	 * @param bool                    $remove_logo True to take the logo off when "No logo yet" is picked.
	 * @return array|null
	 */
	public static function brand_instruction( WPBun_AI_Builder_Design $design, array $brand, bool $remove_logo ) {
		$instruction = array( 'do' => 'set_brand' );

		if ( 'own' === ( $brand['colour_mode'] ?? '' ) && '' !== (string) ( $brand['primary'] ?? '' ) ) {
			$instruction['colours'] = array(
				'primary' => (string) $brand['primary'],
				'accent'  => '' !== (string) ( $brand['accent'] ?? '' ) ? (string) $brand['accent'] : null,
			);
		} elseif ( is_array( get_option( WPBun_AI_Builder_Options::BRAND, null ) ) ) {
			// Own colours were set earlier and the customer now wants the design's: its own two colours put back.
			$colours = self::design_colours( $design );
			if ( '' !== $colours['primary'] ) {
				$instruction['colours'] = array(
					'primary' => $colours['primary'],
					'accent'  => '' !== $colours['accent'] ? $colours['accent'] : null,
				);
			}
		}

		// Round 8: the font pairing the owner picked, on a design that offers pairings (base).
		if ( is_string( $brand['fonts'] ?? null ) && is_array( $design->manifest()['font_pairings'][ $brand['fonts'] ] ?? null ) ) {
			$instruction['fonts'] = $brand['fonts'];
		}

		if ( (int) ( $brand['logo_id'] ?? 0 ) > 0 ) {
			$instruction['logo'] = array( 'attachment_id' => (int) $brand['logo_id'] );
		} elseif ( $remove_logo ) {
			$instruction['logo'] = null;
		}

		return 1 === count( $instruction ) ? null : $instruction;
	}

	/**
	 * The design's own main and second colour.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array primary, accent (each a hex code or '').
	 */
	public static function design_colours( WPBun_AI_Builder_Design $design ): array {
		$tokens = $design->generated( 'tokens' );
		$out    = array(
			'primary' => '',
			'accent'  => '',
		);
		foreach ( array_keys( $out ) as $role ) {
			$token = $tokens['brand'][ $role ][0] ?? null;
			$value = is_string( $token ) ? ( $tokens['colors'][ $token ]['value'] ?? null ) : null;
			if ( is_string( $value ) && null !== WPBun_AI_Builder_Brief_Validators::hex( $value ) ) {
				$out[ $role ] = (string) WPBun_AI_Builder_Brief_Validators::hex( $value );
			}
		}

		return $out;
	}
}
