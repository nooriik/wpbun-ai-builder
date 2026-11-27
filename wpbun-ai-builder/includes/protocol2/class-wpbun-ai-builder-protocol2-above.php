<?php
/**
 * The classes of the folders above this one that protocol 2 works with: the target and the outline of a page
 * (edit/), the version history (history/), the content types and the dynamic parts (dynamic/), the SEO fields and
 * checks (seo/).
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts protocol2/ below all of them,
 * so a class of this folder does not name one. It asks here, and gets the class to call. The names that are left
 * are in the `ABOVE` table of WPBun_AI_Builder_Protocol2_Dynamic. A name leaves a table when the folder that owns
 * the class hands it over itself, the way history/ hands the undo of a turn to instructions/: the history and the
 * turns are handed over with hand() when the plugin starts (WPBun_AI_Builder_Edit_History::boot()), and so are the
 * three SEO classes (WPBun_AI_Builder_Seo::hand()) and the target, the outline and the context of "Edit with AI"
 * (WPBun_AI_Builder_Editor_Ai::hand()). No table names those.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who protocol 2 calls outside its folder. Each method returns a class name, to be called statically.
 */
final class WPBun_AI_Builder_Protocol2_Above {

	/**
	 * The classes a folder above handed over itself: `target`, `outline`, `context`, `history`, `turns`, `seo`,
	 * `seo_check`, `seo_text` => class name. Wiring made once when the plugin starts, not state of a request.
	 *
	 * @var string[]
	 */
	private static $handed = array();

	/**
	 * Hand a class over: called by the folder that owns it, in its boot().
	 *
	 * @param string $what  `target`, `outline`, `context`, `history`, `turns`, `seo`, `seo_check` or `seo_text`.
	 * @param string $class The class to call statically.
	 */
	public static function hand( string $what, string $class ): void {
		self::$handed[ $what ] = $class;
	}

	/**
	 * A class that was handed over. Nothing of protocol 2 that changes a site works without the page it changes and
	 * the history, and no SEO instruction without the SEO classes, so a plugin that never handed one over stops
	 * here with a sentence that says so.
	 *
	 * @param string $what `target`, `outline`, `context`, `history`, `turns`, `seo`, `seo_check` or `seo_text`.
	 * @throws RuntimeException When nobody handed it over.
	 */
	private static function handed( string $what ): string {
		if ( ! isset( self::$handed[ $what ] ) ) {
			$owner = 0 === strpos( $what, 'seo' ) ? 'The SEO tools hand' : ( in_array( $what, array( 'history', 'turns' ), true ) ? 'The version history hands' : 'Its own folder hands' );
			throw new RuntimeException( 'Protocol 2 was not handed the ' . $what . ' of Edit with AI. ' . $owner . ' it over when the plugin starts.' );
		}

		return self::$handed[ $what ];
	}

	/**
	 * A page, post or template part as something to read, change and store (`find`, `restore`).
	 */
	public static function target(): string {
		return self::handed( 'target' );
	}

	/**
	 * The outline of a page: its blocks by key (`index`, `at`, `put`, `describe`, `with_text`, `with_image`).
	 */
	public static function outline(): string {
		return self::handed( 'outline' );
	}

	/**
	 * The version history (`capture`, `captured`, `state`, `put`, `record`).
	 */
	public static function history(): string {
		return self::handed( 'history' );
	}

	/**
	 * The turns of "Edit with AI" (`state_of`, `undo`).
	 */
	public static function turns(): string {
		return self::handed( 'turns' );
	}

	/**
	 * What the AI is told about the site (`site`, `describe`, `menu`).
	 */
	public static function context(): string {
		return self::handed( 'context' );
	}

	/**
	 * The content types of the builder (`get`, `all`, `clean`, `store`, `taxonomy`, `meta_key`).
	 */
	public static function types(): string {
		return self::handed( 'types' );
	}

	/**
	 * The parts of a site WordPress fills in (`settings`, `summary`, `register_templates`, `MAX_PER_PAGE`).
	 */
	public static function dynamic(): string {
		return self::handed( 'dynamic' );
	}

	/**
	 * The SEO fields and settings (`fields`, `check_fields`, `save`, `settings`, `clean_settings`, `resolved`).
	 */
	public static function seo(): string {
		return self::handed( 'seo' );
	}

	/**
	 * The owner's redirects (`rules`, `with`, `view`).
	 */
	public static function seo_rules(): string {
		return self::handed( 'seo_rules' );
	}

	/**
	 * The SEO check (`page`, `site`, `index`, `reset`).
	 */
	public static function seo_check(): string {
		return self::handed( 'seo_check' );
	}

	/**
	 * The sums on text the SEO rules use (`words`, `fold`, `shingles`, `part`, the two limits).
	 */
	public static function seo_text(): string {
		return self::handed( 'seo_text' );
	}
}
