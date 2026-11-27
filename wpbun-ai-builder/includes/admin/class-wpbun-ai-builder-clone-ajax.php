<?php
/**
 * Round 11, the site clone in the owner's own browser: the requests of the capture (docs/wordpress-builder/
 * round-11-clone.md). All of them are for a signed-in administrator, with the clone's own nonce:
 *
 * - `clone_open`: fetch a page of the website that was read (guarded), prepare it and answer a ticket;
 * - `clone_frame` (GET): the prepared page, for the wizard's hidden frame, with its Content-Security-Policy;
 * - `clone_file` (GET): a font file the page's stylesheets name, by ticket and key;
 * - `clone_snapshot`: the snapshot the browser measured; cleaned, converted and checked here, kept for the step;
 * - `clone_files`: fetch a share of a captured page's pictures and fonts (several shares run side by side);
 * - `clone_page`: one page after the build: fetch its files, write it (answers "again" while files are left);
 * - `clone_choose`: keep which pages the owner wants; `clone_state`: the pages, chosen, done and to do.
 *
 * No request goes to WPBun, and what the browser posts is never trusted: the snapshot is cleaned node by node.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The clone's requests.
 */
final class WPBun_AI_Builder_Clone_Ajax {

	const NONCE = 'wpbun_ai_builder_clone';

	const ACTIONS = array(
		'wpbun_ai_builder_clone_open'     => 'open',
		'wpbun_ai_builder_clone_frame'    => 'frame',
		'wpbun_ai_builder_clone_file'     => 'file',
		'wpbun_ai_builder_clone_snapshot' => 'snapshot',
		'wpbun_ai_builder_clone_files'    => 'files',
		'wpbun_ai_builder_clone_page'     => 'page',
		'wpbun_ai_builder_clone_choose'   => 'choose',
		'wpbun_ai_builder_clone_state'    => 'state',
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
	 * What a screen's script needs to capture pages.
	 *
	 * @return array
	 */
	public static function script_data(): array {
		return array(
			'nonce'  => wp_create_nonce( self::NONCE ),
			'frame'  => add_query_arg(
				array(
					'action' => 'wpbun_ai_builder_clone_frame',
					'nonce'  => wp_create_nonce( self::NONCE ),
				),
				admin_url( 'admin-ajax.php' )
			),
			'widths' => array( array( 1440, 900 ), array( 820, 1100 ), array( 390, 844 ) ),
		);
	}

	/**
	 * The page the request names: one of the plan of the website that was read.
	 *
	 * @return array `page` (path, kind, title), `plan`.
	 */
	private static function asked(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The caller checked the nonce.
		$path = isset( $_POST['path'] ) && is_string( $_POST['path'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['path'] ) ), '/' ) : '';
		$plan = WPBun_AI_Builder_Clone_Queue::plan();
		foreach ( $plan['ready'] ? $plan['pages'] : array() as $page ) {
			if ( $page['path'] === $path ) {
				return array(
					'page' => $page,
					'plan' => $plan,
				);
			}
		}
		WPBun_AI_Builder_Ajax_Reply::fail( __( 'That page is not one of the website that was read. Read the website again, then try once more.', 'wpbun-ai-builder' ), 'unknown_page', 400 );

		return array();
	}

	/**
	 * Fetch and prepare a page for the frame.
	 */
	public static function open(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( self::NONCE, 'manage_options' );
		$asked = self::asked();
		$door  = add_query_arg(
			array(
				'action' => 'wpbun_ai_builder_clone_file',
				'nonce'  => wp_create_nonce( self::NONCE ),
			),
			admin_url( 'admin-ajax.php' )
		);
		$made  = WPBun_AI_Builder_Clone_Frame::open( $asked['plan']['url'] . '/' . $asked['page']['path'], $door );
		if ( is_wp_error( $made ) ) {
			self::refuse( $made );
		}
		if ( $made['shell'] ) {
			WPBun_AI_Builder_Clone_Frame::close( $made['ticket'] );
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'This page is drawn by scripts, so there is nothing on it to read without them. It cannot be copied in the browser.', 'wpbun-ai-builder' ), 'app_shell', 200 );
		}
		wp_send_json_success( $made );
	}

	/**
	 * An error as the screen shows it: the page can be skipped.
	 *
	 * @param WP_Error $error The error.
	 */
	private static function refuse( WP_Error $error ): void {
		wp_send_json_error(
			array(
				'message'  => $error->get_error_message(),
				'code'     => sanitize_key( $error->get_error_code() ),
				'can_skip' => true,
			),
			200
		);
	}

	/**
	 * What is kept under the ticket of a GET request, or the end of the request.
	 *
	 * @return array
	 */
	private static function ticket(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked right here.
		$nonce = isset( $_GET['nonce'] ) && is_string( $_GET['nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['nonce'] ) ) : '';
		$kept  = false !== wp_verify_nonce( $nonce, self::NONCE ) && current_user_can( 'manage_options' ) && isset( $_GET['t'] ) && is_string( $_GET['t'] )
			? WPBun_AI_Builder_Clone_Frame::kept( sanitize_text_field( wp_unslash( $_GET['t'] ) ) )
			: null;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( null === $kept ) {
			status_header( 403 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Content-Type-Options: nosniff' );
			exit;
		}

		return $kept;
	}

	/**
	 * The prepared page, for the hidden frame.
	 */
	public static function frame(): void {
		$kept = self::ticket();
		foreach ( WPBun_AI_Builder_Clone_Frame::headers( $kept ) as $line ) {
			header( $line );
		}
		echo $kept['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A document without scripts (WPBun_AI_Builder_Clone_Html), served with a policy that runs none.
		exit;
	}

	/**
	 * A font file of the page in the frame.
	 */
	public static function file(): void {
		$kept = self::ticket();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- ticket() checked the nonce.
		$key  = isset( $_GET['k'] ) && is_string( $_GET['k'] ) ? sanitize_key( wp_unslash( $_GET['k'] ) ) : '';
		$font = 1 === preg_match( '/^[0-9a-f]{40}$/', $key ) ? WPBun_AI_Builder_Clone_Frame::font( $kept, $key ) : null;
		header( 'X-Content-Type-Options: nosniff' );
		if ( null === $font ) {
			status_header( 404 );
			exit;
		}
		header( 'Content-Type: ' . $font['type'] );
		header( 'Content-Length: ' . strlen( $font['bytes'] ) );
		header( 'Cache-Control: private, max-age=600' );
		header( 'Cross-Origin-Resource-Policy: same-origin' );
		echo $font['bytes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A font file, checked by its first bytes, sent as a font.
		exit;
	}

	/**
	 * The snapshot of a page: cleaned, converted and checked, then kept for the page's step.
	 */
	public static function snapshot(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( self::NONCE, 'manage_options' );
		$asked = self::asked();
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The nonce is checked; the JSON is decoded and then cleaned value by value (WPBun_AI_Builder_Clone_Snapshot).
		$raw    = isset( $_POST['snapshot'] ) && is_string( $_POST['snapshot'] ) ? wp_unslash( $_POST['snapshot'] ) : '';
		$ticket = isset( $_POST['ticket'] ) && is_string( $_POST['ticket'] ) ? sanitize_text_field( wp_unslash( $_POST['ticket'] ) ) : '';
		$time   = array();
		foreach ( array( 'fetch', 'load', 'wide', 'tablet', 'phone', 'capture' ) as $part ) {
			$time[ $part ] = isset( $_POST[ 'time_' . $part ] ) ? round( max( 0, min( 600, (float) $_POST[ 'time_' . $part ] ) ), 2 ) : 0;
		}
		// phpcs:enable
		$kept = WPBun_AI_Builder_Clone_Frame::kept( $ticket );
		$data = strlen( $raw ) <= WPBun_AI_Builder_Clone_Snapshot::BYTES ? json_decode( $raw, true, 64 ) : null;
		if ( null === $kept || ! is_array( $data ) ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'This page could not be read in your browser. Skip it, or try it again.', 'wpbun-ai-builder' ), 'bad_snapshot', 200 );
		}
		WPBun_AI_Builder_Clone_Frame::close( $ticket );
		$data = self::sources( $data, $kept );
		$made = WPBun_AI_Builder_Clone_Step::keep( $data, $asked['plan']['url'], $asked['page']['path'], array_column( $asked['plan']['pages'], 'path' ), $time );
		if ( is_wp_error( $made ) ) {
			self::refuse( $made );
		}
		wp_send_json_success( $made );
	}

	/**
	 * A snapshot with the addresses of its font files as the source has them: in the frame they came through this
	 * site's file door.
	 *
	 * @param array $data The decoded snapshot.
	 * @param array $kept What is kept under the ticket.
	 */
	private static function sources( array $data, array $kept ): array {
		$faces = is_array( $data['fonts']['faces'] ?? null ) ? $data['fonts']['faces'] : array();
		foreach ( $faces as $i => $face ) {
			foreach ( is_array( $face['src'] ?? null ) ? $face['src'] : array() as $j => $source ) {
				$url = is_array( $source ) && is_string( $source[0] ?? null ) ? $source[0] : '';
				if ( 1 === preg_match( '/[?&]k=([0-9a-f]{40})\b/', $url, $found ) && false !== strpos( $url, 'wpbun_ai_builder_clone_file' ) ) {
					$data['fonts']['faces'][ $i ]['src'][ $j ][0] = is_string( $kept['fonts'][ $found[1] ] ?? null ) ? $kept['fonts'][ $found[1] ] : '';
				}
			}
		}

		return $data;
	}

	/**
	 * A share of a captured page's files.
	 */
	public static function files(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( self::NONCE, 'manage_options' );
		$asked = self::asked();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$part = isset( $_POST['part'] ) ? max( 0, min( 7, (int) $_POST['part'] ) ) : 0;
		$of   = isset( $_POST['of'] ) ? max( 1, min( 8, (int) $_POST['of'] ) ) : 1;
		// phpcs:enable
		wp_send_json_success( array( 'left' => WPBun_AI_Builder_Clone_Step::files( $asked['page']['path'], $part, $of ) ) );
	}

	/**
	 * One page after the build: its files, then the page itself.
	 */
	public static function page(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( self::NONCE, 'manage_options' );
		$asked = self::asked();
		$state = WPBun_AI_Builder_Clone_State::get();
		if ( empty( $state['built'] ) || ( $state['url'] ?? '' ) !== $asked['plan']['url'] ) {
			WPBun_AI_Builder_Ajax_Reply::fail( __( 'The home page is copied first. Build the website in the setup wizard, then copy more pages.', 'wpbun-ai-builder' ), 'no_build', 409 );
		}
		$brief = array(
			'website'   => array( 'url' => $asked['plan']['url'] ),
			'as_drafts' => ! empty( $state['drafts'] ),
		);
		$out   = WPBun_AI_Builder_Clone_Step::page( $brief, $asked['page'], (string) ( $state['design'] ?? '' ) );
		if ( is_wp_error( $out ) ) {
			self::refuse( $out );
		}
		wp_send_json_success( $out );
	}

	/**
	 * Keep which pages the owner wants copied.
	 */
	public static function choose(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( self::NONCE, 'manage_options' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$mode  = isset( $_POST['mode'] ) && is_string( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'home';
		$paths = isset( $_POST['paths'] ) && is_array( $_POST['paths'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['paths'] ) ) : array();
		// phpcs:enable
		WPBun_AI_Builder_Clone_Queue::choose( $mode, array_slice( $paths, 0, WPBun_AI_Builder_Clone_Plan::PAGES ) );
		wp_send_json_success( WPBun_AI_Builder_Clone_Queue::state() );
	}

	/**
	 * The pages: chosen, done and to do.
	 */
	public static function state(): void {
		WPBun_AI_Builder_Ajax_Guard::referer( self::NONCE, 'manage_options' );
		wp_send_json_success( WPBun_AI_Builder_Clone_Queue::state() );
	}
}
