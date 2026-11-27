<?php
/**
 * The rules of the SEO check for the links of a page: that it links to other pages of the site, that none of its
 * links leads nowhere, that something links to it, and that it is not too deep. Pure: no WordPress function is
 * called.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check rules: links.
 */
final class WPBun_AI_Builder_Seo_Check_Rules_Links {

	/**
	 * Add the four items of the group.
	 *
	 * @param WPBun_AI_Builder_Seo_Check_Items $items The items of this check.
	 * @param array                            $page  What page_data() gives.
	 */
	public static function check( WPBun_AI_Builder_Seo_Check_Items $items, array $page ): void {
		$name     = (string) $page['name'];
		$internal = (int) $page['links_internal'];
		if ( $internal >= 2 ) {
			$items->add( 'links_internal', 'good', 'The page links to ' . $internal . ' other pages of the site.' );
		} else {
			$items->add( 'links_internal', 0 === $internal ? 'problem' : 'improve', 0 === $internal ? 'The page links to no other page of the site. Link to the pages a visitor wants next: a service, the contact page.' : 'The page links to one other page of the site. Add a link to a related page.', null, 'Add links from the page "' . $name . '" to the related pages of the site, where they fit in the text.' );
		}
		$broken = (array) $page['links_broken'];
		if ( array() === $broken ) {
			$items->add( 'links_broken', 'good', 'Every link to this site leads somewhere.' );
		} else {
			$items->add( 'links_broken', 'problem', count( $broken ) . ' links lead to a page that does not exist or is not live: ' . implode( ', ', array_slice( $broken, 0, 3 ) ) . '. Change each link, or publish the page it points at.', null, 'On the page "' . $name . '" these links lead nowhere: ' . implode( ', ', array_slice( $broken, 0, 5 ) ) . '. Point each at the right page or remove it.' );
		}
		if ( $page['is_front'] || (int) $page['links_in'] > 0 ) {
			$items->add( 'links_in', 'good', $page['is_front'] ? 'This is the home page.' : 'Other pages or the menu link to this page.' );
		} else {
			$items->add( 'links_in', 'problem', 'No page and no menu links to this page, so visitors and search engines cannot find it. Add it to the menu or link to it from a related page.', null, 'No page links to "' . $name . '". Add a link to it from the page it belongs with, or add it to the menu.' );
		}
		$depth = (int) $page['depth'];
		$items->add( 'depth', $depth > 3 ? 'improve' : 'good', $depth > 3 ? 'The address is ' . $depth . ' levels deep. Pages that far down are found less. Move it up under a higher page if you can.' : 'The page is close to the home page.' );
	}
}
