<?php
/**
 * What a build remembers while one request runs. Nothing here is stored: the next request starts empty.
 *
 * There is one of these at a time. now() gives it, and reset() throws it away and starts a new one, so nobody keeps
 * a reference to it: every use asks now() again.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The per-request state of a build.
 */
final class WPBun_AI_Builder_Build_Memory {

	/**
	 * The one in use.
	 *
	 * @var WPBun_AI_Builder_Build_Memory|null
	 */
	private static $now = null;

	/**
	 * The brief: the lists of assets/data/admin-brief-data.json, once read (WPBun_AI_Builder_Brief_Data).
	 *
	 * @var array|null
	 */
	public $lists = null;

	/**
	 * The menu: whether a sync is waiting for the end of the request (WPBun_AI_Builder_Menu).
	 *
	 * @var bool
	 */
	public $menu_queued = false;

	/**
	 * The owner's content tree per design and brief, once made (WPBun_AI_Builder_Sample_Content_Provider).
	 *
	 * @var array
	 */
	public $own = array();

	/**
	 * The state of the request that is running.
	 */
	public static function now(): self {
		if ( null === self::$now ) {
			self::$now = new self();
		}

		return self::$now;
	}

	/**
	 * Forget everything a build has read or worked out in this request.
	 */
	public static function reset(): void {
		self::$now = new self();
	}
}
