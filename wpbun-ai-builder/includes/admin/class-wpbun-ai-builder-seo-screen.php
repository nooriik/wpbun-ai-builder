<?php
/**
 * WPBun AI Builder > SEO in wp-admin: the site's SEO settings on a screen of their own. The panel is the same one
 * Edit with AI shows (assets/edit-seo.js, window.wpbunEditSeo, light here), mounted with layout 'sidebar': the
 * screen prints the Settings screen's section menu (?tab=) and the panel shows one section's cards, saving only
 * what changed. Overview is the whole site's score with the check of the home page, Pages the Page tab with a
 * picker of the page. Nothing of the panel is copied; the screen gives it a place, the page and the REST address.
 *
 * Look: the head, the menu and the page picker are the app's Tailwind class strings (WPBun_AI_Builder_Ui in
 * admin-tw.css), as on Settings; the panel's controls are the shared light parts of assets/src/ui/ with the panel
 * rules of assets/src/seo-screen/ (assets/seo-screen.css).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The SEO screen.
 */
final class WPBun_AI_Builder_Seo_Screen {

	const PAGE = 'wpbun-ai-builder-seo';

	/**
	 * The hook suffix WordPress gives the screen.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Add the hooks. Without the SEO module or the panel's files there is no screen.
	 */
	public static function boot(): void {
		if ( ! class_exists( 'WPBun_AI_Builder_Seo' ) ) {
			return;
		}
		// After Templates (22), before Add-ons (25).
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 23 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * The address of the screen, or of one of its sections.
	 *
	 * @param string $tab A section (a key of sections()), or '' for the first.
	 */
	public static function url( string $tab = '' ): string {
		return admin_url( 'admin.php?page=' . self::PAGE . ( '' === $tab || 'overview' === $tab ? '' : '&tab=' . $tab ) );
	}

	/**
	 * The sections of the menu: key => name. Redirects has no screen of its own yet.
	 */
	public static function sections(): array {
		return array(
			'overview' => __( 'Overview', 'wpbun-ai-builder' ),
			'titles'   => __( 'Titles and social', 'wpbun-ai-builder' ),
			'business' => __( 'Business', 'wpbun-ai-builder' ),
			'pages'    => __( 'Pages', 'wpbun-ai-builder' ),
			'terms'    => __( 'Categories and tags', 'wpbun-ai-builder' ),
			'pictures' => __( 'Pictures', 'wpbun-ai-builder' ),
			'sitemap'  => __( 'Sitemap and AI', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * The section in view.
	 */
	private static function section(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the section shown.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return isset( self::sections()[ $tab ] ) ? $tab : 'overview';
	}

	/**
	 * The page the Pages section opens: the one asked for, else the home page.
	 */
	private static function picked(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the page shown; the panel checks the rights.
		$id   = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		$post = $id > 0 ? get_post( $id ) : null;

		return $post instanceof WP_Post && in_array( $post->post_type, array( 'page', 'post' ), true ) && current_user_can( 'edit_post', $id ) ? $id : self::post();
	}

	/**
	 * Whether the panel's files are there.
	 */
	private static function ready(): bool {
		foreach ( array( 'edit-seo.js', 'edit-seo.css', 'seo-screen.css' ) as $file ) {
			if ( ! file_exists( WPBun_AI_Builder_Assets::path( $file ) ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * The menu entry.
	 */
	public static function menu(): void {
		if ( ! self::ready() ) {
			return;
		}
		self::$hook = (string) add_submenu_page(
			WPBun_AI_Builder_Admin::PAGE,
			__( 'SEO', 'wpbun-ai-builder' ),
			__( 'SEO', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Admin::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * The page the Page tab opens: the home page, else the newest page.
	 */
	private static function post(): int {
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		if ( $front > 0 && null !== get_post( $front ) ) {
			return $front;
		}
		$newest = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);

		return array() !== $newest ? (int) $newest[0] : 0;
	}

	/**
	 * The panel and the screen's own few rules, on this screen only.
	 *
	 * @param string $hook The current admin screen.
	 */
	public static function assets( $hook ): void {
		if ( '' === self::$hook || $hook !== self::$hook || ! current_user_can( WPBun_AI_Builder_Admin::CAPABILITY ) ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		// The screen's head, menu and page picker: the app's Tailwind (admin-tw.css). The panel inside keeps the shared
		// light parts it has in Edit with AI (tokens.css, seo-screen.css, edit-seo.css), so the dark rail never changes.
		wp_enqueue_style( 'wpbun-ai-builder-admin-tw', $base . '/admin-tw.css', array(), WPBun_AI_Builder_Assets::version( 'admin-tw.css' ) );
		wp_enqueue_style( 'wpbun-ai-builder-tokens', $base . '/tokens.css', array(), WPBun_AI_Builder_Assets::plain() );
		wp_enqueue_style( 'wpbun-ai-builder-seo-screen', $base . '/seo-screen.css', array( 'wpbun-ai-builder-tokens' ), WPBun_AI_Builder_Assets::version( 'seo-screen.css' ) );
		wp_enqueue_style( 'wpbun-ai-builder-edit-seo', $base . '/edit-seo.css', array( 'wpbun-ai-builder-seo-screen' ), WPBun_AI_Builder_Assets::version( 'edit-seo.css' ) );
		wp_enqueue_script( 'wpbun-ai-builder-edit-seo', $base . '/edit-seo.js', array( 'wp-api-fetch', 'wp-i18n' ), WPBun_AI_Builder_Assets::version( 'edit-seo.js' ), true );
		wp_set_script_translations( 'wpbun-ai-builder-edit-seo', 'wpbun-ai-builder' );
		$options = array(
			'post'     => self::picked(),
			'restBase' => esc_url_raw( rest_url( 'wpbun-ai-builder/v1' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'theme'    => 'light',
			'layout'   => 'sidebar',
			'section'  => self::section(),
		);
		// The panel shows the section the menu picked; the page picker of Pages opens its page at once.
		wp_add_inline_script(
			'wpbun-ai-builder-edit-seo',
			'( function () { var box = document.querySelector( "[data-wbseo-panel]" ); if ( ! box || ! window.wpbunEditSeo ) { return; } box.textContent = ""; window.wpbunEditSeo.mount( box, ' . wp_json_encode( $options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ' ); var here = document.querySelector( "[data-wbseo-nav] [aria-current=page]" ); if ( here && here.scrollIntoView ) { here.scrollIntoView( { block: "nearest", inline: "center" } ); } var pick = document.querySelector( "[data-wbseo-pick]" ); if ( pick ) { pick.addEventListener( "change", function () { pick.form.submit(); } ); } }() );',
			'after'
		);
	}

	/**
	 * The screen: its head, the section menu, and the place the panel is mounted in.
	 */
	public static function render(): void {
		if ( ! current_user_can( WPBun_AI_Builder_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'Only an administrator of this site can change its SEO.', 'wpbun-ai-builder' ) );
		}
		$current   = self::section();
		$tabs      = array();
		foreach ( self::sections() as $id => $name ) {
			$tabs[] = array(
				'label'   => $name,
				'url'     => self::url( $id ),
				'current' => $id === $current,
				'attrs'   => array( 'data-nav' => $id ),
			);
		}
		$head_html = WPBun_AI_Builder_Ui::page_head(
			__( 'SEO', 'wpbun-ai-builder' ),
			'',
			'',
			$tabs,
			array(
				'aria-label'     => __( 'SEO sections', 'wpbun-ai-builder' ),
				'data-wbseo-nav' => '',
			)
		);
		?>
		<div class="wrap wpbun-ai wbs wbseo" id="wpbun-seo">
			<?php echo $head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
			<hr class="wp-header-end">
			<?php echo self::other_plugin_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui_Notice. ?>
			<div class="min-w-0 space-y-4">
				<?php
				if ( 'pages' === $current ) {
					self::page_picker();
				}
				?>
				<div class="wpbun-edit-ai wbseo-panel" data-theme="light" data-wbseo-panel>
					<p class="px-6 py-5 text-sm text-[#6b7280]"><?php esc_html_e( 'Loading the SEO settings…', 'wpbun-ai-builder' ); ?></p>
					<noscript><p class="px-6 pb-5 text-sm text-[#6b7280]"><?php esc_html_e( 'This screen needs JavaScript. Switch it on in your browser, then reload this page.', 'wpbun-ai-builder' ); ?></p></noscript>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * While another SEO plugin is active: the warning Alert at the top of every section, saying what to do (deactivate
	 * it), with "Go to Plugins" for a user who may switch plugins on and off. `below-h2` keeps WordPress from moving
	 * it; the panel's own line on it is hidden on this screen (seo-screen/screen.css). '' when no other plugin is on.
	 */
	public static function other_plugin_notice(): string {
		$other = WPBun_AI_Builder_Seo::other_plugin();
		if ( '' === $other ) {
			return '';
		}
		$button = current_user_can( 'activate_plugins' )
			? WPBun_AI_Builder_Ui::button( __( 'Go to Plugins', 'wpbun-ai-builder' ), 'secondary', array( 'href' => admin_url( 'plugins.php' ), 'data-wbseo-plugins' => '' ) )
			: '';

		return WPBun_AI_Builder_Ui_Notice::html(
			'warning',
			/* translators: %s: the other SEO plugin's name, e.g. All in One SEO. */
			sprintf( __( '%s is active', 'wpbun-ai-builder' ), $other ),
			/* translators: %s: the other SEO plugin's name. */
			esc_html( sprintf( __( 'WPBun\'s SEO settings below are not used while it is on. Deactivate %s to use them.', 'wpbun-ai-builder' ), $other ) ),
			$button,
			array(
				'class'            => 'below-h2 !mb-5 !mt-0',
				'data-wbseo-other' => '',
			)
		);
	}

	/**
	 * Above the Pages section: which page or post it shows, as a plain form (it opens the page on change).
	 */
	private static function page_picker(): void {
		$current = self::picked();
		$posts   = get_posts(
			array(
				'post_type'   => array( 'page', 'post' ),
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => 300,
				'orderby'     => array(
					'type'  => 'ASC',
					'title' => 'ASC',
				),
			)
		);
		?>
		<form class="<?php echo esc_attr( WPBun_AI_Builder_Ui::CARD ); ?>" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" data-wbseo-pick-form>
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
			<input type="hidden" name="tab" value="pages">
			<div class="<?php echo esc_attr( WPBun_AI_Builder_Ui::FIELD ); ?>">
				<label class="<?php echo esc_attr( WPBun_AI_Builder_Ui::LABEL ); ?>" for="wbseo-post"><?php esc_html_e( 'Page or post', 'wpbun-ai-builder' ); ?></label>
				<div class="flex flex-wrap items-center gap-2">
					<select class="<?php echo esc_attr( WPBun_AI_Builder_Ui::SELECT ); ?> w-full min-w-[200px] max-w-[480px] flex-1" id="wbseo-post" name="post" data-wbseo-pick>
						<?php foreach ( $posts as $one ) : ?>
							<option value="<?php echo esc_attr( (string) $one->ID ); ?>" <?php selected( $one->ID, $current ); ?>><?php echo esc_html( ( 'post' === $one->post_type ? __( 'Post: ', 'wpbun-ai-builder' ) : '' ) . ( '' === $one->post_title ? __( '(no title)', 'wpbun-ai-builder' ) : $one->post_title ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php echo WPBun_AI_Builder_Ui::button( __( 'Open', 'wpbun-ai-builder' ), 'secondary', array( 'type' => 'submit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui. ?>
				</div>
			</div>
		</form>
		<?php
	}
}
