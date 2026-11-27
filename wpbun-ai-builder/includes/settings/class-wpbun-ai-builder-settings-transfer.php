<?php
/**
 * The plugin's preferences as a file: what is exported, and what an import accepts. No key and no connection is
 * ever in the file, and a file that holds one is refused.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings, export and import.
 */
final class WPBun_AI_Builder_Settings_Transfer {

	/**
	 * The settings as a file: preferences only, never the connection, a key or anything about a person.
	 */
	public static function export(): array {
		return array(
			'plugin'   => 'wpbun-ai-builder',
			'format'   => WPBun_AI_Builder_Settings::FORMAT,
			'version'  => defined( 'WPBUN_AI_BUILDER_VERSION' ) ? WPBUN_AI_BUILDER_VERSION : '',
			'settings' => WPBun_AI_Builder_Settings::all(),
		);
	}

	/**
	 * Store the settings of an exported file. All or nothing: one bad value and nothing changes.
	 *
	 * @param mixed $json The file's text.
	 * @return array|WP_Error `settings` (now), `skipped` (names of settings this version does not know).
	 */
	public static function import( $json ) {
		$refuse = static function ( string $message ): WP_Error {
			return new WP_Error( 'wpbun_import_invalid', $message, array( 'status' => 422 ) );
		};
		if ( ! is_string( $json ) || '' === trim( $json ) ) {
			return $refuse( __( 'Choose a settings file exported from this screen.', 'wpbun-ai-builder' ) );
		}
		if ( strlen( $json ) > WPBun_AI_Builder_Settings::IMPORT_MAX ) {
			return $refuse( __( 'That file is too large to be a settings file. Choose the file exported from this screen.', 'wpbun-ai-builder' ) );
		}
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) ) {
			return $refuse( __( 'That file is not a settings file: it could not be read as JSON. Choose the file exported from this screen.', 'wpbun-ai-builder' ) );
		}
		if ( self::holds_secret( $data ) ) {
			return $refuse( __( 'That file holds a key or a password. Settings files never carry one, so it was not imported. Export the settings again from this screen.', 'wpbun-ai-builder' ) );
		}
		if ( 'wpbun-ai-builder' !== ( $data['plugin'] ?? null ) || ! is_array( $data['settings'] ?? null ) ) {
			return $refuse( __( 'That file is not a WPBun AI Builder settings file. Choose the file exported from this screen.', 'wpbun-ai-builder' ) );
		}
		if ( WPBun_AI_Builder_Settings::FORMAT !== ( $data['format'] ?? null ) ) {
			return $refuse( __( 'That settings file was made by another version of the plugin and cannot be read. Update the plugin, then try again.', 'wpbun-ai-builder' ) );
		}
		$known   = array_intersect_key( $data['settings'], WPBun_AI_Builder_Settings::defaults() );
		$skipped = array_values( array_filter( array_keys( array_diff_key( $data['settings'], WPBun_AI_Builder_Settings::defaults() ) ), 'is_string' ) );
		if ( array() === $known ) {
			return $refuse( __( 'That file has no settings this version of the plugin knows. Nothing was changed.', 'wpbun-ai-builder' ) );
		}
		$saved = WPBun_AI_Builder_Settings::save( $known );
		if ( is_wp_error( $saved ) ) {
			$fields = (array) ( $saved->get_error_data()['fields'] ?? array() );
			$first  = (string) array_key_first( $fields );

			/* translators: 1: the setting's name in the file, 2: what is wrong with it. */
			return $refuse( sprintf( __( 'Nothing was imported. The setting “%1$s” in the file is not valid: %2$s', 'wpbun-ai-builder' ), $first, (string) reset( $fields ) ) );
		}

		return array(
			'settings' => $saved,
			'skipped'  => $skipped,
		);
	}

	/**
	 * Whether data holds anything named like a secret, at any depth.
	 *
	 * @param array $data The data.
	 */
	public static function holds_secret( array $data ): bool {
		foreach ( $data as $key => $value ) {
			if ( is_string( $key ) && 1 === preg_match( '/key|secret|token|password|pass$/i', $key ) ) {
				return true;
			}
			if ( is_array( $value ) && self::holds_secret( $value ) ) {
				return true;
			}
		}

		return false;
	}
}
