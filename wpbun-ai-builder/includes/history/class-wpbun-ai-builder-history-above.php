<?php
/**
 * What the folders above history/ hand it when the plugin starts: how many versions to keep (settings/), and how
 * the SEO fields of a page are read and put back (seo/).
 *
 * The order of the folders (docs/wordpress-builder/refactor-plan.md, section 2) puts history/ below both, so the
 * classes that do the work of this folder do not name one of theirs: they ask here. Each of the two names itself
 * here when it starts, the way history/ hands the undo of a turn to instructions/: seo/ does
 * (WPBun_AI_Builder_Seo::hand()); the file of settings/ is still to be split and may not grow, so for now the door
 * of this folder does it for settings/ (WPBun_AI_Builder_Edit_History::boot()). Until somebody has, the history
 * keeps KEEP versions and a `seo:ID` thing holds nothing and is left alone.
 *
 * This is wiring made once at the start, not state of a request: WPBun_AI_Builder_History_Memory::reset() does not
 * touch it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who the version history calls outside its folder.
 */
final class WPBun_AI_Builder_History_Above {

	/**
	 * Answers how many versions the owner wants kept.
	 *
	 * @var callable|null
	 */
	private static $keep = null;

	/**
	 * Reads the SEO fields of a post as a state: called with the post's id.
	 *
	 * @var callable|null
	 */
	private static $seo_state = null;

	/**
	 * Puts the SEO fields of a post back: called with the post's id and a state.
	 *
	 * @var callable|null
	 */
	private static $seo_apply = null;

	/**
	 * Kinds of things a folder above keeps whole itself (add-ons: `addon`, `addon-data`): kind => `state`, `apply`,
	 * `label` callables, each called with the thing's name (and a state for `apply`).
	 *
	 * @var array[]
	 */
	private static $kinds = array();

	/**
	 * Say who knows how many versions to keep (the Settings screen). The history no longer asks: it keeps
	 * WPBun_AI_Builder_History_Store::KEEP, one limit for every version. Kept so a caller does not break.
	 *
	 * @param callable $keep Called with nothing; answers a number.
	 */
	public static function keep_with( callable $keep ): void {
		self::$keep = $keep;
	}

	/**
	 * Say who reads and writes the SEO fields of a page, the thing `seo:ID` of a version.
	 *
	 * @param callable $state Called with the post's id; answers a state (`hash`, `content`, or `none`).
	 * @param callable $apply Called with the post's id and a state; puts the fields back.
	 */
	public static function seo_with( callable $state, callable $apply ): void {
		self::$seo_state = $state;
		self::$seo_apply = $apply;
	}

	/**
	 * How many versions the owner wants kept, or null when nobody was named.
	 *
	 * @return int|null
	 */
	public static function keep() {
		return null === self::$keep ? null : (int) call_user_func( self::$keep );
	}

	/**
	 * The SEO fields of a post as a state.
	 *
	 * @param int $post_id The post.
	 * @return array
	 */
	public static function seo_state( int $post_id ): array {
		if ( null === self::$seo_state ) {
			return array(
				'none' => true,
				'hash' => '',
			);
		}

		return (array) call_user_func( self::$seo_state, $post_id );
	}

	/**
	 * Put the SEO fields of a post back to a state.
	 *
	 * @param int   $post_id The post.
	 * @param array $state   A state seo_state() gave.
	 */
	public static function seo_apply( int $post_id, array $state ): void {
		if ( null !== self::$seo_apply ) {
			call_user_func( self::$seo_apply, $post_id, $state );
		}
	}

	/**
	 * Say who reads, puts back and names a kind of thing (`addon:wpbun-shop`). Such a thing is kept whole in its
	 * state, like an option.
	 *
	 * @param string   $kind  The kind: lower-case letters and hyphens.
	 * @param callable $state Called with the name; answers a state (`hash`, and `none` or the content).
	 * @param callable $apply Called with the name and a state; puts it back.
	 * @param callable $label Called with the name; answers what a person calls it ("the shop add-on").
	 */
	public static function kind_with( string $kind, callable $state, callable $apply, callable $label ): void {
		self::$kinds[ $kind ] = array(
			'state' => $state,
			'apply' => $apply,
			'label' => $label,
		);
	}

	/**
	 * Whether a folder above handed over this kind of thing.
	 *
	 * @param string $kind The kind.
	 */
	public static function has_kind( string $kind ): bool {
		return isset( self::$kinds[ $kind ] );
	}

	/**
	 * Call what a folder above handed over for a kind: `state`, `apply` or `label`.
	 *
	 * @param string $kind The kind.
	 * @param string $what `state`, `apply` or `label`.
	 * @param array  $args The name, and for `apply` the state.
	 * @return mixed
	 */
	public static function kind( string $kind, string $what, array $args ) {
		return call_user_func_array( self::$kinds[ $kind ][ $what ], $args );
	}
}
