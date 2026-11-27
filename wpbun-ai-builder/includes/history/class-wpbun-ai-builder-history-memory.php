<?php
/**
 * What the version history remembers while one request runs. Nothing here is stored: the next request starts empty.
 *
 * There is one of these at a time. now() gives it, and reset() throws it away and starts a new one, so nobody keeps
 * a reference to it: every use asks now() again.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The per-request state of the version history.
 */
final class WPBun_AI_Builder_History_Memory {

	/**
	 * The one in use.
	 *
	 * @var WPBun_AI_Builder_History_Memory|null
	 */
	private static $now = null;

	/**
	 * Every version, newest first, once read. Null until it is read, and again after a write.
	 *
	 * @var array[]|null
	 */
	public $versions = null;

	/**
	 * Who makes the next version, and from which page: set by the caller that knows (the chat route).
	 *
	 * @var array
	 */
	public $context = array();

	/**
	 * Posts being deleted for good in this request: their pinned revisions go with them.
	 *
	 * @var array
	 */
	public $deleting = array();

	/**
	 * Revisions this request has asked for: they are held until the version that points at them is stored, because
	 * the very next save of the post may prune them (a low WP_POST_REVISIONS).
	 *
	 * @var array
	 */
	public $holding = array();

	/**
	 * While a list is being made: the state of each thing as it is now, read once. Null outside a list.
	 *
	 * @var array|null
	 */
	public $memo = null;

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
	 * Forget everything this request has read or been told, so the next call reads the database again.
	 */
	public static function reset(): void {
		self::$now = new self();
	}
}
