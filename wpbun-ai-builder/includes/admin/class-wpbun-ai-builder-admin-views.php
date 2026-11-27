<?php
/**
 * What the builder's screens in wp-admin are drawn with: the views of this folder, the place a field's problem is
 * shown, and the dialog the questions are asked in.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The builder's screens, the shared parts.
 */
final class WPBun_AI_Builder_Admin_Views {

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
	 * The place a field's problem is shown, as HTML. The script fills it; a screen reader hears it.
	 *
	 * @param string $field The field's name.
	 */
	public static function error( string $field ): string {
		return self::view( 'error', array( 'field' => $field ) );
	}

	/**
	 * The place of the problem of each of the fields named, by field.
	 *
	 * @param array $fields The fields' names.
	 */
	public static function errors( array $fields ): array {
		$errors = array();
		foreach ( $fields as $field ) {
			$errors[ $field ] = self::error( $field );
		}

		return $errors;
	}

	/**
	 * The dialog the builder's screens ask their questions in, as HTML. The script fills it.
	 */
	public static function dialog(): string {
		return self::view( 'dialog', array() );
	}
}
