<?php
/**
 * The version history of "Edit with AI", kept in WordPress itself.
 *
 * Every change made on the screen is one version: a chat turn of the AI, texts edited by hand in the preview, a
 * section moved or removed by hand, an undo, a restore. A version says who made it, when, what changed in plain
 * words, and for every thing it touched the state before and the state after.
 *
 * This class is the door: the rest of the plugin and the tests call it, and every method hands on to the class of
 * this folder that does the work.
 *
 *   WPBun_AI_Builder_History_State     what a "thing" is (`post:23`, `part:header`, `option:blogname`, `seo:23`),
 *                                      its state now, comparing two states
 *   WPBun_AI_Builder_History_Pins      the WordPress revisions the states of posts point at, and keeping them
 *   WPBun_AI_Builder_History_Store     the versions, stored as posts of a private post type, the newest keep() of them
 *   WPBun_AI_Builder_History_Recorder  writing a version, and one for what was changed outside this screen
 *   WPBun_AI_Builder_History_Capture   before and after of a turn that may change anything site-wide
 *   WPBun_AI_Builder_History_Listing   the history of one page for the screen
 *   WPBun_AI_Builder_History_Restore   going back to a version: the plan, the rights, carrying it out
 *   WPBun_AI_Builder_History_Undo      taking one version back
 *   WPBun_AI_Builder_History_Apply     putting one side of one thing back
 *   WPBun_AI_Builder_History_Labels    what a person calls a thing
 *   WPBun_AI_Builder_History_Memory    what one request remembers, with the one reset()
 *   WPBun_AI_Builder_History_Above     what settings/ and seo/ hand over when the plugin starts
 *
 * Something changed outside this screen (block editor, Site Editor, settings) is noticed by its md5: it is recorded
 * as a version of its own ("Edited outside this screen") before the next version that touches the same thing, and
 * before a restore, so a restore never replaces work that is in no version.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version history of "Edit with AI".
 */
final class WPBun_AI_Builder_Edit_History {

	const POST_TYPE = WPBun_AI_Builder_History_Store::POST_TYPE;

	const META = WPBun_AI_Builder_History_Store::META;

	/**
	 * The ids of the revisions kept versions point at (not autoloaded).
	 */
	const OPTION_PINS = WPBun_AI_Builder_History_Pins::OPTION;

	/**
	 * Versions kept when the Settings screen has no number (the owner's default, round 7: 5).
	 */
	const KEEP = WPBun_AI_Builder_History_Store::KEEP;

	/**
	 * The site settings a version may hold.
	 */
	const OPTIONS = WPBun_AI_Builder_History_State::OPTIONS;

	/**
	 * Post types that belong to the whole site, not to one page: the menu and the styles.
	 */
	const SITE_TYPES = WPBun_AI_Builder_History_State::SITE_TYPES;

	/**
	 * Versions kept: the number set on the Settings screen (1 to 200, default 5), KEEP without it.
	 */
	public static function keep(): int {
		return WPBun_AI_Builder_History_Store::keep();
	}

	/**
	 * Add the hooks, and hand the history to the folders below this one, which may not name it: the undo of a turn
	 * to instructions/, the history and the turns to protocol2/.
	 */
	public static function boot(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'pre_delete_post', array( __CLASS__, 'keep_pinned' ), 10, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'deleting' ), 1 );
		// A closure, so the turns are loaded when a turn is taken back and not with every request.
		WPBun_AI_Builder_Undo_Restorer::undo_turns_with(
			static function ( ...$with ) {
				return WPBun_AI_Builder_Edit_Turns::undo( ...$with );
			}
		);
		WPBun_AI_Builder_Protocol2_Above::hand( 'history', __CLASS__ );
		WPBun_AI_Builder_Protocol2_Above::hand( 'turns', 'WPBun_AI_Builder_Edit_Turns' );
		// seo/ and settings/ are above this folder: each names itself to WPBun_AI_Builder_History_Above when the plugin
		// is loaded (WPBun_AI_Builder_Seo::hand(), WPBun_AI_Builder_Settings::hand()). The offline tests of the history
		// load no settings; it then keeps KEEP versions, as it always did.
	}

	/**
	 * The post type versions are stored as. Nobody sees it: no screen, no address, no REST route, no export.
	 */
	public static function register(): void {
		WPBun_AI_Builder_History_Store::register();
	}

	/**
	 * Forget what this request has read, so the next call reads the database again.
	 */
	public static function reset(): void {
		WPBun_AI_Builder_History_Memory::reset();
	}

	/**
	 * Tell the next version who makes it.
	 *
	 * @param array $context `by` (`ai` or `you`), `origin` (the page open on the screen), `summary`, `kind`.
	 */
	public static function context( array $context ): void {
		WPBun_AI_Builder_History_Recorder::context( $context );
	}

	/**
	 * Remember that a post is being deleted for good.
	 *
	 * @param mixed $post_id The post.
	 */
	public static function deleting( $post_id ): void {
		WPBun_AI_Builder_History_Pins::deleting( $post_id );
	}

	/**
	 * Refuse to delete a revision a kept version points at, unless its post goes too.
	 *
	 * @param mixed $check Null, or what an earlier filter decided.
	 * @param mixed $post  The post about to be deleted.
	 * @return mixed
	 */
	public static function keep_pinned( $check, $post ) {
		return WPBun_AI_Builder_History_Pins::keep_pinned( $check, $post );
	}

	/**
	 * The id of a WordPress revision that holds the post's content as it is now. 0 when this kind of post keeps no
	 * revisions at all.
	 *
	 * @param WP_Post $post The post.
	 */
	public static function revision( WP_Post $post ): int {
		return WPBun_AI_Builder_History_Pins::revision( $post );
	}

	/**
	 * The state of one thing as it is now.
	 *
	 * @param string $key  The thing.
	 * @param bool   $keep True to make the state restorable (a revision or the content itself); false to compare only.
	 * @return array
	 */
	public static function state( string $key, bool $keep = true ): array {
		return WPBun_AI_Builder_History_State::state( $key, $keep );
	}

	/**
	 * The state of a post that does not exist (yet, or any more).
	 *
	 * @return array
	 */
	public static function gone(): array {
		return WPBun_AI_Builder_History_State::gone();
	}

	/**
	 * Whether two states differ on one side.
	 *
	 * @param array  $a      A state.
	 * @param array  $b      Another.
	 * @param string $aspect `content` or `status`.
	 */
	public static function differs( array $a, array $b, string $aspect ): bool {
		return WPBun_AI_Builder_History_State::differs( $a, $b, $aspect );
	}

	/**
	 * The content a state stands for, or null when WordPress no longer has it.
	 *
	 * @param array $state A state of a post or a part.
	 * @return string|null
	 */
	public static function content( array $state ) {
		return WPBun_AI_Builder_History_State::content( $state );
	}

	/**
	 * What a person calls a thing.
	 *
	 * @param string $key   The thing.
	 * @param array  $state One of its states (for the name of a post that is gone).
	 */
	public static function label( string $key, array $state = array() ): string {
		return WPBun_AI_Builder_History_Labels::label( $key, $state );
	}

	/**
	 * Every kept version, newest first. Each is its record with `seq`, the number that orders them.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		return WPBun_AI_Builder_History_Store::all();
	}

	/**
	 * One version by its id.
	 *
	 * @param string $id The id.
	 * @return array|null
	 */
	public static function find( string $id ) {
		return WPBun_AI_Builder_History_Store::find( $id );
	}

	/**
	 * Store a version. Nothing is stored when nothing changed.
	 *
	 * @param array $args `by`, `kind`, `summary`, `changes`, `things` (key => before, after), `handler`, `origin`,
	 *                    `undid`, `log` (false to leave the plugin's own undo list alone).
	 * @return string The version's id, or ''.
	 */
	public static function record( array $args ): string {
		return WPBun_AI_Builder_History_Recorder::record( $args );
	}

	/**
	 * The history of one page, for the screen.
	 *
	 * @param int $post The page.
	 * @return array `versions` (newest first), `edited_elsewhere` (names).
	 */
	public static function listing( int $post ): array {
		return WPBun_AI_Builder_History_Listing::listing( $post );
	}

	/**
	 * Put one thing that is kept whole in its state (the SEO fields of a page, an option of OPTIONS) back to a
	 * state, without recording anything. For a turn of protocol 2 that failed half way.
	 *
	 * @param string $key   `seo:ID` or `option:NAME`.
	 * @param array  $state The state to put back.
	 */
	public static function put( string $key, array $state ): void {
		WPBun_AI_Builder_History_Apply::put( $key, $state );
	}

	/**
	 * Put the site back to how it was right after a version, as far as the history of one page goes. The restore is
	 * a new version, so it can be taken back the same way.
	 *
	 * @param string $id   The version.
	 * @param int    $post The page whose history this is.
	 * @return array|WP_Error `version` (the new version's id), `changes`, `notice`.
	 */
	public static function restore( string $id, int $post ) {
		return WPBun_AI_Builder_History_Restore::restore( $id, $post );
	}

	/**
	 * Take one version back: everything it changed gets the state it had before. It is itself a new version.
	 *
	 * @param string $id       The version.
	 * @param bool   $from_log True when the plugin's own undo list asked (it marks and saves its own entry).
	 * @return array|WP_Error `changed`, `slots` (the pages and parts put back).
	 */
	public static function undo( string $id, bool $from_log = false ) {
		return WPBun_AI_Builder_History_Undo::undo( $id, $from_log );
	}

	/**
	 * Everything site-wide a turn may change, read into memory before the turn runs.
	 *
	 * @return array
	 */
	public static function capture(): array {
		return WPBun_AI_Builder_History_Capture::capture();
	}

	/**
	 * What changed since capture(): key => before, after.
	 *
	 * @param array    $capture What capture() gave.
	 * @param string[] $skip    Things the caller already has.
	 * @return array
	 */
	public static function captured( array $capture, array $skip = array() ): array {
		return WPBun_AI_Builder_History_Capture::captured( $capture, $skip );
	}

	/**
	 * How many versions are stored now (the Settings screen).
	 */
	public static function count(): int {
		return WPBun_AI_Builder_History_Store::count();
	}

	/**
	 * Delete every version past keep() at once, and pin again (the Settings screen, after the number to keep was
	 * lowered). The pages' own revisions stay.
	 *
	 * @return int How many versions were deleted.
	 */
	public static function trim(): int {
		return WPBun_AI_Builder_History_Store::trim();
	}

	/**
	 * Delete every version and the pins. For uninstall, and "Clear history" on the Settings screen.
	 */
	public static function forget(): void {
		WPBun_AI_Builder_History_Store::forget();
	}
}
