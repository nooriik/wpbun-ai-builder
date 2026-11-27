<?php
/**
 * What the rules of the SEO check need to know about one page, read from WordPress: what its SEO comes to, its
 * outline, where its links lead, how heavy its pictures are, what its canonical address points at, and what is
 * missing from its structured data.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The data of one page for the check.
 */
final class WPBun_AI_Builder_Seo_Check_Page_Data {

	/**
	 * How many main headings the template of a post adds around its content (the post's title as h1).
	 *
	 * @param WP_Post $post The post.
	 */
	public static function template_h1( WP_Post $post ): int {
		$slug = (string) get_page_template_slug( $post );
		if ( 'wpbun-canvas' === $slug ) {
			return 0;
		}
		$tries = '' !== $slug ? array( $slug ) : array();
		if ( 'page' === $post->post_type ) {
			$tries[] = 'page';
		} else {
			$tries[] = 'single-' . $post->post_type;
			$tries[] = 'single';
		}
		$tries[] = 'singular';
		$tries[] = 'index';
		if ( function_exists( 'get_block_template' ) ) {
			foreach ( $tries as $try ) {
				foreach ( array( 'wpbun-ai-builder//' . $try, get_stylesheet() . '//' . $try ) as $id ) {
					$template = get_block_template( $id, 'wp_template' );
					if ( $template && is_string( $template->content ) && '' !== $template->content ) {
						$count = preg_match_all( '/<h1\b/i', $template->content );
						if ( preg_match_all( '/<!-- wp:post-title (\{.*?\}) \/-->/', $template->content, $found ) ) {
							foreach ( $found[1] as $json ) {
								$attrs  = json_decode( $json, true );
								$count += is_array( $attrs ) && 1 === (int) ( $attrs['level'] ?? 2 ) ? 1 : 0;
							}
						}

						return (int) $count;
					}
				}
			}
		}

		return 1;
	}

	/**
	 * What evaluate() needs to know about one page.
	 *
	 * @param WP_Post    $post  The post.
	 * @param array|null $draft Fields to check instead of the stored ones.
	 * @return array
	 */
	public static function page_data( WP_Post $post, $draft = null ): array {
		$index    = WPBun_AI_Builder_Seo_Check_Index::index();
		$known    = $index['pages'][ (int) $post->ID ] ?? null;
		$resolved = null === $draft && null !== $known ? $known['resolved'] : WPBun_AI_Builder_Seo_Resolver::resolved( $post, $draft );
		$outline  = null !== $known ? $known['outline'] : WPBun_AI_Builder_Seo_Text::outline( (string) preg_replace( '/<!--.*?-->/s', '', (string) $post->post_content ) );
		$path     = null !== $known ? $known['path'] : WPBun_AI_Builder_Seo_Redirects::path_key( (string) get_permalink( $post ) );

		list( $internal, $broken ) = self::links( null !== $known ? $known['links'] : array(), $path, $index );
		$files                     = self::image_files( $outline );
		$state                     = self::canonical_state( $resolved, $path, $index );
		$context                   = WPBun_AI_Builder_Seo_Head_Context::context_of( $post, $draft );

		return array(
			'id'                 => (int) $post->ID,
			'name'               => wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES ),
			'status'             => (string) $post->post_status,
			'is_front'           => WPBun_AI_Builder_Seo_Resolver::is_front( $post->ID ),
			'seo_title'          => $resolved['title'],
			'title_source'       => $resolved['title_source'],
			'description'        => $resolved['description'],
			'description_source' => $resolved['description_source'],
			'canonical'          => $resolved['canonical'],
			'canonical_state'    => $state,
			'noindex'            => $resolved['noindex'],
			'noindex_source'     => $resolved['noindex_source'],
			'discouraged'        => '0' === (string) get_option( 'blog_public', '1' ),
			'focus'              => $resolved['focus'],
			'schema'             => $resolved['schema'],
			'slug'               => (string) $post->post_name,
			'path'               => $path,
			'depth'              => '' === $path ? 0 : substr_count( $path, '/' ) + 1,
			'outline'            => $outline,
			'template_h1'        => self::template_h1( $post ),
			'shingles'           => null !== $known ? $known['shingles'] : array(),
			'image'              => $resolved['image'],
			'image_source'       => $resolved['image_source'],
			'image_files'        => $files,
			'links_internal'     => $internal,
			'links_broken'       => $broken,
			'links_in'           => (int) ( $index['inbound'][ $path ] ?? 0 ) + ( isset( $index['site_links'][ $path ] ) ? 1 : 0 ),
			'questions'          => count( WPBun_AI_Builder_Seo_Schema_Questions::questions( (string) $post->post_content ) ),
			'graph_problems'     => WPBun_AI_Builder_Seo_Check_Graph::validate( WPBun_AI_Builder_Seo_Schema_Graph::graph( $context ), (array) WPBun_AI_Builder_Seo_Settings::settings()['rating'] ),
			'suggest'            => WPBun_AI_Builder_Seo_Suggest::suggest( $post ),
		);
	}

	/**
	 * Where the links of a page lead.
	 *
	 * @param array  $links path => the link as written.
	 * @param string $path  The page's own path.
	 * @param array  $index The index of the site.
	 * @return array How many lead to another page of the site, and the links that lead nowhere.
	 */
	private static function links( array $links, string $path, array $index ): array {
		$broken   = array();
		$internal = 0;
		foreach ( $links as $target => $href ) {
			if ( $target === $path ) {
				continue;
			}
			if ( isset( $index['paths'][ $target ] ) ) {
				++$internal;
			} elseif ( isset( $index['drafts'][ $target ] ) || ! WPBun_AI_Builder_Seo_Check_Index::known_path( $target ) ) {
				$broken[] = $href;
			} else {
				++$internal;
			}
		}

		return array( $internal, $broken );
	}

	/**
	 * The files of the pictures of a page that are in the media library, each once.
	 *
	 * @param array $outline The page's outline.
	 * @return array[] Each: `name`, `bytes`.
	 */
	private static function image_files( array $outline ): array {
		$files = array();
		foreach ( $outline['images'] as $image ) {
			if ( $image['id'] > 0 && ! isset( $files[ $image['id'] ] ) ) {
				$meta  = wp_get_attachment_metadata( $image['id'] );
				$bytes = is_array( $meta ) && isset( $meta['filesize'] ) ? (int) $meta['filesize'] : 0;
				if ( 0 === $bytes ) {
					$file  = get_attached_file( $image['id'] );
					$bytes = is_string( $file ) && is_file( $file ) ? (int) filesize( $file ) : 0;
				}
				$files[ $image['id'] ] = array(
					'name'  => basename( (string) get_attached_file( $image['id'] ) ),
					'bytes' => $bytes,
				);
			}
		}

		return array_values( $files );
	}

	/**
	 * What the canonical address of a page points at.
	 *
	 * @param array  $resolved What the page's SEO comes to.
	 * @param string $path     The page's own path.
	 * @param array  $index    The index of the site.
	 * @return string `ok` (itself, or no field), `external`, `other` (another page of the site), `noindex` (a page
	 *                hidden from search engines) or `missing`.
	 */
	private static function canonical_state( array $resolved, string $path, array $index ): string {
		if ( 'field' !== $resolved['canonical_source'] ) {
			return 'ok';
		}
		$host   = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$target = WPBun_AI_Builder_Seo_Check_Index::internal( $resolved['canonical'], $host );
		if ( null === $target ) {
			return strtolower( (string) wp_parse_url( $resolved['canonical'], PHP_URL_HOST ) ) === strtolower( $host ) ? 'ok' : 'external';
		}
		if ( $target === $path ) {
			return 'ok';
		}
		if ( isset( $index['paths'][ $target ] ) ) {
			$other = $index['pages'][ $index['paths'][ $target ] ] ?? null;

			return null !== $other && $other['resolved']['noindex'] ? 'noindex' : 'other';
		}

		return WPBun_AI_Builder_Seo_Check_Index::known_path( $target ) ? 'other' : 'missing';
	}
}
