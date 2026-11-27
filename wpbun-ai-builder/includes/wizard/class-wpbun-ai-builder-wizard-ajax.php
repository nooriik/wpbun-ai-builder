<?php
/**
 * The setup wizard's own requests (admin-ajax). The build is not here: the wizard calls the builder's own actions
 * (wpbun_ai_builder_start, wpbun_ai_builder_step, wpbun_ai_builder_logo_mark in WPBun_AI_Builder_Admin_Ajax), so
 * there is one way to build.
 *
 *   wpbun_ai_builder_wizard_save       keep where this person is and what they typed (POST)
 *   wpbun_ai_builder_wizard_theme      dark or light, the same choice as Edit with AI (POST)
 *   wpbun_ai_builder_wizard_preview    the home page of a template in the chosen colours, as a page (GET, for a frame)
 *   wpbun_ai_builder_wizard_logo       "Let WPBun design one": the logo mark WPBun's AI draws (POST; calls WPBun once)
 *
 * Each checks the wizard's nonce and the capability to build.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard requests.
 */
final class WPBun_AI_Builder_Wizard_Ajax {

	const NONCE = 'wpbun_ai_builder_wizard';

	const ACTIONS = array(
		'wpbun_ai_builder_wizard_save'      => 'save',
		'wpbun_ai_builder_wizard_theme'     => 'theme',
		'wpbun_ai_builder_wizard_preview'   => 'preview',
		'wpbun_ai_builder_wizard_logo'      => 'logo',
		'wpbun_ai_builder_wizard_reference' => 'reference',
		'wpbun_ai_builder_wizard_website'   => 'website',
	);

	/**
	 * Register the actions (signed-in users only).
	 */
	public static function boot(): void {
		foreach ( self::ACTIONS as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * The nonce and the capability, or a refusal.
	 */
	private static function guard(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( self::NONCE, WPBun_AI_Builder_Wizard::CAPABILITY );
	}

	/**
	 * "Let WPBun design one" (round 7): the cleaned SVG of a logo mark, or the sentence that says the initials are
	 * used instead. The same answers are designed once (WPBun_AI_Builder_Ai_Logo keeps the result).
	 */
	public static function logo(): void {
		self::guard();
		$in = array();
		foreach ( array( 'name', 'kind', 'description', 'primary', 'accent', 'design', 'variant' ) as $name ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
			$in[ $name ] = isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) : '';
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 90 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged
		}
		$done = WPBun_AI_Builder_Ai_Logo::design( $in );
		if ( is_wp_error( $done ) ) {
			wp_send_json_error(
				array(
					'message' => $done->get_error_message(),
					'code'    => sanitize_key( $done->get_error_code() ),
				),
				200
			);
		}
		wp_send_json_success( $done );
	}

	/**
	 * Round 10, "Start from a website": ask WPBun to read the owner's link and answer what it found, with `remove`
	 * forget what was read, or with `look` (`site` or `plain`) keep the owner's choice of look. The link leaves this site only in the signed request to WPBun.
	 */
	public static function website(): void {
		self::guard();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		if ( ! empty( $_POST['remove'] ) ) {
			WPBun_AI_Builder_Website::forget();
			wp_send_json_success( WPBun_AI_Builder_Website::state() );
		}
		// The switch between the look of the website and the plain look of the design.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		if ( isset( $_POST['look'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
			wp_send_json_success( WPBun_AI_Builder_Website::set_plain( 'plain' === sanitize_key( wp_unslash( $_POST['look'] ) ) ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		$url  = isset( $_POST['url'] ) && is_string( $_POST['url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['url'] ) ) ) : '';
		// Round 11: without a connection this site reads the website itself, and copies it; nothing is sent to WPBun.
		$read = WPBun_AI_Builder_Website::read( $url, WPBun_AI_Builder_Wizard::ai_ready() );
		if ( is_wp_error( $read ) ) {
			wp_send_json_error(
				array(
					'message' => $read->get_error_message(),
					'code'    => sanitize_key( $read->get_error_code() ),
				),
				200
			);
		}
		wp_send_json_success( $read );
	}

	/**
	 * Round 9, "Start from a design": keep the owner's screenshot (drawn again, see WPBun_AI_Builder_Reference), or
	 * with `remove` take it away. Answers what the wizard shows about it.
	 */
	public static function reference(): void {
		self::guard();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		if ( ! empty( $_POST['remove'] ) ) {
			WPBun_AI_Builder_Reference::forget();
			wp_send_json_success( WPBun_AI_Builder_Reference::state() );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- guard() checked the nonce; only the temporary file is read, as a picture.
		$file = isset( $_FILES['file'] ) && is_array( $_FILES['file'] ) ? $_FILES['file'] : array();
		$path = is_string( $file['tmp_name'] ?? null ) ? $file['tmp_name'] : '';
		if ( 0 !== (int) ( $file['error'] ?? 4 ) || '' === $path || ! is_uploaded_file( $path ) ) {
			wp_send_json_error(
				array(
					'message' => in_array( (int) ( $file['error'] ?? 4 ), array( 1, 2 ), true )
						? __( 'That picture is larger than this site accepts. Save a smaller copy, then upload it again.', 'wpbun-ai-builder' )
						: __( 'The screenshot did not arrive. Choose the file again.', 'wpbun-ai-builder' ),
					'code'    => 'no_file',
				),
				200
			);
		}
		$kept = WPBun_AI_Builder_Reference::keep( $path );
		if ( is_wp_error( $kept ) ) {
			wp_send_json_error(
				array(
					'message' => $kept->get_error_message(),
					'code'    => sanitize_key( $kept->get_error_code() ),
				),
				200
			);
		}
		wp_send_json_success( $kept );
	}

	/**
	 * Keep the answers and the step. `state` is a JSON object: step, path, fields, pages_off.
	 */
	public static function save(): void {
		self::guard();
		$raw   = isset( $_POST['state'] ) && is_string( $_POST['state'] ) ? wp_unslash( $_POST['state'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, each value is checked in save_state().
		$state = strlen( $raw ) <= 20000 ? json_decode( $raw, true ) : null;
		if ( ! is_array( $state ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Your answers could not be read. Reload the page, then try again.', 'wpbun-ai-builder' ),
					'code'    => 'bad_state',
				),
				400
			);
		}
		$kept = WPBun_AI_Builder_Wizard::save_state( $state );
		wp_send_json_success( array( 'step' => $kept['step'] ) );
	}

	/**
	 * Dark or light. Kept on the person, shared with Edit with AI.
	 */
	public static function theme(): void {
		self::guard();
		$theme = isset( $_POST['theme'] ) && 'light' === $_POST['theme'] ? 'light' : 'dark';
		update_user_meta( get_current_user_id(), WPBun_AI_Builder_Edit_Screen::THEME_META, $theme );
		wp_send_json_success( array( 'theme' => $theme ) );
	}

	/**
	 * The preview page for the frame of the Colours step.
	 */
	public static function preview(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked right here, a GET for a frame.
		$nonce = isset( $_GET['nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['nonce'] ) ) : '';
		if ( false === wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( WPBun_AI_Builder_Wizard::CAPABILITY ) ) {
			status_header( 403 );
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo esc_html__( 'This preview is not available. Reload the setup page.', 'wpbun-ai-builder' );
			exit;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified above.
		$args = array(
			'design'  => isset( $_GET['design'] ) ? sanitize_key( wp_unslash( $_GET['design'] ) ) : '',
			'primary' => isset( $_GET['primary'] ) ? sanitize_text_field( wp_unslash( $_GET['primary'] ) ) : '',
			'accent'  => isset( $_GET['accent'] ) ? sanitize_text_field( wp_unslash( $_GET['accent'] ) ) : '',
			'name'    => isset( $_GET['name'] ) ? sanitize_text_field( wp_unslash( $_GET['name'] ) ) : '',
			'logo'    => isset( $_GET['logo'] ) ? absint( $_GET['logo'] ) : 0,
		);
		// phpcs:enable
		WPBun_AI_Builder_Wizard_Preview::send( $args );
		exit;
	}
}
