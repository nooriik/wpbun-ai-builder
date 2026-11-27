<?php
/**
 * Writing the terms, the settings and the add-ons' settings of a site file. Each option is checked before it is
 * stored: the plugin's preferences by the Settings screen's own check, the SEO settings by the SEO module's, a
 * popup's by the popups'; the rest are plain values whose text loses any HTML. An option that does not pass is left
 * as it is, with a note. The value each option had before is kept for "Undo import" (WPBun_AI_Builder_Transfer_Undo).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Terms and settings of an import.
 */
final class WPBun_AI_Builder_Transfer_Write_Site {

	/**
	 * The terms: one of the same address is used as it is, the others are made.
	 *
	 * @param array $rows  The part `terms`.
	 * @param array $state The import (changed).
	 */
	public static function terms( array $rows, array &$state ): void {
		foreach ( $rows as $row ) {
			$taxonomy = (string) $row['taxonomy'];
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			$term = get_term_by( 'slug', (string) $row['slug'], $taxonomy );
			$id   = $term instanceof WP_Term ? (int) $term->term_id : 0;
			if ( 0 === $id ) {
				$made = wp_insert_term(
					sanitize_text_field( (string) $row['name'] ),
					$taxonomy,
					array(
						'slug'        => sanitize_title( (string) $row['slug'] ),
						'description' => wp_kses_post( (string) ( $row['description'] ?? '' ) ),
						'parent'      => (int) ( $state['maps']['terms'][ (int) ( $row['parent'] ?? 0 ) ] ?? 0 ),
					)
				);
				$id   = is_array( $made ) ? (int) $made['term_id'] : 0;
				if ( $id > 0 ) {
					$state['created']['terms'][] = array( $id, $taxonomy );
				}
			}
			if ( $id < 1 ) {
				continue;
			}
			$state['maps']['terms'][ (int) $row['id'] ] = $id;
			foreach ( (array) ( $row['meta'] ?? array() ) as $key => $value ) {
				if ( in_array( $key, WPBun_AI_Builder_Transfer_Collect_Terms::META, true ) ) {
					update_term_meta( $id, (string) $key, wp_slash( sanitize_text_field( (string) $value ) ) );
				}
			}
		}
	}

	/**
	 * The settings.
	 *
	 * @param array                          $options The part `options`.
	 * @param WPBun_AI_Builder_Transfer_Remap $remap   The maps.
	 * @param array                          $state   The import (changed).
	 */
	public static function options( array $options, WPBun_AI_Builder_Transfer_Remap $remap, array &$state ): void {
		foreach ( WPBun_AI_Builder_Transfer_Collect_Options::names() as $name ) {
			// The content types were set up before the posts (WPBun_AI_Builder_Transfer_Types); the rewrite
			// fingerprint is this site's own.
			if ( ! array_key_exists( $name, $options ) || in_array( $name, array( WPBun_AI_Builder_Options::TYPES, WPBun_AI_Builder_Options::TYPES_RULES ), true ) ) {
				continue;
			}
			WPBun_AI_Builder_Transfer_Undo::remember( $name, $state );
			$value = self::clean( $name, $options[ $name ], $remap );
			if ( is_wp_error( $value ) ) {
				/* translators: 1: a setting's name, 2: why. */
				$state['problems'][] = sprintf( __( 'The setting %1$s was left as it was: %2$s', 'wpbun-ai-builder' ), $name, $value->get_error_message() );
				continue;
			}
			if ( WPBun_AI_Builder_Options::SETTINGS === $name ) {
				$saved = array() === $value ? $value : WPBun_AI_Builder_Settings::save( $value );
				if ( is_wp_error( $saved ) ) {
					/* translators: %s: why. */
					$state['problems'][] = sprintf( __( 'The plugin’s preferences were left as they were: %s', 'wpbun-ai-builder' ), $saved->get_error_message() );
				}
				continue;
			}
			update_option( $name, $value );
		}
	}

	/**
	 * One option, checked and with the new ids and addresses.
	 *
	 * @param string                         $name  The option.
	 * @param mixed                          $value Its value in the file.
	 * @param WPBun_AI_Builder_Transfer_Remap $remap The maps.
	 * @return mixed|WP_Error
	 */
	private static function clean( string $name, $value, WPBun_AI_Builder_Transfer_Remap $remap ) {
		$bad = new WP_Error( 'wpbun_transfer_option', __( 'its value is not valid', 'wpbun-ai-builder' ) );
		if ( in_array( $name, WPBun_AI_Builder_Transfer_Collect_Options::POST_IDS, true ) ) {
			return $remap->id( 'posts', $value );
		}
		if ( in_array( $name, WPBun_AI_Builder_Transfer_Collect_Options::MEDIA_IDS, true ) ) {
			return $remap->id( 'media', $value );
		}
		if ( 'show_on_front' === $name ) {
			return in_array( $value, array( 'page', 'posts' ), true ) ? $value : $bad;
		}
		if ( 'posts_per_page' === $name ) {
			return is_numeric( $value ) && (int) $value >= 1 && (int) $value <= 100 ? (int) $value : $bad;
		}
		if ( 'default_comment_status' === $name ) {
			return in_array( $value, array( 'open', 'closed' ), true ) ? $value : $bad;
		}
		if ( 'rss_use_excerpt' === $name ) {
			return in_array( (string) $value, array( '0', '1' ), true ) ? (int) $value : $bad;
		}
		if ( 'timezone_string' === $name ) {
			return is_string( $value ) && ( '' === $value || in_array( $value, timezone_identifiers_list(), true ) ) ? $value : $bad;
		}
		if ( 'date_format' === $name ) {
			return is_string( $value ) && 1 === preg_match( '/^[A-Za-z ,.\/\-:]{1,30}$/D', $value ) ? $value : $bad;
		}
		if ( WPBun_AI_Builder_Options::PART_OPTIONS === $name && is_array( $value ) ) {
			// The menu placed in the footer, by its new id.
			$value = self::plain( $remap->value( $value ) );
			if ( isset( $value[ WPBun_AI_Builder_Part_Options::FOOTER_MENU ] ) ) {
				$value[ WPBun_AI_Builder_Part_Options::FOOTER_MENU ] = $remap->id( 'posts', $value[ WPBun_AI_Builder_Part_Options::FOOTER_MENU ] );
			}

			return $value;
		}
		if ( 'blogname' === $name || 'blogdescription' === $name ) {
			return is_string( $value ) ? sanitize_text_field( $value ) : $bad;
		}
		if ( WPBun_AI_Builder_Options::SETTINGS === $name ) {
			// Only the preferences this version has: a file of another version may still carry one that is gone
			// (remove_data), and one unknown name would make the Settings check refuse them all.
			return is_array( $value ) ? array_intersect_key( array_diff_key( $value, array_flip( WPBun_AI_Builder_Transfer_Collect_Options::SETTINGS_KEPT ) ), WPBun_AI_Builder_Settings::all() ) : $bad;
		}
		if ( WPBun_AI_Builder_Options::DESIGN === $name ) {
			return is_string( $value ) && null !== WPBun_AI_Builder_Designs::get( sanitize_key( $value ) ) ? sanitize_key( $value ) : new WP_Error( 'wpbun_transfer_option', __( 'this site does not have that design', 'wpbun-ai-builder' ) );
		}
		if ( WPBun_AI_Builder_Options::SEO === $name ) {
			return self::seo( $value, $remap );
		}
		if ( WPBun_AI_Builder_Options::SEO_REDIRECTS === $name ) {
			return is_array( $value ) ? array_filter( array_map( static fn ( $id ): int => $remap->id( 'posts', $id ), $value ) ) : $bad;
		}

		return is_array( $value ) || is_scalar( $value ) ? self::plain( $remap->value( $value ) ) : $bad;
	}

	/**
	 * The SEO settings through the SEO module's own check, with the new picture and page ids.
	 *
	 * @param mixed                          $value The settings.
	 * @param WPBun_AI_Builder_Transfer_Remap $remap The maps.
	 * @return array|WP_Error
	 */
	private static function seo( $value, WPBun_AI_Builder_Transfer_Remap $remap ) {
		if ( ! is_array( $value ) ) {
			return new WP_Error( 'wpbun_transfer_option', __( 'its value is not valid', 'wpbun-ai-builder' ) );
		}
		$value = $remap->value( $value );
		if ( isset( $value['social_image'] ) ) {
			$value['social_image'] = $remap->id( 'media', $value['social_image'] );
		}
		foreach ( array( 'sitemap', 'llms' ) as $group ) {
			if ( isset( $value[ $group ]['exclude'] ) && is_array( $value[ $group ]['exclude'] ) ) {
				$value[ $group ]['exclude'] = array_values( array_filter( array_map( static fn ( $id ): int => $remap->id( 'posts', $id ), $value[ $group ]['exclude'] ) ) );
			}
		}

		return WPBun_AI_Builder_Seo_Settings::clean_settings( $value );
	}

	/**
	 * A plain value with no HTML in its text.
	 *
	 * @param mixed $value The value.
	 * @return mixed
	 */
	private static function plain( $value ) {
		if ( is_string( $value ) ) {
			return wp_strip_all_tags( $value );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				$value[ $key ] = self::plain( $item );
			}
		}

		return $value;
	}

	/**
	 * The settings and texts of each add-on that is on here; one that is not is listed in the preview with the offer
	 * to install it on the Add-ons screen, never installed here.
	 *
	 * @param array                          $addons The part `addons`.
	 * @param WPBun_AI_Builder_Transfer_Remap $remap  The maps.
	 * @param array                          $state  The import (changed).
	 */
	public static function addons( array $addons, WPBun_AI_Builder_Transfer_Remap $remap, array &$state ): void {
		$here = WPBun_AI_Builder_Core_Above::addons();
		foreach ( $addons as $slug => $addon ) {
			$slug = (string) $slug;
			if ( '' === $here || ! $here::has( $slug ) ) {
				continue;
			}
			WPBun_AI_Builder_Transfer_Undo::remember( 'wpbun_ai_builder_addon_' . $slug, $state );
			WPBun_AI_Builder_Transfer_Undo::remember( WPBun_AI_Builder_Options::ADDON_COPY, $state );
			$saved = $here::save_settings( $slug, (array) $remap->value( (array) ( $addon['settings'] ?? array() ) ) );
			if ( empty( $saved['ok'] ) ) {
				/* translators: %s: an add-on's name. */
				$state['problems'][] = sprintf( __( 'The settings of %s were left as they were: one of them is not valid here.', 'wpbun-ai-builder' ), $slug );
			}
			$here::set_texts( $slug, array_map( 'strval', (array) ( $addon['texts'] ?? array() ) ) );
			/**
			 * An add-on's own data from a site file (what it gave `wpbun_ai_builder_transfer_addon_data`), checked as
			 * plain values. The add-on checks it again before it keeps it.
			 *
			 * @param array  $data The data.
			 * @param string $slug The add-on.
			 */
			do_action( 'wpbun_ai_builder_transfer_addon_import', (array) ( $addon['data'] ?? array() ), $slug );
		}
	}
}
