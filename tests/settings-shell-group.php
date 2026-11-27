<?php
/**
 * Part of tests/settings.php: the parts of the screens' shell that are plain PHP. While another SEO plugin is
 * active, the SEO screen says what to do about it.
 */

defined( 'WPBUN_AI_BUILDER_VERSION' ) || exit( 1 );

// The strip above the bar is WPBun AI Builder Pro's: loaded in the Pro phase only.
wpbun_plugin_require_present( array( 'ui', 'ui-notice', 'ui-shell', 'seo-other-plugin', 'seo', 'seo-screen', 'wizard', 'mcp-screen', 'admin-welcome', 'admin-strip', 'admin-look', 'preview-frame' ) );

// What the welcome banner and the strip need of WordPress and the WordPress in memory does not have.
defined( 'DAY_IN_SECONDS' ) || define( 'DAY_IN_SECONDS', 86400 );
if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( $action = -1 ) {
		return 'n' . substr( md5( $action . '|' . get_current_user_id() ), 0, 9 );
	}
	function wp_verify_nonce( $nonce, $action = -1 ) {
		return wp_create_nonce( $action ) === $nonce ? 1 : false;
	}
}
if ( ! function_exists( 'wp_nonce_field' ) ) {
	function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) {
		return '<input type="hidden" name="' . $name . '" value="' . wp_create_nonce( $action ) . '">' . ( $referer ? '<input type="hidden" name="_wp_http_referer" value="/wp-admin/">' : '' );
	}
}
if ( ! function_exists( 'plugins_url' ) ) {
	function plugins_url( $path = '', $plugin = '' ) {
		return 'https://shop.example.com/wp-content/plugins/wpbun-ai-builder/' . ltrim( (string) $path, '/' );
	}
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = '' ) {
		return esc_html( $text );
	}
}
if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text, $domain = '' ) {
		return esc_attr( $text );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
defined( 'WPBUN_AI_BUILDER_DIR' ) || define( 'WPBUN_AI_BUILDER_DIR', dirname( __DIR__ ) . '/wpbun-ai-builder' );
defined( 'WPBUN_AI_BUILDER_FILE' ) || define( 'WPBUN_AI_BUILDER_FILE', dirname( __DIR__ ) . '/wpbun-ai-builder/wpbun-ai-builder.php' );

group(
	'the SEO screen while another SEO plugin is active',
	static function (): void {
		fake_wp_reset();
		check(
			'no other SEO plugin: no notice',
			static function (): void {
				same( '', WPBun_AI_Builder_Seo_Screen::other_plugin_notice(), 'notice' );
			}
		);
		check(
			'the notice names the plugin, says what to do, and offers Plugins to a user who may switch plugins',
			static function (): void {
				add_filter(
					'wpbun_ai_builder_seo_other_plugin',
					static function () {
						return 'All in One SEO';
					}
				);
				$html = WPBun_AI_Builder_Seo_Screen::other_plugin_notice();
				truthy( false !== strpos( $html, 'All in One SEO is active' ), 'the title' );
				truthy( false !== strpos( $html, 'are not used while it is on. Deactivate All in One SEO to use them.' ), 'the sentence' );
				truthy( false !== strpos( $html, 'data-tone="warning"' ), 'the warning Alert' );
				truthy( false !== strpos( $html, 'Go to Plugins' ) && false !== strpos( $html, 'wp-admin/plugins.php' ), 'the button' );
				truthy( false === strpos( $html, 'handles SEO on this site' ), 'the old sentence' );
			}
		);
		check(
			'a user who may not switch plugins gets no button',
			static function (): void {
				$GLOBALS['fake_wp']['caps'] = array( 'manage_options' );
				$html                       = WPBun_AI_Builder_Seo_Screen::other_plugin_notice();
				truthy( false !== strpos( $html, 'Deactivate All in One SEO' ), 'the sentence' );
				truthy( false === strpos( $html, 'Go to Plugins' ) && false === strpos( $html, 'plugins.php' ), 'the button is shown' );
				fake_wp_reset();
			}
		);
		check(
			'every other place says the same thing in its own words',
			static function (): void {
				$code = (string) file_get_contents( wpbun_plugin_class_file( 'mcp-tools-seo' ) );
				truthy( false !== strpos( $code, "Ask the owner to deactivate ' . \$other . ' to use these settings." ), 'MCP answer' );
				foreach ( array( 'edit-seo/tab-site.js', 'edit-seo/tab-page.js', 'edit-seo/tab-check.js', 'editor-seo-panel/editor-seo-panel.js' ) as $file ) {
					$js = (string) file_get_contents( dirname( __DIR__ ) . '/wpbun-ai-builder/assets/src/' . $file );
					truthy( false !== strpos( $js, " is active" ) && false !== strpos( $js, 'Deactivate \' + ' ), $file . ' does not say to deactivate' );
					truthy( false === strpos( $js, 'handles SEO on this site' ), $file . ' has the old sentence' );
				}
			}
		);
	}
);

group(
	'filter tabs: one size whether picked or not',
	static function (): void {
		check(
			'the tab has a fixed height and line; the picked state changes colours only; every screen uses the shared count',
			static function (): void {
				$ui = 'WPBun_AI_Builder_Ui';
				foreach ( array( 'h-9', 'box-border', 'leading-5', 'border', 'px-3' ) as $part ) {
					truthy( in_array( $part, explode( ' ', $ui::FILTER_TAB ), true ), 'FILTER_TAB lacks ' . $part );
				}
				foreach ( explode( ' ', $ui::FILTER_TAB_STATE . ' ' . $ui::FILTER_COUNT ) as $part ) {
					truthy( 1 !== preg_match( '/^(?:[a-z-]+:|group-[a-z-]+(?:\[[^\]]+\])?:)*(?:p[xytrbl]?-|h-|border-[0-9]|border$|text-(?:xs|sm|base|\[\d)|leading-|m[xytrbl]?-)/', $part ) || 0 === strpos( $part, 'h-5' ) || 0 === strpos( $part, 'px-1.5' ) || 'text-xs' === $part || 'leading-none' === $part, 'a state or count class changes the size: ' . $part );
				}
				$tw = (string) file_get_contents( dirname( __DIR__ ) . '/wpbun-ai-builder/assets/src/ui/tw.js' );
				truthy( false !== strpos( $tw, "FILTER_TAB: '" . $ui::FILTER_TAB . ' ' . $ui::FILTER_TAB_STATE . "'" ), 'tw.js FILTER_TAB differs from the PHP' );
				truthy( false !== strpos( $tw, "FILTER_COUNT: '" . $ui::FILTER_COUNT . "'" ), 'tw.js FILTER_COUNT differs from the PHP' );
				foreach ( array( 'messages-inbox', 'history-screen' ) as $name ) {
					$file = 'history-screen' === $name ? dirname( __DIR__ ) . '/wpbun-ai-builder/includes/admin/views/history-screen.php' : wpbun_plugin_class_file( $name );
					$code = (string) file_get_contents( $file );
					truthy( false !== strpos( $code, 'FILTER_TAB_STATE' ) && false !== strpos( $code, 'FILTER_COUNT' ), $name . ' does not use the shared tab and count' );
				}
			}
		);
	}
);

group(
	'the welcome banner: shown, closed per user with a nonce, shown again, built and not built',
	static function (): void {
		$W = 'WPBun_AI_Builder_Admin_Welcome';
		fake_wp_reset();
		$GLOBALS['fake_umeta'] = array();
		$GLOBALS['fake_wp']['user'] = 1;
		check(
			'not built: what to do first, the setup and the guide',
			static function () use ( $W ): void {
				$html = $W::html( false );
				foreach ( array( 'Getting started', 'Welcome to WPBun AI Builder', 'Set up your website', 'page=wpbun-ai-builder-setup', 'Read the guide', WPBun_AI_Builder_Ui_Shell::HELP_URL, 'data-wbs-dismiss', 'name="_wpnonce"', 'welcome-edit-with-ai.webp', 'MCP' ) as $needle ) {
					truthy( false !== strpos( $html, $needle ), 'missing: ' . $needle );
				}
				truthy( is_file( dirname( __DIR__ ) . '/wpbun-ai-builder/assets/images/' . $W::PICTURE ) && filesize( dirname( __DIR__ ) . '/wpbun-ai-builder/assets/images/' . $W::PICTURE ) <= 120 * 1024, 'the picture is missing or over 120 KB' );
			}
		);
		check(
			'built: Edit with AI and the MCP screen',
			static function () use ( $W ): void {
				$html = $W::html( true );
				foreach ( array( 'Your website is built', 'Open Edit with AI', 'page=wpbun-ai-builder-edit', 'Connect MCP', 'page=wpbun-ai-builder-mcp' ) as $needle ) {
					truthy( false !== strpos( $html, $needle ), 'missing: ' . $needle );
				}
				truthy( false === strpos( $html, 'Welcome to WPBun AI Builder' ), 'the first-time title shows on a built site' );
			}
		);
		check(
			'a wrong nonce changes nothing; the right one hides it for that user only; show brings it back',
			static function () use ( $W ): void {
				truthy( ! $W::apply( 'hide', 'nope' ), 'a wrong nonce was accepted' );
				truthy( '' !== $W::html( false ), 'hidden after a wrong nonce' );
				truthy( $W::apply( 'hide', wp_create_nonce( $W::ACTION ) ), 'the right nonce was refused' );
				same( '', $W::html( false ), 'still shown for the user who closed it' );
				truthy( $W::view()['hidden'], 'Settings > About does not know it was closed' );
				$GLOBALS['fake_wp']['user'] = 2;
				truthy( '' !== $W::html( false ), 'hidden for another user too' );
				truthy( ! $W::apply( 'hide', wp_create_nonce( $W::ACTION ) . 'x' ), 'a nonce of no one was accepted' );
				$GLOBALS['fake_wp']['user'] = 1;
				$url = $W::view()['show_url'];
				truthy( false !== strpos( $url, 'action=' . $W::ACTION . '_show' ) && false !== strpos( $url, '_wpnonce=' . wp_create_nonce( $W::ACTION ) ) && false === strpos( $url, '&amp;' ), 'the show address' );
				truthy( $W::apply( 'show', wp_create_nonce( $W::ACTION ) ), 'show was refused' );
				truthy( '' !== $W::html( false ), 'not back after show' );
			}
		);
		check(
			'Overview and Settings print it; Settings > About offers it again',
			static function (): void {
				$root = dirname( __DIR__ ) . '/wpbun-ai-builder/';
				foreach ( array( 'includes/admin/views/start.php', 'includes/admin/views/status.php' ) as $file ) {
					truthy( false !== strpos( (string) file_get_contents( $root . $file ), '$wpbun_welcome_html = WPBun_AI_Builder_Admin_Welcome::html();' ), $file );
				}
				truthy( false !== strpos( (string) file_get_contents( wpbun_plugin_class_file( 'settings-page' ) ), "apply_filters( 'wpbun_ai_builder_welcome_html', '' )" ), 'Settings' );
				truthy( false !== strpos( (string) file_get_contents( $root . 'assets/src/settings/card-about.js' ), 'Show the welcome banner again' ), 'About' );
			}
		);
	}
);

group(
	'the Overview: the home page small, offline or not; the frame without admin bar, popups or scripts',
	static function (): void {
		fake_wp_reset();
		check(
			'a sandboxed frame without scripts of the home page with the preview parameter, behind a link to the site',
			static function (): void {
				$html = WPBun_AI_Builder_Admin_Look::preview( 'https://shop.example.com/', false, 'View your website' );
				foreach ( array( 'sandbox="allow-same-origin"', 'loading="lazy"', 'tabindex="-1"', 'aria-hidden="true"', 'pointer-events-none', 'aspect-[16/10]', 'w-[1280px]', 'src="https://shop.example.com/?wpbun_preview=1"', 'href="https://shop.example.com/"', 'data-site-preview-frame' ) as $needle ) {
					truthy( false !== strpos( $html, $needle ), 'missing: ' . $needle );
				}
				truthy( false === strpos( $html, 'allow-scripts' ), 'the frame may run scripts' );
				truthy( false === strpos( $html, 'Offline' ), 'an Offline badge on a site that is online' );
				truthy( false !== strpos( WPBun_AI_Builder_Admin_Look::preview( 'https://shop.example.com/', true, 'View your website' ), '>Offline<' ), 'no Offline badge on a site that is offline' );
			}
		);
		check(
			'the website card has it at the top; the template falls back to it without a cover; status.js scales it',
			static function (): void {
				$root   = dirname( __DIR__ ) . '/wpbun-ai-builder/';
				$status = (string) file_get_contents( $root . 'includes/admin/views/status.php' );
				truthy( strpos( $status, '$wpbun_preview_html' ) < strpos( $status, 'data-online-text' ) && false !== strpos( $status, "WPBun_AI_Builder_Admin_Look::preview( \$view['home_url'], ! \$view['live']" ), 'the website card' );
				truthy( false !== strpos( (string) file_get_contents( wpbun_plugin_class_file( 'admin-look' ) ), "? self::preview( \$view['home_url'], ! \$view['live']" ), 'the template without a cover' );
				truthy( false !== strpos( (string) file_get_contents( $root . 'assets/src/admin/status.js' ), "box.clientWidth / 1280" ), 'the scaling' );
			}
		);
		check(
			'?wpbun_preview=1: no admin bar, no popups, and the page sent without scripts or module preloads',
			static function (): void {
				truthy( ! WPBun_AI_Builder_Preview_Frame::on(), 'on without the parameter' );
				$_GET['wpbun_preview'] = '1';
				truthy( WPBun_AI_Builder_Preview_Frame::on(), 'off with the parameter' );
				unset( $_GET['wpbun_preview'] );
				same( '<p>a</p><p>b</p>', WPBun_AI_Builder_Preview_Frame::without_scripts( '<p>a</p><script>x()</script><script type="module" src="m.js"></script><link rel="modulepreload" href="i.js" id="x"><p>b</p>' ), 'scripts left' );
				$front = (string) file_get_contents( wpbun_plugin_class_file( 'popup-front' ) );
				truthy( false !== strpos( $front, 'WPBun_AI_Builder_Preview_Frame::on()' ), 'popups print in the frame' );
				truthy( false !== strpos( (string) file_get_contents( wpbun_plugin_class_file( 'preview-frame' ) ), "add_filter( 'show_admin_bar', '__return_false' );" ), 'the admin bar in the frame' );
			}
		);
	}
);
