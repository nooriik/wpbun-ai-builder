<?php
/**
 * Where the words of a build come from.
 *
 * The "Build with AI" screen turns a brief into instructions (set_site, create_page, set_menu). The words inside
 * them come from a content provider. Today there is one, WPBun_AI_Builder_Sample_Content_Provider: the design's own
 * sample text with the customer's name and contact details put in. When the plugin is connected to WPBun, a second
 * one will ask WPBun for text written for this business, and nothing else on the screen has to change.
 *
 * A provider returns data only, in the shape of the instruction protocol (docs/wordpress-builder/README.md,
 * section 6). It never writes to the site: the instruction handler does that, with its own checks.
 *
 * To swap the provider: add_filter( 'wpbun_ai_builder_content_provider', ... ) and return another object that
 * implements this interface (see WPBun_AI_Builder_Admin_Plan::provider()).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A source of words for a build.
 */
interface WPBun_AI_Builder_Content_Provider {

	/**
	 * A short machine name: `sample`, later `wpbun`.
	 */
	public function id(): string;

	/**
	 * One plain sentence for the customer about the words they will get, shown before the build.
	 *
	 * @param array $brief The checked brief (WPBun_AI_Builder_Admin_Brief::clean()).
	 */
	public function note( array $brief ): string;

	/**
	 * The fields of the set_site instruction: `name`, optionally `tagline`, and `facts` (phone, email, address...).
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 * @return array|WP_Error
	 */
	public function site( WPBun_AI_Builder_Design $design, array $brief );

	/**
	 * The pages to build, in order. Each is the fields of a create_page instruction without `status`, `design` and
	 * `replace`: `slug`, `title`, `front_page`, `sections` (each `pattern`, `key`, `content`, optionally `anchor`).
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 * @return array[]|WP_Error
	 */
	public function pages( WPBun_AI_Builder_Design $design, array $brief );

	/**
	 * The items of the set_menu instruction: each `label` with `page` or `url`. Empty for no menu.
	 *
	 * @param WPBun_AI_Builder_Design $design The picked design.
	 * @param array                   $brief  The checked brief.
	 * @return array[]|WP_Error
	 */
	public function menu( WPBun_AI_Builder_Design $design, array $brief );
}
