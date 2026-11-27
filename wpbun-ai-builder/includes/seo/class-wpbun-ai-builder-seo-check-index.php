<?php
/**
 * What the SEO check knows about the whole site: every page, post and entry with what the check compares, which
 * address leads to which page, what the header, footer and menu link to, and how many pages link to each address.
 * Read once a request (WPBun_AI_Builder_Seo_Memory), and again after a save.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The index of the site the check reads from.
 */
final class WPBun_AI_Builder_Seo_Check_Index {

	/**
	 * Every page, post and entry of the site with what the check compares: read once a request.
	 *
	 * @return array `pages` (id => data), `paths` (path => id of a live page), `drafts` (path => id), `site_links`
	 *               (paths the header, footer and menu link to), `inbound` (path => how many pages link to it).
	 */
	public static function index(): array {
		$known = WPBun_AI_Builder_Seo_Memory::now()->index;
		if ( null !== $known ) {
			return $known;
		}
		$posts = get_posts(
			array(
				'post_type'   => WPBun_AI_Builder_Seo_Fields::post_types(),
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => WPBun_AI_Builder_Seo_Check_Items::MAX_PAGES,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		$host  = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$pages = array();
		$paths = array( '' => 0 );
		$draft = array();
		foreach ( $posts as $post ) {
			$page = self::page( $post, $host );
			if ( 'publish' === $post->post_status ) {
				$paths[ $page['path'] ] = (int) $post->ID;
			} else {
				$draft[ $page['path'] ] = (int) $post->ID;
			}
			$pages[ (int) $post->ID ] = $page;
		}
		$index = array(
			'pages'      => $pages,
			'paths'      => $paths,
			'drafts'     => $draft,
			'site_links' => self::site_links( $host ),
			'inbound'    => self::inbound( $pages ),
		);
		WPBun_AI_Builder_Seo_Memory::now()->index = $index;

		return $index;
	}

	/**
	 * What the index keeps of one post.
	 *
	 * @param WP_Post $post The post.
	 * @param string  $host This site's host.
	 * @return array `post`, `resolved`, `outline`, `path`, `links` (path => the link as written), `shingles`.
	 */
	private static function page( WP_Post $post, string $host ): array {
		$resolved = WPBun_AI_Builder_Seo_Resolver::resolved( $post );
		$html     = (string) preg_replace( '/<!--.*?-->/s', '', (string) $post->post_content );
		$outline  = WPBun_AI_Builder_Seo_Text::outline( $html );
		$path     = WPBun_AI_Builder_Seo_Resolver::is_front( $post->ID ) ? '' : WPBun_AI_Builder_Seo_Redirects::path_key( 'publish' === $post->post_status ? (string) get_permalink( $post ) : ( 'page' === $post->post_type ? '/' . get_page_uri( $post ) : '/' . $post->post_name ) );
		$out      = array();
		foreach ( $outline['links'] as $link ) {
			$target = self::internal( $link['href'], $host );
			if ( null !== $target ) {
				$out[ $target ] = $link['href'];
			}
		}

		return array(
			'post'     => $post,
			'resolved' => $resolved,
			'outline'  => $outline,
			'path'     => $path,
			'links'    => $out,
			'shingles' => $outline['words'] >= 40 ? WPBun_AI_Builder_Seo_Text::shingles( $outline['text'] ) : array(),
		);
	}

	/**
	 * What every page links to: the menu, the header and the footer.
	 *
	 * @param string $host This site's host.
	 * @return array path => true.
	 */
	private static function site_links( string $host ): array {
		$site_links = array();
		$chrome     = '';
		foreach ( WPBun_AI_Builder_Edit_Target::PARTS as $part ) {
			$target  = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $part ) );
			$chrome .= is_wp_error( $target ) ? '' : $target->content();
		}
		foreach ( WPBun_AI_Builder_Edit_Context::menu()['items'] as $item ) {
			$chrome .= '<a href="' . esc_attr( (string) $item['url'] ) . '">x</a>';
		}
		foreach ( WPBun_AI_Builder_Seo_Text::outline( (string) preg_replace( '/<!--.*?-->/s', '', $chrome ) )['links'] as $link ) {
			$target = self::internal( $link['href'], $host );
			if ( null !== $target ) {
				$site_links[ $target ] = true;
			}
		}

		return $site_links;
	}

	/**
	 * How many live pages link to each address.
	 *
	 * @param array[] $pages The pages of the index, by id.
	 * @return array path => count.
	 */
	private static function inbound( array $pages ): array {
		$inbound = array();
		foreach ( $pages as $id => $page ) {
			if ( 'publish' !== $page['post']->post_status ) {
				continue;
			}
			foreach ( array_keys( $page['links'] ) as $target ) {
				if ( $target !== $page['path'] ) {
					$inbound[ $target ] = ( $inbound[ $target ] ?? 0 ) + 1;
				}
			}
		}
		// The page that lists the posts links to every post; so does a list of a content type to its entries.
		$blog = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts', 0 ) : 0;
		foreach ( $pages as $id => $page ) {
			$type = get_post_type_object( $page['post']->post_type );
			if ( ( 'post' === $page['post']->post_type && ( $blog > 0 || 'page' !== get_option( 'show_on_front' ) ) ) || ( $type && ! in_array( $page['post']->post_type, array( 'post', 'page' ), true ) && $type->has_archive ) ) {
				$inbound[ $page['path'] ] = ( $inbound[ $page['path'] ] ?? 0 ) + 1;
			}
		}

		return $inbound;
	}

	/**
	 * The path of a link when it leads to a page of this site, or null (another site, a phone number, a file, an
	 * anchor on the same page).
	 *
	 * @param string $href The link.
	 * @param string $host This site's host.
	 * @return string|null
	 */
	public static function internal( string $href, string $host ) {
		$href = trim( $href );
		if ( '' === $href || '#' === $href[0] || 1 === preg_match( '/^(mailto|tel|sms|javascript|data):/i', $href ) ) {
			return null;
		}
		$parts = wp_parse_url( $href );
		if ( ! is_array( $parts ) || ( isset( $parts['host'] ) && strtolower( (string) $parts['host'] ) !== strtolower( $host ) ) ) {
			return null;
		}
		if ( ! isset( $parts['host'] ) && isset( $parts['scheme'] ) ) {
			return null;
		}
		$path = (string) ( $parts['path'] ?? '' );
		if ( ! isset( $parts['host'] ) && '' !== $path && '/' !== $path[0] ) {
			return null;
		}
		// A file, the admin, a feed: not a page.
		if ( 1 === preg_match( '#\.(jpe?g|png|gif|webp|avif|svg|pdf|zip|css|js|xml|txt|ico|woff2?)$#i', $path ) || 1 === preg_match( '#/(wp-admin|wp-content|wp-includes|wp-json|feed)(/|$)#', $path ) || isset( $parts['query'] ) ) {
			return null;
		}

		return WPBun_AI_Builder_Seo_Redirects::path_key( $path );
	}

	/**
	 * Whether a path of this site that is no page or post still leads somewhere: the list of a category, of a
	 * content type, an old address that is sent on.
	 *
	 * @param string $path The path.
	 */
	public static function known_path( string $path ): bool {
		if ( '' !== WPBun_AI_Builder_Seo_Redirects::redirect_target( '/' . $path . '/' ) ) {
			return true;
		}
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$link = $type->has_archive ? get_post_type_archive_link( $type->name ) : '';
			if ( is_string( $link ) && '' !== $link && WPBun_AI_Builder_Seo_Redirects::path_key( $link ) === $path ) {
				return true;
			}
		}
		$last = basename( $path );
		foreach ( get_taxonomies( array( 'public' => true ) ) as $taxonomy ) {
			$term = get_term_by( 'slug', $last, $taxonomy );
			$link = $term ? get_term_link( $term ) : '';
			if ( is_string( $link ) && WPBun_AI_Builder_Seo_Redirects::path_key( $link ) === $path ) {
				return true;
			}
		}

		return url_to_postid( home_url( '/' . $path . '/' ) ) > 0;
	}

	/**
	 * The other pages of the site, as the rules compare them.
	 *
	 * @param int $except The page being checked.
	 * @return array[] Each: `id`, `name`, `title` (folded), `description` (folded), `shingles`, `schema`, `live`.
	 */
	public static function others( int $except ): array {
		$out = array();
		foreach ( self::index()['pages'] as $id => $page ) {
			if ( $id === $except ) {
				continue;
			}
			$out[] = array(
				'id'          => $id,
				'name'        => wp_specialchars_decode( wp_strip_all_tags( (string) $page['post']->post_title ), ENT_QUOTES ),
				'title'       => WPBun_AI_Builder_Seo_Text::fold( $page['resolved']['title'] ),
				'description' => WPBun_AI_Builder_Seo_Text::fold( $page['resolved']['description'] ),
				'shingles'    => $page['shingles'],
				'schema'      => $page['resolved']['schema'],
				'live'        => 'publish' === $page['post']->post_status,
			);
		}

		return $out;
	}
}
