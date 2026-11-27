<?php
/**
 * The requests of a build: the answers are checked and the steps planned (`start`), then one request runs one
 * step (`step`), so the screen shows progress and can retry a single step. The door is WPBun_AI_Builder_Admin_Ajax.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The builder's requests, the build.
 */
final class WPBun_AI_Builder_Ajax_Build {

	/**
	 * Check the answers of the flow. With problems: say which, by field. Without: keep the brief and answer the
	 * steps of the build. A site that is already in use gets its reasons first and needs `confirmed`.
	 */
	public static function start(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( WPBun_AI_Builder_Admin_Ajax::NONCE, 'manage_options' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The nonce was checked by the caller; clean() sanitises every field it reads.
		$checked = WPBun_AI_Builder_Admin_Brief::clean( (array) wp_unslash( $_POST ) );
		if ( array() !== $checked['errors'] ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'Some answers need another look. Each one is marked on its step.', 'wpbun-ai-builder' ), 'invalid', 422, array( 'errors' => $checked['errors'] ) );
		}
		$brief = $checked['brief'];

		if ( ! WPBun_AI_Builder_Plugin::theme_ready() && ! wp_get_theme( 'hello-wpbun' )->exists() ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'The designs need the Hello WPBun theme, and it is not installed on this site. Install it under Appearance, Themes, then build again.', 'wpbun-ai-builder' ), 'theme_missing', 409 );
		}

		$reasons = WPBun_AI_Builder_Admin_Plan::reasons();
		if ( array() !== $reasons && '1' !== sanitize_key( WPBun_AI_Builder_Ajax_Reply::field( 'confirmed' ) ) ) {
			wp_send_json_success(
				array(
					'needs_confirm' => true,
					'reasons'       => $reasons,
				)
			);
		}
		// "Build as drafts instead": only offered, and only kept, on a site that is already in use.
		$brief['as_drafts'] = array() !== $reasons && '1' === sanitize_key( WPBun_AI_Builder_Ajax_Reply::field( 'as_drafts' ) );

		$steps = WPBun_AI_Builder_Admin_Plan::steps( $brief );
		if ( is_wp_error( $steps ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( $steps->get_error_message(), 'no_plan', 409 );
		}

		$provider          = WPBun_AI_Builder_Admin_Plan::provider( $brief );
		$brief['ready']    = true;
		$brief['provider'] = WPBun_AI_Builder_Admin_Plan::needs_copy( $brief ) ? 'wpbun' : $provider->id();
		$brief['at']       = time();
		WPBun_AI_Builder_Admin_Brief::store( $brief );

		wp_send_json_success(
			array(
				'steps' => $steps,
				'note'  => $provider->note( $brief ),
			)
		);
	}

	/**
	 * Run one step of the build that start() planned.
	 */
	public static function step(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( WPBun_AI_Builder_Admin_Ajax::NONCE, 'manage_options' );

		$step    = sanitize_text_field( WPBun_AI_Builder_Ajax_Reply::field( 'step' ) );
		$replace = '1' === sanitize_key( WPBun_AI_Builder_Ajax_Reply::field( 'replace' ) );
		$brief   = WPBun_AI_Builder_Admin_Brief::stored();
		if ( empty( $brief['ready'] ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'There is no build to continue. Go back to the last step and press Build my website again.', 'wpbun-ai-builder' ), 'no_build', 409 );
		}
		if ( 1 !== preg_match( WPBun_AI_Builder_Admin_Plan::STEP, $step ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'That step is not part of this build. Reload the page and start the build again.', 'wpbun-ai-builder' ), 'unknown_step', 400 );
		}
		self::own_step( $brief, $step );

		$instruction = WPBun_AI_Builder_Admin_Plan::instruction( $brief, $step, $replace );
		if ( is_wp_error( $instruction ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( $instruction->get_error_message(), 'unknown_step', 400 );
		}

		$out     = WPBun_AI_Builder_Admin_Plan::run( $instruction );
		$is_page = 'create_page' === $instruction['do'];
		$answer  = array(
			'message' => $out['message'],
			'code'    => $out['code'],
		);
		if ( ! $out['ok'] ) {
			// A failed instruction is an answer, not a broken request: the screen offers Retry for this step.
			wp_send_json_error(
				$answer + array(
					'can_skip'    => $is_page,
					'can_replace' => $is_page && 'page_was_edited' === $out['code'],
				),
				200
			);
		}
		if ( $is_page ) {
			$answer['edit']  = esc_url_raw( (string) ( $out['result']['edit'] ?? '' ) );
			$answer['view']  = esc_url_raw( (string) ( $out['result']['view'] ?? '' ) );
			$built           = (int) ( $out['result']['page'] ?? 0 );
			$answer['ai']    = $built > 0 && '' !== $answer['edit'] ? esc_url_raw( WPBun_AI_Builder_Edit_Screen::url( $built ) ) : '';
			$answer['front'] = ! empty( $instruction['front_page'] );
		}
		if ( 'site' === $step ) {
			// Round 7: WordPress's own "Sample Page" and "Hello world!" post go to the Trash, only while untouched.
			// The build's undo list gets one entry to bring them back.
			$samples = WPBun_AI_Builder_Sample_Content::remove();
			if ( array() !== $samples['trashed'] ) {
				$answer['samples'] = count( $samples['trashed'] );
			}
		}
		if ( 'publish_site' === $instruction['do'] && WPBun_AI_Builder_Admin_Plan::is_live() ) {
			// The build-done screen then says the site is online and links to it.
			$answer['home'] = esc_url_raw( home_url( '/' ) );
		}

		wp_send_json_success( $answer );
	}

	/**
	 * The copy step: WPBun's AI writes the words of every page (one signed request), and the answer is the rest of
	 * the build's steps, planned from those words. When WPBun cannot write them, the screen offers to try again or
	 * to build with the sample text instead (`can_sample`).
	 *
	 * @param array $brief The stored brief.
	 */
	/**
	 * The steps that answer for themselves and end the request: WPBun writing the words, and the steps of a clone
	 * (round 11: the site's details, one page of the source each, the last touches).
	 *
	 * @param array  $brief The stored brief.
	 * @param string $step  The step's id.
	 */
	private static function own_step( array $brief, string $step ): void {
		if ( 'copy' === $step ) {
			self::copy_step( $brief );
		}
		if ( 0 === strpos( $step, 'clone' ) ) {
			self::clone_step( $brief, $step );
		}
	}

	/**
	 * One step of a clone: answered here, so the instruction list of a design-built site is not asked for it.
	 *
	 * @param array  $brief The stored brief.
	 * @param string $step  The step's id.
	 */
	private static function clone_step( array $brief, string $step ): void {
		$out = WPBun_AI_Builder_Clone_Build::run( $brief, $step );
		if ( is_wp_error( $out ) ) {
			wp_send_json_error(
				array(
					'message'  => $out->get_error_message(),
					'code'     => $out->get_error_code(),
					// A page that cannot be copied is skipped; the site's details are not.
					'can_skip' => 0 === strpos( $step, 'clone:/' ),
				),
				200
			);
		}
		wp_send_json_success( $out + array( 'code' => 'ok' ) );
	}

	private static function copy_step( array $brief ): void {
		if ( 'ai' !== ( $brief['copy'] ?? '' ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'This build uses the sample text, so there is nothing to write. Go on with the next step.', 'wpbun-ai-builder' ), 'unknown_step', 400 );
		}
		$copy = WPBun_AI_Builder_Ai_Copy::stored( $brief );
		if ( null === $copy ) {
			$copy = WPBun_AI_Builder_Ai_Copy::fetch( $brief );
		}
		if ( is_wp_error( $copy ) ) {
			wp_send_json_error(
				array(
					'message'    => WPBun_AI_Builder_Ai_Copy::message( $copy ),
					'code'       => $copy->get_error_code(),
					'can_skip'   => false,
					'can_sample' => true,
				),
				200
			);
		}
		$steps = WPBun_AI_Builder_Admin_Plan::steps( $brief );
		if ( is_wp_error( $steps ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( $steps->get_error_message(), 'no_plan', 409 );
		}
		$count = count(
			array_filter(
				$steps,
				static function ( array $one ): bool {
					return 0 === strpos( $one['id'], 'page:' );
				}
			)
		);
		$brief['provider'] = 'wpbun';
		WPBun_AI_Builder_Admin_Brief::store( $brief );

		wp_send_json_success(
			array(
				/* translators: %s: number of pages. */
				'message' => sprintf( _n( 'The words of %s page are written.', 'The words of %s pages are written.', $count, 'wpbun-ai-builder' ), number_format_i18n( $count ) ),
				'steps'   => $steps,
			)
		);
	}
}
