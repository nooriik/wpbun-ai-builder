<?php
/**
 * What a person has answered in the setup wizard so far, kept with their account: the step, the path, the fields
 * and the pages switched off.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard, the kept answers.
 */
final class WPBun_AI_Builder_Wizard_State {

	/**
	 * Where this person is and what they typed, as kept. Empty when they never started.
	 */
	public static function state(): array {
		$state = get_user_meta( get_current_user_id(), WPBun_AI_Builder_Options::USER_WIZARD, true );

		return is_array( $state ) ? $state : array();
	}

	/**
	 * Keep where this person is and what they typed. Every value is cut to its length and stripped of tags; unknown
	 * fields are dropped. Nothing here is trusted later: the build checks every answer again (Admin_Brief::clean).
	 *
	 * @param array $raw step, path, fields (name => value), pages_off (list of page addresses).
	 * @return array What was kept.
	 */
	public static function save_state( array $raw ): array {
		$step   = is_string( $raw['step'] ?? null ) && in_array( $raw['step'], WPBun_AI_Builder_Wizard::STEPS, true ) ? $raw['step'] : 'welcome';
		// Round 8: `scratch` (Start from scratch) needs no connection: without one the plain plan is built.
		$path   = 'scratch' === ( $raw['path'] ?? '' ) ? 'scratch' : ( 'ai' === ( $raw['path'] ?? '' ) && WPBun_AI_Builder_Wizard::ai_ready() ? 'ai' : 'template' );
		$fields = array();
		foreach ( WPBun_AI_Builder_Wizard::FIELDS as $name => $max ) {
			$value = $raw['fields'][ $name ] ?? null;
			if ( ! is_string( $value ) ) {
				continue;
			}
			$value           = in_array( $name, array( 'description', 'notes' ), true ) ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			$fields[ $name ] = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max, 'UTF-8' ) : substr( $value, 0, $max );
		}
		$off = array();
		foreach ( array_slice( is_array( $raw['pages_off'] ?? null ) ? $raw['pages_off'] : array(), 0, 100 ) as $slug ) {
			if ( is_string( $slug ) && 1 === preg_match( '/^[a-z0-9][a-z0-9\/-]{0,190}$/', $slug ) ) {
				$off[] = $slug;
			}
		}
		$state = array(
			'step'      => $step,
			'path'      => $path,
			'fields'    => $fields,
			'pages_off' => array_values( array_unique( $off ) ),
			'saved'     => time(),
		);
		update_user_meta( get_current_user_id(), WPBun_AI_Builder_Options::USER_WIZARD, $state );

		return $state;
	}

	/**
	 * The step the wizard opens on: the kept one; Done once built from the wizard; a build that was cut off goes
	 * back to the Pages step, from where it starts again.
	 */
	public static function start_step(): string {
		$state = self::state();
		$step  = (string) ( $state['step'] ?? 'welcome' );
		if ( 'done' === $step && ! WPBun_AI_Builder_Wizard_Activation::built() ) {
			$step = 'pages';
		}
		if ( 'build' === $step ) {
			$step = 'pages';
		}

		return in_array( $step, WPBun_AI_Builder_Wizard::STEPS, true ) ? $step : 'welcome';
	}
}
