<?php
/**
 * What "Edit with AI" remembers while one request runs. Nothing here is stored: the next request starts empty.
 *
 * There is one of these at a time. now() gives it, and reset() throws it away and starts a new one, so nobody keeps
 * a reference to it: every use asks now() again.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The per-request state of "Edit with AI".
 */
final class WPBun_AI_Builder_Edit_Memory {

	/**
	 * The one in use.
	 *
	 * @var WPBun_AI_Builder_Edit_Memory|null
	 */
	private static $now = null;

	/**
	 * True while the header or footer is being drawn by the preview, so it is not caught a second time.
	 *
	 * @var bool
	 */
	public $drawing = false;

	/**
	 * The stored words of every text that can be typed over, collected while the preview is drawn:
	 * target => ref => array( html, was, breaks ).
	 *
	 * @var array
	 */
	public $texts = array();

	/**
	 * The hook suffix of the screen's page in wp-admin, once its menu entry is added.
	 *
	 * @var string
	 */
	public $hook = '';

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
	 * Forget everything this request has collected.
	 */
	public static function reset(): void {
		self::$now = new self();
	}
}
