<?php
/**
 * WP-CLI: the same instruction handler from the command line. On a WPBun server this is how WPBun can reach the
 * plugin without any HTTP request at all (it already runs WP-CLI as the site's own user).
 *
 * Every command needs a WordPress user, because instructions check that user's capabilities:
 *
 *   wp wpbun-ai-builder status --user=1
 *   wp wpbun-ai-builder sample <design> --user=1
 *   wp wpbun-ai-builder run request.json --user=1
 *   wp wpbun-ai-builder mcp status|on|off|connections|revoke <id>|token [--scopes=edit,build] --user=1|log
 *
 * More commands come on the action `wpbun_ai_builder_cli` (a WPBun account adds connect and disconnect, the template
 * repository adds template).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runs WPBun AI Builder instructions.
 */
final class WPBun_AI_Builder_Cli {

	/**
	 * Shows what this site has: versions, theme, designs and recent changes.
	 *
	 * @when after_wp_load
	 */
	public function status() {
		WP_CLI::line( (string) wp_json_encode( WPBun_AI_Builder_Rest::status_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Runs a request of the instruction protocol from a JSON file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : A JSON file: {"protocol": 1, "id": "...", "instructions": [...]}.
	 *
	 * @when after_wp_load
	 *
	 * @param array $args Positional arguments.
	 */
	public function run( $args ) {
		$this->need_user();
		$raw  = is_readable( $args[0] ) ? file_get_contents( $args[0] ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file named on the command line.
		$data = false === $raw ? null : json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			WP_CLI::error( 'The file could not be read as JSON.' );
		}
		$this->answer( WPBun_AI_Builder_Handler::handle( $data ) );
	}

	/**
	 * Applies a design and builds its sample pages.
	 *
	 * ## OPTIONS
	 *
	 * <design>
	 * : The design's slug (`wp wpbun-ai-builder template list` names the installed ones).
	 *
	 * [--publish]
	 * : Publish the pages and set the home page. Without it the pages are drafts.
	 *
	 * [--activate-theme]
	 * : Switch to the Hello WPBun theme first when another theme is active.
	 *
	 * [--dry-run]
	 * : Check everything and change nothing.
	 *
	 * @when after_wp_load
	 *
	 * @param array $args  Positional arguments.
	 * @param array $flags Flags.
	 */
	public function sample( $args, $flags ) {
		$this->need_user();
		$design = WPBun_AI_Builder_Designs::get( $args[0] );
		if ( null === $design ) {
			WP_CLI::error( 'There is no design ' . $args[0] . '. Designs here: ' . implode( ', ', array_keys( WPBun_AI_Builder_Designs::all() ) ) . '.' );
		}
		$instructions = $design->sample_instructions( isset( $flags['publish'] ) ? 'publish' : 'draft' );
		if ( isset( $flags['activate-theme'] ) ) {
			$instructions[0]['activate_theme'] = true;
		}
		$this->answer(
			WPBun_AI_Builder_Handler::handle(
				array(
					'protocol'     => WPBun_AI_Builder_Instructions::PROTOCOL,
					'id'           => 'cli-' . bin2hex( random_bytes( 8 ) ),
					'dry_run'      => isset( $flags['dry-run'] ),
					'instructions' => $instructions,
				)
			)
		);
	}

	/**
	 * Connect Claude (the MCP server): status, on, off, connections, revoke, token, log.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : status, on, off, connections, revoke, token or log.
	 *
	 * [<id>]
	 * : The connection (revoke, log).
	 *
	 * [--scopes=<scopes>]
	 * : What a new site token may do, with commas: edit, build, settings, publish. Default: edit,build.
	 *
	 * @when after_wp_load
	 *
	 * @param array $args  Positional arguments.
	 * @param array $flags Flags.
	 */
	public function mcp( $args, $flags ) {
		WPBun_AI_Builder_Mcp_Cli::run( (array) $args, (array) $flags );
	}

	/**
	 * Stop when no WordPress user was named.
	 */
	private function need_user(): void {
		if ( ! is_user_logged_in() ) {
			WP_CLI::error( 'Name the WordPress user to act as, for example --user=1. Instructions check that user\'s permissions.' );
		}
	}

	/**
	 * Print an answer; a failed one ends with an error.
	 *
	 * @param array $answer The handler's answer.
	 */
	private function answer( array $answer ): void {
		WP_CLI::line( (string) wp_json_encode( $answer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		if ( ! $answer['ok'] ) {
			WP_CLI::error( 'Not everything was done. The answer above says which instruction stopped and why.' );
		}
		WP_CLI::success( 'Done.' );
	}
}
