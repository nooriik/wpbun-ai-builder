<?php
/**
 * own-key.php: the key kept on the site (encrypted, autoload off, a hint only), and the consent before anything is
 * sent to WPBun.
 */

group(
	'the key on the site: encrypted with a key from the salts, autoload off, only a hint shown',
	static function (): void {
		check(
			'a saved key reads back the same, and the option holds no part of it in plain text',
			static function (): void {
				own_fresh();
				$key = own_test_key( 'WxYz' );
				same( true, WPBun_AI_Builder_Own_Key::store( $key ) );
				same( $key, WPBun_AI_Builder_Own_Key::key(), 'round trip' );
				$raw = serialize( get_option( WPBun_AI_Builder_Options::OWN_KEY ) ); // phpcs:ignore
				truthy( false === strpos( $raw, $key ), 'the key is in the option' );
				truthy( false === strpos( $raw, substr( $key, 7, 24 ) ), 'a part of the key is in the option' );
				same( 'sk-ant-…WxYz', get_option( WPBun_AI_Builder_Options::OWN_KEY )['hint'] );
				same( false, $GLOBALS['fake_autoload'][ WPBun_AI_Builder_Options::OWN_KEY ] ?? false, 'autoload' );
				truthy( in_array( WPBun_AI_Builder_Options::OWN_KEY, WPBun_AI_Builder_Options::not_autoloaded(), true ), 'not on the list kept out of autoload' );
			}
		);
		check(
			'each save uses a new nonce; other salts cannot read the key; a changed box reads as no key',
			static function (): void {
				own_fresh();
				$key = own_test_key();
				WPBun_AI_Builder_Own_Key::store( $key );
				$first = get_option( WPBun_AI_Builder_Options::OWN_KEY )['box'];
				WPBun_AI_Builder_Own_Key::store( $key );
				truthy( $first !== get_option( WPBun_AI_Builder_Options::OWN_KEY )['box'], 'the same box twice' );
				$GLOBALS['fake_salt'] = 'two';
				same( '', WPBun_AI_Builder_Own_Key::key(), 'read with other salts' );
				same( false, WPBun_AI_Builder_Own_Key::view()['saved'], 'shown as saved' );
				$GLOBALS['fake_salt'] = 'one';
				same( $key, WPBun_AI_Builder_Own_Key::key() );
				$stored        = get_option( WPBun_AI_Builder_Options::OWN_KEY );
				$stored['box'] = base64_encode( str_repeat( 'x', 60 ) );
				update_option( WPBun_AI_Builder_Options::OWN_KEY, $stored );
				same( '', WPBun_AI_Builder_Own_Key::key(), 'a changed box' );
			}
		);
		check(
			'only the shape of a Claude key is stored; Remove forgets it',
			static function (): void {
				own_fresh();
				foreach ( array( '', 'sk-ant-short', 'sk-' . 'ant-' . str_repeat( 'a', 30 ) . ' x', 'sk-' . 'other-' . str_repeat( 'a', 30 ) ) as $bad ) {
					truthy( is_wp_error( WPBun_AI_Builder_Own_Key::store( $bad ) ), var_export( $bad, true ) . ' was stored' );
				}
				same( array(), $GLOBALS['fake_wp']['options'], 'something was stored' );
				WPBun_AI_Builder_Own_Key::store( own_test_key() );
				WPBun_AI_Builder_Own_Key::remove();
				same( '', WPBun_AI_Builder_Own_Key::key() );
				same( false, get_option( WPBun_AI_Builder_Options::OWN_KEY ), 'the option is still there' );
			}
		);
		check(
			'the card, the REST answers and the Settings script data hold the hint, never the key',
			static function (): void {
				own_fresh();
				$key  = own_test_key( 'AbCd' );
				$done = own_save( $key );
				truthy( $done instanceof WP_REST_Response, 'not saved: ' . ( is_wp_error( $done ) ? $done->get_error_message() : '' ) );
				$answers = array( $done->get_data(), WPBun_AI_Builder_Settings_Own_Key::view() );
				$GLOBALS['fake_http_answer'] = answer( 422, array( 'code' => 'bad_request' ) );
				$answers[]                   = WPBun_AI_Builder_Settings_Own_Key::test()->get_data();
				foreach ( $answers as $n => $data ) {
					$json = (string) json_encode( $data, JSON_UNESCAPED_UNICODE );
					truthy( false === strpos( $json, $key ) && false === strpos( $json, substr( $key, 7, 24 ) ), 'answer ' . $n . ' holds the key' );
				}
				same( 'sk-ant-…AbCd', $answers[1]['hint'] );
				same( true, $answers[1]['saved'] );
				// The Settings screen's script data is view() (Settings_Page::assets): the free part of it is this view.
				$page = (string) file_get_contents( wpbun_plugin_class_file( 'settings-page' ) );
				truthy( false !== strpos( $page, "'own_key'    => WPBun_AI_Builder_Settings_Own_Key::view()," ), 'the screen does not show the card\'s view' );
				$card = (string) file_get_contents( wpbun_plugin_dir() . '/assets/src/settings/card-own-key.js' );
				truthy( false !== strpos( $card, "input.value = '';" ) && false !== strpos( $card, "type: 'password'" ), 'the field keeps the key' );
			}
		);
		check(
			'without sodium nothing is stored and nothing is sent',
			static function (): void {
				own_fresh();
				$code = (string) file_get_contents( wpbun_plugin_class_file( 'own-key' ) );
				truthy( false !== strpos( $code, "function_exists( 'sodium_crypto_secretbox' )" ), 'no sodium check' );
				$save = (string) file_get_contents( wpbun_plugin_class_file( 'settings-own-key' ) );
				truthy( strpos( $save, 'can_store()' ) < strpos( $save, 'Free_Site::register()' ), 'the site registers before the sodium check' );
			}
		);
	}
);

group(
	'consent: nothing goes to WPBun before the owner saves the key',
	static function (): void {
		check(
			'the card says what is sent and links WPBun\'s privacy page, from one constant',
			static function (): void {
				own_fresh();
				$view = WPBun_AI_Builder_Settings_Own_Key::view();
				same( 'https://wpbun.com/privacy', $view['privacy_url'] );
				same( WPBun_AI_Builder_Free_Site::PRIVACY_URL, $view['privacy_url'] );
				same( 'Saving your key registers this site with WPBun (its address and name). When you use AI, this site sends WPBun your business details or the page text you ask about, with your Claude key for that one request. WPBun passes them to Anthropic and does not keep your key.', $view['consent'] );
				same( array( false, false ), array( $view['saved'], $view['registered'] ) );
			}
		);
		check(
			'reading the screen, testing, editing and building send nothing before the save',
			static function (): void {
				own_fresh();
				WPBun_AI_Builder_Settings_Own_Key::view();
				WPBun_AI_Builder_Account_Status::get();
				same( 'needs_key', WPBun_AI_Builder_Wpbun_Client::test()['code'] );
				same( 'wpbun_needs_key', WPBun_AI_Builder_Wpbun_Client::edit( array( 'v' => 1 ) )->get_error_code() );
				same( 'wpbun_needs_key', WPBun_AI_Builder_Wpbun_Client::copy( array( 'v' => 1, 'mode' => 'build' ) )->get_error_code() );
				same( false, WPBun_AI_Builder_Ai_Copy::available() );
				same( array(), $GLOBALS['fake_http'], 'a request went out' );
			}
		);
		check(
			'a refused key sends nothing either',
			static function (): void {
				own_fresh();
				$no = own_save( 'sk-ant-short' );
				truthy( is_wp_error( $no ) && isset( $no->get_error_data()['fields']['own_key'] ), 'not marked on the field' );
				same( array(), $GLOBALS['fake_http'] );
				same( array(), $GLOBALS['fake_wp']['options'] );
			}
		);
		check(
			'the save registers the site once (unsigned, the address and the name), autoload off, apart from the account',
			static function (): void {
				own_fresh();
				$key = own_test_key();
				truthy( own_save( $key ) instanceof WP_REST_Response, 'not saved' );
				same( 1, count( $GLOBALS['fake_http'] ), 'requests' );
				$sent = $GLOBALS['fake_http'][0];
				same( 'https://app.wpbun.com/api/wordpress-builder/v1/register', $sent['url'] );
				same( array( 'v' => 1, 'site_url' => 'https://shop.example.com', 'site_name' => 'Corner Shop' ), json_decode( $sent['args']['body'], true ) );
				$headers = own_headers( $sent );
				truthy( ! isset( $headers['x-wpbun-signature'] ) && ! isset( $headers['x-wpbun-own-key'] ), 'the registration is signed or carries the key' );
				truthy( false === strpos( (string) json_encode( $sent ), $key ), 'the key went with the registration' );
				same( 0, $sent['args']['redirection'] );
				$stored = get_option( WPBun_AI_Builder_Options::FREE_SITE );
				same( array( 'wpf_abcdefghijklmnopqrstuvwx', 'free' ), array( $stored['site_id'], $stored['kind'] ) );
				same( false, $GLOBALS['fake_autoload'][ WPBun_AI_Builder_Options::FREE_SITE ] ?? false, 'autoload' );
				same( false, get_option( WPBun_AI_Builder_Options::CONNECTION ), 'the account connection was written' );
				// A second save (another key) keeps the registration.
				truthy( own_save( own_test_key() ) instanceof WP_REST_Response, 'second save' );
				same( 1, count( $GLOBALS['fake_http'] ), 'registered twice' );
			}
		);
		check(
			'WPBun down or busy: nothing is stored, and the sentence says what to do',
			static function (): void {
				own_fresh();
				$GLOBALS['fake_http_answer'] = answer( 429, array( 'message' => 'Too many' ) );
				$no                          = own_save( own_test_key() );
				truthy( is_wp_error( $no ) && false !== strpos( $no->get_error_message(), 'Try again in an hour' ), 'busy' );
				$GLOBALS['fake_http_answer'] = new WP_Error( 'http_request_failed', 'down' );
				$no                          = own_save( own_test_key() );
				truthy( is_wp_error( $no ) && false !== strpos( $no->get_error_message(), 'could not be reached' ), 'down' );
				$GLOBALS['fake_http_answer'] = answer( 200, array( 'status' => 'registered', 'site_id' => 'x', 'site_key' => 'short' ) );
				truthy( is_wp_error( own_save( own_test_key() ) ), 'a bad answer was kept' );
				same( false, get_option( WPBun_AI_Builder_Options::OWN_KEY ), 'a key was stored' );
				same( false, get_option( WPBun_AI_Builder_Options::FREE_SITE ), 'a registration was stored' );
			}
		);
		check(
			'uninstall removes the key and the registration, and nothing else of the site',
			static function (): void {
				$file = (string) file_get_contents( wpbun_plugin_dir() . '/uninstall.php' );
				same( 2, substr_count( $file, 'delete_option(' ) );
				truthy( false !== strpos( $file, 'delete_option( WPBun_AI_Builder_Options::OWN_KEY );' ) && false !== strpos( $file, 'delete_option( WPBun_AI_Builder_Options::FREE_SITE );' ), 'the two options' );
			}
		);
	}
);
