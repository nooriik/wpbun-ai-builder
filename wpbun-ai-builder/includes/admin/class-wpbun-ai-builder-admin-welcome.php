<?php
/**
 * The welcome banner at the top of Overview and of Settings (the owner's AIOSEO-like pattern, the layout only): a
 * block of brand blue as wide as the container, the words and two actions on the left, a picture of Edit with AI on
 * the right, and a close button. Closing hides it for that user (user meta, through a nonce'd admin-post request);
 * Settings > About shows it again. The words change once the website is built.
 *
 * Settings names no class of this folder: it asks through the filters `wpbun_ai_builder_welcome_html` and
 * `wpbun_ai_builder_welcome_view`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The welcome banner.
 */
final class WPBun_AI_Builder_Admin_Welcome {

	const ACTION  = 'wpbun_ai_builder_welcome';
	const META    = 'wpbun_ai_builder_welcome_hidden';
	const PICTURE = 'welcome-edit-with-ai.webp';

	/** The block: brand blue, square, 40 px inside, about 380 px tall from md up; one column on a phone. */
	const BOX    = 'relative mb-5 grid grid-cols-1 items-center gap-8 bg-[#0057A5] p-6 pr-14 text-white sm:p-10 sm:pr-14 md:min-h-[380px] md:grid-cols-[minmax(0,534px)_minmax(0,1fr)] md:gap-10';
	const KICKER = 'text-base leading-6 text-white/80';
	const TITLE  = 'mt-2 text-[28px] font-semibold leading-[1.4] text-white';
	const TEXT   = 'mt-3 text-[15px] leading-6 text-white/90';
	const LINK   = 'inline-flex items-center gap-1.5 text-[15px] text-white underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#0057A5]';
	const CLOSE  = 'inline-flex h-9 w-9 items-center justify-center rounded text-white/90 transition-colors duration-150 ease-out hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white';

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'admin_post_' . self::ACTION . '_hide', array( __CLASS__, 'handle_hide' ) );
		add_action( 'admin_post_' . self::ACTION . '_show', array( __CLASS__, 'handle_show' ) );
		add_filter( 'wpbun_ai_builder_welcome_html', array( __CLASS__, 'html' ), 10, 0 );
		add_filter( 'wpbun_ai_builder_welcome_view', array( __CLASS__, 'view' ), 10, 0 );
	}

	/**
	 * Whether this user closed the banner.
	 */
	public static function hidden(): bool {
		return '1' === (string) get_user_meta( get_current_user_id(), self::META, true );
	}

	/**
	 * The words and the two actions: what to do first, or, once the website is built, where to go next.
	 *
	 * @param bool $built Whether the website is built.
	 * @return array{title:string,text:string,button:string,button_url:string,link:string,link_url:string,link_new:bool}
	 */
	public static function words( bool $built ): array {
		if ( $built ) {
			return array(
				'title'      => __( 'Your website is built', 'wpbun-ai-builder' ),
				'text'       => __( 'Change any page by telling Edit with AI what you want. You can also connect an AI app, such as Claude or ChatGPT, through MCP and make changes from there.', 'wpbun-ai-builder' ),
				'button'     => __( 'Open Edit with AI', 'wpbun-ai-builder' ),
				'button_url' => admin_url( 'admin.php?page=' . WPBun_AI_Builder_Edit_Screen::PAGE ),
				'link'       => __( 'Connect MCP', 'wpbun-ai-builder' ),
				'link_url'   => WPBun_AI_Builder_Mcp_Screen::url(),
				'link_new'   => false,
			);
		}

		return array(
			'title'      => __( 'Welcome to WPBun AI Builder', 'wpbun-ai-builder' ),
			'text'       => __( 'Start with a template, or describe your business and let the AI build the pages. Then connect an AI app through MCP to keep changing your website from there.', 'wpbun-ai-builder' ),
			'button'     => __( 'Set up your website', 'wpbun-ai-builder' ),
			'button_url' => WPBun_AI_Builder_Wizard::url(),
			'link'       => __( 'Read the guide', 'wpbun-ai-builder' ),
			'link_url'   => WPBun_AI_Builder_Ui_Shell::HELP_URL,
			'link_new'   => true,
		);
	}

	/**
	 * The banner, or '' when this user closed it or may not build.
	 *
	 * @param bool|null $built Whether the website is built; null asks the site.
	 */
	public static function html( ?bool $built = null ): string {
		if ( ! current_user_can( WPBun_AI_Builder_Admin::CAPABILITY ) || self::hidden() ) {
			return '';
		}
		$w    = self::words( $built ?? WPBun_AI_Builder_Admin_Plan::has_build() );
		$link = '<a class="' . esc_attr( self::LINK ) . '" href="' . esc_url( $w['link_url'] ) . '"' . ( $w['link_new'] ? ' target="_blank" rel="noopener"' : '' ) . ' data-wbs-welcome-link>'
			. WPBun_AI_Builder_Ui::icon( $w['link_new'] ? 'external' : 'puzzle' ) . esc_html( $w['link'] )
			. ( $w['link_new'] ? '<span class="sr-only">' . esc_html__( '(opens in a new tab)', 'wpbun-ai-builder' ) . '</span>' : '' ) . '</a>';
		$text = '<div class="min-w-0"><p class="' . esc_attr( self::KICKER ) . '">' . esc_html__( 'Getting started', 'wpbun-ai-builder' ) . '</p>'
			. '<h2 class="' . esc_attr( self::TITLE ) . '" id="wbs-welcome-title">' . esc_html( $w['title'] ) . '</h2>'
			. '<p class="' . esc_attr( self::TEXT ) . '">' . esc_html( $w['text'] ) . '</p>'
			. '<div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">'
			. WPBun_AI_Builder_Ui::button( $w['button'], 'secondary', array( 'href' => $w['button_url'], 'class' => '!border-white', 'data-wbs-welcome-go' => '' ) )
			. $link . '</div></div>';
		$picture = '<div class="hidden min-w-0 md:block"><img class="ml-auto w-full max-w-[480px] rounded shadow-[0_12px_32px_rgba(0,0,0,0.25)]" src="' . esc_url( plugins_url( 'assets/images/' . self::PICTURE, WPBUN_AI_BUILDER_FILE ) ) . '" width="960" height="600" alt="" loading="lazy" decoding="async"></div>';

		return '<section class="' . esc_attr( self::BOX ) . '" data-wbs-welcome data-wbs-dismissable aria-labelledby="wbs-welcome-title">' . $text . $picture
			. '<div class="absolute right-3 top-3">' . self::form( '<button type="submit" class="' . esc_attr( self::CLOSE ) . '">' . WPBun_AI_Builder_Ui::icon( 'x', 'h-5 w-5' ) . '<span class="sr-only">' . esc_html__( 'Hide the welcome banner', 'wpbun-ai-builder' ) . '</span></button>' ) . '</div></section>';
	}

	/**
	 * A small form that posts to admin-post.php with the nonce: hide the banner, then come back here.
	 *
	 * @param string $button_html The button, already escaped.
	 */
	private static function form( string $button_html ): string {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-wbs-dismiss>'
			. '<input type="hidden" name="action" value="' . esc_attr( self::ACTION . '_hide' ) . '">' . wp_nonce_field( self::ACTION, '_wpnonce', true, false ) . $button_html . '</form>';
	}

	/**
	 * For Settings > About: whether this user hid the banner, and the address that shows it again.
	 *
	 * @return array{hidden:bool,show_url:string}
	 */
	public static function view(): array {
		// Not wp_nonce_url(): it escapes the & for HTML, and this address goes to a script as it is.
		$url = add_query_arg(
			array(
				'action'   => self::ACTION . '_show',
				'_wpnonce' => wp_create_nonce( self::ACTION ),
			),
			admin_url( 'admin-post.php' )
		);

		return array(
			'hidden'   => self::hidden(),
			'show_url' => $url,
		);
	}

	/**
	 * Hide or show the banner for the user who asks, once the nonce and the user check out.
	 *
	 * @param string $what  hide or show.
	 * @param string $nonce The request's nonce.
	 * @return bool Whether it was stored.
	 */
	public static function apply( string $what, string $nonce ): bool {
		return self::ours( $nonce ) && self::store( $what );
	}

	/**
	 * Whether a nonce is this action's, for a signed-in user.
	 *
	 * @param string $nonce The nonce.
	 */
	private static function ours( string $nonce ): bool {
		return get_current_user_id() > 0 && false !== wp_verify_nonce( $nonce, self::ACTION );
	}

	/**
	 * Store hide or show for the current user.
	 *
	 * @param string $what hide or show.
	 */
	private static function store( string $what ): bool {
		$user = get_current_user_id();
		if ( $user < 1 || ! in_array( $what, array( 'hide', 'show' ), true ) ) {
			return false;
		}
		if ( 'hide' === $what ) {
			update_user_meta( $user, self::META, '1' );
		} else {
			delete_user_meta( $user, self::META );
		}

		return true;
	}

	/**
	 * admin-post.php, the close button: WordPress reads the nonce (check_ajax_referer, which does not stop here).
	 */
	public static function handle_hide(): void {
		self::finish( false !== check_ajax_referer( self::ACTION, '_wpnonce', false ) && self::store( 'hide' ), (string) wp_get_referer() );
	}

	/**
	 * admin-post.php, "Show the welcome banner again" on Settings > About: back to Overview, where it shows.
	 */
	public static function handle_show(): void {
		self::finish( false !== check_ajax_referer( self::ACTION, '_wpnonce', false ) && self::store( 'show' ), WPBun_AI_Builder_Admin::url() );
	}

	/**
	 * Answer the script (it asks for JSON), or go back.
	 *
	 * @param bool   $done Whether it was stored.
	 * @param string $back Where to go back to.
	 */
	public static function finish( bool $done, string $back ): void {
		if ( wp_is_json_request() ) {
			$done ? wp_send_json_success() : wp_send_json_error( null, 403 );
		}
		if ( ! $done ) {
			wp_die( esc_html__( 'This link has expired. Go back, reload the page and try again.', 'wpbun-ai-builder' ), '', array( 'response' => 403 ) );
		}
		wp_safe_redirect( '' !== $back ? $back : WPBun_AI_Builder_Admin::url() );
		exit;
	}
}
