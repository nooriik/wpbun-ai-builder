<?php
/**
 * Round 11, the site clone: the build of a site that copies the owner's website closely (docs/wordpress-builder/
 * round-11-clone.md). The steps: the design (the theme and its base), the site's details, then one step per page of
 * the source ("Cloning Services (3 of 8)"), then the last touches (the Sitemap page) and, as in every build, putting
 * the site online. Before a page's step the wizard captures the page in the owner's browser and posts the snapshot;
 * the step converts it here, fetches its pictures and writes the page. A page with many pictures answers "again"
 * and goes on where it stopped. WPBun is not asked for anything.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plans and runs the steps of a clone.
 */
final class WPBun_AI_Builder_Clone_Build {

	const STEP_SITE   = 'clone';
	const STEP_FINISH = 'clone:/-finish';

	/**
	 * Whether this build is a clone: started from a website, WPBun can capture it, and the owner left it on.
	 *
	 * @param array $brief The stored brief.
	 */
	public static function wanted( array $brief ): bool {
		return is_array( $brief['website'] ?? null ) && ! empty( $brief['website']['clone'] ) && array() !== self::pages( $brief );
	}

	/**
	 * The pages the build itself clones: the home page. The site is shown as soon as it is there; the other pages
	 * the owner chose follow afterwards, several at a time (WPBun_AI_Builder_Clone_Queue).
	 *
	 * @param array $brief The stored brief.
	 * @return array[] path, kind, title.
	 */
	public static function pages( array $brief ): array {
		$kept = WPBun_AI_Builder_Website_Store::stored();
		if ( ( $kept['url'] ?? '' ) !== ( $brief['website']['url'] ?? null ) ) {
			return array();
		}
		$plan = WPBun_AI_Builder_Clone_State::plan( $kept['clone'] ?? null );

		return $plan['ready'] ? array_slice( $plan['pages'], 0, 1 ) : array();
	}

	/**
	 * The steps of the build.
	 *
	 * @param array                   $brief  The stored brief.
	 * @param WPBun_AI_Builder_Design $design The design in use (the base the clone stands on).
	 * @return array[] id, label.
	 */
	public static function steps( array $brief, WPBun_AI_Builder_Design $design ): array {
		$pages = self::pages( $brief );
		$steps = array(
			array(
				'id'    => 'design',
				'label' => WPBun_AI_Builder_Plugin::theme_ready() ? __( 'Preparing the site', 'wpbun-ai-builder' ) : __( 'Switching to the Hello WPBun theme', 'wpbun-ai-builder' ),
			),
			array(
				'id'    => self::STEP_SITE,
				'label' => __( 'Saving your business name and contact details', 'wpbun-ai-builder' ),
			),
		);
		foreach ( $pages as $page ) {
			$steps[] = array(
				'id'    => 'clone:/' . $page['path'],
				'label' => __( 'Copying your home page', 'wpbun-ai-builder' ),
			);
		}
		$steps[] = array(
			'id'    => self::STEP_FINISH,
			'label' => __( 'Adding the Sitemap page', 'wpbun-ai-builder' ),
		);
		if ( empty( $brief['as_drafts'] ) ) {
			$steps[] = array(
				'id'    => 'publish',
				'label' => __( 'Putting your website online', 'wpbun-ai-builder' ),
			);
		}

		return $steps;
	}

	/**
	 * Run one step of a clone.
	 *
	 * @param array  $brief The stored brief.
	 * @param string $step  The step's id.
	 * @return array|WP_Error `message`, and for a page `view`, `edit`, `front`, or `again` with what is left.
	 */
	public static function run( array $brief, string $step ) {
		$design = WPBun_AI_Builder_Designs::get( (string) ( $brief['design'] ?? '' ) );
		if ( null === $design || ! self::wanted( $brief ) ) {
			return new WP_Error( 'wpbun_unknown_step', __( 'That step is not part of this build. Reload the page and start the build again.', 'wpbun-ai-builder' ) );
		}
		if ( self::STEP_SITE === $step ) {
			return self::site( $brief, $design );
		}
		if ( self::STEP_FINISH === $step ) {
			return self::finish( $brief, $design );
		}
		$path = substr( $step, strlen( 'clone:/' ) );
		foreach ( self::pages( $brief ) as $page ) {
			if ( $page['path'] === $path ) {
				return WPBun_AI_Builder_Clone_Step::page( $brief, $page, $design->slug() );
			}
		}

		return new WP_Error( 'wpbun_unknown_step', __( 'That page is not part of this build. Reload the page and start the build again.', 'wpbun-ai-builder' ) );
	}

	/**
	 * The site's details from the brief, and a fresh start for what the clone keeps.
	 *
	 * @param array                   $brief  The stored brief.
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @return array|WP_Error
	 */
	private static function site( array $brief, WPBun_AI_Builder_Design $design ) {
		$site = ( new WPBun_AI_Builder_Sample_Content_Provider() )->site( $design, $brief );
		if ( is_wp_error( $site ) ) {
			return $site;
		}
		$out = WPBun_AI_Builder_Build_Runner::run( array( 'do' => 'set_site' ) + $site );
		if ( ! $out['ok'] ) {
			return new WP_Error( 'wpbun_' . $out['code'], $out['message'] );
		}
		WPBun_AI_Builder_Sample_Content::remove();
		WPBun_AI_Builder_Clone_State::set(
			array(
				'url'    => (string) $brief['website']['url'],
				'design' => $design->slug(),
				'drafts' => ! empty( $brief['as_drafts'] ),
				'built'  => false,
				'fonts'  => array(),
				'css'    => array(),
			)
		);

		return array( 'message' => $out['message'] );
	}

	/**
	 * The last touches: the Sitemap page, when the source had none of its own.
	 *
	 * @param array                   $brief  The stored brief.
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 * @return array|WP_Error
	 */
	private static function finish( array $brief, WPBun_AI_Builder_Design $design ) {
		$existing = get_page_by_path( WPBun_AI_Builder_Site_Map::SLUG, OBJECT, 'page' );
		$page     = $existing instanceof WP_Post ? null : WPBun_AI_Builder_Site_Map::page( $design, (string) ( $brief['name'] ?? '' ) );
		if ( null !== $page ) {
			$out = WPBun_AI_Builder_Build_Runner::run(
				array(
					'do'         => 'create_page',
					'slug'       => $page['slug'],
					'title'      => $page['title'],
					'status'     => empty( $brief['as_drafts'] ) ? 'publish' : 'draft',
					'front_page' => false,
					'design'     => $design->slug(),
					'sections'   => $page['sections'],
				)
			);
			if ( ! $out['ok'] ) {
				return new WP_Error( 'wpbun_' . $out['code'], $out['message'] );
			}
		}
		$count = count( WPBun_AI_Builder_Clone_Queue::cloned() );

		return array(
			/* translators: %s: number of pages. */
			'message' => sprintf( _n( '%s page was cloned.', '%s pages were cloned.', $count, 'wpbun-ai-builder' ), number_format_i18n( $count ) ),
		);
	}
}
