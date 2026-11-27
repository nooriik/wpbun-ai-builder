<?php
/**
 * The content provider of a site started from scratch (round 8, docs/wordpress-builder/round-8-from-scratch.md):
 * the pages, the menu and the footer links WPBun_AI_Builder_Scratch assembled, from WPBun's plan when the site is
 * connected and the plan was kept, else from the plain plan made here without a connection.
 *
 * The site facts (contact details, hours, areas) are the owner's, as for any build; the footer's links and the
 * header's button follow the pages this build makes.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages planned for the business.
 */
final class WPBun_AI_Builder_Scratch_Content_Provider implements WPBun_AI_Builder_Content_Provider {

	/**
	 * The kept plan answer (WPBun_AI_Builder_Ai_Copy::stored()), or null for the plain plan.
	 *
	 * @var array|null
	 */
	private $copy;

	/**
	 * The assembled pages, made once.
	 *
	 * @var array|null
	 */
	private $built = null;

	/**
	 * A provider over WPBun's kept plan, or over the plain plan.
	 *
	 * @param array|null $copy What WPBun_AI_Builder_Ai_Copy::stored() returned for a plan, or null.
	 */
	public function __construct( $copy = null ) {
		$this->copy = is_array( $copy ) ? $copy : null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return null === $this->copy ? 'scratch' : 'wpbun';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param array $brief The checked brief.
	 */
	public function note( array $brief ): string {
		// Before WPBun has answered (the build's start), a build that asks WPBun says what WPBun will do.
		return null === $this->copy && 'ai' !== ( $brief['copy'] ?? '' )
			? __( 'Built without WPBun’s AI: your pages use plain wording made from your description. Change any of it in the editor.', 'wpbun-ai-builder' )
			: __( 'WPBun’s AI picked the pages and sections for your business and wrote their words. Your name, contact details, hours and areas are put in exactly as you typed them.', 'wpbun-ai-builder' );
	}

	/**
	 * The assembled build.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 */
	public function built( WPBun_AI_Builder_Design $design, array $brief ): array {
		if ( null === $this->built ) {
			$plan        = null !== $this->copy && is_array( $this->copy['plan'] ?? null ) ? $this->copy['plan'] : WPBun_AI_Builder_Scratch::offline( $design, $brief );
			$this->built = WPBun_AI_Builder_Scratch::assemble( $design, $brief, $plan );
		}

		return $this->built;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 */
	public function site( WPBun_AI_Builder_Design $design, array $brief ) {
		$site = ( new WPBun_AI_Builder_Sample_Content_Provider() )->site( $design, $brief );
		if ( is_wp_error( $site ) ) {
			return $site;
		}
		$built                  = $this->built( $design, $brief );
		$site['facts']['links'] = $built['links'];
		if ( '' !== $built['cta'] ) {
			$site['facts']['headerCta'] = array(
				'label' => $built['cta'],
				'href'  => '/contact/',
			);
		}
		if ( '' !== $built['tagline'] ) {
			$site['tagline'] = $built['tagline'];
		}

		return $site;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 */
	public function pages( WPBun_AI_Builder_Design $design, array $brief ) {
		$pages = $this->built( $design, $brief )['pages'];
		foreach ( $design->placeholder_pages() as $page ) {
			$pages[] = array(
				'slug'       => (string) $page['slug'],
				'title'      => (string) $page['title'],
				'front_page' => false,
				'sections'   => $page['sections'],
			);
		}

		return $pages;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 */
	public function menu( WPBun_AI_Builder_Design $design, array $brief ) {
		return $this->built( $design, $brief )['menu'];
	}

	/**
	 * The search description WPBun wrote for a page, or ''.
	 *
	 * @param string $slug The page's address.
	 */
	public function seo_description( string $slug ): string {
		return (string) ( $this->built['seo'][ $slug ]['description'] ?? '' );
	}
}
