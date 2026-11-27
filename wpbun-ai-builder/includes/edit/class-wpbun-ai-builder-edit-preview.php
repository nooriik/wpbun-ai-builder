<?php
/**
 * The preview inside "Edit with AI": the site's own front end, with one addition. When a signed-in user who may
 * edit pages opens a page with `?wpbun_edit_preview=1`, every section, text, button and picture of the page, the
 * header and the footer is marked with the key protocol 2 names it by (`data-wpbun-ref` and friends), so a click in
 * the preview can become "this" in the chat. The marks exist in that one response only; nothing is stored, and a
 * visitor never gets them.
 *
 * The same request also loads assets/edit-inline.js, which lets the texts be typed over in place when the screen
 * around the preview switches that on. It gets the stored words of every text that can be edited, and is only
 * loaded for a user who may edit the page being shown.
 *
 * What is collected while the page is drawn (the texts that can be typed over, and whether a header or footer is
 * being drawn) is kept in WPBun_AI_Builder_Edit_Memory, for this request only.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Marks blocks in the preview.
 */
final class WPBun_AI_Builder_Edit_Preview {

	const PARAM = 'wpbun_edit_preview';

	/**
	 * Add the hooks, only for a preview request.
	 */
	public static function boot(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only: it adds attributes to a page the user may already see.
		if ( is_admin() || ! isset( $_GET[ self::PARAM ] ) ) {
			return;
		}
		add_action( 'wp', array( __CLASS__, 'start' ) );
	}

	/**
	 * Once WordPress knows who is asking: mark the blocks, or do nothing.
	 */
	public static function start(): void {
		if ( ! is_user_logged_in() || ( ! current_user_can( 'edit_pages' ) && ! current_user_can( 'edit_posts' ) ) ) {
			return;
		}
		nocache_headers();
		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'the_content', array( __CLASS__, 'mark_content' ), 1 );
		add_filter( 'pre_render_block', array( __CLASS__, 'draw_part' ), 10, 2 );
		add_filter( 'render_block', array( __CLASS__, 'mark_block' ), 10, 2 );
		if ( self::may_edit_page() ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
			// After the page is drawn (the texts are known by then), before the footer scripts are printed.
			add_action( 'wp_footer', array( __CLASS__, 'inline_data' ), 5 );
		}
	}

	/**
	 * Whether the request shows one page or post that the current user may edit.
	 */
	private static function may_edit_page(): bool {
		$id = is_singular() ? (int) get_queried_object_id() : 0;

		return $id > 0 && in_array( get_post_type( $id ), WPBun_AI_Builder_Edit_Target::post_types(), true ) && current_user_can( 'edit_post', $id );
	}

	/**
	 * The script and stylesheet for typing over texts in the preview. Only reached on a preview request of a user
	 * who may edit the page (see start()); a visitor never gets them.
	 */
	public static function assets(): void {
		$base = WPBun_AI_Builder_Assets::base();
		wp_enqueue_style( 'wpbun-ai-builder-edit-inline', $base . '/edit-inline.css', array(), WPBUN_AI_BUILDER_VERSION );
		wp_enqueue_script( 'wpbun-ai-builder-edit-inline', $base . '/edit-inline.js', array(), WPBUN_AI_BUILDER_VERSION, true );
	}

	/**
	 * A text a block draws from its settings instead of its markup (round 8: the words of the contact form,
	 * WPBun_AI_Builder_Contact_Form), to be typed over like the others. Only for a page the current user may edit.
	 *
	 * @param string $target `page`.
	 * @param string $ref    `<block ref>#<setting>`.
	 * @param string $html   The stored words, escaped.
	 * @param string $was    Their fingerprint (WPBun_AI_Builder_Edit_Inline::was).
	 * @return bool Whether it can be typed over.
	 */
	public static function add_text( string $target, string $ref, string $html, string $was ): bool {
		if ( 'page' !== $target || ! self::may_edit_page() ) {
			return false;
		}
		WPBun_AI_Builder_Edit_Memory::now()->texts[ $target ][ $ref ] = array(
			'html'   => $html,
			'was'    => $was,
			'breaks' => false,
		);

		return true;
	}

	/**
	 * What the script needs: where to save, the texts, its sentences.
	 */
	public static function inline_data(): void {
		$admin = wp_parse_url( admin_url() );
		$data  = array(
			'post'    => (int) get_queried_object_id(),
			'rest'    => esc_url_raw( rest_url( constant( WPBun_AI_Builder_Edit_Above::rest() . '::ROUTE_NAMESPACE' ) . '/edit/inline' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			// The only window this script listens to and talks to: the wp-admin screen around the preview.
			'parent'  => ( $admin['scheme'] ?? 'http' ) . '://' . ( $admin['host'] ?? '' ) . ( isset( $admin['port'] ) ? ':' . $admin['port'] : '' ),
			'texts'   => (object) WPBun_AI_Builder_Edit_Memory::now()->texts,
			'strings' => array(
				'empty'    => __( 'A text cannot be left empty. Type something, or press Escape to get the old words back.', 'wpbun-ai-builder' ),
				'offline'  => __( 'Your site did not answer, so your edits were not saved. Check your connection, then save again.', 'wpbun-ai-builder' ),
				'failed'   => __( 'Your edits were not saved. Reload the preview and try again.', 'wpbun-ai-builder' ),
				'not_here' => __( 'This cannot be typed over here. Ask in the chat, or open the page in the editor.', 'wpbun-ai-builder' ),
				'no_links' => __( 'Links do not open while you are editing text.', 'wpbun-ai-builder' ),
			),
		);
		wp_add_inline_script(
			'wpbun-ai-builder-edit-inline',
			'window.wpbunInline = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
	}

	/**
	 * The content of the page being shown, with its blocks marked. Runs before WordPress turns blocks into HTML.
	 *
	 * @param mixed $content The stored content.
	 * @return mixed
	 */
	public static function mark_content( $content ) {
		if ( ! is_string( $content ) || ! is_singular() || get_the_ID() !== get_queried_object_id() || false === strpos( $content, '<!-- wp:' ) || ! current_user_can( 'edit_post', get_the_ID() ) ) {
			return $content;
		}

		return WPBun_AI_Builder_Page_Outline::marked( $content, 'page' );
	}

	/**
	 * Draw the header and the footer from their marked content, in place of the template part block's own drawing.
	 *
	 * @param mixed $pre   Null, or what an earlier filter drew.
	 * @param array $block The parsed block.
	 * @return mixed
	 */
	public static function draw_part( $pre, $block ) {
		if ( null !== $pre || WPBun_AI_Builder_Edit_Memory::now()->drawing || 'core/template-part' !== ( $block['blockName'] ?? '' ) ) {
			return $pre;
		}
		$slug = (string) ( $block['attrs']['slug'] ?? '' );
		if ( ! in_array( $slug, WPBun_AI_Builder_Edit_Target::PARTS, true ) || ( isset( $block['attrs']['theme'] ) && get_stylesheet() !== $block['attrs']['theme'] ) ) {
			return $pre;
		}
		$target = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $slug ) );
		if ( is_wp_error( $target ) ) {
			return $pre;
		}
		WPBun_AI_Builder_Edit_Memory::now()->drawing = true;
		$html          = do_blocks( WPBun_AI_Builder_Page_Outline::marked( $target->content(), $slug ) );
		WPBun_AI_Builder_Edit_Memory::now()->drawing = false;
		$tag           = isset( $block['attrs']['tagName'] ) && in_array( $block['attrs']['tagName'], array( 'header', 'footer', 'div', 'section', 'aside', 'main' ), true ) ? $block['attrs']['tagName'] : $slug;
		$class         = 'wp-block-template-part' . ( isset( $block['attrs']['className'] ) && is_string( $block['attrs']['className'] ) ? ' ' . $block['attrs']['className'] : '' );

		return '<' . $tag . ' class="' . esc_attr( $class ) . '">' . wp_filter_content_tags( $html, 'template_part_' . $slug ) . '</' . $tag . '>';
	}

	/**
	 * Put a block's mark on the first tag of its HTML.
	 *
	 * @param mixed $html  The block's HTML.
	 * @param array $block The parsed block.
	 * @return mixed
	 */
	public static function mark_block( $html, $block ) {
		$mark = $block['attrs']['wpbunMark'] ?? null;
		if ( ! is_string( $html ) || ! is_array( $mark ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( ! $tags->next_tag() ) {
			return $html;
		}
		$tags->set_attribute( 'data-wpbun-ref', (string) ( $mark['ref'] ?? '' ) );
		$tags->set_attribute( 'data-wpbun-target', (string) ( $mark['target'] ?? '' ) );
		$tags->set_attribute( 'data-wpbun-section', (string) ( $mark['section'] ?? '' ) );
		$tags->set_attribute( 'data-wpbun-kind', (string) ( $mark['kind'] ?? '' ) );
		$tags->set_attribute( 'data-wpbun-label', (string) ( $mark['label'] ?? '' ) );
		// Typing over the words in place: only where it is one stored text, and only for who may change it.
		$target = (string) ( $mark['target'] ?? '' );
		$may    = 'page' === $target ? self::may_edit_page() : current_user_can( 'edit_theme_options' );
		if ( isset( $mark['edit'], $mark['html'], $mark['was'] ) && $may ) {
			$tags->set_attribute( 'data-wpbun-edit', (string) $mark['edit'] );
			WPBun_AI_Builder_Edit_Memory::now()->texts[ $target ][ (string) ( $mark['ref'] ?? '' ) ] = array(
				'html'   => (string) $mark['html'],
				'was'    => (string) $mark['was'],
				'breaks' => ! empty( $mark['breaks'] ),
			);
		} elseif ( isset( $mark['edit'] ) ) {
			$tags->set_attribute( 'data-wpbun-noedit', __( 'Your WordPress account is not allowed to change the header and footer.', 'wpbun-ai-builder' ) );
		} elseif ( isset( $mark['noedit'] ) ) {
			$tags->set_attribute( 'data-wpbun-noedit', (string) $mark['noedit'] );
		}

		return $tags->get_updated_html();
	}
}
