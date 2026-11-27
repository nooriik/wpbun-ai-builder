<?php
/**
 * The check of the plugin's preferences: one value, and a set of them that is saved whole or not at all. The
 * settings themselves are WPBun_AI_Builder_Settings.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings, the check.
 */
final class WPBun_AI_Builder_Settings_Cleaner {

	/**
	 * One value checked.
	 *
	 * @param string $key   The setting.
	 * @param mixed  $value What was sent.
	 * @return mixed|WP_Error The clean value.
	 */
	public static function clean_one( string $key, $value ) {
		switch ( $key ) {
			case 'toolbar_link':
			case 'mcp_enabled':
				if ( is_bool( $value ) ) {
					return $value;
				}
				if ( in_array( $value, array( 0, 1, '0', '1' ), true ) ) {
					return 1 === (int) $value;
				}

				return new WP_Error( 'wpbun_setting_invalid', __( 'Turn this on or off.', 'wpbun-ai-builder' ) );
			case 'edit_types':
				// A list of post type names. Whether each is a public type of this site is checked on save (clean()).
				if ( ! is_array( $value ) || count( $value ) > 100 ) {
					return new WP_Error( 'wpbun_setting_invalid', __( 'Tick the kinds of content Edit with AI may open.', 'wpbun-ai-builder' ) );
				}
				$names = array();
				foreach ( $value as $name ) {
					if ( ! is_string( $name ) || 1 !== preg_match( '/^[a-z0-9_-]{1,20}$/', $name ) ) {
						return new WP_Error( 'wpbun_setting_invalid', __( 'Tick the kinds of content Edit with AI may open.', 'wpbun-ai-builder' ) );
					}
					$names[] = $name;
				}

				return array_values( array_unique( $names ) );
			case 'build_model':
				// A listed model id, exactly, or an older version's token (stored as its id); another case or spaces
				// around it are refused.
				$id = WPBun_AI_Builder_Settings::model_id( $value );

				return null !== $id && in_array( $id, WPBun_AI_Builder_Settings::BUILD_MODELS, true ) ? $id
					: new WP_Error( 'wpbun_setting_invalid', __( 'Pick Claude Haiku 5.5, Claude Sonnet 5.5 or Claude Opus 5.5.', 'wpbun-ai-builder' ) );
			case 'edit_model':
				$id = WPBun_AI_Builder_Settings::model_id( $value );

				return null !== $id && in_array( $id, WPBun_AI_Builder_Settings::EDIT_MODELS, true ) ? $id
					: new WP_Error( 'wpbun_setting_invalid', __( 'Pick Automatic, Claude Haiku 5.5, Claude Sonnet 5.5 or Claude Opus 5.5.', 'wpbun-ai-builder' ) );
		}

		return new WP_Error( 'wpbun_setting_unknown', __( 'There is no such setting.', 'wpbun-ai-builder' ) );
	}

	/**
	 * Settings checked: only the keys given, on top of the current ones. Nothing is stored here.
	 *
	 * @param mixed $in What was sent: setting => value.
	 * @return array|WP_Error The whole set, or an error whose data `fields` says what is wrong with each one.
	 */
	public static function clean( $in ) {
		if ( ! is_array( $in ) || array() === $in ) {
			return new WP_Error( 'wpbun_settings_empty', __( 'Nothing was sent to save.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		$out    = WPBun_AI_Builder_Settings::all();
		$fields = array();
		foreach ( $in as $key => $value ) {
			if ( ! is_string( $key ) || ! array_key_exists( $key, $out ) ) {
				$fields[ is_string( $key ) ? $key : 'setting' ] = __( 'There is no such setting.', 'wpbun-ai-builder' );
				continue;
			}
			$clean = self::clean_one( $key, $value );
			if ( ! is_wp_error( $clean ) && 'edit_types' === $key ) {
				$clean = self::public_types( $clean );
			}
			if ( is_wp_error( $clean ) ) {
				$fields[ $key ] = $clean->get_error_message();
			} else {
				$out[ $key ] = $clean;
			}
		}
		if ( array() !== $fields ) {
			return new WP_Error(
				'wpbun_settings_invalid',
				__( 'Nothing was saved. Fix the marked setting, then save again.', 'wpbun-ai-builder' ),
				array(
					'status' => 422,
					'fields' => $fields,
				)
			);
		}

		return $out;
	}

	/**
	 * The ticked post types on save: each must be one the owner may tick (a public type of this site), and one at
	 * least must be ticked.
	 *
	 * @param string[] $names Post type names.
	 * @return string[]|WP_Error
	 */
	private static function public_types( array $names ) {
		$known = array_keys( WPBun_AI_Builder_Settings::choosable_types() );
		if ( array() === $names ) {
			return new WP_Error( 'wpbun_setting_invalid', __( 'Tick at least one kind of content, for example Pages.', 'wpbun-ai-builder' ) );
		}
		foreach ( $names as $name ) {
			if ( ! in_array( $name, $known, true ) ) {
				/* translators: %s: a post type name. */
				return new WP_Error( 'wpbun_setting_invalid', sprintf( __( '“%s” is not a kind of content on this site. Reload the page and tick again.', 'wpbun-ai-builder' ), $name ) );
			}
		}

		return $names;
	}
}
