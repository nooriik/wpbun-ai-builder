<?php
/**
 * own-key.php: the AI requests of a free site (signed with its registration, the key in X-WPBun-Own-Key), the
 * account's connection winning, and what needs_key comes to.
 */

/** A free site with a saved key; the requests list emptied. */
function own_free_site( string $key ): void {
	own_fresh();
	own_save( $key );
	$GLOBALS['fake_http'] = array();
}

/** Whether a recorded request is signed for a site with a key and a context, as the client signs it. */
function own_signed( array $sent, string $site_id, string $site_key, string $context ): bool {
	$headers = own_headers( $sent );

	return ( $headers['x-wpbun-site'] ?? '' ) === $site_id
		&& hash_equals( WPBun_AI_Builder_Wpbun_Client::sign( $site_key, $site_id, (int) $headers['x-wpbun-timestamp'], (string) $sent['args']['body'], $context ), (string) $headers['x-wpbun-signature'] );
}

group(
	'requests of a free site: signed with its registration, the key in its own header',
	static function (): void {
		check(
			'edit and copy are signed with the free site id and key and carry X-WPBun-Own-Key; the body never holds the key',
			static function (): void {
				$key = own_test_key();
				own_free_site( $key );
				same( true, WPBun_AI_Builder_Wpbun_Client::ready() );
				same( true, WPBun_AI_Builder_Wpbun_Client::free() );
				same( true, WPBun_AI_Builder_Account_Status::get()['account'], 'Edit with AI shows the AI as ready' );
				same( true, WPBun_AI_Builder_Ai_Copy::available(), 'the wizard offers the AI' );
				$GLOBALS['fake_http_answer'] = answer( 200, array( 'status' => 'done', 'reply' => 'ok', 'instructions' => array() ) );
				WPBun_AI_Builder_Wpbun_Client::edit( array( 'v' => 1, 'message' => 'Hi' ) );
				WPBun_AI_Builder_Wpbun_Client::copy( array( 'v' => 1, 'mode' => 'build' ) );
				same( 2, count( $GLOBALS['fake_http'] ) );
				$site = 'wpf_abcdefghijklmnopqrstuvwx';
				$sk   = str_repeat( 'k', 64 );
				same( 'https://app.wpbun.com/api/wordpress-builder/v1/edit', $GLOBALS['fake_http'][0]['url'] );
				same( 'https://app.wpbun.com/api/wordpress-builder/v1/copy', $GLOBALS['fake_http'][1]['url'] );
				truthy( own_signed( $GLOBALS['fake_http'][0], $site, $sk, WPBun_AI_Builder_Wpbun_Client::CONTEXT ), 'edit is not signed as the client signs' );
				truthy( own_signed( $GLOBALS['fake_http'][1], $site, $sk, WPBun_AI_Builder_Wpbun_Client::COPY_CONTEXT ), 'copy is not signed as the client signs' );
				foreach ( $GLOBALS['fake_http'] as $sent ) {
					same( $key, own_headers( $sent )['x-wpbun-own-key'] ?? null, 'the own key header' );
					truthy( false === strpos( (string) $sent['args']['body'], $key ), 'the body holds the key' );
				}
			}
		);
		check(
			'Test sends {"v":1,"test":true} to /edit, signed, with the key, and says connected or what is wrong',
			static function (): void {
				$key = own_test_key();
				own_free_site( $key );
				$cases = array(
					array( answer( 422, array( 'code' => 'bad_request' ) ), 'connected', 'success' ),
					array( answer( 402, array( 'code' => 'needs_key' ) ), 'needs_key', 'error' ),
					array( answer( 422, array( 'code' => 'own_key_rejected' ) ), 'key_problem', 'error' ),
					array( new WP_Error( 'http_request_failed', 'cURL error 28: timed out' ), 'timeout', 'error' ),
				);
				foreach ( $cases as $case ) {
					$GLOBALS['fake_http']        = array();
					$GLOBALS['fake_http_answer'] = $case[0];
					$data                        = WPBun_AI_Builder_Settings_Own_Key::test()->get_data();
					same( array( $case[1], $case[2] ), array( $data['code'], $data['tone'] ), $case[1] );
					same( array( 'v' => 1, 'test' => true ), json_decode( $GLOBALS['fake_http'][0]['args']['body'], true ) );
					same( $key, own_headers( $GLOBALS['fake_http'][0] )['x-wpbun-own-key'] ?? null );
				}
				// WPBun does not know the site any more: the registration is forgotten, the next save registers again.
				$GLOBALS['fake_http_answer'] = answer( 401, array( 'code' => 'not_connected' ) );
				same( 'rejected', WPBun_AI_Builder_Settings_Own_Key::test()->get_data()['code'] );
				same( false, get_option( WPBun_AI_Builder_Options::FREE_SITE ) );
			}
		);
		check(
			'the account connection wins: its id signs, the local key is not sent',
			static function (): void {
				$key = own_test_key();
				own_free_site( $key );
				update_option(
					WPBun_AI_Builder_Options::CONNECTION,
					array(
						'endpoint' => 'https://app.wpbun.com',
						'site_id'  => 'acct-site',
						'site_key' => str_repeat( 'a', 48 ),
					)
				);
				same( false, WPBun_AI_Builder_Wpbun_Client::free() );
				$GLOBALS['fake_http_answer'] = answer( 200, array( 'status' => 'done', 'reply' => 'ok', 'instructions' => array() ) );
				WPBun_AI_Builder_Wpbun_Client::edit( array( 'v' => 1, 'message' => 'Hi' ) );
				WPBun_AI_Builder_Wpbun_Client::copy( array( 'v' => 1, 'mode' => 'build' ) );
				foreach ( $GLOBALS['fake_http'] as $sent ) {
					same( 'acct-site', own_headers( $sent )['x-wpbun-site'] ?? null );
					same( false, isset( own_headers( $sent )['x-wpbun-own-key'] ), 'the local key went with an account request' );
					truthy( false === strpos( (string) json_encode( $sent ), $key ), 'the local key went out' );
				}
			}
		);
		check(
			'the transport filter is checked like the plugin\'s own route',
			static function (): void {
				own_free_site( own_test_key() );
				add_filter(
					WPBun_AI_Builder_Ai_Transport::FILTER,
					static function ( $route ) {
						return is_array( $route ) ? array( 'endpoint' => 'http://evil.example.com' ) + $route : $route;
					}
				);
				try {
					same( null, WPBun_AI_Builder_Ai_Transport::get(), 'a plain http address was taken' );
					same( false, WPBun_AI_Builder_Wpbun_Client::ready() );
				} finally {
					unset( $GLOBALS['fake_wp']['hooks'][ WPBun_AI_Builder_Ai_Transport::FILTER ] );
				}
				truthy( null !== WPBun_AI_Builder_Ai_Transport::get(), 'the route is gone' );
			}
		);
	}
);

group(
	'needs_key: a plain sentence and the way to Settings > AI',
	static function (): void {
		check(
			'copy: 402 needs_key is its own error; the build screen, the logo and the chat say to add the key',
			static function (): void {
				own_free_site( own_test_key() );
				$GLOBALS['fake_http_answer'] = answer( 402, array( 'v' => 1, 'status' => 'failed', 'code' => 'needs_key' ) );
				$no                          = WPBun_AI_Builder_Wpbun_Client::copy( array( 'v' => 1, 'mode' => 'build' ) );
				same( 'wpbun_needs_key', $no->get_error_code() );
				truthy( false !== strpos( WPBun_AI_Builder_Ai_Copy::message( $no ), 'Settings > AI' ), 'the build screen' );
				truthy( false !== strpos( WPBun_AI_Builder_Ai_Logo::message( $no ), 'Settings > AI' ), 'the logo' );
				same( 'Add your Claude API key in WPBun AI Builder > Settings > AI. Then send your message again.', WPBun_AI_Builder_Edit_Chat::sentence( 'needs_key' ) );
				// Without an account there are no credits to switch to: the refused-key sentence does not offer them.
				truthy( false === strpos( WPBun_AI_Builder_Edit_Chat::sentence( 'own_key_rejected' ), 'credits' ), 'credits offered on a free site' );
				truthy( false === strpos( WPBun_AI_Builder_Ai_Copy::message( new WP_Error( 'wpbun_own_key', '', array( 'code' => 'own_key_rejected' ) ) ), 'credits' ), 'credits offered by the build' );
			}
		);
		check(
			'the chat\'s failed answer links to Settings > AI for an administrator; Edit with AI and the wizard say add your key',
			static function (): void {
				own_fresh();
				same( 'https://shop.example.com/wp-admin/admin.php?page=wpbun-ai-builder-settings&tab=ai', WPBun_AI_Builder_Settings::key_url() );
				$GLOBALS['fake_wp']['caps'] = array( 'edit_pages' );
				same( '', WPBun_AI_Builder_Settings::key_url(), 'an editor' );
				$chat = (string) file_get_contents( wpbun_plugin_class_file( 'edit-chat' ) );
				truthy( false !== strpos( $chat, "\$out['key_url'] = '' !== \$settings ? \$settings::key_url() : '';" ), 'the chat answer has no link' );
				$messages = (string) file_get_contents( wpbun_plugin_dir() . '/assets/src/edit-screen/chat-messages.js' );
				truthy( false !== strpos( $messages, "__( 'Open Settings > AI', D )" ), 'the chat draws no link' );
				$state = (string) file_get_contents( wpbun_plugin_class_file( 'edit-state' ) );
				truthy( false !== strpos( $state, "'key_url'   => '' !== \$settings ? \$settings::key_url() : ''," ), 'Edit with AI has no key address' );
				$steps = (string) file_get_contents( wpbun_plugin_class_file( 'wizard-steps' ) );
				truthy( false !== strpos( $steps, "WPBun_AI_Builder_Settings_Page::url( 'ai' )" ), 'the wizard does not link Settings > AI' );
			}
		);
	}
);
