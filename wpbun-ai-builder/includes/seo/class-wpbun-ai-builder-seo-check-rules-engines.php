<?php
/**
 * The rules of the SEO check for what search engines are told about a page: whether they may list it, which
 * address is the one to list, whether the address is readable, and whether the structured data is complete. Pure:
 * no WordPress function is called.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check rules: search engines.
 */
final class WPBun_AI_Builder_Seo_Check_Rules_Engines {

	/**
	 * Add the four items of the group.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	public static function check( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		self::indexable( $items, $page );
		self::canonical( $items, $page );
		self::slug( $items, $page );
		$graph = (array) $page['graph_problems'];
		if ( 'faq' === $page['schema'] && (int) $page['questions'] < 2 ) {
			$graph[] = 'This is marked as a page of questions, but it shows fewer than two questions that open on click.';
		}
		if ( array() === $graph ) {
			$items->add( 'structured_data', 'good', 'The details search engines read from the page (structured data) are complete.' );
		} else {
			$items->add( 'structured_data', 'improve', 'The details search engines read from the page are incomplete: ' . implode( ' ', array_slice( $graph, 0, 3 ) ) . ' Fill in the business details in the SEO settings of the site.' );
		}
	}

	/**
	 * Whether search engines may list the page.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function indexable( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		if ( ! empty( $page['discouraged'] ) ) {
			$items->add( 'indexable', 'problem', 'The whole site asks search engines not to list it (Settings, Reading, "Discourage search engines"). Untick it when the site is ready.' );
		} elseif ( 'placeholder' === $page['noindex_source'] ) {
			$items->add( 'indexable', 'improve', 'This page still holds placeholder text, so it is hidden from search engines. Replace the text with your own and it is shown again.' );
		} elseif ( $page['noindex'] ) {
			$items->add(
				'indexable',
				'publish' === $page['status'] ? 'problem' : 'improve',
				'This page asks search engines not to list it. If it should be found, switch that off.',
				array(
					'label'  => 'Show to search engines',
					'fields' => array( 'noindex' => false ),
				)
			);
		} elseif ( 'publish' !== $page['status'] ) {
			$items->add( 'indexable', 'improve', 'This page is not published yet, so nobody can find it. Publish it when it is ready.' );
		} else {
			$items->add( 'indexable', 'good', 'Search engines may list this page.' );
		}
	}

	/**
	 * Which address the page names as the one to list.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function canonical( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$state = (string) $page['canonical_state'];
		$clear = array(
			'label'  => 'Use the page\'s own address',
			'fields' => array( 'canonical' => '' ),
		);
		if ( 'missing' === $state ) {
			$items->add( 'canonical', 'problem', 'The canonical address points at a page that does not exist: ' . $page['canonical'] . '. Search engines are told the real page is there. Clear it, or correct it.', $clear );
		} elseif ( 'noindex' === $state ) {
			$items->add( 'canonical', 'problem', 'The canonical address points at a page that is hidden from search engines, so neither page gets listed. Clear it, or show that page.', $clear );
		} elseif ( 'external' === $state ) {
			$items->add( 'canonical', 'improve', 'The canonical address is on another website (' . $page['canonical'] . '). Search engines will list that page instead of this one. Keep it only if this page is a copy of that one.', $clear );
		} elseif ( 'other' === $state ) {
			$items->add( 'canonical', 'improve', 'The canonical address names another page of this site, so search engines list that one instead of this. Keep it only if the two pages say the same.', $clear );
		} else {
			$items->add( 'canonical', 'good', 'The page names its own address as the one to list.' );
		}
	}

	/**
	 * Whether the address is short and readable.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	private static function slug( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$slug  = (string) $page['slug'];
		$wrong = '';
		if ( ! $page['is_front'] ) {
			if ( 1 === preg_match( '/^\d+$/', $slug ) || 1 === preg_match( '/^(page|post|untitled|new-page|sample-page)(-\d+)?$/', $slug ) ) {
				$wrong = 'says nothing about the page';
			} elseif ( 1 === preg_match( '/-\d$/', $slug ) && 1 !== preg_match( '/\d-\d$/', $slug ) ) {
				$wrong = 'ends in a number WordPress added because the address was taken';
			} elseif ( strlen( $slug ) > 60 ) {
				$wrong = 'is ' . strlen( $slug ) . ' characters long';
			} elseif ( 1 === preg_match( '/[^a-z0-9-]/', $slug ) ) {
				$wrong = 'holds characters other than small letters, digits and hyphens';
			}
		}
		if ( '' === $wrong ) {
			$items->add( 'slug', 'good', 'The address is short and readable.' );
		} else {
			$items->add( 'slug', 'improve', 'The address /' . $page['path'] . '/ ' . $wrong . '. Change it in the editor (the page\'s link), in a few plain words. The old address is sent on to the new one.' );
		}
	}
}
