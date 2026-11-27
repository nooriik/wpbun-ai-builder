<?php
/**
 * set_seo and set_site_seo of protocol 2, and the rules a title or description the AI wrote is held to.
 *
 * What the AI writes is held to the rules a person is only advised of: a title of at most 60 characters, a
 * description of at most 155, no word repeated to stuff a title, and no title another page already has.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes SEO.
 */
final class WPBun_AI_Builder_Protocol2_Seo_Writes {

	/**
	 * What is wrong with a title or description the AI wrote, or ''.
	 *
	 * @param WP_Post $post   The page.
	 * @param array   $fields Clean fields.
	 */
	public static function rule_broken( WP_Post $post, array $fields ): string {
		$t     = WPBun_AI_Builder_Protocol2_Above::seo_text();
		$seo   = WPBun_AI_Builder_Protocol2_Above::seo();
		$check = WPBun_AI_Builder_Protocol2_Above::seo_check();
		foreach ( array( 'title' => $t::TITLE_CHARS, 'social_title' => 70, 'description' => $t::DESCRIPTION_CHARS, 'social_description' => 200 ) as $field => $max ) {
			if ( isset( $fields[ $field ] ) && $t::length( (string) $fields[ $field ] ) > $max ) {
				/* translators: 1: field name, 2: number of characters it has, 3: the most it may have. */
				return sprintf( __( '%1$s is %2$d characters. Keep it to %3$d at most and send it again.', 'wpbun-ai-builder' ), $seo::label( $field ), $t::length( (string) $fields[ $field ] ), $max );
			}
		}
		foreach ( array( 'title', 'description' ) as $field ) {
			$counts = array_count_values(
				array_filter(
					$t::words( (string) ( $fields[ $field ] ?? '' ) ),
					static function ( string $word ): bool {
						return strlen( $word ) > 3;
					}
				)
			);
			$most   = array() === $counts ? 0 : max( $counts );
			if ( $most >= ( 'title' === $field ? 3 : 5 ) ) {
				/* translators: 1: field name, 2: a word. */
				return sprintf( __( '%1$s repeats the word "%2$s" too often. Say it once and write the rest for a person to read.', 'wpbun-ai-builder' ), $seo::label( $field ), (string) array_search( $most, $counts, true ) );
			}
		}
		foreach ( array( 'title', 'description' ) as $field ) {
			$mine = $t::fold( (string) ( $fields[ $field ] ?? '' ) );
			if ( '' === $mine ) {
				continue;
			}
			foreach ( $check::index()['pages'] as $other_id => $other ) {
				if ( $other_id !== (int) $post->ID && $t::fold( $other['resolved'][ $field ] ) === $mine ) {
					/* translators: 1: field name, 2: page title. */
					return sprintf( __( '%1$s is the same as on the page "%2$s". Every page needs its own. Write a different one.', 'wpbun-ai-builder' ), $seo::label( $field ), (string) $other['post']->post_title );
				}
			}
		}

		return '';
	}

	/**
	 * set_seo.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function set( array $in, string $id, bool $dry ) {
		$post = WPBun_AI_Builder_Protocol2_Seo_Reads::target( $in );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$seo    = WPBun_AI_Builder_Protocol2_Above::seo();
		$fields = $seo::check_fields( $in['fields'] ?? null );
		if ( is_wp_error( $fields ) ) {
			return new WP_Error( 'wpbun_bad_seo', $fields->get_error_message() );
		}
		$broken = self::rule_broken( $post, $fields );
		if ( '' !== $broken ) {
			return new WP_Error( 'wpbun_seo_rule', $broken );
		}
		$now     = $seo::fields( $post->ID );
		$changed = array();
		foreach ( $fields as $field => $value ) {
			if ( $now[ $field ] !== $value ) {
				$changed[] = $field;
			}
		}
		$name = wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES );
		$out  = array(
			'changed' => array() !== $changed && ! $dry,
			'post'    => (int) $post->ID,
			'fields'  => $changed,
			/* translators: 1: page title, 2: what changed. */
			'change'  => sprintf( __( 'SEO of %1$s: %2$s', 'wpbun-ai-builder' ), $name, implode( '; ', $seo::changes( $changed, $fields ) ) ),
		);
		if ( array() === $changed || $dry ) {
			return $out;
		}
		$out['things'] = self::before( 'seo:' . (int) $post->ID );
		$seo::save( $post->ID, $fields );
		self::checked_again();

		return $out;
	}

	/**
	 * What a thing of the history holds now, as `things` of an answer: read just before it is written, so a turn
	 * that fails can put it back and one that goes through has its "before".
	 *
	 * @param string $thing The thing: `seo:12`, `option:…`.
	 * @return array Thing => state.
	 */
	public static function before( string $thing ): array {
		$history = WPBun_AI_Builder_Protocol2_Above::history();

		return array( $thing => $history::state( $thing ) );
	}

	/**
	 * Forget what the SEO check worked out: something it reads has changed.
	 */
	public static function checked_again(): void {
		$check = WPBun_AI_Builder_Protocol2_Above::seo_check();
		$check::reset();
	}

	/**
	 * The names of the settings that differ, two levels deep ("llms", "business.street"), at most eight.
	 *
	 * @param array $was The settings before.
	 * @param array $now The settings after.
	 * @return string[]
	 */
	public static function changed_names( array $was, array $now ): array {
		$names = array();
		foreach ( array_unique( array_merge( array_keys( $was ), array_keys( $now ) ) ) as $key ) {
			$a = $was[ $key ] ?? null;
			$b = $now[ $key ] ?? null;
			if ( $a === $b ) {
				continue;
			}
			$inner = is_array( $a ) && is_array( $b ) && array_keys( $a ) !== range( 0, count( $a ) - 1 ) ? array_unique( array_merge( array_keys( $a ), array_keys( $b ) ) ) : array();
			$more  = array();
			foreach ( $inner as $field ) {
				if ( ( $a[ $field ] ?? null ) !== ( $b[ $field ] ?? null ) ) {
					$more[] = $key . '.' . $field;
				}
			}
			$names = array_merge( $names, array() === $more ? array( (string) $key ) : $more );
		}

		return count( $names ) > 8 ? array_merge( array_slice( $names, 0, 7 ), array( '…' ) ) : $names;
	}

	/**
	 * set_site_seo.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function set_site( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Only an administrator of this site can change the site-wide SEO settings.', 'wpbun-ai-builder' ) );
		}
		if ( ! is_array( $in['settings'] ?? null ) || array() === $in['settings'] ) {
			return new WP_Error( 'wpbun_bad_seo', 'settings is an object with at least one of title_pattern, home_pattern, separator, social_image, business, verify.' );
		}
		$seo   = WPBun_AI_Builder_Protocol2_Above::seo();
		$now   = $seo::settings();
		$clean = $seo::clean_settings( $in['settings'], $now );
		if ( is_wp_error( $clean ) ) {
			return new WP_Error( 'wpbun_bad_seo', $clean->get_error_message() );
		}
		$names = self::changed_names( $now, $clean );
		$out   = array(
			'changed' => $clean !== $now && ! $dry,
			/* translators: %s: the settings that changed, such as "sitemap.exclude, business.street". */
			'change'  => array() === $names ? __( 'Site-wide SEO settings changed', 'wpbun-ai-builder' ) : sprintf( __( 'Site-wide SEO settings changed: %s', 'wpbun-ai-builder' ), implode( ', ', $names ) ),
		);
		if ( $clean === $now || $dry ) {
			return $out;
		}
		$out['things'] = self::before( 'option:' . WPBun_AI_Builder_Options::SEO );
		update_option( WPBun_AI_Builder_Options::SEO, $clean, true );
		self::checked_again();

		return $out;
	}

	/**
	 * set_redirect: add, change or remove (code 0) one of the owner's redirects.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function redirect( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Only an administrator of this site can change the redirects.', 'wpbun-ai-builder' ) );
		}
		$rules = WPBun_AI_Builder_Protocol2_Above::seo_rules();
		$now   = $rules::rules();
		$new   = $rules::with( (string) ( $in['from'] ?? '' ), (string) ( $in['to'] ?? '' ), (int) ( $in['code'] ?? 301 ), true === ( $in['regex'] ?? false ) );
		if ( is_wp_error( $new ) ) {
			return $new;
		}
		$out = array(
			'changed' => $new !== $now && ! $dry,
			'change'  => 0 === (int) ( $in['code'] ?? 301 ) ? __( 'Redirect removed', 'wpbun-ai-builder' ) : __( 'Redirect set', 'wpbun-ai-builder' ),
		);
		if ( $new === $now || $dry ) {
			return $out;
		}
		$out['things'] = self::before( 'option:' . WPBun_AI_Builder_Options::SEO_RULES );
		update_option( WPBun_AI_Builder_Options::SEO_RULES, $new, false );

		return $out;
	}
}
