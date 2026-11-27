<?php
/**
 * One thing "Edit with AI" can change: a page or post, or the site's header or footer (a template part of the
 * theme). An instruction of protocol 2 names it with exactly one of
 *
 *   "page": "services/rewiring"   a page by its address
 *   "post": 41                    a page or post by its id (a draft post has no settled address yet)
 *   "part": "header"              the header or the footer
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * A page, post or template part that protocol 2 reads and writes.
 */
final class WPBun_AI_Builder_Edit_Target {

	const PARTS = array( 'header', 'footer' );

	/**
	 * The post behind it, or 0 for a header or footer that still comes from the theme's file.
	 *
	 * @var int
	 */
	private $id;

	/**
	 * `header` or `footer`, or '' for a page or post.
	 *
	 * @var string
	 */
	private $part;

	/**
	 * The content as it is stored now.
	 *
	 * @var string
	 */
	private $content;

	/**
	 * Set up.
	 *
	 * @param int    $id      Post id.
	 * @param string $part    Part name.
	 * @param string $content Stored content.
	 */
	private function __construct( int $id, string $part, string $content ) {
		$this->id      = $id;
		$this->part    = $part;
		$this->content = $content;
	}

	/**
	 * Find what an instruction names.
	 *
	 * @param array $in An instruction (or any array) with `page`, `post` or `part`.
	 * @return self|WP_Error
	 */
	public static function find( array $in ) {
		if ( isset( $in['part'] ) ) {
			if ( ! in_array( $in['part'], self::PARTS, true ) || ! function_exists( 'get_block_template' ) || ! wp_is_block_theme() ) {
				return new WP_Error( 'wpbun_part_not_found', __( 'This site has no header or footer the AI builder can change. They need a block theme such as Hello WPBun.', 'wpbun-ai-builder' ) );
			}
			$template = get_block_template( get_stylesheet() . '//' . $in['part'], 'wp_template_part' );
			if ( ! $template ) {
				/* translators: %s: header or footer. */
				return new WP_Error( 'wpbun_part_not_found', sprintf( __( 'The theme has no %s to change.', 'wpbun-ai-builder' ), $in['part'] ) );
			}
			$id = ! empty( $template->wp_id ) ? (int) $template->wp_id : 0;

			return new self( $id, $in['part'], $id > 0 ? (string) get_post_field( 'post_content', $id, 'raw' ) : (string) $template->content );
		}

		if ( isset( $in['post'] ) ) {
			$post = get_post( (int) $in['post'] );
		} else {
			$post = get_page_by_path( (string) ( $in['page'] ?? '' ), OBJECT, 'page' );
		}
		if ( ! $post instanceof WP_Post || 'trash' === $post->post_status || ! in_array( $post->post_type, self::post_types(), true ) ) {
			return new WP_Error(
				'wpbun_page_not_found',
				isset( $in['post'] )
					? __( 'That page is not on this site any more.', 'wpbun-ai-builder' )
					/* translators: %s: page address. */
					: sprintf( __( 'There is no page at %s.', 'wpbun-ai-builder' ), (string) ( $in['page'] ?? '' ) )
			);
		}
		foreach ( WPBun_AI_Builder_Handler::BUILDER_META as $meta => $builder ) {
			if ( '' !== (string) get_post_meta( $post->ID, $meta, true ) ) {
				/* translators: 1: page title, 2: page builder name. */
				return new WP_Error( 'wpbun_page_uses_builder', sprintf( __( 'The page %1$s is built with %2$s. The AI builder leaves it alone.', 'wpbun-ai-builder' ), $post->post_title, $builder ) );
			}
		}

		return new self( $post->ID, '', (string) $post->post_content );
	}

	/**
	 * The kinds of post "Edit with AI" opens: pages, posts, and the types the builder registered.
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		/**
		 * The post types "Edit with AI" may read and change.
		 *
		 * @param string[] $types Post type names.
		 */
		return (array) apply_filters( 'wpbun_ai_builder_edit_post_types', array( 'page', 'post' ) );
	}

	/**
	 * A short name that is the same for the same target: used to keep one working copy a request.
	 */
	public function slot(): string {
		return '' !== $this->part ? 'part:' . $this->part : 'post:' . $this->id;
	}

	/**
	 * The post id (0 for a part that is still the theme's file).
	 */
	public function id(): int {
		return $this->id;
	}

	/**
	 * `header`, `footer` or ''.
	 */
	public function part(): string {
		return $this->part;
	}

	/**
	 * The stored content.
	 */
	public function content(): string {
		return $this->content;
	}

	/**
	 * What a person calls it: "the header", "the page About".
	 */
	public function label(): string {
		if ( '' !== $this->part ) {
			return 'header' === $this->part ? __( 'the header', 'wpbun-ai-builder' ) : __( 'the footer', 'wpbun-ai-builder' );
		}
		$post = get_post( $this->id );

		/* translators: %s: page title. */
		return sprintf( 'post' === $post->post_type ? __( 'the post %s', 'wpbun-ai-builder' ) : __( 'the page %s', 'wpbun-ai-builder' ), '' === $post->post_title ? __( '(no title)', 'wpbun-ai-builder' ) : $post->post_title );
	}

	/**
	 * The address a page is named by in instructions, or ''.
	 */
	public function path(): string {
		if ( '' !== $this->part || 'page' !== get_post_type( $this->id ) ) {
			return '';
		}

		return (string) get_page_uri( $this->id );
	}

	/**
	 * Whether the current user may change it.
	 */
	public function can_edit(): bool {
		return '' !== $this->part ? current_user_can( 'edit_theme_options' ) : current_user_can( 'edit_post', $this->id );
	}

	/**
	 * What is needed to put it back as it is now.
	 *
	 * @return array
	 */
	public function snapshot(): array {
		$shot = array(
			'slot'    => $this->slot(),
			'post'    => $this->id,
			'part'    => $this->part,
			'content' => $this->content,
			'created' => false,
		);
		if ( '' === $this->part && $this->id > 0 ) {
			$shot['hash'] = (string) get_post_meta( $this->id, WPBun_AI_Builder_Plugin::META_HASH, true );
			$shot['sent'] = (string) get_post_meta( $this->id, WPBun_AI_Builder_Plugin::META_SENT, true );
		}

		return $shot;
	}

	/**
	 * Store new content. A page keeps a WordPress revision; a header or footer that still came from the theme's
	 * file becomes a template part post, exactly what the Site Editor saves.
	 *
	 * @param string $content Block markup.
	 * @return true|WP_Error
	 */
	public function save( string $content ) {
		if ( '' !== $this->part && 0 === $this->id ) {
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => 'wp_template_part',
						'post_status'  => 'publish',
						'post_name'    => $this->part,
						'post_title'   => ucfirst( $this->part ),
						'post_content' => $content,
					)
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			wp_set_object_terms( $id, get_stylesheet(), 'wp_theme' );
			wp_set_object_terms( $id, $this->part, 'wp_template_part_area' );
			$this->id      = (int) $id;
			$this->content = $content;

			return true;
		}

		$before = $this->content;
		$saved  = wp_update_post(
			wp_slash(
				array(
					'ID'           => $this->id,
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		$this->content = (string) get_post_field( 'post_content', $this->id, 'raw' );
		if ( '' === $this->part ) {
			// As update_block_text does: a page nobody edited by hand stays "not edited" after a change the builder
			// made; a page that was edited stays edited. Either way it is no longer what create_page sent.
			$hash = (string) get_post_meta( $this->id, WPBun_AI_Builder_Plugin::META_HASH, true );
			delete_post_meta( $this->id, WPBun_AI_Builder_Plugin::META_SENT );
			if ( '' !== $hash && md5( $before ) === $hash ) {
				update_post_meta( $this->id, WPBun_AI_Builder_Plugin::META_HASH, md5( $this->content ) );
			}
		}

		return true;
	}

	/**
	 * Put a snapshot back.
	 *
	 * @param array $shot What snapshot() gave, or the record of a post a turn created.
	 */
	public static function restore( array $shot ): void {
		$id = (int) ( $shot['post'] ?? 0 );
		if ( ! empty( $shot['created'] ) ) {
			if ( $id > 0 && get_post( $id ) ) {
				wp_trash_post( $id );
			}

			return;
		}
		$part = (string) ( $shot['part'] ?? '' );
		if ( $id < 1 && '' !== $part ) {
			// The part was the theme's own file before the turn: the post the turn made goes, the file shows again.
			$template = get_block_template( get_stylesheet() . '//' . $part, 'wp_template_part' );
			if ( $template && ! empty( $template->wp_id ) ) {
				wp_delete_post( (int) $template->wp_id, true );
			}

			return;
		}
		if ( $id < 1 || ! get_post( $id ) ) {
			return;
		}
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_content' => (string) ( $shot['content'] ?? '' ),
				)
			)
		);
		foreach ( array( 'hash' => WPBun_AI_Builder_Plugin::META_HASH, 'sent' => WPBun_AI_Builder_Plugin::META_SENT ) as $field => $meta ) {
			if ( ! isset( $shot[ $field ] ) ) {
				continue;
			}
			if ( '' === $shot[ $field ] ) {
				delete_post_meta( $id, $meta );
			} else {
				update_post_meta( $id, $meta, (string) $shot[ $field ] );
			}
		}
	}
}
