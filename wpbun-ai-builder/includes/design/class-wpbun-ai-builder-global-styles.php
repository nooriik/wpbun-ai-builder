<?php
/**
 * Writes a design's style variation into the site's global styles.
 *
 * This is what WordPress itself does when someone picks a style variation in the Site Editor: the variation's
 * settings and styles are saved in the site's `wp_global_styles` post (the "user" layer, one post per theme), on
 * top of the theme's theme.json. Nothing is written into the theme, and the styles stay when this plugin is turned
 * off.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Global styles applier.
 */
final class WPBun_AI_Builder_Global_Styles {

	/**
	 * The presets a variation lists that WordPress keeps per origin. A variation picked in the Site Editor is
	 * stored under `theme`, so the design's palette replaces the theme's instead of sitting beside it as "custom".
	 */
	const PRESETS = array(
		array( 'color', 'palette' ),
		array( 'typography', 'fontFamilies' ),
		array( 'spacing', 'spacingSizes' ),
	);

	/**
	 * A design's variation, with the customer's brand colours when given, as the tree that is merged into the
	 * global styles. Pure: no WordPress function is used here.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param array|null              $brand  `primary` and `accent` hex colours, or null for the design's own.
	 * @return array `settings` and `styles`.
	 */
	public static function tree( WPBun_AI_Builder_Design $design, $brand ): array {
		$variation = $design->variation();
		$tree      = array(
			'settings' => is_array( $variation['settings'] ?? null ) ? $variation['settings'] : array(),
			'styles'   => is_array( $variation['styles'] ?? null ) ? $variation['styles'] : array(),
		);

		if ( is_array( $brand ) && ( isset( $brand['primary'] ) || isset( $brand['accent'] ) ) ) {
			$colours = WPBun_AI_Builder_Brand_Palette::apply( $design->generated( 'tokens' ), $brand['primary'] ?? null, $brand['accent'] ?? null )['colors'];
			foreach ( (array) ( $tree['settings']['color']['palette'] ?? array() ) as $index => $entry ) {
				if ( is_array( $entry ) && isset( $entry['slug'], $colours[ $entry['slug'] ] ) ) {
					$tree['settings']['color']['palette'][ $index ]['color'] = $colours[ $entry['slug'] ];
				}
			}
		}

		// Round 9: the look in use (WPBun_AI_Builder_Look) owns the page, panel and button colours: they are written
		// over the design's and the brand's, here, so every later change of colours keeps them.
		$look = WPBun_AI_Builder_Look::stored();
		if ( null !== $look ) {
			$own = WPBun_AI_Builder_Look::palette( $look, WPBun_AI_Builder_Look::env( $design ) );
			// A look that keeps its colours exactly: the brand and accent text colours are the ones given, not the
			// same hue at the lightness the design was checked with (WPBun_AI_Builder_Look_Check::warnings).
			if ( WPBun_AI_Builder_Look_Check::exact( $look ) ) {
				$own += array(
					'brand'  => $look['primary'],
					'accent' => $look['secondary'],
				);
			}
			foreach ( (array) ( $tree['settings']['color']['palette'] ?? array() ) as $index => $entry ) {
				if ( is_array( $entry ) && isset( $entry['slug'], $own[ $entry['slug'] ] ) ) {
					$tree['settings']['color']['palette'][ $index ]['color'] = $own[ $entry['slug'] ];
				}
			}
		}

		// Round 8: a font pairing set earlier (its name is kept in the global styles) stays when the colours change.
		$kept = json_decode( self::current(), true );
		$kept = is_array( $kept ) ? (string) ( $kept['settings']['custom']['fontPairing'] ?? '' ) : '';
		if ( '' !== $kept && is_array( $design->manifest()['font_pairings'][ $kept ] ?? null ) ) {
			$fonts            = self::fonts( $design, $kept );
			$tree['settings'] = WPBun_AI_Builder_Design::merge( $tree['settings'], array_diff_key( $fonts['settings'], array( 'typography' => true ) ) );
			$tree['styles']   = WPBun_AI_Builder_Design::merge( $tree['styles'], $fonts['styles'] );
			foreach ( (array) ( $tree['settings']['typography']['fontFamilies'] ?? array() ) as $index => $entry ) {
				foreach ( $fonts['settings']['typography']['fontFamilies']['theme'] as $own ) {
					if ( is_array( $entry ) && ( $entry['slug'] ?? '' ) === $own['slug'] ) {
						$tree['settings']['typography']['fontFamilies'][ $index ] = $own;
					}
				}
			}
		}

		foreach ( self::PRESETS as $path ) {
			if ( isset( $tree['settings'][ $path[0] ][ $path[1] ] ) && is_array( $tree['settings'][ $path[0] ][ $path[1] ] ) ) {
				$tree['settings'][ $path[0] ][ $path[1] ] = array( 'theme' => array_values( $tree['settings'][ $path[0] ][ $path[1] ] ) );
			}
		}

		return $tree;
	}

	/**
	 * Round 8: the global styles of one font pairing of the design (design.json `font_pairings`): the heading and
	 * body font families, the heading weight and letter spacing, and the pairing's name so a later change of
	 * colours keeps it.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param string                  $name   The pairing, for example "classic".
	 * @return array `settings` and `styles`.
	 */
	public static function fonts( WPBun_AI_Builder_Design $design, string $name ): array {
		$pairing  = (array) ( $design->manifest()['font_pairings'][ $name ] ?? array() );
		$families = array();
		foreach ( (array) ( $design->variation()['settings']['typography']['fontFamilies'] ?? array() ) as $entry ) {
			if ( is_array( $entry ) && in_array( $entry['slug'] ?? '', array( 'heading', 'body' ), true ) && is_string( $pairing[ $entry['slug'] ] ?? null ) ) {
				$entry['fontFamily'] = $pairing[ $entry['slug'] ];
			}
			$families[] = $entry;
		}
		$weight   = is_string( $pairing['heading_weight'] ?? null ) ? $pairing['heading_weight'] : '600';
		$tracking = is_string( $pairing['heading_tracking'] ?? null ) ? $pairing['heading_tracking'] : '-0.02em';

		return array(
			'settings' => array(
				'typography' => array( 'fontFamilies' => array( 'theme' => $families ) ),
				'custom'     => array(
					'fontPairing'     => $name,
					'headingWeight'   => $weight,
					'headingTracking' => $tracking,
				),
			),
			'styles'   => array(
				'elements' => array(
					'heading' => array(
						'typography' => array(
							'fontWeight'    => $weight,
							'letterSpacing' => $tracking,
						),
					),
				),
			),
		);
	}

	/**
	 * The site's global styles as stored: the JSON text of the post, or '' when there is none yet.
	 */
	public static function current(): string {
		$post = self::post( false );

		return null === $post ? '' : (string) $post->post_content;
	}

	/**
	 * Merge a tree into the site's global styles and save.
	 *
	 * @param array $tree `settings` and `styles`, from tree().
	 * @return array|WP_Error `changed` and `previous` (the JSON before, for undo).
	 */
	public static function apply( array $tree ) {
		$post = self::post( true );
		if ( null === $post ) {
			return new WP_Error( 'wpbun_no_global_styles', __( 'This WordPress cannot store global styles. Update WordPress to 6.6 or newer.', 'wpbun-ai-builder' ) );
		}

		$previous = (string) $post->post_content;
		$current  = json_decode( $previous, true );
		$current  = is_array( $current ) ? $current : array();

		$next                                = WPBun_AI_Builder_Design::merge( $current, $tree );
		$next['version']                     = max( 3, (int) ( $current['version'] ?? 0 ) );
		$next['isGlobalStylesUserThemeJSON'] = true;

		if ( $next == $current ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Two trees with the same keys and values, whatever their order.
			return array(
				'changed'  => false,
				'previous' => $previous,
			);
		}

		// For a user without `unfiltered_html` WordPress filters global styles on save (it drops `settings.custom`,
		// for one), so what is stored never equals what was asked for. The same request on styles nobody changed
		// since is then still "no change": the plugin remembers what it asked for and what WordPress kept.
		$key     = get_stylesheet() . '//styles';
		$written = get_option( WPBun_AI_Builder_Plugin::OPTION_PARTS, array() );
		$written = is_array( $written ) ? $written : array();
		if ( md5( $previous ) === (string) ( $written[ $key ] ?? '' ) && self::fingerprint( $next ) === (string) ( $written[ $key . '//sent' ] ?? '' ) ) {
			return array(
				'changed'  => false,
				'previous' => $previous,
			);
		}

		$result = self::write( $post, (string) wp_json_encode( $next ), $previous );
		if ( ! is_wp_error( $result ) ) {
			$written[ $key ]             = md5( (string) get_post_field( 'post_content', $post->ID, 'raw' ) );
			$written[ $key . '//sent' ] = self::fingerprint( $next );
			update_option( WPBun_AI_Builder_Plugin::OPTION_PARTS, $written, false );
		}

		return $result;
	}

	/**
	 * A fingerprint of a tree that does not depend on the order of its keys.
	 *
	 * @param array $tree A theme.json tree.
	 */
	public static function fingerprint( array $tree ): string {
		$sort = static function ( array $value ) use ( &$sort ): array {
			foreach ( $value as $key => $inner ) {
				if ( is_array( $inner ) ) {
					$value[ $key ] = $sort( $inner );
				}
			}
			if ( array() !== $value && array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) {
				ksort( $value );
			}

			return $value;
		};

		return md5( (string) json_encode( $sort( $tree ) ) );
	}

	/**
	 * Put the global styles back as they were (undo).
	 *
	 * @param string $json The JSON apply() returned as `previous`.
	 * @return array|WP_Error
	 */
	public static function restore( string $json ) {
		$post = self::post( true );
		if ( null === $post ) {
			return new WP_Error( 'wpbun_no_global_styles', __( 'This WordPress cannot store global styles.', 'wpbun-ai-builder' ) );
		}
		if ( '' === $json || ! is_array( json_decode( $json, true ) ) ) {
			// There were none before: an empty set, as WordPress writes it.
			$json = (string) wp_json_encode(
				array(
					'version'                     => 3,
					'isGlobalStylesUserThemeJSON' => true,
				)
			);
		}

		return self::write( $post, $json, (string) $post->post_content );
	}

	/**
	 * Save the post and clear the caches WordPress keeps of the merged styles.
	 *
	 * @param WP_Post $post     The global styles post.
	 * @param string  $json     The new JSON.
	 * @param string  $previous The JSON before.
	 * @return array|WP_Error
	 */
	private static function write( $post, string $json, string $previous ) {
		// wp_update_post keeps a revision of a wp_global_styles post, which the Site Editor lists under Styles.
		$saved = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => $json,
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
			wp_clean_theme_json_cache();
		}

		return array(
			'changed'  => true,
			'previous' => $previous,
		);
	}

	/**
	 * The global styles post of the active theme.
	 *
	 * @param bool $create Whether to create it when there is none.
	 * @return WP_Post|null
	 */
	private static function post( bool $create ) {
		if ( ! class_exists( 'WP_Theme_JSON_Resolver' ) ) {
			return null;
		}
		if ( $create ) {
			$id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
		} else {
			$found = WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme() );
			$id    = is_array( $found ) && isset( $found['ID'] ) ? $found['ID'] : 0;
		}
		$post = $id ? get_post( (int) $id ) : null;

		return $post instanceof WP_Post ? $post : null;
	}
}
