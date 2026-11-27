<?php
/**
 * What the SEO tools remember while one request runs. Nothing here is stored: the next request starts empty.
 *
 * There is one of these at a time. now() gives it, and reset() throws it away and starts a new one, so nobody keeps
 * a reference to it: every use asks now() again. The check and the head each forget their own part on their own
 * (WPBun_AI_Builder_Seo_Check::reset(), WPBun_AI_Builder_Seo_Head::reset()), as they always did.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The per-request state of the SEO tools.
 */
final class WPBun_AI_Builder_Seo_Memory {

	/**
	 * The one in use.
	 *
	 * @var WPBun_AI_Builder_Seo_Memory|null
	 */
	private static $now = null;

	/**
	 * The check: every page of the site with what the check compares, once read. Null until it is read, and again
	 * after a save.
	 *
	 * @var array|null
	 */
	public $index = null;

	/**
	 * The head: what this request shows, once worked out.
	 *
	 * @var array|null
	 */
	public $context = null;

	/**
	 * The table of contents, per post: the headings it lists, in order. Each: `text`, `id`.
	 *
	 * @var array
	 */
	public $headings = array();

	/**
	 * The table of contents, per post: heading text => the ids of the headings with those words, in order.
	 *
	 * @var array
	 */
	public $queue = array();

	/**
	 * The table of contents, per post: heading text => how many headings with those words were drawn so far.
	 *
	 * @var array
	 */
	public $given = array();

	/**
	 * Whether the few rules of the breadcrumb trail were printed in this request.
	 *
	 * @var bool
	 */
	public $styled = false;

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
	 * Forget everything the SEO tools have read or worked out in this request.
	 */
	public static function reset(): void {
		self::$now = new self();
	}
}
