<?php
/**
 * What the designs and the template repository remember while one request runs. Nothing here is stored: the next
 * request starts empty.
 *
 * There is one of these at a time. now() gives it, and reset() throws it away and starts a new one, so nobody keeps
 * a reference to it: every use asks now() again.
 *
 * `designs` is what a request reads from the disk once, `renderers` how each one's pattern files are run. `dir`,
 * `dir_url`, `dir_render` and `root` are the test seams (WPBun_AI_Builder_Designs::use_dir, and the folder the
 * template repository installs into): a test sets them and they stay until it sets them again;
 * WPBun_AI_Builder_Designs::reset() forgets the designs only, as it always did.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The per-request state of design/ and templates/.
 */
final class WPBun_AI_Builder_Design_Memory {

	/**
	 * The one in use.
	 *
	 * @var WPBun_AI_Builder_Design_Memory|null
	 */
	private static $now = null;

	/**
	 * The designs, once read: slug => design (WPBun_AI_Builder_Designs).
	 *
	 * @var WPBun_AI_Builder_Design[]|null
	 */
	public $designs = null;

	/**
	 * How the pattern files of each design are run: the design's folder => its source's `render`, or null when the
	 * plugin runs them itself (WPBun_AI_Builder_Designs::include_own).
	 *
	 * @var array<string, callable|null>
	 */
	public $renderers = array();

	/**
	 * The folder designs are read from (tests), or null for the designs of every source.
	 *
	 * @var string|null
	 */
	public $dir = null;

	/**
	 * The address of that folder (tests).
	 *
	 * @var string
	 */
	public $dir_url = '';

	/**
	 * How the pattern files of that folder are run (tests), or null.
	 *
	 * @var callable|null
	 */
	public $dir_render = null;

	/**
	 * Where the template repository installs designs, for tests: array {dir, url}, or null for the uploads folder.
	 *
	 * @var array|null
	 */
	public $root = null;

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
	 * Forget everything, the test seams too.
	 */
	public static function reset(): void {
		self::$now = new self();
	}
}
