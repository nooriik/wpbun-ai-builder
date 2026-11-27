<?php
/**
 * A built page gets its SEO title and description: made from the page's own words and the business details, filled
 * in once when the builder writes the page, and made again when the page's words change, for as long as nobody has
 * set the field by hand.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Suggested and automatic SEO fields.
 */
final class WPBun_AI_Builder_Seo_Suggest {

	/**
	 * Post meta on a built page whose title and description the builder has filled in once.
	 */
	const META_FILLED = WPBun_AI_Builder_Options::META_SEO_FILLED;

	/**
	 * The fields WPBun filled itself, with the value it wrote (field => value). Such a field follows the page: when
	 * the builder, Edit with AI, inline editing or the block editor changes the page's words, it is made again. A
	 * field whose value differs from the one kept here was set by a person and is never touched
	 * (docs/wordpress-builder/round-6-ai-build.md, section 5).
	 */
	const META_AUTO = WPBun_AI_Builder_Options::META_SEO_AUTO;

	/**
	 * When the builder has written a page (it stores the page's fingerprint), give the page an SEO title and a
	 * description made from the page's own words, once. A page that has either is left alone.
	 *
	 * @param mixed $meta_id  Unused.
	 * @param mixed $post_id  The post.
	 * @param mixed $meta_key The meta key that was written.
	 */
	public static function built( $meta_id, $post_id, $meta_key ): void {
		if ( WPBun_AI_Builder_Options::META_HASH !== $meta_key ) {
			return;
		}
		$post = get_post( (int) $post_id );
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ) {
			return;
		}
		if ( '' === (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_PAGE, true ) || '' !== (string) get_post_meta( $post->ID, WPBun_AI_Builder_Options::META_PLACEHOLDER, true ) ) {
			return;
		}
		self::refresh( $post );
	}

	/**
	 * Fill, or make again, the automatic fields of a built page: an empty field, and a field that still holds the
	 * value WPBun wrote (META_AUTO). A field a person set stays as it is. The first time, the search description
	 * WPBun's AI wrote for the page during the build is used when there is one (WPBun_AI_Builder_Ai_Copy).
	 *
	 * A page filled before META_AUTO existed (META_FILLED only) has no record of what was automatic; its title,
	 * description and schema are taken as automatic, as WPBun wrote them and nothing showed them as changed.
	 *
	 * @param WP_Post $post The page.
	 */
	public static function refresh( WP_Post $post ): void {
		$first  = '' === (string) get_post_meta( $post->ID, self::META_FILLED, true );
		$auto   = get_post_meta( $post->ID, self::META_AUTO, true );
		$fields = WPBun_AI_Builder_Seo_Fields::fields( $post->ID );
		if ( ! is_array( $auto ) ) {
			$auto = $first ? array() : array_intersect_key( $fields, array_flip( array( 'title', 'description', 'schema' ) ) );
		}
		$made = self::suggest( $post );
		if ( $first && class_exists( 'WPBun_AI_Builder_Ai_Copy' ) ) {
			$written = WPBun_AI_Builder_Ai_Copy::seo_description( $post );
			if ( '' !== $written ) {
				$made['description'] = WPBun_AI_Builder_Seo_Text::trim_words( $written, WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS );
			}
		}
		$save = array();
		$keep = array();
		foreach ( array( 'title', 'description', 'schema' ) as $field ) {
			$now = (string) $fields[ $field ];
			if ( '' !== $now && ( ! array_key_exists( $field, $auto ) || (string) $auto[ $field ] !== $now ) ) {
				continue; // A person's value.
			}
			// While the page's words give nothing new, the field keeps what it has.
			$value          = '' !== $made[ $field ] || '' === $now ? $made[ $field ] : $now;
			$keep[ $field ] = $value;
			if ( $value !== $now ) {
				$save[ $field ] = $value;
			}
		}
		update_post_meta( $post->ID, self::META_FILLED, '1' );
		update_post_meta( $post->ID, self::META_AUTO, $keep );
		if ( array() !== $save ) {
			WPBun_AI_Builder_Seo_Fields::save( $post->ID, $save );
		}
	}

	/**
	 * A built page whose words changed in the block editor (or anywhere that does not store the builder's
	 * fingerprint): its automatic fields follow.
	 *
	 * @param mixed $post_id The post.
	 * @param mixed $after   The post as it is now.
	 * @param mixed $before  The post as it was.
	 */
	public static function followed( $post_id, $after, $before ): void {
		if ( ! $after instanceof WP_Post || ! $before instanceof WP_Post || $after->post_content === $before->post_content || ! in_array( $after->post_type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ) {
			return;
		}
		if ( wp_is_post_revision( $after ) || '' === (string) get_post_meta( $after->ID, self::META_FILLED, true ) || '' !== (string) get_post_meta( $after->ID, WPBun_AI_Builder_Options::META_PLACEHOLDER, true ) ) {
			return;
		}
		self::refresh( $after );
	}

	/**
	 * A title and a description for a page, made from its own words and the business details. Used once for a
	 * built page, and as the "Fix" of the check. Nothing is invented: the title is the page's name, the town and
	 * the business name; the description is the page's own first paragraph.
	 *
	 * @param WP_Post $post The page.
	 * @return array `title`, `description`, `schema`.
	 */
	public static function suggest( WP_Post $post ): array {
		$business = WPBun_AI_Builder_Seo_Business::business();
		$site     = $business['name'];
		$name     = wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES );
		$tagline  = rtrim( wp_specialchars_decode( (string) get_option( 'blogdescription', '' ), ENT_QUOTES ), '. ' );

		list( $schema, $tries ) = self::tries( $post, $site, (string) ( $business['areas'][0] ?? '' ), $name, $tagline );

		$sep   = ' ' . WPBun_AI_Builder_Seo_Settings::separator() . ' ';
		$title = '';
		foreach ( $tries as $try ) {
			$try = trim( $try, " \t" . WPBun_AI_Builder_Seo_Settings::separator() );
			if ( '' !== $try && '' !== trim( str_replace( trim( $sep ), '', $try ) ) && WPBun_AI_Builder_Text::length( $try ) <= WPBun_AI_Builder_Seo_Text::TITLE_CHARS ) {
				$title = $try;
				break;
			}
		}
		if ( '' === $title ) {
			$title = WPBun_AI_Builder_Seo_Text::trim_words( '' !== $name ? $name : $site, WPBun_AI_Builder_Seo_Text::TITLE_CHARS );
		}

		return array(
			'title'       => $title,
			'description' => self::description( $post, $site, $name, $tagline ),
			'schema'      => $schema,
		);
	}

	/**
	 * The titles to try for a page, the best first, and the kind of page it is taken to be.
	 *
	 * @param WP_Post $post    The page.
	 * @param string  $site    The business name.
	 * @param string  $area    The first place the business serves, or ''.
	 * @param string  $name    The page's name.
	 * @param string  $tagline The site's tagline.
	 * @return array The schema ('', service, about, contact), and the titles.
	 */
	private static function tries( WP_Post $post, string $site, string $area, string $name, string $tagline ): array {
		$sep    = ' ' . WPBun_AI_Builder_Seo_Settings::separator() . ' ';
		$parent = $post->post_parent > 0 ? get_post( $post->post_parent ) : null;
		$slug   = (string) $post->post_name;
		if ( WPBun_AI_Builder_Seo_Resolver::is_front( $post->ID ) || 'home' === $slug ) {
			return array( '', array( $site . $sep . $tagline, $tagline, '' !== $area ? $site . $sep . $area : '', $site ) );
		}
		if ( $parent instanceof WP_Post && 'services' === $parent->post_name ) {
			return array( 'service', array( '' !== $area ? $name . ' in ' . $area . $sep . $site : '', $name . $sep . $site, '' !== $area ? $name . ' in ' . $area : '', $name ) );
		}
		if ( 'about' === $slug ) {
			return array( 'about', array( '' !== $area ? 'About ' . $site . $sep . $area : '', 'About ' . $site, $name . $sep . $site ) );
		}
		if ( 'contact' === $slug ) {
			return array( 'contact', array( '' !== $area ? 'Contact ' . $site . $sep . $area : '', 'Contact ' . $site, $name . $sep . $site ) );
		}

		return array( '', array( '' !== $area && 'page' === $post->post_type && 'services' === $slug ? $name . ' in ' . $area . $sep . $site : '', $name . $sep . $site, $name ) );
	}

	/**
	 * A description from the page's own words: its excerpt or its first paragraph.
	 *
	 * @param WP_Post $post    The page.
	 * @param string  $site    The business name.
	 * @param string  $name    The page's name.
	 * @param string  $tagline The site's tagline.
	 */
	private static function description( WP_Post $post, string $site, string $name, string $tagline ): string {
		$description = WPBun_AI_Builder_Text::plain( (string) $post->post_excerpt );
		if ( '' === $description ) {
			$description = WPBun_AI_Builder_Seo_Resolver::first_paragraph( (string) $post->post_content );
		}
		if ( '' !== $description && WPBun_AI_Builder_Text::length( $description ) < WPBun_AI_Builder_Seo_Text::DESCRIPTION_MIN && '' !== $tagline && ! WPBun_AI_Builder_Seo_Resolver::is_front( $post->ID ) ) {
			$description = rtrim( $description, '. ' ) . '. ' . $site . ': ' . $tagline . '.';
		}
		// Two pages of one site must not share a description: the page's own name goes in front.
		if ( '' !== $description && self::description_taken( $description, $post->ID ) && '' !== $name ) {
			$description = $name . ': ' . $description;
		}

		return WPBun_AI_Builder_Seo_Text::trim_words( $description, WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS );
	}

	/**
	 * Whether another page already has this description stored.
	 *
	 * @param string $description The description.
	 * @param int    $except      The page asking.
	 */
	private static function description_taken( string $description, int $except ): bool {
		$cut   = WPBun_AI_Builder_Seo_Text::trim_words( $description, WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS );
		$found = get_posts(
			array(
				'post_type'   => WPBun_AI_Builder_Seo_Fields::post_types(),
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => 5,
				'exclude'     => array( $except ),
				'fields'      => 'ids',
				'meta_key'    => WPBun_AI_Builder_Seo_Fields::FIELDS['description'][0], // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $cut, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		return array() !== $found;
	}
}
