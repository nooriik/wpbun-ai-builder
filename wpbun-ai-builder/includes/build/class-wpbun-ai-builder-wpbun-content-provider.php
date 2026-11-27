<?php
/**
 * The content provider of a build whose words WPBun's AI wrote (the copy step, WPBun_AI_Builder_Ai_Copy).
 *
 * The pages, the menu and the tagline are WPBun's answer. The facts (name, phone, email, address, hours, areas
 * served) are never the model's: they are the owner's own, made exactly as for a build without AI
 * (WPBun_AI_Builder_Sample_Content_Provider::site()), and the footer's links lead only to pages this answer builds.
 * The pages the owner writes (privacy, terms) are the design's prompts, as in every build.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Words written by WPBun.
 */
final class WPBun_AI_Builder_Wpbun_Content_Provider implements WPBun_AI_Builder_Content_Provider {

	/**
	 * The kept copy.
	 *
	 * @var array
	 */
	private $copy;

	/**
	 * The provider for one kept copy.
	 *
	 * @param array $copy What WPBun_AI_Builder_Ai_Copy::stored() returned.
	 */
	public function __construct( array $copy ) {
		$this->copy = $copy;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'wpbun';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param array $brief The checked brief.
	 */
	public function note( array $brief ): string {
		return __( 'WPBun’s AI wrote the words of your pages from your description. Your name, contact details, hours and areas are put in exactly as you typed them.', 'wpbun-ai-builder' );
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
		if ( null !== WPBun_AI_Builder_Menu::rule( $design ) ) {
			// Round 8: the footer's links are the menu's, made from the pages WPBun wrote.
			$site['facts']['links'] = WPBun_AI_Builder_Menu::footer_of( $this->menu( $design, $brief ) );
		} elseif ( is_array( $site['facts']['links'] ?? null ) ) {
			$site['facts']['links'] = WPBun_AI_Builder_Own_Content::keep_links( $site['facts']['links'], $this->routes( $brief ) );
		}
		if ( '' !== (string) ( $this->copy['tagline'] ?? '' ) ) {
			$site['tagline'] = (string) $this->copy['tagline'];
		}
		// The words beside the phone number and the header's button, as WPBun wrote them (WPBun_AI_Builder_Ai_Copy::labels()).
		$labels = is_array( $this->copy['labels'] ?? null ) ? $this->copy['labels'] : array();
		if ( '' !== (string) ( $labels['phoneLabel'] ?? '' ) && isset( $site['facts']['phoneLabel'] ) ) {
			$site['facts']['phoneLabel'] = (string) $labels['phoneLabel'];
		}
		if ( '' !== (string) ( $labels['headerCta'] ?? '' ) && is_array( $site['facts']['headerCta'] ?? null ) ) {
			$site['facts']['headerCta']['label'] = (string) $labels['headerCta'];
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
		// The page that lists every page of the site, when the design has the section for it.
		$pages = WPBun_AI_Builder_Site_Map::with_page( array_values( (array) ( $this->copy['pages'] ?? array() ) ), $design, $brief );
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
		$rule = WPBun_AI_Builder_Menu::rule( $design );
		if ( null !== $rule ) {
			// Round 8: made here from the pages of WPBun's answer, as on the sample path (not WPBun's own list).
			return WPBun_AI_Builder_Menu::items( $rule, $this->pages( $design, $brief ) );
		}

		return WPBun_AI_Builder_Own_Content::keep_links( (array) ( $this->copy['menu'] ?? array() ), $this->routes( $brief ) );
	}

	/**
	 * The search description WPBun wrote for a page, or ''.
	 *
	 * @param string $slug The page's address.
	 */
	public function seo_description( string $slug ): string {
		return (string) ( $this->copy['seo'][ $slug ]['description'] ?? '' );
	}

	/**
	 * Where links may lead: the pages of this answer.
	 *
	 * @param array $brief The checked brief.
	 */
	private function routes( array $brief ): array {
		return WPBun_AI_Builder_Own_Content::routes( (array) ( $this->copy['pages'] ?? array() ), array() !== WPBun_AI_Builder_Own_Content::areas( $brief ) );
	}
}
