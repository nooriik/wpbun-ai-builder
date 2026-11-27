<?php
/**
 * What the MCP server remembers within one request: the connection that signed in, the reply to write, the REST
 * namespace. One object, so a second request in the same process (a test, WP-CLI) starts from nothing.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP, the request's memory.
 */
final class WPBun_AI_Builder_Mcp_Memory {

	/**
	 * The memory of the request that runs now.
	 *
	 * @var self|null
	 */
	private static $now = null;

	/**
	 * The REST namespace the routes are under.
	 *
	 * @var string
	 */
	public $space = 'wpbun-ai-builder/v1';

	/**
	 * The connection whose token the request carried.
	 *
	 * @var array|null
	 */
	public $connection = null;

	/**
	 * The reply the route made, for WPBun_AI_Builder_Mcp::serve().
	 *
	 * @var array|null
	 */
	public $reply = null;

	/**
	 * What the tool call that runs now touched and made, for the list of tool calls.
	 *
	 * @var array
	 */
	public $touched = array();

	/**
	 * The hook suffix of the card's screen.
	 *
	 * @var string
	 */
	public $hook = '';

	/**
	 * Whether a picture is being imported through a connection right now (WPBun_AI_Builder_Mcp_Media).
	 *
	 * @var bool
	 */
	public $importing = false;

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
