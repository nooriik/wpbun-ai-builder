<?php
/**
 * Hooks the plugin into WordPress: patterns for the editor, the design's stylesheet and script, the REST routes,
 * the admin page and the WP-CLI command.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class WPBun_AI_Builder_Plugin {

	// The names are kept in WPBun_AI_Builder_Options, with every other name the plugin stores under.
	const OPTION_DESIGN = WPBun_AI_Builder_Options::DESIGN;
	const OPTION_BRAND  = WPBun_AI_Builder_Options::BRAND;
	const OPTION_SITE   = WPBun_AI_Builder_Options::SITE;
	const OPTION_LOG    = WPBun_AI_Builder_Options::LOG;

	/**
	 * What the plugin last wrote into the header and footer, as a fingerprint per part, so a part the customer has
	 * edited since is left alone. Also the fingerprints of the global styles it last asked for and of what
	 * WordPress stored, so the same request twice is "no change" on a site that filters them on save.
	 */
	const OPTION_PARTS = WPBun_AI_Builder_Options::PARTS;

	/**
	 * Post meta on a page this plugin made: the slug of the design it was made with.
	 */
	const META_PAGE = WPBun_AI_Builder_Options::META_PAGE;

	/**
	 * Post meta: the fingerprint of the content the plugin last wrote into a page. A page whose content no longer
	 * matches it was edited by hand since.
	 */
	const META_HASH = WPBun_AI_Builder_Options::META_HASH;

	/**
	 * Post meta: the fingerprint of the content the plugin last sent for a page, before WordPress stored it. On a
	 * site that filters HTML on save (a user without `unfiltered_html`: every administrator of a multisite network
	 * except the super admin) the stored content differs from the sent one by small things, such as a space
	 * before the end of an img tag. With both fingerprints the same instruction sent twice is still "no change".
	 */
	const META_SENT = WPBun_AI_Builder_Options::META_SENT;

	/**
	 * Post meta on a page built from placeholder patterns only (a privacy policy or terms page the owner has to
	 * write). While its text is untouched, publish_site leaves it a draft and the footer does not link to it.
	 */
	const META_PLACEHOLDER = WPBun_AI_Builder_Options::META_PLACEHOLDER;

	/**
	 * Post meta on a logo drawn from the initials: `<initials>|<colour>|<shape>`, so the same mark is saved once.
	 */
	const META_MARK = WPBun_AI_Builder_Options::META_MARK;

	/**
	 * Post meta on a picture imported from a design: `<design>/<file name>`.
	 */
	const META_PHOTO = WPBun_AI_Builder_Options::META_PHOTO;

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		// Every part of the plugin is started by WPBun_AI_Builder_Bootstrap, at the top of the folders: this class is
		// below them all and names none of them.
		call_user_func( array( WPBun_AI_Builder_Core_Above::bootstrap(), 'boot' ) );
	}

	/**
	 * Says on the site logo when it spells the name itself (a picture clearly wider than tall): the block gets the
	 * class `is-wordmark`, so a design's header can leave the site name out beside it, as the Astro designs do.
	 * A square mark gets no class. In the editor both show.
	 *
	 * @param string $html The rendered site logo block.
	 * @return string
	 */
	public static function mark_wordmark( $html ) {
		$html    = (string) $html;
		$logo_id = '' === $html || null === self::active_design() ? 0 : (int) get_option( 'site_logo', 0 );
		$size    = $logo_id > 0 ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;
		if ( ! is_array( $size ) || (int) $size[2] < 1 || (int) $size[1] < 1.6 * (int) $size[2] || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag() ) {
			$tags->add_class( 'is-wordmark' );
		}

		return $tags->get_updated_html();
	}

	/**
	 * What a paragraph can be bound to (WordPress 6.5 and later): the copyright line of a design's footer, so the
	 * year is always this year and the name follows the site's name. Without the plugin the stored words show.
	 */
	public static function register_bindings(): void {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'wpbun-ai-builder/copyright',
			array(
				'label'              => __( 'Copyright line', 'wpbun-ai-builder' ),
				'get_value_callback' => array( __CLASS__, 'copyright_line' ),
			)
		);
	}

	/**
	 * The copyright line: the sign, this year and the site's name.
	 */
	public static function copyright_line(): string {
		/* translators: 1: the year, 2: the name of the website. */
		return esc_html( trim( sprintf( __( '© %1$s %2$s', 'wpbun-ai-builder' ), wp_date( 'Y' ), wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES ) ) ) );
	}

	/**
	 * A placeholder page (privacy, terms) was published or unpublished by hand, in the editor: the footer's small
	 * print links to it only while it is live, so the footer is written again. A footer edited by hand is kept.
	 *
	 * @param string  $new  The new status.
	 * @param string  $old  The old status.
	 * @param WP_Post $post The post.
	 */
	public static function placeholder_status( $new, $old, $post ): void {
		if ( $new === $old || ! $post instanceof WP_Post || 'page' !== $post->post_type || ( 'publish' !== $new && 'publish' !== $old ) ) {
			return;
		}
		$handler = WPBun_AI_Builder_Core_Above::handler();
		if ( call_user_func( array( $handler, 'busy' ) ) || '' === (string) get_post_meta( $post->ID, self::META_PLACEHOLDER, true ) ) {
			return;
		}
		// After the status is stored: the footer looks the page up by its address.
		add_action( 'shutdown', array( $handler, 'refresh_footer' ) );
	}

	/**
	 * The design this site uses, or null.
	 *
	 * @return WPBun_AI_Builder_Design|null
	 */
	public static function active_design() {
		$designs = WPBun_AI_Builder_Core_Above::designs();

		return '' === $designs || ! class_exists( $designs ) ? null : call_user_func( array( $designs, 'get' ), get_option( self::OPTION_DESIGN, '' ) );
	}

	/**
	 * The site's facts for patterns: what set_site stored, or the design's sample when nothing was stored yet.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 */
	public static function site_facts( WPBun_AI_Builder_Design $design ): array {
		$stored = get_option( self::OPTION_SITE, array() );

		return is_array( $stored ) && array() !== $stored ? $stored : $design->sample_site();
	}

	/**
	 * Whether the active theme is Hello WPBun (or a child theme of it).
	 */
	public static function theme_ready(): bool {
		return 'hello-wpbun' === get_template();
	}

	/**
	 * The active design's patterns for the editor's inserter, with the sample content: on `init`, handed on to
	 * WPBun_AI_Builder_Pattern_Registrar::register().
	 */
	public static function register_patterns(): void {
		call_user_func( array( WPBun_AI_Builder_Core_Above::patterns(), 'register' ) );
	}

	/**
	 * The active design's stylesheet (front end and editor) and the small script for its sliders and tabs (front
	 * end only): on `enqueue_block_assets`, handed on to WPBun_AI_Builder_Design_Assets::enqueue().
	 */
	public static function enqueue_design(): void {
		call_user_func( array( WPBun_AI_Builder_Core_Above::design_assets(), 'enqueue' ) );
	}
}
