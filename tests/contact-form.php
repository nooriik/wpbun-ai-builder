<?php
/**
 * Round 8, the contact form, as far as it is plain PHP (docs/wordpress-builder/round-8-contact-form.md): which
 * fields a form asks for, the signed token, the spam rules, the check and cleaning of what a visitor sends, the
 * form as drawn (labels, ids, aria), its words typed over in the preview, and one send from start to end (stored,
 * emailed, the limit per address, the honeypot, too fast, an expired token, email that fails). A WordPress that lives
 * in memory (lib/fake-wordpress.php); no network.
 *
 *   php tests/contact-form.php
 *
 * tests/run.php runs this file as one of its groups. The REST route, admin-post.php, the Messages screen, the
 * personal data tools and the block in the editor need a real WordPress: tests/in-wordpress/steps/20-contact-form.php
 * and tests/browser/contact-form.mjs.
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

// ---------------------------------------------------------------------- what the WordPress in memory does not have

const OBJECT            = 'OBJECT';
const MINUTE_IN_SECONDS = 60;
const HOUR_IN_SECONDS   = 3600;
const WPBUN_AI_BUILDER_FILE    = __DIR__ . '/../wpbun-ai-builder/wpbun-ai-builder.php';
const WPBUN_AI_BUILDER_VERSION = 'test';

$GLOBALS['mails']      = array();
$GLOBALS['mail_works'] = true;
$GLOBALS['transients'] = array();

function sanitize_textarea_field( $text ) {
	return implode( "\n", array_map( static fn ( $l ) => rtrim( (string) preg_replace( '/[ \t]+/', ' ', $l ) ), explode( "\n", strip_tags( (string) $text ) ) ) );
}
function sanitize_email( $value ) {
	return filter_var( (string) $value, FILTER_VALIDATE_EMAIL ) ? (string) $value : '';
}
function is_email( $value ) {
	return false !== filter_var( (string) $value, FILTER_VALIDATE_EMAIL ) ? (string) $value : false;
}
function wp_salt( $scheme = 'auth' ) {
	return 'test-salt-' . $scheme;
}
function get_transient( $key ) {
	return $GLOBALS['transients'][ $key ] ?? false;
}
function set_transient( $key, $value, $ttl = 0 ) {
	$GLOBALS['transients'][ $key ] = $value;

	return true;
}
function wp_mail( $to, $subject, $body, $headers = array() ) {
	if ( ! $GLOBALS['mail_works'] ) {
		return false;
	}
	$GLOBALS['mails'][] = compact( 'to', 'subject', 'body', 'headers' );

	return true;
}
function admin_url( $path = '' ) {
	return 'https://site.example/wp-admin/' . ltrim( (string) $path, '/' );
}
function rest_url( $path = '' ) {
	return 'https://site.example/wp-json/' . ltrim( (string) $path, '/' );
}
function home_url( $path = '' ) {
	return 'https://site.example' . $path;
}
function get_permalink( $id ) {
	return 'https://site.example/?p=' . (int) $id;
}
function esc_textarea( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_html__( $text, $domain = '' ) {
	return esc_html( $text );
}
function esc_attr__( $text, $domain = '' ) {
	return esc_attr( $text );
}
function selected( $a, $b, $echo = true ) {
	return (string) $a === (string) $b ? ' selected=\'selected\'' : '';
}
function get_privacy_policy_url() {
	return $GLOBALS['privacy_url'] ?? '';
}
function remove_query_arg( $keys, $url ) {
	return (string) preg_replace( '/[?&](' . implode( '|', array_map( 'preg_quote', (array) $keys ) ) . ')=[^&#]*/', '', (string) $url );
}
function wp_specialchars_decode( $text, $quotes = ENT_NOQUOTES ) {
	return htmlspecialchars_decode( (string) $text, ENT_QUOTES );
}
function get_page_by_path( $path, $output = OBJECT, $type = 'page' ) {
	foreach ( $GLOBALS['fake_wp']['posts'] as $post ) {
		if ( $post->post_type === $type && $post->post_name === $path ) {
			return $post;
		}
	}

	return null;
}
function get_the_ID() {
	return 0;
}

/** Stand-ins for the plugin's own classes the form reads from. */
final class WPBun_AI_Builder_Plugin {
	const OPTION_SITE = 'wpbun_ai_builder_site';
	public static function active_design() {
		return null;
	}
}
final class WPBun_AI_Builder_Rest {
	const ROUTE_NAMESPACE = 'wpbun-ai-builder/v1';
}
final class WPBun_AI_Builder_Edit_Inline {
	public static function was( string $text ): string {
		return substr( md5( $text ), 0, 16 );
	}
}

$plugin   = dirname( __DIR__ ) . '/wpbun-ai-builder';
wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'contact-form-check', 'contact-form', 'contact-form-send', 'contact-messages', 'messages-export' ) );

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
function same( $expected, $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( ( '' === $what ? '' : $what . ': ' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}
function truthy( $value, string $what ): void {
	if ( ! $value ) {
		throw new RuntimeException( $what );
	}
}

$C      = 'WPBun_AI_Builder_Contact_Form_Check';
$F      = 'WPBun_AI_Builder_Contact_Form';
$S      = 'WPBun_AI_Builder_Contact_Form_Send';
$secret = 'a-secret';
$now    = 1800000000;
$good   = static function ( array $more = array() ) use ( $C, $secret, $now ): array {
	return $more + array(
		'name'        => 'Dana Reyes',
		'email'       => 'dana@example.com',
		'message'     => 'The lights in the kitchen flicker when the oven is on.',
		'website_url' => '',
		'_elapsed'    => '8000',
	);
};
$token  = static function ( int $issued = 0, string $form = '12-abc123' ) use ( $C, $secret, $now ): array {
	return $C::read_token( $secret, $C::token( $secret, $form, $issued > 0 ? $issued : $now - 30 ), $now );
};
$plain  = $C::fields( array() );

group(
	'contact form: which fields a form asks for',
	static function () use ( $C ): void {
		check(
			'by default: name, email and message, all required, as the Astro form',
			static function () use ( $C ): void {
				$f = $C::fields( array() );
				same( array( true, true ), $f['name'] );
				same( array( true, true ), $f['email'] );
				same( array( false, false ), $f['phone'] );
				same( array( true, true ), $f['message'] );
				same( false, $f['either'] );
			}
		);
		check(
			'email and phone both shown: one is enough, unless the owner made one required',
			static function () use ( $C ): void {
				$f = $C::fields( array( 'showPhone' => true ) );
				same( array( true, false ), $f['email'] );
				same( array( true, false ), $f['phone'] );
				same( true, $f['either'] );
				$f = $C::fields( array( 'showPhone' => true, 'requirePhone' => true ) );
				same( array( true, true ), $f['phone'] );
				same( false, $f['either'] );
			}
		);
		check(
			'phone alone is required; neither email nor phone brings email back',
			static function () use ( $C ): void {
				$f = $C::fields( array( 'showEmail' => false, 'showPhone' => true ) );
				same( array( false, false ), $f['email'] );
				same( array( true, true ), $f['phone'] );
				$f = $C::fields( array( 'showEmail' => false, 'showPhone' => false ) );
				same( array( true, true ), $f['email'] );
			}
		);
		check(
			'the topic shows only when there is something to pick; required only when asked',
			static function () use ( $C ): void {
				same( array( false, false ), $C::fields( array( 'showTopic' => true ), 0 )['topic'] );
				same( array( true, false ), $C::fields( array( 'showTopic' => true ), 3 )['topic'] );
				same( array( true, true ), $C::fields( array( 'showTopic' => true, 'requireTopic' => true ), 3 )['topic'] );
				same( array( true, false ), $C::fields( array( 'showPlace' => true ) )['place'] );
			}
		);
		check(
			'a value that is not a boolean is not taken for one',
			static function () use ( $C ): void {
				same( array( false, false ), $C::fields( array( 'showPhone' => 'yes' ) )['phone'] );
			}
		);
	}
);

group(
	'contact form: the signed token',
	static function () use ( $C, $secret, $now ): void {
		check(
			'a fresh token reads back with its form and time',
			static function () use ( $C, $secret, $now ): void {
				$read = $C::read_token( $secret, $C::token( $secret, '12-abc123', $now - 10 ), $now );
				same( true, $read['ok'] );
				same( '12-abc123', $read['form'] );
				same( $now - 10, $read['issued'] );
			}
		);
		check(
			'a changed form, time or signature, another secret or junk is refused as bad',
			static function () use ( $C, $secret, $now ): void {
				$t = $C::token( $secret, '12-abc123', $now - 10 );
				foreach ( array( str_replace( '12-abc123', '13-abc123', $t ), str_replace( '.' . ( $now - 10 ) . '.', '.' . ( $now - 5 ) . '.', $t ), substr( $t, 0, -1 ) . ( '0' === substr( $t, -1 ) ? '1' : '0' ), 'v1.x', '', null, array( $t ), str_repeat( 'a', 300 ) ) as $bad ) {
					same( 'bad', $C::read_token( $secret, $bad, $now )['problem'] );
				}
				same( 'bad', $C::read_token( 'other', $t, $now )['problem'] );
			}
		);
		check(
			'older than 12 hours: expired; from the future: bad',
			static function () use ( $C, $secret, $now ): void {
				same( 'expired', $C::read_token( $secret, $C::token( $secret, '1-a', $now - 43201 ), $now )['problem'] );
				same( '', $C::read_token( $secret, $C::token( $secret, '1-a', $now - 43200 ), $now )['problem'] );
				same( 'bad', $C::read_token( $secret, $C::token( $secret, '1-a', $now + 3600 ), $now )['problem'] );
			}
		);
		check(
			'a form id that is not digits-hex becomes 0-0 (nothing else can ride in a token)',
			static function () use ( $C ): void {
				same( '0-0', $C::form_id( '1-<script>' ) );
				same( '0-0', $C::form_id( '../1-a' ) );
				same( '44-0f', $C::form_id( '44-0f' ) );
			}
		);
	}
);

group(
	'contact form: spam rules',
	static function () use ( $C, $good, $token, $plain, $now ): void {
		check(
			'the honeypot filled in: spam, answered like a success, nothing checked further',
			static function () use ( $C, $good, $token, $plain, $now ): void {
				$out = $C::check( $good( array( 'website_url' => 'https://spam.example' ) ), $plain, array(), $token(), $now );
				same( true, $out['spam'] );
				same( array(), $out['values'] );
				same( true, $C::check( $good( array( 'website_url' => array( 'x' ) ) ), $plain, array(), $token(), $now )['spam'] );
			}
		);
		check(
			'sent under 3 seconds after the token, or with a script time under 3000 ms: too fast',
			static function () use ( $C, $good, $token, $plain, $now ): void {
				same( 'fast', $C::check( $good(), $plain, array(), $token( $now - 2 ), $now )['problem'] );
				same( 'fast', $C::check( $good( array( '_elapsed' => '1200' ) ), $plain, array(), $token(), $now )['problem'] );
				same( '', $C::check( $good( array( '_elapsed' => '' ) ), $plain, array(), $token(), $now )['problem'], 'without the script' );
				same( '', $C::check( $good(), $plain, array(), $token( $now - 3 ), $now )['problem'] );
			}
		);
		check(
			'an expired or bad token stops the form before its fields are read',
			static function () use ( $C, $good, $token, $plain, $now ): void {
				same( 'expired', $C::check( $good(), $plain, array(), $token( $now - 50000 ), $now )['problem'] );
				same( 'bad', $C::check( $good(), $plain, array(), array( 'ok' => false, 'form' => '', 'issued' => 0, 'problem' => 'bad' ), $now )['problem'] );
			}
		);
		check(
			'links: two are fine, a third is refused (http, https and www all count)',
			static function () use ( $C, $good, $token, $plain, $now ): void {
				same( 3, $C::links( 'see http://a.example and https://b.example or www.c.example' ) );
				$two = 'Photos at https://a.example/1 and www.a.example/2, thank you.';
				same( array(), $C::check( $good( array( 'message' => $two ) ), $plain, array(), $token(), $now )['errors'] );
				$three = $two . ' Also http://a.example/3';
				same( 'Your message has too many links. Remove some and send it again.', $C::check( $good( array( 'message' => $three ) ), $plain, array(), $token(), $now )['errors']['message'] ?? '' );
			}
		);
	}
);

group(
	'contact form: what a visitor sends is checked and cleaned',
	static function () use ( $C, $good, $token, $plain, $now ): void {
		check(
			'a good form: no errors, the values clean',
			static function () use ( $C, $good, $token, $plain, $now ): void {
				$out = $C::check( $good(), $plain, array(), $token(), $now );
				same( array(), $out['errors'] );
				same( false, $out['spam'] );
				same( array( 'name', 'email', 'message' ), array_keys( $out['values'] ) );
			}
		);
		check(
			'tags, control characters and line breaks are taken out of one-line fields; a message keeps its lines',
			static function () use ( $C, $good, $token, $plain, $now ): void {
				$out = $C::check( $good( array( 'name' => "<b>Dana</b>\r\nBcc: x@evil.example", 'message' => "Hello <script>alert(1)</script>there,\r\n\r\n\r\n\r\nthe lights flicker." ) ), $plain, array(), $token(), $now );
				same( 'Dana Bcc: x@evil.example', $out['values']['name'] );
				truthy( false === strpos( $out['values']['name'], "\n" ), 'a line break stayed in the name' );
				truthy( false === strpos( $out['values']['message'], '<' ), 'a tag stayed in the message' );
				truthy( false === strpos( $out['values']['message'], "\n\n\n" ), 'more than one empty line stayed' );
				truthy( false !== strpos( $out['values']['message'], "\n\nthe lights" ), 'the paragraph break went' );
			}
		);
		check(
			'empty name, bad email, short message: each field says what to do',
			static function () use ( $C, $good, $token, $plain, $now ): void {
				$out = $C::check( $good( array( 'name' => ' ', 'email' => 'dana@', 'message' => 'Hi' ) ), $plain, array(), $token(), $now );
				same( 'Enter your name.', $out['errors']['name'] );
				same( 'Enter an email address like name@example.com.', $out['errors']['email'] );
				same( 'Write a little more: at least 10 characters.', $out['errors']['message'] );
				$out = $C::check( $good( array( 'email' => '', 'message' => '' ) ), $plain, array(), $token(), $now );
				same( 'Enter your email address, so we can reply.', $out['errors']['email'] );
				same( 'Write your message.', $out['errors']['message'] );
			}
		);
		check(
			'length limits: name 120, email 190, phone 40, place 100, message 5000 characters (multibyte counted as one)',
			static function () use ( $C, $good, $token, $now ): void {
				$f   = $C::fields( array( 'showPhone' => true, 'showPlace' => true ) );
				$out = $C::check( $good( array( 'name' => str_repeat( 'é', 120 ) ) ), $f, array(), $token(), $now );
				truthy( ! isset( $out['errors']['name'] ), '120 characters were refused' );
				$out = $C::check(
					$good(
						array(
							'name'    => str_repeat( 'a', 121 ),
							'email'   => str_repeat( 'a', 180 ) . '@example.com',
							'phone'   => str_repeat( '1', 41 ),
							'place'   => str_repeat( 'p', 101 ),
							'message' => str_repeat( 'm ', 2501 ),
						)
					),
					$f,
					array(),
					$token(),
					$now
				);
				same( array( 'name', 'email', 'phone', 'place', 'message' ), array_keys( $out['errors'] ) );
				same( 'Keep this under 120 characters.', $out['errors']['name'] );
			}
		);
		check(
			'email or phone: one of them is needed, a phone needs 6 digits and only phone characters',
			static function () use ( $C, $good, $token, $now ): void {
				$f = $C::fields( array( 'showPhone' => true ) );
				same( 'Enter your email address or your phone number, so we can reply.', $C::check( $good( array( 'email' => '', 'phone' => '' ) ), $f, array(), $token(), $now )['errors']['email'] ?? '' );
				same( array(), $C::check( $good( array( 'email' => '', 'phone' => '+44 (0)20 7946-0018' ) ), $f, array(), $token(), $now )['errors'] );
				same( 'Enter a phone number with at least 6 digits.', $C::check( $good( array( 'phone' => '12345' ) ), $f, array(), $token(), $now )['errors']['phone'] ?? '' );
				same( 'Enter a phone number with at least 6 digits.', $C::check( $good( array( 'phone' => 'call 0123456' ) ), $f, array(), $token(), $now )['errors']['phone'] ?? '' );
			}
		);
		check(
			'the topic must be one of the options; a field the form does not show is never read',
			static function () use ( $C, $good, $token, $now ): void {
				$f = $C::fields( array( 'showTopic' => true, 'requireTopic' => true ), 2 );
				same( 'Pick one of the options.', $C::check( $good( array( 'topic' => 'Free money' ) ), $f, array( 'Lighting', 'Something else' ), $token(), $now )['errors']['topic'] ?? '' );
				same( 'Pick what you need help with.', $C::check( $good(), $f, array( 'Lighting', 'Something else' ), $token(), $now )['errors']['topic'] ?? '' );
				same( 'Lighting', $C::check( $good( array( 'topic' => 'Lighting' ) ), $f, array( 'Lighting', 'Something else' ), $token(), $now )['values']['topic'] );
				$out = $C::check( $good( array( 'phone' => 'x', 'place' => 'y' ) ), $C::fields( array() ), array(), $token(), $now );
				same( false, isset( $out['values']['phone'] ) || isset( $out['values']['place'] ) );
			}
		);
		check(
			'an email address that could carry a header or a second address is refused',
			static function () use ( $C, $good, $token, $plain, $now ): void {
				foreach ( array( 'a@b.example, c@d.example', 'a@b.example>', '"a"@b.example', 'a b@c.example', 'a@-b.example' ) as $bad ) {
					truthy( isset( $C::check( $good( array( 'email' => $bad ) ), $plain, array(), $token(), $now )['errors']['email'] ), $bad . ' was accepted' );
				}
			}
		);
	}
);

group(
	'contact form: the block settings, topics and the form as drawn',
	static function () use ( $F, $S ): void {
		check(
			'settings: the owner\'s words (tags taken out, cut to their limit) or the plain default',
			static function () use ( $F ): void {
				$s = $F::settings( array( 'submitLabel' => '<em>Send request</em>', 'nameLabel' => '  ', 'successNote' => str_repeat( 'x', 400 ), 'showPhone' => true ) );
				same( 'Send request', $s['submitLabel'] );
				same( 'Your name', $s['nameLabel'] );
				same( 300, strlen( $s['successNote'] ) );
				same( true, $s['showPhone'] );
				same( false, $s['showPlace'] );
			}
		);
		check(
			'the fingerprint follows the settings, not the order of the attributes',
			static function () use ( $F ): void {
				same( $F::fingerprint( array( 'showPhone' => true, 'submitLabel' => 'Go' ) ), $F::fingerprint( array( 'submitLabel' => 'Go', 'showPhone' => true ) ) );
				truthy( $F::fingerprint( array() ) !== $F::fingerprint( array( 'submitLabel' => 'Go' ) ), 'a change of words kept the fingerprint' );
				same( $F::fingerprint( array() ), $F::fingerprint( array( 'submitLabel' => '' ) ) );
			}
		);
		check(
			'topics: the owner\'s list, else the services of the brief, else the pages under Services; "Something else" last',
			static function () use ( $F ): void {
				fake_wp_reset();
				same( array(), $F::topics( $F::settings( array() ) ) );
				$parent = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Services', 'post_name' => 'services' ) );
				wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'EV chargers', 'post_parent' => $parent ) );
				truthy( in_array( 'EV chargers', $F::topics( $F::settings( array() ) ), true ), 'a page under Services is not a topic' );
				update_option( 'wpbun_ai_builder_brief', array( 'services' => array( 'Rewiring', 'Lighting' ) ) );
				same( array( 'Rewiring', 'Lighting', 'Something else' ), $F::topics( $F::settings( array() ) ) );
				same( array( 'Leak', 'Boiler', 'Something else' ), $F::topics( $F::settings( array( 'topics' => "Leak\n\n<b>Boiler</b>\nLeak" ) ) ) );
			}
		);
		check(
			'drawn: every field has a label tied to it, required fields say so, errors are tied with aria-describedby',
			static function () use ( $F, $S ): void {
				fake_wp_reset();
				$html = $F::render( array( 'showPhone' => true, 'submitLabel' => 'Send request' ) );
				preg_match_all( '/<label for="([^"]+)"/', $html, $labels );
				preg_match_all( '/<(?:input|textarea|select)[^>]* id="([^"]+)"/', $html, $ids );
				same( $labels[1], $ids[1], 'labels and fields' );
				same( 4, count( $ids[1] ) );
				truthy( false !== strpos( $html, 'name="name" required aria-required="true"' ), 'the name is not marked required' );
				truthy( 1 === preg_match( '/name="email"[^>]*aria-describedby="[^"]*-either"/', $html ), 'email is not tied to the "one is enough" hint' );
				truthy( 1 === preg_match( '/role="status"[^>]*hidden/', $html ), 'no hidden status for the success' );
				truthy( 1 === preg_match( '/role="alert"/', $html ), 'no alert for problems' );
				truthy( false !== strpos( $html, 'Send request' ), 'the button words' );
				truthy( false !== strpos( $html, 'name="website_url"' ) && false !== strpos( $html, 'tabindex="-1"' ), 'the honeypot' );
				truthy( 1 === preg_match( '/name="_wpbun_form" value="v1\.\d+\.0-[a-f0-9]+\.[a-f0-9]{32}"/', $html ), 'the token' );
				truthy( false !== strpos( $html, 'action="https://site.example/wp-admin/admin-post.php"' ), 'without JavaScript the form posts to admin-post.php' );
				truthy( false === strpos( $html, 'Privacy Policy' ), 'a privacy link without a privacy page' );
				$GLOBALS['privacy_url'] = 'https://site.example/privacy/';
				truthy( false !== strpos( $F::render( array() ), '<a href="https://site.example/privacy/">Privacy Policy</a>' ), 'the privacy link' );
			}
		);
		check(
			'the owner\'s words are escaped where they are drawn',
			static function () use ( $F ): void {
				$html = $F::render( array( 'nameLabel' => 'Name "x" & <y>', 'topics' => "A & B\nC" , 'showTopic' => true ) );
				truthy( false === strpos( $html, '<y>' ), 'a tag in a label came through' );
				truthy( false !== strpos( $html, '<option value="A &amp; B">A &amp; B</option>' ), 'a topic is not escaped' );
			}
		);
		check(
			'typed over in the preview: plain words stored in the block, the old words checked, never empty',
			static function () use ( $F ): void {
				$block = array( 'blockName' => 'wpbun/contact-form', 'attrs' => array() );
				$was   = substr( md5( 'Send message' ), 0, 16 );
				$done  = $F::inline_edit( $block, 'submitLabel', 'Book a <strong>visit</strong> &amp; more', $was );
				same( 'Book a visit & more', $done['block']['attrs']['submitLabel'] );
				same( 'Book a visit &amp; more', $done['html'] );
				same( null, $F::inline_edit( $block, 'submitLabel', 'x', 'wrong' ), 'stale' );
				same( null, $F::inline_edit( $block, 'topics', 'x', $was ), 'not a text' );
				same( null, $F::inline_edit( array( 'blockName' => 'core/paragraph' ), 'submitLabel', 'x', $was ), 'another block' );
				truthy( is_wp_error( $F::inline_edit( $block, 'submitLabel', ' <br> ', $was ) ), 'an empty text was taken' );
				same( null, $F::inline_edit( $block, 'submitLabel', 'Send message', $was )['block'], 'nothing changed' );
			}
		);
	}
);

group(
	'contact form: one send from start to end',
	static function () use ( $C, $S, $F, $good ): void {
		$send = static function ( array $raw ) use ( $C, $S ): array {
			return $S::handle( $raw );
		};
		$fresh = static function ( int $ago = 30 ) use ( $C, $S ): string {
			return $C::token( $S::secret(), '0-' . WPBun_AI_Builder_Contact_Form::fingerprint( array() ), time() - $ago );
		};
		check(
			'a good form: stored as a private message with its details, emailed to the brief\'s address with Reply-To',
			static function () use ( $send, $fresh, $good, $S ): void {
				fake_wp_reset();
				$GLOBALS['mails']      = array();
				$GLOBALS['transients'] = array();
				update_option( 'admin_email', 'admin@site.example' );
				update_option( 'wpbun_ai_builder_brief', array( 'contact' => array( 'email' => 'owner@brightline.example' ) ) );
				$out = $send( $good( array( '_wpbun_form' => $fresh() ) ) );
				same( true, $out['ok'] );
				same( 'Thanks, your message is on its way. We will reply soon.', $out['message'] );
				$post = get_post( $out['stored'] );
				same( 'wpbun_message', $post->post_type );
				same( 'private', $post->post_status );
				same( 'Dana Reyes', $post->post_title );
				same( 'dana@example.com', get_post_meta( $post->ID, '_wpbun_message_email', true ) );
				same( '0', get_post_meta( $post->ID, '_wpbun_message_read', true ) );
				same( 'sent', get_post_meta( $post->ID, '_wpbun_message_mail', true ) );
				same( 1, count( $GLOBALS['mails'] ) );
				$mail = $GLOBALS['mails'][0];
				same( 'owner@brightline.example', $mail['to'] );
				same( 'New message from your website: Dana Reyes', $mail['subject'] );
				truthy( in_array( 'Reply-To: "Dana Reyes" <dana@example.com>', $mail['headers'], true ), 'Reply-To: ' . implode( ' | ', $mail['headers'] ) );
				truthy( false !== strpos( $mail['body'], 'The lights in the kitchen flicker' ), 'the message is not in the email' );
			}
		);
		check(
			'submissions keep the form and the page they were sent from (this site only); the CSV has them, and a formula cell is made plain text',
			static function () use ( $send, $fresh, $good ): void {
				fake_wp_reset();
				$GLOBALS['mails']      = array();
				$GLOBALS['transients'] = array();
				update_option( 'admin_email', 'admin@site.example' );
				$out  = $send( $good( array( '_wpbun_form' => $fresh(), '_wpbun_back' => home_url( '/services/roofing/' ), 'message' => '=HYPERLINK("http://x")' ) ) );
				$id   = (int) $out['stored'];
				same( array( '/services/roofing/', $out['form'] ), array( get_post_meta( $id, '_wpbun_message_from', true ), get_post_meta( $id, '_wpbun_message_form', true ) ) );
				$away = $send( $good( array( '_wpbun_form' => $fresh( 40 ), '_wpbun_back' => 'https://elsewhere.example/a/' ) ) );
				same( '', get_post_meta( (int) $away['stored'], '_wpbun_message_from', true ) );
				$rows = WPBun_AI_Builder_Messages_Export::rows( array( $id ) );
				same( array( 'Date', 'Name', 'Email', 'Phone', 'Topic', 'Town', 'Message', 'Agreed to contact', 'Form', 'Sent from', 'Read', 'Emailed' ), $rows[0] );
				same( 2, count( $rows ) );
				$csv = WPBun_AI_Builder_Messages_Export::csv( $rows );
				truthy( false !== strpos( $csv, '"\'=HYPERLINK(""http://x"")"' ) && false !== strpos( $csv, '"/services/roofing/"' ), $csv );
			}
		);
		check(
			'where messages go: the owner\'s choice, else the brief, else the site details, else admin_email',
			static function () use ( $S ): void {
				fake_wp_reset();
				update_option( 'admin_email', 'admin@site.example' );
				same( 'admin@site.example', $S::recipient() );
				update_option( 'wpbun_ai_builder_site', array( 'email' => 'site@site.example' ) );
				same( 'site@site.example', $S::recipient() );
				update_option( 'wpbun_ai_builder_brief', array( 'contact' => array( 'email' => 'brief@site.example' ) ) );
				same( 'brief@site.example', $S::recipient() );
				update_option( 'wpbun_ai_builder_form', array( 'to' => 'chosen@site.example' ) );
				same( 'chosen@site.example', $S::recipient() );
				update_option( 'wpbun_ai_builder_form', array( 'to' => 'not an address' ) );
				same( 'brief@site.example', $S::recipient() );
			}
		);
		check(
			'email fails: the visitor still sees the success, the message is kept and marked, the owner gets a note',
			static function () use ( $send, $fresh, $good ): void {
				fake_wp_reset();
				$GLOBALS['transients'] = array();
				$GLOBALS['mail_works'] = false;
				update_option( 'admin_email', 'admin@site.example' );
				$out = $send( $good( array( '_wpbun_form' => $fresh() ) ) );
				$GLOBALS['mail_works'] = true;
				same( true, $out['ok'] );
				same( false, $out['mailed'] );
				same( 'failed', get_post_meta( $out['stored'], '_wpbun_message_mail', true ) );
				same( 'admin@site.example', get_option( 'wpbun_ai_builder_form_mail' )['to'] ?? null );
				$send( $good( array( '_wpbun_form' => $fresh() ) ) );
				same( false, get_option( 'wpbun_ai_builder_form_mail', false ), 'the note stays after an email went out' );
			}
		);
		check(
			'the honeypot: success for the bot, nothing stored, nothing sent',
			static function () use ( $send, $fresh, $good ): void {
				fake_wp_reset();
				$GLOBALS['mails']      = array();
				$GLOBALS['transients'] = array();
				$out = $send( $good( array( '_wpbun_form' => $fresh(), 'website_url' => 'x' ) ) );
				same( true, $out['ok'] );
				same( 0, $out['stored'] );
				same( array(), $GLOBALS['mails'] );
				same( array(), get_posts( array( 'post_type' => 'wpbun_message', 'post_status' => 'any' ) ) );
			}
		);
		check(
			'too fast and expired: refused with a sentence, nothing stored; expired comes with a new token',
			static function () use ( $send, $fresh, $good, $C, $S ): void {
				fake_wp_reset();
				$GLOBALS['transients'] = array();
				$fast = $send( $good( array( '_wpbun_form' => $fresh( 1 ) ) ) );
				same( 'fast', $fast['problem'] );
				same( 0, $fast['stored'] );
				$old = $send( $good( array( '_wpbun_form' => $fresh( 50000 ) ) ) );
				same( 'expired', $old['problem'] );
				same( true, $C::read_token( $S::secret(), $old['token'], time() )['ok'], 'the new token' );
				same( array(), get_posts( array( 'post_type' => 'wpbun_message', 'post_status' => 'any' ) ) );
			}
		);
		check(
			'five messages an hour from one address; the sixth is refused, nothing stored',
			static function () use ( $send, $fresh, $good ): void {
				fake_wp_reset();
				$GLOBALS['transients'] = array();
				$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
				for ( $i = 0; $i < 5; $i++ ) {
					same( true, $send( $good( array( '_wpbun_form' => $fresh() ) ) )['ok'], 'message ' . ( $i + 1 ) );
				}
				$sixth = $send( $good( array( '_wpbun_form' => $fresh() ) ) );
				same( 'rate', $sixth['problem'] );
				same( 5, count( get_posts( array( 'post_type' => 'wpbun_message', 'post_status' => 'any', 'numberposts' => -1 ) ) ) );
				$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
				same( true, $send( $good( array( '_wpbun_form' => $fresh() ) ) )['ok'], 'another address' );
				foreach ( array_keys( $GLOBALS['transients'] ) as $key ) {
					truthy( false === strpos( $key, '203.0.113' ), 'the address is in a key' );
				}
			}
		);
		check(
			'errors in the fields: one sentence for the form and one per field, nothing stored',
			static function () use ( $send, $fresh, $good ): void {
				fake_wp_reset();
				$GLOBALS['transients'] = array();
				$out = $send( $good( array( '_wpbun_form' => $fresh(), 'email' => 'nope' ) ) );
				same( 'fields', $out['problem'] );
				same( array( 'email' ), array_keys( $out['errors'] ) );
				same( 0, $out['stored'] );
			}
		);
		check(
			'the settings come from the block on the page the token names, not from the visitor',
			static function () use ( $send, $good, $C, $S, $F ): void {
				fake_wp_reset();
				$GLOBALS['transients'] = array();
				$attrs = array( 'showPhone' => true, 'showEmail' => false, 'successNote' => 'We will call you.' );
				$page  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => '<!-- wp:wpbun/contact-form ' . json_encode( $attrs ) . ' /-->' ) );
				$tok   = $C::token( $S::secret(), $page . '-' . $F::fingerprint( $attrs ), time() - 30 );
				$out   = $send( $good( array( '_wpbun_form' => $tok, 'email' => '', 'phone' => '' ) ) );
				same( array( 'phone' ), array_keys( $out['errors'] ), 'phone alone is required on this form' );
				$out = $send( $good( array( '_wpbun_form' => $tok, 'phone' => '0123 456 789' ) ) );
				same( 'We will call you.', $out['message'] );
				same( '', get_post_meta( $out['stored'], '_wpbun_message_email', true ), 'a field the form does not show was kept' );
			}
		);
		check(
			'placeholders, a consent box that must be ticked, and a recipient of its own; a form without them keeps its fingerprint',
			static function () use ( $send, $good, $C, $S, $F ): void {
				fake_wp_reset();
				$GLOBALS['transients'] = array();
				$GLOBALS['mails']      = array();
				$plain = $F::fingerprint( array( 'showPhone' => true ) );
				same( $plain, $F::fingerprint( array( 'showPhone' => true, 'showConsent' => false, 'recipient' => 'not an address', 'emailPlaceholder' => '' ) ), 'unused new settings changed the fingerprint' );
				$attrs = array( 'showConsent' => true, 'consentLabel' => 'Yes, call me', 'emailPlaceholder' => 'you@example.com', 'showTopic' => true, 'topics' => "Roof\nWall", 'topicPlaceholder' => 'Pick a job', 'recipient' => 'Quotes@Example.com' );
				$html  = $F::render( $attrs );
				truthy( false !== strpos( $html, 'placeholder="you@example.com"' ) && false !== strpos( $html, '<option value="">Pick a job</option>' ), 'the placeholders' );
				truthy( 1 === preg_match( '#<label class="wpbun-form__consent[^"]*"><input id="[^"]+" name="consent" required[^>]* type="checkbox" value="1"[^>]*> <span>Yes, call me</span></label>#', $html ), 'the consent box' );
				same( 'quotes@example.com', $F::settings( $attrs )['recipient'] );
				$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => '<!-- wp:wpbun/contact-form ' . json_encode( $attrs ) . ' /-->' ) );
				$tok  = $C::token( $S::secret(), $page . '-' . $F::fingerprint( $attrs ), time() - 30 );
				$out  = $send( $good( array( '_wpbun_form' => $tok ) ) );
				same( 'Tick the box to agree, then send the form.', $out['errors']['consent'] ?? '', 'an unticked box was taken' );
				$out = $send( $good( array( '_wpbun_form' => $tok, 'consent' => '1' ) ) );
				truthy( $out['ok'] && $out['stored'] > 0, json_encode( $out ) );
				same( 'yes', get_post_meta( $out['stored'], '_wpbun_message_consent', true ) );
				$mail = end( $GLOBALS['mails'] );
				same( 'quotes@example.com', $mail['to'] ?? '', 'the form\'s own recipient' );
				truthy( false !== strpos( (string) ( $mail['body'] ?? '' ), 'Agreed to be contacted: yes' ), 'the email says the box was ticked' );
			}
		);
	}
);

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . " failed\n";
if ( array() !== $failed ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
