<?php
/**
 * A website that reads as the owner's own business (round 6, docs/wordpress-builder/round-6-ai-build.md), as far as
 * it is plain PHP: the build without AI (the design's text made neutral, the owner's facts and services), WPBun's
 * answer of the copy step (checked, kept, served as pages), the request that goes out, the wizard's AI choice, and
 * the check over a built site: every fact the owner gave is on a page, no sample fact is. A WordPress that lives in
 * memory (lib/fake-wordpress.php); no network, no model.
 *
 *   php tests/own-content.php
 *
 * tests/run.php runs this file as one of its groups. The browser half is tests/browser/ai-build.mjs.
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
wpbun_plugin_require_present( array( 'colour', 'brand-palette', 'blocks', 'content', 'pattern', 'design', 'designs', 'design-sources', 'plugin', 'signature', 'wpbun-client', 'ai-transport', 'free-site', 'own-key', 'admin-brief', 'content-provider', 'sample-content-provider', 'own-content', 'ai-copy', 'scratch', 'scratch-content-provider', 'wpbun-content-provider', 'admin-plan', 'menu', 'look', 'instructions' ) );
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

/** The plumber of the owner's report. */
function plumber( array $over = array() ): array {
	return array_replace_recursive(
		array(
			'name'        => 'Brightline Plumbing',
			'business'    => array( 'mode' => 'type', 'type' => 'Plumber', 'label' => 'Plumber' ),
			'description' => 'Brightline Plumbing has fixed leaks and boilers in Cedar Falls since 2012. We do leak repairs, boiler servicing and bathroom fitting.',
			'language'    => 'en',
			'design'      => 'local-service-volt',
			'contact'     => array( 'phone' => '(319) 555-0187', 'email' => 'hello@brightline-plumbing.test', 'street' => '48 Mill Road', 'city' => 'Cedar Falls', 'postcode' => '50613', 'country' => 'US', 'hours' => 'Mon to Fri 7 to 6, Sat 8 to 12', 'area' => 'Cedar Falls, Waterloo, Hudson', 'social' => array() ),
			'services'    => array(),
			'pages_off'   => array(),
		),
		$over
	);
}

/** Everything a provider builds: site facts, pages, menu. */
function built( WPBun_AI_Builder_Content_Provider $provider, array $brief ): array {
	$design = WPBun_AI_Builder_Designs::get( 'local-service-volt' );

	return array(
		'site'  => $provider->site( $design, $brief ),
		'pages' => $provider->pages( $design, $brief ),
		'menu'  => $provider->menu( $design, $brief ),
	);
}

/** Every text of a build (not addresses, pictures or icons), as one lower-case string. */
function texts( $value, string $key = '' ): string {
	if ( is_array( $value ) ) {
		$out = '';
		foreach ( $value as $k => $v ) {
			if ( ! in_array( (string) $k, array( 'href', 'url', 'src', 'icon', 'pattern', 'key', 'anchor', 'slug', 'exclude' ), true ) ) {
				$out .= ' ' . texts( $v, (string) $k );
			}
		}

		return $out;
	}

	return is_string( $value ) ? strtolower( $value ) : '';
}

/**
 * The check over a built site the owner asked for: every brief field he filled appears on a page (or in the
 * header and footer, which every page shows), and no sample place, year, count or trade term remains.
 *
 * @return string[] What is wrong; empty when nothing is.
 */
function brief_facts_problems( array $site, array $brief ): array {
	$all      = texts( $site );
	$problems = array();
	$contact  = $brief['contact'];
	foreach ( array( 'name' => $brief['name'], 'phone' => $contact['phone'], 'email' => $contact['email'], 'street' => $contact['street'], 'hours' => $contact['hours'] ) as $field => $value ) {
		if ( '' !== $value && false === strpos( $all, strtolower( $value ) ) ) {
			$problems[] = 'the ' . $field . ' "' . $value . '" is on no page';
		}
	}
	foreach ( preg_split( '/\s*,\s*/', $contact['area'] ) as $town ) {
		if ( '' !== $town && false === strpos( $all, strtolower( $town ) ) ) {
			$problems[] = 'the area "' . $town . '" is on no page';
		}
	}
	foreach ( WPBun_AI_Builder_Own_Content::services( $brief ) as $service ) {
		if ( false === strpos( $all, strtolower( $service ) ) ) {
			$problems[] = 'the service "' . $service . '" is on no page';
		}
	}
	if ( preg_match( '/since (\d{4})/i', $brief['description'], $year ) === 1 && false === strpos( $all, $year[1] ) ) {
		$problems[] = 'the year ' . $year[1] . ' is on no page';
	}
	foreach ( array( 'harlow bay', '2009', '30,000', '555-0142', 'service@example.com', 'brightline electric', 'electrician', 'licensed', 'insured', 'ev charger', 'wiring', 'breaker', '24/7', 'trusted by' ) as $sample ) {
		if ( false !== strpos( $all, $sample ) ) {
			$problems[] = 'the sample "' . $sample . '" is still there';
		}
	}

	return $problems;
}

/** The addresses the build makes, as links point at them. */
function routes( array $site ): array {
	$routes = array( '/#service-area' => true );
	foreach ( $site['pages'] as $page ) {
		$routes[ ! empty( $page['front_page'] ) ? '/' : '/' . $page['slug'] . '/' ] = true;
		foreach ( ! empty( $page['front_page'] ) ? $page['sections'] : array() as $section ) {
			if ( isset( $section['anchor'] ) ) {
				$routes[ '/#' . $section['anchor'] ] = true;
			}
		}
	}

	return $routes;
}

/** Links of the menu and the footer that lead to nothing built. */
function dead_links( array $site ): array {
	$routes = routes( $site );
	$dead   = array();
	foreach ( array_merge( $site['menu'], (array) ( $site['site']['facts']['links'] ?? array() ), (array) ( $site['site']['facts']['legal'] ?? array() ) ) as $link ) {
		$to = (string) ( $link['url'] ?? ( $link['href'] ?? '' ) );
		if ( '' !== $to && '/' === $to[0] && ! isset( $routes[ $to ] ) ) {
			$dead[] = $to;
		}
	}

	return $dead;
}

group(
	'a build without AI for a plumber on the electrician template',
	static function (): void {
		check(
			'every fact the owner gave is on a page, and no sample fact or electrical term is',
			static function (): void {
				$site = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				same( array(), brief_facts_problems( $site, plumber() ) );
			}
		);
		check(
			'the header button is a plain ask from the brief, never the sample electrician\'s "Schedule Now"',
			static function (): void {
				$site = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				same( 'Get in touch', $site['site']['facts']['headerCta']['label'] );
				same( '/contact/', $site['site']['facts']['headerCta']['href'] );
				same( 'Call us', $site['site']['facts']['phoneLabel'] );
				$quotes = plumber( array( 'description' => 'Brightline Plumbing fixes leaks in Cedar Falls. Ask us for a free quote.' ) );
				$site   = built( new WPBun_AI_Builder_Sample_Content_Provider(), $quotes );
				same( 'Ask for a quote', $site['site']['facts']['headerCta']['label'] );
				truthy( false === strpos( texts( $site['site'] ), 'schedule now' ), '"Schedule Now" is still in the site facts' );
				// Volt 1.0.3: the page buttons too (home banner, about page's closing call).
				truthy( false === strpos( texts( $site ), 'schedule now' ), '"Schedule Now" is still on a page' );
				$content = WPBun_AI_Builder_Own_Content::build( WPBun_AI_Builder_Designs::get( 'local-service-volt' ), $quotes, array() )['content'];
				same( 'Ask for a quote', $content['pages']['home']['banner']['primary']['label'] );
				same( 'Ask for a quote', $content['pages']['about']['cta']['button']['label'] );
				same( 'Get in touch', WPBun_AI_Builder_Own_Content::build( WPBun_AI_Builder_Designs::get( 'local-service-volt' ), plumber(), array() )['content']['pages']['about']['cta']['button']['label'] );
			}
		);
		check(
			'guard: no text of a design\'s sample content reaches a page of a build without AI unchanged, unless neutral.json rewrites it or keeps it with a reason',
			static function (): void {
				// Round 8 follow-up: the guard was for button labels only (maps with a label and a link), so the contact
				// page's sample heading "Request service" got through. Now every text a visitor reads is checked:
				// headings, paragraphs, list items and buttons. A sample text that is on a built page word for word must
				// be one of:
				//   - rewritten by the design's neutral.json `texts`;
				//   - kept on purpose in neutral.json `keep` (path, `*` for any part) with the reason it is neutral;
				//   - set by Own_Content itself (the header button, the phone label).
				// Not checked: the menu and footer lists (they name the pages, built from the pages), codes that are not
				// words for a reader (the language code, the names of the AI services of the "ask an AI" links), a photo's alt
				// text (it describes the design's photo, and neutral.json `photos.alts` owns it), and anything that is
				// not on a built page (left-out sections, the sample's own service texts). "Start from scratch"
				// designs build from their own plan (WPBun_AI_Builder_Scratch), not from the sample content.
				$leaves = static function ( $node, string $path, array &$out ) use ( &$leaves ): void {
					if ( is_string( $node ) ) {
						if ( '' !== trim( $node ) && 1 !== preg_match( '#^(?:/|https?:|mailto:|tel:|\#)#', $node ) ) {
							$out[ $path ] = $node;
						}

						return;
					}
					foreach ( is_array( $node ) ? $node : array() as $key => $value ) {
						if ( is_string( $key ) && ( 'alt' === $key || 'url' === $key || in_array( $key, WPBun_AI_Builder_Own_Content::NOT_TEXT, true ) ) ) {
							continue;
						}
						$leaves( $value, '' === $path ? (string) $key : $path . '.' . $key, $out );
					}
				};
				// A sample text with a variable ("Need {service}?") is on a page with the variable filled in.
				$shown_as = static function ( string $sample ): string {
					return '/^' . preg_replace( '/\\\\\{[a-z_]+\\\\\}/', '.+', preg_quote( $sample, '/' ) ) . '$/su';
				};
				$kept    = array();
				$stale   = array();
				$checked = 0;
				$texts   = 0;
				foreach ( WPBun_AI_Builder_Designs::all() as $design ) {
					if ( WPBun_AI_Builder_Scratch::is_scratch( $design ) ) {
						continue;
					}
					++$checked;
					$neutral = WPBun_AI_Builder_Own_Content::neutral( $design );
					$listed  = (array) ( $neutral['texts'] ?? array() );
					$keep    = (array) ( $neutral['keep'] ?? array() );
					$used    = array();
					foreach ( $keep as $pattern => $reason ) {
						truthy( is_string( $reason ) && strlen( $reason ) >= 15, $design->slug() . ': neutral.json keep "' . $pattern . '" has no reason' );
					}
					$allowed = static function ( string $path ) use ( $keep, &$used ): bool {
						foreach ( array_keys( $keep ) as $pattern ) {
							if ( 1 === preg_match( '/^' . str_replace( '\*', '.+', preg_quote( (string) $pattern, '/' ) ) . '$/', $path ) ) {
								$used[ $pattern ] = true;

								return true;
							}
						}

						return false;
					};
					$sample = array();
					$leaves( $design->generated( 'content' ), '', $sample );
					foreach ( array( plumber( array( 'design' => $design->slug() ) ), plumber( array( 'design' => $design->slug(), 'description' => 'We fix leaks. Ask for a free quote.', 'services' => array( 'Emergency leak repairs', 'Boiler servicing' ) ) ) ) as $brief ) {
						$provider = new WPBun_AI_Builder_Sample_Content_Provider();
						$after    = array();
						$leaves( WPBun_AI_Builder_Own_Content::build( $design, $brief, array() )['content'], '', $after );
						// Every text a visitor reads on the built site: the pages' sections and the site facts.
						$shown = array();
						$leaves( array( $provider->pages( $design, $brief ), $provider->site( $design, $brief ) ), '', $shown );
						$shown = array_values( array_unique( $shown ) );
						foreach ( $sample as $path => $text ) {
							if ( ( $after[ $path ] ?? null ) !== $text || isset( $listed[ $path ] ) || 1 === preg_match( '/^(nav|footer\.(links|legal)|site\.aiLinks\.providers)\./', $path ) || in_array( $path, array( 'site.headerCta.label', 'site.phoneLabel', 'site.language' ), true ) ) {
								continue;
							}
							$on_page = false === strpos( $text, '{' ) ? in_array( $text, $shown, true ) : array() !== preg_grep( $shown_as( $text ), $shown );
							if ( ! $on_page ) {
								continue;
							}
							++$texts;
							if ( ! $allowed( $path ) ) {
								$kept[] = $design->slug() . ' ' . $path . ' "' . $text . '"';
							}
						}
					}
					foreach ( array_keys( $keep ) as $pattern ) {
						if ( ! isset( $used[ $pattern ] ) ) {
							$stale[] = $design->slug() . ' ' . $pattern;
						}
					}
				}
				truthy( $checked > 0 && $texts > 20, 'designs checked: ' . $checked . ', sample texts found on built pages: ' . $texts );
				same( array(), array_values( array_unique( $kept ) ), 'sample texts on a built page; rewrite them in the design\'s neutral.json `texts`, or list them under `keep` with the reason they are neutral' );
				same( array(), $stale, 'neutral.json `keep` entries that match no text on a built page (remove them)' );
			}
		);
		// Volt 1.0.4, from three real wizard builds of the plumber (2026-11-21).
		check(
			'the contact page\'s heading is plain wording, never the sample\'s "Request service"',
			static function (): void {
				$site = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				$by   = array_column( $site['pages'], null, 'slug' );
				$form = array_column( $by['contact']['sections'], 'content', 'key' )['contact.form'];
				same( 'Get in touch', $form['title'] );
				same( 'Send message', $form['submitLabel'] );
				truthy( false === strpos( texts( $site ), 'request service' ) && false === strpos( texts( $site ), 'send request' ), 'the sample\'s contact wording is still on a page' );
			}
		);
		check(
			'a service\'s name reads as part of the sentence in the neutral headings; an abbreviation keeps its capitals',
			static function (): void {
				$brief = plumber( array( 'services' => array( 'Emergency leak repairs', 'Boiler servicing', 'EV charger installation', 'Boiler Servicing Plans' ) ) );
				$site  = built( new WPBun_AI_Builder_Sample_Content_Provider(), $brief );
				$by    = array_column( $site['pages'], null, 'slug' );
				$said  = static function ( string $slug ) use ( $by ): string {
					// Not texts(): that one is lower case, and the capitals are what is checked here.
					$out = array();
					array_walk_recursive(
						$by[ $slug ]['sections'],
						static function ( $value ) use ( &$out ): void {
							if ( is_string( $value ) ) {
								$out[] = $value;
							}
						}
					);

					return "\n" . implode( "\n", $out ) . "\n";
				};
				$leaks = $said( 'services/emergency-leak-repairs' );
				foreach ( array( 'When to call about emergency leak repairs', 'Need emergency leak repairs?', 'Questions about emergency leak repairs', 'Emergency leak repairs: what happens, step by step', 'We do emergency leak repairs in Cedar Falls, Waterloo and Hudson.' ) as $line ) {
					truthy( false !== strpos( $leaks, $line ), 'the leak repairs page does not say "' . $line . '"' );
				}
				foreach ( array( 'about Emergency', 'Need Emergency', 'book Emergency', 'do Emergency' ) as $wrong ) {
					truthy( false === strpos( $leaks, $wrong ), 'the leak repairs page still says "' . $wrong . '"' );
				}
				// The page's own name and the start of a sentence keep the capital.
				same( 'Emergency leak repairs', $by['services/emergency-leak-repairs']['title'] );
				truthy( false !== strpos( $leaks, "\nEmergency leak repairs for homes and businesses in" ), 'the opening sentence lost its capital' );
				truthy( false !== strpos( $said( 'services/ev-charger-installation' ), 'Need EV charger installation?' ), 'an abbreviation was lower-cased' );
				// A name written as a title stays as its owner wrote it.
				truthy( false !== strpos( $said( 'services/boiler-servicing-plans' ), 'Need Boiler Servicing Plans?' ), 'a title was half lower-cased' );
				// The rule itself, the same in the app (ContentTemplate::midSentence, tests/Unit/WordPressBuilder).
				same( 'emergency leak repairs', WPBun_AI_Builder_Content::mid_sentence( 'Emergency leak repairs' ) );
				same( 'EV charger installation', WPBun_AI_Builder_Content::mid_sentence( 'EV charger installation' ) );
				same( 'Wi-Fi setup', WPBun_AI_Builder_Content::mid_sentence( 'Wi-Fi setup' ) );
				same( 'Cedar Falls plumbing', WPBun_AI_Builder_Content::mid_sentence( 'Cedar Falls plumbing' ) );
				same( 'Need boiler servicing? Boiler servicing', WPBun_AI_Builder_Content::vars( 'Need {service_lower}? {service}', array( 'service' => 'Boiler servicing' ) ) );
				same( 'Need {other_lower}?', WPBun_AI_Builder_Content::vars( 'Need {other_lower}?', array( 'service' => 'Boiler servicing' ) ) );
			}
		);
		check(
			'the services the description names are the service pages, the services row and the Services list',
			static function (): void {
				$site  = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				$slugs = array_column( $site['pages'], 'slug' );
				foreach ( array( 'services', 'services/leak-repairs', 'services/boiler-servicing', 'services/bathroom-fitting' ) as $slug ) {
					truthy( in_array( $slug, $slugs, true ), 'no page ' . $slug . ' in ' . implode( ', ', $slugs ) );
				}
				truthy( array() === array_filter( $slugs, static function ( $slug ) {
					return false !== strpos( $slug, 'electric' ) || false !== strpos( $slug, 'charger' );
				} ), 'an electrical service page is still built' );
			}
		);
		check(
			'the services field wins over the description',
			static function (): void {
				$brief = plumber( array( 'services' => array( 'Drain cleaning', 'Water heaters' ) ) );
				$slugs = array_column( built( new WPBun_AI_Builder_Sample_Content_Provider(), $brief )['pages'], 'slug' );
				truthy( in_array( 'services/drain-cleaning', $slugs, true ) && in_array( 'services/water-heaters', $slugs, true ) && ! in_array( 'services/leak-repairs', $slugs, true ), implode( ', ', $slugs ) );
			}
		);
		check(
			'no services named: no service pages and no Services link, and still no sample text',
			static function (): void {
				$brief = plumber( array( 'description' => 'A plumber for homes.' ) );
				$site  = built( new WPBun_AI_Builder_Sample_Content_Provider(), $brief );
				truthy( array() === array_filter( array_column( $site['pages'], 'slug' ), static function ( $slug ) {
					return 0 === strpos( $slug, 'services' );
				} ), 'a services page is built' );
				same( array(), dead_links( $site ), 'links that lead nowhere' );
				truthy( false === strpos( texts( $site ), 'electric' ), 'electrical words remain' );
			}
		);
		check(
			'the menu and the footer lead only to pages and sections that are built',
			static function (): void {
				same( array(), dead_links( built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() ) ) );
			}
		);
		// Round 8 (owner request: the menu comes from the pages). Volt's design.json says `menu.from: pages`.
		check(
			'the menu is the built pages: Home, Services with the service pages as its dropdown, Areas we cover, About, Contact',
			static function (): void {
				$site   = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				$routes = routes( $site );
				$slugs  = array_column( $site['pages'], 'slug' );
				same( array( '/', '/services/', '/areas/', '/about/', '/contact/' ), array_column( $site['menu'], 'url' ) );
				same( array( 'Areas we cover' ), array_values( array_intersect( array_column( $site['menu'], 'label' ), array( 'Areas we cover' ) ) ) );
				$services = array_values(
					array_filter(
						$slugs,
						static function ( $slug ) {
							return 0 === strpos( $slug, 'services/' );
						}
					)
				);
				same(
					array_map(
						static function ( $slug ) {
							return '/' . $slug . '/';
						},
						$services
					),
					array_column( $site['menu'][1]['children'], 'url' )
				);
				// Every built page is in the menu once (the privacy and terms pages are the footer's own row; so is the
				// Sitemap page, which every build of a design with a Sitemap section gets since 2026-11-24).
				truthy( in_array( 'sitemap', $slugs, true ), 'a Volt build has no Sitemap page' );
				$linked = array();
				foreach ( $site['menu'] as $item ) {
					$linked[] = $item['url'];
					foreach ( $item['children'] ?? array() as $child ) {
						$linked[] = $child['url'];
					}
				}
				foreach ( $slugs as $slug ) {
					if ( ! in_array( $slug, array( 'privacy', 'terms', 'home', 'sitemap' ), true ) ) {
						truthy( in_array( '/' . $slug . '/', $linked, true ), '/' . $slug . '/ is built but not in the menu' );
					}
				}
				truthy( ! in_array( '/sitemap/', $linked, true ), 'the Sitemap page is in the menu' );
				// Every link resolves to a built page; none is an anchor.
				foreach ( $linked as $url ) {
					truthy( isset( $routes[ $url ] ) && false === strpos( $url, '#' ), $url . ' is not a built page' );
				}
				// The footer's links are the menu's top level, without Home.
				same( array( '/services/', '/areas/', '/about/', '/contact/' ), array_column( $site['site']['facts']['links'], 'href' ) );
			}
		);
		check(
			'one town is not a list of areas: no Areas we cover page and no link to it',
			static function (): void {
				$site = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber( array( 'contact' => array( 'area' => 'Cedar Falls' ) ) ) );
				truthy( ! in_array( 'areas', array_column( $site['pages'], 'slug' ), true ), 'the areas page is built for one town' );
				same( array( '/', '/services/', '/about/', '/contact/' ), array_column( $site['menu'], 'url' ) );
				same( array(), dead_links( $site ) );
			}
		);
		check(
			'the areas page names the owner\'s towns and no sample place',
			static function (): void {
				$site = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				$by   = array_column( $site['pages'], null, 'slug' );
				$text = texts( $by['areas'] );
				truthy( false !== strpos( $text, 'cedar falls' ) && false === strpos( $text, 'harlow' ) && false === strpos( $text, 'electric' ), 'areas page text: ' . $text );
				same( array( 'service-area' ), array_values( array_intersect( array_column( $by['areas']['sections'], 'pattern' ), array( 'service-area' ) ) ) );
			}
		);
		check(
			'the protocol check takes dropdowns three levels deep and follow_pages, and refuses a fourth level',
			static function (): void {
				$menu = static function ( array $items, $follow = true ): array {
					return WPBun_AI_Builder_Instructions::validate(
						array(
							'protocol'     => 1,
							'id'           => 'menu-test-1',
							'instructions' => array(
								array(
									'do'           => 'set_menu',
									'items'        => $items,
									'follow_pages' => $follow,
								),
							),
						),
						array()
					);
				};
				$ok = $menu( array( array( 'label' => 'Services', 'url' => '/services/', 'children' => array( array( 'label' => 'Leaks', 'url' => '/services/leaks/' ) ) ) ) );
				truthy( $ok['ok'], json_encode( $ok['errors'] ) );
				same( true, $ok['instructions'][0]['follow_pages'] );
				same( '/services/leaks/', $ok['instructions'][0]['items'][0]['children'][0]['url'] );
				// Three levels in all: a dropdown in a dropdown is taken, one more level is not.
				$deep = $menu( array( array( 'label' => 'A', 'url' => '/a/', 'children' => array( array( 'label' => 'B', 'url' => '/b/', 'children' => array( array( 'label' => 'C', 'url' => '/c/' ) ) ) ) ) ) );
				truthy( $deep['ok'], json_encode( $deep['errors'] ) );
				same( '/c/', $deep['instructions'][0]['items'][0]['children'][0]['children'][0]['url'] );
				$four = $menu( array( array( 'label' => 'A', 'url' => '/a/', 'children' => array( array( 'label' => 'B', 'url' => '/b/', 'children' => array( array( 'label' => 'C', 'url' => '/c/', 'children' => array( array( 'label' => 'D', 'url' => '/d/' ) ) ) ) ) ) ) ) );
				truthy( ! $four['ok'], 'a fourth level is accepted' );
				truthy( ! $menu( array( array( 'label' => 'A', 'url' => '/a/' ) ), 'yes' )['ok'], 'follow_pages "yes" is accepted' );
			}
		);
		check(
			'areas served fill the footer facts, the contact answer and the service pages',
			static function (): void {
				$site = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				same( array( 'Cedar Falls', 'Waterloo', 'Hudson' ), $site['site']['facts']['serviceArea'] );
				same( 'Mon to Fri 7 to 6, Sat 8 to 12', $site['site']['facts']['hours'] );
				$by = array_column( $site['pages'], null, 'slug' );
				truthy( false !== strpos( texts( $by['contact'] ), 'cedar falls, waterloo and hudson' ), 'the contact page does not name the areas' );
				truthy( false !== strpos( texts( $by['services/leak-repairs'] ), 'cedar falls' ), 'the service page does not name the area' );
			}
		);
		check(
			'an electrician keeps the template\'s six services when he only mentions some; the Services field still wins',
			static function (): void {
				$brief = plumber( array( 'name' => 'Spark & Co', 'business' => array( 'type' => 'Electrician', 'label' => 'Electrician' ), 'description' => 'Electricians in Cedar Falls. Rewiring, lighting and EV chargers.' ) );
				$slugs = array_column( built( new WPBun_AI_Builder_Sample_Content_Provider(), $brief )['pages'], 'slug' );
				truthy( count( array_filter( $slugs, static function ( $slug ) {
					return 0 === strpos( $slug, 'services/' );
				} ) ) === 6, 'the six sample services are not all built: ' . implode( ', ', $slugs ) );
				// The Services field still wins on the same trade.
				$brief['services'] = array( 'Rewiring', 'EV chargers' );
				$slugs             = array_column( built( new WPBun_AI_Builder_Sample_Content_Provider(), $brief )['pages'], 'slug' );
				truthy( in_array( 'services/rewiring', $slugs, true ) && 2 === count( array_filter( $slugs, static function ( $slug ) {
					return 0 === strpos( $slug, 'services/' );
				} ) ), 'the Services field is not used: ' . implode( ', ', $slugs ) );
			}
		);
		check(
			'trade photos are swapped for the neutral ones, each with its own alt text',
			static function (): void {
				$json = json_encode( built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() )['pages'] );
				foreach ( array( 'service-ev-charger', 'service-troubleshooting', 'team-cable' ) as $photo ) {
					truthy( false === strpos( $json, $photo ), $photo . ' is still used' );
				}
			}
		);
		check(
			'services found in a description: a list after "we do", or a list on its own; never a sentence',
			static function (): void {
				same( array( 'Leak repairs', 'Boiler servicing', 'Bathroom fitting' ), WPBun_AI_Builder_Own_Content::services( array( 'description' => 'Plumbers since 2012. We do leak repairs, boiler servicing and bathroom fitting.' ) ) );
				same( array(), WPBun_AI_Builder_Own_Content::services_in( 'We are a friendly team and we love our town.' ) );
			}
		);
	}
);

group(
	'the copy step: what goes out, what comes back, what is built',
	static function (): void {
		check(
			'the request holds the brief and the facts, not a page',
			static function (): void {
				$payload = WPBun_AI_Builder_Ai_Copy::payload( plumber() );
				same( 1, $payload['v'] );
				same( 'build', $payload['mode'] );
				same( array( 'Leak repairs', 'Boiler servicing', 'Bathroom fitting' ), $payload['brief']['services'] );
				same( 'Cedar Falls, Waterloo, Hudson', $payload['brief']['contact']['area'] );
				truthy( strlen( (string) json_encode( $payload ) ) < 2000, 'the request is ' . strlen( (string) json_encode( $payload ) ) . ' bytes' );
			}
		);
		check(
			'a connected site sends one signed request to the copy route and keeps the answer for this brief',
			static function (): void {
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'endpoint' => 'http://127.0.0.1:9511', 'site_id' => 'site-0001', 'site_key' => str_repeat( 'k', 40 ) ) );
				truthy( WPBun_AI_Builder_Ai_Copy::available(), 'a local http connection is not usable' );
				$answer                = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				$GLOBALS['fake_reply'] = array(
					'response' => array( 'code' => 200 ),
					'body'     => json_encode(
						array(
							'v'      => 1,
							'status' => 'done',
							'design' => 'local-service-volt',
							'site'   => array( 'tagline' => 'Plumbing repairs in Cedar Falls.' ),
							'pages'  => array_merge( $answer['pages'], array( array( 'slug' => '../etc', 'title' => 'x', 'sections' => $answer['pages'][0]['sections'] ), array( 'slug' => 'odd', 'title' => 'Odd', 'sections' => array( array( 'pattern' => 'no-such/pattern', 'key' => 'x', 'content' => array() ) ) ) ) ),
							'menu'   => array_merge( $answer['menu'], array( array( 'label' => 'Bad', 'url' => 'javascript:alert(1)' ), array( 'label' => 'Gone', 'url' => '/nowhere/' ) ) ),
							'seo'    => array( 'home' => array( 'description' => 'Plumbing repairs in Cedar Falls, Waterloo and Hudson.' ), 'nowhere' => array( 'description' => 'x' ) ),
							'usage'  => array( 'model' => 'claude-haiku-5-5', 'calls' => 1, 'cost_usd' => 0.006 ),
						)
					),
				);
				$brief = plumber( array( 'copy' => 'ai' ) );
				$kept  = WPBun_AI_Builder_Ai_Copy::fetch( $brief );
				truthy( is_array( $kept ), 'nothing kept: ' . ( is_wp_error( $kept ) ? $kept->get_error_code() : '' ) );
				same( 1, count( $GLOBALS['fake_posted'] ) );
				same( 'http://127.0.0.1:9511/api/wordpress-builder/v1/copy', $GLOBALS['fake_posted'][0]['url'] );
				$headers = $GLOBALS['fake_posted'][0]['args']['headers'];
				$body    = $GLOBALS['fake_posted'][0]['args']['body'];
				same( WPBun_AI_Builder_Wpbun_Client::sign( str_repeat( 'k', 40 ), 'site-0001', (int) $headers['X-WPBun-Timestamp'], $body, WPBun_AI_Builder_Wpbun_Client::COPY_CONTEXT ), $headers['X-WPBun-Signature'] );
				truthy( $headers['X-WPBun-Signature'] !== WPBun_AI_Builder_Wpbun_Client::sign( str_repeat( 'k', 40 ), 'site-0001', (int) $headers['X-WPBun-Timestamp'], $body ), 'signed for the edit route' );
				$slugs = array_column( $kept['pages'], 'slug' );
				truthy( ! in_array( '../etc', $slugs, true ) && ! in_array( 'odd', $slugs, true ), 'a bad page was kept' );
				same( array( 'home' ), array_keys( $kept['seo'] ) );
				truthy( null !== WPBun_AI_Builder_Ai_Copy::stored( $brief ), 'the answer is not found again' );
				truthy( null === WPBun_AI_Builder_Ai_Copy::stored( plumber( array( 'copy' => 'ai', 'name' => 'Other Plumbing' ) ) ), 'another brief reuses the answer' );

				// Built from WPBun's words: the provider is WPBun's, the owner's facts stay his, links lead somewhere.
				WPBun_AI_Builder_Admin_Brief::store( $brief );
				$provider = WPBun_AI_Builder_Admin_Plan::provider( $brief );
				same( 'wpbun', $provider->id() );
				$site = built( $provider, $brief );
				same( 'Plumbing repairs in Cedar Falls.', $site['site']['tagline'] );
				same( '(319) 555-0187', $site['site']['facts']['phone'] );
				same( array(), dead_links( $site ), 'links that lead nowhere' );
				truthy( ! in_array( 'Bad', array_column( $site['menu'], 'label' ), true ) && ! in_array( 'Gone', array_column( $site['menu'], 'label' ), true ), 'a bad menu link was kept' );
				same( array(), brief_facts_problems( $site, $brief ) );
			}
		);
		check(
			'the header button and the phone label WPBun wrote reach the header; no other fact of the answer does',
			static function (): void {
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'endpoint' => 'http://127.0.0.1:9511', 'site_id' => 'site-0001', 'site_key' => str_repeat( 'k', 40 ) ) );
				$answer                = built( new WPBun_AI_Builder_Sample_Content_Provider(), plumber() );
				$GLOBALS['fake_reply'] = array(
					'response' => array( 'code' => 200 ),
					'body'     => json_encode(
						array(
							'v'      => 1,
							'status' => 'done',
							'design' => 'local-service-volt',
							'site'   => array(
								'tagline' => 'Plumbing repairs in Cedar Falls.',
								'facts'   => array(
									'phoneLabel' => 'Call the plumber',
									'headerCta'  => array( 'label' => 'Book a plumber', 'href' => 'javascript:alert(1)' ),
									'phone'      => '555-0000',
								),
							),
							'pages'  => $answer['pages'],
							'menu'   => $answer['menu'],
						)
					),
				);
				$brief = plumber( array( 'copy' => 'ai' ) );
				$kept  = WPBun_AI_Builder_Ai_Copy::fetch( $brief );
				truthy( is_array( $kept ), 'nothing kept' );
				same( array( 'phoneLabel' => 'Call the plumber', 'headerCta' => 'Book a plumber' ), $kept['labels'] );
				WPBun_AI_Builder_Admin_Brief::store( $brief );
				$site = built( WPBun_AI_Builder_Admin_Plan::provider( $brief ), $brief );
				same( array( 'label' => 'Book a plumber', 'href' => '/contact/' ), $site['site']['facts']['headerCta'] );
				same( 'Call the plumber', $site['site']['facts']['phoneLabel'] );
				same( '(319) 555-0187', $site['site']['facts']['phone'], 'a fact of the answer was taken' );
				same( 'Plumbing repairs in Cedar Falls.', $site['site']['tagline'] );

				// An answer without them: the plain labels of a build without AI, never the sample's.
				same( array(), WPBun_AI_Builder_Ai_Copy::labels( array( 'site' => array( 'tagline' => 'x' ) ) ) );
				$plain = new WPBun_AI_Builder_Wpbun_Content_Provider( array( 'pages' => $answer['pages'], 'menu' => $answer['menu'], 'tagline' => '' ) );
				same( 'Get in touch', $plain->site( WPBun_AI_Builder_Designs::get( 'local-service-volt' ), plumber() )['facts']['headerCta']['label'] );
			}
		);
		check(
			'the plan starts with the copy step until WPBun has answered, then the build steps',
			static function (): void {
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'endpoint' => 'https://app.wpbun.com', 'site_id' => 'site-0001', 'site_key' => str_repeat( 'k', 40 ) ) );
				$brief = plumber( array( 'copy' => 'ai' ) );
				truthy( WPBun_AI_Builder_Admin_Plan::needs_copy( $brief ), 'no copy step' );
				$steps = WPBun_AI_Builder_Admin_Plan::steps( $brief );
				same( array( 'copy' ), array_column( $steps, 'id' ) );
				truthy( 1 === preg_match( WPBun_AI_Builder_Admin_Plan::STEP, 'copy' ), 'the step name is refused' );
				truthy( ! WPBun_AI_Builder_Admin_Plan::needs_copy( plumber() ), 'a build with the sample text waits for WPBun' );
			}
		);
		check(
			'each way the copy request fails has its own sentence, and each offers the sample text',
			static function (): void {
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'endpoint' => 'https://app.wpbun.com', 'site_id' => 'site-0001', 'site_key' => str_repeat( 'k', 40 ) ) );
				$cases = array(
					array( 401, array( 'code' => 'not_connected' ), 'wpbun_not_connected' ),
					array( 402, array( 'code' => 'out_of_credits' ), 'wpbun_no_credits' ),
					array( 402, array( 'code' => 'over_cap', 'message' => 'Over the limit for one build.' ), 'wpbun_over_cap' ),
					array( 503, array( 'code' => 'disabled' ), 'wpbun_disabled' ),
					array( 502, array( 'code' => 'failed' ), 'wpbun_failed' ),
				);
				$said = array();
				foreach ( $cases as $case ) {
					$GLOBALS['fake_reply'] = array(
						'response' => array( 'code' => $case[0] ),
						'body'     => json_encode( $case[1] + array( 'status' => 'failed' ) ),
					);
					$error = WPBun_AI_Builder_Ai_Copy::fetch( plumber( array( 'copy' => 'ai' ) ) );
					truthy( is_wp_error( $error ), $case[0] . ' was taken as an answer' );
					same( $case[2], $error->get_error_code() );
					$message = WPBun_AI_Builder_Ai_Copy::message( $error );
					truthy( false !== stripos( $message, 'sample text' ) || 'wpbun_over_cap' === $case[2], 'no way on: ' . $message );
					$said[] = $message;
				}
				same( count( $said ), count( array_unique( $said ) ), 'two failures say the same' );
				$GLOBALS['fake_reply'] = array(
					'response' => array( 'code' => 402 ),
					'body'     => json_encode( array( 'status' => 'failed', 'code' => 'over_cap', 'message' => 'Over the limit for one build.' ) ),
				);
				same( 'Over the limit for one build.', WPBun_AI_Builder_Ai_Copy::message( WPBun_AI_Builder_Ai_Copy::fetch( plumber( array( 'copy' => 'ai' ) ) ) ) );
				same( null, WPBun_AI_Builder_Ai_Copy::stored( plumber( array( 'copy' => 'ai' ) ) ) );
			}
		);
		check(
			'the Services field: commas or lines, each once, at most eight',
			static function (): void {
				$errors = array();
				same( array( 'Leak repairs', 'boiler servicing' ), WPBun_AI_Builder_Admin_Brief::clean_services( "Leak repairs, boiler servicing\nLeak Repairs", $errors ) );
				same( array(), $errors );
				same( 8, count( WPBun_AI_Builder_Admin_Brief::clean_services( 'a1,a2,a3,a4,a5,a6,a7,a8,a9', $errors ) ) );
				truthy( isset( $errors['services'] ), 'nine services were taken without a word' );
			}
		);
		check(
			'AI copy is asked for only on a connected site; the wizard shows the AI path there',
			static function (): void {
				$raw = array( 'copy' => 'ai' );
				truthy( ! WPBun_AI_Builder_Ai_Copy::available(), 'available without a connection' );
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'endpoint' => 'http://example.test', 'site_id' => 'site-0001', 'site_key' => str_repeat( 'k', 40 ) ) );
				truthy( ! WPBun_AI_Builder_Ai_Copy::available(), 'plain http to another computer is used' );
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'endpoint' => 'http://127.0.0.1:9511', 'site_id' => 'site-0001', 'site_key' => str_repeat( 'k', 40 ) ) );
				truthy( WPBun_AI_Builder_Ai_Copy::available(), 'a connection on this computer is not used' );
				$code = wpbun_plugin_source( 'wizard' );
				truthy( false !== strpos( $code, 'return WPBun_AI_Builder_Ai_Copy::available();' ), 'ai_ready() asks something else' );
				same( 'ai', $raw['copy'] );
			}
		);
	}
);

group(
	'neutral texts: no word said twice, whatever the kind of business',
	static function (): void {
		check(
			'every neutral text of every design, filled for "local business", plumber and others, says no word twice in a row at the kind',
			static function (): void {
				$doubles = array();
				$count   = 0;
				$walk    = static function ( $value, string $path, WPBun_AI_Builder_Design $design, array $brief ) use ( &$walk, &$doubles, &$count ): void {
					if ( is_array( $value ) && ! isset( $value['area'] ) && ! isset( $value['year'] ) ) {
						foreach ( $value as $key => $one ) {
							$walk( $one, $path . '.' . $key, $design, $brief );
						}
						return;
					}
					foreach ( array( '', 'Leeds' ) as $area ) {
						$text = WPBun_AI_Builder_Own_Content::neutral_text( $value, $brief + array( 'contact' => array( 'area' => $area ), 'description' => 'Since 2009 we fix things.' ) );
						if ( ! is_string( $text ) ) {
							continue;
						}
						++$count;
						if ( 1 === preg_match( '/\b(\p{L}+)\s+\1\b/iu', $text, $m ) ) {
							$doubles[] = $design->slug() . ' ' . $path . ' (' . $brief['business']['label'] . '): ' . $text;
						}
					}
				};
				foreach ( WPBun_AI_Builder_Designs::all() as $design ) {
					$texts = (array) ( WPBun_AI_Builder_Own_Content::neutral( $design )['texts'] ?? array() );
					// "Trade or home service" is a broad pill: it reads as "local business".
					foreach ( array( 'Trade or home service', 'Plumber', 'Local bakery', 'Hair salon' ) as $label ) {
						foreach ( $texts as $path => $value ) {
							$walk( $value, (string) $path, $design, array( 'name' => 'Pipe & Co', 'business' => array( 'label' => $label ) ) );
						}
					}
				}
				truthy( $count > 20, 'texts filled: ' . $count );
				same( array(), $doubles, 'doubled words' );
				// And the rule itself: a word in front of the kind that the kind starts with is said once.
				same( 'Your local business in Leeds', WPBun_AI_Builder_Own_Content::neutral_text( 'Your local %kind% in %area%', array( 'business' => array( 'label' => 'Trade or home service' ), 'contact' => array( 'area' => 'Leeds' ) ) ) );
				same( 'Your local plumber', WPBun_AI_Builder_Own_Content::neutral_text( 'Your local %kind%', array( 'business' => array( 'label' => 'Plumber' ) ) ) );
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
