<?php
/**
 * The setup wizard (round 5), as far as it is plain PHP: the template catalogue (the endpoint, the installed designs,
 * one page of WPBun's template repository and the preview of one, the checks on WPBun's answers, the requests), the activation rules, the kept
 * answers, the pages a build leaves out and the menu without them. A WordPress that lives in memory
 * (lib/fake-wordpress.php); no network, no model.
 *
 *   php tests/wizard.php
 *
 * tests/run.php runs this file as one of its groups. What needs a real WordPress and a browser is in
 * tests/browser/wizard.mjs.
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
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );

// ---------------------------------------------------------------------- what the WordPress in memory does not have

$GLOBALS['fake_http']      = array();
$GLOBALS['fake_answer']    = null;
$GLOBALS['fake_umeta']     = array();
$GLOBALS['fake_transient'] = array();
$GLOBALS['fake_network']   = false;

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
function is_network_admin() {
	return $GLOBALS['fake_network'];
}
function admin_url( $path = '' ) {
	return 'http://example.test/wp-admin/' . ltrim( (string) $path, '/' );
}
function plugins_url( $path = '', $file = '' ) {
	return 'http://example.test/wp-content/plugins/wpbun-ai-builder/' . ltrim( (string) $path, '/' );
}
function get_transient( $name ) {
	return $GLOBALS['fake_transient'][ $name ]['value'] ?? false;
}
function set_transient( $name, $value, $seconds = 0 ) {
	$GLOBALS['fake_transient'][ $name ] = array(
		'value'   => $value,
		'seconds' => $seconds,
	);

	return true;
}
function delete_transient( $name ) {
	unset( $GLOBALS['fake_transient'][ $name ] );

	return true;
}
function get_user_meta( $id, $key = '', $single = false ) {
	return $GLOBALS['fake_umeta'][ $id ][ $key ] ?? '';
}
function update_user_meta( $id, $key, $value ) {
	$GLOBALS['fake_umeta'][ $id ][ $key ] = $value;

	return true;
}
function wp_remote_get( $url, $args ) {
	$GLOBALS['fake_http'][] = array(
		'url'  => $url,
		'args' => $args,
	);
	$answer = $GLOBALS['fake_answer'];

	return $answer instanceof Closure ? $answer() : $answer;
}
function wp_remote_retrieve_response_code( $answer ) {
	return $answer['response']['code'] ?? 0;
}
function wp_remote_retrieve_body( $answer ) {
	return $answer['body'] ?? '';
}

wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'colour', 'brand-palette', 'blocks', 'content', 'pattern', 'design', 'designs', 'design-sources', 'plugin', 'signature', 'wpbun-client', 'ai-transport', 'free-site', 'own-key', 'settings', 'settings-connection', 'admin-flow', 'package', 'pattern-lint', 'template-installer', 'catalogue', 'assets', 'admin-brief', 'admin-plan', 'own-content', 'ai-copy', 'scratch', 'wizard', 'menu' ) );
// edit/ hands the signed requests to WPBun to build/ when the plugin is loaded; this test loads no Edit with AI.
WPBun_AI_Builder_Build_Above::hand( 'client', 'WPBun_AI_Builder_Wpbun_Client' );

// The plugin ships no designs: every design of the repository, installed through the download path (lib/designs.php).
require_once __DIR__ . '/lib/designs.php';
$installed = wpbun_test_designs();
WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );

function answer( int $code, $body ): array {
	return array(
		'response' => array( 'code' => $code ),
		'body'     => is_string( $body ) ? $body : json_encode( $body ),
	);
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
function fresh(): void {
	fake_wp_reset();
	$GLOBALS['fake_http']      = array();
	$GLOBALS['fake_answer']    = null;
	$GLOBALS['fake_umeta']     = array();
	$GLOBALS['fake_transient'] = array();
	$GLOBALS['fake_network']   = false;
	$_REQUEST                  = array();
}

$CAT = 'WPBun_AI_Builder_Catalogue';
$WIZ = 'WPBun_AI_Builder_Wizard';

// ---------------------------------------------------------------------- the catalogue

// ---------------------------------------------------------------------- activation

group(
	'activation: the wizard opens once, for one person, on one site',
	static function () use ( $WIZ ): void {
		check(
			'activating the plugin by hand sets the flag for that person, for a minute',
			static function () use ( $WIZ ): void {
				fresh();
				$WIZ::activated( false );
				same( 1, get_transient( $WIZ::REDIRECT ) );
				same( MINUTE_IN_SECONDS, $GLOBALS['fake_transient'][ $WIZ::REDIRECT ]['seconds'] );
			}
		);
		check(
			'not for a network activation, in the network admin, or for someone who may not build',
			static function () use ( $WIZ ): void {
				fresh();
				$WIZ::activated( true );
				same( false, get_transient( $WIZ::REDIRECT ), 'network-wide' );
				$GLOBALS['fake_network'] = true;
				$WIZ::activated( false );
				same( false, get_transient( $WIZ::REDIRECT ), 'network admin' );
				fresh();
				$GLOBALS['fake_wp']['caps'] = array( 'edit_posts' );
				$WIZ::activated( false );
				same( false, get_transient( $WIZ::REDIRECT ), 'no manage_options' );
			}
		);
		check(
			'not for a bulk activation from the Plugins screen (either bulk menu)',
			static function () use ( $WIZ ): void {
				foreach ( array( 'action', 'action2' ) as $key ) {
					fresh();
					$_REQUEST[ $key ] = 'activate-selected';
					$WIZ::activated( false );
					same( false, get_transient( $WIZ::REDIRECT ), $key );
				}
			}
		);
		check(
			'not again once the wizard opened this way, and not on a site that has a build',
			static function () use ( $WIZ ): void {
				fresh();
				update_option( $WIZ::OPTION, array( 'redirected' => 1700000000 ) );
				truthy( $WIZ::opened_once(), 'opened once' );
				$WIZ::activated( false );
				same( false, get_transient( $WIZ::REDIRECT ), 'second activation' );
			}
		);
	}
);

// A redirect ends the request in WordPress; here it is thrown, so the test sees where it went and goes on.
if ( ! function_exists( 'wp_doing_ajax' ) ) {
	function wp_doing_ajax() {
		return ! empty( $GLOBALS['fake_ajax'] );
	}
}
if ( ! function_exists( 'wp_doing_cron' ) ) {
	function wp_doing_cron() {
		return false;
	}
}
if ( ! function_exists( 'wp_safe_redirect' ) ) {
	function wp_safe_redirect( $location ) {
		throw new RuntimeException( 'redirect:' . $location );
	}
}

group(
	'installed by WPBun: the first wp-admin screen of an administrator opens the wizard, once',
	static function (): void {
		$ACT      = 'WPBun_AI_Builder_Wizard_Activation';
		$redirect = static function () use ( $ACT ): string {
			try {
				$ACT::maybe_redirect();
			} catch ( RuntimeException $e ) {
				return (string) substr( $e->getMessage(), strlen( 'redirect:' ) );
			}

			return '';
		};
		check(
			'connect --open-setup asks for it; the next admin screen goes to the wizard and never again',
			static function () use ( $ACT, $redirect ): void {
				fresh();
				$ACT::open_on_login();
				truthy( ! empty( get_option( WPBun_AI_Builder_Options::SETUP )['open_on_login'] ), 'not asked for' );
				same( 'http://example.test/wp-admin/admin.php?page=wpbun-ai-builder-setup', $redirect() );
				truthy( $ACT::opened_once(), 'it could open again' );
				same( '', $redirect(), 'a second redirect' );
			}
		);
		check(
			'not in an admin-ajax request, not for someone who may not build, and not away from the wizard itself',
			static function () use ( $ACT, $redirect ): void {
				fresh();
				$ACT::open_on_login();
				$GLOBALS['fake_ajax'] = true;
				same( '', $redirect() );
				$GLOBALS['fake_ajax']       = false;
				$GLOBALS['fake_wp']['caps'] = array( 'edit_posts' );
				same( '', $redirect() );
				truthy( ! empty( get_option( WPBun_AI_Builder_Options::SETUP )['open_on_login'] ), 'an editor used up the owner\'s redirect' );
				fresh();
				$ACT::open_on_login();
				$_GET['page'] = 'wpbun-ai-builder-setup';
				same( '', $redirect(), 'redirected away from the wizard' );
				truthy( $ACT::opened_once(), 'still open' );
				unset( $_GET['page'] );
			}
		);
		check(
			'not asked for on a site that saw the wizard open before',
			static function () use ( $ACT, $redirect ): void {
				fresh();
				update_option( WPBun_AI_Builder_Options::SETUP, array( 'redirected' => 1700000000 ) );
				$ACT::open_on_login();
				same( array( 'redirected' => 1700000000 ), get_option( WPBun_AI_Builder_Options::SETUP ) );
				same( '', $redirect() );
			}
		);
	}
);

// ---------------------------------------------------------------------- kept answers

group(
	'kept answers: what the wizard saves per person',
	static function () use ( $WIZ ): void {
		check(
			'only known fields, cut to their length and stripped of tags; unknown steps become Welcome',
			static function () use ( $WIZ ): void {
				fresh();
				$kept = $WIZ::save_state(
					array(
						'step'      => 'nowhere',
						'path'      => 'template',
						'fields'    => array(
							'name'  => '<b>Kestrel</b> & Sons',
							'phone' => str_repeat( '5', 200 ),
							'admin' => 'yes',
							'email' => array( 'not text' ),
						),
						'pages_off' => array( 'about', 'services/electrical-safety', '../x', 'about', 7 ),
					)
				);
				same( 'welcome', $kept['step'] );
				same( 'Kestrel & Sons', $kept['fields']['name'] );
				same( $WIZ::FIELDS['phone'], strlen( $kept['fields']['phone'] ), 'phone cut' );
				truthy( ! isset( $kept['fields']['admin'] ) && ! isset( $kept['fields']['email'] ), 'unknown and non-text fields dropped' );
				same( array( 'about', 'services/electrical-safety' ), $kept['pages_off'] );
				same( $kept, get_user_meta( 1, $WIZ::STATE_META, true ), 'saved for this person' );
			}
		);
		check(
			'the AI path is kept only when the AI is connected',
			static function () use ( $WIZ ): void {
				fresh();
				same( 'template', $WIZ::save_state( array( 'path' => 'ai' ) )['path'] );
				// Round 6: a site connected to WPBun keeps it; WPBun writes the words in the build's first step.
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'endpoint' => 'http://127.0.0.1:9511', 'site_id' => 'site-0001', 'site_key' => str_repeat( 'k', 40 ) ) );
				same( 'ai', $WIZ::save_state( array( 'path' => 'ai' ) )['path'] );
				delete_option( WPBun_AI_Builder_Wpbun_Client::OPTION );
			}
		);
		check(
			'it opens on the kept step; a build that was cut off, or Done without a build, goes back to Pages',
			static function () use ( $WIZ ): void {
				fresh();
				same( 'welcome', $WIZ::start_step(), 'nothing kept' );
				$WIZ::save_state( array( 'step' => 'brand' ) );
				same( 'brand', $WIZ::start_step() );
				$WIZ::save_state( array( 'step' => 'build' ) );
				same( 'pages', $WIZ::start_step() );
				$WIZ::save_state( array( 'step' => 'done' ) );
				same( 'pages', $WIZ::start_step() );
			}
		);
	}
);

// ---------------------------------------------------------------------- pages left out

group(
	'pages left out: the brief, the plan and the menu',
	static function (): void {
		$B = 'WPBun_AI_Builder_Admin_Brief';
		check(
			'only pages of the design, never Home or Contact, each once',
			static function () use ( $B ): void {
				same(
					array( 'about', 'services/electrical-safety', 'terms' ),
					$B::clean_pages_off( array( 'about', 'home', 'contact', 'nope', 'ABOUT', 'services/electrical-safety', 'terms', 3 ), 'local-service-volt' )
				);
				truthy( $B::page_locked( 'contact' ) && ! $B::page_locked( 'about' ), 'contact is locked' );
			}
		);
		check(
			'nothing to leave out, or an unknown design: an empty list',
			static function () use ( $B ): void {
				same( array(), $B::clean_pages_off( array(), 'local-service-volt' ) );
				same( array(), $B::clean_pages_off( 'about', 'local-service-volt' ) );
				same( array(), $B::clean_pages_off( array( 'about' ), 'no-such-design' ) );
			}
		);
		check(
			'the plan reads the list from the brief',
			static function (): void {
				same( array( 'about' ), WPBun_AI_Builder_Admin_Plan::pages_off( array( 'pages_off' => array( 'about', 5 ) ) ) );
				same( array(), WPBun_AI_Builder_Admin_Plan::pages_off( array() ) );
			}
		);
	}
);

group(
	'audit 1: the Business step, the headers, the template cards and the colour swatch (owner requests)',
	static function (): void {
		$dir    = dirname( __DIR__ ) . '/wpbun-ai-builder';
		// The screen is a frame, the classes that read what each step shows, and a view for each step.
		$screen = wpbun_plugin_source( 'wizard-screen' ) . wpbun_plugin_source( 'wizard-steps' ) . wpbun_plugin_source( 'wizard-business' );
		foreach ( glob( $dir . '/includes/wizard/views/*.php' ) as $view ) {
			if ( 'preview.php' !== basename( $view ) ) {
				$screen .= (string) file_get_contents( $view );
			}
		}
		$script = (string) file_get_contents( wpbun_plugin_asset( 'wizard.js' ) );
		$style  = (string) file_get_contents( wpbun_plugin_asset( 'wizard.css' ) );
		check(
			'the kind of business is one dropdown: common kinds, then the full list; the three saved fields stay',
			static function () use ( $screen, $script ): void {
				same( 1, substr_count( $screen, 'data-business-select' ), 'one select' );
				truthy( false === strpos( $screen, 'wwz-pill' ) && false === strpos( $screen, 'data-business-open' ) && false === strpos( $screen, 'type="radio" name="business_pick"' ), 'no pills, no Other…' );
				foreach ( array( 'business_pick', 'business_type', 'business_other' ) as $name ) {
					same( 1, substr_count( $screen, '<input type="hidden" name="' . $name . '"' ), $name . ' is kept as a hidden field' );
				}
				$common = strpos( $screen, "<optgroup label=\"<?php esc_attr_e( 'Common'" );
				$full   = strpos( $screen, "<optgroup label=\"<?php esc_attr_e( 'All kinds of business'" );
				truthy( false !== $common && false !== $full && $common < $full, 'the common kinds come first' );
				truthy( false !== strpos( $script, "dropdown( kindSelect, S.searchKinds, { own: ownKind } );" ), 'the same dropdown as Language and Country, with own words' );
				truthy( false === strpos( $script, 'picked( form, \'business_pick\' )' ), 'nothing reads business_pick as a radio any more' );
			}
		);
		check(
			'every kind and every type of the list is one option, once',
			static function (): void {
				$B      = 'WPBun_AI_Builder_Admin_Brief';
				$values = array();
				foreach ( $B::data()['kinds'] as $kind ) {
					$values[] = 'kind:' . $kind['key'];
				}
				foreach ( $B::business_options() as $option ) {
					if ( '' === $option['kind'] ) {
						$values[] = 'type:' . $option['type'];
					}
				}
				truthy( count( $values ) > 40, 'a full list' );
				same( count( $values ), count( array_unique( $values ) ), 'no value twice' );
			}
		);
		check(
			'a header is a title and at most one short line; no step count over the title',
			static function () use ( $screen, $script, $style ): void {
				truthy( false === strpos( $screen, 'data-count-for' ) && false === strpos( $script, 'data-count-for' ) && false === strpos( $style, 'wwz-head__count' ), 'no "Step N of 5" over the title' );
				truthy( false === strpos( $screen, 'data-lead-ai' ), 'no path-dependent lead' );
				preg_match_all( "/WPBun_AI_Builder_Wizard_Parts::head\\( '([a-z]+)', __\\( '[^']+', 'wpbun-ai-builder' \\)( \\))?/", $screen, $heads );
				// The Business step has a class of its own, so the four are in the order of the files, not of the steps.
				$names = $heads[1];
				sort( $names );
				same( array( 'brand', 'business', 'pages', 'template' ), $names, 'the four step headers' );
				same( array( ' )', ' )', ' )', ' )' ), $heads[2], 'each is a title only' );
				foreach ( array( 'light and dark shades', 'Your header, menu and footer are added by the build', 'It goes in the header of your website', 'This goes on your pages', 'Leave the address empty' ) as $gone ) {
					truthy( false === strpos( $screen, $gone ), 'gone: ' . $gone );
				}
			}
		);
		check(
			'a template card: picture, name and one short line; the details stay in the preview',
			static function () use ( $script ): void {
				same( 1, substr_count( $script, "el( 'span', 'wwz-tpl__meta'" ), 'one muted line' );
				truthy( false === strpos( $script, 'pagesLabel(' ) && false === strpos( $script, 'S.onSite' ), 'no page count or "On this site" on the card' );
				truthy( false !== strpos( $script, "dialog.querySelector( '[data-preview-for]' ).textContent = one.best_for" ) && false !== strpos( $script, "S.pagesTitle + ' (' + one.pages + ')'" ), 'the preview keeps "Best for" and the pages' );
			}
		);
		check(
			'the colour swatch has no white frame: no padding, no swatch border, the fields\' radius and border',
			static function () use ( $style ): void {
				truthy( 1 === preg_match( '/\.wwz-colour__pick::-webkit-color-swatch-wrapper \{\s*padding: 0;/', $style ), 'wrapper padding 0' );
				truthy( 1 === preg_match( '/\.wwz-colour__pick::-webkit-color-swatch \{\s*border: 0;\s*border-radius: calc\(var\(--wea-r\) - 1px\);/', $style ), 'webkit swatch' );
				truthy( 1 === preg_match( '/\.wwz-colour__pick::-moz-color-swatch \{\s*border: 0;\s*border-radius: calc\(var\(--wea-r\) - 1px\);/', $style ), 'firefox swatch' );
				truthy( 1 === preg_match( '/\.wpbun-wizard \.wwz-colour__pick \{[^}]*height: 36px;[^}]*padding: 0;[^}]*border: 1px solid var\(--wea-line-field\);\s*border-radius: var\(--wea-r\);/', $style ), 'the hex field\'s height, border and radius' );
			}
		);
		check(
			'the parts of the wizard\'s script share one scope: no two functions have the same name',
			static function (): void {
				// Round 10: a second `counted()` in pages.js replaced the one of steps.js, and the step list broke.
				$names = array();
				foreach ( glob( dirname( __DIR__ ) . '/wpbun-ai-builder/assets/src/wizard/*.js' ) as $file ) {
					preg_match_all( '/^\tfunction ([A-Za-z0-9_]+)\(/m', (string) file_get_contents( $file ), $found );
					foreach ( $found[1] as $name ) {
						$names[ $name ][] = basename( $file );
					}
				}
				$twice = array();
				foreach ( $names as $name => $files ) {
					if ( count( $files ) > 1 ) {
						$twice[] = $name . ' (' . implode( ', ', $files ) . ')';
					}
				}
				truthy( count( $names ) > 50, 'the functions were read' );
				same( array(), $twice, 'no name twice' );
			}
		);
	}
);

group(
	'"Set up your website" in the menu only before a build; its address keeps working; Build again opens it',
	static function () use ( $installed ): void {
		foreach ( array( 'handler', 'admin', 'wizard-memory', 'built-pages', 'build-status', 'admin-status' ) as $name ) {
			require_once wpbun_plugin_class_file( $name );
		}
		if ( ! function_exists( 'get_permalink' ) ) {
			function get_permalink( $post = 0 ) {
				return 'https://shop.example.com/?p=' . ( is_object( $post ) ? $post->ID : (int) $post );
			}
		}
		if ( ! function_exists( 'get_edit_post_link' ) ) {
			function get_edit_post_link( $post = 0, $context = 'display' ) {
				return 'https://shop.example.com/wp-admin/post.php?action=edit&post=' . ( is_object( $post ) ? $post->ID : (int) $post );
			}
		}
		if ( ! function_exists( 'add_submenu_page' ) ) {
			function add_submenu_page( $parent, $page_title, $menu_title, $cap, $slug, $callback = '', $position = null ) {
				$GLOBALS['fake_submenu'][] = array( $parent, $slug, $menu_title );

				return ( '' === $parent ? 'admin_page_' : $parent . '_page_' ) . $slug;
			}
		}
		fake_wp_reset();
		check(
			'no build: the item is under the plugin\'s menu',
			static function (): void {
				$GLOBALS['fake_submenu'] = array();
				truthy( WPBun_AI_Builder_Wizard::in_menu(), 'not in the menu before a build' );
				WPBun_AI_Builder_Wizard::menu();
				same( array( array( WPBun_AI_Builder_Admin::PAGE, WPBun_AI_Builder_Wizard::PAGE, 'Set up your website' ) ), $GLOBALS['fake_submenu'], 'the menu item' );
			}
		);
		check(
			'built: the page is still registered, under no menu',
			static function () use ( $installed ): void {
				$slug = (string) array_key_first( $installed['designs'] );
				update_option( WPBun_AI_Builder_Plugin::OPTION_DESIGN, $slug );
				$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home' ) );
				update_post_meta( $id, WPBun_AI_Builder_Plugin::META_PAGE, 'home' );
				truthy( WPBun_AI_Builder_Admin_Plan::has_build(), 'the test site has no build' );
				truthy( ! WPBun_AI_Builder_Wizard::in_menu(), 'still in the menu after a build' );
				$GLOBALS['fake_submenu'] = array();
				WPBun_AI_Builder_Wizard::menu();
				same( array( array( '', WPBun_AI_Builder_Wizard::PAGE, 'Set up your website' ) ), $GLOBALS['fake_submenu'], 'the hidden page' );
				same( 'admin_page_' . WPBun_AI_Builder_Wizard::PAGE, WPBun_AI_Builder_Wizard_Memory::now()->hook, 'the hook the wizard\'s assets wait for' );
				fake_wp_reset();
			}
		);
		check(
			'Build again on the Overview opens the setup',
			static function (): void {
				$code = (string) file_get_contents( wpbun_plugin_class_file( 'admin-status' ) );
				truthy( false !== strpos( $code, "'build_url'         => WPBun_AI_Builder_Wizard::url()," ), 'Build again does not open the setup' );
				truthy( '/admin.php?page=wpbun-ai-builder-setup' === substr( WPBun_AI_Builder_Wizard::url(), -38 ), 'the setup address: ' . WPBun_AI_Builder_Wizard::url() );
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
