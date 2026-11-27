<?php
/**
 * The two phases of the plugin tests (tests/run.php):
 *
 *   free   the free plugin alone: WPBUN_TEST_PLUGINS=free, so only its classmap is known (lib/plugin.php) and no
 *          file of WPBun AI Builder Pro is loaded. Every group that is not Pro's runs here.
 *   pro    the free plugin and Pro together: both classmaps. The groups of wpbun_test_pro_groups() run here.
 *
 * Each check runs in one phase only, so the two phases together run every check once. A file run on its own
 * (`php tests/settings.php`) has no phase: it runs all its groups with both plugins known.
 *
 *   php tests/run.php           both phases, one after the other, and the sum
 *   php tests/run.php --free    the free phase only
 *   php tests/run.php --pro     the Pro phase only
 *
 * Plain PHP 7.4, no WordPress.
 */

if ( ! function_exists( 'wpbun_test_phase' ) ) {

	/**
	 * The groups that test WPBun AI Builder Pro (the template repository, the add-ons, the WPBun account, the signed
	 * routes, Pro's updater): exact group names, of tests/run.php and of the files it runs.
	 *
	 * @return string[]
	 */
	function wpbun_test_pro_groups(): array {
		// This repository holds the free plugin only: no group is Pro's.
		return array();
	}

	/** The phase this process runs: '' (none, a file on its own), `free` or `pro`. */
	function wpbun_test_phase(): string {
		$phase = (string) getenv( 'WPBUN_TEST_PHASE' );

		return in_array( $phase, array( 'free', 'pro' ), true ) ? $phase : '';
	}

	/**
	 * Whether a group runs in this process's phase.
	 *
	 * @param string $name The group's name.
	 */
	function wpbun_test_runs_group( string $name ): bool {
		$phase = wpbun_test_phase();
		// A file that is Pro's as a whole (tests/run.php's subsuite() sets this) runs all its groups.
		if ( '' === $phase || '1' === getenv( 'WPBUN_TEST_WHOLE' ) ) {
			return true;
		}

		return ( 'pro' === $phase ) === in_array( $name, wpbun_test_pro_groups(), true );
	}

	/**
	 * Run a test file in both phases (or the one asked for with --free or --pro), each a process of its own, show
	 * what each prints and add up. The last line is the sum: "<n> passed, <n> failed".
	 *
	 * @param string   $script The test file (tests/run.php).
	 * @param string[] $args   Its arguments: --free, --pro, and a group filter.
	 * @return int The exit code.
	 */
	function wpbun_test_phases( string $script, array $args ): int {
		$phases = array( 'free', 'pro' );
		// Without Pro's folder (the public repository of the free plugin) only the free phase runs.
		if ( ! is_dir( dirname( __DIR__, 2 ) . '/wpbun-ai-builder-pro' ) ) {
			$phases = array( 'free' );
		} elseif ( in_array( '--free', $args, true ) ) {
			$phases = array( 'free' );
		} elseif ( in_array( '--pro', $args, true ) ) {
			$phases = array( 'pro' );
		}
		$rest   = array_values( array_diff( $args, array( '--free', '--pro' ) ) );
		$total  = array(
			'passed'  => 0,
			'failed'  => 0,
			'skipped' => 0,
		);
		$lines  = array();
		$groups = array();
		foreach ( $phases as $phase ) {
			echo "\n" . str_repeat( '=', 60 ) . "\nphase: " . ( 'free' === $phase ? 'the free plugin alone (WPBUN_TEST_PLUGINS=free)' : 'the free plugin and WPBun AI Builder Pro' ) . "\n" . str_repeat( '=', 60 ) . "\n";
			$env    = array_merge(
				getenv(),
				array(
					'WPBUN_TEST_PHASE'   => $phase,
					'WPBUN_TEST_PLUGINS' => $phase,
				)
			);
			$handle = proc_open( array_merge( array( PHP_BINARY, $script ), $rest ), array( 1 => array( 'pipe', 'w' ) ), $pipes, null, $env );
			$found  = false;
			$seen   = array();
			while ( is_resource( $handle ) && false !== ( $line = fgets( $pipes[1] ) ) ) {
				echo $line;
				$line = rtrim( $line, "\n" );
				if ( 1 === preg_match( '/^(\d+) passed, (\d+) failed(?:, (\d+) groups not run)?$/', $line, $sum ) ) {
					$found              = true;
					$total['passed']   += (int) $sum[1];
					$total['failed']   += (int) $sum[2];
					$total['skipped']  += (int) ( $sum[3] ?? 0 );
					$lines[]            = $phase . ': ' . $line;
				} elseif ( '' !== $line && ' ' !== $line[0] && 0 !== strpos( $line, '---' ) && 0 !== strpos( $line, 'Failed:' ) ) {
					$seen[] = $line;
				}
			}
			$code = is_resource( $handle ) ? proc_close( $handle ) : 1;
			if ( ! $found ) {
				++$total['failed'];
				$lines[] = $phase . ': stopped before its summary (exit code ' . $code . ')';
			}
			$groups[ $phase ] = $seen;
		}
		// Every group named as Pro's still exists: it ran in the Pro phase (a whole run only).
		if ( in_array( 'pro', $phases, true ) && array() === $rest ) {
			$missing = array_values( array_diff( wpbun_test_pro_groups(), $groups['pro'] ) );
			echo "\nphases\n";
			if ( array() === $missing ) {
				++$total['passed'];
				echo '  ok    every group listed as Pro\'s ran in the Pro phase (' . count( wpbun_test_pro_groups() ) . " groups)\n";
			} else {
				++$total['failed'];
				echo "  FAIL  every group listed as Pro's ran in the Pro phase\n        not run: " . implode( '; ', $missing ) . "\n";
			}
		}
		echo "\n" . str_repeat( '=', 60 ) . "\n" . implode( "\n", $lines ) . "\n";
		echo $total['passed'] . ' passed, ' . $total['failed'] . ' failed' . ( $total['skipped'] > 0 ? ', ' . $total['skipped'] . ' groups not run' : '' ) . "\n";

		return 0 === $total['failed'] ? 0 : 1;
	}
}
