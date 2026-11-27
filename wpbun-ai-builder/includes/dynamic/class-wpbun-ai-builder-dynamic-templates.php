<?php
/**
 * The templates the active design gives a site for the pages WordPress fills in itself: which ones, what each is
 * filled with, and registering them with WordPress as block templates under the plugin's own name
 * (`wpbun-ai-builder//home`, `//single-post`, `//archive-<type>`). Why they live there is told in
 * WPBun_AI_Builder_Dynamic.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The design's templates for the dynamic pages.
 */
final class WPBun_AI_Builder_Dynamic_Templates {

	/**
	 * A site path for a link inside a template: `/blog/` rather than the whole address, so a template keeps
	 * working when the site moves to its own domain.
	 *
	 * @param string $url An address of this site.
	 */
	public static function path( string $url ): string {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $home && '/' !== $home && 0 === strpos( $path, $home ) ) {
			$path = '/' . ltrim( substr( $path, strlen( $home ) ), '/' );
		}

		return '' === $path ? '/' : $path;
	}

	/**
	 * Every template the active design gives this site: template slug => `name` (the design's file), `title`,
	 * `description`, `content` (what the file is filled with).
	 *
	 * @param WPBun_AI_Builder_Design|null $design The design, or null for the one in use.
	 * @return array[]
	 */
	public static function templates( $design = null ): array {
		$design = null === $design ? WPBun_AI_Builder_Plugin::active_design() : $design;
		if ( null === $design ) {
			return array();
		}
		$blog     = WPBun_AI_Builder_Dynamic::blog_page();
		$settings = WPBun_AI_Builder_Dynamic::settings();
		$vars     = array(
			'blog'      => $blog > 0 ? self::path( (string) get_permalink( $blog ) ) : '',
			'blog_name' => $blog > 0 ? (string) get_post_field( 'post_title', $blog, 'raw' ) : '',
		);
		$out      = array();
		foreach ( $design->templates() as $name => $info ) {
			$content = is_array( $info['content'] ?? null ) ? $info['content'] : array();
			foreach ( $info['for'] as $slug ) {
				if ( ! is_string( $slug ) ) {
					continue;
				}
				if ( false === strpos( $slug, '{type}' ) ) {
					$out[ $slug ] = self::plain( $slug, $name, $info, $content, $vars, $settings );
					continue;
				}
				foreach ( self::typed( $slug, $name, $info, $content, $vars ) as $for => $template ) {
					$out[ $for ] = $template;
				}
			}
		}

		return $out;
	}

	/**
	 * A template that is the same whatever content types exist: the blog, a post, the search results.
	 *
	 * @param string $slug     The template slug.
	 * @param string|int $name  The design's file (a number when its name is one, as `404`).
	 * @param array  $info     What the design says about the file.
	 * @param array  $content  Its sample content.
	 * @param array  $vars     name => text, for `{name}` in the content.
	 * @param array  $settings The owner's choices for the dynamic pages.
	 */
	private static function plain( string $slug, $name, array $info, array $content, array $vars, array $settings ): array {
		$filled = self::fill( $content, $vars );
		if ( 'home' === $slug && '' !== $vars['blog_name'] ) {
			$filled['title'] = $vars['blog_name'];
		}
		if ( 'home' === $slug && is_string( $settings['blog']['intro'] ?? null ) && '' !== $settings['blog']['intro'] ) {
			$filled['intro'] = $settings['blog']['intro'];
		}

		return array(
			'name'        => $name,
			'title'       => (string) ( $info['title'] ?? $name ),
			'description' => (string) ( $info['description'] ?? '' ),
			'content'     => $filled,
		);
	}

	/**
	 * A template made once for every content type: its list, its single page, the list of a category.
	 *
	 * @param string $slug    The template slug, with `{type}` in it.
	 * @param string|int $name The design's file (a number when its name is one, as `404`).
	 * @param array  $info    What the design says about the file.
	 * @param array  $content Its sample content.
	 * @param array  $vars    name => text, for `{name}` in the content.
	 * @return array[] template slug => template.
	 */
	private static function typed( string $slug, $name, array $info, array $content, array $vars ): array {
		$out = array();
		foreach ( WPBun_AI_Builder_Content_Types::all() as $type => $def ) {
			$taxonomy = $def['categories'] ? WPBun_AI_Builder_Content_Types::taxonomy( $type ) : '';
			$for      = str_replace( '{type}', $type, $slug );
			// The list of a type needs its archive, the list of a category its categories.
			if ( ( 0 === strpos( $for, 'archive-' ) && ! $def['archive'] ) || ( 0 === strpos( $for, 'taxonomy-' ) && '' === $taxonomy ) ) {
				continue;
			}
			$fields = array();
			foreach ( $def['fields'] as $field ) {
				$fields[] = array(
					'key'   => WPBun_AI_Builder_Content_Types::meta_key( $type, (string) $field['name'] ),
					'label' => (string) $field['label'],
					'kind'  => (string) $field['kind'],
				);
			}
			$filled = self::fill(
				$content,
				$vars + array(
					'plural'         => $def['plural'],
					'singular'       => $def['singular'],
					'plural_lower'   => function_exists( 'mb_strtolower' ) ? mb_strtolower( $def['plural'] ) : strtolower( $def['plural'] ),
					'singular_lower' => function_exists( 'mb_strtolower' ) ? mb_strtolower( $def['singular'] ) : strtolower( $def['singular'] ),
					'path'           => '/' . $def['path'] . '/',
				)
			);
			if ( ! $def['archive'] ) {
				unset( $filled['back'], $filled['all'] );
			}
			$out[ $for ] = array(
				'name'        => $name,
				/* translators: 1: name of a content type, 2: kind of template. */
				'title'       => sprintf( __( '%1$s: %2$s', 'wpbun-ai-builder' ), $def['plural'], (string) ( $info['title'] ?? $name ) ),
				'description' => (string) ( $info['description'] ?? '' ),
				'content'     => array(
					'type'     => $type,
					'plural'   => $def['plural'],
					'taxonomy' => $taxonomy,
					'fields'   => $fields,
				) + $filled,
			);
		}

		return $out;
	}

	/**
	 * A template's sample content with `{name}` filled in. A link whose address stays empty (no blog page yet) is
	 * left out, so the template never shows a link to nowhere.
	 *
	 * @param array $content The content of design.json.
	 * @param array $vars    name => text.
	 * @return array
	 */
	private static function fill( array $content, array $vars ): array {
		$filled = (array) WPBun_AI_Builder_Content::fill( $content, array(), $vars );
		foreach ( $filled as $key => $value ) {
			if ( is_array( $value ) && array_key_exists( 'href', $value ) && ( ! is_string( $value['href'] ) || '' === $value['href'] ) ) {
				unset( $filled[ $key ] );
			}
		}

		return $filled;
	}

	/**
	 * Register the design's templates with WordPress. Only with Hello WPBun: the templates name its header and footer.
	 */
	public static function register(): void {
		if ( ! function_exists( 'register_block_template' ) || ! WPBun_AI_Builder_Plugin::theme_ready() ) {
			return;
		}
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design ) {
			return;
		}
		$site     = WPBun_AI_Builder_Plugin::site_facts( $design );
		$registry = class_exists( 'WP_Block_Templates_Registry' ) ? WP_Block_Templates_Registry::get_instance() : null;
		foreach ( self::templates( $design ) as $slug => $template ) {
			// Hello WPBun has a 404 of its own, and a theme's template always wins over one a plugin registers. The
			// design's page for an unknown address is registered under a name of its own and put first in the 404
			// hierarchy, so it is the one shown; the theme's plain one stays for a design without it.
			if ( '404' === (string) $slug ) {
				$slug = 'wpbun-404';
				add_filter(
					'404_template_hierarchy',
					static function ( $templates ) {
						return array_merge( array( 'wpbun-404' ), (array) $templates );
					}
				);
			}
			$name = 'wpbun-ai-builder//' . $slug;
			if ( null !== $registry && $registry->is_registered( $name ) ) {
				continue;
			}
			$result = WPBun_AI_Builder_Designs::render_template( $design, $template['name'], $template['content'], $site );
			if ( array() !== $result['errors'] ) {
				continue;
			}
			register_block_template(
				$name,
				array(
					'title'       => $template['title'],
					'description' => $template['description'],
					'content'     => $result['markup'],
				)
			);
		}
	}
}
