<?php
/**
 * Round 7, as far as it is plain PHP (docs/wordpress-builder/round-7.md): the plugin's own check of a logo SVG
 * WPBun designed, and the privacy policy written from facts only. A WordPress that lives in memory
 * (lib/fake-wordpress.php); no network, no model.
 *
 *   php tests/round-7.php
 *
 * tests/run.php runs this file as one of its groups. WordPress's sample page and post, the privacy policy page
 * option and their undo need a real WordPress: tests/in-wordpress/steps/18-round7.php.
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
$plugin   = dirname( __DIR__ ) . '/wpbun-ai-builder';
wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'svg', 'privacy-policy' ) );

// ---------------------------------------------------------------------- what the WordPress in memory does not have

function sanitize_email( $value ) {
	return filter_var( (string) $value, FILTER_VALIDATE_EMAIL ) ? (string) $value : '';
}
function untrailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' );
}
function home_url( $path = '' ) {
	return 'https://brightline.example' . $path;
}
function get_bloginfo( $what = '' ) {
	return 'Brightline Site';
}
function is_multisite() {
	return false;
}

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

$SVG = 'WPBun_AI_Builder_Svg';
$PP  = 'WPBun_AI_Builder_Privacy_Policy';

// ---------------------------------------------------------------------- the logo SVG, checked again here

group(
	'logo svg: the plugin keeps only what its own allow-list allows',
	static function () use ( $SVG ): void {
		check(
			'a clean mark passes as it is, with the namespace written by the plugin',
			static function () use ( $SVG ): void {
				$mark = '<svg viewBox="0 0 64 64"><title>Brightline</title><rect width="64" height="64" rx="14" fill="#0f766e"/><path d="M32 12 L44 36 A12 12 0 1 1 20 36 Z" fill="#ffffff"/><circle cx="44" cy="20" r="5" fill="#f59e0b"/></svg>';
				same( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><title>Brightline</title><rect width="64" height="64" rx="14" fill="#0f766e"/><path d="M32 12 L44 36 A12 12 0 1 1 20 36 Z" fill="#ffffff"/><circle cx="44" cy="20" r="5" fill="#f59e0b"/></svg>', $SVG::clean( $mark ) );
			}
		);
		check(
			'script, foreignObject, events, style, href, image, use, text and outside url() are dropped',
			static function () use ( $SVG ): void {
				$dirty = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" onload="alert(1)" style="background:url(http://evil.test/x.png)">'
					. '<script>alert(1)</script><foreignObject><div>x</div></foreignObject>'
					. '<rect width="64" height="64" fill="#0f766e" onclick="steal()"/>'
					. '<image href="http://evil.test/a.png" width="10" height="10"/><use xlink:href="#a"/>'
					. '<a href="javascript:alert(1)"><circle cx="1" cy="1" r="1"/></a>'
					. '<path d="M1 1 L2 2" fill="url(http://evil.test/#x)" stroke="url(#g)" style="fill:red"/>'
					. '<text x="1" y="1">Name</text></svg>';
				$clean = (string) $SVG::clean( $dirty );
				foreach ( array( 'script', 'onload', 'onclick', 'foreignObject', 'evil.test', 'href', 'style', '<image', '<use', '<a ', '<text', '<circle' ) as $bad ) {
					truthy( false === strpos( $clean, $bad ), $bad . ' was kept: ' . $clean );
				}
				truthy( false !== strpos( $clean, '<rect width="64" height="64" fill="#0f766e"/>' ), 'the rect was lost' );
				truthy( false !== strpos( $clean, 'stroke="url(#g)"' ), 'an inside url() was lost' );
			}
		);
		check(
			'an entity, a doctype, a processing instruction, no shape, no viewBox, too big or not SVG: refused',
			static function () use ( $SVG ): void {
				same( null, $SVG::clean( '<!DOCTYPE svg [<!ENTITY x "y">]><svg viewBox="0 0 1 1"><rect width="1" height="1"/></svg>' ) );
				same( null, $SVG::clean( '<?xml version="1.0"?><svg viewBox="0 0 1 1"><rect width="1" height="1"/></svg>' ) );
				same( null, $SVG::clean( '<svg viewBox="0 0 64 64"><title>Only words</title></svg>' ) );
				same( null, $SVG::clean( '<svg><rect width="1" height="1"/></svg>' ) );
				same( null, $SVG::clean( '<svg viewBox="0 0 64 64">' . str_repeat( '<rect width="1" height="1"/>', 600 ) . '</svg>' ) );
				same( null, $SVG::clean( '<html><body/></html>' ) );
				same( null, $SVG::clean( array( 'svg' ) ) );
				same( null, $SVG::clean( 'Here it is: <svg viewBox="0 0 1 1"><rect width="1" height="1"/></svg>' ) );
			}
		);
	}
);

// ---------------------------------------------------------------------- the privacy policy, from facts only

group(
	'privacy policy: written from the facts, nothing made up',
	static function () use ( $PP ): void {
		$brief = array(
			'name'    => 'Brightline Plumbing',
			'contact' => array(
				'email'    => 'hello@brightline.example',
				'phone'    => '+1 555 0100',
				'street'   => '12 Mill Road',
				'city'     => 'Cedar Falls',
				'postcode' => '50613',
				'country'  => 'US',
			),
		);
		$text  = static function ( array $content ): string {
			return (string) json_encode( $content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		};
		check(
			'the long-text pattern, one page title, the key that makes it the privacy page',
			static function () use ( $PP, $brief ): void {
				fake_wp_reset();
				$sections = $PP::sections( $brief );
				same( 1, count( $sections ) );
				same( 'long-text', $sections[0]['pattern'] );
				same( 'privacy.policy', $sections[0]['key'] );
				same( 1, $sections[0]['content']['level'] );
				same( 'Privacy Policy', $sections[0]['content']['title'] );
			}
		);
		check(
			'the business, its email, phone and address are there; who to write to for your rights',
			static function () use ( $PP, $brief, $text ): void {
				$all = $text( $PP::content( $brief, array( 'comments' => false, 'forms' => array(), 'analytics' => array() ) ) );
				foreach ( array( 'Brightline Plumbing', 'hello@brightline.example', '+1 555 0100', '12 Mill Road, Cedar Falls, 50613, US', 'brightline.example', 'Your rights' ) as $fact ) {
					truthy( false !== strpos( $all, $fact ), $fact . ' is missing' );
				}
			}
		);
		check(
			'a quiet site: no comments, no form, no counting, and no cookies for readers',
			static function () use ( $PP, $brief, $text ): void {
				$all = $text( $PP::content( $brief, array( 'comments' => false, 'forms' => array(), 'analytics' => array() ) ) );
				truthy( false !== strpos( $all, 'does not set cookies for visitors' ), 'the cookie line is missing' );
				foreach ( array( 'comment', 'form on this website', 'Counting visits', 'Google', 'Analytics' ) as $absent ) {
					truthy( false === stripos( $all, $absent ), $absent . ' is claimed on a site that does not have it' );
				}
			}
		);
		check(
			'comments, a form plugin and a counting plugin each add their own line, by name',
			static function () use ( $PP, $brief, $text ): void {
				$all = $text( $PP::content( $brief, array( 'comments' => true, 'forms' => array( 'Contact Form 7' ), 'analytics' => array( 'Koko Analytics' ) ) ) );
				truthy( false !== strpos( $all, 'If you leave a comment' ), 'comments' );
				truthy( false !== strpos( $all, 'saved in cookies' ), 'the comment cookies' );
				truthy( false === strpos( $all, 'does not set cookies for visitors' ), 'no cookies is still claimed' );
				truthy( false !== strpos( $all, 'form on this website' ), 'the form' );
				truthy( false !== strpos( $all, 'Koko Analytics' ), 'the counting tool' );
			}
		);
		check(
			'what is not given is left out, not guessed',
			static function () use ( $PP, $text ): void {
				$all = $text( $PP::content( array( 'name' => 'Brightline Plumbing', 'contact' => array() ), array( 'comments' => false, 'forms' => array(), 'analytics' => array() ) ) );
				foreach ( array( 'Email:', 'Phone:', 'Post:', '@' ) as $absent ) {
					truthy( false === strpos( $all, $absent ), $absent . ' is there without a fact' );
				}
				truthy( false !== strpos( $all, 'use the contact details on this website' ), 'the plain fallback line' );
			}
		);
		check(
			'the facts read from the site: comments from the setting, plugins only from the known lists',
			static function () use ( $PP ): void {
				fake_wp_reset();
				update_option( 'default_comment_status', 'closed' );
				update_option( 'active_plugins', array( 'contact-form-7/wp-contact-form-7.php', 'hello-dolly/hello.php', 'koko-analytics/koko-analytics.php' ) );
				same(
					array(
						'comments'  => false,
						'forms'     => array( 'Contact Form 7' ),
						'analytics' => array( 'Koko Analytics' ),
						// Round 8: the plugin's own contact form (not loaded here, so not on this site).
						'own_form'  => false,
						// Add-ons are in WPBun AI Builder Pro: the fact stays, always empty.
						'addons'    => array(),
					),
					$PP::facts()
				);
				update_option( 'default_comment_status', 'open' );
				same( true, $PP::facts()['comments'] );
			}
		);
		check(
			'every text fits the pattern\'s limits (title 80, intro 240, headings 60, paragraphs 500, 12 sections, 8 points)',
			static function () use ( $PP, $brief ): void {
				$long = $brief;
				$long['name'] = str_repeat( 'Brightline ', 7 );
				$c = $PP::content( $long, array( 'comments' => true, 'forms' => array( 'WPForms' ), 'analytics' => array( 'Matomo', 'Jetpack Stats' ) ) );
				truthy( mb_strlen( $c['title'] ) <= 80 && mb_strlen( $c['intro'] ) <= 240, 'title or intro' );
				truthy( count( $c['sections'] ) <= 12, 'sections' );
				foreach ( $c['sections'] as $one ) {
					truthy( mb_strlen( $one['title'] ) <= 60, 'heading ' . $one['title'] );
					truthy( count( $one['paragraphs'] ) >= 1 && count( $one['paragraphs'] ) <= 6, 'paragraphs of ' . $one['title'] );
					truthy( count( $one['points'] ?? array() ) <= 8, 'points of ' . $one['title'] );
					foreach ( $one['paragraphs'] as $paragraph ) {
						truthy( mb_strlen( $paragraph ) <= 500, 'a paragraph of ' . $one['title'] . ' is too long' );
					}
				}
			}
		);
	}
);

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . ' failed' . "\n";
if ( $failed !== array() ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
