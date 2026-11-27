<?php
/**
 * The routes of the SEO panel for what is not a page and not a site-wide setting: the SEO of a category or a tag,
 * the alt texts of many pictures at once, and a search for pages and posts (the picker of the pages left out). The
 * same changes as the tools set_term_seo and set_alt_texts, made by "you": each save is ONE version of the history.
 *
 *   GET  /seo/terms            categories and tags with their SEO fields, the most used first
 *   POST /seo/term             { taxonomy, term (id), fields: { title, description, noindex: true|false|"" } }
 *   GET  /seo/alts             pictures of the media library with their alt text, those without one first
 *   POST /seo/alts             { images: [ { id, alt } ], replace }
 *   GET  /seo/find?search=     pages and posts whose title holds the words; ?ids=41,57 names these
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * More SEO routes.
 */
final class WPBun_AI_Builder_Seo_Rest_More {

	/**
	 * At most this many pictures in the list of alt texts.
	 */
	const PICTURES = 60;

	/**
	 * GET /seo/terms.
	 *
	 * @return WP_REST_Response
	 */
	public static function terms() {
		return rest_ensure_response(
			array(
				'may_save' => current_user_can( 'manage_categories' ),
			) + WPBun_AI_Builder_Seo_Terms::listing( 100 )
		);
	}

	/**
	 * POST /seo/term.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_term( $request ) {
		if ( ! current_user_can( 'manage_categories' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account may not change categories and tags. Ask an administrator of this site.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}
		$body = WPBun_AI_Builder_Seo_Rest::body( $request );
		$term = WPBun_AI_Builder_Seo_Terms::find( (string) ( $body['taxonomy'] ?? '' ), (int) ( $body['term'] ?? 0 ) );
		if ( is_wp_error( $term ) ) {
			return new WP_Error( 'wpbun_term_not_found', __( 'That category or tag is not on this site any more. Reload the screen.', 'wpbun-ai-builder' ), array( 'status' => 404 ) );
		}
		$fields = WPBun_AI_Builder_Seo_Terms::clean( $body['fields'] ?? null );
		if ( is_wp_error( $fields ) ) {
			return new WP_Error( 'wpbun_bad_seo', __( 'A title is at most 60 characters and a description at most 155. Shorten it, then save again.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		$id      = (int) $term->term_id;
		$now     = WPBun_AI_Builder_Seo_Terms::fields( $id );
		$changed = array_keys( array_filter( $fields, static fn( $value, $field ) => $now[ $field ] !== $value, ARRAY_FILTER_USE_BOTH ) );
		$version = '';
		if ( array() !== $changed ) {
			$version = self::record(
				array( 'term-seo:' . $id ),
				/* translators: %s: name of a category or tag. */
				sprintf( __( 'SEO of "%s" changed', 'wpbun-ai-builder' ), $term->name ),
				static function () use ( $id, $fields ): array {
					WPBun_AI_Builder_Seo_Terms::save( $id, $fields );

					return array();
				}
			);
		}

		return rest_ensure_response(
			array(
				'ok'      => true,
				'changed' => $changed,
				'version' => '' === $version ? null : $version,
				'term'    => array(
					'id'       => $id,
					'taxonomy' => $term->taxonomy,
				) + WPBun_AI_Builder_Seo_Terms::fields( $id ),
			)
		);
	}

	/**
	 * GET /seo/alts.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function alts() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account cannot see the media library. Ask an administrator of this site.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'numberposts'    => 300,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$empty = array();
		$done  = array();
		foreach ( $found as $image ) {
			$data = WPBun_AI_Builder_Seo_Resolver::image_data( (int) $image->ID );
			if ( null === $data ) {
				continue;
			}
			$thumb = wp_get_attachment_image_src( (int) $image->ID, 'thumbnail' );
			$row   = $data + array(
				'thumb' => is_array( $thumb ) ? (string) $thumb[0] : $data['url'],
				'name'  => basename( (string) get_attached_file( (int) $image->ID ) ),
			);
			if ( '' === trim( $row['alt'] ) ) {
				$empty[] = $row;
			} else {
				$done[] = $row;
			}
		}

		return rest_ensure_response(
			array(
				'missing' => count( $empty ),
				'images'  => array_slice( array_merge( $empty, $done ), 0, self::PICTURES ),
			)
		);
	}

	/**
	 * POST /seo/alts.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_alts( $request ) {
		$body = WPBun_AI_Builder_Seo_Rest::body( $request );
		$alts = WPBun_AI_Builder_Seo_Alt::clean( $body['images'] ?? null );
		if ( is_wp_error( $alts ) ) {
			return new WP_Error( 'wpbun_bad_alt', __( 'An alt text is at most 250 characters, for a picture of the media library. Shorten it or reload the screen, then save again.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		$things = array();
		foreach ( array_keys( $alts ) as $id ) {
			if ( ! current_user_can( 'edit_post', $id ) ) {
				return new WP_Error( 'rest_forbidden', __( 'Your WordPress account may not change these pictures. Ask an administrator of this site.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
			}
			$things[] = 'alt:' . $id;
		}
		$replace = true === ( $body['replace'] ?? false );
		foreach ( WPBun_AI_Builder_Seo_Alt::pages_with( array_keys( $alts ) ) as $post ) {
			if ( current_user_can( 'edit_post', $post->ID ) ) {
				$things[] = 'post:' . $post->ID;
			}
		}
		$done    = array();
		$version = self::record(
			$things,
			__( 'Alt texts of pictures changed', 'wpbun-ai-builder' ),
			static function () use ( $alts, $replace, &$done ): array {
				$done = WPBun_AI_Builder_Seo_Alt::write( $alts, $replace );

				return $done['changes'];
			}
		);

		return rest_ensure_response(
			array(
				'ok'      => true,
				'changed' => $done['changes'] ?? array(),
				'pages'   => $done['pages'] ?? array(),
				'version' => '' === $version ? null : $version,
			)
		);
	}

	/**
	 * GET /seo/find: pages and posts for a picker.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response
	 */
	public static function find( $request ) {
		$ids = array_filter( array_map( 'intval', explode( ',', (string) $request->get_param( 'ids' ) ) ) );
		$out = array();
		if ( array() !== $ids ) {
			foreach ( array_slice( $ids, 0, 200 ) as $id ) {
				$post  = get_post( $id );
				$out[] = $post instanceof WP_Post ? self::row( $post ) : array(
					'id'    => $id,
					/* translators: %d: id of a page that is gone. */
					'title' => sprintf( __( 'Page %d (no longer on the site)', 'wpbun-ai-builder' ), $id ),
					'type'  => '',
				);
			}

			return rest_ensure_response( array( 'pages' => $out ) );
		}
		$search = trim( sanitize_text_field( (string) $request->get_param( 'search' ) ) );
		$found  = get_posts(
			array(
				'post_type'   => WPBun_AI_Builder_Seo_Fields::post_types(),
				'post_status' => array( 'publish', 'draft', 'future', 'pending', 'private' ),
				'numberposts' => 200,
				'orderby'     => 'title',
				'order'       => 'ASC',
				's'           => $search,
			)
		);
		foreach ( $found as $post ) {
			if ( current_user_can( 'edit_post', $post->ID ) && ( '' === $search || false !== stripos( (string) $post->post_title, $search ) ) ) {
				$out[] = self::row( $post );
			}
		}

		return rest_ensure_response( array( 'pages' => array_slice( $out, 0, 20 ) ) );
	}

	/**
	 * A page or post as the picker shows it.
	 *
	 * @param WP_Post $post The post.
	 */
	private static function row( WP_Post $post ): array {
		$title = wp_strip_all_tags( (string) $post->post_title );

		return array(
			'id'    => (int) $post->ID,
			'title' => '' === $title ? __( '(no title)', 'wpbun-ai-builder' ) : $title,
			'type'  => 'post' === $post->post_type ? __( 'Post', 'wpbun-ai-builder' ) : ( 'page' === $post->post_type ? __( 'Page', 'wpbun-ai-builder' ) : (string) $post->post_type ),
		);
	}

	/**
	 * Make a change and record it as ONE version by "you", when something changed.
	 *
	 * @param string[] $things  The things of the history it touches.
	 * @param string   $summary What the version is called.
	 * @param callable $make    Makes the change; answers its sentences.
	 * @return string The version, or "" when nothing changed.
	 */
	private static function record( array $things, string $summary, callable $make ): string {
		$before = array();
		foreach ( $things as $thing ) {
			$before[ $thing ] = WPBun_AI_Builder_Edit_History::state( $thing );
		}
		$changes = (array) call_user_func( $make );
		$after   = array();
		foreach ( $before as $thing => $state ) {
			$now = WPBun_AI_Builder_Edit_History::state( $thing );
			if ( ( $now['hash'] ?? '' ) !== ( $state['hash'] ?? '' ) ) {
				$after[ $thing ] = array(
					'before' => $state,
					'after'  => $now,
				);
			}
		}
		if ( array() === $after ) {
			return '';
		}
		WPBun_AI_Builder_Seo_Check::reset();

		return WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => 'you',
				'kind'    => 'seo',
				'origin'  => 0,
				'summary' => $summary,
				'changes' => array() === $changes ? array( $summary ) : array_values( array_map( 'strval', $changes ) ),
				'things'  => $after,
			)
		);
	}
}
