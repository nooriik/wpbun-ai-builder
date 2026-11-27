<?php
/**
 * create_page: build a page from patterns, or bring a page this plugin built up to date.
 *
 * Which page is written to, and when a page that is there is left alone, is WPBun_AI_Builder_Page_Target's.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction create_page.
 */
final class WPBun_AI_Builder_Instruction_Create_Page implements WPBun_AI_Builder_Instruction {

	/**
	 * The page that was written.
	 *
	 * @var int
	 */
	private $page_id = 0;

	/**
	 * Whether anything changed.
	 *
	 * @var bool
	 */
	private $changed = false;

	/**
	 * What it was before, for the undo list.
	 *
	 * @var array
	 */
	private $undo = array();

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		$design = null === $in['design'] ? WPBun_AI_Builder_Plugin::active_design() : WPBun_AI_Builder_Designs::get( $in['design'] );
		if ( null === $design ) {
			return new WP_Error( 'wpbun_no_design', __( 'Apply a design first, or name the design of this page.', 'wpbun-ai-builder' ) );
		}
		$privacy = in_array( WPBun_AI_Builder_Privacy_Policy::KEY, array_column( $in['sections'], 'key' ), true );
		$target  = WPBun_AI_Builder_Page_Target::find( $in['slug'], $privacy );
		$refused = $target->refusal( $in );
		if ( null !== $refused ) {
			return $refused;
		}
		$place = $this->place( $in['slug'] );
		if ( is_wp_error( $place ) ) {
			return $place;
		}
		$content = $this->content( $design, $in['sections'], $dry );
		if ( is_wp_error( $content ) ) {
			return $content;
		}
		if ( $dry ) {
			return array(
				'changed' => false,
				'exists'  => $target->page instanceof WP_Post,
				'blocks'  => count( WPBun_AI_Builder_Blocks::check( $content )['blocks'] ),
			);
		}

		$saved = $this->save( $target, $this->post( $in, $place, $content, $target ), $content );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		$this->mark( $design, $in['sections'], $content );
		if ( $privacy && 'publish' === $in['status'] ) {
			$this->privacy_page( $design, $target->adopt );
		}
		$front = $in['front_page'] && 'publish' === $in['status'] && $this->front_page();

		return array(
			'changed'    => $this->changed,
			'page'       => (int) $this->page_id,
			'status'     => $in['status'],
			'front_page' => $front,
			'edit'       => (string) get_edit_post_link( $this->page_id, 'raw' ),
			'view'       => (string) ( 'publish' === $in['status'] ? get_permalink( $this->page_id ) : get_preview_post_link( $this->page_id ) ),
			'undo'       => $this->undo,
		);
	}

	/**
	 * Where an address puts a page: under which page, with which name.
	 *
	 * @param string $slug The address: `about`, or `services/rewiring`.
	 * @return array|WP_Error `parent` (0 for none) and `name`.
	 */
	private function place( string $slug ) {
		$slash = strrpos( $slug, '/' );
		if ( false === $slash ) {
			return array(
				'parent' => 0,
				'name'   => $slug,
			);
		}
		$above = get_page_by_path( substr( $slug, 0, $slash ), OBJECT, 'page' );
		if ( ! $above instanceof WP_Post || 'trash' === $above->post_status ) {
			/* translators: %s: page address. */
			return new WP_Error( 'wpbun_missing_parent', sprintf( __( 'Create the page %s first.', 'wpbun-ai-builder' ), substr( $slug, 0, $slash ) ) );
		}

		return array(
			'parent' => $above->ID,
			'name'   => substr( $slug, $slash + 1 ),
		);
	}

	/**
	 * The markup of the page: each section's pattern, rendered with its content.
	 *
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param array                   $sections The sections of the instruction.
	 * @param bool                    $dry      True to check only.
	 * @return string|WP_Error
	 */
	private function content( WPBun_AI_Builder_Design $design, array $sections, bool $dry ) {
		// A dry run shows the plugin's own copies of the photos; a real run puts them in the media library.
		$photos = $dry
			? WPBun_AI_Builder_Designs::bundled_photos( $design )
			: WPBun_AI_Builder_Media::library_photos( $design );
		$site   = WPBun_AI_Builder_Plugin::site_facts( $design );
		$known  = WPBun_AI_Builder_Designs::known()[ $design->slug() ];
		$blocks = array();
		foreach ( $sections as $index => $section ) {
			if ( WPBun_AI_Builder_Protocol2_Custom::PATTERN === $section['pattern'] ) {
				// Block markup and CSS of the caller's own, checked as add_section checks it.
				$custom = WPBun_AI_Builder_Protocol2_Custom::build( $section['content'] ?? null, (string) ( $section['key'] ?? '' ) );
				if ( is_wp_error( $custom ) ) {
					return new WP_Error( 'wpbun_bad_custom', sprintf( 'Section %1$d (custom): %2$s', $index + 1, $custom->get_error_message() ) );
				}
				$blocks[] = $custom;
				continue;
			}
			if ( ! in_array( $section['pattern'], $known, true ) ) {
				/* translators: 1: design name, 2: pattern name. */
				return new WP_Error( 'wpbun_unknown_pattern', sprintf( __( 'The design %1$s has no pattern %2$s.', 'wpbun-ai-builder' ), $design->slug(), $section['pattern'] ) );
			}
			$result = WPBun_AI_Builder_Designs::render( $design, $section['pattern'], $section['content'] ?? array(), $site, $photos, $section['key'] ?? '', $section['anchor'] ?? '' );
			if ( array() !== $result['errors'] ) {
				return new WP_Error( 'wpbun_bad_markup', sprintf( 'Section %1$d (%2$s) could not be built: %3$s', $index + 1, $section['pattern'], $result['errors'][0] ) );
			}
			$blocks[] = $result['markup'];
		}

		return implode( "\n\n", $blocks );
	}

	/**
	 * The page as WordPress stores it.
	 *
	 * @param array                       $in      The instruction.
	 * @param array                       $place   `parent` and `name`.
	 * @param string                      $content The markup.
	 * @param WPBun_AI_Builder_Page_Target $target  The page that is written to.
	 * @return array
	 */
	private function post( array $in, array $place, string $content, WPBun_AI_Builder_Page_Target $target ): array {
		$post = array(
			'post_type'    => 'page',
			'post_title'   => sanitize_text_field( $in['title'] ),
			'post_name'    => $place['name'],
			'post_parent'  => $place['parent'],
			'post_content' => $content,
			'post_status'  => $in['status'],
		);
		// The theme's template without a page title: the design's first section carries the title.
		if ( WPBun_AI_Builder_Plugin::theme_ready() && array_key_exists( 'wpbun-canvas', wp_get_theme()->get_page_templates( null, 'page' ) ) ) {
			$post['page_template'] = 'wpbun-canvas';
		}
		if ( $target->elsewhere ) {
			// WordPress's privacy page keeps its own address.
			$post['post_name']   = $target->page->post_name;
			$post['post_parent'] = (int) $target->page->post_parent;
		}

		return $post;
	}

	/**
	 * Make the page, or write into the one that is there unless it already holds this content.
	 *
	 * @param WPBun_AI_Builder_Page_Target $target  The page that is written to.
	 * @param array                        $post    The page as WordPress stores it.
	 * @param string                       $content The markup.
	 * @return true|WP_Error
	 */
	private function save( WPBun_AI_Builder_Page_Target $target, array $post, string $content ) {
		$existing = $target->page;
		if ( ! $existing instanceof WP_Post ) {
			$page_id = wp_insert_post( wp_slash( $post ), true );
			if ( is_wp_error( $page_id ) ) {
				return $page_id;
			}
			$this->page_id = $page_id;
			$this->changed = true;
			$this->undo    = array(
				'page'    => $page_id,
				'created' => true,
			);

			return true;
		}
		$this->page_id = $existing->ID;
		// The same content as last time: byte for byte, or the content this plugin sent last time on a page
		// nobody touched since (WordPress may have filtered it a little before storing it).
		$same = $existing->post_content === $content
			|| ( md5( $content ) === (string) get_post_meta( $existing->ID, WPBun_AI_Builder_Options::META_SENT, true )
				&& md5( $existing->post_content ) === (string) get_post_meta( $existing->ID, WPBun_AI_Builder_Options::META_HASH, true ) );
		if ( $same && $existing->post_title === $post['post_title'] && $existing->post_status === $post['post_status'] ) {
			return true;
		}
		$this->undo = $this->before( $existing, $target->adopt );
		$post['ID'] = $existing->ID;
		// wp_update_post keeps a revision of the page, so the editor's own history shows the change too.
		$page_id = wp_update_post( wp_slash( $post ), true );
		if ( is_wp_error( $page_id ) ) {
			return $page_id;
		}
		$this->page_id = $page_id;
		$this->changed = true;

		return true;
	}

	/**
	 * A page as it is before it is written over, for undo.
	 *
	 * @param WP_Post $existing The page.
	 * @param bool    $adopt    Whether it is WordPress's own privacy page, taken over now.
	 * @return array
	 */
	private function before( WP_Post $existing, bool $adopt ): array {
		$undo = array(
			'page'    => $existing->ID,
			'content' => $existing->post_content,
			'title'   => $existing->post_title,
			'status'  => $existing->post_status,
			'hash'    => (string) get_post_meta( $existing->ID, WPBun_AI_Builder_Options::META_HASH, true ),
		);
		if ( $adopt ) {
			// Undo gives WordPress's page back as it was: its words, draft, template, not the builder's.
			$undo['adopted']  = true;
			$undo['template'] = (string) get_post_meta( $existing->ID, '_wp_page_template', true );
		}

		return $undo;
	}

	/**
	 * Mark the page as the builder's: its design, the fingerprints that tell later hand edits apart, and whether
	 * it is a placeholder.
	 *
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param array                   $sections The sections of the instruction.
	 * @param string                  $content  The markup that was sent.
	 */
	private function mark( WPBun_AI_Builder_Design $design, array $sections, string $content ): void {
		$page_id = $this->page_id;
		update_post_meta( $page_id, WPBun_AI_Builder_Options::META_PAGE, $design->slug() );
		// Fingerprint what WordPress stored (it may differ from what was sent), to tell later hand edits apart.
		update_post_meta( $page_id, WPBun_AI_Builder_Options::META_HASH, md5( (string) get_post_field( 'post_content', $page_id, 'raw' ) ) );
		update_post_meta( $page_id, WPBun_AI_Builder_Options::META_SENT, md5( $content ) );
		// A page made only of placeholder patterns (a privacy policy the owner has to write) is marked, so
		// publish_site leaves it a draft until its text was changed.
		$placeholder = true;
		foreach ( $sections as $section ) {
			$placeholder = $placeholder && ! empty( $design->pattern_info( $section['pattern'] )['placeholder'] );
		}
		if ( $placeholder ) {
			update_post_meta( $page_id, WPBun_AI_Builder_Options::META_PLACEHOLDER, '1' );
		} else {
			delete_post_meta( $page_id, WPBun_AI_Builder_Options::META_PLACEHOLDER );
		}
	}

	/**
	 * Round 7: the privacy policy written from the owner's facts, once live, becomes the site's privacy policy page.
	 *
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @param bool                    $adopt  Whether the page is WordPress's own privacy page, taken over now.
	 */
	private function privacy_page( WPBun_AI_Builder_Design $design, bool $adopt ): void {
		$page_id = (int) $this->page_id;
		if ( ! current_user_can( 'manage_privacy_options' ) || ( ! $adopt && (int) get_option( 'wp_page_for_privacy_policy' ) === $page_id ) ) {
			return;
		}
		if ( (int) get_option( 'wp_page_for_privacy_policy' ) !== $page_id ) {
			$this->undo['privacy_page'] = (int) get_option( 'wp_page_for_privacy_policy' );
			update_option( 'wp_page_for_privacy_policy', $page_id );
		}
		$this->changed = true;
		// The footer links to it from now on (its legal links show only pages that are live).
		if ( WPBun_AI_Builder_Plugin::theme_ready() && current_user_can( 'edit_theme_options' ) ) {
			$this->undo += WPBun_AI_Builder_Site_Parts::footer_undo( $design );
		}
	}

	/**
	 * Make the page the site's front page, when the account may and it is not the front page already.
	 *
	 * @return bool Whether the front page changed.
	 */
	private function front_page(): bool {
		if ( ! current_user_can( 'manage_options' ) || (int) get_option( 'page_on_front' ) === (int) $this->page_id ) {
			return false;
		}
		$this->undo['front'] = array(
			'show_on_front' => get_option( 'show_on_front' ),
			'page_on_front' => get_option( 'page_on_front' ),
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $this->page_id );
		$this->changed = true;

		return true;
	}
}
