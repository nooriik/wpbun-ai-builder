<?php
/**
 * The classes of the folders above this one that "Edit with AI" works with: the SEO fields of a page (seo/), the
 * plugin's contact form (contact-form/), the plugin's screen in wp-admin (admin/) and its REST routes (rest/).
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts edit/ below all of them, so a
 * class of this folder does not name one. It asks here, and gets the class to call. seo/ hands its class over
 * itself with hand() when the plugin is loaded (WPBun_AI_Builder_Seo::hand()), and contact-form/ its form
 * (WPBun_AI_Builder_Contact_Form::hand()). Until the other folders do the same, their names are read from the
 * `ABOVE` table of one door: WPBun_AI_Builder_Editor_Ai (admin, rest). A name leaves its table when its folder hands
 * it over.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who "Edit with AI" calls outside its folder. Each method returns a class name, to be called statically.
 */
final class WPBun_AI_Builder_Edit_Above {

	/**
	 * The classes a folder above handed over itself: `seo`, `contact_form`, `admin`, `rest`, `settings`, `dynamic` => class
	 * name. Wiring
	 * made once when the plugin is loaded, not state of a request.
	 *
	 * @var string[]
	 */
	private static $handed = array();

	/**
	 * Hand a class over: called by the folder that owns it, when the plugin is loaded.
	 *
	 * @param string $what  `seo`, `contact_form`, `admin` or `rest`.
	 * @param string $class The class to call statically.
	 */
	public static function hand( string $what, string $class ): void {
		self::$handed[ $what ] = $class;
	}

	/**
	 * The SEO fields of a page in short (`brief`, `summary`). What the AI is told about a page holds them, so a
	 * plugin that never handed them over stops here with a sentence that says so.
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function seo(): string {
		if ( ! isset( self::$handed['seo'] ) ) {
			throw new RuntimeException( 'Edit with AI was not handed the SEO tools. They hand themselves over when the plugin is loaded.' );
		}

		return self::$handed['seo'];
	}

	/**
	 * The plugin's contact form (`inline_edit`), or '' when it was not handed over: a test may load the inline
	 * edits without it, so ask class_exists() first.
	 */
	public static function contact_form(): string {
		return self::$handed['contact_form'] ?? '';
	}

	/**
	 * The plugin's screen in wp-admin (`PAGE`, `CAPABILITY`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function admin(): string {
		if ( ! isset( self::$handed['admin'] ) ) {
			throw new RuntimeException( 'Edit with AI was not handed the screen of the plugin. The bootstrap hands it over when the plugin is loaded.' );
		}

		return self::$handed['admin'];
	}

	/**
	 * The plugin's REST routes (`ROUTE_NAMESPACE`, `MAX_BODY`, `permission`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function rest(): string {
		if ( ! isset( self::$handed['rest'] ) ) {
			throw new RuntimeException( 'Edit with AI was not handed the REST routes of the plugin. The bootstrap hands them over when the plugin is loaded.' );
		}

		return self::$handed['rest'];
	}

	/**
	 * The owner's settings (`edit_model`), or '' when they were not handed over: a test may load the signed requests
	 * without them, so ask class_exists() first.
	 */
	public static function settings(): string {
		return self::$handed['settings'] ?? '';
	}

	/**
	 * The parts of a site WordPress fills in (`summary`).
	 *
	 * @throws RuntimeException When nobody handed it over.
	 */
	public static function dynamic(): string {
		if ( ! isset( self::$handed['dynamic'] ) ) {
			throw new RuntimeException( 'Edit with AI was not handed the dynamic parts of a site. The bootstrap hands them over when the plugin is loaded.' );
		}

		return self::$handed['dynamic'];
	}

	/**
	 * The add-ons (`all`, `context`, `privacy_lines`), or '' when they were not handed over: a test may load this
	 * folder without them, so ask class_exists() first.
	 */
	public static function addons(): string {
		return self::$handed['addons'] ?? '';
	}
}
