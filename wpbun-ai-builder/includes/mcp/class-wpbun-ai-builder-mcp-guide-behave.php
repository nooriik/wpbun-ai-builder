<?php
/**
 * get_design_guide, part "custom": the plugin's own behaviours a custom section can switch on with a class
 * (assets/src/kit/behave.js and behave.css), each with markup that passes the check. No script is written by the
 * caller: the class is all it takes, and without the script the block shows a plain layout.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The behaviours, for the guide.
 */
final class WPBun_AI_Builder_Mcp_Guide_Behave {

	/**
	 * Two pictures with a handle to drag. BEFORE and AFTER stand for picture addresses of the media library.
	 */
	const COMPARE = array(
		'<!-- wp:group {"className":"wpbun-compare"} -->',
		'<div class="wp-block-group wpbun-compare"><!-- wp:image -->',
		'<figure class="wp-block-image"><img src="BEFORE" alt="The kitchen before painting"/><figcaption class="wp-element-caption">Before</figcaption></figure>',
		'<!-- /wp:image -->',
		'<!-- wp:image -->',
		'<figure class="wp-block-image"><img src="AFTER" alt="The kitchen after painting"/><figcaption class="wp-element-caption">After</figcaption></figure>',
		'<!-- /wp:image --></div>',
		'<!-- /wp:group -->',
	);

	/**
	 * Parts of which one shows at a time. Each part is a group with the class wpbun-tab; its first heading is the
	 * tab's label; an image block with the class wpbun-tab-thumb becomes a round picture on the tab. Driven by the
	 * plugin's view.js, as the tabs of the designs are.
	 */
	const TABS = array(
		'<!-- wp:group {"className":"wpbun-tabs"} -->',
		'<div class="wp-block-group wpbun-tabs"><!-- wp:group {"className":"wpbun-tab"} -->',
		'<div class="wp-block-group wpbun-tab"><!-- wp:heading {"level":3} -->',
		'<h3 class="wp-block-heading">Kitchen</h3>',
		'<!-- /wp:heading -->',
		'<!-- wp:paragraph -->',
		'<p>What was done in the kitchen.</p>',
		'<!-- /wp:paragraph --></div>',
		'<!-- /wp:group -->',
		'<!-- wp:group {"className":"wpbun-tab"} -->',
		'<div class="wp-block-group wpbun-tab"><!-- wp:heading {"level":3} -->',
		'<h3 class="wp-block-heading">Home exterior</h3>',
		'<!-- /wp:heading -->',
		'<!-- wp:paragraph -->',
		'<p>What was done outside.</p>',
		'<!-- /wp:paragraph --></div>',
		'<!-- /wp:group --></div>',
		'<!-- /wp:group -->',
	);

	/**
	 * A row that scrolls sideways, with previous, next and dots. Add the class wpbun-carousel-auto for slides that
	 * move on by themselves (a pause button comes with it; not for visitors who asked for less motion). Driven by
	 * the plugin's view.js and drawn by the design.
	 */
	const CAROUSEL = array(
		'<!-- wp:group {"className":"wpbun-carousel"} -->',
		'<div class="wp-block-group wpbun-carousel"><!-- wp:group {"className":"wpbun-carousel-track"} -->',
		'<div class="wp-block-group wpbun-carousel-track"><!-- wp:group {"className":"x-slide"} -->',
		'<div class="wp-block-group x-slide"><!-- wp:paragraph -->',
		'<p>The first card.</p>',
		'<!-- /wp:paragraph --></div>',
		'<!-- /wp:group -->',
		'<!-- wp:group {"className":"x-slide"} -->',
		'<div class="wp-block-group x-slide"><!-- wp:paragraph -->',
		'<p>The second card.</p>',
		'<!-- /wp:paragraph --></div>',
		'<!-- /wp:group --></div>',
		'<!-- /wp:group --></div>',
		'<!-- /wp:group -->',
	);

	/**
	 * A bar that comes up from the bottom of the window once the visitor has scrolled, with a close button.
	 */
	const STICKY = array(
		'<!-- wp:group {"className":"wpbun-sticky-bar","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->',
		'<div class="wp-block-group wpbun-sticky-bar"><!-- wp:paragraph -->',
		'<p>Free on-site estimate. We reply within one business day.</p>',
		'<!-- /wp:paragraph -->',
		'<!-- wp:buttons -->',
		'<div class="wp-block-buttons"><!-- wp:button -->',
		'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/">Free Estimate</a></div>',
		'<!-- /wp:button --></div>',
		'<!-- /wp:buttons --></div>',
		'<!-- /wp:group -->',
	);

	/**
	 * The behaviours with what each does and an example.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$rows = array(
			array( 'wpbun-compare', 'Before and after: a group with exactly two image blocks. The visitor drags a handle (or uses the arrow keys) to see more of one or the other. Both pictures need the same shape; give the group a height or an aspect-ratio in your CSS. The captions become the two labels. Without the script the two pictures stand side by side.', self::COMPARE, '.section .wpbun-compare{aspect-ratio:4/3;max-width:960px;margin:0 auto;border-radius:16px}' ),
			array( 'wpbun-tabs', 'Tabs: a group whose parts are groups with the class wpbun-tab. One part shows at a time; the first heading of each part is its tab. An image block with the class wpbun-tab-thumb inside a part becomes a round picture on its tab; a paragraph with the class wpbun-tab__label names the tab instead of the heading and is then not shown in the part. Put a before-and-after group in each part to swap the pair by tab. Without the script every part shows, one under the other.', self::TABS, '.section .wpbun-tab h3{margin:0 0 8px}' ),
			array( 'wpbun-carousel', 'Carousel: a group holding one group with the class wpbun-carousel-track, whose blocks are the slides. The row scrolls sideways and snaps; previous, next and dots are added. Set the slides\' width in your CSS. Add the class wpbun-carousel-auto to move on by itself, with a pause button (not for visitors who asked for less motion). Without the script the row scrolls by hand.', self::CAROUSEL, '.section .x-slide{width:320px;padding:24px;border-radius:16px;background:#f3f4f6}' ),
			array( 'wpbun-sticky-bar', 'Sticky bar: a group that comes up from the bottom of the window after the visitor scrolled past the top of the page, with a close button; closed stays closed for the visit. Use one per page, as a section of its own at the end, short enough for a phone. It spans the window by itself; do not give it a width. Without the script it is an ordinary band where it stands.', self::STICKY, '.section{padding:12px 48px 12px 24px;color:#fff;background:#0b1b2e}' ),
		);
		$out  = array();
		foreach ( $rows as $row ) {
			$out[] = array(
				'class'  => $row[0],
				'what'   => $row[1],
				'markup' => implode( "\n", $row[2] ),
				'css'    => $row[3],
			);
		}

		return $out;
	}
}
