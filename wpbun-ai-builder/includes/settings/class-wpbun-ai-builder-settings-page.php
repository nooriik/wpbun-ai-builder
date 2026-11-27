<?php
/**
 * WPBun AI Builder > Settings in wp-admin: the menu entry, the "Settings" link on the Plugins screen, the screen's
 * stylesheet and script, and everything the screen shows (view()). The screen has tabs (tabs()), each its own
 * address (`&tab=connection`, `ai`, `editor`, `transfer`, `about`); the list of tabs is printed here, so it works
 * without JavaScript. The cards of a tab are drawn by assets/settings.js from view(); every change goes through
 * WPBun_AI_Builder_Settings_Rest. What each setting does is in docs/wordpress-builder/round-5-settings.md.
 *
 * The "Import and export" tab is filled by another module through the action TRANSFER_ACTION. Another module adds
 * a tab with the filter TABS_FILTER (the WPBun account's Connection tab), and what the screen shows of it with the
 * filter `wpbun_ai_builder_settings_view`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings screen.
 */
final class WPBun_AI_Builder_Settings_Page {

	const PAGE = 'wpbun-ai-builder-settings';

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		// After the plugin's own entries (the overview at 10, Edit with AI at 20), so Settings is the last one.
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPBUN_AI_BUILDER_FILE ), array( __CLASS__, 'plugin_link' ) );
		/**
		 * The Settings screen is booted: a module with a tab of its own adds its hooks here (the WPBun account's
		 * Connection tab and its way back from WPBun).
		 */
		do_action( 'wpbun_ai_builder_settings_boot' );
	}

	/**
	 * Cards of the screen before it had tabs, and the tab each one is on now. A link that still names one of them
	 * opens that tab.
	 */
	const OLD_SECTIONS = array(
		'model'   => 'ai',
		'history' => 'editor',
		'data'    => 'transfer',
	);

	/**
	 * The action another module hooks to print a tab of its own: TAB_ACTION . <id>. The callback prints its own cards
	 * (WPBun_AI_Builder_Ui class strings); a tab with nothing hooked is drawn by assets/settings.js from view().
	 */
	const TAB_ACTION = 'wpbun_ai_builder_settings_tab_';

	/**
	 * The action that fills the "Import and export" tab. The tab is listed only while something is hooked to it.
	 */
	const TRANSFER_ACTION = self::TAB_ACTION . 'transfer';

	/**
	 * The filter of the list of tabs: another module adds its own tab (the WPBun account: Connection, first).
	 */
	const TABS_FILTER = 'wpbun_ai_builder_settings_tabs';

	/**
	 * The filter of the scripts the screen's script needs: another plugin registers its own script of cards there
	 * and adds its handle (window.wpbunAiBuilderSettingsCards, assets/src/settings/draw.js).
	 */
	const SCRIPTS_FILTER = 'wpbun_ai_builder_settings_scripts';

	/**
	 * The tabs of the screen, in order: id => name. Each tab is its own address (`&tab=<id>`) and shows only its own
	 * cards; each card saves only its own fields.
	 *
	 * @return array<string, string>
	 */
	public static function tabs(): array {
		$tabs = array(
			'ai'     => __( 'AI', 'wpbun-ai-builder' ),
			'editor' => __( 'Editor', 'wpbun-ai-builder' ),
		);
		if ( has_action( self::TRANSFER_ACTION ) ) {
			$tabs['transfer'] = __( 'Import and export', 'wpbun-ai-builder' );
		}
		$tabs['about'] = __( 'About', 'wpbun-ai-builder' );
		$more          = apply_filters( self::TABS_FILTER, $tabs );

		return is_array( $more ) && array() !== $more ? array_map( 'strval', $more ) : $tabs;
	}

	/**
	 * The tab asked for in the address, or the first one.
	 */
	public static function tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which tab is shown.
		$asked = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$asked = self::OLD_SECTIONS[ $asked ] ?? $asked;
		$tabs  = self::tabs();

		return array_key_exists( $asked, $tabs ) ? $asked : (string) array_key_first( $tabs );
	}

	/**
	 * The address of the screen.
	 *
	 * @param string $section A tab (or the name of a card from before the tabs), or '' for the first tab.
	 */
	public static function url( string $section = '' ): string {
		$section = sanitize_key( $section );
		$section = self::OLD_SECTIONS[ $section ] ?? $section;
		$url     = admin_url( 'admin.php?page=' . self::PAGE );

		return '' === $section ? $url : add_query_arg( 'tab', $section, $url );
	}

	/**
	 * The menu entry, and "Overview" for the first entry while it still repeats the menu's own name.
	 */
	public static function menu(): void {
		WPBun_AI_Builder_Settings_Memory::now()->hook = (string) add_submenu_page(
			WPBun_AI_Builder_Settings_Above::page(),
			__( 'WPBun AI Builder settings', 'wpbun-ai-builder' ),
			__( 'Settings', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Settings_Above::capability(),
			self::PAGE,
			array( __CLASS__, 'render' )
		);
		/**
		 * The Settings screen has its address: a module adds what runs before it is printed (the WPBun account's
		 * way back from WPBun's approve page) to `load-<hook>`.
		 *
		 * @param string $hook The screen's hook name.
		 */
		do_action( 'wpbun_ai_builder_settings_menu', WPBun_AI_Builder_Settings_Memory::now()->hook );
		global $submenu;
		if ( isset( $submenu[ WPBun_AI_Builder_Settings_Above::page() ][0][0], $submenu[ WPBun_AI_Builder_Settings_Above::page() ][0][2] )
			&& WPBun_AI_Builder_Settings_Above::page() === $submenu[ WPBun_AI_Builder_Settings_Above::page() ][0][2]
			&& __( 'WPBun AI Builder', 'wpbun-ai-builder' ) === $submenu[ WPBun_AI_Builder_Settings_Above::page() ][0][0] ) {
			$submenu[ WPBun_AI_Builder_Settings_Above::page() ][0][0] = __( 'Overview', 'wpbun-ai-builder' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Renames the plugin's own entry only.
		}
	}

	/**
	 * "Settings" beside Deactivate on the Plugins screen.
	 *
	 * @param mixed $links The row's links.
	 * @return mixed
	 */
	public static function plugin_link( $links ) {
		if ( ! is_array( $links ) || ! current_user_can( WPBun_AI_Builder_Settings_Above::capability() ) ) {
			return $links;
		}

		return array( 'settings' => '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wpbun-ai-builder' ) . '</a>' ) + $links;
	}

	/**
	 * The screen's stylesheet and script, on this screen only.
	 *
	 * @param string $hook The current admin screen.
	 */
	public static function assets( $hook ): void {
		if ( '' === WPBun_AI_Builder_Settings_Memory::now()->hook || $hook !== WPBun_AI_Builder_Settings_Memory::now()->hook || ! current_user_can( WPBun_AI_Builder_Settings_Above::capability() ) ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		// The file's own time in the version: the plugin has no build step, so a changed file must not come from a cache.
		$js = WPBun_AI_Builder_Assets::version( 'settings.js' );
		// The app's Tailwind utilities (assets/src/admin-tw/): every part of the screen is drawn with them.
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', $base . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
		// Another plugin's cards (WPBun AI Builder Pro: the Connection tab, the AI card of a WPBun account) come in a
		// script of its own, registered on this filter and named here, so it runs before this script draws.
		$deps = apply_filters( self::SCRIPTS_FILTER, array( 'wp-i18n' ) );
		wp_enqueue_script( 'wpbun-ai-builder-settings', $base . '/settings.js', is_array( $deps ) ? array_values( array_map( 'strval', $deps ) ) : array( 'wp-i18n' ), $js, true );
		wp_set_script_translations( 'wpbun-ai-builder-settings', 'wpbun-ai-builder' );
		wp_add_inline_script(
			'wpbun-ai-builder-settings',
			'window.wpbunAiBuilderSettings = ' . wp_json_encode(
				array(
					'rest'  => esc_url_raw( rest_url( WPBun_AI_Builder_Settings_Rest::NS . '/settings' ) ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
					'icon'  => WPBun_AI_Builder_Assets::url( 'wpbun-icon-white.svg' ),
					'logo'  => WPBun_AI_Builder_Assets::url( 'wpbun-logo.svg' ),
					'tab'   => self::tab(),
					'view'  => self::view(),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * The shell the script fills in.
	 */
	public static function render(): void {
		if ( ! current_user_can( WPBun_AI_Builder_Settings_Above::capability() ) ) {
			wp_die( esc_html__( 'Only an administrator of this site can change these settings.', 'wpbun-ai-builder' ) );
		}
		?>
		<div class="wrap wpbun-ai wbs" id="wpbun-settings">
			<?php
			$current = self::tab();
			$tabs    = array();
			foreach ( self::tabs() as $id => $name ) {
				$tabs[] = array(
					'label'   => $name,
					'url'     => self::url( $id ),
					'current' => $id === $current,
					'attrs'   => array( 'data-nav' => $id ),
				);
			}
			$head_html = WPBun_AI_Builder_Ui::page_head(
				__( 'Settings', 'wpbun-ai-builder' ),
				'',
				'',
				$tabs,
				array(
					'aria-label'   => __( 'Settings sections', 'wpbun-ai-builder' ),
					'data-wbs-nav' => '',
				)
			);
			echo $head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
			?>
			<hr class="wp-header-end">
			<?php
			if ( array_key_first( self::tabs() ) === $current ) {
				// The welcome banner (WPBun_AI_Builder_Admin_Welcome), on the first tab: '' when this user closed it.
				echo (string) apply_filters( 'wpbun_ai_builder_welcome_html', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is drawn.
			}
			?>
			<div class="min-w-0 space-y-5" id="wbs-panel-<?php echo esc_attr( $current ); ?>" data-wbs-tab="<?php echo esc_attr( $current ); ?>">
				<?php if ( has_action( self::TAB_ACTION . $current ) ) : ?>
						<?php
						/**
						 * Fill a tab another module prints itself, such as "Import and export" (classes: WPBun_AI_Builder_Ui).
						 */
						do_action( self::TAB_ACTION . $current );
						?>
					<?php else : ?>
						<div class="space-y-5" data-wbs-cards>
							<p class="text-sm text-[#6b7280]"><?php esc_html_e( 'Loading the settings…', 'wpbun-ai-builder' ); ?></p>
							<noscript><p><?php esc_html_e( 'This screen needs JavaScript. Switch it on in your browser, then reload this page.', 'wpbun-ai-builder' ); ?></p></noscript>
						</div>
					<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * What the screen shows of the connection to WPBun when no module says more (the filter
	 * `wpbun_ai_builder_settings_view` fills `connection` and `ai` for the WPBun account).
	 */
	const NO_CONNECTION = array(
		'state'       => 'not_connected',
		'working'     => false,
		'editable'    => false,
		'endpoint'    => '',
		'connector'   => false,
		'connect_url' => '',
		'connect_ai'  => '',
		'can_connect' => false,
		'account'     => null,
		'result'      => '',
	);

	/**
	 * Everything the screen shows. No key, no password, nothing about a person but the site's address.
	 */
	public static function view(): array {
		$view = apply_filters( 'wpbun_ai_builder_settings_view', self::own_view() );

		return is_array( $view ) ? $view : self::own_view();
	}

	/**
	 * What the plugin itself shows on the screen.
	 */
	private static function own_view(): array {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$theme  = wp_get_theme();
		$seo    = self::seo();

		return array(
			'settings'   => WPBun_AI_Builder_Settings::all(),
			'defaults'   => WPBun_AI_Builder_Settings::defaults(),
			'connection' => self::NO_CONNECTION,
			'ai'         => null,
			// Without a WPBun account: the owner's Claude key on this site (a hint only) and what is sent to WPBun.
			'own_key'    => WPBun_AI_Builder_Settings_Own_Key::view(),
			'models'     => WPBun_AI_Builder_Settings::model_choices(),
			'history'    => array(
				'count' => WPBun_AI_Builder_Edit_History::count(),
				'keep'  => WPBun_AI_Builder_Edit_History::keep(),
			),
			'editor'     => array(
				'types'  => self::edit_types(),
				'added'  => self::added_types(),
				'screen' => add_query_arg( 'page', WPBun_AI_Builder_Edit_Screen::PAGE, admin_url( 'admin.php' ) ),
			),
			'about'      => array(
				'plugin'    => WPBUN_AI_BUILDER_VERSION,
				'design'    => null === $design ? '' : $design->name() . ' (' . $design->slug() . ', format ' . (int) ( $design->manifest()['format'] ?? 1 ) . ')',
				'theme'     => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
				'wordpress' => (string) get_bloginfo( 'version' ),
				'php'       => PHP_VERSION,
				'site'      => home_url( '/' ),
				'multisite' => is_multisite(),
				'seo'       => null === $seo ? '' : ( '' !== $seo['other'] ? $seo['other'] : 'WPBun' ),
				// The welcome banner: hidden by this user, and the address that shows it again (or null).
				'welcome'   => apply_filters( 'wpbun_ai_builder_welcome_view', null ),
			),
		);
	}

	/**
	 * Every public post type of the site the owner can tick for Edit with AI (pages, posts, a shop's products and
	 * the like), each with its own label and whether it is ticked now. Content types WPBun adds are not listed: they
	 * are always included (added_types()).
	 *
	 * @return array[] `name`, `label`, `on`.
	 */
	private static function edit_types(): array {
		$picked = WPBun_AI_Builder_Settings::edit_types();
		$out    = array();
		foreach ( WPBun_AI_Builder_Settings::choosable_types() as $name => $label ) {
			$out[] = array(
				'name'  => $name,
				'label' => $label,
				'on'    => in_array( $name, $picked, true ),
			);
		}

		return $out;
	}

	/**
	 * The plural labels of the content types WPBun added, which Edit with AI always opens.
	 *
	 * @return string[]
	 */
	private static function added_types(): array {
		$out = array();
		foreach ( WPBun_AI_Builder_Settings::wpbun_types() as $name ) {
			$object = get_post_type_object( $name );
			if ( $object instanceof WP_Post_Type ) {
				$out[] = (string) $object->labels->name;
			}
		}

		return $out;
	}

	/**
	 * The SEO module's site settings as a summary, or null without the module.
	 *
	 * @return array|null
	 */
	private static function seo() {
		if ( ! class_exists( 'WPBun_AI_Builder_Seo' ) ) {
			return null;
		}
		$settings = WPBun_AI_Builder_Seo::settings();

		return array(
			'other'       => WPBun_AI_Builder_Seo::other_plugin(),
			'pattern'     => (string) ( $settings['title_pattern'] ?? '' ),
			'separator'   => (string) ( $settings['separator'] ?? '' ),
			'business'    => (string) ( $settings['business']['name'] ?? '' ),
			'discouraged' => '0' === (string) get_option( 'blog_public', '1' ),
			'reading_url' => admin_url( 'options-reading.php' ),
			'sitemap'     => WPBun_AI_Builder_Seo::active() && function_exists( 'get_sitemap_url' ) ? (string) get_sitemap_url( 'index' ) : '',
		);
	}

}
