<?php
/**
 * What the REST door remembers within one request. Every static value of the folder is here, in one object, so
 * a second request in the same process (a test, WP-CLI) starts from nothing with one call.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The REST door, the request's memory.
 */
final class WPBun_AI_Builder_Rest_Memory {

	/**
	 * The memory of the request that runs now.
	 *
	 * @var self|null
	 */
	private static $now = null;

	/**
	 * The answer already given to a signature during this request: header => true or WP_Error.
	 *
	 * @var array
	 */
	public $answered = array();

	/**
	 * The memory in use.
	 */
	public static function now(): self {
		if ( null === self::$now ) {
			self::$now = new self();
		}

		return self::$now;
	}

	/**
	 * Forget everything: a new request starts.
	 */
	public static function reset(): void {
		self::$now = new self();
	}
}
