<?php
/**
 * Turns a checked brief into the steps of a build, and runs one step at a time through the plugin's own
 * instruction handler: set_site, apply_design, set_brand, one create_page per page, set_menu, publish_site.
 *
 * The browser only ever names a step ("page:about"). The instruction for it is made here from the stored brief
 * and the content provider, so nothing typed into a request can become markup, a pattern name or a file.
 *
 * This class is the door: every method hands on to the class that does the work. WPBun_AI_Builder_Build_Steps lists
 * the steps, _Build_Instructions makes the instruction of one, _Build_Runner runs it, _Build_Status says what a
 * build would change on a site in use, and _Built_Pages lists the pages built here.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The build plan of the wp-admin flow.
 */
final class WPBun_AI_Builder_Admin_Plan {

	/**
	 * The shape of a step name.
	 */
	const STEP = WPBun_AI_Builder_Build_Steps::STEP;

	/**
	 * The class of a folder above that a build asks before it changes a site in use (WPBun_AI_Builder_Build_Above):
	 * what the site reports about itself, for the page builders that are active. The table is empty: the class is
	 * handed over when the plugin is loaded.
	 */
	const ABOVE = array();

	/**
	 * Where the words come from. A filter can hand in another provider. Otherwise: WPBun's AI when the brief asked
	 * for it and WPBun's answer for this brief is kept (WPBun_AI_Builder_Ai_Copy), else the design's own text made
	 * neutral with the owner's facts (WPBun_AI_Builder_Sample_Content_Provider).
	 *
	 * @param array $brief The checked brief; empty for the stored one.
	 */
	public static function provider( array $brief = array() ): WPBun_AI_Builder_Content_Provider {
		return WPBun_AI_Builder_Build_Steps::provider( $brief );
	}

	/**
	 * Whether this brief still needs its words from WPBun before the pages can be planned.
	 *
	 * @param array $brief The checked brief.
	 */
	public static function needs_copy( array $brief ): bool {
		return WPBun_AI_Builder_Build_Steps::needs_copy( $brief );
	}

	/**
	 * The steps of a build, in order.
	 *
	 * @param array $brief The checked brief.
	 * @return array[]|WP_Error Each: `id` and `label` (what is being done, in plain words).
	 */
	public static function steps( array $brief ) {
		return WPBun_AI_Builder_Build_Steps::steps( $brief );
	}

	/**
	 * The instruction of one step.
	 *
	 * @param array  $brief   The checked brief.
	 * @param string $step    The step's name.
	 * @param bool   $replace For a page: build over edits made by hand. Only true after the customer said yes.
	 * @return array|WP_Error An instruction of protocol 1.
	 */
	public static function instruction( array $brief, string $step, bool $replace = false ) {
		return WPBun_AI_Builder_Build_Instructions::instruction( $brief, $step, $replace );
	}

	/**
	 * Round 9: the look of this build. The one WPBun read from the owner's screenshot (kept with the plan), null
	 * when the site has a look and this build has none (it is taken off), false when there is nothing to do.
	 *
	 * @param array $brief The checked brief.
	 * @return array|null|false
	 */
	public static function look( array $brief ) {
		return WPBun_AI_Builder_Build_Steps::look( $brief );
	}

	/**
	 * The pages the customer turned off in the setup wizard (the brief's `pages_off`).
	 *
	 * @param array $brief The checked brief.
	 * @return string[] Page addresses.
	 */
	public static function pages_off( array $brief ): array {
		return WPBun_AI_Builder_Build_Steps::pages_off( $brief );
	}

	/**
	 * The menu of the build: the provider's, without the links to pages that were turned off.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array                   $brief  The checked brief.
	 * @return array|WP_Error
	 */
	public static function menu_items( WPBun_AI_Builder_Design $design, array $brief ) {
		return WPBun_AI_Builder_Build_Steps::menu_items( $design, $brief );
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
		return WPBun_AI_Builder_Build_Instructions::page_instruction( $design, $brief, $slug, $replace );
	}

	/**
	 * What a placeholder page is written from at build time ('privacy_policy'), or '' for a page the owner writes.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $slug   The page's address.
	 */
	public static function from_facts( WPBun_AI_Builder_Design $design, string $slug ): string {
		return WPBun_AI_Builder_Build_Instructions::from_facts( $design, $slug );
	}

	/**
	 * The design's own main and second colour.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return array primary, accent (each a hex code or '').
	 */
	public static function design_colours( WPBun_AI_Builder_Design $design ): array {
		return WPBun_AI_Builder_Build_Instructions::design_colours( $design );
	}

	/**
	 * Run one instruction through the handler, as the signed-in user, and say what happened in plain words.
	 *
	 * @param array $instruction An instruction of protocol 1.
	 * @param bool  $dry_run     True to only look: the handler answers what would happen and changes nothing.
	 * @return array `ok`, `code` ('' when ok), `message`, `result` (the handler's answer for the instruction).
	 */
	public static function run( array $instruction, bool $dry_run = false ): array {
		return WPBun_AI_Builder_Build_Runner::run( $instruction, $dry_run );
	}

	/**
	 * What publish_site did, in a sentence or two.
	 *
	 * @param array $result The handler's answer.
	 */
	public static function published( array $result ): string {
		return WPBun_AI_Builder_Build_Status::published( $result );
	}

	/**
	 * Whether visitors can see the built site: at least one built page is published, and the front page is one
	 * of the built pages.
	 */
	public static function is_live(): bool {
		return WPBun_AI_Builder_Build_Status::is_live();
	}

	/**
	 * What the customer should know before a build changes a site that is already in use. Empty for a new site.
	 *
	 * @return string[] Plain sentences.
	 */
	public static function reasons(): array {
		return WPBun_AI_Builder_Build_Status::reasons();
	}

	/**
	 * The pages this plugin built that are not in the bin.
	 *
	 * @return array[] Each: id, title, slug, status, edited (changed by hand since), edit, view, address (where a
	 *                 visitor finds it, or will once it is published), front (it is, or is meant to be, the first
	 *                 page visitors see), own_words (a page the owner still has to write).
	 */
	public static function built_pages(): array {
		return WPBun_AI_Builder_Built_Pages::built_pages();
	}

	/**
	 * Pages in the order a person reads a site (audit 1): the home page first, then the menu order, then the order
	 * of the design's own pages, then the title; legal pages (the site's privacy policy page and the design's pages
	 * for the owner to write, such as privacy and terms) last. Never by id: WordPress's own privacy page is older
	 * than every built page. Stable: rows that tie keep their order.
	 *
	 * @param array[] $rows  Each with `id`, `title` and the two keys below.
	 * @param string  $path  The key of the page's address (`privacy`, `about/team`).
	 * @param string  $front The key of the flag "the home page", or ''.
	 * @return array[] The same rows, sorted.
	 */
	public static function in_site_order( array $rows, string $path, string $front = '' ): array {
		return WPBun_AI_Builder_Built_Pages::in_site_order( $rows, $path, $front );
	}

	/**
	 * Whether this site has a build to show: a design in use and at least one page built with the plugin.
	 */
	public static function has_build(): bool {
		return WPBun_AI_Builder_Build_Status::has_build();
	}
}
