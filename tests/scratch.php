<?php
/**
 * Round 8, a site started from scratch (docs/wordpress-builder/round-8-from-scratch.md), as far as it is plain PHP:
 * the plain plan without a connection, WPBun's plan (checked, kept, assembled), the pages, menu and footer links
 * code makes from a plan, every section rendering with something in it, and the font pairing of set_brand. A
 * WordPress that lives in memory (lib/fake-wordpress.php); no network, no model.
 *
 *   php tests/scratch.php
 *
 * tests/run.php runs this file as one of its groups. The browser half is tests/browser/scratch.mjs.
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

$GLOBALS['fake_posted'] = array();
$GLOBALS['fake_reply']  = null;

function untrailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' );
}
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( (string) $url, $component );
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function sanitize_textarea_field( $text ) {
	return trim( strip_tags( (string) $text ) );
}
function wp_remote_post( $url, $args ) {
	$GLOBALS['fake_posted'][] = array(
		'url'  => $url,
		'args' => $args,
	);

	return $GLOBALS['fake_reply'];
}
function wp_remote_retrieve_response_code( $answer ) {
	return $answer['response']['code'] ?? 0;
}
function wp_remote_retrieve_body( $answer ) {
	return $answer['body'] ?? '';
}
// The client logs a failed request with error_log(); here it goes nowhere.
ini_set( 'error_log', '/dev/null' );
ini_set( 'log_errors', '1' );

wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'colour', 'brand-palette', 'blocks', 'content', 'pattern', 'design', 'designs', 'design-sources', 'plugin', 'signature', 'wpbun-client', 'ai-transport', 'free-site', 'own-key', 'admin-brief', 'content-provider', 'sample-content-provider', 'own-content', 'ai-copy', 'wpbun-content-provider', 'admin-plan', 'menu', 'look', 'instructions', 'admin-flow', 'catalogue', 'scratch', 'scratch-content-provider', 'global-styles' ) );
// edit/ hands the signed requests to WPBun to build/ when the plugin is loaded; this test loads no Edit with AI.
WPBun_AI_Builder_Build_Above::hand( 'client', 'WPBun_AI_Builder_Wpbun_Client' );

// The plugin ships no designs: every design of the repository, installed through the download path (lib/designs.php).
require_once __DIR__ . '/lib/designs.php';
$installed = wpbun_test_designs();
WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );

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
		$GLOBALS['fake_posted'] = array();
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

if ( ! function_exists( 'get_template' ) ) {
	function get_template() {
		return 'hello-wpbun';
	}
}

defined( 'OBJECT' ) || define( 'OBJECT', 'OBJECT' );
if ( ! function_exists( 'get_page_by_path' ) ) {
	function get_page_by_path( $path, $output = null, $type = null ) {
		return null;
	}
}

/** A café that starts from scratch. */
function cafe( array $over = array() ): array {
	return array_replace_recursive(
		array(
			'name'        => 'Linden Café',
			'business'    => array( 'mode' => 'other', 'type' => '', 'label' => 'Café' ),
			'description' => 'A small neighbourhood café by the park. We roast our own coffee and bake cakes every morning.',
			'language'    => 'en',
			'design'      => 'base',
			'contact'     => array( 'phone' => '020 7946 0321', 'email' => 'hello@linden.test', 'street' => '3 Park Row', 'city' => 'Leeds', 'postcode' => 'LS1 2AB', 'country' => 'GB', 'hours' => 'Mon to Sat 8 to 5', 'area' => '', 'social' => array() ),
			'services'    => array( 'Coffee', 'Breakfast', 'Lunch' ),
			'pages_off'   => array(),
		),
		$over
	);
}

/** A dental clinic without an address on the site. */
function clinic(): array {
	return cafe(
		array(
			'name'        => 'Harbour Dental',
			'business'    => array( 'label' => 'Dentist' ),
			'description' => 'A family dental clinic with two dentists and a hygienist.',
			'contact'     => array( 'street' => '', 'hours' => '', 'city' => 'Bristol' ),
			'services'    => array( 'Check-ups', 'Teeth whitening' ),
		)
	);
}

/** Everything a provider builds for base. */
function built_base( WPBun_AI_Builder_Content_Provider $provider, array $brief ): array {
	$design = WPBun_AI_Builder_Designs::get( 'base' );

	return array(
		'site'  => $provider->site( $design, $brief ),
		'pages' => $provider->pages( $design, $brief ),
		'menu'  => $provider->menu( $design, $brief ),
	);
}

/**
 * What is wrong with a built site from scratch: a link that leads nowhere, a section that renders empty or with an
 * error, a page without exactly one h1, placeholder words.
 *
 * @return string[]
 */
function scratch_problems( array $site ): array {
	$design   = WPBun_AI_Builder_Designs::get( 'base' );
	$photos   = WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' );
	$facts    = $site['site']['facts'];
	$problems = array();
	$routes   = array();
	foreach ( $site['pages'] as $page ) {
		$routes[ ! empty( $page['front_page'] ) ? '/' : '/' . $page['slug'] . '/' ] = true;
		foreach ( ! empty( $page['front_page'] ) ? $page['sections'] : array() as $section ) {
			if ( isset( $section['anchor'] ) ) {
				$routes[ '/#' . $section['anchor'] ] = true;
			}
		}
	}
	foreach ( $site['pages'] as $page ) {
		$markup = '';
		foreach ( $page['sections'] as $section ) {
			$result = WPBun_AI_Builder_Designs::render( $design, $section['pattern'], $section['content'], $facts, $photos, $section['key'], $section['anchor'] ?? '' );
			if ( array() !== $result['errors'] ) {
				$problems[] = $page['slug'] . ': ' . $section['pattern'] . ' ' . implode( ' ', $result['errors'] );
			}
			if ( '' === trim( wp_strip_all_tags( preg_replace( '/<!--.*?-->/s', '', $result['markup'] ) ) ) ) {
				$problems[] = $page['slug'] . ': ' . $section['pattern'] . ' renders empty';
			}
			$markup .= $result['markup'];
		}
		if ( 1 !== substr_count( $markup, '<h1' ) ) {
			$problems[] = $page['slug'] . ' has ' . substr_count( $markup, '<h1' ) . ' h1';
		}
		if ( preg_match( '/%[a-z_]+%|\{(service|name)\}|lorem|sample text/i', $markup, $found ) === 1 ) {
			$problems[] = $page['slug'] . ' shows "' . $found[0] . '"';
		}
		preg_match_all( '/href="(\/[^"#]*)(#[^"]*)?"/', $markup, $links, PREG_SET_ORDER );
		foreach ( $links as $link ) {
			$to = $link[1] . ( $link[2] ?? '' );
			if ( ! isset( $routes[ $to ] ) && ! isset( $routes[ $link[1] ] ) ) {
				$problems[] = $page['slug'] . ' links to ' . $to . ', which is not built';
			}
		}
	}
	foreach ( array_merge( $site['menu'], (array) ( $facts['links'] ?? array() ) ) as $link ) {
		$to = (string) ( $link['url'] ?? ( $link['href'] ?? '' ) );
		if ( '' !== $to && '/' === $to[0] && ! isset( $routes[ $to ] ) ) {
			$problems[] = 'the menu or footer links to ' . $to . ', which is not built';
		}
	}

	return $problems;
}

/** WPBun's plan for the café, as the copy route answers it (mode plan). */
function cafe_answer(): array {
	$cta = array( 'kind' => 'cta-band', 'values' => array( 'title' => 'Come in for a coffee', 'text' => 'We are by the park.', 'primary' => 'Find us' ) );

	return array(
		'v'      => 1,
		'status' => 'done',
		'design' => 'base',
		'plan'   => array(
			'tagline' => 'Coffee and cakes by the park.',
			'pages'   => array(
				array( 'page' => 'home', 'title' => 'Home', 'seo' => 'A café by the park in Leeds.', 'sections' => array(
					array( 'kind' => 'hero-statement', 'values' => array( 'eyebrow' => 'Café in Leeds', 'title' => 'Coffee roasted here', 'text' => 'Cakes baked every morning.', 'primary' => 'Visit us', 'secondary' => 'See the menu', 'card' => 'Find us' ) ),
					array( 'kind' => 'service-list', 'values' => array( 'title' => 'What we serve', 'items' => array( array( 'title' => 'Coffee', 'text' => 'Our own roast.' ), array( 'title' => 'Breakfast', 'text' => 'From eight.' ), array( 'title' => 'Lunch', 'text' => 'Soup and bread.' ) ) ) ),
					array( 'kind' => 'testimonials', 'values' => array( 'title' => 'Made up' ) ),
					array( 'kind' => 'visit', 'values' => array( 'title' => 'Where to find us', 'map' => 'Open in maps' ) ),
					$cta,
				) ),
				array( 'page' => 'menu', 'title' => 'Menu', 'sections' => array(
					array( 'kind' => 'page-header', 'values' => array( 'title' => 'Our menu' ) ),
					array( 'kind' => 'price-list', 'values' => array( 'title' => 'Today', 'groups' => array( array( 'title' => 'Drinks', 'items' => array( array( 'name' => 'Flat white', 'text' => 'Our own roast.', 'price' => '' ) ) ) ) ) ),
				) ),
				array( 'page' => 'service', 'service' => 'Coffee', 'title' => 'Coffee', 'seo' => 'Coffee roasted by the park.', 'sections' => array(
					array( 'kind' => 'about-split', 'values' => array( 'title' => 'Roasted here', 'paragraphs' => array( 'We roast twice a week.' ) ) ),
					$cta,
				) ),
				array( 'page' => 'blog', 'title' => 'Blog', 'sections' => array( $cta ) ),
				array( 'page' => 'contact', 'title' => 'Contact', 'sections' => array( array( 'kind' => 'hero-statement', 'values' => array( 'title' => 'Not here' ) ) ) ),
			),
		),
		'usage'  => array( 'model' => 'claude-haiku-5-5', 'calls' => 1, 'cost_usd' => 0.003 ),
	);
}

group(
	'start from scratch: WPBun\'s plan',
	static function (): void {
		check(
			'the request asks for a plan for a base site, a build for any other design',
			static function (): void {
				same( 'plan', WPBun_AI_Builder_Ai_Copy::payload( cafe() )['mode'] );
				same( 'build', WPBun_AI_Builder_Ai_Copy::payload( cafe( array( 'design' => 'local-service-volt' ) ) )['mode'] );
			}
		);
		check(
			'the plan is checked and kept; pages the business is not offered and kinds it may not use are left out',
			static function (): void {
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'endpoint' => 'http://127.0.0.1:9511', 'site_id' => 'site-0001', 'site_key' => str_repeat( 'k', 40 ) ) );
				$GLOBALS['fake_reply'] = array(
					'response' => array( 'code' => 200 ),
					'body'     => json_encode( cafe_answer() ),
				);
				$brief = cafe( array( 'copy' => 'ai' ) );
				$kept  = WPBun_AI_Builder_Ai_Copy::fetch( $brief );
				truthy( is_array( $kept ), 'nothing kept: ' . ( is_wp_error( $kept ) ? $kept->get_error_message() : '' ) );
				same( 'plan', json_decode( $GLOBALS['fake_posted'][0]['args']['body'], true )['mode'] );
				truthy( null !== WPBun_AI_Builder_Ai_Copy::stored( $brief ), 'the plan is not found again' );

				$provider = WPBun_AI_Builder_Admin_Plan::provider( $brief );
				same( 'wpbun', $provider->id() );
				$site = built_base( $provider, $brief );
				// The plan left out about, services and two service pages: the plain plan fills them in.
				same( array( 'home', 'services', 'services/coffee', 'services/breakfast', 'services/lunch', 'menu', 'about', 'contact', 'sitemap', 'privacy' ), array_column( $site['pages'], 'slug' ) );
				same( array( 'Home', 'Services', 'Menu', 'About', 'Contact' ), array_column( $site['menu'], 'label' ) );
				same( array(), scratch_problems( $site ) );
				same( 'Coffee and cakes by the park.', $site['site']['tagline'] );
				same( 'Visit us', $site['site']['facts']['headerCta']['label'] );
				$home = $site['pages'][0];
				same( array( 'hero-statement', 'service-list', 'visit', 'cta-band' ), array_column( $home['sections'], 'pattern' ) );
				same( array( 'label' => 'Visit us', 'href' => '/contact/' ), $home['sections'][0]['content']['primary'] );
				// "See the menu" opens the menu page: a button goes where its words say (WPBun_AI_Builder_Scratch_Targets).
				same( '/menu/', $home['sections'][0]['content']['secondary']['href'] );
				// A service page starts with its page header, with the way back to the services.
				$coffee = $site['pages'][2];
				same( array( 'page-header', 'about-split', 'cta-band' ), array_column( $coffee['sections'], 'pattern' ) );
				same( 'Coffee', $coffee['sections'][0]['content']['title'] );
				same( '/services/', $coffee['sections'][0]['content']['crumbs'][0]['href'] );
				// The contact page has its contact details, never a hero.
				same( array( 'page-header', 'contact-details' ), array_column( $site['pages'][7]['sections'], 'pattern' ) );
				// Every contact page has the contact form, with the button's words of the plan.
				$design  = WPBun_AI_Builder_Designs::get( 'base' );
				$section = $site['pages'][7]['sections'][1];
				$markup  = WPBun_AI_Builder_Designs::render( $design, $section['pattern'], $section['content'], $site['site']['facts'], WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' ), $section['key'] )['markup'];
				truthy( false !== strpos( $markup, '<!-- wp:wpbun/contact-form' ), 'the contact page has no form' );
				same( 'Coffee roasted by the park.', $provider->seo_description( 'services/coffee' ) );
			}
		);
		check(
			'an answer without a plan is refused',
			static function (): void {
				truthy( is_wp_error( WPBun_AI_Builder_Scratch::clean_plan( array( 'design' => 'base' ), WPBun_AI_Builder_Designs::get( 'base' ) ) ), 'no plan was accepted' );
				truthy( is_wp_error( WPBun_AI_Builder_Scratch::clean_plan( array( 'design' => 'local-service-volt', 'plan' => array( 'pages' => array() ) ), WPBun_AI_Builder_Designs::get( 'base' ) ) ), 'another design was accepted' );
			}
		);
	}
);

/** A plumber who works in three towns, with no address on the site (the owner's real test build, 2026-11-21). */
function plumber( array $over = array() ): array {
	return cafe(
		array_replace_recursive(
			array(
				'name'        => 'Brightline Plumbing',
				'business'    => array( 'label' => 'Plumber' ),
				'description' => 'A local plumber for homes in Cedar Falls. We fix leaks, service boilers and fit bathrooms.',
				'contact'     => array( 'phone' => '319 555 0142', 'email' => 'hello@brightline.test', 'street' => '', 'city' => '', 'postcode' => '', 'hours' => '', 'area' => 'Cedar Falls, Waterloo, Hudson' ),
				'services'    => array( 'Emergency leak repairs', 'Boiler servicing', 'Bathroom fitting', 'Drain unblocking' ),
			),
			$over
		)
	);
}

/** One section of a built site as markup. */
function scratch_markup( array $site, string $slug, string $pattern ): string {
	$design = WPBun_AI_Builder_Designs::get( 'base' );
	foreach ( $site['pages'] as $page ) {
		foreach ( $page['slug'] === $slug ? $page['sections'] : array() as $section ) {
			if ( $section['pattern'] === $pattern ) {
				return WPBun_AI_Builder_Designs::render( $design, $pattern, $section['content'], $site['site']['facts'], WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' ), $section['key'] )['markup'];
			}
		}
	}

	return '';
}

/** A software business with no services list and no address: the owner's real test of 2026-11-23. */
function software( array $over = array() ): array {
	$brief = cafe(
		array_replace_recursive(
			array(
				'name'        => 'Quillcheck',
				'business'    => array( 'label' => 'SaaS or software' ),
				'description' => 'Quillcheck is a browser tool that reads a draft and marks the sentences that sound stiff or copied. Writers, students and marketing teams use it before they publish. It has a free plan and a Pro plan at $9 a month.',
				'contact'     => array( 'phone' => '', 'email' => 'hello@quillcheck.example', 'street' => '', 'city' => '', 'postcode' => '', 'hours' => '', 'area' => '' ),
			),
			$over
		)
	);
	// No services list (a merge of lists keeps the café's).
	$brief['services'] = array();

	return $brief;
}

/** WPBun's plan for the software business, as the copy route answers it: full inner pages, a target on every button. */
function software_plan(): array {
	$faq   = static function ( string $title ): array {
		return array( 'kind' => 'faq-open', 'values' => array( 'title' => $title, 'items' => array( array( 'question' => 'Who is it for?', 'answer' => 'Writers, students and marketing teams.' ), array( 'question' => 'Where does it run?', 'answer' => 'In the browser.' ), array( 'question' => 'Is there a paid plan?', 'answer' => 'Yes, the Pro plan.' ) ) ) );
	};
	$steps = static function ( string $title ): array {
		return array( 'kind' => 'steps-round', 'values' => array( 'title' => $title, 'items' => array( array( 'title' => 'Paste', 'text' => 'Put the draft in.' ), array( 'title' => 'Read', 'text' => 'See what is marked.' ), array( 'title' => 'Rewrite', 'text' => 'Fix what you agree with.' ) ) ) );
	};
	$close = static function ( string $title, array $to ): array {
		return array( 'kind' => 'cta-gradient', 'values' => array( 'title' => $title, 'text' => 'Start with the free plan.', 'primary' => 'Try it free', 'secondary' => 'Read the questions', 'targets' => $to ) );
	};
	$cards = array( 'kind' => 'feature-grid', 'values' => array( 'title' => 'What it marks', 'items' => array( array( 'title' => 'Stiff lines', 'text' => 'Marked in the draft.' ), array( 'title' => 'Copied lines', 'text' => 'Marked too.' ), array( 'title' => 'In the browser', 'text' => 'Nothing to set up.' ) ) ) );

	return array(
		'tagline' => 'Mark the stiff sentences before you publish.',
		'pages'   => array(
			array( 'page' => 'home', 'title' => 'Home', 'sections' => array(
				array( 'kind' => 'hero-card', 'values' => array( 'title' => 'Find the stiff sentences', 'primary' => 'Try it free', 'secondary' => 'See the plans', 'chips' => array( 'Free plan', 'Pro plan' ), 'targets' => array( 'primary' => 'pricing', 'secondary' => 'pricing' ) ) ),
				$cards,
				array( 'kind' => 'cta-card', 'values' => array( 'title' => 'Check one draft and see', 'primary' => 'See how it works', 'secondary' => 'Read the questions', 'targets' => array( 'primary' => 'how-it-works', 'secondary' => 'questions' ) ) ),
				$steps( 'Paste, read, rewrite' ),
				$faq( 'Quillcheck, answered' ),
				$close( 'Got a draft that sounds off?', array( 'primary' => 'pricing', 'secondary' => 'faq' ) ),
			) ),
			array( 'page' => 'features', 'title' => 'Features', 'sections' => array(
				array( 'kind' => 'page-header', 'values' => array( 'title' => 'What Quillcheck does' ) ),
				$cards,
				$steps( 'How a check goes' ),
				// A target for a page the plan does not have, and a second button for the page it stands on.
				array( 'kind' => 'cta-band', 'values' => array( 'title' => 'See it on your draft', 'primary' => 'Book a demo', 'secondary' => 'All features', 'targets' => array( 'primary' => 'team', 'secondary' => 'features' ) ) ),
			) ),
			array( 'page' => 'about', 'title' => 'About', 'sections' => array(
				array( 'kind' => 'page-header', 'values' => array( 'title' => 'A checker for the last read' ) ),
				array( 'kind' => 'about-split', 'values' => array( 'title' => 'What Quillcheck is', 'paragraphs' => array( 'A browser tool that reads a draft.' ), 'points' => array( 'Works in the browser' ) ) ),
				array( 'kind' => 'portrait-cards', 'values' => array( 'title' => 'Who uses it', 'items' => array( array( 'title' => 'Writers', 'text' => 'Before they publish.' ), array( 'title' => 'Students', 'text' => 'Before they hand in.' ), array( 'title' => 'Marketing teams', 'text' => 'Before it goes live.' ) ) ) ),
				$steps( 'From draft to done' ),
				// No target at all: the words of the button name a page.
				array( 'kind' => 'cta-gradient', 'values' => array( 'title' => 'Read your draft once more', 'primary' => 'See the plans', 'secondary' => 'Read about us' ) ),
			) ),
			array( 'page' => 'pricing', 'title' => 'Plans', 'sections' => array(
				array( 'kind' => 'page-header', 'values' => array( 'title' => 'Free to start, Pro at $9 a month' ) ),
				array( 'kind' => 'plan-cards', 'values' => array( 'title' => 'Two plans', 'plans' => array(
					array( 'name' => 'Free', 'price' => 'Free', 'text' => 'Try it on your own writing.', 'points' => array( 'Marks stiff sentences' ), 'button' => 'Start free', 'to' => 'contact' ),
					array( 'name' => 'Pro', 'price' => '$9 a month', 'text' => 'For regular use.', 'points' => array( 'Marks stiff sentences', 'Marks copied sentences' ), 'button' => 'Ask about Pro', 'to' => 'javascript' ),
				) ) ),
				$faq( 'Before you pick a plan' ),
				$close( 'Start with the free plan', array( 'primary' => 'contact', 'secondary' => 'questions' ) ),
			) ),
			array( 'page' => 'contact', 'title' => 'Contact', 'sections' => array(
				array( 'kind' => 'page-header', 'values' => array( 'title' => 'Write to Quillcheck' ) ),
				array( 'kind' => 'contact-details', 'values' => array( 'title' => 'How to reach us', 'submitLabel' => 'Send message' ) ),
				$faq( 'Before you write' ),
				array( 'kind' => 'cta-gradient', 'values' => array( 'title' => 'Not ready to write yet?', 'primary' => 'See the plans', 'secondary' => 'Get in touch', 'targets' => array( 'primary' => 'pricing', 'secondary' => 'contact' ) ) ),
			) ),
		),
	);
}

/** The software business's site as the plugin assembles WPBun's plan. */
function software_site( array $brief ): array {
	$design = WPBun_AI_Builder_Designs::get( 'base' );
	$plan   = WPBun_AI_Builder_Scratch::clean_plan( array( 'design' => 'base', 'plan' => software_plan() ), $design );

	return WPBun_AI_Builder_Scratch::assemble( $design, $brief, $plan );
}

/** One page of an assembled site by its address. */
function page_at( array $site, string $slug ): array {
	foreach ( $site['pages'] as $page ) {
		if ( $page['slug'] === $slug ) {
			return $page;
		}
	}

	return array( 'sections' => array() );
}

// Complete inner pages (2026-11-23, a real build from a screenshot): the software business was read as a café
// ("pub" in "publish"), got a café photo and a /menu/ page, its second buttons opened the About page whatever they
// said, and every inner page was a header, one section and a band.
group(
	'start from scratch: complete inner pages, the family of the business and where buttons lead',
	static function (): void {
		check(
			'the family of a business is found by whole words: "publish" is not a pub, a barber is not a bar, a plumber is still a trade',
			static function (): void {
				truthy( ! WPBun_AI_Builder_Scratch::has_word( 'they use it before they publish', 'pub' ), '"pub" was found in "publish"' );
				truthy( WPBun_AI_Builder_Scratch::has_word( 'A pub in Leeds', 'pub' ), '"pub" was not found as a word' );
				truthy( WPBun_AI_Builder_Scratch::has_word( 'two wine bars', 'bar' ), 'a plural was not found' );
				truthy( ! WPBun_AI_Builder_Scratch::has_word( 'Hairdresser or barber', 'bar' ), '"bar" was found in "barber"' );
				truthy( ! WPBun_AI_Builder_Scratch::has_word( 'spare parts', 'spa' ), '"spa" was found in "spare"' );
				truthy( WPBun_AI_Builder_Scratch::has_word( 'Emergency plumbing', 'plumb*' ) && WPBun_AI_Builder_Scratch::has_word( 'a plumber', 'plumb*' ), 'a word ending in * is the start of a word' );
				truthy( WPBun_AI_Builder_Scratch::has_word( 'Café Linden', 'café' ), 'a word with an accent was not found' );

				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$family = static function ( array $brief ) use ( $design ): string {
					return (string) WPBun_AI_Builder_Scratch::family( $design, $brief )['name'];
				};
				same( 'software', $family( software() ) );
				same( 'food', $family( cafe() ) );
				same( 'health', $family( clinic() ) );
				same( 'trade', $family( plumber() ) );
				same( 'studio', $family( software( array( 'name' => 'Sharp', 'business' => array( 'label' => 'Hairdresser or barber' ), 'description' => 'Cuts and shaves.' ) ) ) );
				// The kind and the name are read before the description.
				same( 'software', $family( software( array( 'description' => 'An app for coffee roasters and every restaurant.' ) ) ) );
				same( 'other', $family( software( array( 'name' => 'Ledger and Co', 'business' => array( 'label' => 'Accountant' ), 'description' => 'Books and tax returns.' ) ) ) );
				// The software business gets no photo of a café: its picture slots draw the panel.
				same( array(), WPBun_AI_Builder_Scratch::pictures( $design, software() ) );
				same( array( 'features', 'pricing', 'faq' ), WPBun_AI_Builder_Scratch::family( $design, software() )['optional'] );
			}
		);
		check(
			'every inner page of a planned site is a full page: four sections or more, each with something in it, on its own address',
			static function (): void {
				$site = software_site( software() );
				same( array( 'home', 'features', 'about', 'pricing', 'contact', 'sitemap' ), array_column( $site['pages'], 'slug' ) );
				same( array( 'Home', 'Features', 'About', 'Plans', 'Contact' ), array_column( $site['menu'], 'label' ) );
				foreach ( $site['pages'] as $page ) {
					// Round 10: the Sitemap page is a list of the others: a header, the list and the band that leads to the contact page.
					truthy( count( $page['sections'] ) >= ( 'sitemap' === $page['slug'] ? 3 : 4 ), $page['slug'] . ' has ' . count( $page['sections'] ) . ' sections: ' . implode( ', ', array_column( $page['sections'], 'pattern' ) ) );
					foreach ( $page['sections'] as $section ) {
						truthy( array() !== $section['content'], $page['slug'] . ': ' . $section['pattern'] . ' has no content' );
					}
				}
				same( array( 'page-header', 'plan-cards', 'faq-open', 'cta-gradient' ), array_column( page_at( $site, 'pricing' )['sections'], 'pattern' ) );
				same( array(), scratch_problems( array( 'site' => array( 'facts' => array( 'name' => 'Quillcheck', 'email' => 'hello@quillcheck.example' ) ), 'pages' => $site['pages'], 'menu' => $site['menu'] ) ) );
				// The about section shows the panel in the site's colours, never a photo of another kind of business.
				same( array( 'art' => 2 ), page_at( $site, 'about' )['sections'][1]['content']['photo'] );
				// The plans stand side by side, each with its own button.
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$plans  = page_at( $site, 'pricing' )['sections'][1];
				$markup = WPBun_AI_Builder_Designs::render( $design, 'plan-cards', $plans['content'], array(), WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' ), $plans['key'] )['markup'];
				// Each card is named twice: in its block comment and on its tag.
				same( 4, substr_count( $markup, 'wpbun-base-plan card' ) );
				truthy( false !== strpos( $markup, 'md:grid-cols-2' ) && false !== strpos( $markup, '$9 a month' ) && false !== strpos( $markup, 'Ask about Pro' ), 'the plan cards lack their columns, price or button' );
			}
		);
		check(
			'a button opens the place its plan names when that place is built, else the page its words name, else a fitting page; never the page it is on',
			static function (): void {
				$site   = software_site( software() );
				$button = static function ( string $slug, int $section, string $slot ) use ( $site ) {
					return page_at( $site, $slug )['sections'][ $section ]['content'][ $slot ] ?? null;
				};
				// The plan's targets: a page, and sections of the home page.
				same( array( 'label' => 'Try it free', 'href' => '/pricing/' ), $button( 'home', 0, 'primary' ) );
				same( array( 'label' => 'See how it works', 'href' => '/#how-it-works' ), $button( 'home', 2, 'primary' ) );
				same( array( 'label' => 'Read the questions', 'href' => '/#questions' ), $button( 'home', 2, 'secondary' ) );
				// "faq" with no questions page: the questions of the home page.
				same( '/#questions', $button( 'home', 5, 'secondary' )['href'] );
				// Two buttons side by side never open the same place: the second takes the next fitting page.
				truthy( '/pricing/' !== $button( 'home', 0, 'secondary' )['href'], 'both buttons of the hero open the plans' );
				// A target that is not built ("team"): the usual page of that button. A second button for its own page is left out.
				same( array( 'label' => 'Book a demo', 'href' => '/contact/' ), $button( 'features', 3, 'primary' ) );
				same( null, $button( 'features', 3, 'secondary' ) );
				// No target: the words name the page.
				same( array( 'label' => 'See the plans', 'href' => '/pricing/' ), $button( 'about', 4, 'primary' ) );
				// "Read about us" on the about page names the page it is on: a second button like that is left out.
				same( null, $button( 'about', 4, 'secondary' ) );
				// On the contact page the closing section leads on, and the button back to the page itself is left out.
				same( '/pricing/', $button( 'contact', 3, 'primary' )['href'] );
				same( null, $button( 'contact', 3, 'secondary' ) );
				// The buttons of the plan cards: the plan's target, and the usual page for a target that is no place.
				$plans = page_at( $site, 'pricing' )['sections'][1]['content']['plans'];
				same( array( 'label' => 'Start free', 'href' => '/contact/' ), $plans[0]['button'] );
				same( array( 'label' => 'Ask about Pro', 'href' => '/contact/' ), $plans[1]['button'] );
				truthy( ! isset( $plans[0]['to'] ) && ! isset( $plans[1]['to'] ), 'a target word is left in the content' );
				// Nothing of a target is left in what create_page gets, and every address is a page or a section that is built.
				$json = (string) json_encode( $site['pages'] );
				truthy( false === strpos( $json, '"usual"' ) && false === strpos( $json, '"targets"' ) && false === strpos( $json, 'javascript' ), 'a target word reached the pages' );
				same( 'Try it free', $site['cta'] );

				// With the plans page turned off nothing opens it.
				$off = software_site( software( array( 'pages_off' => array( 'pricing' ) ) ) );
				truthy( false === strpos( (string) json_encode( $off['pages'] ), '\/pricing\/' ), 'a button opens a page that is turned off' );
				same( array(), scratch_problems( array( 'site' => array( 'facts' => array( 'name' => 'Quillcheck' ) ), 'pages' => $off['pages'], 'menu' => $off['menu'] ) ) );
			}
		);
		check(
			'the plain plan: the about page lists the services, the contact page leads on to the about page, a business without services gets no dead button',
			static function (): void {
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$site   = WPBun_AI_Builder_Scratch::assemble( $design, cafe(), WPBun_AI_Builder_Scratch::offline( $design, cafe() ) );
				same( array( 'page-header', 'about-split', 'service-list', 'cta-band' ), array_column( page_at( $site, 'about' )['sections'], 'pattern' ) );
				same( array( 'page-header', 'contact-details', 'faq', 'cta-band' ), array_column( page_at( $site, 'contact' )['sections'], 'pattern' ) );
				same( array( 'label' => 'About Linden Café', 'href' => '/about/' ), page_at( $site, 'contact' )['sections'][3]['content']['primary'] );
				same( '/services/', page_at( $site, 'home' )['sections'][0]['content']['secondary']['href'] );

				$plain = WPBun_AI_Builder_Scratch::assemble( $design, software(), WPBun_AI_Builder_Scratch::offline( $design, software() ) );
				same( array( 'home', 'about', 'contact', 'sitemap' ), array_column( $plain['pages'], 'slug' ) );
				// "See our services" on a site without a services page opens the about page, the nearest there is.
				same( '/about/', page_at( $plain, 'home' )['sections'][0]['content']['secondary']['href'] );
				same( array(), scratch_problems( array( 'site' => array( 'facts' => array( 'name' => 'Quillcheck' ) ), 'pages' => $plain['pages'], 'menu' => $plain['menu'] ) ) );
			}
		);
	}
);

// Base 1.0.5 (2026-11-21, three real builds of a plumber): the from-scratch site had no picture anywhere, no page
// for the towns the owner listed, and a flat menu although every service has a page.
group(
	'start from scratch: pictures, the areas page and the Services dropdown',
	static function (): void {
		check(
			'two or more towns give an "Areas we cover" page, in the menu and the footer, listing the owner\'s towns',
			static function (): void {
				$brief = plumber();
				$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
				same( array( 'home', 'services', 'services/emergency-leak-repairs', 'services/boiler-servicing', 'services/bathroom-fitting', 'services/drain-unblocking', 'areas', 'about', 'contact', 'sitemap', 'privacy' ), array_column( $site['pages'], 'slug' ) );
				same( array( 'Home', 'Services', 'Areas we cover', 'About', 'Contact' ), array_column( $site['menu'], 'label' ) );
				same( array( '/services/', '/areas/', '/about/', '/contact/' ), array_column( $site['site']['facts']['links'], 'href' ) );
				same( array(), scratch_problems( $site ) );
				$areas = $site['pages'][6];
				same( array( 'page-header', 'area-list', 'service-list', 'cta-band' ), array_column( $areas['sections'], 'pattern' ) );
				same( 'Brightline Plumbing works in Cedar Falls, Waterloo and Hudson. Pick a place to read what we do there and how to ask us.', $areas['sections'][0]['content']['text'] );
				$list = scratch_markup( $site, 'areas', 'area-list' );
				foreach ( array( 'Cedar Falls', 'Waterloo', 'Hudson' ) as $town ) {
					truthy( false !== strpos( $list, '<li>' . $town . '</li>' ), $town . ' is not in the list: ' . substr( $list, 0, 400 ) );
				}
				// The towns are the owner's list, read from the site facts: none is written into the section's content.
				truthy( false === strpos( (string) json_encode( $areas['sections'][1]['content'] ), 'Waterloo' ), 'a town was written into the content of the list' );
			}
		);
		check(
			'one town, or none, gives no areas page; a page turned off is not built or linked',
			static function (): void {
				foreach ( array( 'Cedar Falls', '' ) as $area ) {
					$brief = plumber( array( 'contact' => array( 'area' => $area ) ) );
					$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
					truthy( ! in_array( 'areas', array_column( $site['pages'], 'slug' ), true ), 'an areas page for "' . $area . '"' );
					same( array( 'Home', 'Services', 'About', 'Contact' ), array_column( $site['menu'], 'label' ) );
				}
				// The café of the other checks has an address in Leeds and no "Area served": the town of an address is not a list of areas.
				truthy( ! WPBun_AI_Builder_Scratch::has_areas( WPBun_AI_Builder_Designs::get( 'base' ), cafe() ), 'the town of the address made an areas page' );
				$brief = plumber( array( 'pages_off' => array( 'areas' ) ) );
				$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
				truthy( ! in_array( 'areas', array_column( $site['pages'], 'slug' ), true ) && ! in_array( '/areas/', array_column( $site['menu'], 'url' ), true ), 'the areas page was turned off and is still there' );
				same( array(), scratch_problems( $site ) );
			}
		);
		check(
			'WPBun\'s plan: its areas page is kept and gets the list; a plan without one gets the plain page',
			static function (): void {
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$brief  = plumber();
				$home   = array( 'page' => 'home', 'title' => 'Home', 'sections' => array( array( 'kind' => 'hero-centred', 'values' => array( 'title' => 'Plumbing in Cedar Falls', 'primary' => 'Call a plumber' ) ) ) );
				$with   = WPBun_AI_Builder_Scratch::clean_plan(
					array(
						'design' => 'base',
						'plan'   => array(
							'pages' => array(
								$home,
								// No area-list in the plan, and a kind made for service pages: the list is put in, `signs` is left out.
								array( 'page' => 'areas', 'title' => 'Where we work', 'sections' => array(
									array( 'kind' => 'page-header', 'values' => array( 'title' => 'Plumbing across the Cedar Valley' ) ),
									array( 'kind' => 'signs', 'values' => array( 'title' => 'Not for this page', 'items' => array( array( 'title' => 'A', 'text' => 'B' ) ) ) ),
									array( 'kind' => 'cta-band', 'values' => array( 'title' => 'Ask if we cover you', 'primary' => 'Ask us' ) ),
								) ),
							),
						),
					),
					$design
				);
				$site   = built_base( new WPBun_AI_Builder_Scratch_Content_Provider( array( 'plan' => $with ) ), $brief );
				same( array(), scratch_problems( $site ) );
				$areas = $site['pages'][ array_search( 'areas', array_column( $site['pages'], 'slug' ), true ) ];
				same( 'Where we work', $areas['title'] );
				same( array( 'page-header', 'area-list', 'cta-band' ), array_column( $areas['sections'], 'pattern' ) );
				same( array( 'Home', 'Services', 'Where we work', 'About', 'Contact' ), array_column( $site['menu'], 'label' ) );
				// An area-list on another page is not built: the kind is for the areas page only.
				$stray = WPBun_AI_Builder_Scratch::clean_plan( array( 'design' => 'base', 'plan' => array( 'pages' => array( array( 'page' => 'home', 'sections' => array( $home['sections'][0], array( 'kind' => 'area-list', 'values' => array( 'title' => 'Towns' ) ) ) ) ) ) ), $design );
				$site  = built_base( new WPBun_AI_Builder_Scratch_Content_Provider( array( 'plan' => $stray ) ), $brief );
				truthy( ! in_array( 'area-list', array_column( $site['pages'][0]['sections'], 'pattern' ), true ), 'the list of towns is on the home page' );
				// That plan has no areas page: the plain one is built.
				truthy( in_array( 'areas', array_column( $site['pages'], 'slug' ), true ), 'a plan without an areas page left the site without one' );
				same( array(), scratch_problems( $site ) );
			}
		);
		check(
			'the service pages are the dropdown of Services, the menu follows the pages, the footer has no dropdown',
			static function (): void {
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$brief  = plumber();
				$menu   = WPBun_AI_Builder_Admin_Plan::menu_items( $design, $brief );
				same( array( 'Emergency leak repairs', 'Boiler servicing', 'Bathroom fitting', 'Drain unblocking' ), array_column( $menu[1]['children'], 'label' ) );
				same( '/services/boiler-servicing/', $menu[1]['children'][1]['url'] );
				foreach ( array( 0, 2, 3, 4 ) as $at ) {
					truthy( ! isset( $menu[ $at ]['children'] ), $menu[ $at ]['label'] . ' has a dropdown' );
				}
				$step = WPBun_AI_Builder_Admin_Plan::instruction( $brief, 'menu' );
				same( true, $step['follow_pages'] ?? null );
				same( array(), WPBun_AI_Builder_Instructions::validate( array( 'protocol' => 1, 'id' => 'menu-0001', 'instructions' => array( $step ) ), array() )['errors'] );
				// A service page turned off leaves the dropdown; with all of them off, Services is a plain link.
				$less = WPBun_AI_Builder_Admin_Plan::menu_items( $design, plumber( array( 'pages_off' => array( 'services/drain-unblocking' ) ) ) );
				same( 3, count( $less[1]['children'] ) );
				// A business without services has no Services link at all, so nothing to open.
				$none             = plumber();
				$none['services'] = array();
				same( array( 'Home', 'Areas we cover', 'About', 'Contact' ), array_column( WPBun_AI_Builder_Admin_Plan::menu_items( $design, $none ), 'label' ) );
			}
		);
		check(
			'a trade and a café get photos of the design in the hero, the about section and the service pages, each with words for a screen reader',
			static function (): void {
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				foreach ( array( array( plumber(), 'home-evening.jpg', 'home-living.jpg', 'services/emergency-leak-repairs' ), array( cafe(), 'food-counter.jpg', 'food-room.jpg', 'services/coffee' ) ) as $case ) {
					list( $brief, $hero, $about, $service ) = $case;
					$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
					$photo = $site['pages'][0]['sections'][0]['content']['photo'];
					same( '/images/' . $hero, $photo['src'] );
					truthy( strlen( $photo['alt'] ) >= 8 && isset( $photo['art'] ), 'the hero photo has no alternative text or no panel behind it' );
					truthy( false !== strpos( scratch_markup( $site, 'home', 'hero-statement' ), '/assets/images/' . $hero ), 'the hero does not show ' . $hero );
					truthy( false !== strpos( scratch_markup( $site, 'about', 'about-split' ), '/assets/images/' . $about ), 'the about section does not show ' . $about );
					// The plain service page has only its header and a closing band: the picture stands in the header.
					truthy( 1 === preg_match( '#/assets/images/[a-z-]+\.jpg" alt="[^"]{8,}"#', scratch_markup( $site, $service, 'page-header' ) ), 'the service page has no photo' );
					// One picture a page, every photo a file of the design.
					foreach ( $site['pages'] as $page ) {
						$count = 0;
						foreach ( $page['sections'] as $section ) {
							if ( isset( $section['content']['photo'] ) ) {
								++$count;
								truthy( ! isset( $section['content']['photo']['src'] ) || null !== WPBun_AI_Builder_Designs::bundled_file( $design, $section['content']['photo']['src'] ), $page['slug'] . ' names a photo that is not a file' );
							}
						}
						truthy( $count <= 1, $page['slug'] . ' has ' . $count . ' pictures' );
					}
				}
				// Every photo the manifest lists is a file, has its words, and is in CREDITS.txt.
				$photos  = $design->manifest()['scratch']['photos'];
				$credits = (string) file_get_contents( $design->dir() . '/CREDITS.txt' );
				foreach ( array_merge( ...array_values( $photos['families'] ) ) as $src ) {
					truthy( null !== WPBun_AI_Builder_Designs::bundled_file( $design, $src ), $src . ' is not a file of the design' );
					truthy( strlen( (string) ( $photos['alts'][ $src ] ?? '' ) ) >= 8, $src . ' has no alternative text' );
					truthy( false !== strpos( $credits, basename( $src ) . ' |' ), $src . ' is not in CREDITS.txt' );
				}
			}
		);
		check(
			'a business without photos of its kind, and a photo that is missing, get the panel in the site\'s colours: never an empty slot',
			static function (): void {
				$brief = cafe( array( 'name' => 'Northgate Accounts', 'business' => array( 'label' => 'Accountant' ), 'description' => 'Bookkeeping and tax returns for small firms.', 'services' => array( 'Bookkeeping', 'Tax returns' ) ) );
				same( 'other', WPBun_AI_Builder_Scratch::family( WPBun_AI_Builder_Designs::get( 'base' ), $brief )['name'] );
				$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
				same( array(), scratch_problems( $site ) );
				foreach ( array( array( 'home', 'hero-statement' ), array( 'about', 'about-split' ), array( 'services', 'page-header' ), array( 'services/bookkeeping', 'page-header' ) ) as $at ) {
					$markup = scratch_markup( $site, $at[0], $at[1] );
					truthy( 1 === preg_match( '/class="wp-block-group wpbun-base-art wpbun-base-art-[123] /', $markup ), $at[0] . ' has no panel: ' . substr( $markup, 0, 200 ) );
					truthy( false === strpos( $markup, '<img' ), $at[0] . ' shows a picture' );
				}
				// The contact page keeps its plain header: a picture there would push the form down.
				truthy( false === strpos( scratch_markup( $site, 'contact', 'page-header' ), 'wpbun-base-art' ), 'the contact page has a panel' );
				// A photo whose file is gone falls back to the panel; no photo and no `art` draws nothing at all.
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$photos = WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' );
				$gone   = WPBun_AI_Builder_Designs::render( $design, 'page-header', array( 'title' => 'Services', 'photo' => array( 'src' => '/images/not-there.jpg', 'alt' => 'Gone', 'art' => 2 ) ), array(), $photos, 'x.header' )['markup'];
				truthy( false !== strpos( $gone, 'wpbun-base-art-2' ) && false === strpos( $gone, '<img' ), 'a missing photo left no panel' );
				$plain  = WPBun_AI_Builder_Designs::render( $design, 'page-header', array( 'title' => 'Services' ), array(), $photos, 'x.header' )['markup'];
				truthy( false === strpos( $plain, 'wpbun-base-art' ) && false === strpos( $plain, 'lg:grid-cols-12' ), 'a header without a picture is laid out for one' );
			}
		);
		check(
			'a service name in the middle of a plain sentence starts lower case, and keeps the capitals of an acronym',
			static function (): void {
				$brief = plumber( array( 'services' => array( 'Emergency leak repairs', 'EV charger installation' ) ) );
				$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
				$by    = array_column( $site['pages'], null, 'slug' );
				same( 'Ask us about emergency leak repairs', $by['services/emergency-leak-repairs']['sections'][3]['content']['title'] );
				same( 'Ask us about EV charger installation', $by['services/ev-charger-installation']['sections'][3]['content']['title'] );
				same( 'About EV charger installation', $by['services/ev-charger-installation']['sections'][1]['content']['title'] );
			}
		);
	}
);

group(
	'start from scratch: the font pairing',
	static function (): void {
		check(
			'set_brand takes a font pairing; the brand step carries the one the owner picked',
			static function (): void {
				$ok = WPBun_AI_Builder_Instructions::validate( array( 'protocol' => 1, 'id' => 'fonts-01', 'instructions' => array( array( 'do' => 'set_brand', 'fonts' => 'classic' ) ) ), array() );
				same( array(), $ok['errors'] );
				$bad = WPBun_AI_Builder_Instructions::validate( array( 'protocol' => 1, 'id' => 'fonts-02', 'instructions' => array( array( 'do' => 'set_brand', 'fonts' => '../x' ) ) ), array() );
				truthy( array() !== $bad['errors'], 'a bad pairing name was accepted' );
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				same( array( 'do' => 'set_brand', 'fonts' => 'classic' ), WPBun_AI_Builder_Build_Instructions::brand_instruction( $design, array( 'fonts' => 'classic' ), false ) );
				same( null, WPBun_AI_Builder_Build_Instructions::brand_instruction( $design, array( 'fonts' => 'nope' ), false ) );
			}
		);
		check(
			'each pairing sets the heading and body fonts and the heading weight, from fonts the design ships',
			static function (): void {
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$shipped = array_column( $design->manifest()['fonts'], 'family' );
				foreach ( array_keys( $design->manifest()['font_pairings'] ) as $name ) {
					$tree     = WPBun_AI_Builder_Global_Styles::fonts( $design, $name );
					$families = array_column( $tree['settings']['typography']['fontFamilies']['theme'], 'fontFamily', 'slug' );
					foreach ( array( 'heading', 'body' ) as $slug ) {
						preg_match( '/^"([^"]+)"/', $families[ $slug ], $first );
						truthy( in_array( $first[1] ?? '', $shipped, true ), $name . ' ' . $slug . ' uses a font the design does not ship: ' . $families[ $slug ] );
					}
					same( $name, $tree['settings']['custom']['fontPairing'] );
					same( $tree['settings']['custom']['headingWeight'], $tree['styles']['elements']['heading']['typography']['fontWeight'] );
				}
				same( '400', WPBun_AI_Builder_Global_Styles::fonts( $design, 'classic' )['settings']['custom']['headingWeight'] );
			}
		);
	}
);

// Round 10, "Start from a website" (docs/wordpress-builder/round-10-from-website.md): a business read from its
// website serves regions with towns. Each region and each town gets a page of its own under /service-areas/.
/** A painter read from a website: two regions, five towns. */
function painter( array $over = array() ): array {
	return cafe(
		array_replace_recursive(
			array(
				'name'        => 'Northfield Painting',
				'business'    => array( 'label' => 'Painter' ),
				'description' => 'A painting company for homes and offices. We paint inside and outside and refinish cabinets.',
				'contact'     => array( 'phone' => '201 555 0147', 'email' => 'office@northfield.test', 'street' => '', 'city' => '', 'postcode' => '', 'hours' => '', 'area' => 'Bergen County, Essex County' ),
				'services'    => array( 'Interior painting', 'Exterior painting', 'Cabinet refinishing' ),
				'website'     => array(
					'url'     => 'https://northfield.test',
					'regions' => array(
						array( 'name' => 'Bergen County', 'towns' => array( 'Paramus', 'Ridgewood', 'Fort Lee' ) ),
						array( 'name' => 'Essex County', 'towns' => array( 'Montclair', 'Livingston' ) ),
					),
				),
			),
			$over
		)
	);
}

/** A template page of a plan: its sections name the town and the region with the words code replaces. */
function town_template( string $id, string $angle ): array {
	return array(
		'page'     => $id,
		'title'    => 'region' === $id ? 'REGIONNAME' : 'TOWNNAME',
		'seo'      => 'Painting in ' . ( 'region' === $id ? 'REGIONNAME' : 'TOWNNAME' ) . ', ' . $angle . '.',
		'sections' => array(
			array( 'kind' => 'page-header', 'values' => array( 'eyebrow' => 'REGIONNAME', 'title' => 'Painters in ' . ( 'region' === $id ? 'REGIONNAME' : 'TOWNNAME' ), 'text' => 'Work ' . $angle . '.' ) ),
			array( 'kind' => 'about-split', 'values' => array( 'title' => 'How we work, ' . $angle, 'paragraphs' => array( 'We paint homes in TOWNNAME, ' . $angle . '.', 'Ask us for a written quote.' ) ) ),
			array( 'kind' => 'service-list', 'values' => array( 'title' => 'Services ' . $angle, 'items' => array( array( 'title' => 'Interior painting', 'text' => 'Rooms, ' . $angle . '.' ), array( 'title' => 'Exterior painting', 'text' => 'Siding, ' . $angle . '.' ), array( 'title' => 'Cabinet refinishing', 'text' => 'Kitchens, ' . $angle . '.' ) ) ) ),
			array( 'kind' => 'area-links', 'values' => array( 'title' => 'Near TOWNNAME', 'text' => 'We also work around TOWNNAME, ' . $angle . '.' ) ),
			array( 'kind' => 'cta-band', 'values' => array( 'title' => 'Painting in TOWNNAME, ' . $angle, 'text' => 'Tell us about the job.', 'primary' => 'Contact us' ) ),
		),
	);
}

group(
	'start from a website: the service-area hub, region pages and town pages',
	static function (): void {
		check(
			'the plain plan: a hub, a page per region and a page per town, each on its own address under its parent, a full page, every link built',
			static function (): void {
				$brief = painter();
				$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
				same(
					array( 'home', 'services', 'services/interior-painting', 'services/exterior-painting', 'services/cabinet-refinishing', 'service-areas', 'service-areas/bergen-county', 'service-areas/bergen-county/paramus', 'service-areas/bergen-county/ridgewood', 'service-areas/bergen-county/fort-lee', 'service-areas/essex-county', 'service-areas/essex-county/montclair', 'service-areas/essex-county/livingston', 'about', 'contact', 'sitemap', 'privacy' ),
					array_column( $site['pages'], 'slug' )
				);
				same( array(), scratch_problems( $site ) );
				foreach ( $site['pages'] as $page ) {
					if ( 0 === strpos( $page['slug'], 'service-areas' ) ) {
						truthy( count( $page['sections'] ) >= 4, $page['slug'] . ' has ' . count( $page['sections'] ) . ' sections' );
						truthy( false === strpos( (string) json_encode( $page ), 'NAME' ), $page['slug'] . ' still carries a template word' );
					}
				}
				// The hub lists the regions as links; a region its towns; a town the towns near it and its region.
				$hub = scratch_markup( $site, 'service-areas', 'link-list' );
				truthy( false !== strpos( $hub, 'href="/service-areas/bergen-county/"' ) && false !== strpos( $hub, 'href="/service-areas/essex-county/"' ), 'the hub does not link its regions: ' . substr( $hub, 0, 300 ) );
				$region = scratch_markup( $site, 'service-areas/bergen-county', 'link-list' );
				truthy( false !== strpos( $region, 'href="/service-areas/bergen-county/fort-lee/"' ) && false === strpos( $region, 'montclair' ), 'the region does not list its own towns' );
				$town = scratch_markup( $site, 'service-areas/bergen-county/paramus', 'link-list' );
				truthy( false !== strpos( $town, '/ridgewood/' ) && false !== strpos( $town, 'href="/service-areas/bergen-county/"' ) && false === strpos( $town, '/paramus/' ), 'a town does not list the towns near it' );
				same( 'Paramus', page_at( $site, 'service-areas/bergen-county/paramus' )['title'] );
				// The breadcrumb of a town: the hub, then its region.
				same( array( '/service-areas/', '/service-areas/bergen-county/' ), array_column( page_at( $site, 'service-areas/bergen-county/paramus' )['sections'][0]['content']['crumbs'], 'href' ) );
				// The menu: the hub with its regions as the dropdown; a town is reached from its region.
				same( array( 'Home', 'Services', 'Service areas', 'About', 'Contact' ), array_column( $site['menu'], 'label' ) );
			}
		);
		check(
			'the first thirty towns get a page; the rest stand on their region\'s page as plain names, never as a link to nothing',
			static function (): void {
				$towns = array();
				for ( $n = 1; $n <= 36; $n++ ) {
					$towns[] = 'Town ' . $n;
				}
				$brief = painter( array( 'website' => array( 'regions' => array( array( 'name' => 'Bergen County', 'towns' => $towns ), array( 'name' => 'Essex County', 'towns' => array( 'Montclair', 'Livingston' ) ) ) ) ) );
				$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
				$deep  = array_filter( array_column( $site['pages'], 'slug' ), static fn ( $slug ) => 2 === substr_count( $slug, '/' ) );
				same( WPBun_AI_Builder_Scratch_Areas::TOWNS_MAX, count( $deep ) );
				truthy( in_array( 'service-areas/bergen-county/town-30', $deep, true ) && ! in_array( 'service-areas/bergen-county/town-31', $deep, true ), 'the towns with a page are not the first thirty of the source' );
				truthy( in_array( 'service-areas/essex-county', array_column( $site['pages'], 'slug' ), true ), 'a region past the cap lost its own page' );
				$region = scratch_markup( $site, 'service-areas/essex-county', 'link-list' );
				truthy( false !== strpos( $region, '<li>Montclair</li>' ) && false === strpos( $region, '/montclair/' ), 'a town without a page is not a plain name: ' . substr( $region, 0, 400 ) );
				same( array(), scratch_problems( $site ) );
			}
		);
		check(
			'WPBun\'s plan: neighbouring towns take different templates, with their own names in every text',
			static function (): void {
				$brief  = painter();
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$answer = cafe_answer();
				foreach ( array( 'region' => 'across the county', 'town-a' => 'for owners', 'town-b' => 'step by step', 'town-c' => 'by need' ) as $id => $angle ) {
					$answer['plan']['pages'][] = town_template( $id, $angle );
				}
				$plan = WPBun_AI_Builder_Scratch::clean_plan( $answer, $design );
				$site = WPBun_AI_Builder_Scratch::assemble( $design, $brief, $plan );
				same( array(), scratch_problems( array( 'site' => array( 'facts' => array( 'name' => 'Northfield Painting' ) ), 'pages' => $site['pages'], 'menu' => $site['menu'] ) ) );
				$title = static fn ( string $slug ): string => (string) page_at( $site, $slug )['sections'][1]['content']['title'];
				same( 'How we work, for owners', $title( 'service-areas/bergen-county/paramus' ) );
				same( 'How we work, step by step', $title( 'service-areas/bergen-county/ridgewood' ) );
				same( 'How we work, by need', $title( 'service-areas/bergen-county/fort-lee' ) );
				same( 'How we work, for owners', $title( 'service-areas/essex-county/montclair' ) );
				same( 'Painters in Ridgewood', page_at( $site, 'service-areas/bergen-county/ridgewood' )['sections'][0]['content']['title'] );
				same( 'Painters in Essex County', page_at( $site, 'service-areas/essex-county' )['sections'][0]['content']['title'] );
				truthy( false === strpos( (string) json_encode( $site['pages'] ), 'NAME' ), 'a template word is left on a page' );
				// A template is never a page of its own.
				same( array(), array_values( array_intersect( array( 'region', 'town-a', 'town-b', 'town-c', 'town' ), array_column( $site['pages'], 'slug' ) ) ) );
			}
		);
		check(
			'a site that did not start from a website keeps its plain areas page and gets no region pages',
			static function (): void {
				$brief = plumber();
				$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
				same( array(), array_values( array_filter( array_column( $site['pages'], 'slug' ), static fn ( $slug ) => 0 === strpos( $slug, 'service-areas' ) ) ) );
			}
		);
	}
);

/** What WPBun's SiteDesign reads of the fixture site: the design a website answer carries. */
function painter_design(): array {
	return array(
		'v'       => 1,
		'dark'    => false,
		'colours' => array( 'page' => '#fdfbf7', 'text' => '#1c2321', 'primary' => '#1f6f5c', 'secondary' => '#e2a23b' ),
		'radius'  => 10,
		'button'  => array( 'shape' => 'pill', 'style' => 'filled' ),
		'fonts'   => array( 'heading' => 'Playfair Display', 'body' => 'Poppins', 'kind' => 'serif', 'weight' => 800, 'size' => 60 ),
		'outline' => array( array( 'type' => 'hero', 'form' => 'centred' ), array( 'type' => 'services', 'items' => 3, 'pictures' => false ), array( 'type' => 'faq' ) ),
	);
}

group(
	'start from a website: the design that was captured',
	static function (): void {
		check(
			'a design is kept in its one shape: colours, numbers, listed words and plain font names, nothing else',
			static function (): void {
				same( painter_design(), WPBun_AI_Builder_Website_Design::clean( painter_design() ) );
				$junk = WPBun_AI_Builder_Website_Design::clean(
					array(
						'v'       => 1,
						'dark'    => 'yes',
						'colours' => array( 'page' => 'red;}body{', 'text' => '#ABC', 'primary' => 'url(x)', 'secondary' => '#123456' ),
						'radius'  => 4000,
						'button'  => array( 'shape' => 'star', 'style' => 'outline' ),
						'fonts'   => array( 'heading' => 'Evil"; } <script>', 'body' => str_repeat( 'a', 90 ), 'kind' => 'comic', 'weight' => 5000, 'size' => -4 ),
						'outline' => array( array( 'type' => 'hero', 'form' => 'weird', 'text' => 'copied words' ), array( 'type' => 'made-up' ), 'x', array( 'type' => 'cards', 'items' => 400, 'pictures' => 1 ) ),
						'extra'   => 'dropped',
					)
				);
				same( array( 'page' => '#ffffff', 'text' => '#aabbcc', 'primary' => '', 'secondary' => '#123456' ), $junk['colours'] );
				same( 40, $junk['radius'] );
				same( array( 'shape' => 'rounded', 'style' => 'outline' ), $junk['button'] );
				same( array( 'heading' => 'Evil  script', 'body' => str_repeat( 'a', 40 ), 'kind' => 'sans', 'weight' => 900, 'size' => 0 ), $junk['fonts'] );
				same( array( array( 'type' => 'hero', 'form' => 'centred' ), array( 'type' => 'cards', 'items' => 12, 'pictures' => false ) ), $junk['outline'] );
				truthy( ! isset( $junk['extra'] ) && false === $junk['dark'], 'a key or a value outside the shape was kept' );
				same( null, WPBun_AI_Builder_Website_Design::clean( array( 'v' => 2 ) ) );
				same( null, WPBun_AI_Builder_Website_Design::clean( 'x' ) );
			}
		);
		check(
			'the wizard is told the design, its preview and the owner\'s choice; the plan request carries the design only while the site follows it',
			static function (): void {
				update_option( WPBun_AI_Builder_Website::OPTION, array( 'url' => 'https://northfield.test', 'regions' => painter()['website']['regions'], 'source' => 'abc', 'design' => painter_design() + array( 'more' => 'x' ), 'shot' => '', 'thumb' => 'QUJD', 'plain' => false ), false );
				$state = WPBun_AI_Builder_Website::state();
				same( painter_design(), $state['design'] );
				same( 'data:image/jpeg;base64,QUJD', $state['thumb'] );
				same( false, $state['plain'] );
				same( false, $state['shot'], 'a picture is only said to be there while the kept screenshot is that picture' );
				$website = WPBun_AI_Builder_Website::for_brief( array( 'start' => 'website' ) );
				truthy( ! isset( $website['plain'] ), 'a site that follows its website carries no choice in its brief' );
				$brief = painter( array( 'website' => $website ) );
				same( painter_design(), WPBun_AI_Builder_Website::payload( $brief )['design'] );
				same( painter_design(), WPBun_AI_Builder_Ai_Copy::payload( $brief )['website']['design'] );
				$key = WPBun_AI_Builder_Ai_Copy::key( $brief );

				// The owner turns the switch off: the plain look.
				same( true, WPBun_AI_Builder_Website::set_plain( true )['plain'] );
				$plain = painter( array( 'website' => WPBun_AI_Builder_Website::for_brief( array( 'start' => 'website' ) ) ) );
				same( true, $plain['website']['plain'] );
				truthy( ! isset( WPBun_AI_Builder_Ai_Copy::payload( $plain )['website']['design'] ), 'the plain look still sent the design' );
				truthy( WPBun_AI_Builder_Ai_Copy::key( $plain ) !== $key, 'the choice of look is not part of the key of the kept plan' );
				same( false, WPBun_AI_Builder_Website::set_plain( false )['plain'] );

				// A website whose design could not be read builds with the plain look.
				update_option( WPBun_AI_Builder_Website::OPTION, array( 'url' => 'https://northfield.test', 'regions' => array(), 'source' => '' ), false );
				same( null, WPBun_AI_Builder_Website::state()['design'] );
				same( true, WPBun_AI_Builder_Website::for_brief( array( 'start' => 'website' ) )['plain'] );
				WPBun_AI_Builder_Website::forget();
			}
		);
		check(
			'the picture of the website travels as the plan\'s reference, not with the plain look, and goes when the website is forgotten',
			static function (): void {
				$hash = sha1( 'picture' );
				update_option( WPBun_AI_Builder_Reference::OPTION, array( 'hash' => $hash, 'data' => 'QUJD', 'width' => 1024, 'height' => 3000, 'cut' => false, 'at' => 1 ), false );
				update_option( WPBun_AI_Builder_Website::OPTION, array( 'url' => 'https://northfield.test', 'regions' => painter()['website']['regions'], 'source' => '', 'design' => painter_design(), 'shot' => $hash, 'thumb' => '', 'plain' => false ), false );
				same( true, WPBun_AI_Builder_Website::state()['shot'] );
				$brief = painter( array( 'website' => WPBun_AI_Builder_Website::for_brief( array( 'start' => 'website' ) ) ) );
				same( array( 'type' => 'image/jpeg', 'data' => 'QUJD' ), WPBun_AI_Builder_Ai_Copy::payload( $brief )['reference'] );
				WPBun_AI_Builder_Website::set_plain( true );
				$plain = painter( array( 'website' => WPBun_AI_Builder_Website::for_brief( array( 'start' => 'website' ) ) ) );
				truthy( ! isset( WPBun_AI_Builder_Ai_Copy::payload( $plain )['reference'] ), 'the plain look still sent the picture' );
				// A site that did not start from a website keeps the screenshot of Start from a design.
				truthy( isset( WPBun_AI_Builder_Ai_Copy::payload( cafe() )['reference'] ), 'a screenshot of Start from a design no longer travels' );
				WPBun_AI_Builder_Website::forget();
				same( '', WPBun_AI_Builder_Reference::hash(), 'the picture of a forgotten website was kept' );
				// A screenshot the owner uploaded is not the website's to take away.
				update_option( WPBun_AI_Builder_Reference::OPTION, array( 'hash' => $hash, 'data' => 'QUJD' ), false );
				update_option( WPBun_AI_Builder_Website::OPTION, array( 'url' => 'https://northfield.test', 'regions' => array(), 'source' => '', 'shot' => '' ), false );
				WPBun_AI_Builder_Website::forget();
				same( $hash, WPBun_AI_Builder_Reference::hash() );
				WPBun_AI_Builder_Reference::forget();
			}
		);
		check(
			'a picture that is not a JPEG of a sane size is not kept',
			static function (): void {
				$none = array( 'hash' => '', 'thumb' => '' );
				same( $none, WPBun_AI_Builder_Website_Design::keep_shot( null ) );
				same( $none, WPBun_AI_Builder_Website_Design::keep_shot( array( 'type' => 'image/svg+xml', 'data' => 'QUJD' ) ) );
				same( $none, WPBun_AI_Builder_Website_Design::keep_shot( array( 'type' => 'image/jpeg', 'data' => base64_encode( '<svg onload=alert(1)>' ) ) ) );
				same( $none, WPBun_AI_Builder_Website_Design::keep_shot( array( 'type' => 'image/jpeg', 'data' => str_repeat( 'A', WPBun_AI_Builder_Website_Design::SHOT_MAX + 4 ) ) ) );
			}
		);
		check(
			'the build says "Matching the look of your website" for a site read from a website, and the wizard has the block that shows the design',
			static function (): void {
				$label = new ReflectionMethod( 'WPBun_AI_Builder_Build_Steps', 'look_label' );
				same( 'Matching the look of your website', $label->invoke( null, array( 'v' => 1 ), painter() ) );
				same( 'Matching the look of your screenshot', $label->invoke( null, array( 'v' => 1 ), cafe() ) );
				same( 'Going back to the plain look', $label->invoke( null, null, painter() ) );
				$view = (string) file_get_contents( wpbun_plugin_dir() . '/includes/wizard/views/business-website.php' );
				foreach ( array( 'data-website-design', 'data-website-shot', 'data-website-swatches', 'data-website-shape', 'data-website-fonts', 'data-website-look', 'role="switch"', 'The words and the pictures will be new.' ) as $needle ) {
					truthy( false !== strpos( $view, $needle ), 'the website card has no ' . $needle );
				}
				$script = '';
				foreach ( wpbun_plugin_asset_parts( 'wizard.js' ) as $part ) {
					$script .= (string) file_get_contents( $part );
				}
				truthy( false !== strpos( $script, "look: website.plain ? 'plain' : 'site'" ), 'the switch does not tell the site the owner\'s choice' );
				truthy( false !== strpos( wpbun_plugin_source( 'wizard-ajax' ), "set_plain( 'plain' ===" ), 'the wizard\'s website action does not keep the choice of look' );
				truthy( false !== strpos( (string) file_get_contents( wpbun_plugin_dir() . '/includes/wizard/views/brand.php' ), 'data-website-look-only' ), 'the colours step does not say the look follows the website' );
			}
		);
	}
);

// Round 10, the faults of the first dry run against a real website (docs/wordpress-builder/round-10-from-website.md,
// "The faults of the dry run"): headings that said "Local business in <town>", pages of a header and a band, the
// regions listed twice in the footer.
group(
	'start from a website: the faults of the dry run',
	static function (): void {
		check(
			'a heading names the people of the trade or a service, never "local business"',
			static function (): void {
				same( 'Painters', WPBun_AI_Builder_Scratch_Trade::people( 'Painting company' ) );
				same( 'House painters', WPBun_AI_Builder_Scratch_Trade::people( 'house painter' ) );
				same( 'Roofers', WPBun_AI_Builder_Scratch_Trade::people( 'roofing contractors' ) );
				same( 'Handymen', WPBun_AI_Builder_Scratch_Trade::people( 'handyman' ) );
				same( '', WPBun_AI_Builder_Scratch_Trade::people( 'local business' ) );
				same( 'Interior painting', WPBun_AI_Builder_Scratch_Trade::heading( 'local business', array( 'interior painting' ), 'Oakline Painting Co.' ) );
				same( 'Oakline Painting Co.', WPBun_AI_Builder_Scratch_Trade::heading( '', array(), 'Oakline Painting Co.' ) );
				truthy( WPBun_AI_Builder_Scratch_Trade::unknown( 'Local business' ) && ! WPBun_AI_Builder_Scratch_Trade::unknown( 'house painter' ), 'unknown()' );

				foreach ( array( 'Painting company' => 'Painters in Paramus', 'House painter' => 'House painters in Paramus', '' => 'Interior painting in Paramus', 'Local business' => 'Interior painting in Paramus' ) as $kind => $title ) {
					$brief = painter( array( 'business' => array( 'label' => $kind ) ) );
					$site  = built_base( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
					same( $title, page_at( $site, 'service-areas/bergen-county/paramus' )['sections'][0]['content']['title'] );
					same( str_replace( 'Paramus', 'Bergen County', $title ), page_at( $site, 'service-areas/bergen-county' )['sections'][0]['content']['title'] );
					truthy( false === stripos( (string) json_encode( array( $site['pages'], $site['site']['tagline'] ?? '' ) ), 'local business' ), 'a page of a ' . $kind . ' says "local business"' );
				}
			}
		);
		check(
			'the plain plan: every kind of page has a header, real sections and a closing band, and no sentence that lost its fact',
			static function (): void {
				$brief    = painter( array( 'contact' => array( 'hours' => 'Open 24 hours, every day' ) ) );
				$provider = WPBun_AI_Builder_Admin_Plan::provider( $brief );
				$site     = built_base( $provider, $brief );
				same( array(), scratch_problems( $site ) );
				$least = array( 'home' => 4, 'services' => 4, 'services/interior-painting' => 4, 'service-areas' => 4, 'service-areas/bergen-county' => 4, 'service-areas/bergen-county/paramus' => 4, 'about' => 4, 'contact' => 4, 'sitemap' => 3 );
				foreach ( $least as $slug => $count ) {
					$page = page_at( $site, $slug );
					truthy( count( $page['sections'] ) >= $count, $slug . ' has ' . count( $page['sections'] ) . ' sections: ' . implode( ', ', array_column( $page['sections'], 'pattern' ) ) );
					// The sentence under the heading of an inner page says something: ten words or more.
					if ( 'page-header' === $page['sections'][0]['pattern'] && 'about' !== $slug ) {
						truthy( str_word_count( (string) ( $page['sections'][0]['content']['text'] ?? '' ) ) >= 10, $slug . ' opens with "' . ( $page['sections'][0]['content']['text'] ?? '' ) . '"' );
					}
				}
				same( array( 'page-header', 'faq', 'service-list', 'cta-band' ), array_column( page_at( $site, 'services/interior-painting' )['sections'], 'pattern' ) );
				same( array( 'Exterior painting', 'Cabinet refinishing' ), array_column( page_at( $site, 'services/interior-painting' )['sections'][2]['content']['items'], 'title' ) );
				same( 'Northfield Painting offers interior painting, exterior painting and cabinet refinishing. Pick a service to read what it covers and how to ask us about it.', page_at( $site, 'services' )['sections'][0]['content']['text'] );
				// The questions are the facts the owner gave, and nothing else.
				$asked = array_column( page_at( $site, 'contact' )['sections'][2]['content']['items'], 'answer', 'question' );
				same( array( 'Where does Northfield Painting work?', 'How do I get in touch?', 'When are you open?', 'What does Northfield Painting offer?', 'What should I tell you when I write?' ), array_keys( $asked ) );
				truthy( false !== strpos( $asked['How do I get in touch?'], '201 555 0147' ) && false !== strpos( $asked['When are you open?'], 'Open 24 hours, every day.' ), 'the answers lack the facts: ' . json_encode( $asked ) );
				// The Sitemap page says what it is, and has a description for search engines.
				truthy( str_word_count( page_at( $site, 'sitemap' )['sections'][0]['content']['text'] ) >= 15, 'the Sitemap page opens with too little' );
				same( 'A list of every page of Northfield Painting: the main pages, each service and each area we cover, with a link to every one.', $provider->seo_description( 'sitemap' ) );

				// A business that gave almost nothing: no question about a fact it did not give, no broken sentence.
				$bare             = cafe( array( 'description' => 'A quiet place to read.', 'contact' => array( 'phone' => '', 'email' => '', 'street' => '', 'city' => '', 'postcode' => '', 'hours' => '' ) ) );
				$bare['services'] = array();
				$site             = built_base( WPBun_AI_Builder_Admin_Plan::provider( $bare ), $bare );
				same( array(), scratch_problems( $site ) );
				same( array( 'hero-statement', 'faq', 'cta-band' ), array_column( page_at( $site, 'home' )['sections'], 'pattern' ) );
				same( array( 'How do I get in touch?', 'What should I tell you when I write?' ), array_column( page_at( $site, 'home' )['sections'][1]['content']['items'], 'question' ) );
				truthy( 0 === preg_match( '/\s[.,]|  /', (string) json_encode( $site['pages'], JSON_UNESCAPED_UNICODE ) ), 'a sentence lost its fact' );
				// One service: its page lists no "other services".
				$one             = cafe();
				$one['services'] = array( 'Coffee' );
				$site            = built_base( WPBun_AI_Builder_Admin_Plan::provider( $one ), $one );
				same( array( 'page-header', 'faq', 'cta-band' ), array_column( page_at( $site, 'services/coffee' )['sections'], 'pattern' ) );
			}
		);
		check(
			'the footer keeps the towns under their region, a step in, and does not list the areas a second time under Contact',
			static function (): void {
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$facts  = array(
					'name'        => 'Northfield Painting',
					'phone'       => '201 555 0147',
					'serviceArea' => array( 'Bergen County', 'Essex County' ),
					'linkGroups'  => array(
						array( 'title' => 'Pages', 'href' => '', 'links' => array( array( 'label' => 'About', 'href' => '/about/' ), array( 'label' => 'Sitemap', 'href' => '/sitemap/' ) ) ),
						array( 'title' => 'Service areas', 'href' => '/service-areas/', 'areas' => true, 'links' => array(
							array( 'label' => 'Bergen County', 'href' => '/service-areas/bergen-county/', 'children' => array( array( 'label' => 'Paramus', 'href' => '/service-areas/bergen-county/paramus/' ) ) ),
							array( 'label' => 'All service areas', 'href' => '/service-areas/', 'all' => true ),
						) ),
					),
				);
				foreach ( array( '', 'centred' ) as $style ) {
					$markup = WPBun_AI_Builder_Designs::render( $design, 'footer', array(), $facts + array( 'footerStyle' => $style ), WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' ), 'footer' )['markup'];
					truthy( 1 === preg_match( '~<li><a href="/service-areas/bergen-county/">Bergen County</a><!-- wp:list \{"className":"wpbun-base-sublinks"\} -->\s*<ul class="wp-block-list wpbun-base-sublinks"><!-- wp:list-item -->\s*<li><a href="/service-areas/bergen-county/paramus/">Paramus</a></li>~', $markup ), 'the town is not a list inside its region (' . $style . '): ' . substr( $markup, (int) strpos( $markup, 'Bergen County' ) - 40, 400 ) );
					truthy( false !== strpos( $markup, '>All service areas</a>' ) && false !== strpos( $markup, '>Sitemap</a>' ), 'the footer lacks a link (' . $style . ')' );
					truthy( false === strpos( $markup, 'Areas we serve' ), 'the areas stand under Contact as well (' . $style . ')' );
					same( substr_count( $markup, '<!-- wp:list ' ) + substr_count( $markup, '<!-- wp:list -->' ), substr_count( $markup, '<!-- /wp:list -->' ) );
				}
				// A site without area pages still says where it works under Contact.
				unset( $facts['linkGroups'][1] );
				truthy( false !== strpos( WPBun_AI_Builder_Designs::render( $design, 'footer', array(), $facts, WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' ), 'footer' )['markup'], 'Areas we serve' ), 'a site without area pages lost its areas' );
				truthy( false !== strpos( (string) file_get_contents( $design->dir() . '/design.css' ), '.wpbun-base-links .wpbun-base-sublinks' ), 'the design has no style for the links under a link' );
			}
		);
		check(
			'Volt (1.0.5): the same groups in its own footer once the site has a Sitemap page or area pages, and a Sitemap section of its own',
			static function (): void {
				$design = WPBun_AI_Builder_Designs::get( 'local-service-volt' );
				$photos = WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' );
				$facts  = $design->sample_site();
				$plain  = WPBun_AI_Builder_Designs::render( $design, 'footer', array(), $facts, $photos, 'footer' )['markup'];
				$pages  = array( 'title' => 'Pages', 'href' => '', 'links' => array( array( 'label' => 'About', 'href' => '/about/' ) ) );
				$trades = array( 'title' => 'Services', 'href' => '/services/', 'links' => array( array( 'label' => 'Rewiring', 'href' => '/services/rewiring/' ) ) );
				// A Volt site as it is built today (no Sitemap page, no area pages) keeps the footer it had.
				same( $plain, WPBun_AI_Builder_Designs::render( $design, 'footer', array(), $facts + array( 'linkGroups' => array( $pages, $trades ) ), $photos, 'footer' )['markup'] );
				truthy( false !== strpos( $plain, '>Service Area</h2>' ) && false === strpos( $plain, 'wpbun-volt-footmap' ), 'the plain footer changed' );
				// With a Sitemap page: the groups in a row of their own, the one list of links left out.
				$pages['links'][] = array( 'label' => 'Sitemap', 'href' => '/sitemap/' );
				$with_map         = WPBun_AI_Builder_Designs::render( $design, 'footer', array(), $facts + array( 'linkGroups' => array( $pages, $trades ) ), $photos, 'footer' )['markup'];
				truthy( false !== strpos( $with_map, 'wpbun-volt-footmap' ) && false !== strpos( $with_map, '>Services</h2>' ) && false !== strpos( $with_map, '>Sitemap</a>' ), 'the groups are not drawn' );
				same( 1, substr_count( $with_map, '>Helpful Links</h2>' ), 'the main pages are headed once' );
				truthy( false !== strpos( $with_map, '>Service Area</h2>' ), 'a site without area pages lost its Service Area column' );
				// With area pages: the towns under their region, and the areas not named a second time.
				$areas = array( 'title' => 'Service areas', 'href' => '/service-areas/', 'areas' => true, 'links' => array(
					array( 'label' => 'Bergen County', 'href' => '/service-areas/bergen-county/', 'children' => array( array( 'label' => 'Paramus', 'href' => '/service-areas/bergen-county/paramus/' ) ) ),
					array( 'label' => 'All service areas', 'href' => '/service-areas/', 'all' => true ),
				) );
				$deep  = WPBun_AI_Builder_Designs::render( $design, 'footer', array(), $facts + array( 'linkGroups' => array( $pages, $trades, $areas ) ), $photos, 'footer' );
				same( array(), $deep['errors'] );
				truthy( 1 === preg_match( '~<li><a href="/service-areas/bergen-county/">Bergen County</a><!-- wp:list \{"className":"wpbun-volt-sublinks"\} -->\s*<ul class="wp-block-list wpbun-volt-sublinks"><!-- wp:list-item -->\s*<li><a href="/service-areas/bergen-county/paramus/">Paramus</a></li>~', $deep['markup'] ), 'the town is not a list inside its region' );
				truthy( false !== strpos( $deep['markup'], 'wpbun-volt-footmap-areas' ) && false !== strpos( $deep['markup'], '>All service areas</a>' ), 'the areas group is not marked or lost its last link' );
				truthy( false === strpos( $deep['markup'], '>Service Area</h2>' ), 'the areas are named twice' );
				same( substr_count( $deep['markup'], '<!-- wp:list ' ) + substr_count( $deep['markup'], '<!-- wp:list -->' ), substr_count( $deep['markup'], '<!-- /wp:list -->' ) );
				// The Sitemap section, and the page made of it.
				$section = WPBun_AI_Builder_Designs::render( $design, 'sitemap', array( 'text' => 'Every page of Volt Electric.' ), $facts, $photos, 'sitemap' );
				same( array(), $section['errors'] );
				truthy( false !== strpos( $section['markup'], 'wpbun-sitemap-auto' ) && false !== strpos( $section['markup'], 'Every page of Volt Electric.' ), 'the section lacks the list\'s place or its sentence' );
				same( array( 'page-header', 'sitemap' ), array_column( WPBun_AI_Builder_Site_Map::page( $design, 'Volt Electric' )['sections'], 'pattern' ) );
				$css = (string) file_get_contents( $design->dir() . '/design.css' );
				foreach ( array( '.wpbun-volt-footmap', '.wpbun-volt-links .wpbun-volt-sublinks', '.wpbun-sitemap__group.is-deep', '.lg\\:grid-cols-2' ) as $rule ) {
					truthy( false !== strpos( $css, $rule ), 'the stylesheet has no ' . $rule );
				}
				// Both designs set the towns of a region in columns under it (base 1.0.12, Volt 1.0.7).
				foreach ( array( $css, (string) file_get_contents( WPBun_AI_Builder_Designs::get( 'base' )->dir() . '/design.css' ) ) as $sheet ) {
					truthy( 1 === preg_match( '/li\.has-pages\s*>\s*ul\s*\{[^}]*columns:/', $sheet ), 'a stylesheet does not set the towns of a region in columns' );
				}
			}
		);
		check(
			'the wizard\'s Pages step says how many region and town pages are built, how many towns are only listed, and names the Sitemap page',
			static function (): void {
				$script = '';
				foreach ( wpbun_plugin_asset_parts( 'wizard.js' ) as $part ) {
					$script .= (string) file_get_contents( $part );
				}
				foreach ( array( 'function alsoBuilt', 'website.towns - website.built', 'S.pagesRegions', 'S.pagesTownsLeft', 'S.pagesSitemap', 'data-pages-also' ) as $needle ) {
					truthy( false !== strpos( $script, $needle ), 'the Pages step has no ' . $needle );
				}
				$strings = wpbun_plugin_source( 'wizard-strings' );
				foreach ( array( "'pagesRegions'      => __( '%s region pages'", "'pagesTowns'        => __( '%s town pages'", '%s more towns are listed on their region’s page', "'pagesSitemap'      => __( 'Sitemap'", "'pagesRegionOne'    => __( '1 region page'" ) as $needle ) {
					truthy( false !== strpos( $strings, $needle ), 'the wizard has no words for ' . $needle );
				}
				truthy( in_array( 'points', WPBun_AI_Builder_Website_Design::TYPES, true ) && in_array( 'picture-centred', WPBun_AI_Builder_Website_Design::FORMS, true ) && in_array( 'card', WPBun_AI_Builder_Website_Design::FORMS, true ), 'the plugin drops a kind the app reads' );
			}
		);
	}
);

/** A home page plan with the sections made for a site that follows a website (base 1.0.12). */
function followed_home( array $kinds ): array {
	$all = array(
		'hero-photo'    => array( 'eyebrow' => 'Northfield Painting', 'title' => 'House painters in Bergen County', 'text' => 'Rooms and house fronts painted with a written quote first.', 'chips' => array( 'Written quotes', 'Homes and offices', 'Ask first' ), 'primary' => 'Get in touch', 'secondary' => 'See what we paint' ),
		'trust-strip'   => array( 'items' => array( array( 'title' => 'Inside and outside', 'text' => 'Rooms, fronts and trim.' ), array( 'title' => 'A written quote', 'text' => 'Before any work starts.' ), array( 'title' => 'Homes and offices', 'text' => 'Both are our daily work.' ) ) ),
		'service-cards' => array( 'eyebrow' => 'Services', 'title' => 'What we paint', 'intro' => 'Each job has a page.', 'items' => array( array( 'title' => 'Interior painting', 'text' => 'Walls, ceilings and trim indoors.' ), array( 'title' => 'Exterior painting', 'text' => 'Fronts, siding and trim outdoors.' ), array( 'title' => 'Cabinet refinishing', 'text' => 'Kitchen cabinets sanded and sprayed.' ) ) ),
		'service-list'  => array( 'title' => 'The same services again', 'items' => array( array( 'title' => 'Interior painting', 'text' => 'Rooms.' ), array( 'title' => 'Exterior painting', 'text' => 'Fronts.' ), array( 'title' => 'Cabinet refinishing', 'text' => 'Kitchens.' ) ) ),
		'offer-pair'    => array( 'items' => array( array( 'label' => 'For homes', 'title' => 'Rooms painted while you live there', 'text' => 'One room at a time.', 'button' => 'About us', 'to' => 'about' ), array( 'label' => 'For offices', 'title' => 'Painting around opening hours', 'text' => 'Evenings and weekends.', 'button' => 'Get in touch', 'to' => 'contact' ) ) ),
		'steps'         => array( 'title' => 'How a job goes', 'items' => array( array( 'title' => 'You ask', 'text' => 'Tell us the rooms.' ), array( 'title' => 'We look', 'text' => 'We see the walls.' ), array( 'title' => 'You get a quote', 'text' => 'In writing.' ), array( 'title' => 'We paint', 'text' => 'On the agreed days.' ), array( 'title' => 'We check together', 'text' => 'Room by room.' ) ) ),
		'site-links'    => array( 'eyebrow' => 'Find your way', 'title' => 'Go straight to a page', 'text' => 'Every service and area.' ),
		'cta-band'      => array( 'title' => 'Ask for a quote', 'text' => 'Tell us about the job.', 'primary' => 'Contact us' ),
	);
	$sections = array();
	foreach ( $kinds as $kind ) {
		$sections[] = array( 'kind' => $kind, 'values' => $all[ $kind ] );
	}

	return array( 'design' => 'base', 'plan' => array( 'tagline' => 'Painters you can ask.', 'pages' => array( array( 'page' => 'home', 'title' => 'Home', 'seo' => 'House painters in Bergen County.', 'sections' => $sections ) ) ) );
}

/** A brief's site from a followed home page, with the facts a pattern reads. */
function followed_site( array $brief, array $kinds ): array {
	$design = WPBun_AI_Builder_Designs::get( 'base' );
	$site   = WPBun_AI_Builder_Scratch::assemble( $design, $brief, WPBun_AI_Builder_Scratch::clean_plan( followed_home( $kinds ), $design ) );

	return array( 'site' => array( 'facts' => array( 'name' => (string) $brief['name'], 'phone' => '201 555 0147' ) ), 'pages' => $site['pages'], 'menu' => $site['menu'] );
}

// Round 10, the section library (2026-11-24): a home page built from a painter's website did not look like it. The
// base design had no hero over a photo, no row of trust points, no service cards, no two cards side by side, three
// steps at most in a row and no block of links. Base 1.0.12 has them; this is what the plugin makes of a plan that
// uses them.
group(
	'start from a website: the sections that follow the home page',
	static function (): void {
		$kinds = array( 'hero-photo', 'trust-strip', 'service-cards', 'offer-pair', 'steps', 'site-links', 'cta-band' );
		check(
			'a plan with the new kinds is built in its order: the hero over the family\'s photo, the points, the service cards with their links, two offers, five steps as cards, the links of the site',
			static function () use ( $kinds ): void {
				$site = followed_site( painter(), $kinds );
				$home = page_at( $site, 'home' );
				same( array( 'hero-photo', 'trust-strip', 'service-cards', 'offer-pair', 'steps', 'link-list', 'cta-band' ), array_column( $home['sections'], 'pattern' ) );
				same( array(), scratch_problems( $site ) );
				$by = array_column( $home['sections'], 'content', 'pattern' );
				// Pictures of the design's own trade family, each once on the page: the hero, beside the cards, behind the offers.
				$used = array( $by['hero-photo']['photo']['src'], $by['service-cards']['photo']['src'], $by['offer-pair']['items'][0]['photo']['src'], $by['offer-pair']['items'][1]['photo']['src'] );
				same( array( '/images/home-evening.jpg', '/images/home-living.jpg', '/images/home-kitchen.jpg', '/images/home-pendants.jpg' ), $used );
				// One photo is left for three cards: every card keeps its sign, none gets a picture that may not fit it.
				same( array(), array_values( array_filter( array_column( $by['service-cards']['items'], 'photo' ) ) ) );
				same( array( '/services/interior-painting/', '/services/exterior-painting/', '/services/cabinet-refinishing/' ), array_column( $by['service-cards']['items'], 'href' ) );
				same( array( '/about/', '/contact/' ), array( $by['offer-pair']['items'][0]['button']['href'], $by['offer-pair']['items'][1]['button']['href'] ) );
				same( 'services', $home['sections'][2]['anchor'] );
				// The columns of links: the services, the regions, the main pages; every address a page that is built.
				same( array( 'Services', 'Service areas', 'Pages' ), array_column( $by['link-list']['groups'], 'title' ) );
				same( array( '/service-areas/bergen-county/', '/service-areas/essex-county/' ), array_column( $by['link-list']['groups'][1]['links'], 'href' ) );
				truthy( true === $by['link-list']['columns'], 'the link block is not laid out as columns' );

				$hero = scratch_markup( $site, 'home', 'hero-photo' );
				truthy( 1 === substr_count( $hero, '<h1' ) && false !== strpos( $hero, 'wpbun-base-over-back' ) && false !== strpos( $hero, 'home-evening.jpg' ) && false !== strpos( $hero, 'A stone-fronted house' ), 'the hero has no picture behind its words' );
				truthy( 3 === substr_count( $hero, '<li>' ), 'the hero has no points' );
				$cards = scratch_markup( $site, 'home', 'service-cards' );
				truthy( 3 === substr_count( $cards, 'wpbun-base-offer-card' ) / 2 && 3 === substr_count( $cards, 'wpbun-base-mark-' ) / 2 && 3 === substr_count( $cards, '<h3' ), 'the cards are not three cards with a sign and a heading' );
				truthy( false !== strpos( $cards, 'Walls, ceilings and trim indoors.' ) && false !== strpos( $cards, 'href="/services/interior-painting/"' ), 'a card has no line or no link' );
				$steps = scratch_markup( $site, 'home', 'steps' );
				truthy( false !== strpos( $steps, 'wpbun-base-step-cards' ) && 5 === substr_count( $steps, '<h3' ), 'five steps are not a grid of five cards' );
				$pair = scratch_markup( $site, 'home', 'offer-pair' );
				truthy( 2 === substr_count( $pair, '<h2' ) && 2 === substr_count( $pair, '<img' ) && 2 === substr_count( $pair, 'wp-block-button__link' ), 'the two offers are not two cards with a heading, a picture and a button' );
				truthy( false !== strpos( scratch_markup( $site, 'home', 'link-list' ), 'wpbun-base-linkcol' ), 'the link block is not columns' );
			}
		);
		check(
			'three steps stay a row; the services stand once on a page, as cards or as rows; a card gets a picture only when there is one for every card',
			static function (): void {
				$site = followed_site( painter(), array( 'hero-photo', 'service-cards', 'service-list', 'steps', 'cta-band' ) );
				same( array( 'hero-photo', 'service-cards', 'steps', 'cta-band' ), array_column( page_at( $site, 'home' )['sections'], 'pattern' ) );
				$plan = followed_home( array( 'hero-photo', 'steps', 'cta-band' ) );
				$plan['plan']['pages'][0]['sections'][1]['values']['items'] = array_slice( $plan['plan']['pages'][0]['sections'][1]['values']['items'], 0, 3 );
				$design = WPBun_AI_Builder_Designs::get( 'base' );
				$three  = WPBun_AI_Builder_Scratch::assemble( $design, painter(), WPBun_AI_Builder_Scratch::clean_plan( $plan, $design ) );
				$markup = scratch_markup( array( 'site' => array( 'facts' => array() ), 'pages' => $three['pages'] ), 'home', 'steps' );
				truthy( false !== strpos( $markup, 'wpbun-base-steps' ) && false === strpos( $markup, 'wpbun-base-step-cards' ), 'three steps are not the row they were' );
				// Three services and no offers: three photos are left, so each card shows one.
				$two   = followed_site( painter(), array( 'hero-photo', 'service-cards', 'cta-band' ) );
				$items = array_column( page_at( $two, 'home' )['sections'], 'content', 'pattern' )['service-cards']['items'];
				same( array( '/images/home-kitchen.jpg', '/images/home-pendants.jpg', '/images/home-shop.jpg' ), array( $items[0]['photo']['src'] ?? '', $items[1]['photo']['src'] ?? '', $items[2]['photo']['src'] ?? '' ) );
				$markup = scratch_markup( $two, 'home', 'service-cards' );
				truthy( 3 === substr_count( $markup, '<img' ) - 1 && false !== strpos( $markup, 'wpbun-base-thumb' ) && false === strpos( $markup, 'wpbun-base-mark-' ), 'the cards do not show their pictures: ' . substr_count( $markup, '<img' ) . ' img, ' . substr_count( $markup, 'wpbun-base-thumb' ) . ' thumb' );
			}
		);
		check(
			'a business without photos of its kind gets the same sections in the site\'s colours; a site with nothing to link to gets no link block',
			static function () use ( $kinds ): void {
				$brief = cafe( array( 'name' => 'Loop Studio', 'business' => array( 'label' => 'Yoga studio' ), 'contact' => array( 'area' => '' ) ) );
				// No services list (a merge of lists keeps the café's).
				$brief['services'] = array();
				$site  = followed_site( $brief, $kinds );
				$home  = page_at( $site, 'home' );
				// No services and no areas: the cards keep the plan's words without a link, the link block has one group and goes.
				same( array( 'hero-photo', 'trust-strip', 'service-cards', 'offer-pair', 'steps', 'cta-band' ), array_column( $home['sections'], 'pattern' ) );
				same( array(), scratch_problems( $site ) );
				truthy( false === strpos( scratch_markup( $site, 'home', 'service-cards' ), 'href=' ), 'a card links to a page that is not built' );
				$hero = scratch_markup( $site, 'home', 'hero-photo' );
				truthy( false === strpos( $hero, '<img' ) && false !== strpos( $hero, 'wpbun-base-art' ) && false !== strpos( $hero, 'wpbun-base-over-back' ), 'a hero without a photo is not the panel in the site\'s colours' );
				truthy( false === strpos( scratch_markup( $site, 'home', 'offer-pair' ), '<img' ), 'an offer card shows a picture the family does not have' );
			}
		);
		check(
			'the contact page names the areas in one line with a link to the page that lists them, never a cut list',
			static function (): void {
				$site = built_base( WPBun_AI_Builder_Admin_Plan::provider( painter() ), painter() );
				$card = array_column( page_at( $site, 'contact' )['sections'], 'content', 'pattern' )['contact-details'];
				same( array( 'text' => 'Bergen County, Essex County.', 'link' => array( 'label' => 'See all service areas', 'href' => '/service-areas/' ) ), $card['areas'] );
				$regions = array();
				foreach ( range( 1, 11 ) as $n ) {
					$regions[] = array( 'name' => 'County ' . chr( 64 + $n ), 'towns' => array() );
				}
				$many = painter( array( 'website' => array( 'regions' => $regions ) ) );
				$many['website']['regions'] = $regions;
				$site = built_base( WPBun_AI_Builder_Admin_Plan::provider( $many ), $many );
				same( 'County A, County B and 9 more areas.', array_column( page_at( $site, 'contact' )['sections'], 'content', 'pattern' )['contact-details']['areas']['text'] );
				$site['site']['facts']['serviceArea'] = array_column( $regions, 'name' );
				$markup = scratch_markup( $site, 'contact', 'contact-details' );
				truthy( false !== strpos( $markup, 'County A, County B and 9 more areas.' ) && false !== strpos( $markup, 'href="/service-areas/"' ) && false === strpos( $markup, 'County C' ), 'the contact details still list the areas' );
				// A site whose areas have no pages keeps the plain list of its towns.
				$plain = built_base( WPBun_AI_Builder_Admin_Plan::provider( plumber() ), plumber() );
				truthy( ! isset( array_column( page_at( $plain, 'contact' )['sections'], 'content', 'pattern' )['contact-details']['areas'] ), 'a site without area pages got the line' );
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
