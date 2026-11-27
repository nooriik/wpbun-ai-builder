<?php
/**
 * Round 12, Connect Claude (docs/wordpress-builder/round-12-mcp.md), as far as it is plain PHP: the endpoint in both
 * protocol eras, the tools' shapes and refusals, the content check, what a connection may do, tokens, the sign-in
 * (PKCE, redirect addresses, the approve screen), limits, the list of tool calls and how long changes stay
 * undoable. A WordPress that lives in memory (lib/fake-wordpress.php, lib/mcp-wordpress.php); no network.
 *
 *   php tests/mcp.php [part of a group's name]
 *
 * tests/run.php runs this file as one of its groups. The half that needs a real WordPress is
 * tests/in-wordpress/steps/24-mcp.php with tools/mcp-client.mjs. Every token here is made while the test runs.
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
// The approve screen sends headers: nothing is printed before the end, so it can.
ob_start();

require __DIR__ . '/stubs.php';
require __DIR__ . '/lib/fake-wordpress.php';
require __DIR__ . '/lib/mcp-wordpress.php';
require __DIR__ . '/lib/term-wordpress.php';
require __DIR__ . '/lib/blog-wordpress.php';
$plugin = dirname( __DIR__ ) . '/wpbun-ai-builder';
define( 'WPBUN_AI_BUILDER_VERSION', '0.1.0' );
define( 'WPBUN_AI_BUILDER_FILE', $plugin . '/wpbun-ai-builder.php' );
define( 'WPBUN_AI_BUILDER_DIR', $plugin );
ini_set( 'error_log', getenv( 'WPBUN_TEST_LOG' ) ?: '/dev/null' );
ini_set( 'log_errors', '1' );

wpbun_plugin_autoload();
WPBun_AI_Builder_Core_Above::hand( 'designs', 'WPBun_AI_Builder_Designs' );
WPBun_AI_Builder_Core_Above::hand( 'handler', 'WPBun_AI_Builder_Handler' );
// As when the plugin is loaded: the history starts, and Edit with AI and SEO hand themselves to protocol 2.
WPBun_AI_Builder_Edit_History::boot();
WPBun_AI_Builder_Editor_Ai::hand();
WPBun_AI_Builder_Seo::hand();
WPBun_AI_Builder_Blog::hand();
// The add-ons and the template repository (WPBun AI Builder Pro) plug in through hooks, as Pro's main file has them
// do; the free phase runs without them.
if ( wpbun_test_with_pro() ) {
	WPBun_AI_Builder_Addons_Boot::hand();
	WPBun_AI_Builder_Templates_Boot::hand();
}
WPBun_AI_Builder_Edit_Above::hand( 'dynamic', 'WPBun_AI_Builder_Dynamic' );
WPBun_AI_Builder_Edit_Above::hand( 'settings', 'WPBun_AI_Builder_Settings' );
do_action( 'init' );
require_once __DIR__ . '/lib/designs.php';
$installed = wpbun_test_designs();
WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );

$only   = $argv[1] ?? '';
$passed = 0;
$failed = array();
$group  = '';

function group( string $name, callable $tests ): void {
	if ( ! wpbun_test_runs_group( $name ) ) {
		return; // The other phase runs it (tests/lib/phases.php).
	}
	global $only, $group;
	if ( '' !== $only && false === strpos( $name, $only ) ) {
		return;
	}
	$group = $name;
	echo "\n$name\n";
	$tests();
}
function check( string $what, callable $test ): void {
	global $passed, $failed, $group;
	fake_wp_reset();
	fake_mcp_reset();
	fake_blog_reset();
	WPBun_AI_Builder_Mcp_Memory::reset();
	WPBun_AI_Builder_Edit_History::reset();
	$_POST   = array();
	$_GET    = array();
	$_SERVER['REQUEST_METHOD'] = 'GET';
	try {
		$test();
		++$passed;
		echo "  ok    $what\n";
	} catch ( Throwable $e ) {
		$failed[] = "$group: $what";
		echo "  FAIL  $what\n        " . str_replace( "\n", "\n        ", $e->getMessage() ) . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
	}
}
function truthy( $value, string $what ): void {
	if ( ! $value ) {
		throw new Exception( $what );
	}
}
function same( $expected, $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new Exception( ( '' !== $what ? $what . ': ' : '' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

// ---------------------------------------------------------------------- helpers

/** Switch "Allow Claude to connect" on, or off. */
function mcp_switch( bool $on = true ): void {
	update_option( WPBun_AI_Builder_Settings::OPTION, array( 'mcp_enabled' => $on ) );
}

/** Switch on and make the site token. */
function mcp_token( array $scopes = array( 'read', 'edit', 'build' ) ): string {
	mcp_switch();

	return WPBun_AI_Builder_Mcp_Connections::site_token( $scopes, 1 );
}

/** One request to the endpoint. `$o`: token, era, headers, raw, http, ip, note (no id). */
function mcp_send( string $method, array $params = array(), array $o = array() ): array {
	$headers = array( 'content-type' => 'application/json' );
	if ( '' !== ( $o['token'] ?? '' ) ) {
		$headers['authorization'] = 'Bearer ' . $o['token'];
	}
	if ( 'modern' === ( $o['era'] ?? 'modern' ) ) {
		$version = WPBun_AI_Builder_Mcp::MODERN[0];
		$meta    = WPBun_AI_Builder_Mcp_Endpoint::META;
		if ( empty( $o['no_meta'] ) ) {
			$params['_meta'] = array(
				$meta . 'protocolVersion'    => $version,
				$meta . 'clientCapabilities' => new stdClass(),
			);
		}
		$headers['mcp-protocol-version'] = $version;
		$headers['mcp-method']           = $method;
		if ( isset( $params['name'] ) || isset( $params['uri'] ) ) {
			$headers['mcp-name'] = (string) ( $params['name'] ?? $params['uri'] );
		}
	} else {
		$headers['mcp-protocol-version'] = WPBun_AI_Builder_Mcp::LEGACY[0];
	}
	$message = array(
		'jsonrpc' => '2.0',
		'method'  => $method,
		'params'  => array() === $params ? new stdClass() : $params,
	);
	if ( empty( $o['note'] ) ) {
		$message['id'] = 7;
	}
	WPBun_AI_Builder_Mcp_Memory::reset();

	return WPBun_AI_Builder_Mcp_Endpoint::handle(
		array(
			'method'  => $o['http'] ?? 'POST',
			'headers' => array_merge( $headers, $o['headers'] ?? array() ),
			'body'    => $o['raw'] ?? (string) json_encode( $message ),
			'ip'      => $o['ip'] ?? '203.0.113.5',
		)
	);
}

/** Call a tool: `ok`, `text`, `data`, and the whole reply as `reply`. */
function mcp_tool( string $token, string $name, array $arguments = array() ): array {
	$reply  = mcp_send(
		'tools/call',
		array(
			'name'      => $name,
			'arguments' => array() === $arguments ? new stdClass() : $arguments,
		),
		array( 'token' => $token )
	);
	$result = $reply['body']['result'] ?? array();

	return array(
		'status' => $reply['status'],
		'ok'     => 200 === $reply['status'] && false === ( $result['isError'] ?? true ),
		'text'   => (string) ( $result['content'][0]['text'] ?? ( $reply['body']['error']['message'] ?? '' ) ),
		'data'   => $result['structuredContent'] ?? null,
		'reply'  => $reply,
	);
}

/** Use the general design on the fake site. */
function mcp_design(): WPBun_AI_Builder_Design {
	update_option( WPBun_AI_Builder_Plugin::OPTION_DESIGN, 'base' );

	return WPBun_AI_Builder_Designs::get( 'base' );
}

/** A registered app and its id. */
function mcp_app( array $uris = array( 'http://127.0.0.1:7777/callback' ), string $ip = '198.51.100.9' ): string {
	$reply = WPBun_AI_Builder_Mcp_Oauth_Clients::register(
		array(
			'client_name'   => 'Test app',
			'redirect_uris' => $uris,
		),
		$ip
	);
	same( 201, $reply['status'], 'registering an app' );

	return $reply['body']['client_id'];
}

/** A PKCE secret, made new, and its challenge worked out apart from the plugin. */
function mcp_pkce(): array {
	$verifier = rtrim( strtr( base64_encode( random_bytes( 40 ) ), '+/', '-_' ), '=' );

	return array( $verifier, rtrim( strtr( base64_encode( pack( 'H*', hash( 'sha256', $verifier ) ) ), '+/', '-_' ), '=' ) );
}

/** A code as the approve screen makes it, and the form that swaps it. */
function mcp_code( string $client, array $scopes = array( 'read', 'edit' ), int $user = 1 ): array {
	list( $verifier, $challenge ) = mcp_pkce();
	$redirect = 'http://127.0.0.1:7777/callback';
	$code     = WPBun_AI_Builder_Mcp_Oauth_Token::code(
		array(
			'client'    => $client,
			'redirect'  => $redirect,
			'challenge' => $challenge,
			'scopes'    => $scopes,
			'user'      => $user,
		)
	);

	return array(
		'grant_type'    => 'authorization_code',
		'code'          => $code,
		'client_id'     => $client,
		'redirect_uri'  => $redirect,
		'code_verifier' => $verifier,
	);
}

/** What the approve screen is asked. */
function mcp_asked( string $client, array $more = array() ): array {
	return $more + array(
		'response_type'         => 'code',
		'client_id'             => $client,
		'redirect_uri'          => 'http://127.0.0.1:7777/callback',
		'code_challenge'        => mcp_pkce()[1],
		'code_challenge_method' => 'S256',
		'state'                 => 'st4te',
		'scope'                 => 'read edit',
		'resource'              => WPBun_AI_Builder_Mcp::url(),
	);
}

require __DIR__ . '/mcp-protocol-group.php';
require __DIR__ . '/mcp-tools-group.php';
require __DIR__ . '/mcp-sign-in-group.php';
require __DIR__ . '/mcp-limits-group.php';
require __DIR__ . '/mcp-source-group.php';
require __DIR__ . '/mcp-custom-group.php';
require __DIR__ . '/mcp-popups-group.php';
require __DIR__ . '/mcp-icon-group.php';
require __DIR__ . '/mcp-seo-group.php';
require __DIR__ . '/mcp-clients-group.php';
require __DIR__ . '/mcp-answers-group.php';
require __DIR__ . '/mcp-seo-more-group.php';
require __DIR__ . '/mcp-screen-group.php';
require __DIR__ . '/mcp-blog-group.php';
require __DIR__ . '/mcp-site-group.php';
require __DIR__ . '/mcp-pages-group.php';
require __DIR__ . '/mcp-free-group.php';

// ---------------------------------------------------------------------- summary

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . " failed\n";
if ( $failed !== array() ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	ob_end_flush();
	exit( 1 );
}
ob_end_flush();
exit( 0 );
