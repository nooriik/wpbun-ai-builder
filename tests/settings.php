<?php
/**
 * The Settings screen, as far as it is plain PHP: the preferences (cleaning, bounds, partial saves), the connection
 * (validation, the key never echoed, autoload off, wp-config.php wins), the signed test request and what each answer
 * of WPBun comes to, import and export, the uninstall switch, the routes' permission checks and the default theme of
 * Edit with AI. A WordPress that lives in memory (lib/fake-wordpress.php); no network, no model.
 *
 *   php tests/settings.php
 *
 * tests/run.php runs this file as one of its groups. What needs a real WordPress is in
 * tests/in-wordpress/steps/17-settings.php and tests/browser/settings.mjs.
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
// Before the WordPress in memory: its own stand-ins are declared only where these are not.
require __DIR__ . '/lib/settings-wordpress.php';
require __DIR__ . '/lib/fake-wordpress.php';
$plugin   = dirname( __DIR__ ) . '/wpbun-ai-builder';
define( 'WPBUN_AI_BUILDER_VERSION', '0.1.0' );
wpbun_plugin_shared();
// The classes of WPBun AI Builder Pro (the account, the signed routes, the template repository's routes) are loaded
// in the Pro phase only (tests/lib/phases.php); the free phase runs this file with the free plugin alone.
wpbun_plugin_require_present( array( 'signature', 'wpbun-client', 'ai-transport', 'free-site', 'own-key', 'account-status', 'settings', 'settings-connection', 'account-connect', 'settings-page', 'settings-rest', 'settings-own-key', 'admin', 'edit-screen', 'ai-key', 'design-sources', 'account-rest', 'account-cli', 'account-boot', 'templates-rest' ) );
// The WPBun account plugs in through hooks, as Pro's main file has it do; of the template repository only its
// Settings routes (its other hooks read the downloaded designs, which tests/templates.php covers).
if ( wpbun_test_with_pro() ) {
	WPBun_AI_Builder_Account_Boot::hand();
	add_filter( 'wpbun_ai_builder_settings_routes', array( 'WPBun_AI_Builder_Templates_Rest', 'routes' ) );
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

$S   = 'WPBun_AI_Builder_Settings';
$C   = 'WPBun_AI_Builder_Settings_Connection';
$KEY = 'test-only-key-' . bin2hex( random_bytes( 16 ) );

// ---------------------------------------------------------------------- preferences

group(
	'preferences: defaults, cleaning, bounds',
	static function () use ( $S ): void {
		fake_wp_reset();
		check(
			'nothing stored: every setting is at its default',
			static function () use ( $S ): void {
				same(
					array(
						'toolbar_link' => true,
						'edit_types'   => array( 'page', 'post' ), // Edit with AI opens pages and posts until the owner ticks others.
						'build_model'  => 'claude-sonnet-5-5', // Round 9: Sonnet writes a build unless the owner picks another.
						'edit_model'   => 'auto', // Round 9: WPBun picks the model of an edit, as before.
						'mcp_enabled'  => false, // Round 12: Claude may not connect until the owner allows it.
					),
					$S::all()
				);
			}
		);
		check(
			'a stored value that is not valid counts as the default; unknown stored keys are left out',
			static function () use ( $S ): void {
				update_option(
					$S::OPTION,
					array(
						'edit_types'   => 'pages',
						'toolbar_link' => false,
						'other'        => 1,
					)
				);
				same( array( 'page', 'post' ), $S::get( 'edit_types' ) );
				same( false, $S::get( 'toolbar_link' ) );
				same( false, array_key_exists( 'other', $S::all() ), 'unknown key' );
				fake_wp_reset();
			}
		);
		check(
			'gone settings: a stored theme or number of versions is harmless, and the history keeps its own number',
			static function () use ( $S ): void {
				update_option( $S::OPTION, array( 'editor_theme' => 'light', 'history_keep' => 3 ) );
				same( false, array_key_exists( 'editor_theme', $S::all() ), 'the theme is still a setting' );
				same( false, array_key_exists( 'history_keep', $S::all() ), 'the number is still a setting' );
				same( false, method_exists( $S, 'history_keep' ), 'the number is still read from Settings' );
				truthy( is_wp_error( $S::clean_one( 'editor_theme', 'dark' ) ), 'the theme can still be saved' );
				truthy( is_wp_error( $S::clean_one( 'history_keep', 20 ) ), 'the number can still be saved' );
				fake_wp_reset();
			}
		);
		check(
			'the kinds of content Edit with AI opens: public types of the site, at least one, the old value kept',
			static function () use ( $S ): void {
				fake_wp_reset();
				same( array( 'page', 'post', 'product' ), $S::save( array( 'edit_types' => array( 'page', 'post', 'product', 'page' ) ) )['edit_types'] );
				same( array( 'page', 'post', 'product' ), $S::edit_types() );
				same( array( 'post' => 'Posts', 'page' => 'Pages', 'product' => 'Products' ), $S::choosable_types(), 'attachments are not listed' );
				foreach ( array( array(), array( 'attachment' ), array( 'nope' ), 'page', array( 'Page!' ), array( 1 ) ) as $bad ) {
					truthy( is_wp_error( $S::save( array( 'edit_types' => $bad ) ) ), var_export( $bad, true ) . ' was accepted' );
				}
				same( array( 'page', 'post', 'product' ), $S::edit_types(), 'a refused save changed it' );
				// The filter: the owner's pick instead of page and post; the types WPBun adds stay on top.
				same( array( 'page', 'post', 'product', 'service' ), $S::picked_types( array( 'page', 'post', 'service' ) ) );
				$S::save( array( 'edit_types' => array( 'page' ) ) );
				same( array( 'page', 'service' ), $S::picked_types( array( 'page', 'post', 'service' ) ) );
				fake_wp_reset();
				same( array( 'page', 'post' ), $S::picked_types( array( 'page', 'post' ) ), 'nothing stored: page and post' );
			}
		);
		check(
			'switches: booleans or 0 and 1',
			static function () use ( $S ): void {
				same( true, $S::clean_one( 'toolbar_link', '1' ) );
				same( false, $S::clean_one( 'mcp_enabled', 0 ) );
				foreach ( array( 'yes', 'on', 2, 'true', null ) as $bad ) {
					truthy( is_wp_error( $S::clean_one( 'mcp_enabled', $bad ) ), var_export( $bad, true ) . ' was accepted' );
				}
			}
		);
		check(
			'a save changes only the settings sent and keeps the rest',
			static function () use ( $S ): void {
				fake_wp_reset();
				$S::save( array( 'toolbar_link' => false ) );
				$S::save( array( 'build_model' => 'best' ) );
				same( false, $S::get( 'toolbar_link' ) );
				same( 'claude-opus-5-5', $S::get( 'build_model' ), 'an older token is stored as its model id' );
				same( false, $S::get( 'mcp_enabled' ) );
			}
		);
		check(
			'the old "Remove all plugin data" switch: still stored it is not a setting, and it cannot be saved',
			static function () use ( $S ): void {
				fake_wp_reset();
				update_option( $S::OPTION, array( 'remove_data' => true, 'toolbar_link' => false ) );
				same( false, array_key_exists( 'remove_data', $S::all() ), 'remove_data is still a setting' );
				same( false, $S::get( 'toolbar_link' ), 'the setting beside it' );
				truthy( is_wp_error( $S::save( array( 'remove_data' => true ) ) ), 'remove_data can still be saved' );
				truthy( ! method_exists( $S, 'remove_data' ), 'Settings::remove_data() is still there' );
				truthy( ! class_exists( 'WPBun_AI_Builder_Uninstaller' ), 'the Uninstaller class is still in the plugin' );
			}
		);
		check(
			'one bad value: nothing is saved, and the error names the field and the bounds',
			static function () use ( $S ): void {
				$before = get_option( $S::OPTION );
				$result = $S::save(
					array(
						'toolbar_link' => true,
						'edit_types'   => array(),
					)
				);
				truthy( is_wp_error( $result ), 'saved' );
				same( 422, $result->get_error_data()['status'] );
				same( 'Tick at least one kind of content, for example Pages.', $result->get_error_data()['fields']['edit_types'] );
				same( $before, get_option( $S::OPTION ), 'stored' );
			}
		);
		check(
			'an unknown setting or an empty save is refused',
			static function () use ( $S ): void {
				truthy( is_wp_error( $S::save( array( 'site_key' => 'x' ) ) ), 'unknown key saved' );
				truthy( is_wp_error( $S::save( array() ) ), 'empty save' );
				truthy( is_wp_error( $S::save( 'toolbar_link=1' ) ), 'a string saved' );
			}
		);
		check(
			'reset puts every setting back to its default',
			static function () use ( $S ): void {
				$S::save( array( 'toolbar_link' => false ) );
				same( $S::defaults(), $S::reset() );
				same( false, get_option( $S::OPTION ) );
			}
		);
	}
);

// ---------------------------------------------------------------------- import and export

group(
	'import and export',
	static function () use ( $S, $KEY ): void {
		fake_wp_reset();
		$good = static function ( array $settings ) {
			return json_encode(
				array(
					'plugin'   => 'wpbun-ai-builder',
					'format'   => 1,
					'settings' => $settings,
				)
			);
		};
		check(
			'the exported file has the preferences only: no connection, no key',
			static function () use ( $S, $KEY ): void {
				update_option(
					WPBun_AI_Builder_Wpbun_Client::OPTION,
					array(
						'site_id'  => 'site-1234',
						'site_key' => $KEY,
					)
				);
				$file = json_encode( $S::export() );
				same( false, strpos( $file, $KEY ), 'the key is in the file' );
				same( false, strpos( $file, 'site-1234' ), 'the site ID is in the file' );
				same( array( 'plugin', 'format', 'version', 'settings' ), array_keys( $S::export() ) );
				same( false, $S::holds_secret( $S::export() ), 'a name like a secret' );
			}
		);
		check(
			'export then import gives the same settings',
			static function () use ( $S ): void {
				$S::save(
					array(
						'toolbar_link' => false,
						'edit_types'   => array( 'page', 'product' ),
					)
				);
				$file = json_encode( $S::export() );
				$S::reset();
				$done = $S::import( $file );
				truthy( ! is_wp_error( $done ), 'refused' );
				same( false, $S::get( 'toolbar_link' ) );
				same( array( 'page', 'product' ), $S::get( 'edit_types' ) );
			}
		);
		$refused = array(
			'empty'              => '',
			'not JSON'           => '{"plugin": "wpbun-ai-builder", ',
			'a list'             => '[1,2,3]',
			'another plugin'     => '{"plugin":"other","format":1,"settings":{"toolbar_link":false}}',
			'no settings'        => '{"plugin":"wpbun-ai-builder","format":1}',
			'another format'     => '{"plugin":"wpbun-ai-builder","format":2,"settings":{"toolbar_link":false}}',
			'a site key'         => '{"plugin":"wpbun-ai-builder","format":1,"settings":{"toolbar_link":false},"connection":{"site_key":"abc"}}',
			'a token, nested'    => '{"plugin":"wpbun-ai-builder","format":1,"settings":{"toolbar_link":false,"x":{"api_token":"1"}}}',
			'a password'         => '{"plugin":"wpbun-ai-builder","format":1,"settings":{"password":"1"}}',
			'only unknown keys'  => '{"plugin":"wpbun-ai-builder","format":1,"settings":{"colour":"red"}}',
			'a value off bounds' => $good( array( 'toolbar_link' => false, 'edit_types' => array( 'nope' ) ) ),
			'a model not known'  => $good( array( 'build_model' => 'neon' ) ),
			'too large'          => '{"plugin":"wpbun-ai-builder","format":1,"settings":{"toolbar_link":false},"pad":"' . str_repeat( 'a', 70000 ) . '"}',
		);
		foreach ( $refused as $what => $file ) {
			check(
				'import refuses ' . $what . ', and nothing changes',
				static function () use ( $S, $file ): void {
					$S::reset();
					$S::save( array( 'edit_types' => array( 'page' ) ) );
					$before = get_option( $S::OPTION );
					$done   = $S::import( $file );
					truthy( is_wp_error( $done ), 'imported' );
					same( 422, $done->get_error_data()['status'] );
					truthy( '' !== $done->get_error_message(), 'no sentence' );
					same( $before, get_option( $S::OPTION ), 'stored' );
				}
			);
		}
		check(
			'a file with a key says so, in a sentence that tells what to do',
			static function () use ( $S, $refused ): void {
				same( 'That file holds a key or a password. Settings files never carry one, so it was not imported. Export the settings again from this screen.', $S::import( $refused['a site key'] )->get_error_message() );
			}
		);
		check(
			'a bad value names the setting',
			static function () use ( $S, $refused ): void {
				truthy( false !== strpos( $S::import( $refused['a value off bounds'] )->get_error_message(), '“edit_types”' ), 'the setting is not named' );
			}
		);
		check(
			'settings of a newer version are left out and listed',
			static function () use ( $S, $good ): void {
				$done = $S::import( $good( array( 'toolbar_link' => false, 'sound' => true, 'editor_theme' => 'light' ) ) );
				truthy( ! is_wp_error( $done ), 'refused' );
				same( array( 'sound', 'editor_theme' ), $done['skipped'] );
				same( false, $S::get( 'toolbar_link' ) );
			}
		);
	}
);

// ---------------------------------------------------------------------- the connection

// ---------------------------------------------------------------------- the routes

group(
	'routes: every one needs manage_options',
	static function (): void {
		fake_wp_reset();
		WPBun_AI_Builder_Settings_Rest::register();
		check(
			'twelve routes (thirteen methods), each with its permission check, none open to everyone',
			static function (): void {
				// Round 7: two more, /settings/ai-key and /settings/ai-key/remove (the owner's own Claude key).
				// The template repository: /settings/templates/update moves an installed template to a newer version.
				// The free AI: /settings/own-key, /settings/own-key/remove and /settings/own-key/test.
				// WPBun AI Builder Pro adds seven: the account's five, the template repository's two.
				$pro = wpbun_test_with_pro();
				same( $pro ? 15 : 8, count( $GLOBALS['fake_routes'] ) );
				$methods = 0;
				foreach ( $GLOBALS['fake_routes'] as $route => $args ) {
					foreach ( $args as $one ) {
						++$methods;
						same( array( 'WPBun_AI_Builder_Settings_Rest', 'permission' ), $one['permission_callback'], $route );
					}
				}
				same( $pro ? 16 : 9, $methods );
				$code = wpbun_plugin_source( 'settings-rest' );
				same( false, strpos( $code, '__return_true' ), 'a route is open' );
			}
		);
		check(
			'an editor (no manage_options) and someone signed out are refused',
			static function (): void {
				$GLOBALS['fake_wp']['caps'] = array( 'edit_pages' );
				$no                         = WPBun_AI_Builder_Settings_Rest::permission();
				truthy( is_wp_error( $no ) && 403 === $no->get_error_data()['status'], 'an editor passed' );
				$GLOBALS['fake_wp']['user'] = 0;
				$GLOBALS['fake_wp']['caps'] = array();
				truthy( is_wp_error( WPBun_AI_Builder_Settings_Rest::permission() ), 'nobody passed' );
				$GLOBALS['fake_wp']['user'] = 1;
				$GLOBALS['fake_wp']['caps'] = array( 'manage_options' );
				same( true, WPBun_AI_Builder_Settings_Rest::permission() );
			}
		);
	}
);

// ---------------------------------------------------------------------- the theme of Edit with AI

group(
	'Edit with AI and the setup are always dark',
	static function (): void {
		fake_wp_reset();
		check(
			'a stored light choice of a person no longer makes the screen light',
			static function (): void {
				$GLOBALS['fake_umeta'][1][ WPBun_AI_Builder_Edit_Screen::THEME_META ] = 'light';
				same( 'dark', WPBun_AI_Builder_Edit_Screen::theme() );
				unset( $GLOBALS['fake_umeta'][1] );
			}
		);
	}
);

// ---------------------------------------------------------------------- the owner's own Claude key (round 7)

// ---------------------------------------------------------------------- uninstall

group(
	'uninstall: the owner\'s data stays',
	static function () use ( $plugin, $S, $KEY ): void {
		define( 'WP_UNINSTALL_PLUGIN', 'wpbun-ai-builder/wpbun-ai-builder.php' );
		$fill = static function () use ( $S, $KEY ): void {
			fake_wp_reset();
			foreach ( array( 'design', 'brand', 'site', 'log', 'seo', 'dynamic' ) as $name ) {
				update_option( 'wpbun_ai_builder_' . $name, array( 'x' => 1 ) );
			}
			update_option(
				WPBun_AI_Builder_Wpbun_Client::OPTION,
				array(
					'site_id'  => 'site-1234',
					'site_key' => $KEY,
				)
			);
			wp_insert_post(
				array(
					'post_type'   => 'wpbun_ai_version',
					'post_status' => 'publish',
					'post_title'  => 'v',
				)
			);
			wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => 'Home',
				)
			);
		};
		check(
			'deleting the plugin keeps every option, version and page',
			static function () use ( $plugin, $fill ): void {
				$fill();
				$before = $GLOBALS['fake_wp']['options'];
				$posts  = count( $GLOBALS['fake_wp']['posts'] );
				include $plugin . '/uninstall.php';
				same( $before, $GLOBALS['fake_wp']['options'] );
				same( $posts, count( $GLOBALS['fake_wp']['posts'] ) );
			}
		);
		check(
			'what WPBun AI Builder Pro keeps (a "Connect WPBun account" state, the cached account view) is left to Pro\'s own uninstall',
			static function () use ( $plugin, $fill ): void {
				$fill();
				update_user_meta( 1, 'wpbun_ai_builder_connect', array( 'state' => 'a' ) );
				update_user_meta( 2, 'wpbun_edit_ai_theme', 'dark' );
				set_transient( 'wpbun_ai_builder_account', array( 'credits' => 1 ), 300 );
				include $plugin . '/uninstall.php';
				same( array( 'state' => 'a' ), get_user_meta( 1, 'wpbun_ai_builder_connect', true ), 'the connect state' );
				same( 'dark', get_user_meta( 2, 'wpbun_edit_ai_theme', true ), 'another preference' );
				same( array( 'credits' => 1 ), get_transient( 'wpbun_ai_builder_account' ), 'the account view' );
				truthy( false !== get_option( 'wpbun_ai_builder_design' ), 'the design went' );
			}
		);
		check(
			'the old "Remove all plugin data" switch, still stored on a site, removes nothing',
			static function () use ( $plugin, $fill, $S ): void {
				foreach ( array( true, '1', 'true', 1 ) as $old ) {
					$fill();
					update_option( $S::OPTION, array( 'remove_data' => $old ) );
					include $plugin . '/uninstall.php';
					truthy( false !== get_option( 'wpbun_ai_builder_design' ), var_export( $old, true ) . ' removed the data' );
					same( 1, count( get_posts( array( 'post_type' => 'wpbun_ai_version', 'post_status' => 'any', 'numberposts' => -1 ) ) ), 'versions' );
				}
			}
		);
	}
);

// WPBun AI Builder Pro's uninstall.php: its transients and caches, the account's connect state and secrets go; the
// owner's data, the designs and add-ons installed and the lists of them stay. It needs no class of either plugin.
// ---------------------------------------------------------------------- set in wp-config.php (last: constants stay defined)

// Audit 1 (docs/wordpress-builder/audit-1.md): the site key and the owner's Claude key go to WPBun only.
// ---------------------------------------------------------------------- Connect WPBun account (PKCE)

// ---------------------------------------------------------------------- the AI model (round 9)

group(
	'settings > AI model: the model is saved as its id, checked, and sent as its tier with the requests',
	static function () use ( $S, $C, $KEY ): void {
		fake_wp_reset();
		check(
			'the two settings save, each on its own, and read back',
			static function () use ( $S ): void {
				same( 'balanced', $S::build_model() );
				same( '', $S::edit_model(), 'automatic sends nothing' );
				same( 'claude-sonnet-5-5', $S::get( 'build_model' ), 'the default is stored as a model id' );
				$saved = $S::save( array( 'build_model' => 'claude-opus-5-5' ) );
				truthy( ! is_wp_error( $saved ), 'Opus was refused' );
				same( 'claude-opus-5-5', $S::get( 'build_model' ) );
				same( 'best', $S::build_model() );
				same( 'auto', $S::get( 'edit_model' ), 'saving one setting changed the other' );
				$S::save( array( 'edit_model' => 'claude-haiku-5-5', 'build_model' => 'claude-haiku-5-5' ) );
				same( 'fast', $S::build_model() );
				same( 'fast', $S::edit_model() );
				$S::save( array( 'edit_model' => 'auto' ) );
				same( '', $S::edit_model() );
			}
		);
		check(
			'only the listed model ids are accepted: an unknown model, another case, spaces, a number or a list are refused at the field',
			static function () use ( $S ): void {
				$S::save( array( 'build_model' => 'claude-sonnet-5-5', 'edit_model' => 'auto' ) );
				foreach ( array( 'claude-opus-4-1', 'Claude-Opus-5-5', ' claude-opus-5-5', 'claude-opus-5-5 ', 'Best', 'auto', '', 'best<script>', 1, true, null, array( 'claude-opus-5-5' ) ) as $bad ) {
					$out = $S::save( array( 'build_model' => $bad ) );
					truthy( is_wp_error( $out ) && 'Pick Claude Haiku 5.5, Claude Sonnet 5.5 or Claude Opus 5.5.' === ( $out->get_error_data()['fields']['build_model'] ?? '' ), 'build_model accepted ' . var_export( $bad, true ) );
				}
				foreach ( array( 'claude-haiku-4', 'Auto', 'automatic', '', 0, false, array() ) as $bad ) {
					$out = $S::save( array( 'edit_model' => $bad ) );
					truthy( is_wp_error( $out ) && 'Pick Automatic, Claude Haiku 5.5, Claude Sonnet 5.5 or Claude Opus 5.5.' === ( $out->get_error_data()['fields']['edit_model'] ?? '' ), 'edit_model accepted ' . var_export( $bad, true ) );
				}
				same( 'balanced', $S::build_model(), 'a refused value was stored' );
				same( '', $S::edit_model(), 'a refused value was stored' );
			}
		);
		check(
			'a stored value that is no model counts as the default, and is never sent',
			static function () use ( $S ): void {
				update_option( $S::OPTION, array( 'build_model' => 'claude-opus-4-1', 'edit_model' => 'ultra' ) );
				same( 'balanced', $S::build_model() );
				same( '', $S::edit_model() );
				fake_wp_reset();
			}
		);
		check(
			'a token stored by an older version (fast, balanced, best) still works: it reads as its model id and sends the same tier',
			static function () use ( $S ): void {
				foreach ( array( 'fast' => 'claude-haiku-5-5', 'balanced' => 'claude-sonnet-5-5', 'best' => 'claude-opus-5-5' ) as $token => $id ) {
					update_option( $S::OPTION, array( 'build_model' => $token, 'edit_model' => $token ) );
					same( $id, $S::get( 'build_model' ) );
					same( $id, $S::get( 'edit_model' ) );
					same( $token, $S::build_model() );
					same( $token, $S::edit_model() );
					same( $token, $S::tier( $id ) );
				}
				update_option( $S::OPTION, array( 'edit_model' => 'auto' ) );
				same( 'auto', $S::get( 'edit_model' ) );
				same( '', $S::edit_model() );
				fake_wp_reset();
			}
		);
		check(
			'the choices the screen shows: three models for a build, Automatic and three for edits, by name, each with a line, the defaults marked',
			static function () use ( $S ): void {
				$choices = $S::model_choices();
				same( $S::BUILD_MODELS, array_column( $choices['build'], 'value' ) );
				same( $S::EDIT_MODELS, array_column( $choices['edit'], 'value' ) );
				same( array( 'Claude Haiku 5.5', 'Claude Sonnet 5.5', 'Claude Opus 5.5' ), array_column( $choices['build'], 'name' ) );
				foreach ( array_merge( $choices['build'], $choices['edit'] ) as $one ) {
					truthy( '' !== $one['name'] && '' !== $one['note'], 'a choice without words: ' . $one['value'] );
				}
				same( array( 'claude-sonnet-5-5' ), array_column( array_filter( $choices['build'], static fn( $one ) => ! empty( $one['default'] ) ), 'value' ) );
				same( array( 'auto' ), array_column( array_filter( $choices['edit'], static fn( $one ) => ! empty( $one['default'] ) ), 'value' ) );
				same( array_keys( $S::MODEL_TIERS ), $S::BUILD_MODELS, 'the map and the list differ' );
			}
		);
		check(
			'export carries the two settings, import brings them back, reset returns to Balanced and Automatic',
			static function () use ( $S ): void {
				$S::save( array( 'build_model' => 'claude-opus-5-5', 'edit_model' => 'claude-sonnet-5-5' ) );
				$file = (string) json_encode( $S::export() );
				$S::reset();
				same( 'balanced', $S::build_model() );
				$in = $S::import( $file );
				truthy( ! is_wp_error( $in ), 'the file was refused' );
				same( 'best', $S::build_model() );
				same( 'balanced', $S::edit_model() );
				$bad = json_decode( $file, true );
				$bad['settings']['build_model'] = 'claude-opus-4-1';
				truthy( is_wp_error( $S::import( (string) json_encode( $bad ) ) ), 'a file with an unknown model was imported' );
				// A file of an older version carries tokens: it is imported, as model ids.
				$old = json_decode( $file, true );
				$old['settings']['build_model'] = 'fast';
				truthy( ! is_wp_error( $S::import( (string) json_encode( $old ) ) ), 'an older file was refused' );
				same( 'claude-haiku-5-5', $S::get( 'build_model' ) );
				$S::save( array( 'build_model' => 'claude-opus-5-5' ) );
				same( 'best', $S::build_model(), 'a refused file changed the setting' );
				$S::reset();
				same( 'balanced', $S::build_model() );
				same( '', $S::edit_model() );
			}
		);
		check(
			'an edit request carries the token under `model`, inside the signed body; Automatic sends no `model` at all',
			static function () use ( $S, $KEY ): void {
				// The connection as WPBun AI Builder Pro stores it (the free plugin reads it, and runs without Pro).
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'site_id' => 'site-1234', 'site_key' => $KEY ) );
				$GLOBALS['fake_http_answer'] = answer( 200, array( 'v' => 1, 'status' => 'done', 'reply' => 'ok', 'instructions' => array() ) );
				$sent = static function (): array {
					$GLOBALS['fake_http'] = array();
					WPBun_AI_Builder_Wpbun_Client::edit( array( 'v' => 1, 'message' => 'Make the heading shorter' ) );
					same( 1, count( $GLOBALS['fake_http'] ), 'requests' );

					return $GLOBALS['fake_http'][0];
				};
				$auto = $sent();
				same( false, array_key_exists( 'model', json_decode( $auto['args']['body'], true ) ), 'Automatic sent a model' );
				foreach ( array( 'claude-haiku-5-5' => 'fast', 'claude-sonnet-5-5' => 'balanced', 'claude-opus-5-5' => 'best' ) as $id => $token ) {
					$S::save( array( 'edit_model' => $id ) );
					$one  = $sent();
					$body = json_decode( $one['args']['body'], true );
					same( $token, $body['model'] ?? null );
					same( 'Make the heading shorter', $body['message'] );
					$time = (int) $one['args']['headers']['X-WPBun-Timestamp'];
					// The connection may be the one of wp-config.php by now (the group above): its own id and key.
					$link = WPBun_AI_Builder_Wpbun_Client::connection();
					same( WPBun_AI_Builder_Wpbun_Client::sign( $link['site_key'], $link['site_id'], $time, $one['args']['body'] ), $one['args']['headers']['X-WPBun-Signature'], 'the token is not under the signature' );
				}
				// A caller cannot slip a model id past the setting: the setting's token replaces it.
				$GLOBALS['fake_http'] = array();
				WPBun_AI_Builder_Wpbun_Client::edit( array( 'v' => 1, 'message' => 'x', 'model' => 'claude-opus-5-5' ) );
				same( 'best', json_decode( $GLOBALS['fake_http'][0]['args']['body'], true )['model'] );
				$S::reset();
			}
		);
		check(
			'an edit WPBun answered without a usable body is WPBun\'s fault, not "could not be reached"; 401 is "not connected"',
			static function () use ( $KEY ): void {
				// The connection as WPBun AI Builder Pro stores it (the free plugin reads it, and runs without Pro).
				update_option( WPBun_AI_Builder_Wpbun_Client::OPTION, array( 'site_id' => 'site-1234', 'site_key' => $KEY ) );
				$cases = array(
					array( 404, array( 'message' => '' ), 'wpbun_wpbun_error' ),
					array( 503, array( 'message' => 'Service Unavailable' ), 'wpbun_wpbun_error' ),
					array( 401, array( 'message' => 'Unauthenticated.' ), 'wpbun_not_connected' ),
				);
				foreach ( $cases as $case ) {
					$GLOBALS['fake_http_answer'] = answer( $case[0], $case[1] );
					$got                         = WPBun_AI_Builder_Wpbun_Client::edit( array( 'v' => 1, 'message' => 'x' ) );
					same( $case[2], is_wp_error( $got ) ? $got->get_error_code() : 'no error', 'HTTP ' . $case[0] );
				}
				$GLOBALS['fake_http_answer'] = new WP_Error( 'http_request_failed', 'cURL error 7: Failed to connect' );
				same( 'wpbun_unreachable', WPBun_AI_Builder_Wpbun_Client::edit( array( 'v' => 1, 'message' => 'x' ) )->get_error_code(), 'no answer at all' );
				// The chat's sentence for it names WPBun, not the site's internet.
				require_once wpbun_plugin_class_file( 'edit-chat' );
				truthy( false !== strpos( WPBun_AI_Builder_Edit_Chat::sentence( 'wpbun_error' ), 'WPBun' ) && false === strpos( WPBun_AI_Builder_Edit_Chat::sentence( 'wpbun_error' ), 'internet' ), 'the sentence' );
			}
		);
		check(
			'a build\'s copy request carries the build token, and another quality is another kept copy',
			static function () use ( $S ): void {
				foreach ( array( 'design', 'designs', 'design-sources', 'own-content', 'scratch', 'ai-copy' ) as $name ) {
					require_once wpbun_plugin_class_file( $name );
				}
				$brief = array(
					'design'      => 'no-such-design',
					'name'        => 'Brightline Plumbing',
					'business'    => array( 'label' => 'Plumber' ),
					'description' => 'A family plumber in Cedar Falls since 2012.',
					'language'    => 'en',
					'services'    => array( 'Boiler servicing', 'Drain unblocking' ),
					'contact'     => array( 'city' => 'Cedar Falls' ),
				);
				$payload = WPBun_AI_Builder_Ai_Copy::payload( $brief );
				same( 'balanced', $payload['model'], 'the default' );
				$balanced = WPBun_AI_Builder_Ai_Copy::key( $brief );
				foreach ( array( 'fast', 'best' ) as $token ) {
					$S::save( array( 'build_model' => $token ) );
					same( $token, WPBun_AI_Builder_Ai_Copy::payload( $brief )['model'] );
					truthy( $balanced !== WPBun_AI_Builder_Ai_Copy::key( $brief ), 'the copy kept for Balanced would be served for ' . $token );
				}
				// The edit setting is not the build's.
				$S::save( array( 'build_model' => 'fast', 'edit_model' => 'best' ) );
				same( 'fast', WPBun_AI_Builder_Ai_Copy::payload( $brief )['model'] );
				truthy( 0 === preg_match( '/claude-|opus|sonnet|haiku/i', (string) json_encode( WPBun_AI_Builder_Ai_Copy::payload( $brief ) ) ), 'a model name is in the request' );
				$S::reset();
			}
		);
	}
);

group(
	'settings without the WPBun account: no Connection tab, no account routes, nothing signed',
	static function (): void {
		check(
			'the account adds the Connection tab first, its view, its routes and its status; without it the screen starts at AI',
			static function (): void {
				fake_wp_reset();
				$GLOBALS['fake_wp']['caps'] = array( 'manage_options' );
				// With WPBun AI Builder Pro the Connection tab is first; the free plugin alone has none of these hooks.
				$pro = wpbun_test_with_pro();
				same( $pro ? 'connection' : 'ai', array_key_first( WPBun_AI_Builder_Settings_Page::tabs() ) );
				same( $pro ? 'connection' : 'ai', WPBun_AI_Builder_Settings_Page::tab() );
				$names = array( WPBun_AI_Builder_Settings_Page::TABS_FILTER, 'wpbun_ai_builder_settings_view', 'wpbun_ai_builder_settings_routes', WPBun_AI_Builder_Account_Status::FILTER );
				$kept  = array();
				foreach ( $names as $name ) {
					$kept[ $name ] = $GLOBALS['fake_wp']['hooks'][ $name ] ?? null;
					unset( $GLOBALS['fake_wp']['hooks'][ $name ] );
				}
				try {
					same( array( 'ai', 'editor', 'about' ), array_keys( WPBun_AI_Builder_Settings_Page::tabs() ) );
					same( 'ai', WPBun_AI_Builder_Settings_Page::tab() );
					// What the screen shows: the view() filter has nothing to add (view() itself needs a design and a theme).
					same( false, has_filter( 'wpbun_ai_builder_settings_view' ), 'the account view is still hooked' );
					// `account` is the site connection itself (here the one wp-config.php sets); signing and connecting are
					// the account's.
					$status = WPBun_AI_Builder_Account_Status::get();
					same( array( null !== WPBun_AI_Builder_Wpbun_Client::connection(), false, '' ), array( $status['account'], $status['signed'], $status['connect_url'] ) );
					$GLOBALS['fake_routes'] = array();
					WPBun_AI_Builder_Settings_Rest::register();
					same( 8, count( $GLOBALS['fake_routes'] ), 'the routes of the plugin itself (with the free AI\'s three)' );
				} finally {
					foreach ( $kept as $name => $hooks ) {
						if ( null !== $hooks ) {
							$GLOBALS['fake_wp']['hooks'][ $name ] = $hooks;
						}
					}
				}
				// The account's Connect address in the status: settings-ai-card-group.php ("the Connect address").
				truthy( ! $pro || has_filter( WPBun_AI_Builder_Account_Status::FILTER ), 'the account status is not hooked again' );
				fake_wp_reset();
			}
		);
	}
);

require __DIR__ . '/settings-shell-group.php';

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . ' failed' . "\n";
if ( $failed !== array() ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
