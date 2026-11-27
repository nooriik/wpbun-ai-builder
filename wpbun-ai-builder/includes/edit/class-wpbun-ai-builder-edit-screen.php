<?php
/**
 * The "Edit with AI" screen of wp-admin: the workspace of WPBun's own AI Builder (header, the rail of panels, the
 * chat on the left, the live preview of the site on the right), for a WordPress site. This class only puts the
 * screen's shell, script and sentences on the page and adds the ways in (the Pages list, the block editor). The
 * screen itself is assets/edit-screen.js; what it offers is in docs/wordpress-builder/round-5-edit-screen.md.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin page of "Edit with AI".
 */
final class WPBun_AI_Builder_Edit_Screen {

	const PAGE = 'wpbun-ai-builder-edit';

	/**
	 * User meta: the theme of the screen this person chose last ("dark" or "light"). Dark when not set.
	 */
	const THEME_META = WPBun_AI_Builder_Options::USER_THEME;

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ), 5 );
	}

	/**
	 * The theme switch of the screen is kept per user: the screen writes it with POST /wp/v2/users/me.
	 */
	public static function register_theme_meta(): void {
		register_meta(
			'user',
			self::THEME_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => static function ( $value ) {
					return in_array( $value, array( 'dark', 'light' ), true ) ? $value : '';
				},
				'auth_callback'     => static function ( $allowed, $key, $user_id ) {
					return (int) $user_id === get_current_user_id() && current_user_can( 'edit_pages' );
				},
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( '', 'dark', 'light' ),
					),
				),
			)
		);
	}

	/**
	 * The theme of the screen: always dark. A "light" a person stored with the old moon button is ignored.
	 */
	public static function theme(): string {
		return 'dark';
	}

	/**
	 * The address of the screen for one page.
	 *
	 * @param int $post_id The page.
	 */
	public static function url( int $post_id ): string {
		return add_query_arg(
			array(
				'page' => self::PAGE,
				'post' => $post_id,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Register the page under the plugin's own menu.
	 */
	public static function menu(): void {
		WPBun_AI_Builder_Edit_Memory::now()->hook = (string) add_submenu_page(
			constant( WPBun_AI_Builder_Edit_Above::admin() . '::PAGE' ),
			__( 'Edit with AI', 'wpbun-ai-builder' ),
			__( 'Edit with AI', 'wpbun-ai-builder' ),
			'edit_pages',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Whether this request shows the screen.
	 */
	private static function showing(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells which screen this is.
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page'];
	}

	/**
	 * The page the screen opens with: the one asked for, else the site's home page, else the first built page.
	 */
	private static function post_id(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which page to show; nothing is changed.
		$asked = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		if ( $asked > 0 ) {
			return $asked;
		}
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0;
		if ( $front > 0 ) {
			return $front;
		}
		// The first built page in the order a person reads the site: Home before the privacy policy, which may be
		// WordPress's own, older page (audit 1).
		foreach ( WPBun_AI_Builder_Admin_Plan::built_pages() as $page ) {
			if ( in_array( $page['status'], array( 'publish', 'draft' ), true ) ) {
				return (int) $page['id'];
			}
		}

		return 0;
	}

	/**
	 * The screen takes the whole window, as the Site Editor does.
	 *
	 * @param mixed $classes The body classes.
	 * @return mixed
	 */
	public static function body_class( $classes ) {
		if ( ! self::showing() || ! is_string( $classes ) ) {
			return $classes;
		}
		// The theme is on the body too, so the page behind the screen is never painted in wp-admin's own grey.
		return $classes . ' wpbun-edit-ai-open wpbun-edit-ai-' . self::theme() . ' ';
	}

	/**
	 * "Edit with AI" under each page and post of the list tables.
	 *
	 * @param mixed   $actions The row's actions.
	 * @param WP_Post $post    The post.
	 * @return mixed
	 */
	public static function row_action( $actions, $post ) {
		if ( ! is_array( $actions ) || ! $post instanceof WP_Post || 'trash' === $post->post_status || ! in_array( $post->post_type, WPBun_AI_Builder_Edit_Target::post_types(), true ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		$link = sprintf(
			'<a href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( self::url( $post->ID ) ),
			/* translators: %s: page title. */
			esc_attr( sprintf( __( 'Edit “%s” with AI', 'wpbun-ai-builder' ), $post->post_title ) ),
			esc_html__( 'Edit with AI', 'wpbun-ai-builder' )
		);
		// After "Edit", before the rest.
		$out = array();
		foreach ( $actions as $name => $action ) {
			$out[ $name ] = $action;
			if ( 'edit' === $name ) {
				$out['wpbun_edit_ai'] = $link;
			}
		}
		if ( ! isset( $out['wpbun_edit_ai'] ) ) {
			$out['wpbun_edit_ai'] = $link;
		}

		return $out;
	}

	/**
	 * Tell the block editor's panel where "Edit with AI" is for the post being edited.
	 */
	public static function editor_data(): void {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		wp_register_script( 'wpbun-ai-builder-editor-data', false, array(), WPBUN_AI_BUILDER_VERSION, true );
		wp_enqueue_script( 'wpbun-ai-builder-editor-data' );
		wp_add_inline_script(
			'wpbun-ai-builder-editor-data',
			'window.wpbunAiBuilderEditor = ' . wp_json_encode(
				array(
					'screen' => add_query_arg( 'page', self::PAGE, admin_url( 'admin.php' ) ),
					'types'  => WPBun_AI_Builder_Edit_Target::post_types(),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';'
		);
	}

	/**
	 * The screen's script and stylesheet.
	 *
	 * @param string $hook The current admin page.
	 */
	public static function assets( $hook ): void {
		$own = WPBun_AI_Builder_Edit_Memory::now()->hook;
		if ( '' === $own || $hook !== $own || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		// The file's own time in the version: the plugin has no build step, so a changed file must not be served from a kept copy.
		$css = WPBun_AI_Builder_Assets::version( 'edit-screen.css' );
		$js  = WPBun_AI_Builder_Assets::version( 'edit-screen.js' );
		wp_enqueue_style( 'wpbun-ai-builder-tokens', $base . '/tokens.css', array(), WPBUN_AI_BUILDER_VERSION );
		wp_enqueue_style( 'wpbun-ai-builder-edit-screen', $base . '/edit-screen.css', array( 'wpbun-ai-builder-tokens' ), $css );
		// wp-blocks and wp-block-library: the screen parses each changed page with the editor's own code, and
		// takes a turn back when a block would not open in the editor.
		$needs = array( 'wp-api-fetch', 'wp-blocks', 'wp-block-library', 'wp-i18n', 'wp-a11y' );
		// The SEO panel is a module of its own (window.wpbunEditSeo). Without its two files the screen has no SEO entry.
		if ( file_exists( WPBun_AI_Builder_Assets::path( 'edit-seo.js' ) ) && file_exists( WPBun_AI_Builder_Assets::path( 'edit-seo.css' ) ) ) {
			wp_enqueue_style( 'wpbun-ai-builder-edit-seo', $base . '/edit-seo.css', array( 'wpbun-ai-builder-tokens', 'wpbun-ai-builder-edit-screen' ), WPBun_AI_Builder_Assets::version( 'edit-seo.css' ) );
			wp_enqueue_script( 'wpbun-ai-builder-edit-seo', $base . '/edit-seo.js', array( 'wp-api-fetch', 'wp-i18n' ), WPBun_AI_Builder_Assets::version( 'edit-seo.js' ), true );
			wp_set_script_translations( 'wpbun-ai-builder-edit-seo', 'wpbun-ai-builder' );
			$needs[] = 'wpbun-ai-builder-edit-seo';
		}
		wp_enqueue_script( 'wpbun-ai-builder-edit-screen', $base . '/edit-screen.js', $needs, $js, true );
		wp_set_script_translations( 'wpbun-ai-builder-edit-screen', 'wpbun-ai-builder' );
		wp_add_inline_script(
			'wpbun-ai-builder-edit-screen',
			'window.wpbunAiBuilderEdit = ' . wp_json_encode(
				array(
					'post'   => self::post_id(),
					'screen' => add_query_arg( 'page', self::PAGE, admin_url( 'admin.php' ) ),
					'back'   => admin_url( 'edit.php?post_type=page' ),
					'home'   => home_url( '/' ),
					'icon'   => WPBun_AI_Builder_Assets::url( 'wpbun-icon-white.svg' ),
					'posts'  => admin_url( 'edit.php' ),
					'write'  => admin_url( 'post-new.php' ),
					'rest'   => esc_url_raw( rest_url( 'wpbun-ai-builder/v1' ) ),
					'nonce'  => wp_create_nonce( 'wp_rest' ),
					// The theme this user chose (user meta); the shell is already drawn in it.
					'theme'  => self::theme(),
					'errors' => array(
						'invalid_blocks' => WPBun_AI_Builder_Editor_Ai::sentence( 'invalid_blocks' ),
						'unreachable'    => __( 'Your site did not answer. Check your connection, then send your message again. Nothing was changed.', 'wpbun-ai-builder' ),
					),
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
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Your WordPress account is not allowed to edit pages.', 'wpbun-ai-builder' ) );
		}
		?>
		<div id="wpbun-edit-ai" class="wpbun-edit-ai" data-theme="<?php echo esc_attr( self::theme() ); ?>">
			<noscript><p><?php esc_html_e( 'Edit with AI needs JavaScript. Switch it on in your browser, then reload this page.', 'wpbun-ai-builder' ); ?></p></noscript>
			<p class="wpbun-edit-ai__loading"><?php esc_html_e( 'Opening your page…', 'wpbun-ai-builder' ); ?></p>
		</div>
		<?php
	}
}
