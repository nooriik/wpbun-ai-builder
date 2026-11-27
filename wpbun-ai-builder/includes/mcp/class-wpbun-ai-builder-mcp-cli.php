<?php
/**
 * WP-CLI for "Connect Claude": what the card of the Settings screen does, from the command line.
 *
 *   wp wpbun-ai-builder mcp status
 *   wp wpbun-ai-builder mcp on | off
 *   wp wpbun-ai-builder mcp connections
 *   wp wpbun-ai-builder mcp revoke <id>
 *   wp wpbun-ai-builder mcp token [--scopes=edit,build] --user=1
 *   wp wpbun-ai-builder mcp log [<id>]
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The mcp command.
 */
final class WPBun_AI_Builder_Mcp_Cli {

	/**
	 * Run an action.
	 *
	 * @param array $args  Positional arguments.
	 * @param array $flags Flags.
	 */
	public static function run( array $args, array $flags ): void {
		$action = (string) ( $args[0] ?? 'status' );
		if ( 'on' === $action || 'off' === $action ) {
			WPBun_AI_Builder_Settings::save( array( 'mcp_enabled' => 'on' === $action ) );
			WP_CLI::success( 'on' === $action ? 'Claude can connect at ' . WPBun_AI_Builder_Mcp::url() : 'Connecting Claude is switched off.' );
		} elseif ( 'connections' === $action ) {
			foreach ( WPBun_AI_Builder_Mcp_Card::connections() as $row ) {
				WP_CLI::line( $row['id'] . '  ' . $row['name'] . '  by ' . $row['by'] . '  can ' . $row['can'] . '  ' . $row['used'] );
			}
		} elseif ( 'revoke' === $action ) {
			if ( ! WPBun_AI_Builder_Mcp_Connections::end( (string) ( $args[1] ?? '' ) ) ) {
				WP_CLI::error( 'There is no connection with that id. `wp wpbun-ai-builder mcp connections` lists them.' );
			}
			WP_CLI::success( 'Disconnected. Its tokens no longer work.' );
		} elseif ( 'token' === $action ) {
			self::token( $flags );
		} elseif ( 'log' === $action ) {
			foreach ( WPBun_AI_Builder_Mcp_Log::of( (string) ( $args[1] ?? '' ), 50 ) as $row ) {
				WP_CLI::line( gmdate( 'Y-m-d H:i:s', (int) $row['at'] ) . '  ' . $row['connection'] . '  ' . $row['tool'] . '  ' . $row['thing'] . '  ' . $row['result'] . '  ' . $row['version'] );
			}
		} elseif ( 'status' === $action ) {
			WP_CLI::line( 'Connecting Claude: ' . ( WPBun_AI_Builder_Mcp::enabled() ? 'on' : 'off' ) );
			WP_CLI::line( 'Address: ' . WPBun_AI_Builder_Mcp::url() );
			WP_CLI::line( 'Connections: ' . count( WPBun_AI_Builder_Mcp_Connections::all() ) );
			WP_CLI::line( 'Tool calls in the log: ' . count( WPBun_AI_Builder_Mcp_Log::all() ) );
		} else {
			WP_CLI::error( 'Usage: wp wpbun-ai-builder mcp status|on|off|connections|revoke <id>|token [--scopes=edit,build] --user=<id>|log [<id>]' );
		}
	}

	/**
	 * Make the site token and print it once.
	 *
	 * @param array $flags Flags.
	 */
	private static function token( array $flags ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			WP_CLI::error( 'Name an administrator to act as, for example --user=1. The token works as that user.' );
		}
		$scopes = array_filter( array_map( 'trim', explode( ',', (string) ( $flags['scopes'] ?? 'edit,build' ) ) ), 'strlen' );
		$token  = WPBun_AI_Builder_Mcp_Connections::site_token( $scopes, get_current_user_id() );
		if ( '' === $token ) {
			WP_CLI::error( 'This site has its most connections. Revoke one first.' );
		}
		WP_CLI::line( $token );
		WP_CLI::success( 'This is the site token. It is shown once and replaces the one before.' );
	}
}
