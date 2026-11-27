<?php
/**
 * Runs one instruction of a build through the plugin's own instruction handler, as the signed-in user, and says
 * what happened in plain words.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * One build step, run.
 */
final class WPBun_AI_Builder_Build_Runner {

	/**
	 * Run one instruction through the handler, as the signed-in user, and say what happened in plain words.
	 *
	 * @param array $instruction An instruction of protocol 1.
	 * @param bool  $dry_run     True to only look: the handler answers what would happen and changes nothing.
	 * @return array `ok`, `code` ('' when ok), `message`, `result` (the handler's answer for the instruction).
	 */
	public static function run( array $instruction, bool $dry_run = false ): array {
		$answer = WPBun_AI_Builder_Handler::handle(
			array(
				'protocol'     => WPBun_AI_Builder_Instructions::PROTOCOL,
				'id'           => 'admin-' . bin2hex( random_bytes( 8 ) ),
				'instructions' => array( $instruction ),
			) + ( $dry_run ? array( 'dry_run' => true ) : array() )
		);
		$result = is_array( $answer['results'][0] ?? null ) ? $answer['results'][0] : array();

		if ( empty( $answer['ok'] ) ) {
			$code    = (string) ( $result['error']['code'] ?? ( $answer['errors'][0]['code'] ?? 'failed' ) );
			$message = (string) ( $result['error']['message'] ?? '' );
			if ( '' === $message ) {
				// Refused by the protocol check. Its sentences are written for a developer, so they go to the log.
				if ( isset( $answer['errors'][0]['message'] ) ) {
					error_log( 'WPBun AI Builder: ' . $instruction['do'] . ' was refused: ' . $answer['errors'][0]['at'] . ' ' . $answer['errors'][0]['message'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
				$message = __( 'This step was refused before anything was changed. Try it again. If it fails again, reload the page and start the build once more.', 'wpbun-ai-builder' );
			}

			if ( 'page_was_edited' === $code ) {
				// The handler's own sentence tells WPBun which field to send. The customer gets buttons instead.
				/* translators: %s: page title. */
				$message = sprintf( __( 'You edited the page %s by hand after it was built, so it was left as it is. Keep your page, or build over your edits.', 'wpbun-ai-builder' ), (string) ( $instruction['title'] ?? '' ) );
			}

			if ( 'step_failed' === $code ) {
				// A PHP error inside the step. The handler's sentence is about a run of several steps; here it is one.
				$message = __( 'This step hit an error on your site and did not finish. Try it again. If it stops again, the reason is in the PHP error log of your site.', 'wpbun-ai-builder' );
			}

			return array(
				'ok'      => false,
				'code'    => $code,
				'message' => $message,
				'result'  => array(),
			);
		}

		return array(
			'ok'      => true,
			'code'    => '',
			'message' => self::done( $instruction, $result ),
			'result'  => $result,
		);
	}

	/**
	 * What a finished step did, in a short sentence.
	 *
	 * @param array $instruction The instruction.
	 * @param array $result      The handler's answer for it.
	 */
	private static function done( array $instruction, array $result ): string {
		$changed = ! empty( $result['changed'] );
		switch ( $instruction['do'] ) {
			case 'set_site':
				return $changed ? __( 'Saved.', 'wpbun-ai-builder' ) : __( 'Already saved.', 'wpbun-ai-builder' );
			case 'apply_design':
				$text = $changed ? __( 'The design is in use.', 'wpbun-ai-builder' ) : __( 'The design was already in use.', 'wpbun-ai-builder' );
				$kept = array_values( array_intersect( array( 'header', 'footer' ), (array) ( $result['kept'] ?? array() ) ) );
				if ( array( 'header', 'footer' ) === $kept ) {
					$text .= ' ' . __( 'You edited the header and the footer, so both were kept as they are.', 'wpbun-ai-builder' );
				} elseif ( array( 'header' ) === $kept ) {
					$text .= ' ' . __( 'You edited the header, so it was kept as it is.', 'wpbun-ai-builder' );
				} elseif ( array( 'footer' ) === $kept ) {
					$text .= ' ' . __( 'You edited the footer, so it was kept as it is.', 'wpbun-ai-builder' );
				}

				return $text;
			case 'set_brand':
			case 'set_look':
				return $changed ? __( 'Set.', 'wpbun-ai-builder' ) : __( 'Already set.', 'wpbun-ai-builder' );
			case 'create_page':
				if ( ! $changed ) {
					return __( 'Already up to date.', 'wpbun-ai-builder' );
				}

				return 'publish' === ( $result['status'] ?? '' ) ? __( 'Built and published.', 'wpbun-ai-builder' ) : __( 'Built as a draft.', 'wpbun-ai-builder' );
			case 'set_menu':
				return $changed ? __( 'The menu is set.', 'wpbun-ai-builder' ) : __( 'The menu was already set.', 'wpbun-ai-builder' );
			case 'publish_site':
				return WPBun_AI_Builder_Build_Status::published( $result );
			case 'undo':
				return $changed ? __( 'The change was undone.', 'wpbun-ai-builder' ) : __( 'That change was already undone.', 'wpbun-ai-builder' );
		}

		return __( 'Done.', 'wpbun-ai-builder' );
	}
}
