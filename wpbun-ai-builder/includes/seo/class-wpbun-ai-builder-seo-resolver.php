<?php
/**
 * What a page's SEO comes to: its title, description, address, robots and picture, each with the fallback applied
 * when its field is empty, and where each one came from.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolved SEO values of a post.
 */
final class WPBun_AI_Builder_Seo_Resolver {

	/**
	 * A picture of the media library for a screen or a tag.
	 *
	 * @param int $id The attachment.
	 * @return array|null `id`, `url`, `width`, `height`, `alt`.
	 */
	public static function image_data( int $id ) {
		$src = $id > 0 ? wp_get_attachment_image_src( $id, 'full' ) : false;
		if ( ! is_array( $src ) || '' === (string) $src[0] ) {
			return null;
		}

		return array(
			'id'     => $id,
			'url'    => (string) $src[0],
			'width'  => (int) $src[1],
			'height' => (int) $src[2],
			'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
	}

	/**
	 * A title pattern filled in.
	 *
	 * @param string $pattern The pattern.
	 * @param string $title   The page's own title.
	 */
	public static function fill_pattern( string $pattern, string $title ): string {
		$sep   = WPBun_AI_Builder_Seo_Settings::separator();
		$site  = wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES );
		$tag   = wp_specialchars_decode( (string) get_option( 'blogdescription', '' ), ENT_QUOTES );
		$out   = strtr(
			$pattern,
			array(
				'%title%'   => $title,
				'%site%'    => $site,
				'%tagline%' => $tag,
				'%sep%'     => $sep,
			)
		);
		$out   = trim( (string) preg_replace( '/\s+/u', ' ', $out ) );
		$quote = preg_quote( $sep, '/' );
		// An empty part leaves its separator behind: "Home |" becomes "Home".
		$out = (string) preg_replace( '/(\s*' . $quote . '\s*){2,}/u', ' ' . $sep . ' ', $out );

		return trim( (string) preg_replace( '/^\s*' . $quote . '\s*|\s*' . $quote . '\s*$/u', '', $out ) );
	}

	/**
	 * Whether a post is the page shown at the site's own address.
	 *
	 * @param int $post_id The post.
	 */
	public static function is_front( int $post_id ): bool {
		return 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front', 0 ) === $post_id;
	}

	/**
	 * What a post's SEO comes to: every field with its fallback applied.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields to use instead of the stored ones (a preview of what is being typed).
	 * @return array `title`, `title_source` (field, pattern), `description`, `description_source` (field, excerpt,
	 *               content, tagline, none), `canonical`, `canonical_source` (field, page), `noindex`,
	 *               `noindex_source` (field, placeholder, ''), `nofollow`, `social_title`, `social_description`,
	 *               `image` (image_data() or null), `image_source` (field, featured, content, site, logo, none), `url`.
	 */
	public static function resolved( WP_Post $post, $draft = null ): array {
		$fields = WPBun_AI_Builder_Seo_Fields::fields( $post->ID );
		if ( is_array( $draft ) ) {
			foreach ( $draft as $field => $value ) {
				if ( isset( WPBun_AI_Builder_Seo_Fields::FIELDS[ $field ] ) ) {
					$fields[ $field ] = WPBun_AI_Builder_Seo_Fields::clean_field( $field, $value );
				}
			}
		}
		$settings = WPBun_AI_Builder_Seo_Settings::settings();
		$front    = self::is_front( $post->ID );

		list( $title, $title_source )           = self::title( $post, $fields, $settings, $front );
		list( $description, $source )           = self::description( $post, $fields, $settings, $front );
		$url                                    = (string) get_permalink( $post );
		list( $noindex, $noindex_source )       = self::noindex( $post, $fields );
		list( $image, $image_source )           = self::image( $post, $fields, $settings );

		return array(
			'title'              => $title,
			'title_source'       => $title_source,
			'description'        => $description,
			'description_source' => $source,
			'canonical'          => '' !== $fields['canonical'] ? $fields['canonical'] : $url,
			'canonical_source'   => '' !== $fields['canonical'] ? 'field' : 'page',
			'noindex'            => $noindex,
			'noindex_source'     => $noindex_source,
			'nofollow'           => $fields['nofollow'],
			'social_title'       => '' !== $fields['social_title'] ? $fields['social_title'] : $title,
			'social_description' => '' !== $fields['social_description'] ? $fields['social_description'] : $description,
			'image'              => $image,
			'image_source'       => $image_source,
			'url'                => $url,
			'schema'             => $fields['schema'],
			'focus'              => $fields['focus'],
		);
	}

	/**
	 * The title: the field, or the site's pattern filled with the page's name.
	 *
	 * @param WP_Post $post     The post.
	 * @param array   $fields   Its fields.
	 * @param array   $settings The site-wide settings.
	 * @param bool    $front    Whether it is the page at the site's own address.
	 * @return array The title, and `field` or `pattern`.
	 */
	private static function title( WP_Post $post, array $fields, array $settings, bool $front ): array {
		// A title the build filled in gives way to a site-wide title the owner chose; one set by hand wins.
		if ( WPBun_AI_Builder_Seo_Overrides::field_wins( $post, 'title', (string) $fields['title'], $settings, $front ) ) {
			return array( $fields['title'], 'field' );
		}
		if ( $front && '' !== (string) ( $settings['home_title'] ?? '' ) ) {
			return array( $settings['home_title'], 'site' );
		}
		$name    = wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES );
		$pattern = (string) ( $settings['kind_titles'][ $post->post_type ] ?? $settings['title_pattern'] );

		return array( $front ? self::fill_pattern( $settings['home_pattern'], $name ) : self::fill_pattern( $pattern, $name ), 'pattern' );
	}

	/**
	 * The description: the field, else the excerpt, else the first paragraph, else (the front page) the tagline,
	 * cut on a word at the length a search result shows.
	 *
	 * @param WP_Post $post     The post.
	 * @param array   $fields   Its fields.
	 * @param array   $settings The site-wide settings.
	 * @param bool    $front    Whether it is the page at the site's own address.
	 * @return array The description, and `field`, `site`, `excerpt`, `content`, `tagline` or `none`.
	 */
	private static function description( WP_Post $post, array $fields, array $settings, bool $front ): array {
		if ( WPBun_AI_Builder_Seo_Overrides::field_wins( $post, 'description', (string) $fields['description'], $settings, $front ) ) {
			return array( $fields['description'], 'field' );
		}
		$home = $front ? (string) ( $settings['home_description'] ?? '' ) : '';
		if ( '' !== $home ) {
			return array( $home, 'site' );
		}
		$description = '';
		$source      = 'none';
		$excerpt     = WPBun_AI_Builder_Text::plain( (string) $post->post_excerpt );
		if ( '' !== $excerpt ) {
			$description = $excerpt;
			$source      = 'excerpt';
		} else {
			$first = self::first_paragraph( (string) $post->post_content );
			if ( '' !== $first ) {
				$description = $first;
				$source      = 'content';
			} elseif ( $front && '' !== (string) get_option( 'blogdescription', '' ) ) {
				$description = wp_specialchars_decode( (string) get_option( 'blogdescription', '' ), ENT_QUOTES );
				$source      = 'tagline';
			}
		}

		return array( WPBun_AI_Builder_Seo_Text::trim_words( $description, WPBun_AI_Builder_Seo_Text::DESCRIPTION_CHARS ), $source );
	}

	/**
	 * Whether the post is hidden from search engines, and why.
	 *
	 * @param WP_Post $post   The post.
	 * @param array   $fields Its fields.
	 * @return array True or false, and `field`, `placeholder` or ''.
	 */
	private static function noindex( WP_Post $post, array $fields ): array {
		if ( $fields['noindex'] ) {
			return array( true, 'field' );
		}
		if ( 'page' === $post->post_type && WPBun_AI_Builder_Handler::is_unwritten_placeholder( $post ) ) {
			// A privacy or terms page nobody has written yet: not for search engines until it has its own words.
			return array( true, 'placeholder' );
		}

		return array( $fields['noindex'], '' );
	}

	/**
	 * The picture a shared link shows: the first there is of the field, the featured image, the first picture of
	 * the page, the site's default, the logo.
	 *
	 * @param WP_Post $post     The post.
	 * @param array   $fields   Its fields.
	 * @param array   $settings The site-wide settings.
	 * @return array image_data() or null, and `field`, `featured`, `content`, `site`, `logo` or `none`.
	 */
	private static function image( WP_Post $post, array $fields, array $settings ): array {
		$candidates = array(
			'field'    => $fields['social_image'],
			'featured' => (int) get_post_thumbnail_id( $post->ID ),
			'content'  => self::first_image( (string) $post->post_content ),
			'site'     => (int) $settings['social_image'],
			'logo'     => (int) get_option( 'site_logo', 0 ),
		);
		foreach ( $candidates as $from => $id ) {
			$data = $id > 0 ? self::image_data( (int) $id ) : null;
			if ( null !== $data ) {
				return array( $data, $from );
			}
		}

		return array( null, 'none' );
	}

	/**
	 * The first paragraph of block content that is long enough to say something (40 characters), as plain words.
	 *
	 * @param string $content Block markup.
	 */
	public static function first_paragraph( string $content ): string {
		return WPBun_AI_Builder_Seo_Text::first_paragraph( $content );
	}

	/**
	 * The first picture of block content that is in the media library.
	 *
	 * @param string $content Block markup.
	 */
	public static function first_image( string $content ): int {
		return 1 === preg_match( '/<!-- wp:image \{[^>]*?"id":(\d+)/', $content, $found ) ? (int) $found[1] : 0;
	}

	/**
	 * A compact summary of a post's SEO, for read_page and the lists.
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	public static function summary( WP_Post $post ): array {
		$resolved = self::resolved( $post );
		$check    = WPBun_AI_Builder_Seo_Check::page( $post );

		return array(
			'title'           => $resolved['title'],
			'title_set'       => 'field' === $resolved['title_source'],
			'description'     => $resolved['description'],
			'description_set' => 'field' === $resolved['description_source'],
			'noindex'         => $resolved['noindex'],
			'focus'           => $resolved['focus'],
			'score'           => $check['score'],
			'problems'        => $check['counts']['problem'],
			'to_improve'      => $check['counts']['improve'],
		);
	}

	/**
	 * The shortest summary, for the list of pages in read_site: no check is run.
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	public static function brief( WP_Post $post ): array {
		$resolved = self::resolved( $post );

		return array(
			'title'           => $resolved['title'],
			'title_set'       => 'field' === $resolved['title_source'],
			'description_set' => 'field' === $resolved['description_source'],
			'noindex'         => $resolved['noindex'],
		);
	}
}
