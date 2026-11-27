<?php
/**
 * What the settings remember within one request. Every static value of the folder is here, in one object, so
 * a second request in the same process (a test, WP-CLI) starts from nothing with one call.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings, the request's memory.
 */
final class WPBun_AI_Builder_Settings_Memory {

	/**
	 * The memory of the request that runs now.
	 *
	 * @var self|null
	 */
	private static $now = null;

	/**
	 * The hook suffix WordPress gives the Settings screen.
	 *
	 * @var string
	 */
	public $hook = '';

	/**
	 * While the stored theme of a user is read without the default.
	 *
	 * @var bool
	 */
	public $reading = false;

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
