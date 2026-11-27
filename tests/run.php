<?php
/**
 * The WordPress builder's own tests. Plain PHP: no Composer, no WordPress, no network.
 *
 *   php tests/run.php            run everything
 *   php tests/run.php patterns   run the groups whose name holds "patterns"
 *
 * What is checked here is what can be checked without a WordPress install: syntax, JSON, the shape of block
 * markup, the converter, the instruction check, signatures and the colour sums. What only a real WordPress can
 * show (does the editor accept the blocks, do the styles apply) is listed in wordpress/README.md.
 *
 * The few WordPress functions the plugin's pure classes call are stand-ins from stubs.php, marked as test stubs.
 *
 * Two phases (tests/lib/phases.php): first the free plugin alone (no file of WPBun AI Builder Pro is loaded), then
 * the free plugin with Pro, for the groups that test Pro. Each check runs in one phase; the last line is the sum.
 *
 *   php tests/run.php --free     the free plugin alone only
 *   php tests/run.php --pro      the Pro phase only
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

error_reporting( E_ALL );
ini_set( 'display_errors', '1' );
set_error_handler(
	static function ( int $level, string $message, string $file, int $line ): bool {
		throw new ErrorException( $message, 0, $level, $file, $line );
	}
);

// Without a phase this run starts both, each a process of its own, and adds them up.
require_once __DIR__ . '/lib/phases.php';
if ( '' === wpbun_test_phase() ) {
	exit( wpbun_test_phases( __FILE__, array_slice( $argv, 1 ) ) );
}

$wordpress = dirname( __DIR__ );
$repo      = dirname( $wordpress );
$plugin    = $wordpress . '/wpbun-ai-builder';
$theme     = $wordpress . '/hello-wpbun';

require __DIR__ . '/stubs.php';
wpbun_plugin_shared();
foreach ( array( 'colour', 'brand-palette', 'blocks', 'content', 'look', 'instructions', 'signature', 'pattern', 'design', 'designs', 'design-sources', 'global-styles', 'menu' ) as $pure ) {
	// The signed routes (signature) are Pro's: loaded in the Pro phase only.
	if ( wpbun_test_with_pro() || ! wpbun_plugin_is_pro( $pure ) ) {
		require wpbun_plugin_class_file( $pure );
	}
}
require __DIR__ . '/lib/core-blocks.php';
require __DIR__ . '/lib/sections.php';
require __DIR__ . '/lib/designs.php';

// The plugin ships no designs. Every design of the template repository (resources/wp-templates/) is packaged,
// served by a local package server and installed through the plugin's own download path, as a site gets it.
$installed = wpbun_test_designs();
$designs   = wpbun_test_repository();
WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );

// ---------------------------------------------------------------------- a very small test runner

$only    = $argv[1] ?? '';
$passed  = 0;
$failed  = array();
$group   = '';
$skipped = 0;

function group( string $name, callable $tests ): void {
	global $only, $group, $skipped;
	if ( ! wpbun_test_runs_group( $name ) ) {
		return; // The other phase runs it (tests/lib/phases.php).
	}
	if ( $only !== '' && strpos( $name, $only ) === false ) {
		++$skipped;

		return;
	}
	$group = $name;
	echo "\n$name\n";
	$tests();
}

/**
 * A test file that runs as a process of its own (it needs the WordPress in memory, lib/fake-wordpress.php, which
 * cannot share a process with the stubs used here), as one group of this run: each of its checks counts here, and
 * one more says it ran to its end. $least is the fewest checks it runs in each phase; 0: it has nothing in that
 * phase and is not run there. A file with nothing in the free phase is Pro's as a whole: all its groups run.
 *
 * @param string $name  The group's name.
 * @param string $file  The file, in tests/.
 * @param array  $least `free` => count, `pro` => count.
 */
function subsuite( string $name, string $file, array $least ): void {
	global $only, $passed, $failed, $group, $skipped;
	$min = (int) ( $least[ wpbun_test_phase() ] ?? 0 );
	if ( 0 === $min ) {
		return;
	}
	if ( $only !== '' && strpos( $name, $only ) === false ) {
		++$skipped;

		return;
	}
	$group  = $name;
	$output = array();
	$code   = 1;
	$whole  = 0 === (int) ( $least['free'] ?? 0 ) ? 'WPBUN_TEST_WHOLE=1 ' : '';
	echo "\n$name\n";
	exec( $whole . escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/' . $file ) . ' 2>&1', $output, $code );
	$seen = 0;
	foreach ( $output as $line ) {
		if ( preg_match( '/^  (ok|FAIL)  +(.+)$/', $line, $found ) === 1 ) {
			++$seen;
			if ( $found[1] === 'ok' ) {
				++$passed;
			} else {
				$failed[] = "$group: " . $found[2];
			}
		}
		echo $line === '' || strpos( $line, '---' ) === 0 || preg_match( '/^\d+ passed, \d+ failed/', $line ) === 1 ? '' : $line . "\n";
	}
	check(
		$file . ' ran to its end (' . $seen . ' checks)',
		static function () use ( $file, $min, $code, $seen, $output ): void {
			truthy( $seen >= $min, $file . ' ran only ' . $seen . ' checks: ' . implode( ' | ', array_slice( $output, -3 ) ) );
			truthy( $code === 0 || $code === 1, $file . ' ended with code ' . $code );
			truthy( preg_match( '/^\d+ passed, \d+ failed/m', implode( "\n", $output ) ) === 1, $file . ' did not print its summary: it stopped half way' );
		}
	);
}

/**
 * A check that reads a folder this repository does not hold (the Hello WPBun theme, the WPBun app): it runs when the
 * folder is there and is named as skipped when not. Skipped checks are not counted.
 *
 * @param string   $path The file or folder the check reads.
 * @param string   $what The check.
 * @param callable $test The check itself.
 */
function check_with( string $path, string $what, callable $test ): void {
	if ( ! file_exists( $path ) ) {
		echo "  skip  $what (needs " . basename( $path ) . ", not in this repository)\n";

		return;
	}
	check( $what, $test );
}

function check( string $what, callable $test ): void {
	global $passed, $failed, $group;
	try {
		$test();
		++$passed;
		echo "  ok    $what\n";
	} catch ( Throwable $e ) {
		$failed[] = "$group: $what";
		echo "  FAIL  $what\n        " . str_replace( "\n", "\n        ", $e->getMessage() ) . "\n";
	}
}

function same( $expected, $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( ( $what === '' ? '' : $what . ': ' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

function truthy( $value, string $what ): void {
	if ( ! $value ) {
		throw new RuntimeException( $what );
	}
}

/** Every file under a folder whose name matches a pattern. */
function files_in( string $dir, string $pattern ): array {
	$out  = array();
	$walk = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $walk as $file ) {
		if ( $file->isFile() && preg_match( $pattern, $file->getFilename() ) === 1 ) {
			$out[] = $file->getPathname();
		}
	}
	sort( $out );

	return $out;
}

function read_json( string $file ): array {
	$data = json_decode( (string) file_get_contents( $file ), true );
	if ( ! is_array( $data ) ) {
		throw new RuntimeException( basename( $file ) . ' is not valid JSON: ' . json_last_error_msg() );
	}

	return $data;
}

$short = static function ( string $path ) use ( $repo ): string {
	return ltrim( str_replace( $repo, '', $path ), '/' );
};

$volt   = WPBun_AI_Builder_Designs::get( 'local-service-volt' );
$photos = $volt === null ? null : WPBun_AI_Builder_Designs::bundled_photos( $volt );

/**
 * Three checks of the PHP files of a plugin or the theme: no syntax newer than PHP 7.4, the guard against running
 * outside WordPress, and no eval, code from elsewhere, outgoing request, direct database or shell use. The free
 * phase checks the free plugin and the theme, the Pro phase checks WPBun AI Builder Pro.
 *
 * @param string[] $scan  The PHP files.
 * @param callable $short A file's path from the repository.
 */
function wpbun_files_checks( array $scan, callable $short ): void {
	check(
		'theme and plugin use no syntax newer than PHP 7.4',
		static function () use ( $scan, $short ): void {
			// Tokens that only exist from PHP 8.0 on, and functions added after 7.4.
			$tokens    = array( 'T_MATCH', 'T_NULLSAFE_OBJECT_OPERATOR', 'T_ATTRIBUTE', 'T_ENUM', 'T_READONLY', 'T_NAME_QUALIFIED' );
			$functions = array( 'str_contains', 'str_starts_with', 'str_ends_with', 'array_is_list', 'get_debug_type', 'array_key_first_value', 'json_validate', 'array_find', 'array_any', 'array_all' );
			$ids       = array();
			foreach ( $tokens as $name ) {
				if ( defined( $name ) && $name !== 'T_NAME_QUALIFIED' ) {
					$ids[ constant( $name ) ] = $name;
				}
			}
			foreach ( $scan as $file ) {
				$all   = token_get_all( (string) file_get_contents( $file ) );
				$count = count( $all );
				foreach ( $all as $i => $token ) {
					if ( ! is_array( $token ) ) {
						continue;
					}
					truthy( ! isset( $ids[ $token[0] ] ), $short( $file ) . ':' . $token[2] . ' uses ' . ( $ids[ $token[0] ] ?? '' ) );
					if ( $token[0] === T_STRING && in_array( strtolower( $token[1] ), $functions, true ) ) {
						truthy( false, $short( $file ) . ':' . $token[2] . ' calls ' . $token[1] . '(), which PHP 7.4 does not have' );
					}
					// `mixed`, `never` and union types in a declaration; `static` return type.
					if ( $token[0] === T_STRING && in_array( strtolower( $token[1] ), array( 'mixed', 'never' ), true ) ) {
						$next = $all[ $i + 1 ] ?? null;
						truthy( ! ( is_array( $next ) && $next[0] === T_WHITESPACE && is_array( $all[ $i + 2 ] ?? null ) && $all[ $i + 2 ][0] === T_VARIABLE ), $short( $file ) . ':' . $token[2] . ' uses the type ' . $token[1] );
					}
				}
				truthy( $count > 0, $short( $file ) . ' is empty' );
				// Constructor promotion and trailing commas in parameter lists are PHP 8.0.
				$code = (string) file_get_contents( $file );
				truthy( preg_match( '/function\s+__construct\s*\([^)]*\b(public|private|protected)\s/', $code ) !== 1, $short( $file ) . ' uses constructor promotion' );
				truthy( preg_match( '/function\s*[A-Za-z0-9_]*\s*\([^()]*,\s*\)\s*(:|\{|use)/', $code ) !== 1, $short( $file ) . ' has a trailing comma in a parameter list' );
			}
		}
	);

	check(
		'every plugin and theme PHP file refuses to run outside WordPress',
		static function () use ( $scan, $short ): void {
			foreach ( $scan as $file ) {
				$code  = (string) file_get_contents( $file );
				$guard = basename( $file ) === 'uninstall.php' ? "defined( 'WP_UNINSTALL_PLUGIN' ) || exit;" : "defined( 'ABSPATH' ) || exit;";
				truthy( strpos( $code, $guard ) !== false, $short( $file ) . ' has no `' . $guard . '`' );
			}
		}
	);

	check(
		'no eval, no code from elsewhere, no outgoing requests, no direct database or shell use',
		static function () use ( $scan, $short ): void {
			$banned = array(
				'/\beval\s*\(/'                                => 'eval()',
				'/\bcreate_function\s*\(/'                     => 'create_function()',
				'/\bassert\s*\(/'                              => 'assert()',
				'/\b(shell_exec|exec|system|passthru|proc_open|popen)\s*\(/' => 'a shell call',
				'/\b(wp_remote_(get|post|request|head)|wp_safe_remote_\w+|curl_init|fsockopen|download_url|media_sideload_image)\s*\(/' => 'an outgoing request',
				'/\b(include|require)(_once)?\s*\(?\s*[\'"]https?:/' => 'a remote include',
				'/\$wpdb\b/'                                   => 'a direct database query',
				'/\bunserialize\s*\(/'                         => 'unserialize()',
				'/\bextract\s*\(/'                             => 'extract()',
				'/`[^`\n]*\$[^`\n]*`/'                         => 'backticks',
			);
			foreach ( $scan as $file ) {
				// Comments may name these things; code may not use them.
				$code = '';
				foreach ( token_get_all( (string) file_get_contents( $file ) ) as $token ) {
					$code .= is_array( $token ) ? ( in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ? '' : $token[1] ) : $token;
				}
				foreach ( $banned as $pattern => $name ) {
					// One file may call out, to WPBun only: the signed client of "Edit with AI" (round four).
					// And one may read and download, from WPBun only: the HTTP seam (support/http), one GET, which the
					// template catalogue of the setup wizard (round 5) and the template installer (detail, manifest, zip)
					// both ask. Neither of the two makes a request of its own any more.
					if ( 'an outgoing request' === $name && 'class-wpbun-ai-builder-http.php' === basename( $file ) ) {
						truthy( substr_count( $code, 'wp_remote_get(' ) === 1 && preg_match( '/\b(wp_remote_(post|request|head)|wp_safe_remote_\w+|curl_init|fsockopen|download_url|media_sideload_image)\s*\(/', $code ) !== 1, $short( $file ) . ' may make one GET to WPBun and nothing else' );
						continue;
					}
					if ( 'an outgoing request' === $name && 'class-wpbun-ai-builder-wpbun-client.php' === basename( $file ) ) {
						truthy( substr_count( $code, 'wp_remote_post(' ) === 1 && preg_match( '/\b(wp_remote_(get|request|head)|wp_safe_remote_\w+|curl_init|fsockopen|download_url|media_sideload_image)\s*\(/', $code ) !== 1, $short( $file ) . ' may make one signed call to WPBun and nothing else' );
						continue;
					}
					// And one may fetch from the website the owner asked to copy (round 11, the clone in the owner's own
					// browser and site): one GET, never followed on its own, and only after the address passed the guard
					// (public addresses only, every redirect checked again).
					if ( 'an outgoing request' === $name && 'class-wpbun-ai-builder-clone-fetch.php' === basename( $file ) ) {
						truthy( substr_count( $code, 'wp_remote_get(' ) === 1 && preg_match( '/\b(wp_remote_(post|request|head)|wp_safe_remote_\w+|curl_init|fsockopen|download_url|media_sideload_image)\s*\(/', $code ) !== 1, $short( $file ) . ' may make one GET and nothing else' );
						truthy( false !== strpos( $code, 'WPBun_AI_Builder_Clone_Guard::check(' ) && false !== strpos( $code, "'redirection'" ), $short( $file ) . ' checks every address with the guard and follows no redirect on its own' );
						continue;
					}
					truthy( preg_match( $pattern, $code ) !== 1, $short( $file ) . ' uses ' . $name );
				}
			}
		}
	);
}

// ---------------------------------------------------------------------- files

group(
	'files: syntax and safety',
	static function () use ( $wordpress, $plugin, $theme, $short ): void {
		$php = files_in( $wordpress, '/\.php$/' );

		check(
			'php -l passes for every PHP file (' . count( $php ) . ')',
			static function () use ( $php, $short ): void {
				foreach ( $php as $file ) {
					$output = array();
					$code   = 0;
					exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $file ) . ' 2>&1', $output, $code );
					truthy( $code === 0, $short( $file ) . ': ' . implode( ' ', $output ) );
				}
			}
		);

		wpbun_files_checks( array_merge( files_in( $plugin, '/\.php$/' ), is_dir( $theme ) ? files_in( $theme, '/\.php$/' ) : array() ), $short );


		check(
			'the admin screen has no form of its own any more: its actions are the AJAX ones, checked in the group "admin"',
			static function () use ( $plugin ): void {
				// Round two replaced the round-one form (admin-post, check_admin_referer) with admin-ajax actions.
				$code = wpbun_plugin_source( 'admin' );
				truthy( strpos( $code, 'admin_post_' ) === false, 'an admin-post action is back; give it a nonce and a capability check and test it here' );
				// One exception, in WPBun AI Builder Pro: "Install it" on the notice that the applied design is missing
				// (the group "files of WPBun AI Builder Pro" checks its handler).
				truthy( strpos( $code, 'WPBun_AI_Builder_Admin_Ajax::boot()' ) !== false, 'the AJAX actions are not registered' );
			}
		);

		check(
			'no file trips the repository scanner (long lines, text after a run of spaces, long base64)',
			static function () use ( $wordpress, $short ): void {
				foreach ( files_in( $wordpress, '/\.(php|json|css|js|html|txt|md)$/' ) as $file ) {
					foreach ( explode( "\n", (string) file_get_contents( $file ) ) as $n => $line ) {
						truthy( strlen( $line ) <= 2000, $short( $file ) . ':' . ( $n + 1 ) . ' is longer than 2000 characters' );
						truthy( preg_match( '/ {80,}\S/', $line ) !== 1, $short( $file ) . ':' . ( $n + 1 ) . ' has text after 80 or more spaces' );
						truthy( preg_match( '/[A-Za-z0-9+\/]{500,}/', $line ) !== 1, $short( $file ) . ':' . ( $n + 1 ) . ' holds a long base64 run' );
					}
				}
			}
		);

		check(
			'Phase 7: the small options every request reads are autoloaded, the large ones are not, and every writer agrees',
			static function () use ( $plugin ): void {
				$on    = WPBun_AI_Builder_Options::autoloaded();
				$off   = WPBun_AI_Builder_Options::not_autoloaded();
				$known = array_merge( WPBun_AI_Builder_Options::names( 'option' ), WPBun_AI_Builder_Options::names( 'types' ) );
				same( array(), array_values( array_intersect( $on, $off ) ), 'an option is on both lists' );
				same( array(), array_values( array_diff( array_merge( $on, $off ), $known ) ), 'an option on a list is not one the plugin stores' );
				foreach ( array( 'wpbun_ai_builder_design', 'wpbun_ai_builder_look', 'wpbun_ai_builder_brand', 'wpbun_ai_builder_site', 'wpbun_ai_builder_seo', 'wpbun_ai_builder_dynamic', 'wpbun_ai_builder_schema' ) as $name ) {
					truthy( in_array( $name, $on, true ), $name . ' is read on every request and is not on the autoloaded list' );
				}
				foreach ( array( 'wpbun_ai_builder_log', 'wpbun_ai_builder_turns', 'wpbun_ai_builder_brief', 'wpbun_ai_builder_ai_copy', 'wpbun_ai_builder_ai_logos', 'wpbun_ai_builder_seo_redirects', 'wpbun_ai_builder_reference', 'wpbun_ai_builder_website', 'wpbun_ai_builder_connection', 'wpbun_ai_builder_own_key', 'wpbun_ai_builder_free_site' ) as $name ) {
					truthy( in_array( $name, $off, true ), $name . ' is large or rarely read and is not on the list kept out of autoload' );
				}
				// Every writer stores an option with the flag of its list: the upgrade sets the flag once, a later
				// write must not undo it.
				$constants = ( new ReflectionClass( 'WPBun_AI_Builder_Options' ) )->getConstants();
				$files     = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $plugin . '/includes', FilesystemIterator::SKIP_DOTS ) );
				$wrong     = array();
				foreach ( $files as $file ) {
					$code = (string) file_get_contents( $file->getPathname() );
					preg_match_all( '/update_option\( WPBun_AI_Builder_Options::([A-Z_]+), [^;]*?, (true|false) \);/', $code, $found, PREG_SET_ORDER );
					foreach ( $found as $write ) {
						$name = $constants[ $write[1] ] ?? '';
						if ( ( in_array( $name, $on, true ) && 'false' === $write[2] ) || ( in_array( $name, $off, true ) && 'true' === $write[2] ) ) {
							$wrong[] = basename( $file->getPathname() ) . ': ' . $write[1];
						}
					}
				}
				same( array(), $wrong, 'a writer stores an option with the other flag' );
				// The routine changes flags through WordPress and writes one option: the number of the step.
				$code = wpbun_plugin_source( 'upgrade' );
				truthy( false !== strpos( $code, 'wp_set_option_autoload_values( $want )' ) && false === strpos( $code, 'delete_option' ) && 1 === preg_match_all( '/update_option\(/', $code ) && false !== strpos( $code, 'update_option( WPBun_AI_Builder_Options::SCHEMA, self::VERSION, true )' ), 'the upgrade writes a value other than its own number, or deletes one' );
				$boot = wpbun_plugin_source( 'bootstrap' );
				truthy( false !== strpos( $boot, 'WPBun_AI_Builder_Upgrade::run();' ) && strpos( $boot, 'WPBun_AI_Builder_Upgrade::run();' ) < strpos( $boot, "add_action( 'init'" ), 'the upgrade runs when the plugin starts, before its hooks are added' );
			}
		);
		check(
			'uninstall keeps the owner\'s data and removes only the transients and the free AI\'s two secrets',
			static function () use ( $plugin ): void {
				// Site transfer: deleting the plugin never deletes the owner's data (the switch "Remove all plugin data"
				// is gone); uninstall.php removes the transients on the list and nothing else.
				$file = (string) file_get_contents( $plugin . '/uninstall.php' );
				// The free AI's two secrets (the owner's Claude key on this site and the site's id and key at WPBun) are
				// the only options removed: no other delete_option.
				truthy( 2 === substr_count( $file, 'delete_option(' ) && false !== strpos( $file, 'delete_option( WPBun_AI_Builder_Options::OWN_KEY );' ) && false !== strpos( $file, 'delete_option( WPBun_AI_Builder_Options::FREE_SITE );' ), 'uninstall.php does not remove exactly the free key and the free registration' );
				$file = str_replace( array( 'delete_option( WPBun_AI_Builder_Options::OWN_KEY );', 'delete_option( WPBun_AI_Builder_Options::FREE_SITE );' ), '', $file );
				truthy( false !== strpos( $file, "WPBun_AI_Builder_Options::names( 'transient' )" ) && 1 !== preg_match( '/delete_option|delete_user_meta|delete_metadata|wp_delete_post|wp_trash_post|get_posts|Uninstaller|\$wpdb/', $file ), 'uninstall.php removes more than the transients' );
				// What WPBun AI Builder Pro keeps (the account, its connect state) is removed by Pro's own uninstall.php.
				truthy( false === strpos( $file, 'wpbun_ai_builder_account' ) && false === strpos( $file, 'wpbun_ai_builder_connect' ), 'the free plugin\'s uninstall.php names what Pro keeps' );
				// Round 7: the own Claude key's state (a hint only) and the logos WPBun designed in the wizard.
				// Audit 1: the AI copy switch and the record of installed templates (the design files stay, as photos do).
				// Add-ons are in WPBun AI Builder Pro; the list keeps their five options, so a site that
				// had them is still cleaned.
				same( array( 'wpbun_ai_builder_design', 'wpbun_ai_builder_brand', 'wpbun_ai_builder_look', 'wpbun_ai_builder_site', 'wpbun_ai_builder_log', 'wpbun_ai_builder_parts', 'wpbun_ai_builder_part_options', 'wpbun_ai_builder_brief', 'wpbun_ai_builder_turns', 'wpbun_ai_builder_history_pins', 'wpbun_ai_builder_connection', 'wpbun_ai_builder_ai_key', 'wpbun_ai_builder_own_key', 'wpbun_ai_builder_free_site', 'wpbun_ai_builder_ai_logos', 'wpbun_ai_builder_seo', 'wpbun_ai_builder_seo_redirects', 'wpbun_ai_builder_seo_rules', 'wpbun_ai_builder_seo_hits', 'wpbun_ai_builder_seo_404', 'wpbun_ai_builder_dynamic', 'wpbun_ai_builder_types_rules', 'wpbun_ai_builder_setup', 'wpbun_ai_builder_catalogue_url', 'wpbun_ai_builder_ai_copy', 'wpbun_ai_builder_reference', 'wpbun_ai_builder_website', 'wpbun_ai_builder_clone', 'wpbun_ai_builder_templates', 'wpbun_ai_builder_mcp_clients', 'wpbun_ai_builder_mcp_connections', 'wpbun_ai_builder_mcp_tokens', 'wpbun_ai_builder_mcp_log', 'wpbun_ai_builder_schema', 'wpbun_ai_builder_form', 'wpbun_ai_builder_form_mail', 'wpbun_ai_builder_addons', 'wpbun_ai_builder_addon_catalogue', 'wpbun_ai_builder_addon_pages', 'wpbun_ai_builder_addons_sync', 'wpbun_ai_builder_addon_copy', 'wpbun_ai_builder_transfer_undo', 'wpbun_ai_builder_settings' ), WPBun_AI_Builder_Options::names( 'option' ) );
				// The content types the owner defined: their own kind, removed only when no entry is left.
				same( array( 'wpbun_ai_builder_types' ), WPBun_AI_Builder_Options::names( 'types' ) );
				same( array( 'wpbun_ai_builder_clone_page', 'wpbun_ai_builder_template_updates', 'wpbun_ai_builder_template_restore', 'wpbun_ai_builder_template_restore_why', 'wpbun_ai_builder_setup_redirect', 'wpbun_ai_builder_addon_catalogue_failed' ), WPBun_AI_Builder_Options::names( 'transient' ) );
				same( array( 'wpbun_ai_builder_wizard', 'wpbun_ai_builder_setup_notice', 'wpbun_edit_ai_theme', 'wpbun_ai_builder_pro_notice' ), WPBun_AI_Builder_Options::names( 'user_meta' ) );
				// The order of the whole list is the order things were always removed in: the settings, which hold the
				// switch, last; the content types after their rules.
				$stored = WPBun_AI_Builder_Options::stored();
				same( array( 'option', 'wpbun_ai_builder_settings' ), end( $stored ) );
				// Phase 7: the number of the last upgrade step (wpbun_ai_builder_schema) is on the list too.
				// Round 12, Connect Claude: the registered apps, the connections, the token hashes and the list of tool calls.
				// Round 12, SEO: the owner's redirects, their use counts and the log of addresses not found.
				// Site transfer: the record of the last import, for "Undo import".
				// The free AI: the owner's Claude key, the site's registration, and the closed Pro notice of each person.
				same( 56, count( $stored ), 'things on the list' );
				same( array( 'wpbun_ai_version', 'wpbun_message' ), WPBun_AI_Builder_Options::names( 'posts' ), 'the kinds of post that are the plugin\'s own records' );
				// The Uninstaller that removed all of it behind the old switch is gone from the plugin.
				truthy( ! file_exists( $plugin . '/includes/core/class-wpbun-ai-builder-uninstaller.php' ), 'the Uninstaller class file is still in the plugin' );
			}
		);
	}
);

// ---------------------------------------------------------------------- JSON and the theme

group(
	'theme: Hello WPBun',
	static function () use ( $wordpress, $theme, $short ): void {
		check(
			'every JSON file under wordpress/ is valid',
			static function () use ( $wordpress ): void {
				// Not what the browser tests write (screenshots/, not kept in git): the settings test leaves a bad JSON there on purpose.
				$files = array_values( array_filter( files_in( $wordpress, '/\.json$/' ), static fn( $f ) => false === strpos( str_replace( '\\', '/', $f ), '/tests/browser/screenshots/' ) ) );
				truthy( count( $files ) >= 7, 'expected the theme.json, design.json and generated files' );
				foreach ( $files as $file ) {
					read_json( $file );
				}
			}
		);

		check_with(
			$theme,
			'theme.json is version 3 with the parts, the canvas template and the colour names every design fills',
			static function () use ( $theme ): void {
				$json = read_json( $theme . '/theme.json' );
				same( 3, $json['version'] );
				same( array( 'header', 'footer' ), array_column( $json['templateParts'], 'name' ) );
				same( array( 'wpbun-canvas' ), array_column( $json['customTemplates'], 'name' ) );
				$slugs = array_column( $json['settings']['color']['palette'], 'slug' );
				foreach ( array( 'ink', 'surface', 'cream', 'brand', 'brand-dark', 'muted', 'button', 'button-ink' ) as $name ) {
					truthy( in_array( $name, $slugs, true ), 'the base palette has no ' . $name );
				}
				same( false, $json['settings']['spacing']['defaultSpacingSizes'] );
				same( array( '20', '30', '40', '50', '60', '70', '80' ), array_column( $json['settings']['spacing']['spacingSizes'], 'slug' ) );
				same( array( 'heading', 'body' ), array_column( $json['settings']['typography']['fontFamilies'], 'slug' ) );
			}
		);

		check_with(
			$theme,
			'the base button colours read (4.5 to 1 or better)',
			static function () use ( $theme ): void {
				$palette = array_column( read_json( $theme . '/theme.json' )['settings']['color']['palette'], 'color', 'slug' );
				truthy( WPBun_AI_Builder_Colour::contrast( $palette['button'], $palette['button-ink'] ) >= 4.5, 'button on button-ink' );
				truthy( WPBun_AI_Builder_Colour::contrast( $palette['ink'], $palette['cream'] ) >= 4.5, 'ink on cream' );
				truthy( WPBun_AI_Builder_Colour::contrast( $palette['muted'], $palette['cream'] ) >= 4.5, 'muted on cream' );
			}
		);

		check_with(
			$theme,
			'style.css has the theme header and functions.php stays small',
			static function () use ( $theme ): void {
				$css = (string) file_get_contents( $theme . '/style.css' );
				foreach ( array( 'Theme Name: Hello WPBun', 'Requires at least: 6.6', 'Requires PHP: 7.4', 'Text Domain: hello-wpbun' ) as $line ) {
					truthy( strpos( $css, $line ) !== false, 'style.css has no "' . $line . '"' );
				}
				truthy( substr_count( (string) file_get_contents( $theme . '/functions.php' ), "\n" ) < 40, 'functions.php grew past 40 lines' );
			}
		);

		check_with(
			$theme,
			'the templates and parts exist and are well-formed block markup',
			static function () use ( $theme, $short ): void {
				foreach ( array( 'templates/index.html', 'templates/page.html', 'templates/single.html', 'templates/archive.html', 'templates/404.html', 'templates/wpbun-canvas.html', 'parts/header.html', 'parts/footer.html' ) as $file ) {
					truthy( is_file( $theme . '/' . $file ), $file . ' is missing' );
					$result = WPBun_AI_Builder_Blocks::check( (string) file_get_contents( $theme . '/' . $file ) );
					same( array(), $result['errors'], $file );
					truthy( count( $result['blocks'] ) > 0, $file . ' holds no block' );
				}
				foreach ( array( 'index', 'page', 'single', 'archive', '404', 'wpbun-canvas' ) as $template ) {
					$markup = (string) file_get_contents( $theme . '/templates/' . $template . '.html' );
					truthy( strpos( $markup, '"slug":"header"' ) !== false && strpos( $markup, '"slug":"footer"' ) !== false, $template . ' does not use the header and footer parts' );
					same( 1, substr_count( $markup, '<main' ), $template . ' needs exactly one <main>' );
				}
			}
		);
	}
);

// ---------------------------------------------------------------------- block markup checker

group(
	'blocks: the markup check itself',
	static function (): void {
		$good = "<!-- wp:group {\"className\":\"a\"} -->\n<div class=\"wp-block-group a\"><!-- wp:paragraph -->\n<p>Hi</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:site-title /--></div>\n<!-- /wp:group -->";

		check(
			'accepts balanced markup and counts its blocks',
			static function () use ( $good ): void {
				$result = WPBun_AI_Builder_Blocks::check( $good );
				same( array(), $result['errors'] );
				same( array( 'group', 'paragraph', 'site-title' ), array_column( $result['blocks'], 'name' ) );
				same( array( 0, 1, 1 ), array_column( $result['blocks'], 'depth' ) );
			}
		);

		$bad = array(
			'a block that is never closed'        => "<!-- wp:group -->\n<div class=\"wp-block-group\"></div>",
			'a closing comment without an opener' => "<p>Hi</p>\n<!-- /wp:paragraph -->",
			'blocks closed in the wrong order'    => "<!-- wp:group -->\n<div><!-- wp:paragraph -->\n<p>Hi</p>\n<!-- /wp:group --></div>\n<!-- /wp:paragraph -->",
			'attributes that are not JSON'        => "<!-- wp:heading {level:2} -->\n<h2>Hi</h2>\n<!-- /wp:heading -->",
			'attributes that are a list'          => "<!-- wp:heading [1,2] -->\n<h2>Hi</h2>\n<!-- /wp:heading -->",
			'an HTML tag that is never closed'    => "<!-- wp:paragraph -->\n<p>Hi <strong>there</p>\n<!-- /wp:paragraph -->",
			'a custom HTML block'                 => "<!-- wp:html -->\n<div>raw</div>\n<!-- /wp:html -->",
			'a shortcode block'                   => "<!-- wp:shortcode -->\n[gallery]\n<!-- /wp:shortcode -->",
			'a block comment with a typo'         => "<!-- wp:Paragraph -->\n<p>Hi</p>\n<!-- /wp:paragraph -->",
		);
		foreach ( $bad as $name => $markup ) {
			check(
				'refuses ' . $name,
				static function () use ( $markup ): void {
					truthy( WPBun_AI_Builder_Blocks::check( $markup )['errors'] !== array(), 'no error reported' );
				}
			);
		}

		check(
			'writes attributes the way WordPress does, so a value cannot end the comment',
			static function (): void {
				$json = WPBun_AI_Builder_Blocks::attrs( array( 'className' => 'a--b', 'label' => 'x --> <script> & "q"' ) );
				truthy( strpos( $json, '--' ) === false && strpos( $json, '<' ) === false && strpos( $json, '>' ) === false && strpos( $json, '&' ) === false, $json );
				same( array( 'className' => 'a--b', 'label' => 'x --> <script> & "q"' ), json_decode( $json, true ) );
			}
		);

		$page = "<!-- wp:heading {\"level\":1,\"metadata\":{\"wpbun\":\"home.hero.title\"}} -->\n<h1 class=\"wp-block-heading\">Old</h1>\n<!-- /wp:heading -->\n\n"
			. "<!-- wp:heading {\"level\":3,\"metadata\":{\"wpbun\":\"home.services.0.title\"}} -->\n<h3 class=\"wp-block-heading\"><a href=\"/services/a/\">Old link</a></h3>\n<!-- /wp:heading -->\n\n"
			. "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button {\"metadata\":{\"wpbun\":\"home.hero.primary.label\"}} -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"/contact/\">Old button</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";

		check(
			'update_block_text changes the words of one heading and nothing else',
			static function () use ( $page ): void {
				$result = WPBun_AI_Builder_Blocks::replace_text( $page, 'home.hero.title', 'New &amp; better' );
				same( 1, $result['count'] );
				truthy( strpos( $result['markup'], '<h1 class="wp-block-heading">New &amp; better</h1>' ) !== false, 'heading not changed' );
				same( str_replace( '>Old</h1>', '>New &amp; better</h1>', $page ), $result['markup'] );
				same( array(), WPBun_AI_Builder_Blocks::check( $result['markup'] )['errors'] );
			}
		);

		check(
			'update_block_text keeps the link of a linked heading and the markup of a button',
			static function () use ( $page ): void {
				$link = WPBun_AI_Builder_Blocks::replace_text( $page, 'home.services.0.title', 'New link' );
				truthy( strpos( $link['markup'], '<h3 class="wp-block-heading"><a href="/services/a/">New link</a></h3>' ) !== false, $link['markup'] );
				$button = WPBun_AI_Builder_Blocks::replace_text( $page, 'home.hero.primary.label', 'Book now' );
				truthy( strpos( $button['markup'], '<a class="wp-block-button__link wp-element-button" href="/contact/">Book now</a></div>' ) !== false, $button['markup'] );
			}
		);

		check(
			'update_block_text reports a key the page does not have',
			static function () use ( $page ): void {
				$result = WPBun_AI_Builder_Blocks::replace_text( $page, 'home.hero.missing', 'x' );
				same( 0, $result['count'] );
				same( $page, $result['markup'] );
			}
		);
	}
);

// ---------------------------------------------------------------------- designs and patterns

group(
	'patterns: every design',
	static function () use ( $plugin, $short, $installed, $designs ): void {
		check(
			'every design of the repository is installed through the download path and loads (' . count( $installed['designs'] ) . ')',
			static function () use ( $installed, $designs, $plugin ): void {
				// The plugin ships Base and Volt only (designs/, tools/bundle-designs.php); every design's source is
				// resources/wp-templates/.
				$bundled = array_map( 'basename', glob( $plugin . '/designs/*', GLOB_ONLYDIR ) ?: array() );
				sort( $bundled );
				same( array( 'base', 'local-service-volt' ), $bundled, 'the designs the plugin ships' );
				$repo = array_map( 'basename', array_map( 'dirname', glob( $designs . '/*/design.json' ) ) );
				sort( $repo );
				same( $repo, array_keys( $installed['designs'] ), 'installed' );
				same( $repo, array_keys( WPBun_AI_Builder_Designs::all() ), 'loaded' );
				truthy( WPBun_AI_Builder_Designs::get( 'local-service-volt' ) !== null, 'local-service-volt did not load' );
				foreach ( WPBun_AI_Builder_Designs::all() as $slug => $design ) {
					same( $installed['designs'][ $slug ], $design->version(), $slug . ' version' );
					same( $installed['url'] . '/' . $slug . ( is_dir( $installed['root'] . '/' . $slug . '/' . $design->version() ) ? '/' . $design->version() : '' ), $design->url(), $slug . ' address' );
				}
			}
		);

		foreach ( WPBun_AI_Builder_Designs::all() as $slug => $design ) {
			// The design as a site has it is the installed one; its source files (the Tailwind entry is not packaged)
			// are read in the repository.
			$dir    = wpbun_test_repository() . '/' . $slug;
			$photos = WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' );

			check(
				"$slug: design.json and the pattern files name the same patterns",
				static function () use ( $design, $dir ): void {
					$files = array_map(
						static function ( string $file ): string {
							return basename( $file, '.php' );
						},
						glob( $dir . '/patterns/*.php' )
					);
					$named = array_keys( $design->manifest()['patterns'] );
					sort( $files );
					sort( $named );
					same( $named, $files );
					foreach ( $named as $name ) {
						truthy( ( $design->pattern_info( $name )['title'] ?? '' ) !== '', $name . ' has no title' );
					}
				}
			);

			check(
				"$slug: the generated files are there and name this design as their source",
				static function () use ( $design, $slug ): void {
					foreach ( array( 'tokens', 'variation', 'content', 'pages', 'images' ) as $name ) {
						truthy( $design->generated( $name ) !== array(), 'generated/' . $name . '.json is missing or empty' );
					}
					// Round 8: a design written by hand (base, the design of a site started from scratch) has no Astro source.
					$source = 'hand-written' === ( $design->manifest()['source'] ?? '' ) ? 'hand-written' : 'resources/builder-templates/' . $slug;
					same( $source, $design->generated( 'content' )['source'] );
					same( $source, $design->manifest()['source'] );
				}
			);

			check(
				"$slug: every section of every page of the Astro design has a pattern, or is left out on purpose",
				static function () use ( $design ): void {
					$components = $design->manifest()['components'];
					$sources    = $design->generated( 'pages' )['pages'];
					foreach ( $design->manifest()['pages'] as $page ) {
						truthy( isset( $sources[ $page['source'] ] ), 'design.json names the page ' . $page['source'] . ', which the Astro design does not have' );
						foreach ( $sources[ $page['source'] ]['sections'] as $section ) {
							truthy( array_key_exists( $section['component'], $components ), 'the component ' . $section['component'] . ' (' . $page['source'] . ') has no entry in design.json "components"' );
							$pattern = $components[ $section['component'] ];
							truthy( $pattern === null || $design->pattern_file( $pattern ) !== null, 'the component ' . $section['component'] . ' points at the pattern ' . var_export( $pattern, true ) . ', which has no file' );
						}
					}
				}
			);

			check(
				"$slug: every pattern is used by a page of the plan or is a header or footer",
				static function () use ( $design ): void {
					$used = array();
					foreach ( array_merge( $design->plan(), $design->placeholder_pages() ) as $page ) {
						foreach ( $page['sections'] as $section ) {
							$used[ $section['pattern'] ] = true;
						}
					}
					// A section of the library (round 4) is for the customer or the AI to add: no built page has to use it,
					// but it must come with sample content of its own.
					$library = $design->library_samples();
					foreach ( $design->patterns() as $name ) {
						truthy( isset( $used[ $name ] ) || isset( $design->pattern_info( $name )['part'] ) || ( isset( $library[ $name ] ) && array() !== $library[ $name ] ), $name . ' is never used, and has no sample in samples.json' );
					}
					truthy( $design->part_pattern( 'header' ) !== null && $design->part_pattern( 'footer' ) !== null, 'the design has no header or footer pattern' );
				}
			);

			check(
				"$slug: every pattern renders its sample content as well-formed blocks",
				static function () use ( $design, $photos ): void {
					$site = $design->sample_site();
					foreach ( $design->patterns() as $name ) {
						$sample = $design->sample( $name );
						$result = WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos, $sample['key'] );
						same( array(), $result['errors'], $name );
						truthy( count( WPBun_AI_Builder_Blocks::check( $result['markup'] )['blocks'] ) >= 2, $name . ' rendered almost nothing' );
						truthy( preg_match( '/<script|<style|<iframe|\son[a-z]+=|javascript:/i', $result['markup'] ) !== 1, $name . ' holds script, style or an event handler' );
						truthy( preg_match( '/\sstyle="/', $result['markup'] ) !== 1, $name . ' writes an inline style; use a class and style.css' );
					}
				}
			);

			check(
				"$slug: the footer's columns fill the row: as many columns as it has, so no quarter stands empty",
				static function () use ( $design, $photos ): void {
					$footer = $design->part_pattern( 'footer' );
					$site   = $design->sample_site();
					$markup = static function ( array $site ) use ( $design, $footer, $photos ): string {
						return (string) WPBun_AI_Builder_Designs::render( $design, $footer, array(), $site, $photos )['markup'];
					};
					// Round 8: Volt counts tracks, the contact column taking two (`wpbun-volt-footwide`), and names a
					// fifth track with its own class (`wpbun-volt-footcols-5`), which Tailwind's design does not have.
					$cols = static function ( string $html ): array {
						preg_match_all( '/\b(?:lg:grid-cols-|wpbun-volt-footcols-)(\d)\b/', $html, $m );

						return array_map( 'intval', $m[1] );
					};
					$with    = $cols( $markup( $site ) );
					$site_no = $site;
					$site_no['credentials'] = array();
					$without = $cols( $markup( $site_no ) );
					if ( array() === array_diff( $with, $without ) && array() === array_diff( $without, $with ) && array() !== $with && array() !== ( $site['credentials'] ?? array() ) ) {
						throw new Exception( 'the footer keeps ' . implode( ',', $with ) . ' columns without the certification' );
					}
					if ( 'local-service-volt' === $design->slug() ) {
						// Four columns are five tracks with a certification, three are four without (round 8: the contact
						// column has two tracks, so the short columns beside it do not stand half empty).
						truthy( in_array( 5, $with, true ), 'with a certification: four columns in five tracks, ' . implode( ',', $with ) );
						truthy( in_array( 4, $without, true ) && ! in_array( 5, $without, true ), 'without: three columns in four tracks, ' . implode( ',', $without ) );
						truthy( 1 === preg_match_all( '/class="[^"]*\bwpbun-volt-footwide\b/', $markup( $site_no ) ), 'the contact column, and only it, takes two tracks' );
					}
				}
			);

			check(
				"$slug: every pattern survives empty content and hostile content",
				static function () use ( $design, $photos ): void {
					$attack = '"><script>alert(1)</script><!-- /wp:group --> --> {"a":1}';
					$evil   = static function ( $value ) use ( &$evil, $attack ) {
						if ( is_array( $value ) ) {
							return array_map( $evil, $value );
						}

						return is_string( $value ) ? $attack : $value;
					};
					foreach ( $design->patterns() as $name ) {
						$sample = $design->sample( $name );
						$empty  = WPBun_AI_Builder_Designs::render( $design, $name, array(), array(), $photos, 'x.y' );
						truthy( $empty['errors'] === array() || $empty['markup'] === '', $name . ' with no content: ' . implode( ' ', $empty['errors'] ) );

						$hostile = WPBun_AI_Builder_Designs::render( $design, $name, $evil( $sample['content'] ), $evil( $design->sample_site() ), $photos, 'x.y' );
						same( array(), $hostile['errors'], $name . ' with hostile content' );
						truthy( strpos( $hostile['markup'], '<script' ) === false, $name . ' let a script tag through' );
						truthy( preg_match( '/href="(?!#|\/|https?:|mailto:|tel:)[^"]/', $hostile['markup'] ) !== 1, $name . ' let an unsafe link through' );
					}
				}
			);

			check(
				"$slug: every page of the plan builds, with text keys that are unique on the page",
				static function () use ( $design, $photos ): void {
					$site = $design->sample_site();
					$plan = $design->plan();
					truthy( count( $plan ) >= 4, 'the plan has fewer than 4 pages' );
					same( 1, count( array_filter( array_column( $plan, 'front_page' ) ) ), 'front pages' );
					same( count( $plan ), count( array_unique( array_column( $plan, 'slug' ) ) ), 'page addresses repeat' );
					foreach ( $plan as $page ) {
						$markup = array();
						foreach ( $page['sections'] as $section ) {
							truthy( $section['content'] !== array(), $page['slug'] . ': ' . $section['pattern'] . ' (' . $section['key'] . ') got no content' );
							$result = WPBun_AI_Builder_Designs::render( $design, $section['pattern'], $section['content'], $site, $photos, $section['key'], $section['anchor'] ?? '' );
							same( array(), $result['errors'], $page['slug'] . ': ' . $section['pattern'] );
							$markup[] = $result['markup'];
						}
						$whole = WPBun_AI_Builder_Blocks::check( implode( "\n\n", $markup ) );
						same( array(), $whole['errors'], $page['slug'] );
						$keys = array_count_values( $whole['keys'] );
						truthy( max( $keys ) === 1, $page['slug'] . ' repeats a key: ' . implode( ', ', array_keys( array_filter( $keys, static fn ( int $n ): bool => $n > 1 ) ) ) );
						same( 1, substr_count( implode( '', $markup ), '<h1' ), $page['slug'] . ' needs exactly one h1' );
						truthy( strpos( implode( '', $markup ), '{' . 'service}' ) === false && strpos( implode( '', $markup ), '{' . 'name}' ) === false, $page['slug'] . ' still shows a placeholder' );
					}
				}
			);

			check(
				"$slug: the photos the content names are in assets/images",
				static function () use ( $design ): void {
					$named = array();
					array_walk_recursive(
						$design->generated( 'content' )['pages'],
						static function ( $value ) use ( &$named ): void {
							if ( is_string( $value ) && strpos( $value, '/images/' ) === 0 ) {
								$named[ $value ] = true;
							}
						}
					);
					truthy( count( $named ) > 0, 'the content names no photo' );
					foreach ( array_keys( $named ) as $src ) {
						truthy( WPBun_AI_Builder_Designs::bundled_file( $design, $src ) !== null, $src . ' is not in assets/images' );
					}
					truthy( WPBun_AI_Builder_Designs::bundled_file( $design, '/images/../design.json' ) === null, 'a path outside assets/images was accepted' );
				}
			);

			check(
				"$slug: no pattern uses a custom HTML block, a shortcode, a classic block or a block of our own",
				static function () use ( $design, $photos, $dir ): void {
					$site = $design->sample_site();
					// Core blocks the editor shows and edits. A block outside this list needs a line in the docs first.
					// Round 8: the plugin's one block of its own, the contact form (docs/wordpress-builder/README.md 2.4).
					$core = array( 'wpbun/contact-form', 'group', 'columns', 'column', 'heading', 'paragraph', 'buttons', 'button', 'image', 'cover', 'list', 'list-item', 'details', 'separator', 'spacer', 'site-title', 'site-logo', 'site-tagline', 'navigation', 'query', 'query-no-results', 'post-template', 'post-title', 'post-excerpt', 'post-date', 'post-featured-image', 'post-terms', 'categories', 'search', 'query-pagination', 'query-pagination-previous', 'query-pagination-numbers', 'query-pagination-next' );
					foreach ( $design->patterns() as $name ) {
						// The code of the pattern, without its comments.
						$source = '';
						foreach ( token_get_all( (string) file_get_contents( $dir . '/patterns/' . $name . '.php' ) ) as $token ) {
							$source .= is_array( $token ) ? ( in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ? '' : $token[1] ) : $token;
						}
						truthy( preg_match( '/wp:(html|shortcode|freeform|block )|<!--|\[[a-z_-]+[ \]]|\?>/', $source ) !== 1, $name . '.php writes markup or a comment itself instead of using the helper' );
						$sample = $design->sample( $name );
						$markup = WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos, $sample['key'] )['markup'];
						truthy( preg_match( '/<!-- wp:(html|shortcode|freeform|block|pattern)\b/', $markup ) !== 1, $name . ' renders a block the customer cannot edit as blocks' );
						truthy( preg_match( '/\[\/?[a-z][a-z0-9_-]*( [^\]]*)?\]/', (string) preg_replace( '/<!--.*?-->/s', '', $markup ) ) !== 1, $name . ' renders a shortcode' );
						foreach ( WPBun_AI_Builder_Blocks::check( $markup )['blocks'] as $block ) {
							truthy( in_array( $block['name'], $core, true ), $name . ' uses the block ' . $block['name'] . ', which is not on the list of core blocks' );
						}
					}
				}
			);

			check(
				"$slug: every section is one outer group that carries its name and its stable key",
				static function () use ( $design, $photos ): void {
					$site = $design->sample_site();
					foreach ( $design->patterns() as $name ) {
						$sample = $design->sample( $name );
						$key    = isset( $design->pattern_info( $name )['part'] ) ? 'part.' . $name : ( $sample['key'] !== '' ? $sample['key'] : 'test.section' );
						$markup = WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos, $key )['markup'];
						$blocks = WPBun_AI_Builder_Blocks::check( $markup )['blocks'];
						$outer  = array_values( array_filter( $blocks, static fn ( array $b ): bool => $b['depth'] === 0 ) );
						same( 1, count( $outer ), $name . ' must be one outer block' );
						same( 'group', $outer[0]['name'], $name . ' outer block' );
						// A header or footer is a template part: the part is its address, and the Site Editor names it.
						if ( isset( $design->pattern_info( $name )['part'] ) ) {
							continue;
						}
						truthy( preg_match( '/^<!-- wp:group (\{.*?\}) -->/', $markup, $m ) === 1, $name . ' does not open with a group' );
						$attrs = json_decode( $m[1], true );
						truthy( is_string( $attrs['metadata']['name'] ?? null ) && $attrs['metadata']['name'] !== '', $name . ' has no name for the editor\'s list view' );
						same( $key, $attrs['metadata']['wpbun'] ?? null, $name . ' outer group key' );
						// Every text key inside starts with the section's key, so a text is found through its section.
						foreach ( WPBun_AI_Builder_Blocks::check( $markup )['keys'] as $inner ) {
							truthy( $inner === $key || strpos( $inner, $key . '.' ) === 0, $name . ': the key ' . $inner . ' is not under ' . $key );
						}
					}
				}
			);

			check(
				"$slug: pattern markup holds no colour, font size or spacing of its own; those come from the Styles panel",
				static function () use ( $design, $photos, $dir ): void {
					$site = $design->sample_site();
					foreach ( $design->patterns() as $name ) {
						$source = (string) file_get_contents( $dir . '/patterns/' . $name . '.php' );
						truthy( preg_match( '/#[0-9a-fA-F]{3}\b|#[0-9a-fA-F]{6}\b|rgba?\(|hsla?\(/', $source ) !== 1, $name . '.php spells out a colour' );
						$sample = $design->sample( $name );
						$markup = WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos, $sample['key'] )['markup'];
						// Sample words may hold a "#" (an anchor link); attributes and tags may not hold a colour.
						preg_match_all( '/<!-- wp:[a-z-]+ (\{.*?\}) \/?-->/', $markup, $attrs );
						foreach ( $attrs[1] as $json ) {
							$data = json_decode( $json, true );
							truthy( ! isset( $data['style'] ), $name . ' sets a style attribute on a block: ' . $json );
							truthy( preg_match( '/#[0-9a-fA-F]{6}\b|"(textColor|backgroundColor|fontSize|gradient)":"(?![a-z0-9-]+")/', $json ) !== 1, $name . ' hard-codes a colour or size: ' . $json );
						}
						truthy( preg_match( '/\sstyle="/', $markup ) !== 1, $name . ' writes an inline style' );
					}
				}
			);

			check_with(
				$dir . '/tailwind.css',
				"$slug: a pattern shaped for Tailwind only uses classes the Astro design has, adapter classes, or the safelist",
				static function () use ( $design, $photos, $dir, $slug ): void {
					$tailwind = $design->manifest()['tailwind'] ?? null;
					truthy( is_array( $tailwind ) && is_array( $tailwind['patterns'] ?? null ), 'design.json has no "tailwind" block' );
					truthy( is_file( $dir . '/' . $tailwind['entry'] ), 'the Tailwind entry file is missing' );
					$entry = (string) file_get_contents( $dir . '/' . $tailwind['entry'] );
					truthy( strpos( $entry, "@import './generated/theme.css';" ) !== false && strpos( $entry, "@source './patterns';" ) !== false, 'the entry file does not read the generated tokens and the patterns' );

					// Every class the Astro design spells out, in its components, pages and stylesheet.
					$astro  = dirname( __DIR__, 2 ) . '/resources/builder-templates/' . $slug . '/files/src';
					$source = '';
					foreach ( array_merge( is_dir( $astro ) ? files_in( $astro, '/\.(astro|css)$/' ) : array(), files_in( dirname( __DIR__, 2 ) . '/resources/builder-starter/astro/src', '/\.(astro|css)$/' ) ) as $file ) {
						$source .= "\n" . file_get_contents( $file );
					}
					$known   = array_flip( preg_split( '/[\s"\'`{}<>=;]+/', $source ) );
					// Round 8: a design written by hand has no Astro files; a class is known when its built design.css has a
					// rule for it (Tailwind made one, or the entry file has one).
					if ( 'hand-written' === ( $design->manifest()['source'] ?? '' ) ) {
						preg_match_all( '/\.((?:\\\\.|[A-Za-z0-9_-])+)/', (string) file_get_contents( $dir . '/design.css' ), $built );
						$known = array_flip( array_map( 'stripslashes', $built[1] ) );
					}
					$adapter = (string) file_get_contents( wpbun_plugin_asset( 'blocks-adapter.css' ) );
					$site    = $design->sample_site();
					foreach ( $tailwind['patterns'] as $name ) {
						truthy( $design->pattern_file( $name ) !== null, 'design.json "tailwind" names the pattern ' . $name . ', which has no file' );
						$sample = $design->sample( $name );
						preg_match_all( '/class="([^"]+)"/', WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos )['markup'], $m );
						$unknown = array();
						foreach ( array_unique( explode( ' ', implode( ' ', $m[1] ) ) ) as $class ) {
							if ( $class === '' || preg_match( '/^(wp-|align|size-|has-|is-)/', $class ) === 1 || in_array( $class, $tailwind['safelist'], true ) ) {
								continue;
							}
							if ( strpos( $class, 'wpbun-' ) === 0 ) {
								// A hook (the section's own name and its parts) or an adapter class, which must have a rule.
								truthy( strpos( $class, 'wpbun-volt-' ) === 0 || $class === 'wpbun-section' || strpos( $adapter, '.' . $class ) !== false || strpos( $entry, '.' . $class ) !== false, $name . ': neither the adapter nor the entry file has a rule for ' . $class );
								continue;
							}
							if ( ! isset( $known[ $class ] ) ) {
								$unknown[] = $class;
							}
						}
						same( array(), $unknown, $name . ': classes the Astro design does not use' );
						// No columns block: plain groups take the design's own grid classes.
						truthy( ! in_array( 'columns', array_column( WPBun_AI_Builder_Blocks::check( WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos )['markup'] )['blocks'], 'name' ), true ), $name . ' uses a columns block; use groups' );
					}
				}
			);

			check_with(
				$dir . '/tailwind.css',
				"$slug: the hand-written classes of the Astro stylesheet are carried into the Tailwind entry as they are",
				static function () use ( $dir, $slug ): void {
					if ( ! is_dir( dirname( __DIR__, 2 ) . '/resources/builder-templates/' . $slug ) && 'hand-written' === ( json_decode( (string) file_get_contents( $dir . '/design.json' ), true )['source'] ?? '' ) ) {
						truthy( substr_count( (string) file_get_contents( $dir . '/tailwind.css' ), '{' ) >= 6, 'the entry file carries almost no class' );

						return; // Round 8: a design written by hand has no Astro stylesheet to carry.
					}
					$rules = static function ( string $css ): array {
						$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
						preg_match_all( '/^\s*(\.[a-z][a-z-]*) \{([^{}]*)\}/m', $css, $m, PREG_SET_ORDER );
						$out = array();
						foreach ( $m as $rule ) {
							$out[ $rule[1] ] = (string) preg_replace( '/\s+/', ' ', trim( $rule[2] ) );
						}

						return $out;
					};
					$src   = dirname( __DIR__, 2 ) . '/resources/builder-templates/' . $slug . '/files/src';
					$astro = $rules( (string) file_get_contents( $src . '/styles/global.css' ) );
					// A component's own `<style>` block is part of the design's stylesheet too (the slider, the tabs, the reviews).
					foreach ( files_in( $src . '/components', '/\.astro$/' ) as $file ) {
						if ( preg_match_all( '#<style[^>]*>(.*?)</style>#s', (string) file_get_contents( $file ), $blocks ) > 0 ) {
							$astro += $rules( implode( "\n", $blocks[1] ) );
						}
					}
					$ours  = $rules( (string) file_get_contents( $dir . '/tailwind.css' ) );
					truthy( count( $ours ) >= 6, 'the entry file carries almost no class' );
					foreach ( $ours as $selector => $body ) {
						// `.wpbun-…` is a binding written for WordPress (it puts an Astro look on a core block), not a carried class.
						if ( strpos( $selector, '.wpbun-' ) === 0 ) {
							continue;
						}
						truthy( isset( $astro[ $selector ] ), $selector . ' is not a class of the Astro stylesheet' );
						same( $astro[ $selector ], $body, $selector );
					}
				}
			);

			check_with(
				$dir . '/tailwind.css',
				"$slug: no stylesheet of the plugin inlines an image or spells out a colour outside a fallback",
				static function () use ( $dir ): void {
					foreach ( array( $dir . '/tailwind.css', wpbun_plugin_asset( 'blocks-adapter.css' ) ) as $file ) {
						$css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $file ) );
						truthy( strpos( $css, 'data:' ) === false, basename( $file ) . ' inlines a file' );
						truthy( preg_match( '/#[0-9a-fA-F]{3,8}\b|rgba?\(/', $css ) !== 1, basename( $file ) . ' spells out a colour' );
					}
					truthy( ! is_file( $dir . '/design.css' ) || strpos( (string) file_get_contents( $dir . '/design.css' ), '--wp--preset--color--' ) !== false, 'design.css was built without the preset mapping' );
				}
			);

			check_with(
				$dir . '/tailwind.css',
				"$slug: the stylesheet styles the classes the patterns use, and only reads colours through variables",
				static function () use ( $design, $photos, $dir ): void {
					// Once a design has its built design.css, the plugin no longer loads the interim style.css: the hooks are
					// then styled in the Tailwind entry, or found by the design's view script.
					$css  = is_file( $dir . '/design.css' )
						? (string) file_get_contents( $dir . '/tailwind.css' ) . ( is_file( $dir . '/view.js' ) ? (string) file_get_contents( $dir . '/view.js' ) : '' )
						: (string) file_get_contents( $dir . '/style.css' );
					$site = $design->sample_site();
					$roots = array();
					$used = array();
					foreach ( $design->patterns() as $name ) {
						$sample = $design->sample( $name );
						$markup = WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos )['markup'];
						if ( preg_match( '/<section[^>]*class="([^"]+)"/', $markup, $root ) === 1 ) {
							foreach ( explode( ' ', $root[1] ) as $class ) {
								if ( strpos( $class, 'wpbun-volt-' ) === 0 || strpos( $class, 'wpbun-' . 'faq' ) === 0 || $class === 'wpbun-section' ) {
									$roots[ $class ] = true;
								}
							}
						}
						preg_match_all( '/class="([^"]+)"/', $markup, $m );
						foreach ( $m[1] as $classes ) {
							foreach ( explode( ' ', $classes ) as $class ) {
								if ( strpos( $class, 'wpbun-' ) === 0 ) {
									$used[ $class ] = true;
								}
							}
						}
					}
					$missing = array();
					foreach ( array_keys( $used ) as $class ) {
						// A section's own class is a name to hook on; the shared .wpbun-section rule styles it.
						if ( isset( $roots[ $class ] ) ) {
							continue;
						}
						// A numbered or modifier class may be styled through its base class.
						$base = (string) preg_replace( '/--[a-z0-9-]+$/', '', $class );
						if ( strpos( $css, '.' . $class ) === false && strpos( $css, '.' . $base ) === false ) {
							$missing[] = $class;
						}
					}
					same( array(), $missing, 'classes without a rule' );
					$rules = (string) preg_replace( '/:root\s*\{.*?\}/s', '', (string) preg_replace( '#/\*.*?\*/#s', '', $css ) );
					truthy( preg_match( '/#[0-9a-fA-F]{3,6}\b/', $rules ) !== 1, 'a rule outside :root spells out a hex colour' );
				}
			);
		}
	}
);

// ---------------------------------------------------------------------- the section library

group(
	'sections: the rules of a section pattern, for every pattern of every design',
	static function (): void {
		check(
			'the stylesheet reader finds a class with escaped characters',
			static function (): void {
				$classes = wpbun_test_css_classes( '.a\\:b-\\[1\\.5rem\\]{x:y} /* .gone{} */ .\\32 xl\\:c,.d>.e:hover{}' );
				same( array( 'a:b-[1.5rem]', '2xl:c', 'd', 'e' ), array_keys( $classes ) );
			}
		);

		check(
			'a path with * reads every item of a list',
			static function (): void {
				same( array( array( 1 ), array( 2, 3 ) ), wpbun_test_content_at( array( 'plans' => array( array( 'f' => array( 1 ) ), array( 'f' => array( 2, 3 ) ), array() ) ), 'plans.*.f' ) );
				same( array(), wpbun_test_content_at( array( 'a' => 'text' ), 'a.b' ) );
			}
		);

		foreach ( WPBun_AI_Builder_Designs::all() as $slug => $design ) {
			$found = wpbun_test_section_problems( $design );
			check(
				"$slug: the design sorts its sections into kinds for the inserter",
				static function () use ( $design, $found ): void {
					truthy( count( $design->pattern_categories() ) >= 3, 'design.json "pattern_categories" names fewer than 3 kinds' );
					truthy( $found['sections'] >= 10 && $found['forms'] >= $found['sections'], 'almost no section was read' );
					foreach ( array_keys( $design->pattern_categories() ) as $kind ) {
						$has = false;
						foreach ( $design->patterns() as $name ) {
							$has = $has || $kind === ( $design->pattern_info( $name )['category'] ?? '' );
						}
						truthy( $has, 'the kind ' . $kind . ' has no section' );
					}
				}
			);
			foreach ( $design->patterns() as $name ) {
				if ( isset( $design->pattern_info( $name )['part'] ) ) {
					continue;
				}
				check(
					"$slug / $name: record, core blocks, keys, texts, pictures, links, headings and classes",
					static function () use ( $found, $name ): void {
						same( array(), $found['problems'][ $name ] ?? array() );
					}
				);
			}
			check(
				"$slug: samples.json only holds samples of patterns the design has, and every photo it names is a file",
				static function () use ( $design ): void {
					foreach ( $design->library_samples() as $name => $content ) {
						truthy( null !== $design->pattern_file( (string) $name ), 'samples.json has a sample for ' . $name . ', which is not a pattern' );
						array_walk_recursive(
							$content,
							static function ( $value ) use ( $design, $name ): void {
								if ( is_string( $value ) && 0 === strpos( $value, '/images/' ) ) {
									truthy( null !== WPBun_AI_Builder_Designs::bundled_file( $design, $value ), $name . ': ' . $value . ' is not in assets/images' );
								}
							}
						);
					}
				}
			);
		}

		check(
			'a broken section is caught: each rule on a copy of Volt with one thing wrong',
			static function (): void {
				$volt = WPBun_AI_Builder_Designs::get( 'local-service-volt' );
				$root = sys_get_temp_dir() . '/wpbun-sections-' . getmypid();
				$copy = $root . '/' . $volt->slug();
				$make = static function ( callable $change ) use ( $volt, $root, $copy ): array {
					$manifest = $volt->manifest();
					$samples  = $volt->library_samples();
					$css      = (string) file_get_contents( $volt->dir() . '/design.css' );
					$change( $manifest, $samples, $css );
					if ( ! is_dir( $copy ) ) {
						mkdir( $root );
						mkdir( $copy );
						foreach ( array( 'patterns', 'generated', 'assets', 'view.js' ) as $folder ) {
							symlink( $volt->dir() . '/' . $folder, $copy . '/' . $folder );
						}
					}
					file_put_contents( $copy . '/design.json', json_encode( $manifest ) );
					file_put_contents( $copy . '/samples.json', json_encode( $samples ) );
					file_put_contents( $copy . '/design.css', $css );
					$design = wpbun_test_rendered( WPBun_AI_Builder_Design::load( $copy ) );
					truthy( null !== $design, 'the copy of Volt did not load' );

					return wpbun_test_section_problems( $design )['problems'];
				};
				try {
					same( array(), $make( static function (): void {} ), 'the copy with nothing changed' );
					$cases = array(
						'a key used twice'          => array( 'faq-list', 'is also the key of', static function ( array &$m ): void { $m['patterns']['faq-list']['key'] = $m['patterns']['faq']['key']; } ),
						'an unknown category'       => array( 'stats-row', '"category"', static function ( array &$m ): void { $m['patterns']['stats-row']['category'] = 'misc'; } ),
						'no description'            => array( 'stats-row', '"description"', static function ( array &$m ): void { unset( $m['patterns']['stats-row']['description'] ); } ),
						'a text missing in "texts"' => array( 'cta-split', 'is not in the record', static function ( array &$m ): void { unset( $m['patterns']['cta-split']['texts']['title'] ); } ),
						'a text nothing writes'     => array( 'cta-split', 'which no form of the pattern writes', static function ( array &$m ): void { $m['patterns']['cta-split']['texts']['subtitle'] = 80; } ),
						'a sample that is too long' => array( 'cta-split', 'the record allows 5', static function ( array &$m ): void { $m['patterns']['cta-split']['texts']['title'] = 5; } ),
						'too many list items'       => array( 'stats-row', 'the list items has 4 items', static function ( array &$m ): void { $m['patterns']['stats-row']['lists']['items'] = array( 1, 3 ); } ),
						'a photo that is no file'   => array( 'hero-split', 'is not a file of assets/images', static function ( array &$m, array &$s ): void { $s['hero-split']['photo']['src'] = '/images/not-there.jpg'; } ),
						'a photo without alt text'  => array( 'hero-split', 'has no alternative text', static function ( array &$m, array &$s ): void { $s['hero-split']['photo']['alt'] = ''; } ),
						'an address outside'        => array( 'cta-split', 'an address outside the site', static function ( array &$m, array &$s ): void { $s['cta-split']['primary']['href'] = 'https://example.org/book'; } ),
						'a made-up figure'          => array( 'stats-row', 'states a figure', static function ( array &$m, array &$s ): void { $s['stats-row']['items'][0]['value'] = '250+'; } ),
						'a class with no rule'      => array( 'stats-row', 'the class bg-night has no rule in design.css', static function ( array &$m, array &$s, string &$css ): void { $css = str_replace( '.bg-night', '.bg-gone', $css ); } ),
					);
					foreach ( $cases as $what => $case ) {
						$problems = implode( "\n", $make( $case[2] )[ $case[0] ] ?? array() );
						truthy( false !== strpos( $problems, $case[1] ), $what . ' was not caught: ' . $problems );
					}
				} finally {
					// Take the copy away again: four links and three files this check made itself.
					foreach ( is_dir( $copy ) ? array( 'patterns', 'generated', 'assets', 'view.js', 'design.css', 'design.json', 'samples.json' ) : array() as $entry ) {
						if ( is_link( $copy . '/' . $entry ) || is_file( $copy . '/' . $entry ) ) {
							unlink( $copy . '/' . $entry );
						}
					}
					is_dir( $copy ) && rmdir( $copy );
					is_dir( $root ) && rmdir( $root );
				}
			}
		);
	}
);

// ---------------------------------------------------------------------- instruction protocol

group(
	'instructions: the protocol check',
	static function () use ( $volt ): void {
		$known = WPBun_AI_Builder_Designs::known();
		$wrap  = static function ( array $instructions, array $extra = array() ): array {
			return $extra + array(
				'protocol'     => 1,
				'id'           => 'test-request-0001',
				'instructions' => $instructions,
			);
		};
		$page  = array(
			'do'       => 'create_page',
			'slug'     => 'about',
			'title'    => 'About us',
			'sections' => array(
				array(
					'pattern' => 'page-hero',
					'key'     => 'about.hero',
					'content' => array(
						'title'   => 'Local electricians',
						'text'    => 'We pick up the phone.',
						'primary' => array( 'label' => 'Call us', 'href' => '/contact/' ),
					),
				),
			),
		);

		check(
			'accepts the instructions that build the whole Volt sample site',
			static function () use ( $volt, $known, $wrap ): void {
				$list   = $volt->sample_instructions( 'draft' );
				$result = WPBun_AI_Builder_Instructions::validate( $wrap( $list ), $known );
				same( array(), $result['errors'] );
				same( count( $list ), count( $result['instructions'] ) );
				same( array( 'apply_design', 'set_site', 'create_page' ), array_slice( array_column( $result['instructions'], 'do' ), 0, 3 ) );
				same( 'set_menu', $result['instructions'][ count( $list ) - 1 ]['do'] );
				truthy( count( $list ) >= 12, 'expected design, site, 10 pages and a menu' );
			}
		);

		check(
			'the sample site survives a trip through JSON, as it would over HTTP',
			static function () use ( $volt, $known, $wrap ): void {
				$json   = json_encode( $wrap( $volt->sample_instructions( 'publish' ) ), JSON_THROW_ON_ERROR );
				$result = WPBun_AI_Builder_Instructions::validate( json_decode( $json, true ), $known );
				same( array(), $result['errors'] );
				truthy( strlen( $json ) < 1048576, 'the request is over the 1 MB limit' );
			}
		);

		check(
			'accepts one of each instruction and fills in the defaults',
			static function () use ( $known, $wrap, $page ): void {
				$result = WPBun_AI_Builder_Instructions::validate(
					$wrap(
						array(
							array( 'do' => 'apply_design', 'design' => 'local-service-volt' ),
							array( 'do' => 'set_brand', 'colours' => array( 'primary' => '#0A7', 'accent' => null ), 'logo' => array( 'attachment_id' => 12 ) ),
							array( 'do' => 'set_site', 'name' => 'Harlow Electric', 'tagline' => '' ),
							$page,
							array( 'do' => 'update_block_text', 'page' => 'about', 'key' => 'about.hero.title', 'text' => 'Electricians who pick up' ),
							array( 'do' => 'set_menu', 'items' => array( array( 'label' => 'About', 'page' => 'about' ), array( 'label' => 'Reviews', 'url' => '/#reviews' ) ) ),
							array( 'do' => 'publish_site' ),
							array( 'do' => 'publish_site', 'pages' => array( 'home', 'services/rewiring' ), 'front_page' => 'home' ),
							array( 'do' => 'publish_site', 'front_page' => false ),
							array( 'do' => 'publish_site', 'status' => 'draft' ),
							array( 'do' => 'undo', 'entry' => 'a1b2c3d4e5f60718' ),
						),
						array( 'dry_run' => true )
					),
					$known
				);
				same( array(), $result['errors'] );
				same( true, $result['dry_run'] );
				same( array( 'do' => 'apply_design', 'design' => 'local-service-volt', 'activate_theme' => false, 'template_parts' => true ), $result['instructions'][0] );
				same( array( 'primary' => '#00aa77', 'accent' => null ), $result['instructions'][1]['colours'] );
				same( 'publish', $result['instructions'][3]['status'], 'a built page goes live unless the request asks for a draft' );
				same( array( 'do' => 'publish_site', 'pages' => null, 'front_page' => null, 'status' => 'publish' ), $result['instructions'][6] );
				same( false, $result['instructions'][8]['front_page'], 'front_page false leaves the front page alone' );
				same( 'draft', $result['instructions'][9]['status'] );
				same( false, $result['instructions'][3]['replace'], 'a page is never rebuilt over hand edits unless asked' );
				same( 'Main menu', $result['instructions'][5]['name'] );
			}
		);

		$bad = array(
			'a request that is a list'                 => array( array( 1, 2 ), 'malformed' ),
			'another protocol version'                 => array( array( 'protocol' => 2, 'id' => 'test-request-0001', 'instructions' => array( $page ) ), 'unsupported_protocol' ),
			'a missing id'                             => array( array( 'protocol' => 1, 'instructions' => array( $page ) ), 'bad_id' ),
			'an unknown field on the request'          => array( $wrap( array( $page ), array( 'token' => 'x' ) ), 'unknown_field' ),
			'no instructions'                          => array( $wrap( array() ), 'malformed' ),
			'more than 50 instructions'                => array( $wrap( array_fill( 0, 51, $page ) ), 'too_many' ),
			'an unknown instruction'                   => array( $wrap( array( array( 'do' => 'run_php', 'code' => 'phpinfo();' ) ) ), 'unknown_instruction' ),
			'an unknown field on an instruction'       => array( $wrap( array( $page + array( 'post_content' => '<script>' ) ) ), 'unknown_field' ),
			'a design this site does not have'         => array( $wrap( array( array( 'do' => 'apply_design', 'design' => 'no-such-design' ) ) ), 'unknown_design' ),
			'a design slug with a path in it'          => array( $wrap( array( array( 'do' => 'apply_design', 'design' => '../../etc' ) ) ), 'bad_value' ),
			'a colour that is not a hex colour'        => array( $wrap( array( array( 'do' => 'set_brand', 'colours' => array( 'primary' => 'red;}body{display:none' ) ) ) ), 'bad_colour' ),
			'set_brand with nothing to set'            => array( $wrap( array( array( 'do' => 'set_brand' ) ) ), 'missing_field' ),
			'a logo file that is not a picture name'   => array( $wrap( array( array( 'do' => 'set_brand', 'logo' => array( 'data' => 'aGk=', 'filename' => 'logo.php' ) ) ) ), 'bad_filename' ),
			'an SVG logo'                              => array( $wrap( array( array( 'do' => 'set_brand', 'logo' => array( 'data' => 'aGk=', 'filename' => 'logo.svg' ) ) ) ), 'bad_filename' ),
			'a logo name with a folder in it'          => array( $wrap( array( array( 'do' => 'set_brand', 'logo' => array( 'data' => 'aGk=', 'filename' => '../logo.png' ) ) ) ), 'bad_filename' ),
			'a logo over 200 KB'                       => array( $wrap( array( array( 'do' => 'set_brand', 'logo' => array( 'data' => str_repeat( 'QUFB', 70000 ), 'filename' => 'logo.png' ) ) ) ), 'too_large' ),
			'a logo that is an address to fetch'       => array( $wrap( array( array( 'do' => 'set_brand', 'logo' => array( 'url' => 'https://example.com/logo.png' ) ) ) ), 'unknown_field' ),
			'a page address with dots'                 => array( $wrap( array( array( 'slug' => '../wp-admin' ) + $page ) ), 'bad_slug' ),
			'a page address in capitals'               => array( $wrap( array( array( 'slug' => 'About' ) + $page ) ), 'bad_slug' ),
			'a page without sections'                  => array( $wrap( array( array( 'sections' => array() ) + $page ) ), 'malformed' ),
			'a status WordPress should not get'        => array( $wrap( array( $page + array( 'status' => 'private' ) ) ), 'bad_value' ),
			'a replace flag that is not true or false' => array( $wrap( array( $page + array( 'replace' => 'yes' ) ) ), 'bad_value' ),
			'a front page that is a child page'        => array( $wrap( array( array( 'slug' => 'a/b', 'front_page' => true ) + $page ) ), 'bad_value' ),
			'a pattern name with a path in it'         => array( $wrap( array( array( 'sections' => array( array( 'pattern' => '../../wp-config' ) ) ) + $page ) ), 'bad_value' ),
			'a pattern the named design does not have' => array( $wrap( array( array( 'design' => 'local-service-volt', 'sections' => array( array( 'pattern' => 'pricing-table' ) ) ) + $page ) ), 'unknown_pattern' ),
			'a header pattern used as a page section'  => array( $wrap( array( array( 'design' => 'local-service-volt', 'sections' => array( array( 'pattern' => 'header' ) ) ) + $page ) ), 'unknown_pattern' ),
			'a section that carries markup'            => array( $wrap( array( array( 'sections' => array( array( 'pattern' => 'cta', 'markup' => '<!-- wp:html -->' ) ) ) + $page ) ), 'unknown_field' ),
			'content with an object key that is odd'   => array( $wrap( array( array( 'sections' => array( array( 'pattern' => 'cta', 'content' => array( 'on click' => 'x' ) ) ) ) + $page ) ), 'bad_content' ),
			'content with a control character'         => array( $wrap( array( array( 'sections' => array( array( 'pattern' => 'cta', 'content' => array( 'title' => "a\x00b" ) ) ) ) + $page ) ), 'bad_content' ),
			'content nested too deep'                  => array( $wrap( array( array( 'sections' => array( array( 'pattern' => 'cta', 'content' => array( 'a' => array( 'a' => array( 'a' => array( 'a' => array( 'a' => array( 'a' => array( 'a' => array( 'a' => array( 'a' => array( 'a' => 1 ) ) ) ) ) ) ) ) ) ) ) ) ) + $page ) ), 'bad_content' ),
			'a text key without a section'             => array( $wrap( array( array( 'do' => 'update_block_text', 'page' => 'about', 'key' => 'title', 'text' => 'x' ) ) ), 'bad_value' ),
			'an empty text'                            => array( $wrap( array( array( 'do' => 'update_block_text', 'page' => 'about', 'key' => 'about.hero.title', 'text' => '  ' ) ) ), 'bad_text' ),
			'a text that is not text'                  => array( $wrap( array( array( 'do' => 'update_block_text', 'page' => 'about', 'key' => 'about.hero.title', 'text' => array( 'x' ) ) ) ), 'bad_text' ),
			'a menu link with a script address'        => array( $wrap( array( array( 'do' => 'set_menu', 'items' => array( array( 'label' => 'x', 'url' => 'javascript:alert(1)' ) ) ) ) ), 'bad_url' ),
			'a menu item with a page and an address'   => array( $wrap( array( array( 'do' => 'set_menu', 'items' => array( array( 'label' => 'x', 'url' => '/a/', 'page' => 'a' ) ) ) ) ), 'bad_value' ),
			'a menu with 31 items'                     => array( $wrap( array( array( 'do' => 'set_menu', 'items' => array_fill( 0, 31, array( 'label' => 'x', 'url' => '/a/' ) ) ) ) ), 'malformed' ),
			'publish_site with an unknown field'       => array( $wrap( array( array( 'do' => 'publish_site', 'theme' => 'x' ) ) ), 'unknown_field' ),
			'publish_site with pages that is no list'  => array( $wrap( array( array( 'do' => 'publish_site', 'pages' => 'home' ) ) ), 'malformed' ),
			'publish_site with a page address in caps' => array( $wrap( array( array( 'do' => 'publish_site', 'pages' => array( 'Home' ) ) ) ), 'bad_slug' ),
			'publish_site with a child as front page'  => array( $wrap( array( array( 'do' => 'publish_site', 'front_page' => 'services/rewiring' ) ) ), 'bad_value' ),
			'publish_site with a front page of true'   => array( $wrap( array( array( 'do' => 'publish_site', 'front_page' => true ) ) ), 'bad_slug' ),
			'publish_site with a status of private'    => array( $wrap( array( array( 'do' => 'publish_site', 'status' => 'private' ) ) ), 'bad_value' ),
			'taking the site offline with a front page' => array( $wrap( array( array( 'do' => 'publish_site', 'status' => 'draft', 'front_page' => 'home' ) ) ), 'bad_value' ),
			'an undo id that is not an id'             => array( $wrap( array( array( 'do' => 'undo', 'entry' => '1; DROP TABLE' ) ) ), 'bad_value' ),
		);
		foreach ( $bad as $name => $case ) {
			check(
				'refuses ' . $name,
				static function () use ( $case, $known ): void {
					$result = WPBun_AI_Builder_Instructions::validate( $case[0], $known );
					same( false, $result['ok'] );
					truthy( in_array( $case[1], array_column( $result['errors'], 'code' ), true ), 'expected ' . $case[1] . ', got ' . implode( ', ', array_column( $result['errors'], 'code' ) ) );
					truthy( ! isset( $result['instructions'] ), 'a refused request still returned instructions' );
				}
			);
		}

		check(
			'one bad instruction refuses the whole request',
			static function () use ( $known, $wrap, $page ): void {
				$result = WPBun_AI_Builder_Instructions::validate( $wrap( array( $page, array( 'do' => 'undo', 'entry' => 'nope' ) ) ), $known );
				same( false, $result['ok'] );
				same( 'instructions.1.entry', $result['errors'][0]['at'] );
			}
		);

		check(
			'every instruction has a capability, a field list and a check',
			static function (): void {
				same( array_keys( WPBun_AI_Builder_Instructions::FIELDS ), array_keys( WPBun_AI_Builder_Instructions::CAPABILITIES ) );
				foreach ( array_keys( WPBun_AI_Builder_Instructions::FIELDS ) as $do ) {
					// The checks are in the classes the CHECKS table names (instruction-checks-design, -content, -site).
					truthy( is_callable( WPBun_AI_Builder_Instructions::CHECKS[ $do ] ?? null ), 'no check for ' . $do );
				}
			}
		);

		check(
			'the handler reads the page as it is now, refuses a page edited by hand, and never rebuilds a page to change one text',
			static function (): void {
				// Each instruction has its own class; what create_page may write to is in page-target.
				$code = wpbun_plugin_source( 'page-target' );
				truthy( strpos( $code, "'wpbun_page_was_edited'" ) !== false && strpos( $code, "! \$in['replace']" ) !== false, 'create_page does not protect hand edits' );
				$text = wpbun_plugin_source( 'instruction-update-block-text' );
				truthy( strpos( $text, "'wpbun_key_not_found'" ) !== false, 'update_block_text does not say when its target is gone' );
				truthy( strpos( $text, 'WPBun_AI_Builder_Blocks::replace_text( $page->post_content' ) !== false, 'update_block_text does not start from the current content' );
				// The header and footer are written by WPBun_AI_Builder_Site_Parts, which apply_design asks.
				truthy( strpos( wpbun_plugin_source( 'instruction-apply-design' ), 'WPBun_AI_Builder_Site_Parts::write_part( $design, $part )' ) !== false && strpos( wpbun_plugin_source( 'site-parts' ), "'kept'    => true" ) !== false, 'an edited header or footer is not kept' );
				truthy( strpos( $text, 'public function run( array $in, bool $dry )' ) !== false && strpos( $text, 'Designs::render' ) === false, 'update_block_text renders a pattern again' );
			}
		);

		check(
			'the handler has one method per instruction and checks the capability before each',
			static function (): void {
				// The runner names the class of each instruction; the class carries it out in run().
				$code = wpbun_plugin_source( 'instruction-runner' );
				same( array_keys( WPBun_AI_Builder_Instructions::FIELDS ), array_keys( WPBun_AI_Builder_Instruction_Runner::INSTRUCTIONS ), 'the runner and the protocol name different instructions' );
				foreach ( WPBun_AI_Builder_Instruction_Runner::INSTRUCTIONS as $do => $class ) {
					truthy( in_array( 'WPBun_AI_Builder_Instruction', (array) class_implements( $class ), true ), 'no handler for ' . $do );
					truthy( strpos( wpbun_plugin_source( $class ), 'public function run( array $in, bool $dry )' ) !== false, 'no handler for ' . $do );
				}
				truthy( strpos( $code, 'current_user_can( WPBun_AI_Builder_Instructions::CAPABILITIES[ $do ] )' ) !== false, 'the capability is not checked' );
				truthy( strpos( $code, 'WPBun_AI_Builder_Instructions::validate( $request' ) !== false, 'the handler does not check the request first' );
				truthy( strpos( wpbun_plugin_source( 'handler' ), 'return WPBun_AI_Builder_Instruction_Runner::handle( $request );' ) !== false, 'the handler does not hand a request to the runner' );
			}
		);
	}
);

// ---------------------------------------------------------------------- content helpers

group(
	'content: paths, templates and links',
	static function (): void {
		$data = array(
			'site'    => array( 'name' => 'Brightline', 'area' => array( 'Harlow Bay' ) ),
			'details' => array(
				'defaults' => array( 'intro' => '{name} handles {service} in {area}.' ),
				'services' => array( 'ev' => array( 'intro' => 'Chargers.' ) ),
			),
		);

		check(
			'a path reads a value, alternatives fall back, variables are filled in',
			static function () use ( $data ): void {
				$vars = array( 'name' => 'Brightline', 'service' => 'Rewiring', 'area' => 'Harlow Bay', 'slug' => 'rewiring' );
				same( 'Brightline', WPBun_AI_Builder_Content::fill( '@site.name', $data ) );
				same( 'Brightline handles Rewiring in Harlow Bay.', WPBun_AI_Builder_Content::fill( '@details.services.{slug}.intro|details.defaults.intro', $data, $vars ) );
				same( 'Chargers.', WPBun_AI_Builder_Content::fill( '@details.services.{slug}.intro|details.defaults.intro', $data, array( 'slug' => 'ev' ) + $vars ) );
				same( null, WPBun_AI_Builder_Content::fill( '@nothing.here', $data ) );
				same( array( 'a' => 'Brightline', 'b' => array( 'plain {unknown}', 3 ) ), WPBun_AI_Builder_Content::fill( array( 'a' => '@site.name', 'b' => array( 'plain {unknown}', 3 ) ), $data, $vars ) );
			}
		);

		check(
			'slugs follow the Astro rule',
			static function (): void {
				same( 'ev-charger-installation', WPBun_AI_Builder_Content::slugify( 'EV Charger Installation' ) );
				same( 'roof-repair-and-leaks', WPBun_AI_Builder_Content::slugify( 'Roof Repair & Leaks' ) );
				same( 'item', WPBun_AI_Builder_Content::slugify( '!!!' ) );
				same( array( 'a', 'a-2' ), array_column( WPBun_AI_Builder_Content::with_slugs( array( array( 'title' => 'A' ), array( 'title' => 'a' ) ) ), 'slug' ) );
			}
		);

		check(
			'links: site paths, anchors, http, mailto and tel pass; anything else becomes #',
			static function (): void {
				foreach ( array( '/contact/', '/#reviews', '#top', 'https://example.com/a?b=1', 'mailto:me@example.com', 'tel:+15550142' ) as $ok ) {
					same( $ok, WPBun_AI_Builder_Content::safe_href( $ok ) );
				}
				foreach ( array( 'javascript:alert(1)', 'JAVASCRIPT:alert(1)', 'data:text/html,x', '//evil.example/x', 'vbscript:x', "/a\" onclick=\"x", '/a b', '', null, array( '/a/' ), 'ftp://x.example/' ) as $bad ) {
					same( '#', WPBun_AI_Builder_Content::safe_href( $bad ) );
				}
			}
		);
	}
);

// ---------------------------------------------------------------------- brand colours

group(
	'brand: colours into a design',
	static function () use ( $volt ): void {
		$tokens = $volt->generated( 'tokens' );
		$picks  = array(
			'navy and orange'  => array( '#1b2a4a', '#f97316' ),
			'bright yellow'    => array( '#facc15', null ),
			'forest and coral' => array( '#166534', '#fb7185' ),
			'near black'       => array( '#0a0a0a', '#ffffff' ),
			'hot pink'         => array( '#ec4899', '#22d3ee' ),
			'short hex'        => array( '#c00', null ),
		);

		check(
			'contrast and luminance sums match known values',
			static function (): void {
				same( 21.0, round( WPBun_AI_Builder_Colour::contrast( '#000000', '#ffffff' ), 2 ) );
				same( 1.0, round( WPBun_AI_Builder_Colour::contrast( '#777777', '#777777' ), 2 ) );
				same( '#aabbcc', WPBun_AI_Builder_Colour::hex( ' ABC ' ) );
				same( null, WPBun_AI_Builder_Colour::hex( 'rgb(0,0,0)' ) );
				same( '#1a6fe0', WPBun_AI_Builder_Colour::from_hsl( ...WPBun_AI_Builder_Colour::hsl( '#1a6fe0' ) ) );
			}
		);

		foreach ( $picks as $name => $pick ) {
			check(
				"$name: every brand token keeps its luminance, and the button words still read",
				static function () use ( $tokens, $pick ): void {
					$result = WPBun_AI_Builder_Brand_Palette::apply( $tokens, $pick[0], $pick[1] );
					$expect = array_merge( $tokens['brand']['primary'], $pick[1] === null ? array() : $tokens['brand']['accent'] );
					same( $expect, array_keys( $result['changed'] ) );
					foreach ( $result['changed'] as $token => $change ) {
						same( $tokens['colors'][ $token ]['value'], $change['from'] );
						$drift = abs( WPBun_AI_Builder_Colour::luminance( $change['from'] ) - WPBun_AI_Builder_Colour::luminance( $change['to'] ) );
						truthy( $drift < 0.02, $token . ' moved in luminance by ' . round( $drift, 4 ) );
					}
					truthy( WPBun_AI_Builder_Colour::contrast( $result['colors']['button'], $result['colors']['button-ink'] ) >= 4.5, 'button words no longer read' );
					truthy( WPBun_AI_Builder_Colour::contrast( $result['colors']['button-light'], $result['colors']['button-light-ink'] ) >= 4.5, 'light button words no longer read' );
					// A token that follows another still follows it.
					same( $result['colors']['accent'], $result['colors']['button'] );
					same( $result['colors']['ink'], $result['colors']['button-ink'] );
					// Tokens outside the lists are left alone.
					same( $tokens['colors']['night']['value'], $result['colors']['night'] );
					same( $tokens['colors']['muted']['value'], $result['colors']['muted'] );
				}
			);
		}

		check(
			'no colour picked changes nothing, and the same pick twice gives the same colours',
			static function () use ( $tokens ): void {
				$none = WPBun_AI_Builder_Brand_Palette::apply( $tokens, null, null );
				same( array(), $none['changed'] );
				same( array_column( $tokens['colors'], 'value' ), array_values( $none['colors'] ) );
				same( WPBun_AI_Builder_Brand_Palette::apply( $tokens, '#166534', '#fb7185' ), WPBun_AI_Builder_Brand_Palette::apply( $tokens, '#166534', '#fb7185' ) );
				same( array(), WPBun_AI_Builder_Brand_Palette::apply( $tokens, 'not-a-colour', 'javascript:x' )['changed'] );
			}
		);

		check(
			'the tree for the global styles carries the design, the hand-written extras and the brand colours',
			static function () use ( $volt, $tokens ): void {
				$plain = WPBun_AI_Builder_Global_Styles::tree( $volt, null );
				same( array( 'settings', 'styles' ), array_keys( $plain ) );
				same( array( 'theme' ), array_keys( $plain['settings']['color']['palette'] ) );
				same( array( 'theme' ), array_keys( $plain['settings']['typography']['fontFamilies'] ) );
				same( array( 'theme' ), array_keys( $plain['settings']['spacing']['spacingSizes'] ) );
				same( '#1a6fe0', array_column( $plain['settings']['color']['palette']['theme'], 'color', 'slug' )['brand'] );
				// From design.json "theme_json", merged over the generated variation without losing its keys.
				same( '600', $plain['styles']['elements']['heading']['typography']['fontWeight'] );
				same( 'var(--wp--preset--font-family--heading)', $plain['styles']['elements']['heading']['typography']['fontFamily'] );

				$branded = WPBun_AI_Builder_Global_Styles::tree( $volt, array( 'primary' => '#166534', 'accent' => null ) );
				$colours = array_column( $branded['settings']['color']['palette']['theme'], 'color', 'slug' );
				same( WPBun_AI_Builder_Brand_Palette::apply( $tokens, '#166534', null )['colors']['brand'], $colours['brand'] );
				truthy( $colours['brand'] !== '#1a6fe0', 'the brand colour did not change' );
				same( '#fdd835', $colours['accent'] );
				same( $plain['styles'], $branded['styles'] );
			}
		);
	}
);

// ---------------------------------------------------------------------- the wp-admin screen

group(
	'admin: the Build with AI screen',
	static function () use ( $repo, $wordpress, $plugin, $short ): void {
		$admin_files = array_values(
			array_filter(
				files_in( $plugin . '/includes', '/\.php$/' ),
				static function ( string $file ): bool {
					// The doors of the screen, the classes they hand on to, and the views that hold the markup.
					return preg_match( '/(class-wpbun-ai-builder-(admin(-[a-z]+)*|ajax-(reply|build|brand|site)|brand-fields|content-provider|sample-content-provider)\.php|\/admin\/views\/[a-z-]+\.php)$/', $file ) === 1;
				}
			)
		);
		$ajax        = wpbun_plugin_source( 'admin-ajax' );
		// The door hands every action on: the requests of a build, of the logo and colours, and of the built site.
		$ajax_work   = wpbun_plugin_source( 'ajax-reply' ) . wpbun_plugin_source( 'ajax-build' ) . wpbun_plugin_source( 'ajax-brand' ) . wpbun_plugin_source( 'ajax-site' );
		$scripts     = array( wpbun_plugin_asset( 'admin.js' ), wpbun_plugin_asset( 'editor-panel.js' ) );

		// The body of a method of a class file, by name.
		$method = static function ( string $code, string $name ): string {
			if ( preg_match( '/function ' . preg_quote( $name, '/' ) . '\s*\([^)]*\)[^{]*\{(.*?)\n\t\}\n/s', $code, $m ) !== 1 ) {
				throw new RuntimeException( 'no method ' . $name . '()' );
			}

			return $m[1];
		};

		check(
			'every admin action checks a nonce and a capability before it reads anything',
			static function () use ( $ajax, $ajax_work, $method ): void {
				truthy( preg_match( "/const ACTIONS = array\((.*?)\);/s", $ajax, $block ) === 1, 'no ACTIONS list' );
				preg_match_all( "/'(wpbun_ai_builder_[a-z_]+)'\s*=>\s*'([a-z_]+)'/", $block[1], $actions, PREG_SET_ORDER );
				truthy( count( $actions ) >= 6, 'fewer actions than the screen uses' );

				// The guard is WPBun_AI_Builder_Ajax_Guard's: the nonce first, then the capability, each ending the request.
				$shared = $method( wpbun_plugin_source( 'ajax-guard' ), 'referer' );
				truthy( strpos( $shared, 'check_ajax_referer( $nonce' ) !== false, 'guard() checks no nonce' );
				truthy( strpos( $shared, 'self::capability( $capability );' ) !== false && strpos( wpbun_plugin_source( 'ajax-guard' ), 'if ( ! current_user_can( $capability ) ) {' ) !== false, 'guard() checks no capability' );
				truthy( strpos( $shared, 'check_ajax_referer(' ) < strpos( $shared, 'self::capability(' ), 'the capability is checked before the nonce' );
				truthy( strpos( $ajax . $ajax_work, 'wp_ajax_nopriv' ) === false, 'an action is open to visitors who are not signed in' );

				$needs = array( 'logo_mark' => 'upload_files' );
				foreach ( $actions as $action ) {
					// The door's method only hands on; the method it hands on to asks the shared guard before anything else.
					$door = trim( $method( $ajax, $action[2] ) );
					truthy( 1 === preg_match( '/^WPBun_AI_Builder_Ajax_(Build|Brand|Site)::' . $action[2] . '\(\);$/', $door ), $action[1] . ' does more in the door than hand on' );
					$body  = ltrim( $method( $ajax_work, $action[2] ) );
					$needs_cap = $needs[ $action[2] ] ?? 'manage_options';
					truthy( strpos( $body, "WPBun_AI_Builder_Ajax_Guard::referer( WPBun_AI_Builder_Admin_Ajax::NONCE, '" . $needs_cap . "' );" ) === 0, $action[1] . ' does not start with the guard for ' . $needs_cap );
				}
				// Only what add_action registers from the list can be called: no second way in.
				same( 1, substr_count( $ajax, 'add_action(' ), 'add_action calls in the AJAX class' );
			}
		);

		check(
			'request data is read in one place, after the guard, and never outside the AJAX class',
			static function () use ( $admin_files, $ajax_work, $short ): void {
				foreach ( $admin_files as $file ) {
					$code = '';
					foreach ( token_get_all( (string) file_get_contents( $file ) ) as $token ) {
						$code .= is_array( $token ) ? ( in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ? '' : $token[1] ) : $token;
					}
					truthy( preg_match( '/\$_(REQUEST|COOKIE|FILES|SERVER)\b/', $code ) !== 1, $short( $file ) . ' reads $_REQUEST, $_COOKIE, $_FILES or $_SERVER' );
					$name = basename( $file );
					if ( $name === 'class-wpbun-ai-builder-ajax-reply.php' || $name === 'class-wpbun-ai-builder-ajax-build.php' ) {
						same( $name === 'class-wpbun-ai-builder-ajax-reply.php' ? 2 : 1, substr_count( $code, '$_POST' ), '$_POST in the AJAX classes (field() twice, start() once)' );
						truthy( strpos( $code, '$_GET' ) === false, 'the AJAX class reads $_GET' );
					} elseif ( $name === 'class-wpbun-ai-builder-admin.php' ) {
						truthy( strpos( $code, '$_POST' ) === false, $short( $file ) . ' reads $_POST' );
						same( 2, substr_count( $code, '$_GET' ), '$_GET in the admin class (the view, read through sanitize_key)' );
						truthy( strpos( $code, "sanitize_key( wp_unslash( \$_GET['view'] ) )" ) !== false, 'the view is not sanitised' );
					} else {
						truthy( preg_match( '/\$_(POST|GET)\b/', $code ) !== 1, $short( $file ) . ' reads the request itself' );
					}
				}
				truthy( strpos( $ajax_work, 'wp_unslash( $_POST )' ) !== false && strpos( $ajax_work, 'WPBun_AI_Builder_Admin_Brief::clean(' ) !== false, 'start() does not hand the form to clean()' );
			}
		);

		check(
			'no unescaped output in the admin files',
			static function () use ( $admin_files, $short ): void {
				$safe = array( 'esc_html', 'esc_attr', 'esc_url', 'esc_textarea' );
				foreach ( $admin_files as $file ) {
					$tokens = token_get_all( (string) file_get_contents( $file ) );
					$code   = '';
					foreach ( $tokens as $i => $token ) {
						$code .= is_array( $token ) ? ( in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML ), true ) ? '' : $token[1] ) : $token;
						if ( ! is_array( $token ) || ! in_array( $token[0], array( T_ECHO, T_OPEN_TAG_WITH_ECHO ), true ) ) {
							continue;
						}
						$next = null;
						for ( $j = $i + 1; isset( $tokens[ $j ] ); $j++ ) {
							if ( ! is_array( $tokens[ $j ] ) || ! in_array( $tokens[ $j ][0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
								$next = $tokens[ $j ];
								break;
							}
						}
						// Markup that was escaped where it was made: in a class, what a view of this folder drew; in a view,
						// a value named `…_html` (the rule of the views, docs/wordpress-builder/refactor-plan.md).
						$made = false;
						if ( is_array( $next ) && false !== strpos( $file, '/views/' ) ) {
							$made = T_VARIABLE === $next[0] && '_html' === substr( $next[1], -5 );
							$made = $made || T_VARIABLE === $next[0] && '$view' === $next[1] && 1 === preg_match( '/^\[\s*\'[a-z_]+_html\'\s*\]/', ltrim( substr( implode( '', array_map( static function ( $t ) { return is_array( $t ) ? $t[1] : $t; }, array_slice( $tokens, $j + 1, 6 ) ) ), 0, 60 ) ) );
						} elseif ( is_array( $next ) ) {
							$made = T_STRING === $next[0] && in_array( $next[1], array( 'WPBun_AI_Builder_Admin_Views', 'WPBun_AI_Builder_Brand_Fields' ), true );
						}
						truthy( $made || ( is_array( $next ) && $next[0] === T_STRING && in_array( $next[1], $safe, true ) ), $short( $file ) . ':' . $token[2] . ' echoes something that is not escaped' );
					}
					// The other ways to print: translated text without escaping, print and printf.
					truthy( preg_match( '/(?<![a-z_])(_e|_ex|printf|vprintf|print_r|var_dump)\s*\(|\bprint\s/', $code ) !== 1, $short( $file ) . ' prints without escaping (_e, print, printf)' );
				}
			}
		);

		check(
			'the markup has no inline event handler, no inline style and no script; the scripts build no HTML from text',
			static function () use ( $admin_files, $scripts, $plugin, $short ): void {
				foreach ( $admin_files as $file ) {
					$html = '';
					foreach ( token_get_all( (string) file_get_contents( $file ) ) as $token ) {
						$html .= is_array( $token ) && $token[0] === T_INLINE_HTML ? $token[1] : ' ';
					}
					truthy( preg_match( '/\son[a-z]+\s*=/i', $html ) !== 1, $short( $file ) . ' has an inline event handler' );
					truthy( preg_match( '/\sstyle\s*=/i', $html ) !== 1, $short( $file ) . ' has an inline style' );
					truthy( preg_match( '/<script\b|javascript:/i', $html ) !== 1, $short( $file ) . ' has a script in its markup' );
				}
				foreach ( $scripts as $file ) {
					$code = (string) file_get_contents( $file );
					foreach ( array( 'innerHTML', 'outerHTML', 'insertAdjacentHTML', 'document.write', 'eval(', 'new Function', 'setTimeout( \'', 'setTimeout( "', 'dangerouslySetInnerHTML' ) as $banned ) {
						truthy( strpos( $code, $banned ) === false, $short( $file ) . ' uses ' . $banned );
					}
					truthy( preg_match( '/\balert\s*\(|\bconfirm\s*\(|\bprompt\s*\(/', $code ) !== 1, $short( $file ) . ' uses alert, confirm or prompt' );
					truthy( preg_match( '#(src|href)\s*=\s*[\'"]https?://#', $code ) !== 1, $short( $file ) . ' loads something from another site' );
				}
				// The builder's screen is drawn with admin-tw.css (admin.css is gone): no @import, no expression, and a
				// url() only to a data: picture or the plugin's own fonts.
				$css = (string) file_get_contents( wpbun_plugin_asset( 'admin-tw.css' ) );
				truthy( preg_match( '/@import|expression\s*\(/i', $css ) !== 1, 'admin-tw.css imports a file or runs an expression' );
				preg_match_all( '/url\(\s*["\']?([^"\')]*)/i', $css, $urls );
				foreach ( $urls[1] as $url ) {
					truthy( 0 === strpos( $url, 'data:' ) || 1 === preg_match( '#^\.\./fonts/[a-z0-9-]+\.woff2$#', $url ), 'admin-tw.css loads ' . $url );
				}
			}
		);

		check(
			'the scripts are valid JavaScript (node --check, when node is on this machine)',
			static function () use ( $scripts, $short ): void {
				$output = array();
				$code   = 1;
				exec( 'node --version 2>&1', $output, $code );
				if ( $code !== 0 ) {
					echo "        (node not found: not checked)\n";

					return;
				}
				foreach ( $scripts as $file ) {
					$output = array();
					exec( 'node --check ' . escapeshellarg( $file ) . ' 2>&1', $output, $code );
					truthy( $code === 0, $short( $file ) . ': ' . implode( ' ', $output ) );
				}
			}
		);

		check(
			'every sentence the script shows is given by PHP, and PHP gives none the script does not use',
			static function () use ( $plugin, $method ): void {
				// The sentences are WPBun_AI_Builder_Admin_Strings, a method for each step; the door hands all() to the script.
				truthy( false !== strpos( wpbun_plugin_source( 'admin-script-data' ), "'strings'   => WPBun_AI_Builder_Admin_Strings::all()," ), 'the script is not given the sentences' );
				$php = wpbun_plugin_source( 'admin-strings' );
				preg_match_all( "/^\t\t\t'([A-Za-z]+)'\s*=>/m", $php, $given );
				preg_match_all( '/\bS\.([A-Za-z]+)\b/', (string) file_get_contents( wpbun_plugin_asset( 'admin.js' ) ), $used );
				$given = array_values( array_unique( $given[1] ) );
				$used  = array_values( array_unique( $used[1] ) );
				sort( $given );
				sort( $used );
				same( array(), array_values( array_diff( $used, $given ) ), 'used by admin.js, missing in strings()' );
				same( array(), array_values( array_diff( $given, $used ) ), 'in strings(), not used by admin.js' );
			}
		);

		check(
			'the search behind Other… lists every kind once: no pill again, in the same or nearly the same words, A to Z',
			static function () use ( $plugin ): void {
				// The class needs two constants of WordPress, so it is asked in a PHP of its own.
				// The door hands on to the class that reads the lists, which keeps them in the build's memory.
				$code   = 'define( "ABSPATH", "/" ); define( "WPBUN_AI_BUILDER_DIR", $argv[1] ); require $argv[5]; require $argv[4]; require $argv[3]; require $argv[7]; require $argv[6]; require $argv[2]; echo json_encode( WPBun_AI_Builder_Admin_Brief::business_options() );';
				$output = array();
				$status = 1;
				exec( escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $code ) . ' ' . escapeshellarg( $plugin ) . ' ' . escapeshellarg( wpbun_plugin_class_file( 'admin-brief' ) ) . ' ' . escapeshellarg( wpbun_plugin_class_file( 'assets' ) ) . ' ' . escapeshellarg( wpbun_plugin_class_file( 'text' ) ) . ' ' . escapeshellarg( wpbun_plugin_class_file( 'options' ) ) . ' ' . escapeshellarg( wpbun_plugin_class_file( 'brief-data' ) ) . ' ' . escapeshellarg( wpbun_plugin_class_file( 'build-memory' ) ) . ' 2>&1', $output, $status );
				$options = json_decode( implode( "\n", $output ), true );
				truthy( 0 === $status && is_array( $options ), 'business_options() did not run: ' . implode( ' ', $output ) );

				$data  = read_json( wpbun_plugin_asset( 'admin-brief-data.json' ) );
				$types = array_values( array_filter( $options, static fn ( array $o ): bool => '' === $o['kind'] ) );
				$pills = array_values( array_filter( $options, static fn ( array $o ): bool => '' !== $o['kind'] ) );
				same( array_column( $data['kinds'], 'key' ), array_column( $pills, 'kind' ), 'the pills, in the app\'s order' );
				same( array_column( $data['kinds'], 'label' ), array_column( $pills, 'label' ), 'the labels of the pills' );

				$labels = array_column( $types, 'label' );
				$lower  = array_map( 'mb_strtolower', $labels );
				same( count( $lower ), count( array_unique( $lower ) ), 'a kind is in the list twice' );
				$sorted = $lower;
				sort( $sorted, SORT_STRING );
				same( $sorted, $lower, 'the list is not A to Z' );

				// No name of a pill ("Spa or beauty salon" is spa and beauty salon) is a kind of the list too.
				$names = array();
				foreach ( $pills as $pill ) {
					foreach ( explode( ' or ', mb_strtolower( $pill['label'] ) ) as $name ) {
						$names[] = trim( $name );
					}
				}
				foreach ( $labels as $label ) {
					same( array(), array_values( array_intersect( array_map( 'trim', explode( ' or ', mb_strtolower( $label ) ) ), $names ) ), $label . ' repeats a pill' );
				}

				// Every type of the app is still reachable: in the list, or as a search word of the pill that stands in.
				$reach = array_merge( $labels, ...array_column( $pills, 'also' ) );
				foreach ( $data['types'] as $type ) {
					truthy( in_array( $type['label'], $reach, true ) || in_array( $type['label'], array_column( $pills, 'label' ), true ), $type['label'] . ' cannot be found any more' );
					truthy( ! in_array( $type['label'], $labels, true ) || in_array( $type['type'], array_column( $types, 'type' ), true ), $type['label'] . ' lost its type' );
				}
				truthy( count( $types ) >= 60 && count( $types ) < count( $data['types'] ), 'the list is ' . count( $types ) . ' long' );

				// The old names of the posted fields are still what the screen sends and the server reads.
				// The markup of the form is in the views of the folder, a file for each step.
				$flow  = wpbun_plugin_source( 'admin-flow' );
				foreach ( files_in( $plugin . '/includes/admin/views', '/^flow[a-z-]*\.php$/' ) as $view ) {
					$flow .= (string) file_get_contents( $view );
				}
				// The kind of business is read by the class the brief's check hands it to.
				$brief = wpbun_plugin_source( 'brief-business' );
				truthy( strpos( wpbun_plugin_source( 'brief-cleaner' ), 'WPBun_AI_Builder_Brief_Business::clean(' ) !== false, 'the check of the brief does not read the kind of business' );
				foreach ( array( 'business_pick', 'business_type', 'business_other' ) as $field ) {
					truthy( strpos( $flow, 'name="' . $field . '"' ) !== false, 'the screen does not send ' . $field );
					truthy( strpos( $brief, "\$raw['" . $field . "']" ) !== false, 'the server does not read ' . $field );
				}
				truthy( strpos( $flow, 'More…' ) === false && strpos( $flow, 'Something else' ) === false && substr_count( $flow, "'Other…'" ) === 1, 'the screen has more than the one control, Other…' );
				truthy( substr_count( $flow, 'role="combobox"' ) === 1 && substr_count( $flow, 'role="listbox"' ) === 1 && strpos( $flow, 'aria-live="polite" data-business-count' ) !== false, 'the search is not a combobox with a listbox and a live count' );
			}
		);

		check(
			'the words of a build come through the content provider interface, and the sample one fills it',
			static function () use ( $plugin ): void {
				$interface = wpbun_plugin_source( 'content-provider' );
				$sample    = wpbun_plugin_source( 'sample-content-provider' );
				// The steps of the plan pick the provider; the door hands provider() on to them.
				$plan      = wpbun_plugin_source( 'build-steps' );
				truthy( strpos( wpbun_plugin_source( 'admin-plan' ), 'WPBun_AI_Builder_Build_Steps::provider(' ) !== false, 'the plan does not ask its steps for the provider' );
				truthy( strpos( $interface, 'interface WPBun_AI_Builder_Content_Provider' ) !== false, 'no interface' );
				truthy( strpos( $sample, 'implements WPBun_AI_Builder_Content_Provider' ) !== false, 'the sample provider does not implement it' );
				preg_match_all( '/public function ([a-z_]+)\(/', $interface, $wanted );
				same( array( 'id', 'note', 'site', 'pages', 'menu' ), $wanted[1] );
				foreach ( $wanted[1] as $name ) {
					truthy( strpos( $sample, 'public function ' . $name . '(' ) !== false, 'the sample provider has no ' . $name . '()' );
				}
				truthy( strpos( $plan, "apply_filters( 'wpbun_ai_builder_content_provider'" ) !== false, 'the provider cannot be swapped' );
				same( 1, substr_count( $plan, 'new WPBun_AI_Builder_Sample_Content_Provider()' ), 'the sample provider is named in more than one place' );
				// Nothing but the plan asks a provider for words, and nothing in the admin calls the handler around it.
				foreach ( array( 'admin', 'admin-ajax', 'ajax-reply', 'ajax-build', 'ajax-brand', 'ajax-site', 'admin-flow', 'admin-status', 'admin-views', 'admin-script-data', 'admin-strings', 'brand-fields', 'admin-brief', 'brief-data', 'brief-cleaner', 'brief-business', 'brief-brand', 'brief-social', 'brief-validators', 'brief-store', 'build-status', 'built-pages' ) as $name ) {
					$code = wpbun_plugin_source( $name );
					truthy( strpos( $code, 'Sample_Content_Provider' ) === false, $name . ' names the sample provider' );
					truthy( strpos( $code, 'WPBun_AI_Builder_Handler::handle' ) === false, $name . ' calls the handler without the plan' );
				}
			}
		);
	}
);

// ---------------------------------------------------------------------- what a real WordPress showed (round two)

group(
	'runtime: what the first run in WordPress found',
	static function () use ( $plugin, $theme, $short ): void {
		check(
			'the editor comparison itself: a block as core saves it passes, the round-one mistakes are caught',
			static function (): void {
				$good = '<!-- wp:group {"tagName":"section","metadata":{"name":"Hero","wpbun":"home.hero"},"align":"full","className":"wpbun-section","layout":{"type":"default"},"anchor":"top"} -->' . "\n"
					. '<section id="top" class="wp-block-group alignfull wpbun-section"><!-- wp:heading {"level":1,"className":"big","metadata":{"wpbun":"home.hero.title"}} -->' . "\n"
					. '<h1 class="wp-block-heading big">Tom &amp; Jerry&#039;s</h1>' . "\n" . '<!-- /wp:heading -->' . "\n\n"
					. '<!-- wp:list {"className":"ticks"} -->' . "\n" . '<ul class="wp-block-list ticks"><!-- wp:list-item -->' . "\n" . '<li>One</li>' . "\n" . '<!-- /wp:list-item --></ul>' . "\n" . '<!-- /wp:list -->' . "\n\n"
					. '<!-- wp:image {"id":7,"sizeSlug":"full","linkDestination":"none","className":"cover"} -->' . "\n"
					. '<figure class="wp-block-image size-full cover"><img src="https://example.test/a.jpg" alt="" class="wp-image-7"/></figure>' . "\n" . '<!-- /wp:image -->' . "\n\n"
					. '<!-- wp:buttons -->' . "\n" . '<div class="wp-block-buttons"><!-- wp:button {"className":"arrow"} -->' . "\n"
					. '<div class="wp-block-button arrow"><a class="wp-block-button__link wp-element-button" href="/contact/">Call</a></div>' . "\n" . '<!-- /wp:button --></div>' . "\n" . '<!-- /wp:buttons -->' . "\n\n"
					. '<!-- wp:site-title /--></section>' . "\n" . '<!-- /wp:group -->';
				$found = wpbun_test_editor_problems( $good );
				same( array(), $found['problems'] );
				same( array(), $found['unchecked'] );
				same( 8, $found['checked'] );

				// The same with the filter WordPress runs for users without unfiltered_html: a space before "/>".
				same( array(), wpbun_test_editor_problems( str_replace( 'class="wp-image-7"/>', 'class="wp-image-7" />', $good ) )['problems'] );

				$wrong = array(
					'a list without wp-block-list'       => str_replace( 'class="wp-block-list ticks"', 'class="ticks"', $good ),
					'an id that is not in the attributes' => str_replace( ',"anchor":"top"', '', $good ),
					'a class that is not in the attributes' => str_replace( 'wp-block-heading big', 'wp-block-heading big extra', $good ),
					'a heading tag of another level'     => str_replace( array( '<h1 ', '</h1>' ), array( '<h2 ', '</h2>' ), $good ),
					'a picture without its id class'     => str_replace( ' class="wp-image-7"', '', $good ),
					'a button link without its classes'  => str_replace( 'wp-block-button__link wp-element-button', 'wp-block-button__link', $good ),
					'text outside a block'               => $good . "\n\n<p>loose</p>",
				);
				foreach ( $wrong as $what => $markup ) {
					truthy( 1 === count( wpbun_test_editor_problems( $markup )['problems'] ), $what . ' was not caught (or caught more than once)' );
				}
				// A block this file has no rule for is reported as not checked, never as fine.
				same( array( 'core/cover' ), array_keys( wpbun_test_editor_problems( '<!-- wp:cover -->' . "\n" . '<div class="wp-block-cover"></div>' . "\n" . '<!-- /wp:cover -->' )['unchecked'] ) );
			}
		);

		foreach ( WPBun_AI_Builder_Designs::all() as $design ) {
			check(
				$design->slug() . ': every pattern and every page is what the block editor would save (no "invalid content")',
				static function () use ( $design ): void {
					$site      = $design->sample_site();
					$photos    = WPBun_AI_Builder_Designs::bundled_photos( $design );
					$problems  = array();
					$unchecked = array();
					$checked   = 0;
					$look      = static function ( string $where, string $markup ) use ( &$problems, &$unchecked, &$checked ): void {
						$found      = wpbun_test_editor_problems( $markup );
						$checked   += $found['checked'];
						$unchecked += $found['unchecked'];
						foreach ( $found['problems'] as $problem ) {
							$problems[] = $where . ': ' . $problem;
						}
					};
					foreach ( $design->patterns() as $name ) {
						$sample = $design->sample( $name );
						// As the inserter gets it, and as a page gets it (key and anchor).
						$look( $name, WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos )['markup'] );
						$look( $name, WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $site, $photos, 'page.' . $name, 'part-' . $name )['markup'] );
						// And with nothing to show: what is left must still be valid.
						$empty = WPBun_AI_Builder_Designs::render( $design, $name, array(), array(), $photos, 'page.' . $name )['markup'];
						if ( '' !== $empty ) {
							$look( $name . ' (empty)', $empty );
						}
					}
					foreach ( $design->plan() as $page ) {
						foreach ( $page['sections'] as $section ) {
							$look( $page['slug'], WPBun_AI_Builder_Designs::render( $design, $section['pattern'], $section['content'], $site, $photos, $section['key'], $section['anchor'] ?? '' )['markup'] );
						}
					}
					same( array(), array_slice( array_values( array_unique( $problems ) ), 0, 8 ) );
					same( array(), $unchecked, 'blocks the comparison has no rule for (add the rule to tests/lib/core-blocks.php)' );
					truthy( $checked > 100, 'only ' . $checked . ' blocks were compared' );
				}
			);
		}

		check_with(
			$theme,
			'theme: every block of every template and part is what the block editor would save',
			static function () use ( $theme, $short ): void {
				$problems = array();
				foreach ( files_in( $theme, '/\.html$/' ) as $file ) {
					$found = wpbun_test_editor_problems( (string) file_get_contents( $file ) );
					foreach ( $found['problems'] as $problem ) {
						$problems[] = $short( $file ) . ': ' . $problem;
					}
					same( array(), $found['unchecked'], $short( $file ) . ' has blocks the comparison has no rule for' );
				}
				same( array(), $problems );
			}
		);

		check(
			'a section with an anchor carries it in the block attributes and as the id; a list has the class wp-block-list',
			static function (): void {
				$h      = new WPBun_AI_Builder_Pattern( array(), array(), static function (): array { return array(); }, 'home.hero', 'our-work' );
				$markup = $h->section( 'x', 'Hero', array( $h->bullets( array( 'One', 'Two' ), 'ticks' ), $h->bullets( array( 'Three' ) ) ) );
				$blocks = WPBun_AI_Builder_Blocks::check( $markup )['blocks'];
				same( 'our-work', $blocks[0]['attrs']['anchor'] ?? null );
				truthy( strpos( $markup, '<section id="our-work" class="wp-block-group alignfull wpbun-section x">' ) !== false, 'the section tag is not as expected' );
				truthy( strpos( $markup, '<ul class="wp-block-list ticks">' ) !== false && strpos( $markup, '<ul class="wp-block-list">' ) !== false, 'a list is written without wp-block-list' );
				$plain = new WPBun_AI_Builder_Pattern( array(), array(), static function (): array { return array(); } );
				truthy( ! isset( WPBun_AI_Builder_Blocks::check( $plain->section( 'x', 'Hero', array( $plain->text( 'Words' ) ) ) )['blocks'][0]['attrs']['anchor'] ), 'a section without an anchor has an anchor attribute' );
			}
		);

		check(
			'upload functions are loaded before they are used (wp_tempnam does not exist outside wp-admin)',
			static function () use ( $plugin ): void {
				$code = wpbun_plugin_source( 'media' );
				truthy( strpos( $code, "require_once ABSPATH . 'wp-admin/includes/file.php';" ) !== false, 'file.php is never loaded' );
				// Every function that calls wp_tempnam or media_handle_sideload loads them first.
				preg_match_all( '/function ([a-z_]+)\([^{]*\{(.*?)\n\t\}/s', $code, $functions, PREG_SET_ORDER );
				$seen = 0;
				foreach ( $functions as $function ) {
					foreach ( array( 'wp_tempnam(', 'media_handle_sideload(' ) as $call ) {
						$at = strpos( $function[2], $call );
						if ( $at === false ) {
							continue;
						}
						++$seen;
						$loaded = strpos( $function[2], 'self::load_upload_functions();' );
						truthy( $loaded !== false && $loaded < $at, $function[1] . '() calls ' . $call . ') before the upload functions are loaded' );
					}
				}
				truthy( $seen >= 3, 'the calls were not found; has the file changed shape?' );
			}
		);

		check(
			'the handler: one failing step keeps the answer, undo puts the fingerprint back, publishing a draft needs publish_pages',
			static function () use ( $plugin ): void {
				// The loop is the runner's; create_page, update_block_text and undo each have their class.
				truthy( preg_match( '/try \{\s*\$outcome = \( new \$class\(\) \)->run\(.*?\} catch \( Throwable \$e \) \{.*?wpbun_step_failed/s', wpbun_plugin_source( 'instruction-runner' ) ) === 1, 'a PHP error inside a step is not caught' );
				$pages = wpbun_plugin_source( 'instruction-create-page' ) . wpbun_plugin_source( 'instruction-update-block-text' );
				same( 1, substr_count( wpbun_plugin_source( 'instruction-create-page' ), "'hash'    => " ), 'create_page must keep the earlier fingerprint for undo' );
				same( 2, substr_count( $pages, "'hash'    => " ), 'create_page and update_block_text must both keep the earlier fingerprint for undo' );
				truthy( preg_match( '/function restore_post\(.*?META_HASH, \$undo\[\'hash\'\]/s', wpbun_plugin_source( 'undo-restorer' ) ) === 1, 'undo does not put the fingerprint back' );
				truthy( strpos( wpbun_plugin_source( 'page-target' ), "\$goes_live && ! current_user_can( 'publish_pages' )" ) !== false, 'publishing an existing draft is not checked against publish_pages' );
				// The stored names are WPBun_AI_Builder_Options' now (Plugin::META_SENT is the same name).
				truthy( substr_count( $pages . wpbun_plugin_source( 'undo-restorer' ), 'WPBun_AI_Builder_Options::META_SENT' ) >= 4, 'the fingerprint of the sent content is not kept, compared and cleared' );
			}
		);

		check(
			'global styles: the fingerprint of a tree does not depend on the order of its keys',
			static function (): void {
				$a = array( 'settings' => array( 'color' => array( 'palette' => array( 'theme' => array( array( 'slug' => 'a', 'color' => '#111111' ), array( 'slug' => 'b', 'color' => '#222222' ) ) ) ) ), 'version' => 3 );
				$b = array( 'version' => 3, 'settings' => array( 'color' => array( 'palette' => array( 'theme' => array( array( 'color' => '#111111', 'slug' => 'a' ), array( 'slug' => 'b', 'color' => '#222222' ) ) ) ) ) );
				same( WPBun_AI_Builder_Global_Styles::fingerprint( $a ), WPBun_AI_Builder_Global_Styles::fingerprint( $b ) );
				// The order of a list (the palette) does count.
				$c = $a;
				$c['settings']['color']['palette']['theme'] = array_reverse( $c['settings']['color']['palette']['theme'] );
				truthy( WPBun_AI_Builder_Global_Styles::fingerprint( $a ) !== WPBun_AI_Builder_Global_Styles::fingerprint( $c ), 'a reordered palette has the same fingerprint' );
			}
		);

		check(
			'the test hook is not in the plugin (and, with the in-WordPress suite, every step it runs exists)',
			static function () use ( $plugin ): void {
				// The in-WordPress suite (in-wordpress.sh) is not part of this repository; when it is there, it is checked.
				if ( is_file( __DIR__ . '/in-wordpress.sh' ) ) {
					$script = (string) file_get_contents( __DIR__ . '/in-wordpress.sh' );
					preg_match_all( '/^step ([0-9a-z-]+)/m', $script, $steps );
					truthy( count( $steps[1] ) >= 12, 'the script runs too few steps' );
					foreach ( array_unique( $steps[1] ) as $step ) {
						truthy( is_file( __DIR__ . '/in-wordpress/steps/' . $step . '.php' ), 'there is no step ' . $step );
					}
					foreach ( glob( __DIR__ . '/in-wordpress/steps/*.php' ) as $file ) {
						truthy( in_array( basename( $file, '.php' ), $steps[1], true ), basename( $file ) . ' is never run by in-wordpress.sh' );
					}
				}
				foreach ( files_in( $plugin, '/\.php$/' ) as $file ) {
					truthy( strpos( (string) file_get_contents( $file ), 'wpbun_test' ) === false, basename( $file ) . ' names the test hook' );
				}
			}
		);
	}
);

// ---------------------------------------------------------------------- the Tailwind shape (round two, styling)

group(
	'styling: one built stylesheet for a design',
	static function () use ( $repo, $plugin, $short ): void {
		foreach ( WPBun_AI_Builder_Designs::all() as $slug => $design ) {
			$dir      = wpbun_test_repository() . '/' . $slug; // the source files; the design itself is the installed one
			$tailwind = $design->manifest()['tailwind'] ?? null;
			if ( ! is_array( $tailwind ) || ! is_file( $dir . '/design.css' ) ) {
				continue; // a design that still runs on its interim style.css
			}
			$photos = WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' );
			$markup = static function ( string $name ) use ( $design, $photos ): string {
				$sample = $design->sample( $name );

				return WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $design->sample_site(), $photos )['markup'];
			};

			check(
				"$slug: every pattern is in the Tailwind shape, and none still uses a class of the interim stylesheet",
				static function () use ( $design, $tailwind, $dir, $markup ): void {
					$listed = $tailwind['patterns'];
					$all    = $design->patterns();
					sort( $listed );
					sort( $all );
					same( $all, $listed, 'design.json "tailwind.patterns" against the design\'s patterns' );
					// A design's hooks are named after its last word: local-service-volt writes `wpbun-volt-…`.
					$words  = explode( '-', $design->slug() );
					$prefix = 'wpbun-' . end( $words ) . '-';
					foreach ( $all as $name ) {
						preg_match_all( '/class="([^"]+)"/', $markup( $name ), $m );
						$own = 0;
						foreach ( array_unique( explode( ' ', implode( ' ', $m[1] ) ) ) as $class ) {
							if ( strpos( $class, 'wpbun-' ) === 0 ) {
								// Round 5: the carousel and the field row are hooks of the plugin itself (assets/view.js, WPBun_AI_Builder_Dynamic), shared by every design.
								// The post list and the card title are hooks the theme's own templates use too (hello-wpbun/templates/index.html).
								// Round 10: the Sitemap page's list is drawn by the plugin where a group carries wpbun-sitemap-auto (WPBun_AI_Builder_Seo_Sitemap_Page).
								truthy( $class === 'wpbun-section' || in_array( $class, array( 'wpbun-carousel', 'wpbun-carousel-track', 'wpbun-carousel-auto', 'wpbun-field', 'wpbun-posts', 'wpbun-card-title', 'wpbun-sitemap-auto' ), true ) || strpos( $class, $prefix ) === 0, $name . ': ' . $class . ' is a class of the interim stylesheet (BEM, `__`), not a hook of this design' );
								truthy( strpos( $class, '__' ) === false, $name . ': ' . $class . ' is written the interim way' );
							} elseif ( $class !== '' && preg_match( '/^(wp-|align|size-|has-|is-)/', $class ) !== 1 ) {
								++$own;
							}
						}
						truthy( $own > 0, $name . ' carries no class of the Astro design' );
					}
				}
			);

			check_with(
				$dir . '/tailwind.css',
				"$slug: design.css has a rule for every class the patterns carry",
				static function () use ( $design, $dir, $markup ): void {
					$css     = (string) file_get_contents( $dir . '/design.css' );
					$entry   = (string) file_get_contents( $dir . '/tailwind.css' ) . ( is_file( $dir . '/view.js' ) ? (string) file_get_contents( $dir . '/view.js' ) : '' );
					$missing = array();
					foreach ( $design->patterns() as $name ) {
						preg_match_all( '/class="([^"]+)"/', $markup( $name ), $m );
						foreach ( array_unique( explode( ' ', implode( ' ', $m[1] ) ) ) as $class ) {
							if ( $class === '' || preg_match( '/^(wp-|align|size-|has-|is-)/', $class ) === 1 ) {
								continue;
							}
							// As Tailwind writes a class in a selector: every character outside [A-Za-z0-9_-] escaped.
							$selector = '.' . preg_replace( '/([^a-zA-Z0-9_-])/', '\\\\$1', $class );
							if ( strpos( $css, $selector ) !== false ) {
								continue;
							}
							// A name other rules hang on (`group`, a section's or a part's hook) has no rule of its own, but is
							// named in the entry file or found by the view script.
							if ( $class === 'group' || $class === 'wpbun-section' || strpos( $entry, $class ) !== false ) {
								continue;
							}
							$missing[ $class ] = $name;
						}
					}
					same( array(), $missing, 'classes with no rule in design.css (rebuild it: node tools/build-design-css.mjs ' . $design->slug() . ')' );
				}
			);

			check_with(
				$dir . '/tailwind.css',
				"$slug: design.css is the build of the entry file and the patterns (the build script's --check, when Tailwind is on this machine)",
				static function () use ( $repo, $slug ): void {
					$modules = getenv( 'WPBUN_TAILWIND_MODULES' ) ?: $repo . '/resources/builder-starter/astro';
					$output  = array();
					$code    = 1;
					exec( 'node --version 2>&1', $output, $code );
					if ( $code !== 0 || ! is_file( $modules . '/node_modules/tailwindcss/package.json' ) ) {
						echo "        (node or Tailwind not found: not checked; set WPBUN_TAILWIND_MODULES to a folder that has the starter's packages)\n";

						return;
					}
					$output = array();
					exec( 'node ' . escapeshellarg( $repo . '/wordpress/tools/build-design-css.mjs' ) . ' ' . escapeshellarg( $slug ) . ' --check --modules=' . escapeshellarg( $modules ) . ' 2>&1', $output, $code );
					truthy( $code === 0, implode( ' ', $output ) );
				}
			);

			check(
				"$slug: no file of the design would trip the repository's scanner (long lines, text hidden after spaces, inlined files)",
				static function () use ( $dir, $plugin, $repo, $short ): void {
					$files = array_merge( files_in( $dir, '/\.(css|js|php|json|svg)$/' ), array_filter( array( wpbun_plugin_asset( 'blocks-adapter.css' ), $repo . '/wordpress/tools/build-design-css.mjs' ), 'is_file' ) );
					foreach ( $files as $file ) {
						$text = (string) file_get_contents( $file );
						foreach ( explode( "\n", $text ) as $number => $line ) {
							truthy( strlen( $line ) <= 2000, $short( $file ) . ' line ' . ( $number + 1 ) . ' is longer than 2000 characters' );
							truthy( preg_match( '/ {80,}\S/', $line ) !== 1, $short( $file ) . ' line ' . ( $number + 1 ) . ' has text after 80 spaces' );
						}
						truthy( preg_match( '/[A-Za-z0-9+\/]{500,}/', $text ) !== 1, $short( $file ) . ' holds a long base64 run' );
						truthy( strpos( $text, 'data:image' ) === false && preg_match( '/url\(\s*[\'"]?data:/', $text ) !== 1, $short( $file ) . ' inlines a file' );
					}
				}
			);

			check_with(
				$dir . '/tailwind.css',
				"$slug: every icon the stylesheet names is a file of the design, and the built file points at the same ones",
				static function () use ( $dir ): void {
					foreach ( array( 'tailwind.css', 'design.css' ) as $file ) {
						preg_match_all( '/url\(\s*[\'"]?([^\'")]+)[\'"]?\s*\)/', (string) file_get_contents( $dir . '/' . $file ), $m );
						truthy( $file !== 'tailwind.css' || count( $m[1] ) > 0, 'the entry file names no icon' );
						foreach ( array_unique( $m[1] ) as $url ) {
							if ( preg_match( '#^\./fonts/[a-z0-9][a-z0-9._-]*\.woff2$#', $url ) === 1 ) {
								continue; // a font the design ships: the group "fonts" checks those
							}
							truthy( preg_match( '#^\./assets/icons/[a-z0-9-]+\.svg$#', $url ) === 1, $file . ': ' . $url . ' is not a file under assets/icons' );
							truthy( is_file( $dir . '/' . substr( $url, 2 ) ), $file . ': ' . $url . ' does not exist' );
						}
					}
				}
			);

			check(
				"$slug: the view script only looks for classes the patterns write, and adds no markup from text",
				static function () use ( $design, $dir, $markup ): void {
					if ( ! is_file( $dir . '/view.js' ) ) {
						return;
					}
					$js  = (string) file_get_contents( $dir . '/view.js' );
					$all = '';
					foreach ( $design->patterns() as $name ) {
						$all .= $markup( $name );
					}
					preg_match_all( '/querySelector(?:All)?\( \'([^\']+)\' \)/', $js, $m );
					truthy( count( $m[1] ) >= 3, 'the view script finds almost nothing' );
					foreach ( $m[1] as $selector ) {
						preg_match_all( '/\.([a-z][a-z0-9-]*)/', $selector, $classes );
						foreach ( $classes[1] as $class ) {
							// A block WordPress draws itself (the header's navigation block, round 6) is written as its
							// comment: its own class is `wp-block-<name>` (with `__part` names after it), and the design's
							// class sits in the block's attributes, `"className":"… wpbun-volt-nav …"`.
							$own = 0 === strpos( $class, 'wp-block-' ) && false !== strpos( $all, '<!-- wp:' . substr( $class, 9 ) . ' ' );
							truthy( $own || preg_match( '/class="[^"]*\b' . preg_quote( $class, '/' ) . '\b/', $all ) === 1 || preg_match( '/"className":"[^"]*\b' . preg_quote( $class, '/' ) . '\b/', $all ) === 1, 'view.js looks for .' . $class . ', which no pattern writes' );
						}
					}
					truthy( strpos( $js, 'innerHTML' ) === false && strpos( $js, 'insertAdjacentHTML' ) === false && strpos( $js, 'eval(' ) === false, 'view.js builds markup from text' );
				}
			);
		}

		check(
			'the adapter is short, every rule is labelled with the block quirk it handles, and none can beat a design class',
			static function () use ( $plugin ): void {
				$css = (string) file_get_contents( wpbun_plugin_asset( 'blocks-adapter.css' ) );
				truthy( substr_count( $css, "\n" ) <= 220, 'the adapter has grown past 220 lines; a rule for one design belongs in that design\'s entry file' );
				$bare = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
				preg_match_all( '/([^{}]+)\{[^{}]*\}/', $bare, $rules );
				truthy( count( $rules[1] ) >= 10, 'the adapter holds almost no rule' );
				foreach ( $rules[1] as $selectors ) {
					foreach ( preg_split( '/,\s*\n/', $selectors ) as $selector ) {
						$selector = trim( $selector );
						// `:where(…):not(#wpbun)`: one id strong, so above WordPress's classes and below design.css.
						truthy( preg_match( '/^:where\(.+\):not\(#wpbun\)(::(before|after))?$/s', $selector ) === 1, 'not scoped the adapter\'s way: ' . $selector );
						truthy( strpos( $selector, '.wpbun-section' ) !== false, 'reaches outside a WPBun section: ' . $selector );
					}
				}
				// Every block of rules sits under a comment that starts with its label (A1, B3, …).
				preg_match_all( '#/\* ([AB][0-9]+)\. #', $css, $labels );
				truthy( count( $labels[1] ) >= 10 && count( $labels[1] ) === count( array_unique( $labels[1] ) ), 'the labels A1, A2, … B1, … are missing or repeated' );
				$parts = preg_split( '#/\* [AB][0-9]+\. .*?\*/#s', $css );
				array_shift( $parts );
				foreach ( $parts as $index => $part ) {
					truthy( strpos( $part, '{' ) !== false, 'the comment ' . $labels[1][ $index ] . ' has no rule under it' );
				}
				truthy( preg_match( '/#[0-9a-fA-F]{3,8}\b|rgba?\(|--wp--preset--color/', $bare ) !== 1, 'the adapter sets a colour; colours belong to the design' );
			}
		);
	}
);

// ---------------------------------------------------------------------- fonts

/**
 * What is wrong with the fonts of one design folder; empty when nothing is. The rule (docs/wordpress-builder/README.md,
 * section 5): a design ships every font it names, as woff2 files in its own fonts/ folder with the licence beside
 * them, lists them in design.json `fonts`, and no stylesheet of the design asks another host for anything.
 *
 * @return string[]
 */
function design_font_problems( string $dir ): array {
	$problems = array();
	$manifest = json_decode( (string) file_get_contents( $dir . '/design.json' ), true );
	$fonts    = is_array( $manifest ) && isset( $manifest['fonts'] ) ? $manifest['fonts'] : array();
	if ( ! is_array( $fonts ) ) {
		return array( 'design.json `fonts` is not a list' );
	}

	// Fonts of the visitor's own device and the CSS keywords: named freely, never shipped.
	$device = array(
		'system-ui', '-apple-system', 'blinkmacsystemfont', 'segoe ui', 'roboto', 'helvetica neue', 'helvetica', 'arial',
		'noto sans', 'liberation sans', 'georgia', 'times new roman', 'times', 'sfmono-regular', 'menlo', 'monaco', 'consolas',
		'liberation mono', 'courier new', 'apple color emoji', 'segoe ui emoji', 'segoe ui symbol', 'noto color emoji',
		'sans-serif', 'serif', 'monospace', 'cursive', 'fantasy', 'emoji', 'math', 'inherit', 'initial', 'unset', 'revert',
	);
	$names  = static function ( string $stack ) use ( $device ): array {
		// `var(--wp--preset--font-family--body, "Inter Variable", system-ui)`: the names after the comma count.
		$stack = (string) preg_replace( '/var\(\s*--[A-Za-z0-9_-]+\s*,?/', '', $stack );
		$found = array();
		foreach ( explode( ',', str_replace( array( ')', '!important' ), '', $stack ) ) as $name ) {
			$name = trim( $name, " \t\n\r\"'" );
			$low  = strtolower( $name );
			if ( $name !== '' && ! in_array( $low, $device, true ) && strpos( $low, 'ui-' ) !== 0 ) {
				$found[] = $name;
			}
		}

		return $found;
	};

	// 1. What design.json lists is really there.
	$shipped = array();
	$listed  = array();
	foreach ( $fonts as $index => $font ) {
		$family = is_array( $font ) && is_string( $font['family'] ?? null ) ? trim( $font['family'] ) : '';
		if ( $family === '' ) {
			$problems[] = 'design.json fonts[' . $index . '] has no family';
			continue;
		}
		$shipped[ strtolower( $family ) ] = true;

		$licence = is_string( $font['licence'] ?? null ) ? $font['licence'] : '';
		if ( preg_match( '#^fonts/[A-Za-z0-9][A-Za-z0-9._-]*$#', $licence ) !== 1 || ! is_file( $dir . '/' . $licence ) || filesize( $dir . '/' . $licence ) < 200 ) {
			$problems[] = $family . ': the licence file is missing (design.json `licence`, a text file in fonts/)';
		} else {
			$listed[ $licence ] = true;
		}

		$faces = is_array( $font['faces'] ?? null ) ? $font['faces'] : array();
		if ( $faces === array() ) {
			$problems[] = $family . ': no font file is listed (design.json `faces`)';
		}
		foreach ( $faces as $face ) {
			$file = is_array( $face ) && is_string( $face['file'] ?? null ) ? $face['file'] : '';
			if ( preg_match( '#^fonts/[a-z0-9][a-z0-9._-]*\.woff2$#', $file ) !== 1 ) {
				$problems[] = $family . ': ' . ( $file === '' ? 'a face has no file' : $file . ' is not a woff2 file in fonts/' );
				continue;
			}
			$listed[ $file ] = true;
			if ( ! is_file( $dir . '/' . $file ) ) {
				$problems[] = $family . ': ' . $file . ' is missing';
				continue;
			}
			if ( file_get_contents( $dir . '/' . $file, false, null, 0, 4 ) !== 'wOF2' ) {
				$problems[] = $family . ': ' . $file . ' is not a woff2 file (it does not start with wOF2)';
			}
			if ( preg_match( '/^[0-9]{1,4}( [0-9]{1,4})?$/', (string) ( $face['weight'] ?? '' ) ) !== 1 || ! in_array( $face['style'] ?? '', array( 'normal', 'italic' ), true ) ) {
				$problems[] = $family . ': ' . $file . ' needs a weight ("400" or "100 900") and a style (normal or italic)';
			}
			if ( ! is_string( $face['subset'] ?? null ) || $face['subset'] === '' ) {
				$problems[] = $family . ': ' . $file . ' does not say which subset it is';
			}
			if ( isset( $face['unicode_range'] ) && preg_match( '/^U\+[0-9A-Fa-f?-]+(, ?U\+[0-9A-Fa-f?-]+)*$/', (string) $face['unicode_range'] ) !== 1 ) {
				$problems[] = $family . ': ' . $file . ' has a unicode_range that is not a list of U+ ranges';
			}
		}
	}
	foreach ( is_dir( $dir . '/fonts' ) ? scandir( $dir . '/fonts' ) : array() as $name ) {
		if ( $name[0] !== '.' && ! isset( $listed[ 'fonts/' . $name ] ) ) {
			$problems[] = 'fonts/' . $name . ' is not listed in design.json `fonts`';
		}
	}

	// 2. Every stylesheet of the design: no other host, and no family that is not shipped.
	foreach ( files_in( $dir, '/\.css$/' ) as $file ) {
		$name = ltrim( str_replace( $dir, '', $file ), '/' );
		$css  = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $file ) );
		if ( preg_match( '#url\(\s*["\']?\s*(?:[a-z][a-z0-9+.-]*:|//)[^)]*\)#i', $css, $m ) === 1 || preg_match( '#@import\s+["\']\s*(?:[a-z][a-z0-9+.-]*:|//)[^;]*#i', $css, $m ) === 1 ) {
			$problems[] = $name . ' points at an outside host or inlines a file: ' . substr( trim( $m[0] ), 0, 120 );
		}
		// `font-family: …` and the font tokens (`--font-body: …`); `--font-weight-*` is a number, not a font.
		preg_match_all( '/(?:font-family|--font-(?!weight-)[a-z0-9-]+)\s*:\s*([^;{}]+)/i', $css, $stacks );
		foreach ( $stacks[1] as $stack ) {
			foreach ( $names( $stack ) as $family ) {
				if ( ! isset( $shipped[ strtolower( $family ) ] ) ) {
					$problems[] = $name . ' names the font "' . $family . '", which the design does not ship';
				}
			}
		}
		preg_match_all( '/@font-face\s*\{([^}]*)\}/', $css, $blocks );
		foreach ( $blocks[1] as $block ) {
			if ( preg_match( '/font-display\s*:\s*swap\s*(;|$)/', trim( $block ) ) !== 1 ) {
				$problems[] = $name . ' has an @font-face without font-display: swap';
			}
			preg_match_all( '#url\(\s*["\']?([^"\')]+)["\']?\s*\)#', $block, $urls );
			foreach ( $urls[1] as $url ) {
				// Addresses are relative to the design's folder, where design.css is.
				if ( ! isset( $listed[ preg_replace( '#^\./#', '', $url ) ] ) ) {
					$problems[] = $name . ' loads the font file ' . $url . ', which design.json `fonts` does not list';
				}
			}
		}
	}

	// 3. The style variation and the hand-written theme.json of design.json.
	$trees = array( 'design.json theme_json' => is_array( $manifest['theme_json'] ?? null ) ? $manifest['theme_json'] : array() );
	if ( is_file( $dir . '/generated/variation.json' ) ) {
		$trees['generated/variation.json'] = (array) json_decode( (string) file_get_contents( $dir . '/generated/variation.json' ), true );
	}
	foreach ( $trees as $where => $tree ) {
		array_walk_recursive(
			$tree,
			static function ( $value, $key ) use ( &$problems, $names, $shipped, $where ): void {
				// Any address in the tree (a fontFace `src` is a string or a list of them); `$schema` is only a label.
				if ( $key !== '$schema' && is_string( $value ) && preg_match( '#^\s*(?:https?:|data:|//)#i', $value ) === 1 ) {
					$problems[] = $where . ' points at an outside host: ' . $value;
				}
				if ( $key !== 'fontFamily' || ! is_string( $value ) ) {
					return;
				}
				foreach ( $names( $value ) as $family ) {
					if ( ! isset( $shipped[ strtolower( $family ) ] ) ) {
						$problems[] = $where . ' names the font "' . $family . '", which the design does not ship';
					}
				}
			}
		);
	}

	// 4. The built stylesheet declares every listed file, so the site and the editor canvas load it.
	if ( is_file( $dir . '/design.css' ) ) {
		$built = (string) file_get_contents( $dir . '/design.css' );
		preg_match_all( '/@font-face\s*\{([^}]*)\}/', $built, $blocks );
		foreach ( $fonts as $font ) {
			foreach ( (array) ( $font['faces'] ?? array() ) as $face ) {
				$file  = (string) ( $face['file'] ?? '' );
				$found = false;
				foreach ( $blocks[1] as $block ) {
					$found = $found || ( strpos( $block, 'url("./' . $file . '")' ) !== false && strpos( $block, '"' . ( $font['family'] ?? '' ) . '"' ) !== false );
				}
				if ( ! $found && $file !== '' ) {
					$problems[] = 'design.css has no @font-face for ' . $file . ' (rebuild it: node tools/build-design-css.mjs)';
				}
			}
		}
	}

	return array_values( array_unique( $problems ) );
}

group(
	'fonts: a design ships the fonts it names',
	static function () use ( $plugin ): void {
		check(
			'every design: each font named in its CSS and variation is listed in design.json and shipped as woff2 with its licence; no outside host',
			static function () use ( $plugin ): void {
				$designs = WPBun_AI_Builder_Designs::all();
				truthy( $designs !== array(), 'no design found' );
				foreach ( $designs as $slug => $design ) {
					same( array(), design_font_problems( $design->dir() ), $slug );
				}
				// Volt asks for Inter, so the check above is not passing on an empty list.
				$fonts = WPBun_AI_Builder_Designs::get( 'local-service-volt' )->manifest()['fonts'] ?? array();
				same( 'Inter Variable', $fonts[0]['family'] ?? null );
				same( array( 'latin', 'latin-ext' ), array_column( $fonts[0]['faces'], 'subset' ) );
			}
		);

		check(
			'the check refuses: a font that is not shipped, a missing or non-woff2 file, a missing licence, an outside host, no swap',
			static function () use ( $plugin ): void {
				$from = wpbun_test_repository() . '/local-service-volt';
				$work = sys_get_temp_dir() . '/wpbun-fonts-test-' . getmypid();
				$made = array();
				$copy = static function () use ( $from, $work, &$made ): void {
					foreach ( array( '', '/fonts', '/generated' ) as $sub ) {
						if ( ! is_dir( $work . $sub ) ) {
							mkdir( $work . $sub, 0700, true );
						}
					}
					$files = array_merge( array( 'design.json', 'design.css', 'generated/variation.json', 'generated/theme.css' ), array_map(
						static function ( string $file ): string {
							return 'fonts/' . basename( $file );
						},
						glob( $from . '/fonts/*' )
					) );
					foreach ( $files as $file ) {
						copy( $from . '/' . $file, $work . '/' . $file );
						$made[ $work . '/' . $file ] = true;
					}
				};
				$edit = static function ( string $file, callable $change ) use ( $work, &$made ): void {
					file_put_contents( $work . '/' . $file, $change( is_file( $work . '/' . $file ) ? (string) file_get_contents( $work . '/' . $file ) : '' ) );
					$made[ $work . '/' . $file ] = true;
				};
				$manifest = static function ( callable $change ) use ( $edit ): void {
					$edit(
						'design.json',
						static function ( string $json ) use ( $change ): string {
							return (string) json_encode( $change( json_decode( $json, true ) ) );
						}
					);
				};
				$cases = array(
					'a font named in CSS but not shipped'      => array(
						static function () use ( $edit ): void {
							$edit( 'extra.css', static function (): string {
								return ".x { font-family: 'Fraunces Variable', Georgia, serif; }\n";
							} );
						},
						'names the font "Fraunces Variable"',
					),
					'a font token that is not shipped'         => array(
						static function () use ( $edit ): void {
							$edit( 'generated/theme.css', static function ( string $css ): string {
								return str_replace( "'Inter Variable'", "'Bricolage Grotesque Variable'", $css );
							} );
						},
						'generated/theme.css names the font "Bricolage Grotesque Variable"',
					),
					'a font named in the variation only'       => array(
						static function () use ( $edit ): void {
							$edit( 'generated/variation.json', static function ( string $json ): string {
								return str_replace( 'Inter Variable', 'Sora', $json );
							} );
						},
						'generated/variation.json names the font "Sora"',
					),
					'no fonts listed at all'                   => array(
						static function () use ( $manifest ): void {
							$manifest( static function ( array $data ): array {
								unset( $data['fonts'] );

								return $data;
							} );
						},
						'names the font "Inter Variable", which the design does not ship',
					),
					'a listed file that is not there'          => array(
						static function () use ( $work ): void {
							unlink( $work . '/fonts/inter-latin-wght-normal.woff2' );
						},
						'fonts/inter-latin-wght-normal.woff2 is missing',
					),
					'a ttf file'                               => array(
						static function () use ( $manifest ): void {
							$manifest( static function ( array $data ): array {
								$data['fonts'][0]['faces'][0]['file'] = 'fonts/inter.ttf';

								return $data;
							} );
						},
						'fonts/inter.ttf is not a woff2 file',
					),
					'a file named woff2 that is not one'       => array(
						static function () use ( $edit ): void {
							$edit( 'fonts/inter-latin-wght-normal.woff2', static function (): string {
								return 'wOFF, not the second kind';
							} );
						},
						'does not start with wOF2',
					),
					'no licence file'                          => array(
						static function () use ( $work ): void {
							unlink( $work . '/fonts/inter-OFL.txt' );
						},
						'the licence file is missing',
					),
					'a font file nobody listed'                => array(
						static function () use ( $edit ): void {
							$edit( 'fonts/stray.woff2', static function (): string {
								return 'wOF2';
							} );
						},
						'fonts/stray.woff2 is not listed',
					),
					'a font from another host'                 => array(
						static function () use ( $edit ): void {
							$edit( 'extra.css', static function (): string {
								return "@font-face { font-family: 'Inter Variable'; font-display: swap; src: url(https://fonts.gstatic.com/s/inter/v1/inter.woff2) format('woff2'); }\n";
							} );
						},
						'extra.css points at an outside host',
					),
					'a stylesheet imported from another host'  => array(
						static function () use ( $edit ): void {
							$edit( 'extra.css', static function (): string {
								return "@import '//fonts.googleapis.com/css2?family=Inter';\n";
							} );
						},
						'extra.css points at an outside host',
					),
					'an address without a scheme'              => array(
						static function () use ( $edit ): void {
							$edit( 'extra.css', static function (): string {
								return ".x { background: url( '//cdn.example.com/a.png' ); }\n";
							} );
						},
						'extra.css points at an outside host',
					),
					'a fontFace of the variation on another host' => array(
						static function () use ( $manifest ): void {
							$manifest( static function ( array $data ): array {
								$data['theme_json']['settings']['typography']['fontFamilies'] = array(
									array(
										'slug'       => 'body',
										'fontFamily' => '"Inter Variable", sans-serif',
										'fontFace'   => array( array( 'src' => array( 'https://fonts.gstatic.com/inter.woff2' ) ) ),
									),
								);

								return $data;
							} );
						},
						'design.json theme_json points at an outside host',
					),
					'an @font-face that blocks the text'       => array(
						static function () use ( $edit ): void {
							$edit( 'design.css', static function ( string $css ): string {
								return str_replace( 'font-display: swap;', 'font-display: block;', $css );
							} );
						},
						'design.css has an @font-face without font-display: swap',
					),
					'a built stylesheet that forgot the fonts' => array(
						static function () use ( $edit ): void {
							$edit( 'design.css', static function ( string $css ): string {
								return (string) preg_replace( '/@font-face\s*\{[^}]*\}/', '', $css );
							} );
						},
						'design.css has no @font-face for fonts/inter-latin-ext-wght-normal.woff2',
					),
				);

				try {
					$copy();
					same( array(), design_font_problems( $work ), 'the untouched copy' );
					foreach ( $cases as $what => $case ) {
						$copy();
						if ( is_file( $work . '/extra.css' ) ) {
							unlink( $work . '/extra.css' );
						}
						if ( is_file( $work . '/fonts/stray.woff2' ) ) {
							unlink( $work . '/fonts/stray.woff2' );
						}
						$case[0]();
						$problems = design_font_problems( $work );
						truthy( strpos( implode( "\n", $problems ), $case[1] ) !== false, $what . ': not refused. Got: ' . ( $problems === array() ? 'no problem' : implode( ' | ', $problems ) ) );
					}

					// Fonts of the device need no file: a design with only a system stack and no `fonts` passes.
					$copy();
					foreach ( array( 'extra.css', 'fonts/stray.woff2' ) as $file ) {
						if ( is_file( $work . '/' . $file ) ) {
							unlink( $work . '/' . $file );
						}
					}
					foreach ( glob( $work . '/fonts/*' ) as $file ) {
						unlink( $file );
					}
					$manifest( static function ( array $data ): array {
						unset( $data['fonts'] );

						return $data;
					} );
					foreach ( array( 'design.css', 'generated/theme.css', 'generated/variation.json' ) as $file ) {
						$edit( $file, static function ( string $text ): string {
							$text = (string) preg_replace( '/@font-face\s*\{[^}]*\}/', '', $text );

							return str_replace( array( '"Inter Variable", ', "'Inter Variable', ", '\"Inter Variable\", ' ), '', $text );
						} );
					}
					same( array(), design_font_problems( $work ), 'system-ui, -apple-system, "Segoe UI", sans-serif alone' );
				} finally {
					// Only what this test wrote, in its own folder of the temporary directory.
					foreach ( array_keys( $made ) as $file ) {
						if ( is_file( $file ) ) {
							unlink( $file );
						}
					}
					foreach ( array( '/fonts', '/generated', '' ) as $sub ) {
						if ( is_dir( $work . $sub ) ) {
							rmdir( $work . $sub );
						}
					}
				}
			}
		);

		check(
			'design.css has the @font-face rules from design.json, relative to the design folder',
			static function () use ( $plugin ): void {
				$css = (string) file_get_contents( wpbun_test_repository() . '/local-service-volt/design.css' );
				same( 2, preg_match_all( '/@font-face\s*\{[^}]*font-display: swap;[^}]*url\("\.\/fonts\/[a-z0-9-]+\.woff2"\) format\("woff2-variations"\)[^}]*unicode-range: U\+[^}]*\}/', $css ), 'the @font-face rules of Volt' );
				// The rules sit outside the section scope: an @font-face inside a selector is ignored by browsers.
				truthy( strpos( $css, '@font-face' ) < strpos( $css, ':is(.wp-site-blocks' ), 'the @font-face rules are not at the top of design.css' );
				// The plugin serves design.css from the design's folder, so `./fonts/…` is that design's fonts folder.
				// The bootstrap hands the hook on to the class that enqueues the design's files.
				truthy( strpos( wpbun_plugin_source( 'plugin' ), "call_user_func( array( WPBun_AI_Builder_Core_Above::design_assets(), 'enqueue' ) );" ) !== false, 'the bootstrap no longer hands the design\'s stylesheet on' );
				$boot = wpbun_plugin_source( 'design-assets' );
				truthy( strpos( $boot, "\$design->file_url( 'design.css' )" ) !== false, 'design.css is no longer served from the design folder; the font addresses are relative to it' );
			}
		);
	}
);

// ---------------------------------------------------------------------- Edit with AI: history and inline edits

// These checks need a WordPress in memory (lib/fake-wordpress.php), which cannot share a process with the stubs
// used above. They live in edit-history.php and run here as a process of their own; each of their checks counts.
subsuite( 'edit with ai: the version history and texts typed in the preview (edit-history.php)', 'edit-history.php', array( 'free' => 41, 'pro' => 0 ) );

// ---------------------------------------------------------------------- the dynamic parts (round 5)

// The blog, search, content types, listings, carousels and pillar pages: dynamic.php, a process of its own, each
// of its checks counted here.
subsuite( 'dynamic parts: templates, listings, carousels, search, content types (dynamic.php)', 'dynamic.php', array( 'free' => 14, 'pro' => 0 ) );

// SEO: the text helpers, the check of a page, structured data, fields and settings: seo.php, a process of its own,
// each of its checks counted here.
subsuite( 'seo: text helpers, the check, structured data, fields and settings (seo.php)', 'seo.php', array( 'free' => 25, 'pro' => 0 ) );

// The Settings screen: cleaning and bounds, the key never echoed, import, the uninstall switch, the routes' checks:
// settings.php, a process of its own, each of its checks counted here.
subsuite( 'settings: preferences, connection, import and export, uninstall switch (settings.php)', 'settings.php', array( 'free' => 30, 'pro' => 40 ) );

// The AI without a WPBun account and "Get Free WPBun Pro": the key encrypted on the site, no request before the
// owner saves it, the signed requests with the key, the account winning, the menu entry and the Plugins notice:
// own-key.php, a process of its own, each of its checks counted here.
subsuite( 'own key: the free AI with the owner\'s Claude key, and Get Free WPBun Pro (own-key.php)', 'own-key.php', array( 'free' => 20, 'pro' => 0 ) );

// Site transfer: hostile site files refused, the parts' shapes, markup and secrets checked, ids and addresses
// remapped: transfer.php, a process of its own, each of its checks counted here.
subsuite( 'transfer: hostile files, shapes, markup, remap (transfer.php)', 'transfer.php', array( 'free' => 12, 'pro' => 0 ) );

// Round 7: the logo SVG checked again in the plugin, and the privacy policy written from facts: round-7.php, a
// process of its own, each of its checks counted here.
subsuite( 'round 7: logo svg allow-list, privacy policy from facts (round-7.php)', 'round-7.php', array( 'free' => 10, 'pro' => 0 ) );

// Round 8: the contact form block (fields, token, spam rules, checks, one send from start to end): contact-form.php,
// a process of its own, each of its checks counted here.
subsuite( 'round 8: the contact form (contact-form.php)', 'contact-form.php', array( 'free' => 30, 'pro' => 0 ) );

// The setup wizard (round 5): the template catalogue, the activation rules, the kept answers, the pages left out:
// wizard.php, a process of its own, each of its checks counted here.
subsuite( 'wizard: catalogue, activation, kept answers, pages left out (wizard.php)', 'wizard.php', array( 'free' => 20, 'pro' => 12 ) );

// A website that reads as the owner's own business (round 6): own-content.php, a process of its own, each of its
// checks counted here.
subsuite( 'own content: the build without AI, the copy step, the facts check (own-content.php)', 'own-content.php', array( 'free' => 15, 'pro' => 0 ) );

// Round 8, "Start from scratch": scratch.php, a process of its own, each of its checks counted here.
subsuite( 'start from scratch: the plain plan, WPBun\'s plan, assembly, font pairings (scratch.php)', 'scratch.php', array( 'free' => 9, 'pro' => 4 ) );

// Round 9, "Start from a design": look.php, a process of its own, each of its checks counted here.
subsuite( 'start from a design: the look, its CSS and colours, set_look (look.php)', 'look.php', array( 'free' => 9, 'pro' => 0 ) );

// Round 11, the site clone: clone.php, a process of its own, each of its checks counted here.
subsuite( 'the site clone: the checks, the plan, the files of a page (clone.php)', 'clone.php', array( 'free' => 55, 'pro' => 0 ) );

// Round 12, Connect Claude (the MCP server): mcp.php, a process of its own, each of its checks counted here.
subsuite( 'connect claude: the endpoint, the tools, the sign-in, limits and undo (mcp.php)', 'mcp.php', array( 'free' => 90, 'pro' => 30 ) );

require __DIR__ . '/bundled-designs-group.php';
require __DIR__ . '/audit-1-group.php';
require __DIR__ . '/structure-group.php';

// ---------------------------------------------------------------------- summary

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . ' failed' . ( $skipped > 0 ? ', ' . $skipped . ' groups not run' : '' ) . "\n";
if ( $failed !== array() ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
