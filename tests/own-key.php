<?php
/**
 * The AI without a WPBun account (the free plugin): the owner's Claude key kept on the site, encrypted; nothing sent
 * to WPBun before the owner saves it; the one registration; the signed requests that carry the key; the account's
 * connection winning when it is there; the needs_key answers; and "Get Free WPBun Pro" (the menu entry, the screen,
 * the Plugins notice, the wizard's card). A WordPress that lives in memory (lib/fake-wordpress.php); no network.
 *
 *   php tests/own-key.php
 *
 * tests/run.php runs this file as one of its groups. No key-shaped text is written in this file: the keys are made
 * from pieces when the test runs.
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

require __DIR__ . '/stubs.php';
require __DIR__ . '/lib/settings-wordpress.php';

// ---------------------------------------------------------------------- what this file needs on top

/** Raised where WordPress would redirect and exit. */
final class Own_Key_Redirect extends Exception {
}

function wp_salt( $scheme = 'auth' ) {
	return 'test-salt-' . $scheme . '-' . ( $GLOBALS['fake_salt'] ?? 'one' );
}
function check_admin_referer( $action = -1, $name = '_wpnonce' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'nonce' !== ( $_GET[ $name ] ?? '' ) ) {
		throw new RuntimeException( 'bad nonce' );
	}

	return 1;
}
function wp_safe_redirect( $url ) {
	throw new Own_Key_Redirect( (string) $url );
}
function add_submenu_page( $parent, $page_title, $menu_title, $cap, $slug, $callback = null ) {
	$GLOBALS['fake_submenu'][] = array( $parent, $page_title, $menu_title, $cap, $slug );

	return 'wpbun-ai-builder_page_' . $slug;
}
function wp_add_inline_script( $handle, $code, $where = 'after' ) {
	$GLOBALS['fake_inline'][ $handle ][] = $code;

	return true;
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function esc_html__( $text, $domain = '' ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}
function __return_false() {
	return false;
}
/** add_query_arg() in both of WordPress's forms: ( array, url ) and ( key, value, url ). */
function add_query_arg( ...$args ) {
	$pairs = is_array( $args[0] ) ? $args[0] : array( $args[0] => $args[1] );
	$url   = (string) ( is_array( $args[0] ) ? ( $args[1] ?? '' ) : ( $args[2] ?? '' ) );

	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $pairs );
}
function rest_url( $path = '' ) {
	return 'https://shop.example.com/wp-json/' . ltrim( (string) $path, '/' );
}

/** The request of a REST route, as far as the plugin reads it. */
class WP_REST_Request {
	public $body = '';

	public function get_json_params() {
		$json = json_decode( $this->body, true );

		return is_array( $json ) ? $json : null;
	}
}

/** The answer of a REST route. */
class WP_REST_Response {
	public $data;
	public $status;

	public function __construct( $data = null, $status = 200 ) {
		$this->data   = $data;
		$this->status = $status;
	}
	public function get_data() {
		return $this->data;
	}
}

require __DIR__ . '/lib/fake-wordpress.php';
define( 'WPBUN_AI_BUILDER_VERSION', '0.1.0' );
define( 'WPBUN_AI_BUILDER_DIR', dirname( __DIR__ ) . '/wpbun-ai-builder' );
define( 'WPBUN_AI_BUILDER_FILE', WPBUN_AI_BUILDER_DIR . '/wpbun-ai-builder.php' );
wpbun_plugin_shared();
wpbun_plugin_autoload();
WPBun_AI_Builder_Settings::hand();
WPBun_AI_Builder_Settings_Above::hand( 'admin', 'WPBun_AI_Builder_Admin' );
WPBun_AI_Builder_Build_Above::hand( 'client', 'WPBun_AI_Builder_Wpbun_Client' );

$passed = 0;
$failed = array();
$group  = '';

function group( string $name, callable $tests ): void {
	if ( ! wpbun_test_runs_group( $name ) ) {
		return; // The other phase runs it (tests/lib/phases.php).
	}
	global $group;
	$group = $name;
	echo "\n$name\n";
	$tests();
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
function truthy( $value, string $what ): void {
	if ( ! $value ) {
		throw new Exception( $what );
	}
}
function same( $expected, $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new Exception( $what . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

/** A key of the shape of a Claude API key, made from pieces (none is written in this file). */
function own_test_key( string $end = '' ): string {
	return 'sk-' . 'ant-' . 'test' . bin2hex( random_bytes( 16 ) ) . $end;
}

/** A REST request with a JSON body. */
function own_request( array $body ): WP_REST_Request {
	$request       = new WP_REST_Request();
	$request->body = (string) json_encode( $body );

	return $request;
}

/** An empty site with an administrator, no requests yet, and WPBun's register answer queued. */
function own_fresh(): void {
	fake_wp_reset();
	$GLOBALS['fake_wp']['caps']  = array( 'manage_options' );
	$GLOBALS['fake_http']        = array();
	$GLOBALS['fake_http_queue']  = array();
	$GLOBALS['fake_autoload']    = array();
	$GLOBALS['fake_umeta']       = array();
	$GLOBALS['fake_submenu']     = array();
	$GLOBALS['fake_inline']      = array();
	$GLOBALS['fake_http_answer'] = answer(
		200,
		array(
			'v'        => 1,
			'status'   => 'registered',
			'site_id'  => 'wpf_' . 'abcdefghijklmnopqrstuvwx',
			'site_key' => str_repeat( 'k', 64 ),
			'app_url'  => 'https://app.wpbun.com',
		)
	);
}

/** The headers of a recorded request, lower-cased. */
function own_headers( array $sent ): array {
	return array_change_key_case( (array) ( $sent['args']['headers'] ?? array() ), CASE_LOWER );
}

/** Save a key through the route, as the Settings screen does. */
function own_save( string $key ) {
	return WPBun_AI_Builder_Settings_Own_Key::save( own_request( array( 'key' => $key ) ) );
}

require __DIR__ . '/own-key-store-group.php';
require __DIR__ . '/own-key-requests-group.php';
require __DIR__ . '/own-key-pro-group.php';

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . ' failed' . "\n";
if ( $failed !== array() ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
