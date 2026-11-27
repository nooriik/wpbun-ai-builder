<?php
/**
 * The list of tool calls: the last 300, newest first. A row says when, which connection, which tool, the page or
 * thing it touched, `ok` or the error's code, and the version of the history it made. Never an argument, never a
 * token. The record that matters to the owner is the version history itself, where every change can be undone.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The MCP audit log.
 */
final class WPBun_AI_Builder_Mcp_Log {

	const OPTION = WPBun_AI_Builder_Options::MCP_LOG;

	const SIZE = 300;

	/**
	 * Every row, newest first.
	 *
	 * @return array[]
	 */
	public static function all(): array {
		$rows = get_option( self::OPTION, array() );

		return is_array( $rows ) ? array_values( $rows ) : array();
	}

	/**
	 * Add a row for the connection that is signed in.
	 *
	 * @param string $tool    The tool.
	 * @param string $thing   The page or thing it touched, in a few words.
	 * @param string $result  `ok` or an error code.
	 * @param string $version The version it made, or ''.
	 */
	public static function add( string $tool, string $thing, string $result, string $version ): void {
		$connection = WPBun_AI_Builder_Mcp_Memory::now()->connection;
		$rows       = self::all();
		array_unshift(
			$rows,
			array(
				'at'         => time(),
				'connection' => (string) ( $connection['id'] ?? '' ),
				'name'       => (string) ( $connection['name'] ?? '' ),
				'tool'       => substr( $tool, 0, 40 ),
				'thing'      => substr( $thing, 0, 120 ),
				'result'     => substr( (string) $result, 0, 40 ),
				'version'    => substr( $version, 0, 40 ),
			)
		);
		update_option( self::OPTION, array_slice( $rows, 0, self::SIZE ), false );
	}

	/**
	 * The newest rows of one connection.
	 *
	 * @param string $connection Its id; '' for all.
	 * @param int    $most       How many.
	 * @return array[]
	 */
	public static function of( string $connection, int $most = 20 ): array {
		$out = array();
		foreach ( self::all() as $row ) {
			if ( '' === $connection || $connection === ( $row['connection'] ?? '' ) ) {
				$out[] = $row;
			}
			if ( count( $out ) >= $most ) {
				break;
			}
		}

		return $out;
	}
}
