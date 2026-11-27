<?php
/**
 * What the contact form remembers while one request runs. Nothing here is stored: the next request starts empty.
 *
 * There is one of these at a time. now() gives it, and reset() throws it away and starts a new one, so nobody keeps
 * a reference to it: every use asks now() again.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The per-request state of the contact form.
 */
final class WPBun_AI_Builder_Contact_Form_Memory {

	/**
	 * The one in use.
	 *
	 * @var WPBun_AI_Builder_Contact_Form_Memory|null
	 */
	private static $now = null;

	/**
	 * Forms drawn in this request, for unique ids (WPBun_AI_Builder_Form_Renderer).
	 *
	 * @var int
	 */
	public $drawn = 0;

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
	 * Forget what the contact form counted in this request.
	 */
	public static function reset(): void {
		self::$now = new self();
	}
}
