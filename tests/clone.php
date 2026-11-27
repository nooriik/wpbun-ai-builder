<?php
/**
 * Round 11, the site clone (docs/wordpress-builder/round-11-clone.md), as far as it is plain PHP: the check of what
 * WPBun answers (markup, styles, fonts), the plan the wizard shows, the files a page names and where its pictures
 * are placed. A WordPress that lives in memory (lib/fake-wordpress.php); no network, no browser.
 *
 *   php tests/clone.php
 *
 * tests/run.php runs this file as one of its groups. The browser half is tests/browser/from-website.mjs.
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
require __DIR__ . '/lib/fake-wordpress.php';
$plugin = dirname( __DIR__ ) . '/wpbun-ai-builder';
define( 'WPBUN_AI_BUILDER_VERSION', '0.1.0' );
define( 'WPBUN_AI_BUILDER_FILE', $plugin . '/wpbun-ai-builder.php' );
define( 'WPBUN_AI_BUILDER_DIR', $plugin );
if ( ! function_exists( 'includes_url' ) ) {
	function includes_url( $path = '' ) {
		return 'https://example.test/wp-includes/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://example.test' . ( '' === (string) $path ? '' : '/' . ltrim( (string) $path, '/' ) );
	}
}
foreach ( array( 'sanitize_email' => static fn ( $v ) => (string) $v, 'esc_url_raw' => static fn ( $v ) => (string) $v ) as $name => $body ) {
	if ( ! function_exists( $name ) ) {
		eval( 'function ' . $name . '( $v ) { return (string) $v; }' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- A stand-in of the tests.
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component );
	}
}

wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'blocks' ) );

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
		fake_wp_reset();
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
		throw new Exception( ( '' !== $what ? $what . ': ' : '' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

/** A section as WPBun writes it. */
function clone_section( string $inner = '' ): string {
	$token = 'https://wpbun-clone.invalid/' . str_repeat( 'a', 40 ) . '.jpg';
	$inner = '' !== $inner ? $inner : "<!-- wp:heading {\"level\":1,\"className\":\"wpc wpc-1234abc\"} -->\n<h1 class=\"wp-block-heading wpc wpc-1234abc\">Fresh paint, done <em>properly</em></h1>\n<!-- /wp:heading -->\n\n<!-- wp:image {\"sizeSlug\":\"full\",\"linkDestination\":\"none\",\"className\":\"wpc\"} -->\n<figure class=\"wp-block-image size-full wpc\"><img src=\"$token\" alt=\"A painted wall\"/></figure>\n<!-- /wp:image -->";

	return "<!-- wp:group {\"tagName\":\"section\",\"align\":\"full\",\"className\":\"wpbun-clone wpc-sec wpc-sec-1\"} -->\n<section class=\"wp-block-group alignfull wpbun-clone wpc-sec wpc-sec-1\">" . $inner . "</section>\n<!-- /wp:group -->";
}

group(
	'the clone: what may be stored as a page',
	static function (): void {
		check(
			'a section of core blocks passes',
			static function (): void {
				same( '', WPBun_AI_Builder_Clone_Check::markup( clone_section() ) );
				same( '', WPBun_AI_Builder_Clone_Check::markup( '' ) );
			}
		);
		$nasty = array(
			'a script'                     => '<p>x<script>alert(1)</script></p>',
			'a script in odd case'         => '<p>x<ScRiPt src=//evil.example></ScRiPt></p>',
			'a frame'                      => '<iframe src="https://evil.example"></iframe>',
			'an object'                    => '<object data="https://evil.example/x.swf"></object>',
			'an event attribute'           => '<img src="https://wpbun-clone.invalid/x.jpg" onerror="alert(1)" alt=""/>',
			'a script link'                => '<p><a href="javascript:alert(1)">x</a></p>',
			'a script link with a space'   => '<p><a href=" JaVaScRiPt:alert(1)">x</a></p>',
			'a data link'                  => '<p><a href="data:text/html,x">x</a></p>',
			'an inline drawing'            => '<p><svg><use href="#x"/></svg></p>',
			'a style element'              => '<style>body{display:none}</style>',
			'a form'                       => '<form action="https://evil.example"><input name="card"></form>',
			'an inline style with a url'   => '<p style="background:url(https://evil.example/x)">x</p>',
			'an inline style that is fixed' => '<p style="position: fixed;inset:0">x</p>',
			'a meta refresh'               => '<meta http-equiv="refresh" content="0;url=https://evil.example">',
			'a comment that is no block'   => '<!--[if IE]>x<![endif]-->',
		);
		foreach ( $nasty as $what => $html ) {
			check(
				'refused: ' . $what,
				static function () use ( $html ): void {
					truthy( '' !== WPBun_AI_Builder_Clone_Check::markup( clone_section( "<!-- wp:paragraph -->\n" . $html . "\n<!-- /wp:paragraph -->" ) ), 'it was let through' );
				}
			);
		}
		check(
			'refused: a block a clone is not made of, an unclosed block, a page too large',
			static function (): void {
				foreach ( array( '<!-- wp:html --><div>x</div><!-- /wp:html -->', '<!-- wp:shortcode -->[x]<!-- /wp:shortcode -->', '<!-- wp:evil/thing /-->', '<!-- wp:core/freeform -->x<!-- /wp:core/freeform -->' ) as $block ) {
					truthy( false !== strpos( WPBun_AI_Builder_Clone_Check::markup( clone_section( $block ) ), 'is not allowed' ), $block . ' was let through' );
				}
				truthy( '' !== WPBun_AI_Builder_Clone_Check::markup( "<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:paragraph -->\n<p>x</p>\n<!-- /wp:paragraph --></div>" ), 'an unclosed group was let through' );
				same( 'The page is too large.', WPBun_AI_Builder_Clone_Check::markup( str_repeat( 'x', WPBun_AI_Builder_Clone_Check::MARKUP_BYTES + 1 ) ) );
			}
		);
	}
);

group(
	'the clone: what may be stored as a stylesheet',
	static function (): void {
		check(
			'scoped rules and max-width queries pass',
			static function (): void {
				$token = 'https://wpbun-clone.invalid/' . str_repeat( 'a', 40 ) . '.jpg';
				same( '', WPBun_AI_Builder_Clone_Check::css( ".wpbun-clone .wpc-aaaaaaa{color:red}\n.wpbun-clone.wpc-sec{background-color:#fff}\n.wpbun-clone .wpc-bbbbbbb > .wp-block-button__link{background-image:url(\"$token\")}\n@media (max-width:640px){\n.wpbun-clone .wpc-aaaaaaa{display:none}\n}\n" ) );
				same( '', WPBun_AI_Builder_Clone_Check::css( '' ) );
			}
		);
		$nasty = array(
			'a rule outside the clone'          => 'body{display:none}',
			'a rule outside, after a scoped one' => '.wpbun-clone .a,body{display:none}',
			'the scope as part of another class' => '.wpbun-clonex .a{color:red}',
			'an import'                         => '@import url("https://evil.example/x.css");.wpbun-clone .a{color:red}',
			'a font face'                       => '@font-face{font-family:x;src:url(https://evil.example/x.woff2)}',
			'keyframes'                         => '@keyframes x{from{opacity:0}}',
			'a min-width query'                 => '@media (min-width:10px){.wpbun-clone .a{color:red}}',
			'a picture of another host'         => '.wpbun-clone .a{background-image:url("https://evil.example/p.gif")}',
			'a picture without quotes'          => '.wpbun-clone .a{background-image:url(https://evil.example/p.gif)}',
			'a host that only starts as ours'   => '.wpbun-clone .a{background-image:url("https://wpbun-clone.invalid.evil.example/' . str_repeat( 'a', 40 ) . '.jpg")}',
			'something fixed'                   => '.wpbun-clone .a{position:fixed;inset:0}',
			'something fixed, spaced'           => '.wpbun-clone .a{position : fixed}',
			'an expression'                     => '.wpbun-clone .a{width:expression(alert(1))}',
			'a behavior'                        => '.wpbun-clone .a{behavior:url(x.htc)}',
			'an escape'                         => '.wpbun-clone .a{color:\\72 ed}',
			'the end of a style element'        => '.wpbun-clone .a{color:red}</style><script>alert(1)</script>',
			'a rule that never ends'            => '.wpbun-clone .a{color:red',
			'a stylesheet too large'            => str_repeat( '.wpbun-clone .a{color:red}', 30000 ),
		);
		foreach ( $nasty as $what => $css ) {
			check(
				'refused: ' . $what,
				static function () use ( $css ): void {
					truthy( '' !== WPBun_AI_Builder_Clone_Check::css( $css ), 'it was let through' );
				}
			);
		}
		check(
			'a font face keeps only a plain family, weight, range and key',
			static function (): void {
				$key   = str_repeat( 'b', 40 );
				$faces = WPBun_AI_Builder_Clone_Check::faces(
					array(
						array( 'family' => 'Roboto Flex', 'weight' => '100 1000', 'style' => 'normal', 'range' => 'U+0-FF', 'key' => $key ),
						array( 'family' => 'x;}body{display:none', 'key' => $key ),
						array( 'family' => 'Lato', 'key' => '../../wp-config.php' ),
						array( 'family' => 'Lato', 'weight' => '400;src:url(x)', 'style' => 'oblique}', 'range' => 'U+0;}', 'key' => $key ),
						'nope',
					)
				);
				same( 2, count( $faces ) );
				same( array( 'family' => 'Roboto Flex', 'weight' => '100 1000', 'style' => 'normal', 'range' => 'U+0-FF', 'key' => $key ), $faces[0] );
				same( array( 'family' => 'Lato', 'weight' => '400', 'style' => 'normal', 'range' => '', 'key' => $key ), $faces[1] );
				same( array(), WPBun_AI_Builder_Clone_Check::faces( 'nope' ) );
			}
		);
	}
);

group(
	'the clone: the plan, the payload and the pictures',
	static function (): void {
		check(
			'the plan keeps only pages with a plain path, once each, and is ready only with a home page',
			static function (): void {
				$plan = WPBun_AI_Builder_Clone_State::plan(
					array(
						'ready'  => true,
						'polish' => 1,
						'note'   => "A note\n<script>",
						'pages'  => array(
							array( 'path' => '', 'kind' => 'home', 'title' => 'Home' ),
							array( 'path' => 'services', 'kind' => 'main', 'title' => '<b>Services</b>' ),
							array( 'path' => 'services', 'kind' => 'main', 'title' => 'Again' ),
							array( 'path' => '../wp-admin', 'kind' => 'main', 'title' => 'x' ),
							array( 'path' => 'service-areas/north', 'kind' => 'galaxy', 'title' => '' ),
							array( 'path' => array( 'x' ) ),
							'nope',
						),
						'left'   => array( 'towns' => 62, 'posts' => -4, 'other' => 'many' ),
					)
				);
				same( true, $plan['ready'] );
				same( true, $plan['polish'] );
				same( array( '', 'services', 'service-areas/north' ), array_column( $plan['pages'], 'path' ) );
				same( 'other', $plan['pages'][2]['kind'] );
				same( 'North', $plan['pages'][2]['title'] );
				truthy( false === strpos( $plan['pages'][1]['title'] . $plan['note'], '<' ), 'a tag came through' );
				same( array( 'towns' => 62, 'posts' => 0, 'other' => 0 ), $plan['left'] );
				// No home page, no clone; and nothing at all is a plan of nothing.
				same( false, WPBun_AI_Builder_Clone_State::plan( array( 'ready' => true, 'pages' => array( array( 'path' => 'about' ) ) ) )['ready'] );
				same( array( 'ready' => false, 'polish' => false, 'note' => '', 'pages' => array(), 'left' => array( 'towns' => 0, 'posts' => 0, 'other' => 0 ) ), WPBun_AI_Builder_Clone_State::plan( 'nope' ) );
				$pages = array();
				for ( $i = 0; $i < 300; $i++ ) {
					$pages[] = array( 'path' => 0 === $i ? '' : 'page-' . $i );
				}
				same( WPBun_AI_Builder_Clone_State::PAGES, count( WPBun_AI_Builder_Clone_State::plan( array( 'ready' => true, 'pages' => $pages ) )['pages'] ) );
			}
		);
		check(
			'the wizard is told how many pages of each kind, and what is left out',
			static function (): void {
				$shown = WPBun_AI_Builder_Clone_State::for_wizard(
					array(
						'clone' => array(
							'ready' => true,
							'pages' => array( array( 'path' => '', 'kind' => 'home' ), array( 'path' => 'a', 'kind' => 'service' ), array( 'path' => 'b', 'kind' => 'service' ), array( 'path' => 'c', 'kind' => 'town' ) ),
							'left'  => array( 'towns' => 62 ),
						),
					)
				)['clone'];
				same( true, $shown['ready'] );
				same( 4, $shown['pages'] );
				same( array( 'home' => 1, 'main' => 0, 'service' => 2, 'region' => 0, 'town' => 1, 'other' => 0 ), $shown['counts'] );
				same( 62, $shown['left']['towns'] );
				same( false, WPBun_AI_Builder_Clone_State::for_wizard( array() )['clone']['ready'] );
			}
		);
		check(
			'a payload is refused when any of its pieces is: the page, the header or the footer',
			static function (): void {
				$good = array( 'content' => clone_section(), 'css' => '.wpbun-clone .a{color:red}', 'header' => null, 'footer' => null );
				same( '', WPBun_AI_Builder_Clone_Step::refusal( $good ) );
				truthy( '' !== WPBun_AI_Builder_Clone_Step::refusal( array( 'css' => 'body{display:none}' ) + $good ), 'a bad stylesheet of the page' );
				truthy( '' !== WPBun_AI_Builder_Clone_Step::refusal( array( 'header' => array( 'content' => '<script>x</script>', 'css' => '' ) ) + $good ), 'a bad header' );
				truthy( '' !== WPBun_AI_Builder_Clone_Step::refusal( array( 'footer' => array( 'content' => '', 'css' => '@import "x";' ) ) + $good ), 'a bad footer stylesheet' );
			}
		);
		check(
			'the files of a page: only keys that are keys, a drawing with its markup, a font only with the address its key was made of',
			static function (): void {
				$a      = str_repeat( 'a', 40 );
				$font   = 'https://example.com/fonts/roboto-flex.woff2';
				$wanted = WPBun_AI_Builder_Clone_Step::wanted(
					array(
						'media' => array(
							array( 'key' => $a, 'kind' => 'image', 'alt' => 'A wall', 'source' => 'https://example.com/a.jpg' ),
							array( 'key' => str_repeat( 'd', 40 ), 'kind' => 'svg', 'svg' => '<svg></svg>' ),
							array( 'key' => '../../wp-config.php' ),
							'nope',
						),
						'fonts' => array(
							array( 'family' => 'Roboto Flex', 'key' => sha1( $font ), 'source' => $font ),
							array( 'family' => 'Inter', 'key' => str_repeat( 'b', 40 ), 'source' => 'https://example.com/other.woff2' ),
						),
					)
				);
				same( array( $a, str_repeat( 'd', 40 ), sha1( $font ) ), array_keys( $wanted ) );
				same( array( 'kind' => 'image', 'alt' => 'A wall', 'source' => 'https://example.com/a.jpg', 'svg' => '' ), $wanted[ $a ] );
				same( 'svg', $wanted[ str_repeat( 'd', 40 ) ]['kind'] );
				same( array( 'kind' => 'font', 'source' => $font ), $wanted[ sha1( $font ) ] );
				same( array(), WPBun_AI_Builder_Clone_Step::wanted( array( 'media' => 'nope' ) ) );
			}
		);
		check(
			'a picture is placed at its address on this site, and one that was not kept is an empty picture, never the source',
			static function (): void {
				$a    = str_repeat( 'a', 40 );
				$b    = str_repeat( 'b', 40 );
				$text = '<img src="https://wpbun-clone.invalid/' . $a . '.jpg"/> url("https://wpbun-clone.invalid/' . $b . '.webp") https://wpbun-clone.invalid/not-a-key.jpg';
				$out  = WPBun_AI_Builder_Clone_Media::place( $text, array( $a => 'https://example.test/wp-content/uploads/a.jpg' ) );
				truthy( false !== strpos( $out, '<img src="https://example.test/wp-content/uploads/a.jpg"/>' ), 'the kept picture is not placed' );
				truthy( false !== strpos( $out, 'url("https://example.test/wp-includes/images/blank.gif")' ), 'the missing picture is not blank' );
				same( 1, substr_count( $out, 'wpbun-clone.invalid' ), 'only what is no token stays' );
			}
		);
		check(
			'the build knows its own steps: the site, a page by its path, the end',
			static function (): void {
				foreach ( array( 'clone', 'clone:/', 'clone:/services', 'clone:/service-areas/bergen-county/paramus', 'clone:/-finish' ) as $step ) {
					same( 1, preg_match( WPBun_AI_Builder_Build_Steps::STEP, $step ), $step );
				}
				foreach ( array( 'clone:', 'clone:/../x', 'clone:/A', 'clone:/a b', 'clone:/' . str_repeat( 'a', 200 ), 'clone:/x<script>' ) as $step ) {
					same( 0, preg_match( WPBun_AI_Builder_Build_Steps::STEP, $step ), $step );
				}
			}
		);
	}
);

require __DIR__ . '/clone-capture-group.php';

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . ' failed' . "\n";
if ( $failed !== array() ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
