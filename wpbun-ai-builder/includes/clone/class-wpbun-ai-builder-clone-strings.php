<?php
/**
 * Round 11, the site clone: the words of the list of pages to copy (assets/src/ui/clone-list.js), shown in the
 * setup wizard and on "Clone more pages" in wp-admin.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sentences of the clone's list of pages.
 */
final class WPBun_AI_Builder_Clone_Strings {

	/**
	 * Every sentence, by name.
	 *
	 * @return array
	 */
	public static function all(): array {
		return array(
			'kinds'             => array(
				'home'    => __( 'Home page', 'wpbun-ai-builder' ),
				'main'    => __( 'Main pages', 'wpbun-ai-builder' ),
				'service' => __( 'Service pages', 'wpbun-ai-builder' ),
				'region'  => __( 'Region pages', 'wpbun-ai-builder' ),
				'town'    => __( 'Town pages', 'wpbun-ai-builder' ),
				'other'   => __( 'Other pages', 'wpbun-ai-builder' ),
			),
			'modeHome'          => __( 'Home page only', 'wpbun-ai-builder' ),
			'modeHomeText'      => __( 'The quickest start. Copy more pages later, whenever you like.', 'wpbun-ai-builder' ),
			/* translators: %s: number of pages. */
			'modeSuggested'     => __( 'Suggested pages (%s)', 'wpbun-ai-builder' ),
			'modeSuggestedText' => __( 'The pages a new website needs: home, the pages of your menu, your services, contact, about and the legal pages.', 'wpbun-ai-builder' ),
			/* translators: %s: number of pages. */
			'modeAll'           => __( 'Full site (%s pages)', 'wpbun-ai-builder' ),
			/* translators: %s: a length of time ("about 4 minutes"). */
			'modeAllText'       => __( 'Every page that was found. Takes %s after the home page, with this window open.', 'wpbun-ai-builder' ),
			'modeOwn'           => __( 'Let me pick', 'wpbun-ai-builder' ),
			'modeOwnText'       => __( 'Tick the pages you want in the list below.', 'wpbun-ai-builder' ),
			/* translators: %s: number of seconds. */
			'seconds'           => __( 'about %s seconds', 'wpbun-ai-builder' ),
			/* translators: %s: number of minutes. */
			'minutes'           => __( 'about %s minutes', 'wpbun-ai-builder' ),
			'chosenHome'        => __( 'Your home page is copied when you build. Nothing else is copied yet.', 'wpbun-ai-builder' ),
			/* translators: 1: number of pages, 2: a length of time. */
			'chosen'            => __( '%1$s pages are chosen. The home page is copied first; the others follow and take %2$s.', 'wpbun-ai-builder' ),
			/* translators: 1: number of pages, 2: a length of time. */
			'waiting'           => __( '%1$s pages are waiting to be copied. That takes %2$s.', 'wpbun-ai-builder' ),
			'allDone'           => __( 'Every page you ticked is on your website.', 'wpbun-ai-builder' ),
			/* translators: %s: number of pages. */
			'copy'              => __( 'Copy %s pages', 'wpbun-ai-builder' ),
			'copyOne'           => __( 'Copy 1 page', 'wpbun-ai-builder' ),
			'stop'              => __( 'Stop after the pages in progress', 'wpbun-ai-builder' ),
			'stopping'          => __( 'Finishing the pages in progress, then stopping.', 'wpbun-ai-builder' ),
			'running'           => __( 'Copying…', 'wpbun-ai-builder' ),
			'done'              => __( 'Copied', 'wpbun-ai-builder' ),
			'failed'            => __( 'This page could not be copied. Try it again later.', 'wpbun-ai-builder' ),
			'failedAbove'       => __( 'Not copied, because the page above it was not.', 'wpbun-ai-builder' ),
			/* translators: 1: pages copied, 2: pages still to copy. */
			'progress'          => __( '%1$s pages copied, %2$s to go.', 'wpbun-ai-builder' ),
			/* translators: %s: number of pages. */
			'finished'          => __( '%s more pages were copied. Your menu and links now lead to them.', 'wpbun-ai-builder' ),
			/* translators: 1: pages copied, 2: pages not copied. */
			'finishedSome'      => __( '%1$s pages were copied and %2$s were not. The ones left stay on this list.', 'wpbun-ai-builder' ),
			'keepOpen'          => __( 'Keep this window open while pages are copied: your own browser reads them. Nothing is sent to WPBun.', 'wpbun-ai-builder' ),
			'unsupported'       => __( 'This browser cannot read the pages. Use a current version of Chrome, Edge or another Chromium browser.', 'wpbun-ai-builder' ),
		);
	}
}
