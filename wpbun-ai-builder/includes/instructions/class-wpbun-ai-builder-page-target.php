<?php
/**
 * The page create_page writes to: the page already at the address, WordPress's own privacy page for a privacy
 * policy, or none yet. It also says why a page that is there must be left alone.
 *
 * The customer edits what the AI builds. A page made by somebody else, built with a page builder, or changed by
 * hand since the plugin wrote it is never written over.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The target of create_page.
 */
final class WPBun_AI_Builder_Page_Target {

	/**
	 * Post meta that says a page is edited with a page builder. Such a page is never written to.
	 */
	const BUILDER_META = array(
		'_elementor_edit_mode'   => 'Elementor',
		'_fl_builder_enabled'    => 'Beaver Builder',
		'_et_pb_use_builder'     => 'Divi',
		'_wpb_vc_js_status'      => 'WPBakery',
		'_bricks_page_content_2' => 'Bricks',
		'ct_builder_shortcodes'  => 'Oxygen',
		'_breakdance_data'       => 'Breakdance',
	);

	/**
	 * The page that is written to; null when a new page is made.
	 *
	 * @var WP_Post|null
	 */
	public $page = null;

	/**
	 * Whether the page is WordPress's own untouched draft privacy page, taken over by this build.
	 *
	 * @var bool
	 */
	public $adopt = false;

	/**
	 * Whether the page is not at the address of the instruction (WordPress's privacy page keeps its own).
	 *
	 * @var bool
	 */
	public $elsewhere = false;

	/**
	 * Find the page for an address.
	 *
	 * @param string $slug    The address of the instruction.
	 * @param bool   $privacy Whether the page holds the privacy policy written from the facts.
	 */
	public static function find( string $slug, bool $privacy ): self {
		$target   = new self();
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing instanceof WP_Post && 'trash' !== $existing->post_status ) {
			$target->page = $existing;
		}
		if ( null === $target->page && $privacy ) {
			$target->privacy_page();
		}

		return $target;
	}

	/**
	 * The privacy policy goes into WordPress's own untouched draft privacy page, at its usual address, instead of
	 * being a second "Privacy Policy" page next to it (audit 1); a later build finds it there again.
	 */
	private function privacy_page(): void {
		$in_use = get_post( (int) get_option( 'wp_page_for_privacy_policy', 0 ) );
		if ( $in_use instanceof WP_Post && 'page' === $in_use->post_type && 'trash' !== $in_use->post_status
			&& '' !== (string) get_post_meta( $in_use->ID, WPBun_AI_Builder_Options::META_PAGE, true ) ) {
			$this->page      = $in_use;
			$this->elsewhere = true;

			return;
		}
		if ( ! current_user_can( 'manage_privacy_options' ) ) {
			return;
		}
		$default = WPBun_AI_Builder_Sample_Content::default_privacy_page();
		if ( null !== $default && current_user_can( 'edit_post', $default->ID ) ) {
			$this->page      = $default;
			$this->adopt     = true;
			$this->elsewhere = true;
		}
	}

	/**
	 * Why the instruction may not write here, or null when it may.
	 *
	 * @param array $in The instruction: `slug`, `status`, `replace`.
	 * @return WP_Error|null
	 */
	public function refusal( array $in ) {
		$page = $this->page;
		if ( $page instanceof WP_Post && ! $this->adopt ) {
			if ( ! current_user_can( 'edit_post', $page->ID ) ) {
				return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to edit this page.', 'wpbun-ai-builder' ) );
			}
			$not_ours = $this->not_ours( $page, $in['slug'] );
			if ( null !== $not_ours ) {
				return $not_ours;
			}
			// The customer edits what the AI builds. A page changed by hand since the plugin wrote it is never
			// rebuilt over those edits unless the instruction says so; update_block_text changes one text instead.
			if ( ! $in['replace'] && '' !== trim( $page->post_content ) && md5( $page->post_content ) !== (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_HASH, true ) ) {
				/* translators: %s: page address. */
				return new WP_Error( 'wpbun_page_was_edited', sprintf( __( 'The page %s was edited by hand after it was built. Rebuilding it would lose those edits, so nothing was changed. Change single texts instead, or send replace to rebuild the page.', 'wpbun-ai-builder' ), $in['slug'] ) );
			}
			if ( 'publish' === $page->post_status && 'publish' !== $in['status'] ) {
				/* translators: %s: page address. */
				return new WP_Error( 'wpbun_page_is_live', sprintf( __( 'The page %s is already published. Send status publish to change the live page.', 'wpbun-ai-builder' ), $in['slug'] ) );
			}
		}
		// Publishing needs its own permission, for a new page and for a draft that is about to go live.
		$goes_live = 'publish' === $in['status'] && ( ! $page instanceof WP_Post || 'publish' !== $page->post_status );
		if ( $goes_live && ! current_user_can( 'publish_pages' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to publish pages.', 'wpbun-ai-builder' ) );
		}

		return null;
	}

	/**
	 * Why a page is not the builder's to write: it is built with a page builder, or somebody else made it.
	 *
	 * @param WP_Post $page The page.
	 * @param string  $slug The address of the instruction.
	 * @return WP_Error|null
	 */
	private function not_ours( WP_Post $page, string $slug ) {
		foreach ( self::BUILDER_META as $meta => $builder ) {
			if ( '' !== (string) get_post_meta( $page->ID, $meta, true ) ) {
				/* translators: 1: page address, 2: page builder name. */
				return new WP_Error( 'wpbun_page_uses_builder', sprintf( __( 'The page %1$s is built with %2$s. The AI builder leaves it alone. Pick another address for the new page.', 'wpbun-ai-builder' ), $slug, $builder ) );
			}
		}
		if ( '' === (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_PAGE, true ) && '' !== trim( $page->post_content ) ) {
			/* translators: %s: page address. */
			return new WP_Error( 'wpbun_page_exists', sprintf( __( 'A page at %s already exists and was not made by the AI builder. Rename it, move it to the Trash, or pick another address.', 'wpbun-ai-builder' ), $slug ) );
		}

		return null;
	}
}
