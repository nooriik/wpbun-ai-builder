<?php
/**
 * own-key.php: "Get Free WPBun Pro": the menu's last entry with its screen, the wizard's card, the one notice on the
 * Plugins screen, and all of it gone while Pro is active (the filter WPBun_AI_Builder_Pro_Offer::FILTER).
 */

/** Run a test with Pro said to be active, as WPBun_AI_Builder_Account_Boot says it. */
function own_with_pro( callable $test ): void {
	add_filter( WPBun_AI_Builder_Pro_Offer::FILTER, '__return_false' );
	try {
		$test();
	} finally {
		unset( $GLOBALS['fake_wp']['hooks'][ WPBun_AI_Builder_Pro_Offer::FILTER ] );
	}
}

group(
	'Get Free WPBun Pro: the menu entry and its screen',
	static function (): void {
		check(
			'by default the last entry of the menu, in the accent colour, opening the screen',
			static function (): void {
				own_fresh();
				WPBun_AI_Builder_Get_Pro_Screen::menu();
				same( 1, count( $GLOBALS['fake_submenu'] ) );
				$entry = $GLOBALS['fake_submenu'][0];
				same( array( WPBun_AI_Builder_Admin::PAGE, 'Get Free WPBun Pro', 'wpbun-ai-builder-get-pro' ), array( $entry[0], $entry[1], $entry[4] ) );
				truthy( false !== strpos( $entry[2], 'color:#f0b849' ) && false !== strpos( $entry[2], '>Get Free WPBun Pro<' ), 'the accent colour: ' . $entry[2] );
				$boot = (string) file_get_contents( wpbun_plugin_class_file( 'get-pro-screen' ) );
				truthy( false !== strpos( $boot, "add_action( 'admin_menu', array( __CLASS__, 'menu' ), 90 );" ), 'not after every other entry' );
				$html = WPBun_AI_Builder_Get_Pro_Screen::html();
				foreach ( array( 'All templates', 'Add-ons', 'Your Claude key kept on WPBun, not on this site', 'AI credits, later', 'Free now with a WPBun account. $39 later.', 'Create your free WPBun account', 'href="https://app.wpbun.com/wordpress/pro"' ) as $words ) {
					truthy( false !== strpos( $html, $words ), 'the screen does not say ' . $words );
				}
				same( 'https://app.wpbun.com/wordpress/pro', WPBun_AI_Builder_Pro_Offer::URL );
			}
		);
		check(
			'absent while Pro is active; Pro\'s account boot says so',
			static function (): void {
				own_fresh();
				own_with_pro(
					static function (): void {
						WPBun_AI_Builder_Get_Pro_Screen::menu();
						same( array(), $GLOBALS['fake_submenu'], 'the entry' );
						same( false, WPBun_AI_Builder_Pro_Offer::shown() );
					}
				);
				// What Pro's account boot does is read only with Pro there (the free phase runs without its files).
				if ( wpbun_test_with_pro() ) {
					$boot = wpbun_plugin_source( 'account-boot' );
					truthy( false !== strpos( $boot, "add_filter( 'wpbun_ai_builder_show_get_pro', '__return_false' );" ), 'Pro does not hide the offer' );
				}
				same( 'wpbun_ai_builder_show_get_pro', WPBun_AI_Builder_Pro_Offer::FILTER );
			}
		);
		check(
			'the wizard\'s Welcome step has the same short card, and none while Pro is active',
			static function (): void {
				$view = (string) file_get_contents( wpbun_plugin_dir() . '/includes/wizard/views/welcome.php' );
				truthy( false !== strpos( $view, "<?php if ( ! empty( \$view['pro'] ) ) : ?>" ) && false !== strpos( $view, 'data-pro-card' ) && false !== strpos( $view, "esc_url( \$view['pro']['url'] )" ), 'the card' );
				$steps = (string) file_get_contents( wpbun_plugin_class_file( 'wizard-steps' ) );
				truthy( false !== strpos( $steps, "'pro'          => WPBun_AI_Builder_Pro_Offer::shown() ? array(" ), 'the card is not tied to the filter' );
			}
		);
	}
);

group(
	'Get Free WPBun Pro: one notice on the Plugins screen after activation, closed for good',
	static function (): void {
		check(
			'after activation, only on plugins.php, for the person who activated',
			static function (): void {
				own_fresh();
				$GLOBALS['pagenow'] = 'plugins.php';
				same( false, WPBun_AI_Builder_Pro_Notice::due(), 'before activation' );
				WPBun_AI_Builder_Pro_Notice::activated();
				same( true, WPBun_AI_Builder_Pro_Notice::due() );
				ob_start();
				WPBun_AI_Builder_Pro_Notice::render();
				$html = (string) ob_get_clean();
				truthy( false !== strpos( $html, 'is-dismissible' ) && false !== strpos( $html, 'page=wpbun-ai-builder-get-pro' ) && false !== strpos( $html, '_wpnonce=nonce' ), 'the notice: ' . $html );
				WPBun_AI_Builder_Pro_Notice::script();
				truthy( ! empty( $GLOBALS['fake_inline']['common'] ), 'the X does not close it for good' );
				foreach ( array( 'index.php', 'admin.php', 'edit.php', 'options-general.php' ) as $screen ) {
					$GLOBALS['pagenow'] = $screen;
					ob_start();
					WPBun_AI_Builder_Pro_Notice::render();
					same( '', (string) ob_get_clean(), $screen );
				}
				$GLOBALS['pagenow']         = 'plugins.php';
				$GLOBALS['fake_wp']['user'] = 2;
				same( false, WPBun_AI_Builder_Pro_Notice::due(), 'another person' );
				$GLOBALS['fake_wp']['user'] = 1;
				own_with_pro(
					static function (): void {
						same( false, WPBun_AI_Builder_Pro_Notice::due(), 'with Pro' );
					}
				);
			}
		);
		check(
			'Dismiss checks the nonce, then never again, also after another activation',
			static function (): void {
				own_fresh();
				$GLOBALS['pagenow'] = 'plugins.php';
				WPBun_AI_Builder_Pro_Notice::activated();
				$_GET = array( WPBun_AI_Builder_Pro_Notice::ARG => 'dismiss', '_wpnonce' => 'wrong' );
				try {
					WPBun_AI_Builder_Pro_Notice::dismiss();
					truthy( false, 'a wrong nonce passed' );
				} catch ( RuntimeException $e ) {
					same( 'bad nonce', $e->getMessage() );
				}
				same( true, WPBun_AI_Builder_Pro_Notice::due(), 'closed with a wrong nonce' );
				$_GET['_wpnonce'] = 'nonce';
				try {
					WPBun_AI_Builder_Pro_Notice::dismiss();
					truthy( false, 'no redirect' );
				} catch ( Own_Key_Redirect $e ) {
					same( 'https://shop.example.com/wp-admin/plugins.php', $e->getMessage() );
				}
				$_GET = array();
				same( false, WPBun_AI_Builder_Pro_Notice::due() );
				WPBun_AI_Builder_Pro_Notice::activated();
				same( false, WPBun_AI_Builder_Pro_Notice::due(), 'shown again after another activation' );
				same( 'dismissed', $GLOBALS['fake_umeta'][1][ WPBun_AI_Builder_Options::USER_PRO_NOTICE ] );
				$main = (string) file_get_contents( wpbun_plugin_dir() . '/wpbun-ai-builder.php' );
				truthy( false !== strpos( $main, "register_activation_hook( __FILE__, array( 'WPBun_AI_Builder_Pro_Notice', 'activated' ) );" ), 'not hooked to the activation' );
			}
		);
	}
);
