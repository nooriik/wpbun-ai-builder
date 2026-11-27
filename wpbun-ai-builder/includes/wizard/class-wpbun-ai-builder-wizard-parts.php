<?php
/**
 * What every step of the setup wizard is made of: the views of this folder, a field's starting value, the place a
 * field's problem is shown, a step's heading and its foot.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard, the shared parts of a step.
 */
final class WPBun_AI_Builder_Wizard_Parts {

	/**
	 * A view of this folder, drawn with what it is given.
	 *
	 * @param string $name The file in views/, without `.php`.
	 * @param array  $view What the view shows; the file reads nothing else.
	 * @throws Throwable What the view threw, after its output was thrown away.
	 */
	public static function view( string $name, array $view ): string {
		ob_start();
		try {
			require __DIR__ . '/views/' . $name . '.php';
		} catch ( Throwable $e ) {
			ob_end_clean();
			throw $e;
		}

		return (string) ob_get_clean();
	}

	/**
	 * One field's starting value: what this person typed in the wizard, else the answer of the last build, else ''.
	 *
	 * @param array  $fields The wizard's kept fields.
	 * @param array  $brief  The stored brief.
	 * @param string $name   The field.
	 */
	public static function value( array $fields, array $brief, string $name ): string {
		if ( isset( $fields[ $name ] ) && is_string( $fields[ $name ] ) ) {
			return $fields[ $name ];
		}
		$contact = is_array( $brief['contact'] ?? null ) ? $brief['contact'] : array();
		$brand   = is_array( $brief['brand'] ?? null ) ? $brief['brand'] : array();
		if ( in_array( $name, array( 'email', 'phone', 'street', 'city', 'postcode', 'country', 'hours', 'area' ), true ) ) {
			return is_string( $contact[ $name ] ?? null ) ? $contact[ $name ] : '';
		}
		if ( in_array( $name, array( 'colour_mode', 'primary', 'accent', 'logo_mode' ), true ) ) {
			return is_string( $brand[ $name ] ?? null ) ? $brand[ $name ] : '';
		}
		if ( 'logo_id' === $name ) {
			return (string) (int) ( $brand['logo_id'] ?? 0 );
		}

		return is_string( $brief[ $name ] ?? null ) ? $brief[ $name ] : '';
	}

	/**
	 * The starting value of every field the wizard keeps, by field.
	 *
	 * @param array $fields The wizard's kept fields.
	 * @param array $brief  The stored brief.
	 */
	public static function values( array $fields, array $brief ): array {
		$values = array();
		foreach ( array_keys( WPBun_AI_Builder_Wizard::FIELDS ) as $name ) {
			$values[ $name ] = self::value( $fields, $brief, $name );
		}

		return $values;
	}

	/**
	 * The place a field's problem is shown, as HTML, for each of the fields named.
	 *
	 * @param array $fields The fields' names.
	 */
	public static function errors( array $fields ): array {
		$errors = array();
		foreach ( $fields as $field ) {
			$errors[ $field ] = self::view( 'error', array( 'field' => $field ) );
		}

		return $errors;
	}

	/**
	 * A step's heading and one line under it, as HTML.
	 *
	 * @param string $key   The step.
	 * @param string $title The heading.
	 * @param string $text  The line, or ''.
	 */
	public static function head( string $key, string $title, string $text = '' ): string {
		return self::view(
			'head',
			array(
				'key'   => $key,
				'title' => $title,
				'text'  => $text,
			)
		);
	}

	/**
	 * The foot of a step, as HTML: Back on the left, the way on on the right.
	 *
	 * @param string $back     The Back label, or '' for none.
	 * @param string $next     The Continue label.
	 * @param string $skip     A "Skip" label, or ''.
	 * @param string $next_key data-next or data-build.
	 */
	public static function foot( string $back, string $next, string $skip = '', string $next_key = 'data-next' ): string {
		return self::view(
			'foot',
			array(
				'back'       => $back,
				'next'       => $next,
				'skip'       => $skip,
				'next_key'   => $next_key,
				'icons_html' => WPBun_AI_Builder_Wizard_Icons::all(),
			)
		);
	}
}
