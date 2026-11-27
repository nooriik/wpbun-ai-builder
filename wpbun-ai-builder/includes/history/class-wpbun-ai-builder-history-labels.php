<?php
/**
 * What a person calls the things of the version history: "Home", "the header", "the menu", "the colours".
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Names of things, for the sentences a person reads.
 */
final class WPBun_AI_Builder_History_Labels {

	/**
	 * What a kind of change from the builder's undo list is called: every instruction of
	 * WPBun_AI_Builder_Instruction_Runner, and the few the screens add. Never the instruction's own name.
	 *
	 * @param string $do The instruction, such as `set_look`.
	 */
	public static function change_name( string $do ): string {
		$names = array(
			'apply_design'      => __( 'Design applied', 'wpbun-ai-builder' ),
			'set_brand'         => __( 'Logo or colours changed', 'wpbun-ai-builder' ),
			'set_look'          => __( 'Look changed: colours, corners, buttons, headings or spacing', 'wpbun-ai-builder' ),
			'set_site'          => __( 'Site name or contact details changed', 'wpbun-ai-builder' ),
			'create_page'       => __( 'Page built', 'wpbun-ai-builder' ),
			'update_block_text' => __( 'Text changed', 'wpbun-ai-builder' ),
			'set_menu'          => __( 'Menu set', 'wpbun-ai-builder' ),
			'publish_site'      => __( 'Website published', 'wpbun-ai-builder' ),
			'undo'              => __( 'A change undone', 'wpbun-ai-builder' ),
			'edit_with_ai'      => __( 'Edit with AI', 'wpbun-ai-builder' ),
			'remove_samples'    => __( 'WordPress sample page and post moved to the Trash', 'wpbun-ai-builder' ),
		);

		return $names[ $do ] ?? __( 'A change', 'wpbun-ai-builder' );
	}

	/**
	 * What a person calls a thing.
	 *
	 * @param string $key   The thing.
	 * @param array  $state One of its states (for the name of a post that is gone).
	 */
	public static function label( string $key, array $state = array() ): string {
		list( $kind, $name ) = WPBun_AI_Builder_History_State::parts( $key );
		if ( 'part' === $kind ) {
			return 'header' === $name ? __( 'the header', 'wpbun-ai-builder' ) : __( 'the footer', 'wpbun-ai-builder' );
		}
		if ( 'seo' === $kind ) {
			$title = (string) get_post_field( 'post_title', (int) $name, 'raw' );

			/* translators: %s: page title. */
			return sprintf( __( 'the SEO fields of %s', 'wpbun-ai-builder' ), '' === $title ? __( '(no title)', 'wpbun-ai-builder' ) : $title );
		}
		if ( 'option' === $kind ) {
			return self::option( $name );
		}
		if ( WPBun_AI_Builder_History_Above::has_kind( $kind ) ) {
			return (string) WPBun_AI_Builder_History_Above::kind( $kind, 'label', array( $name ) );
		}
		$post = get_post( (int) $name );
		$type = $post instanceof WP_Post ? $post->post_type : (string) ( $state['type'] ?? '' );
		if ( 'wp_navigation' === $type ) {
			return __( 'the menu', 'wpbun-ai-builder' );
		}
		if ( 'wp_global_styles' === $type ) {
			return __( 'the colours and fonts', 'wpbun-ai-builder' );
		}
		$title = $post instanceof WP_Post ? (string) $post->post_title : (string) ( $state['title'] ?? '' );
		if ( WPBun_AI_Builder_Options::POSTS_POPUP === $type ) {
			/* translators: %s: the popup's title. */
			return sprintf( __( 'the popup %s', 'wpbun-ai-builder' ), '' === $title ? __( '(no title)', 'wpbun-ai-builder' ) : $title );
		}

		return '' === $title ? __( '(no title)', 'wpbun-ai-builder' ) : $title;
	}

	/**
	 * What a person calls a site setting, '' for one a person does not need to read about.
	 *
	 * @param string $name The option.
	 */
	private static function option( string $name ): string {
		$names = array(
			'blogname'                             => __( 'the site name', 'wpbun-ai-builder' ),
			'blogdescription'                      => __( 'the tagline', 'wpbun-ai-builder' ),
			'show_on_front'                        => __( 'the home page setting', 'wpbun-ai-builder' ),
			'page_on_front'                        => __( 'the home page setting', 'wpbun-ai-builder' ),
			'page_for_posts'                       => __( 'the blog page setting', 'wpbun-ai-builder' ),
			'site_logo'                            => __( 'the logo', 'wpbun-ai-builder' ),
			'site_icon'                            => __( 'the site icon', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::SEO_RULES    => __( 'the redirects', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::BRAND        => __( 'the colours', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::LOOK         => __( 'the look', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::SITE         => __( 'the business details', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::PART_OPTIONS => __( 'the header and footer options', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::TYPES        => __( 'the content types', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::DYNAMIC      => __( 'the blog and search settings', 'wpbun-ai-builder' ),
			'posts_per_page'                       => __( 'the number of posts on a page', 'wpbun-ai-builder' ),
			'blog_public'                          => __( 'whether search engines may list the site', 'wpbun-ai-builder' ),
			'default_comment_status'               => __( 'comments on new posts', 'wpbun-ai-builder' ),
			'timezone_string'                      => __( 'the time zone', 'wpbun-ai-builder' ),
			'date_format'                          => __( 'the date format', 'wpbun-ai-builder' ),
			'rss_use_excerpt'                      => __( 'what the feed carries', 'wpbun-ai-builder' ),
			WPBun_AI_Builder_Options::SEO          => __( 'the site-wide SEO settings', 'wpbun-ai-builder' ),
		);

		return $names[ $name ] ?? '';
	}

	/**
	 * A name with its first letter in upper case, also when that letter is not ASCII.
	 *
	 * @param string $text The name.
	 */
	public static function upper( string $text ): string {
		return function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 ) : ucfirst( $text );
	}
}
