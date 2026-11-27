<?php
/**
 * The SEO tools, as far as they are plain PHP: the text helpers (trimming on words, widths, outlines, likeness,
 * opening hours, verification codes), the check of a page from prepared data, the validation of structured data,
 * the cleaning of fields and settings, and the table of contents. A WordPress that lives in memory
 * (lib/fake-wordpress.php); no network, no model.
 *
 *   php tests/seo.php
 *
 * tests/run.php runs this file as one of its groups. What needs a real WordPress (the head of a page, the sitemap,
 * the REST routes, the history, the panel) is in tests/in-wordpress/steps/16-seo.php and tests/browser/seo.mjs.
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
wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'plugin', 'blocks', 'seo-text', 'seo-hours', 'seo', 'seo-check', 'seo-blocks', 'protocol2-seo', 'colour', 'brand-palette', 'content', 'pattern', 'design', 'designs', 'design-sources', 'site-map', 'seo-sitemap-page', 'seo-llms', 'seo-llms-full', 'seo-sitemap-images', 'seo-schema-business', 'seo-settings-more', 'seo-robots-rules', 'seo-redirect-rules' ) );
// The SEO classes are handed to protocol 2 and to the version history, as the plugin does when it starts.
WPBun_AI_Builder_Seo::hand();

// What the WordPress in memory does not have and these checks need.
if ( ! function_exists( 'wp_attachment_is_image' ) ) {
	function wp_attachment_is_image( $id ) {
		return (int) $id > 0;
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return 1 === preg_match( '#^https?://[^\s<>"\']+$#i', (string) $url ) ? (string) $url : '';
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) {
		return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $title ) ), '-' );
	}
}

// Pictures of the media library, by id: the business's picture and the sitemap's pictures.
if ( ! function_exists( 'wp_get_attachment_image_src' ) ) {
	function wp_get_attachment_image_src( $id, $size = 'thumbnail' ) {
		return (int) $id > 0 ? array( 'http://example.test/wp-content/uploads/' . (int) $id . '.jpg', 1200, 800, false ) : false;
	}
}
if ( ! function_exists( 'wp_get_attachment_url' ) ) {
	function wp_get_attachment_url( $id ) {
		return (int) $id > 0 ? 'http://example.test/wp-content/uploads/' . (int) $id . '.jpg' : false;
	}
}
if ( ! function_exists( 'get_post_thumbnail_id' ) ) {
	function get_post_thumbnail_id( $post = 0 ) {
		return (int) get_post_meta( is_object( $post ) ? $post->ID : (int) $post, '_thumbnail_id', true );
	}
}

// Round 10: what the Sitemap page and llms.txt read of WordPress.
if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( $post ) {
		return is_object( $post ) ? (string) $post->post_title : (string) get_post_field( 'post_title', $post );
	}
}
if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( $show = '' ) {
		return (string) get_option( 'description' === $show ? 'blogdescription' : 'blogname', '' );
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component );
	}
}
if ( ! function_exists( 'untrailingslashit' ) ) {
	function untrailingslashit( $value ) {
		return rtrim( (string) $value, '/' );
	}
}
if ( ! function_exists( 'wp_specialchars_decode' ) ) {
	function wp_specialchars_decode( $text, $quotes = ENT_QUOTES ) {
		return htmlspecialchars_decode( (string) $text, ENT_QUOTES );
	}
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://example.test' . $path;
	}
}
defined( 'OBJECT' ) || define( 'OBJECT', 'OBJECT' );
if ( ! function_exists( 'get_page_by_path' ) ) {
	function get_page_by_path( $path, $output = OBJECT, $type = 'page' ) {
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => -1 ) ) as $post ) {
			if ( $post->post_name === $path ) {
				return $post;
			}
		}

		return null;
	}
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

/** A page as WPBun_AI_Builder_Seo_Check::evaluate() takes it: a good one, changed by $over. */
function page_data( array $over = array(), string $html = '' ): array {
	$t    = 'WPBun_AI_Builder_Seo_Text';
	$html = '' !== $html ? $html : '<h1>Emergency electrician in Harlow Bay</h1><p>Call our emergency electrician in Harlow Bay at any hour. ' . str_repeat( 'We find the fault, make it safe and explain what it costs before we start. ', 20 ) . '</p><h2>What we fix</h2><p>See <a href="/services/">services</a> and <a href="/contact/">contact</a>.</p><figure><img src="/a.jpg" alt="An electrician at a fuse board" width="800" height="600" class="wp-image-7"/></figure>';
	$out  = $t::outline( $html );

	return $over + array(
		'id'                 => 5,
		'name'               => 'Emergency electrician',
		'status'             => 'publish',
		'is_front'           => false,
		'seo_title'          => 'Emergency electrician in Harlow Bay | Brightline',
		'title_source'       => 'field',
		'description'        => 'An emergency electrician in Harlow Bay at any hour. We find the fault, make it safe and tell you the price before we start.',
		'description_source' => 'field',
		'canonical'          => 'https://example.test/emergency-electrician/',
		'canonical_state'    => 'ok',
		'noindex'            => false,
		'noindex_source'     => '',
		'discouraged'        => false,
		'focus'              => 'emergency electrician',
		'schema'             => 'service',
		'slug'               => 'emergency-electrician',
		'path'               => 'services/emergency-electrician',
		'depth'              => 2,
		'outline'            => $out,
		'template_h1'        => 0,
		'shingles'           => $t::shingles( $out['text'] ),
		'image'              => array( 'id' => 7, 'url' => '/a.jpg', 'width' => 1600, 'height' => 900, 'alt' => '' ),
		'image_source'       => 'content',
		'image_files'        => array( array( 'name' => 'a.jpg', 'bytes' => 120000 ) ),
		'links_internal'     => 2,
		'links_broken'       => array(),
		'links_in'           => 3,
		'questions'          => 0,
		'graph_problems'     => array(),
		'suggest'            => array( 'title' => 'Emergency electrician | Brightline', 'description' => 'Call our emergency electrician in Harlow Bay at any hour.' ),
	);
}
/** The statuses of a check, by item. */
function statuses( array $items ): array {
	$out = array();
	foreach ( $items as $item ) {
		$out[ $item['id'] ] = $item['status'];
	}

	return $out;
}

group(
	'seo: text helpers',
	static function (): void {
		$t = 'WPBun_AI_Builder_Seo_Text';
		check(
			'a text is cut on a word, never inside one, and says it was cut',
			static function () use ( $t ): void {
				$long = 'Lights that flicker, breakers that trip or a socket that stopped working: we find the cause, explain it and fix it properly, the same day whenever we can, anywhere in Harlow Bay.';
				$cut  = $t::trim_words( $long, 155 );
				truthy( $t::length( $cut ) <= 156, 'too long: ' . $t::length( $cut ) );
				same( '…', mb_substr( $cut, -1 ), 'the end' );
				truthy( 0 === strpos( $long, rtrim( mb_substr( $cut, 0, -1 ) ) ), 'the start changed: ' . $cut );
				truthy( 1 === preg_match( '/\w…$/u', $cut ) && false !== strpos( $long, rtrim( mb_substr( $cut, 0, -1 ) ) . ' ' ) || false !== strpos( $long, rtrim( mb_substr( $cut, 0, -1 ) ) . ',' ), 'cut inside a word: ' . $cut );
				same( 'Short enough.', $t::trim_words( 'Short enough.', 155 ), 'a short text' );
				same( 'Über uns', $t::trim_words( 'Über uns', 60 ), 'letters outside ASCII' );
			}
		);
		check(
			'plain text of HTML: tags, entities and runs of spaces go',
			static function () use ( $t ): void {
				same( 'Fish & chips, done right.', $t::plain( "<p>Fish &amp; chips,\n   <strong>done</strong> right.</p><script>alert(1)</script>" ), 'plain' );
			}
		);
		check(
			'a wider title takes more pixels, and a title is fitted to a width on a word',
			static function () use ( $t ): void {
				truthy( $t::pixels( 'WWWWWWWWWW', 20.0 ) > $t::pixels( 'iiiiiiiiii', 20.0 ) * 2, 'W is not wider than i' );
				$title = 'Electrical services for homes, shops, offices and landlords in Harlow Bay and beyond';
				$fit   = $t::fit( $title, $t::TITLE_PIXELS, 20.0 );
				truthy( $t::length( $fit ) < $t::length( $title ) && $t::pixels( $fit, 20.0 ) <= $t::TITLE_PIXELS + 20, 'not fitted: ' . $fit );
				same( 'Short title', $t::fit( 'Short title', $t::TITLE_PIXELS, 20.0 ), 'a short title' );
			}
		);
		check(
			'the outline of a page: headings, pictures, links, first paragraph, words',
			static function () use ( $t ): void {
				$o = $t::outline( '<h1>One</h1><p>Call now.</p><p>The first real paragraph of this page says what we do.</p><h3>Three</h3><img src="/x.jpg" alt=""><img src="/y.jpg" alt="A van" class="wp-image-12" width="10" height="5"><figure class="cta-spot rounded"><img src="/z.jpg" alt=""/></figure><a href="/contact/">Contact</a><a href="tel:5550142">Call</a>' );
				same( array( 1, 3 ), array_column( $o['headings'], 'level' ), 'levels' );
				same( 'The first real paragraph of this page says what we do.', $o['first'], 'the first paragraph that says something (a two-word line is skipped)' );
				same( 3, count( $o['images'] ), 'pictures' );
				same( 'Lights that flicker or a socket that stopped working: we find the cause.', $t::first_paragraph( '<p class="wpbun-volt-links text-sm"><a href="/">Home</a> / <a href="/services/">All services</a> / Electrical Troubleshooting and repairs</p><p class="eyebrow">Our services are here for you every single day</p><p>Lights that flicker or a socket that stopped working: we find the cause.</p>' ), 'a breadcrumb trail and a label are not the first paragraph' );
				same( array( false, false, true ), array_column( $o['images'], 'hidden' ), 'a picture a design placed as decoration is marked' );
				same( 12, $o['images'][1]['id'], 'attachment id' );
				same( array( '/contact/', 'tel:5550142' ), array_column( $o['links'], 'href' ), 'links' );
				truthy( $o['words'] >= 6, 'words: ' . $o['words'] );
			}
		);
		check(
			'two texts that differ by a place name only are near-identical; two different texts are not',
			static function () use ( $t ): void {
				$make = static function ( string $town ): string {
					return str_repeat( "Our electricians cover $town every day of the week for repairs, new sockets, fuse boards and lighting. ", 6 );
				};
				truthy( $t::similarity( $t::shingles( $make( 'Northgate' ) ), $t::shingles( $make( 'Southport' ) ) ) < 1.0, 'identical' );
				$a = 'We rewire older homes room by room so the family can stay in the house while the work goes on and nothing is left unsafe overnight. ' . $make( 'Northgate' );
				$b = 'We rewire older homes room by room so the family can stay in the house while the work goes on and nothing is left unsafe overnight. ' . $make( 'Southport' );
				truthy( $t::similarity( $t::shingles( $a ), $t::shingles( $b ) ) >= 0.5, 'not alike: ' . $t::similarity( $t::shingles( $a ), $t::shingles( $b ) ) );
				truthy( $t::similarity( $t::shingles( $a ), $t::shingles( 'A wall charger at home charges your car overnight, safely and for less than a public charger. We check your supply first.' ) ) < 0.2, 'different texts are alike' );
				same( 0.0, $t::similarity( array(), array() ), 'two empty texts' );
			}
		);
		check(
			'a phrase is found whatever its case, accents and punctuation',
			static function () use ( $t ): void {
				truthy( $t::holds( 'Emergency Electrician, Harlow-Bay!', 'emergency electrician harlow bay' ), 'not found' );
				truthy( ! $t::holds( 'Electrician for emergencies', 'emergency electrician' ), 'found in another order' );
				truthy( ! $t::holds( 'Anything', '' ), 'an empty phrase is found' );
			}
		);
		check(
			'a verification code is a plain token, also when the whole meta tag is pasted; anything else is dropped',
			static function () use ( $t ): void {
				same( 'abc123XYZ_-', $t::token( '<meta name="google-site-verification" content="abc123XYZ_-" />' ), 'a pasted tag' );
				same( 'abc12345', $t::token( '  abc12345 ' ), 'a token' );
				same( '', $t::token( 'abc' ), 'too short to be a code' );
				same( '', $t::token( '"><script>alert(1)</script>' ), 'markup' );
			}
		);
		check(
			'opening hours a person wrote become rows; what cannot be read becomes none',
			static function () use ( $t ): void {
				$rows = $t::hours( 'Monday to Friday 08:00 to 17:00' );
				same( 1, count( $rows ), 'rows' );
				same( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ), $rows[0]['days'], 'days' );
				same( array( '08:00', '17:00' ), array( $rows[0]['opens'], $rows[0]['closes'] ), 'times' );
				$all = $t::hours( 'Open 24 hours' );
				same( 7, count( $all[0]['days'] ), 'open 24 hours: every day' );
				same( array(), $t::hours( 'whenever we feel like it' ), 'unreadable' );
			}
		);
	}
);

group(
	'seo: the check of a page',
	static function (): void {
		$c = 'WPBun_AI_Builder_Seo_Check';
		check(
			'a page that is in order: every item good, the score 100',
			static function () use ( $c ): void {
				$items = $c::evaluate( page_data(), array() );
				$bad   = array_diff( statuses( $items ), array( 'good' ) );
				same( array(), $bad, 'items that are not good' );
				same( 100, $c::score( $items )['score'], 'score' );
				same( count( $c::ITEMS ), count( $items ), 'every item is reported when a focus phrase is set' );
			}
		);
		check(
			'every item has a group, a weight, a status and a sentence',
			static function () use ( $c ): void {
				foreach ( $c::evaluate( page_data( array( 'seo_title' => '', 'title_source' => 'pattern', 'description' => '', 'description_source' => 'none' ) ), array() ) as $item ) {
					truthy( isset( $c::groups()[ $item['group'] ] ) && $item['weight'] > 0 && in_array( $item['status'], array( 'good', 'improve', 'problem' ), true ) && strlen( $item['message'] ) > 15, 'item ' . $item['id'] );
					truthy( 1 !== preg_match( '/guarantee|rank(ing)? (first|higher|#1)|boost/i', $item['message'] ), $item['id'] . ' promises a ranking' );
				}
			}
		);
		check(
			'title: missing, too long (with a fix that cuts on a word), the same as another page',
			static function () use ( $c ): void {
				$s = statuses( $c::evaluate( page_data( array( 'seo_title' => 'Emergency electrician | Brightline', 'title_source' => 'pattern' ) ), array() ) );
				same( 'improve', $s['title_present'], 'no title of its own' );
				$long  = 'Emergency electrician for homes, shops, offices and landlords in Harlow Bay and beyond';
				$items = $c::evaluate( page_data( array( 'seo_title' => $long ) ), array() );
				$item  = $items[1];
				same( 'title_length', $item['id'], 'the second item' );
				same( 'problem', $item['status'], 'a title of ' . strlen( $long ) );
				truthy( is_array( $item['fix'] ) && WPBun_AI_Builder_Seo_Text::length( $item['fix']['fields']['title'] ) <= 60 && 0 === strpos( $long, $item['fix']['fields']['title'] ), 'the fix: ' . wp_json_encode( $item['fix'] ) );
				$other = array( array( 'id' => 9, 'name' => 'Call-outs', 'title' => WPBun_AI_Builder_Seo_Text::fold( 'Emergency Electrician in Harlow Bay | Brightline' ), 'description' => 'x', 'shingles' => array(), 'schema' => '', 'live' => true ) );
				$items = $c::evaluate( page_data(), $other );
				same( 'problem', statuses( $items )['title_unique'], 'the same title, in another case' );
				truthy( false !== strpos( $items[2]['message'], 'Call-outs' ) && '' !== $items[2]['ask'], 'it names the other page and has a message for the AI' );
			}
		);
		check(
			'description: none, taken from the page, too long, too short, the same as another page',
			static function () use ( $c ): void {
				same( 'problem', statuses( $c::evaluate( page_data( array( 'description' => '', 'description_source' => 'none' ) ), array() ) )['description_present'], 'none' );
				$items = $c::evaluate( page_data( array( 'description_source' => 'content' ) ), array() );
				same( 'improve', statuses( $items )['description_present'], 'from the page' );
				truthy( is_array( $items[3]['fix'] ) && isset( $items[3]['fix']['fields']['description'] ), 'a fix that uses the first paragraph' );
				same( 'improve', statuses( $c::evaluate( page_data( array( 'description' => str_repeat( 'Words and more words. ', 12 ) ) ), array() ) )['description_length'], 'too long' );
				same( 'improve', statuses( $c::evaluate( page_data( array( 'description' => 'Too short.' ) ), array() ) )['description_length'], 'too short' );
				$other = array( array( 'id' => 9, 'name' => 'Other', 'title' => 'x', 'description' => WPBun_AI_Builder_Seo_Text::fold( page_data()['description'] ), 'shingles' => array(), 'schema' => '', 'live' => true ) );
				same( 'problem', statuses( $c::evaluate( page_data(), $other ) )['description_unique'], 'the same' );
			}
		);
		check(
			'headings: none, two main headings, a skipped level, the h1 of the template counted',
			static function () use ( $c ): void {
				same( 'problem', statuses( $c::evaluate( page_data( array(), '<h2>Two</h2><p>Text</p>' ), array() ) )['h1'], 'no h1' );
				same( 'problem', statuses( $c::evaluate( page_data( array(), '<h1>One</h1><h1>Again</h1>' ), array() ) )['h1'], 'two h1' );
				same( 'good', statuses( $c::evaluate( page_data( array( 'template_h1' => 1 ), '<h2>Two</h2>' ), array() ) )['h1'], 'the template\'s h1' );
				same( 'problem', statuses( $c::evaluate( page_data( array( 'template_h1' => 1 ), '<h1>One more</h1>' ), array() ) )['h1'], 'the template\'s h1 and one in the content' );
				same( 'improve', statuses( $c::evaluate( page_data( array(), '<h1>One</h1><h4>Four</h4>' ), array() ) )['heading_order'], 'h1 to h4' );
				same( 'good', statuses( $c::evaluate( page_data( array(), '<h1>One</h1><h2>Two</h2><h3>Three</h3><h2>Two</h2>' ), array() ) )['heading_order'], 'going back up is fine' );
			}
		);
		check(
			'pictures: no description, decorative ones left alone, heavy files',
			static function () use ( $c ): void {
				same( 'problem', statuses( $c::evaluate( page_data( array(), '<h1>One</h1><img src="/a.jpg" alt="">' ), array() ) )['images_alt'], 'the only picture has no description' );
				same( 'good', statuses( $c::evaluate( page_data( array(), '<h1>One</h1><figure class="x cta-spot"><img src="/a.jpg" alt=""/></figure><img src="/b.jpg" alt="" role="presentation">' ), array() ) )['images_alt'], 'decorative pictures' );
				same( 'improve', statuses( $c::evaluate( page_data( array( 'image_files' => array( array( 'name' => 'big.jpg', 'bytes' => 600000 ) ) ) ), array() ) )['images_weight'], '600 KB' );
				same( 'problem', statuses( $c::evaluate( page_data( array( 'image_files' => array( array( 'name' => 'huge.png', 'bytes' => 2400000 ) ) ) ), array() ) )['images_weight'], '2.4 MB' );
			}
		);
		check(
			'thin and near-identical content; an area page gets its own advice and nothing is invented',
			static function () use ( $c ): void {
				same( 'problem', statuses( $c::evaluate( page_data( array(), '<h1>One</h1><p>Too few words.</p>' ), array() ) )['content_length'], 'thin' );
				$page  = page_data( array( 'schema' => 'area' ) );
				$other = array( array( 'id' => 9, 'name' => 'Southport', 'title' => 'x', 'description' => 'y', 'shingles' => $page['shingles'], 'schema' => 'area', 'live' => true ) );
				$items = $c::evaluate( $page, $other );
				foreach ( $items as $item ) {
					if ( 'content_duplicate' === $item['id'] ) {
						same( 'problem', $item['status'], 'the same words' );
						truthy( false !== strpos( $item['message'], 'area page' ) && false !== strpos( $item['ask'], 'Do not invent' ), $item['message'] . ' / ' . $item['ask'] );
					}
				}
			}
		);
		check(
			'the focus phrase is checked in the title, the main heading, the first paragraph and the address, and only when set',
			static function () use ( $c ): void {
				$s = statuses( $c::evaluate( page_data( array( 'focus' => 'smart thermostat' ) ), array() ) );
				same( array( 'improve', 'improve', 'improve', 'improve' ), array( $s['focus_title'], $s['focus_h1'], $s['focus_intro'], $s['focus_slug'] ), 'a phrase the page does not have' );
				truthy( ! isset( statuses( $c::evaluate( page_data( array( 'focus' => '' ) ), array() ) )['focus_title'] ), 'reported without a phrase' );
			}
		);
		check(
			'links: none out, a dead one, none in, a page too deep',
			static function () use ( $c ): void {
				$s = statuses( $c::evaluate( page_data( array( 'links_internal' => 0, 'links_broken' => array( '/gone/' ), 'links_in' => 0, 'depth' => 5 ) ), array() ) );
				same( array( 'problem', 'problem', 'problem', 'improve' ), array( $s['links_internal'], $s['links_broken'], $s['links_in'], $s['depth'] ), 'links' );
				same( 'good', statuses( $c::evaluate( page_data( array( 'links_in' => 0, 'is_front' => true ) ), array() ) )['links_in'], 'the home page needs no link in' );
			}
		);
		check(
			'search engines: hidden by hand (with a fix), a placeholder, the whole site discouraged, a canonical that leads nowhere',
			static function () use ( $c ): void {
				$items = $c::evaluate( page_data( array( 'noindex' => true, 'noindex_source' => 'field' ) ), array() );
				foreach ( $items as $item ) {
					if ( 'indexable' === $item['id'] ) {
						same( 'problem', $item['status'], 'hidden' );
						same( array( 'noindex' => false ), $item['fix']['fields'], 'the fix' );
					}
				}
				same( 'improve', statuses( $c::evaluate( page_data( array( 'noindex' => true, 'noindex_source' => 'placeholder' ) ), array() ) )['indexable'], 'a placeholder' );
				same( 'problem', statuses( $c::evaluate( page_data( array( 'discouraged' => true ) ), array() ) )['indexable'], 'the site' );
				same( 'problem', statuses( $c::evaluate( page_data( array( 'canonical_state' => 'missing' ) ), array() ) )['canonical'], 'missing' );
				same( 'problem', statuses( $c::evaluate( page_data( array( 'canonical_state' => 'noindex' ) ), array() ) )['canonical'], 'hidden' );
				same( 'improve', statuses( $c::evaluate( page_data( array( 'canonical_state' => 'external' ) ), array() ) )['canonical'], 'another site' );
				same( 'improve', statuses( $c::evaluate( page_data( array( 'slug' => 'services-2' ) ), array() ) )['slug'], 'an address WordPress numbered' );
				same( 'good', statuses( $c::evaluate( page_data( array( 'slug' => 'top-10' ) ), array() ) )['slug'], 'a number that belongs' );
			}
		);
		check(
			'sharing: no picture, a small one, the logo, a large one',
			static function () use ( $c ): void {
				$image = array( 'id' => 1, 'url' => '/a.jpg', 'alt' => '' );
				same( 'improve', statuses( $c::evaluate( page_data( array( 'image' => null, 'image_source' => '' ) ), array() ) )['social_image'], 'none' );
				same( 'improve', statuses( $c::evaluate( page_data( array( 'image' => $image + array( 'width' => 300, 'height' => 200 ) ) ), array() ) )['social_image'], 'small' );
				same( 'improve', statuses( $c::evaluate( page_data( array( 'image' => $image + array( 'width' => 1200, 'height' => 630 ), 'image_source' => 'logo' ) ), array() ) )['social_image'], 'the logo' );
				same( 'good', statuses( $c::evaluate( page_data( array( 'image' => $image + array( 'width' => 1200, 'height' => 630 ) ) ), array() ) )['social_image'], 'large' );
			}
		);
		check(
			'the score weighs the items: a problem costs its whole weight, something to improve half',
			static function () use ( $c ): void {
				$score = $c::score(
					array(
						array( 'weight' => 10, 'status' => 'good' ),
						array( 'weight' => 6, 'status' => 'improve' ),
						array( 'weight' => 4, 'status' => 'problem' ),
					)
				);
				same( 65, $score['score'], 'score' );
				same( array( 'good' => 1, 'improve' => 1, 'problem' => 1 ), $score['counts'], 'counts' );
				same( 7.0, (float) $score['lost'], 'the weight not earned' );
				same( 0, $c::score( array() )['score'], 'no items' );
			}
		);
	}
);

group(
	'seo: structured data',
	static function (): void {
		$c = 'WPBun_AI_Builder_Seo_Check';
		$graph = array(
			array( '@type' => 'WebSite', '@id' => 'https://example.test/#website', 'name' => 'Brightline', 'url' => 'https://example.test/' ),
			array( '@type' => 'Electrician', '@id' => 'https://example.test/#business', 'name' => 'Brightline', 'url' => 'https://example.test/', 'address' => array( '@type' => 'PostalAddress', 'streetAddress' => '1 High Street' ) ),
			array( '@type' => array( 'WebPage', 'FAQPage' ), '@id' => 'https://example.test/x/#webpage', 'name' => 'X', 'url' => 'https://example.test/x/', 'isPartOf' => array( '@id' => 'https://example.test/#website' ), 'mainEntity' => array( array( '@type' => 'Question', 'name' => 'How long?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'A day.' ) ) ) ),
			array( '@type' => 'BreadcrumbList', 'itemListElement' => array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home' ), array( '@type' => 'ListItem', 'position' => 2, 'name' => 'X' ) ) ),
			array( '@type' => 'Service', 'name' => 'Rewiring', 'provider' => array( '@id' => 'https://example.test/#business' ) ),
		);
		check(
			'a complete graph has nothing missing',
			static function () use ( $c, $graph ): void {
				same( array(), $c::validate_graph( $graph ), 'problems' );
			}
		);
		check(
			'a business without an address, a post without a date, a question without an answer, a reference to nothing: each is named',
			static function () use ( $c, $graph ): void {
				$bad = $graph;
				unset( $bad[1]['address'] );
				truthy( in_array( 'Electrician has no address.', $c::validate_graph( $bad ), true ), wp_json_encode( $c::validate_graph( $bad ) ) );
				truthy( in_array( 'BlogPosting has no datePublished.', $c::validate_graph( array( array( '@type' => 'BlogPosting', 'headline' => 'A', 'author' => array( 'name' => 'B' ), 'publisher' => array( 'name' => 'C' ) ) ) ), true ), 'a post without a date' );
				$bad = $graph;
				$bad[2]['mainEntity'][0]['acceptedAnswer']['text'] = '';
				truthy( array() !== $c::validate_graph( $bad ), 'a question without an answer' );
				$bad = $graph;
				$bad[4]['provider'] = array( '@id' => 'https://example.test/#nobody' );
				truthy( array() !== $c::validate_graph( $bad ), 'a reference to nothing' );
				$bad = $graph;
				$bad[3]['itemListElement'][1]['position'] = 5;
				truthy( array() !== $c::validate_graph( $bad ), 'a breadcrumb out of order' );
			}
		);
		check(
			'a rating or a review in the graph is always reported: this plugin never writes one',
			static function () use ( $c, $graph ): void {
				$bad                       = $graph;
				$bad[1]['aggregateRating'] = array( '@type' => 'AggregateRating', 'ratingValue' => '5.0', 'reviewCount' => 120 );
				truthy( 1 === count( preg_grep( '/rating or a review/', $c::validate_graph( $bad ) ) ), 'not reported' );
				// protocol2-seo is the door; the SEO instructions are in the protocol2-seo-* classes.
				// So are seo, seo-head and seo-check: what they print and check is in the seo-* classes (seo-schema-graph,
				// seo-schema-business, seo-check-graph and the rest).
				$files = array( 'seo', 'seo-head', 'seo-blocks', 'seo-check', 'protocol2-seo' );
				foreach ( preg_grep( '/class-wpbun-ai-builder-(protocol2-seo|seo)-[a-z0-9-]+\.php$/', wpbun_plugin_class_files() ) as $part ) {
					$files[] = substr( basename( $part, '.php' ), strlen( 'class-wpbun-ai-builder-' ) );
				}
				$files = array_values( array_unique( $files ) );
				truthy( count( $files ) >= 44, 'the classes of the SEO tools and of the SEO instructions were not found' );
				truthy( in_array( 'seo-schema-graph', $files, true ) && in_array( 'seo-schema-business', $files, true ), 'the classes that make the structured data are not read' );
				// Only the business node writes a rating, and only the one the owner gave with its source (set_site_seo rating).
				foreach ( $files as $file ) {
					$code = wpbun_plugin_source( $file );
					$may  = 'seo-schema-business' === $file;
					truthy( $may || 1 !== preg_match( "/'(aggregateRating|ratingValue|reviewCount|review)'\s*=>/", $code ), $file . ' writes a rating' );
					truthy( ! $may || 1 === preg_match( "/settings\['rating'\]/", $code ), 'the rating does not come from the owner\'s setting' );
				}
				$own = array( 'value' => 5.0, 'count' => 120, 'source' => 'Google' );
				truthy( array() === preg_grep( '/rating or a review/', $c::validate_graph( $bad, $own ) ), 'the owner\'s own rating is reported' );
			}
		);
	}
);

group(
	'seo: fields, settings, rules for the AI',
	static function (): void {
		check(
			'fields are cleaned: tags go, an address must be one, a switch is a switch, an unknown field is refused',
			static function (): void {
				$clean = WPBun_AI_Builder_Seo::check_fields( array( 'title' => " <b>Rewiring</b>\n in Harlow Bay ", 'noindex' => true, 'social_image' => 12, 'canonical' => 'https://example.test/x/' ) );
				truthy( ! is_wp_error( $clean ), 'refused' );
				same( 'Rewiring in Harlow Bay', $clean['title'], 'title' );
				same( true, $clean['noindex'], 'noindex' );
				same( 12, $clean['social_image'], 'image' );
				foreach ( array( array( 'colour' => 'red' ), array( 'canonical' => 'not an address' ), array( 'canonical' => 'javascript:alert(1)' ), array( 'noindex' => 'yes' ), array( 'schema' => 'recipe' ), array(), 'title' ) as $bad ) {
					$answer = WPBun_AI_Builder_Seo::check_fields( $bad );
					truthy( is_wp_error( $answer ) && strlen( $answer->get_error_message() ) > 15, 'accepted: ' . wp_json_encode( $bad ) );
				}
			}
		);
		check(
			'every field is post meta with a key of its own that starts with _wpbun_seo_',
			static function (): void {
				$keys = array_column( WPBun_AI_Builder_Seo::FIELDS, 0 );
				same( count( $keys ), count( array_unique( $keys ) ), 'keys' );
				foreach ( $keys as $key ) {
					truthy( 0 === strpos( $key, '_wpbun_seo_' ), $key );
				}
				same( array( 'title', 'description', 'canonical', 'noindex', 'nofollow', 'social_title', 'social_description', 'social_image', 'focus', 'schema' ), array_keys( WPBun_AI_Builder_Seo::FIELDS ), 'the fields' );
			}
		);
		check(
			'settings are cleaned over what is stored: a pattern needs %title%, a separator is one of the list, a code is a token, hours must be readable',
			static function (): void {
				$base  = WPBun_AI_Builder_Seo::settings();
				$clean = WPBun_AI_Builder_Seo::clean_settings( array( 'separator' => '-', 'verify' => array( 'google' => '<meta name="google-site-verification" content="tok_12345" />' ), 'business' => array( 'phone' => ' 555-0142 ', 'profiles' => array( 'https://www.facebook.com/brightline' ) ) ), $base );
				truthy( ! is_wp_error( $clean ), 'refused' );
				same( '-', $clean['separator'], 'separator' );
				same( 'tok_12345', $clean['verify']['google'], 'code' );
				same( '555-0142', $clean['business']['phone'], 'phone' );
				same( array( 'https://www.facebook.com/brightline' ), $clean['business']['profiles'], 'profiles' );
				same( $base['title_pattern'], $clean['title_pattern'], 'what was not sent stays' );
				truthy( ! is_wp_error( WPBun_AI_Builder_Seo::clean_settings( array( 'title_pattern' => '%title% %sep% %site% Harlow Bay' ), $base ) ), 'a pattern with every word is refused' );
				foreach ( array( array( 'title_pattern' => 'Brightline' ), array( 'title_pattern' => '%title% %city%' ), array( 'title_pattern' => '%title% 100%' ), array( 'separator' => '<script>' ), array( 'business' => array( 'hours' => 'whenever' ) ), array( 'business' => array( 'profiles' => array( 'javascript:alert(1)' ) ) ), array( 'colour' => 'red' ) ) as $bad ) {
					$answer = WPBun_AI_Builder_Seo::clean_settings( $bad, $base );
					truthy( is_wp_error( $answer ) && strlen( $answer->get_error_message() ) > 15, 'accepted: ' . wp_json_encode( $bad ) );
				}
			}
		);
		check(
			'another SEO plugin is recognised by its constant, and a filter can say otherwise',
			static function (): void {
				same( '', WPBun_AI_Builder_Seo::other_plugin(), 'none active' );
				truthy( WPBun_AI_Builder_Seo::active(), 'not active without another plugin' );
				// WPBun_AI_Builder_Seo is the door; the looking is done by WPBun_AI_Builder_Seo_Other_Plugin.
				$code = wpbun_plugin_source( 'seo-other-plugin' );
				foreach ( array( 'WPSEO_VERSION', 'RANK_MATH_VERSION', 'AIOSEO_VERSION', 'SEOPRESS_VERSION', 'THE_SEO_FRAMEWORK_VERSION', 'wpbun_ai_builder_seo_other_plugin' ) as $name ) {
					truthy( false !== strpos( $code, $name ), $name . ' is not looked for' );
				}
			}
		);
		check(
			'the instructions: four, each with its fields, and the sources hold no call to another host',
			static function (): void {
				same( array( 'read_seo', 'set_seo', 'set_site_seo', 'set_redirect', 'create_seo_page' ), array_keys( WPBun_AI_Builder_Protocol2_Seo::FIELDS ), 'instructions' );
				same( array_keys( WPBun_AI_Builder_Protocol2_Seo::FIELDS ), array_keys( WPBun_AI_Builder_Protocol2_Seo::INSTRUCTIONS ), 'the table has one entry per instruction, no other' );
				$sources = preg_grep( '/class-wpbun-ai-builder-(seo|seo-[a-z0-9-]+|protocol2-seo|protocol2-seo-[a-z0-9-]+)\.php$/', wpbun_plugin_class_files() );
				truthy( count( preg_grep( '/protocol2-seo/', $sources ) ) >= 8, 'the classes of the SEO instructions were not found' );
				foreach ( $sources as $file ) {
					$code = (string) file_get_contents( $file );
					truthy( 1 !== preg_match( '/wp_remote_|curl_|file_get_contents\(\s*[\'"]https?:|fsockopen/', $code ), basename( $file ) . ' calls out' );
					foreach ( explode( "\n", $code ) as $n => $line ) {
						truthy( strlen( $line ) < 2000, basename( $file ) . ' line ' . ( $n + 1 ) . ' is too long' );
					}
				}
				foreach ( array( 'edit-seo.js', 'edit-seo.css', 'editor-seo-panel.js' ) as $asset ) {
					$code = (string) file_get_contents( wpbun_plugin_asset( $asset ) );
					truthy( 1 !== preg_match( '#https?://(?!www\.facebook\.com/yourbusiness|www\.w3\.org/2000/svg)[a-z]#', $code ), $asset . ' names another host' );
					truthy( 1 !== preg_match( '/gradient\(|text-shadow|[\x{1F300}-\x{1FAFF}]/u', $code ), $asset . ' has a gradient, a glow or an emoji' );
				}
			}
		);
	}
);

group(
	'seo: the table of contents',
	static function (): void {
		$h2 = static function ( string $text, string $id = '' ): string {
			return '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading"' . ( '' === $id ? '' : ' id="' . $id . '"' ) . '>' . $text . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n";
		};
		$toc = '<!-- wp:group -->' . "\n" . '<div class="wp-block-group">' . $h2( 'On this page' ) . '<!-- wp:list {"className":"wpbun-toc-auto"} -->' . "\n" . '<ul class="wp-block-list wpbun-toc-auto"><!-- wp:list-item -->' . "\n" . '<li>x</li>' . "\n" . '<!-- /wp:list-item --></ul>' . "\n" . '<!-- /wp:list --></div>' . "\n" . '<!-- /wp:group -->' . "\n";
		check(
			'the headings of the page are listed in order, each with an anchor; the same words twice get two anchors; an anchor a heading has is kept',
			static function () use ( $h2, $toc ): void {
				$found = WPBun_AI_Builder_Seo_Blocks::headings_of( $toc . $h2( 'What it costs' ) . $h2( 'How long it takes', 'time' ) . $h2( 'What it costs' ) . $h2( '24 hour call-out' ) );
				same( array( 'What it costs', 'How long it takes', 'What it costs', '24 hour call-out' ), array_column( $found, 'text' ), 'texts' );
				same( array( 'what-it-costs', 'time', 'what-it-costs-2', 'part-24-hour-call-out' ), array_column( $found, 'id' ), 'ids' );
			}
		);
		check(
			'a page without a table of contents is left alone',
			static function () use ( $h2 ): void {
				same( array(), WPBun_AI_Builder_Seo_Blocks::headings_of( $h2( 'What it costs' ) ), 'headings' );
			}
		);
	}
);

// Round 10 (docs/wordpress-builder/round-10-from-website.md): the pages of the site as link groups, for the footer,
// the Sitemap page and llms.txt. The WordPress in memory keeps a page's whole path as its post_name.
function sitemap_pages( int $towns = 2 ): void {
	$pages = array( 'home' => 'Home', 'services' => 'Services', 'services/interior-painting' => 'Interior painting', 'services/exterior-painting' => 'Exterior painting', 'service-areas' => 'Service areas', 'service-areas/bergen-county' => 'Bergen County', 'service-areas/essex-county' => 'Essex County', 'about' => 'About', 'contact' => 'Contact', 'sitemap' => 'Sitemap', 'privacy' => 'Privacy policy' );
	for ( $n = 1; $n <= $towns; $n++ ) {
		$pages[ 'service-areas/bergen-county/town-' . $n ] = 'Town ' . $n;
	}
	foreach ( $pages as $path => $title ) {
		$made = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $path ) );
		$id   = is_object( $made ) ? (int) $made->ID : (int) $made;
		if ( 'home' === $path ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		}
		if ( 'privacy' === $path ) {
			update_option( 'wp_page_for_privacy_policy', $id );
		}
		if ( 'about' === $path ) {
			update_post_meta( $id, WPBun_AI_Builder_Seo_Fields::FIELDS['description'][0], 'Who we are and how we work.' );
		}
	}
	wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Not live', 'post_name' => 'not-live' ) );
}

group(
	'round 10: the footer groups, the Sitemap page and llms.txt',
	static function (): void {
		check(
			'the footer carries the sitemap: the main pages with a Sitemap link, the services, the areas with their towns while they are few',
			static function (): void {
				sitemap_pages( 2 );
				$groups = WPBun_AI_Builder_Site_Map::groups( true );
				same( array( 'Pages', 'Services', 'Service areas' ), array_column( $groups, 'title' ) );
				// No home page and no privacy page (the legal line has it); the Sitemap link stands last.
				same( array( 'Services', 'Service areas', 'About', 'Contact', 'Sitemap' ), array_column( $groups[0]['links'], 'label' ) );
				same( array( '/services/interior-painting/', '/services/exterior-painting/' ), array_column( $groups[1]['links'], 'href' ) );
				same( array( 'Bergen County', 'Essex County' ), array_column( $groups[2]['links'], 'label' ) );
				same( array( 'Town 1', 'Town 2' ), array_column( $groups[2]['links'][0]['children'], 'label' ) );
				// Every town is there: no link to "all" of them.
				truthy( false === strpos( (string) json_encode( $groups ), 'Not live' ), 'a page that is not live is in the footer' );
			}
		);
		check(
			'with many towns the footer lists the regions only; the Sitemap page lists every page, the towns under their region',
			static function (): void {
				sitemap_pages( 20 );
				$footer = WPBun_AI_Builder_Site_Map::groups( true );
				truthy( ! isset( $footer[2]['links'][0]['children'] ), 'the footer lists twenty towns' );
				// What the footer left out is one link away: the group ends with a link to its own page.
				same( array( 'Bergen County', 'Essex County', 'All service areas' ), array_column( $footer[2]['links'], 'label' ) );
				same( '/service-areas/', $footer[2]['links'][2]['href'] );
				same( array( false, true ), array( $footer[1]['areas'], $footer[2]['areas'] ) );
				truthy( false === strpos( (string) json_encode( WPBun_AI_Builder_Site_Map::groups( false ) ), 'All service areas' ), 'the Sitemap page links "All service areas"' );
				$html = WPBun_AI_Builder_Seo_Sitemap_Page::html();
				foreach ( array( '/services/interior-painting/', '/service-areas/bergen-county/town-20/', '/privacy/', '/about/' ) as $path ) {
					truthy( false !== strpos( $html, 'href="' . home_url( $path ) . '"' ), $path . ' is not on the Sitemap page' );
				}
				same( 3, substr_count( $html, '<h2>' ) );
				truthy( false !== strpos( $html, 'class="wpbun-sitemap__group is-deep"' ), 'the areas group is not marked as the deep one' );
				// A region with town pages is marked, so a design sets its towns in columns under it; a town, and a
				// region without town pages, is a plain link like any other (2026-11-24: they looked like dead headings).
				truthy( false !== strpos( $html, '<li class="has-pages"><a href="' . home_url( '/service-areas/bergen-county/' ) . '">' ), 'a region with towns is not marked' );
				truthy( false !== strpos( $html, '<li><a href="' . home_url( '/service-areas/bergen-county/town-20/' ) . '">' ) && false !== strpos( $html, '<li><a href="' . home_url( '/about/' ) . '">' ), 'a page without pages under it is marked' );
				// The list goes inside the group that carries the class, and into no other group.
				$block = '<div class="wp-block-group wpbun-sitemap-auto"><p>Every page.</p></div>';
				$drawn = WPBun_AI_Builder_Seo_Sitemap_Page::render( $block, array( 'attrs' => array( 'className' => 'wpbun-sitemap-auto' ) ) );
				truthy( 0 === strpos( $drawn, '<div class="wp-block-group wpbun-sitemap-auto"><p>Every page.</p><nav class="wpbun-sitemap"' ) && '</nav></div>' === substr( $drawn, -12 ), 'the list is not inside the group: ' . substr( $drawn, 0, 200 ) );
				same( $block, WPBun_AI_Builder_Seo_Sitemap_Page::render( $block, array( 'attrs' => array( 'className' => 'wpbun-sitemap-automatic' ) ) ) );
			}
		);
		check(
			'llms.txt: the name, a line about the site, each group of pages as a list of links with what the page is about',
			static function (): void {
				sitemap_pages( 2 );
				update_option( 'blogname', 'Northfield Painting' );
				update_option( 'blogdescription', 'House painters in North Jersey.' );
				$text  = WPBun_AI_Builder_Seo_Llms::text();
				$lines = explode( "\n", $text );
				same( '# Northfield Painting', $lines[0] );
				same( '> House painters in North Jersey.', $lines[2] );
				foreach ( array( '## Main pages', '## Services', '## Service areas', '## Service areas: Bergen County' ) as $heading ) {
					truthy( in_array( $heading, $lines, true ), $heading . ' is missing: ' . $text );
				}
				truthy( in_array( '- [About](' . home_url( '/about/' ) . '): Who we are and how we work.', $lines, true ), 'a page with a description lacks it: ' . $text );
				truthy( in_array( '- [Town 2](' . home_url( '/service-areas/bergen-county/town-2/' ) . ')', $lines, true ), 'a town is missing: ' . $text );
				truthy( false === strpos( $text, 'Not live' ) && false === strpos( $text, '<' ), 'a draft or markup is in llms.txt' );
			}
		);
		check(
			'llms.txt has a switch in the SEO settings, on unless switched off, and is not served on a site this plugin did not build',
			static function (): void {
				same( array( 'on' => true, 'full' => true, 'intro' => '', 'exclude' => array() ), WPBun_AI_Builder_Seo_Settings::defaults()['llms'] );
				same( false, WPBun_AI_Builder_Seo_Settings::clean_settings( array( 'llms' => false ) )['llms']['on'] );
				same( true, WPBun_AI_Builder_Seo_Settings::clean_settings( array( 'llms' => true ) )['llms']['on'] );
				// A site that kept the old switch (llms: false) reads as llms.txt off, the rest as before.
				same( array( 'on' => false, 'full' => true, 'intro' => '', 'exclude' => array() ), WPBun_AI_Builder_Seo_Settings::clean_settings( array( 'llms' => false ) )['llms'] );
				$set = WPBun_AI_Builder_Seo_Settings::clean_settings( array( 'llms' => array( 'full' => false, 'intro' => 'We paint houses.', 'exclude' => array( 7, 7 ) ) ) )['llms'];
				same( array( 'on' => true, 'full' => false, 'intro' => 'We paint houses.', 'exclude' => array( 7 ) ), $set );
				truthy( is_wp_error( WPBun_AI_Builder_Seo_Settings::clean_settings( array( 'llms' => array( 'exclude' => array( '7' ) ) ) ) ), 'a page id as text is taken' );
				truthy( is_wp_error( WPBun_AI_Builder_Seo_Settings::clean_settings( array( 'llms' => array( 'intro' => str_repeat( 'a', 501 ) ) ) ) ), 'a long intro is taken' );
				truthy( is_wp_error( WPBun_AI_Builder_Seo_Settings::clean_settings( array( 'llms' => array( 'off' => true ) ) ) ), 'an unknown key is taken' );
				same( false, WPBun_AI_Builder_Seo_Llms::enabled() );
				$_SERVER['REQUEST_URI'] = '/llms-full.txt';
				same( 'llms-full.txt', WPBun_AI_Builder_Seo_Llms::file() );
				$_SERVER['REQUEST_URI'] = '/llms.txt?x=1';
				same( true, WPBun_AI_Builder_Seo_Llms::asked() );
				$_SERVER['REQUEST_URI'] = '/about/llms.txt';
				same( false, WPBun_AI_Builder_Seo_Llms::asked() );
				$_SERVER['REQUEST_URI'] = '/llms.txt/';
				same( false, WPBun_AI_Builder_Seo_Llms::asked() );
			}
		);
		check(
			'llms.exclude leaves a page out of llms.txt and llms-full.txt; the intro stands under the name; llms-full.txt holds the words of each page',
			static function (): void {
				sitemap_pages( 2 );
				update_option( 'blogname', 'Northfield Painting' );
				$about = get_page_by_path( 'about', OBJECT, 'page' );
				$home  = (int) get_option( 'page_on_front' );
				wp_update_post( array( 'ID' => $home, 'post_content' => '<!-- wp:heading --><h2 class="x">Fresh paint, <em>tidy</em> crews</h2><!-- /wp:heading --><!-- wp:paragraph --><p>We paint homes &amp; offices.</p><!-- /wp:paragraph --><!-- wp:list --><ul><li>Interior</li><li>Exterior</li></ul><!-- /wp:list --><script>alert(1)</script>' ) );
				update_option( WPBun_AI_Builder_Seo_Settings::OPTION, array( 'llms' => array( 'intro' => 'Family painters since 1998.', 'exclude' => array( (int) $about->ID ) ) ) );
				$text = WPBun_AI_Builder_Seo_Llms::text();
				truthy( false === strpos( $text, '/about/' ) && false !== strpos( $text, '/contact/' ), 'the left-out page is in llms.txt: ' . $text );
				truthy( false !== strpos( $text, "\nFamily painters since 1998.\n" ), 'the intro is missing: ' . $text );
				$full = WPBun_AI_Builder_Seo_Llms_Full::text();
				truthy( false !== strpos( $full, "## Home\n\nAddress: " . home_url( '/' ) ), 'the home page has no part: ' . $full );
				truthy( false !== strpos( $full, "### Fresh paint, tidy crews\nWe paint homes & offices.\n- Interior\n- Exterior" ), 'the words are not Markdown: ' . $full );
				truthy( false === strpos( $full, 'alert' ) && false === strpos( $full, '## About' ) && false === strpos( $full, '## Sitemap' ) && false === strpos( $full, 'Not live' ), 'a script, a left-out page, the Sitemap page or a draft is in llms-full.txt' );
				update_option( WPBun_AI_Builder_Seo_Settings::OPTION, array() );
			}
		);
		check(
			'the business has a photo: the social image, else the first picture of the home page, the logo only as the last fallback',
			static function (): void {
				sitemap_pages( 1 );
				$home = (int) get_option( 'page_on_front' );
				wp_update_post( array( 'ID' => $home, 'post_content' => '<!-- wp:image {"id":31,"sizeSlug":"large"} --><figure><img src="x.jpg"/></figure><!-- /wp:image -->' ) );
				// The logo (a wordmark, already in `logo`) only when there is no photo.
				same( 'http://example.test/wp-content/uploads/31.jpg', WPBun_AI_Builder_Seo_Schema_Business::picture( 9 ) );
				update_option( WPBun_AI_Builder_Seo_Settings::OPTION, array( 'social_image' => 22 ) );
				same( 'http://example.test/wp-content/uploads/22.jpg', WPBun_AI_Builder_Seo_Schema_Business::picture( 9 ) );
				update_option( WPBun_AI_Builder_Seo_Settings::OPTION, array() );
				wp_update_post( array( 'ID' => $home, 'post_content' => '<!-- wp:paragraph --><p>No picture.</p><!-- /wp:paragraph -->' ) );
				same( 'http://example.test/wp-content/uploads/9.jpg', WPBun_AI_Builder_Seo_Schema_Business::picture( 9 ) );
				same( '', WPBun_AI_Builder_Seo_Schema_Business::picture( 0 ) );
				update_option( WPBun_AI_Builder_Seo_Settings::OPTION, array() );
			}
		);
		check(
			'the sitemap lists each page\'s pictures: the featured image and the pictures of its blocks, once each, only through this plugin\'s renderer',
			static function (): void {
				sitemap_pages( 1 );
				$home = (int) get_option( 'page_on_front' );
				wp_update_post( array( 'ID' => $home, 'post_content' => '<!-- wp:image {"id":31} --><figure></figure><!-- /wp:image --><!-- wp:cover {"url":"c.jpg","id":32,"dimRatio":50} --><div></div><!-- /wp:cover --><!-- wp:image {"id":31} --><figure></figure><!-- /wp:image -->' ) );
				update_post_meta( $home, '_thumbnail_id', 30 );
				$post = get_post( $home );
				same( array( 'http://example.test/wp-content/uploads/30.jpg', 'http://example.test/wp-content/uploads/31.jpg', 'http://example.test/wp-content/uploads/32.jpg' ), WPBun_AI_Builder_Seo_Sitemap_Images::of( $post ) );
				WPBun_AI_Builder_Seo_Sitemap_Images::reset();
				truthy( ! isset( WPBun_AI_Builder_Seo_Sitemap::entry( array( 'loc' => 'x', 'lastmod' => '2026-01-01T00:00:00+00:00' ), $post )['images'] ), 'images go to WordPress\'s own renderer' );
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
