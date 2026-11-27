<?php
/**
 * batch: several writing tool calls in one request, as one step of the history. The calls run in order; when one
 * is refused, the ones before it are taken back and nothing is changed. Every version the calls make is marked
 * with the batch's id, and undo_change given any of them takes the whole batch back (WPBun_AI_Builder_Mcp_Tools_Content).
 *
 * A long batch stops when the time of one request is used up, between two calls: the answer says how many ran and
 * gives the rest under `left`, to send again as a batch of its own (with `done`, the progress so far).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Several calls as one change.
 */
final class WPBun_AI_Builder_Mcp_Batch {

	/**
	 * The most calls in one batch.
	 */
	const MOST = 20;

	/**
	 * Seconds a batch may run before it stops between two calls.
	 */
	const SECONDS = 20;

	/**
	 * Tools a batch does not run: itself, undo, the ones the owner is asked about first, and the ones that fetch
	 * from the network or start the whole site.
	 */
	const NOT = array( 'batch', 'undo_change', 'publish_site', 'install_addon', 'set_addon', 'start_site', 'import_image', 'upload_image', 'read_website' );

	/**
	 * Run a batch.
	 *
	 * @param array $in `calls` (each `tool`, `arguments`), `dry_run`.
	 * @return array|WP_Error
	 */
	public static function run( array $in ) {
		$calls = array_values( (array) $in['calls'] );
		$why   = self::refused( $calls );
		if ( '' !== $why ) {
			return new WP_Error( 'wpbun_bad_batch', $why . ' Nothing was changed.' );
		}
		$dry     = true === ( $in['dry_run'] ?? false );
		$started = microtime( true );
		$done    = array();
		foreach ( $calls as $n => $call ) {
			if ( $n > 0 && ! $dry && ( microtime( true ) - $started > self::SECONDS || self::over_limit() ) ) {
				break;
			}
			$tool = WPBun_AI_Builder_Mcp_Tools::get( (string) $call['tool'] );
			$args = (array) ( $call['arguments'] ?? array() ) + ( $dry ? array( 'dry_run' => true ) : array() );
			$out  = self::one( $tool, $args );
			if ( is_wp_error( $out ) ) {
				$back = $dry ? 0 : self::take_back( $done );

				return new WP_Error( 'wpbun_batch_refused', sprintf( 'Call %1$d (%2$s) was refused: %3$s%4$s Nothing was changed.', $n + 1, $call['tool'], rtrim( (string) preg_replace( '/ Nothing was changed\.$/', '', $out->get_error_message() ) ), $back > 0 ? ' The ' . $back . ' change(s) before it were taken back.' : '' ) );
			}
			$done[] = array( 'tool' => (string) $call['tool'] ) + $out;
		}

		return self::answer( $done, array_slice( $calls, count( $done ) ), $dry, (int) ( $in['done'] ?? 0 ) );
	}

	/**
	 * Why a list of calls is refused, before any runs; '' when it may run.
	 *
	 * @param array[] $calls The calls.
	 */
	private static function refused( array $calls ): string {
		$scopes = (array) ( WPBun_AI_Builder_Mcp_Memory::now()->connection['scopes'] ?? array() );
		foreach ( $calls as $n => $call ) {
			$name = (string) ( $call['tool'] ?? '' );
			$tool = WPBun_AI_Builder_Mcp_Tools::get( $name );
			$at   = 'Call ' . ( $n + 1 ) . ' (' . substr( (string) preg_replace( '/[^a-z_]/', '?', $name ), 0, 40 ) . ')';
			if ( null === $tool || 'read' === $tool['kind'] || in_array( $name, self::NOT, true ) || ( isset( $tool['when'] ) && ! call_user_func( $tool['when'] ) ) ) {
				return $at . ': a batch runs the tools that change the site, but not ' . implode( ', ', self::NOT ) . ', nor the tools that only read.';
			}
			if ( ! in_array( $tool['scope'], $scopes, true ) ) {
				return $at . ': this connection may not use it.';
			}
			$why = WPBun_AI_Builder_Mcp_Schema::problem( WPBun_AI_Builder_Mcp_Tools::input( $tool ), (array) ( $call['arguments'] ?? array() ) );
			if ( null !== $why ) {
				return $at . ': ' . $why;
			}
		}

		return '';
	}

	/**
	 * One call: its answer, or a WP_Error.
	 *
	 * @param array $tool The tool's row.
	 * @param array $args Its arguments.
	 * @return array|WP_Error
	 */
	private static function one( array $tool, array $args ) {
		try {
			$out = call_user_func( $tool['run'], $args );
		} catch ( Throwable $e ) {
			error_log( 'WPBun AI Builder: MCP batch call stopped: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			$out = new WP_Error( 'wpbun_step_failed', 'This tool stopped with an error on the site. The PHP error log of the site says why.' );
		}

		return is_array( $out ) || is_wp_error( $out ) ? $out : new WP_Error( 'wpbun_step_failed', 'The tool gave no answer.' );
	}

	/**
	 * Whether this connection used up its changes for the hour (each call of a batch counts as one).
	 */
	private static function over_limit(): bool {
		return WPBun_AI_Builder_Mcp_Limits::write( (string) ( WPBun_AI_Builder_Mcp_Memory::now()->connection['id'] ?? '' ) ) > 0;
	}

	/**
	 * Take back the versions the calls so far made, newest first.
	 *
	 * @param array[] $done The answers so far.
	 * @return int How many were taken back.
	 */
	private static function take_back( array $done ): int {
		$back = 0;
		foreach ( array_reverse( $done ) as $answer ) {
			if ( is_string( $answer['version'] ?? null ) && '' !== $answer['version'] ) {
				$undo  = WPBun_AI_Builder_Mcp_Tools_Content::undo_one( (string) $answer['version'] );
				$back += is_wp_error( $undo ) ? 0 : 1;
			}
		}

		return $back;
	}

	/**
	 * What a batch answers: the calls that ran, the versions marked as one batch, and what is left.
	 *
	 * @param array[] $done  The answers of the calls that ran.
	 * @param array[] $left  The calls that did not run.
	 * @param bool    $dry   Whether it was a dry run.
	 * @param int     $prior How many calls of the same job ran in earlier batches.
	 */
	private static function answer( array $done, array $left, bool $dry, int $prior ): array {
		$batch    = 'b' . bin2hex( random_bytes( 6 ) );
		$versions = array();
		$changed  = array();
		$warnings = array();
		$results  = array();
		foreach ( $done as $answer ) {
			if ( is_string( $answer['version'] ?? null ) && '' !== $answer['version'] ) {
				$versions[] = $answer['version'];
			}
			$changed  = array_merge( $changed, array_values( array_map( 'strval', (array) ( $answer['changed'] ?? array() ) ) ) );
			$warnings = array_merge( $warnings, array_values( array_map( 'strval', (array) ( $answer['warnings'] ?? array() ) ) ) );
			$results[] = array_diff_key( $answer, array_flip( array( 'history', 'note' ) ) );
		}
		foreach ( $versions as $version ) {
			$found = WPBun_AI_Builder_Edit_History::find( $version );
			if ( is_array( $found ) ) {
				WPBun_AI_Builder_History_Store::update( $found, array( 'batch' => $batch ) );
			}
		}
		if ( array() !== $left ) {
			$warnings[] = 'The time for one call was used up after ' . count( $done ) . ' of the calls. Send the ones under "left" as another batch, with "done": ' . ( $prior + count( $done ) ) . '.';
		}
		WPBun_AI_Builder_Mcp_Run::touched( 'batch', (string) end( $versions ) );

		return array(
			'ok'       => true,
			'dry_run'  => $dry,
			'changed'  => $changed,
			'version'  => array() === $versions ? null : (string) end( $versions ),
			'warnings' => $warnings,
			'batch'    => array() === $versions ? null : $batch,
			'versions' => $versions,
			'results'  => $results,
			'done'     => $prior + count( $done ),
			'left'     => $left,
			'history'  => WPBun_AI_Builder_Mcp_Run::reach(),
		);
	}
}
