<?php
/**
 * The routes of the SEO tools that are about one page: its fields and what they come to, the preview of a search
 * result and a shared link, saving the fields as ONE version of the history, and its check.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * SEO routes of a page.
 */
final class WPBun_AI_Builder_Seo_Rest_Page {

	/**
	 * A search result and a shared link as they would look, for a post with its stored fields or with a draft.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields being typed.
	 * @return array
	 */
	public static function preview( WP_Post $post, $draft = null ): array {
		$t        = 'WPBun_AI_Builder_Seo_Text';
		$resolved = WPBun_AI_Builder_Seo_Resolver::resolved( $post, $draft );
		$url      = 'publish' === $post->post_status ? $resolved['url'] : home_url( '/' . ( 'page' === $post->post_type ? get_page_uri( $post ) : $post->post_name ) . '/' );
		$host     = (string) wp_parse_url( $url, PHP_URL_HOST );
		$crumbs   = array_values( array_filter( explode( '/', trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' ) ), 'strlen' ) );
		$image    = $resolved['image'];
		$icon     = (string) get_site_icon_url( 64 );

		return array(
			'title'               => $resolved['title'],
			'title_source'        => $resolved['title_source'],
			'title_chars'         => WPBun_AI_Builder_Text::length( $resolved['title'] ),
			'title_pixels'        => $t::pixels( $resolved['title'], 20.0 ),
			'title_shown'         => array(
				'desktop' => $t::fit( $resolved['title'], $t::TITLE_PIXELS, 20.0 ),
				// A phone gives a title two lines.
				'phone'   => $t::fit( $resolved['title'], 2 * 330, 20.0 ),
			),
			'description'         => $resolved['description'],
			'description_source'  => $resolved['description_source'],
			'description_chars'   => WPBun_AI_Builder_Text::length( $resolved['description'] ),
			'description_shown'   => array(
				'desktop' => $t::fit( $resolved['description'], $t::DESCRIPTION_PIXELS, 14.0 ),
				'phone'   => $t::fit( $resolved['description'], $t::DESCRIPTION_PIXELS_PHONE, 14.0 ),
			),
			'url'                 => $url,
			'host'                => $host,
			'crumbs'              => $crumbs,
			'site_name'           => wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES ),
			'icon'                => $icon,
			'date'                => 'post' === $post->post_type ? (string) wp_date( 'j M Y', (int) get_post_time( 'U', true, $post ) ) : '',
			'noindex'             => $resolved['noindex'],
			'noindex_source'      => $resolved['noindex_source'],
			'canonical'           => $resolved['canonical'],
			'social'              => array(
				'title'        => $resolved['social_title'],
				'description'  => $t::trim_words( $resolved['social_description'], 200 ),
				'image'        => $image,
				'image_source' => $resolved['image_source'],
				'host'         => $host,
			),
			'limits'              => array(
				'title'           => $t::TITLE_CHARS,
				'title_pixels'    => $t::TITLE_PIXELS,
				'description'     => $t::DESCRIPTION_CHARS,
				'description_min' => $t::DESCRIPTION_MIN,
			),
		);
	}

	/**
	 * Everything the "Page" tab shows.
	 *
	 * @param WP_Post $post The post.
	 * @return array
	 */
	public static function page_data( WP_Post $post ): array {
		$fields = WPBun_AI_Builder_Seo_Fields::fields( $post->ID );
		$type   = get_post_type_object( $post->post_type );

		return array(
			'post'         => array(
				'id'     => (int) $post->ID,
				'title'  => wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES ),
				'type'   => (string) $post->post_type,
				'kind'   => $type ? (string) $type->labels->singular_name : '',
				'status' => (string) $post->post_status,
				'front'  => WPBun_AI_Builder_Seo_Resolver::is_front( $post->ID ),
			),
			'fields'       => $fields,
			'social_image' => $fields['social_image'] > 0 ? WPBun_AI_Builder_Seo_Resolver::image_data( $fields['social_image'] ) : null,
			'suggest'      => WPBun_AI_Builder_Seo_Suggest::suggest( $post ),
			'preview'      => self::preview( $post ),
			'other_plugin' => WPBun_AI_Builder_Seo::other_plugin(),
			'discouraged'  => '0' === (string) get_option( 'blog_public', '1' ),
			'schemas'      => array(
				''        => __( 'Ordinary page', 'wpbun-ai-builder' ),
				'service' => __( 'A service', 'wpbun-ai-builder' ),
				'area'    => __( 'An area you serve', 'wpbun-ai-builder' ),
				'faq'     => __( 'Questions and answers', 'wpbun-ai-builder' ),
				'about'   => __( 'About the business', 'wpbun-ai-builder' ),
				'contact' => __( 'Contact', 'wpbun-ai-builder' ),
			),
		);
	}

	/**
	 * GET /seo/page.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function page( $request ) {
		$post = WPBun_AI_Builder_Seo_Rest::post( $request->get_param( 'post' ) );

		return is_wp_error( $post ) ? $post : rest_ensure_response( self::page_data( $post ) );
	}

	/**
	 * POST /seo/preview.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function preview_route( $request ) {
		$body = WPBun_AI_Builder_Seo_Rest::body( $request );
		$post = WPBun_AI_Builder_Seo_Rest::post( $body['post'] ?? 0 );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		return rest_ensure_response( self::preview( $post, is_array( $body['fields'] ?? null ) ? $body['fields'] : array() ) );
	}

	/**
	 * Store fields of a post as ONE version of the history.
	 *
	 * @param WP_Post $post   The post.
	 * @param array   $fields Clean fields.
	 * @param string  $by     `you` or `ai`.
	 * @return array `changed` (field names), `version` (id or null), `changes` (sentences).
	 */
	public static function store( WP_Post $post, array $fields, string $by = 'you' ): array {
		$key     = 'seo:' . (int) $post->ID;
		$before  = WPBun_AI_Builder_Edit_History::state( $key );
		$changed = WPBun_AI_Builder_Seo_Fields::save( $post->ID, $fields );
		if ( array() === $changed ) {
			return array(
				'changed' => array(),
				'version' => null,
				'changes' => array(),
			);
		}
		WPBun_AI_Builder_Seo_Check::reset();
		$changes = WPBun_AI_Builder_Seo_Fields::changes( $changed, $fields );
		$name    = wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES );
		$labels  = array_map( array( 'WPBun_AI_Builder_Seo_Fields', 'label' ), $changed );
		$version = WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => $by,
				'kind'    => 'seo',
				'origin'  => (int) $post->ID,
				/* translators: 1: page title, 2: what changed: "SEO title, Meta description". */
				'summary' => sprintf( __( 'SEO of %1$s: %2$s', 'wpbun-ai-builder' ), '' === $name ? __( '(no title)', 'wpbun-ai-builder' ) : $name, implode( ', ', $labels ) ),
				'changes' => $changes,
				'things'  => array(
					$key => array(
						'before' => $before,
						'after'  => WPBun_AI_Builder_Edit_History::state( $key ),
					),
				),
			)
		);

		return array(
			'changed' => $changed,
			'version' => '' === $version ? null : $version,
			'changes' => $changes,
		);
	}

	/**
	 * POST /seo/page.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_page( $request ) {
		$body = WPBun_AI_Builder_Seo_Rest::body( $request );
		$post = WPBun_AI_Builder_Seo_Rest::post( $body['post'] ?? 0 );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$fields = WPBun_AI_Builder_Seo_Fields::check_fields( $body['fields'] ?? null );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		$stored = self::store( $post, $fields );
		$post   = get_post( $post->ID );

		return rest_ensure_response(
			array(
				'ok'      => true,
				'saved'   => count( $stored['changed'] ),
				'changed' => $stored['changed'],
				'version' => $stored['version'],
				'changes' => $stored['changes'],
			) + self::page_data( $post ) + array( 'check' => WPBun_AI_Builder_Seo_Check::page( $post ) )
		);
	}

	/**
	 * GET /seo/check.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function check( $request ) {
		$post = WPBun_AI_Builder_Seo_Rest::post( $request->get_param( 'post' ) );

		return is_wp_error( $post ) ? $post : rest_ensure_response( WPBun_AI_Builder_Seo_Check::page( $post ) + array( 'other_plugin' => WPBun_AI_Builder_Seo::other_plugin() ) );
	}
}
