<?php
/**
 * Puts one side of one thing back to a state of the version history: the SEO fields of a page, a site setting, the
 * header or the footer, whether a post exists and with which status, or the content of a post.
 *
 * Nothing is recorded here. The restore and the undo decide what goes back and make the new version.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes a state back.
 */
final class WPBun_AI_Builder_History_Apply {

	/**
	 * Put one side of a thing back.
	 *
	 * @param array $step One step of a plan: `key`, `aspect` (`content` or `status`), `want` (the state to put back).
	 * @return string What was done, in plain words ('' for something a person does not need to read).
	 */
	public static function apply( array $step ): string {
		list( $kind, $name ) = WPBun_AI_Builder_History_State::parts( $step['key'] );
		$want                = $step['want'];
		$label               = WPBun_AI_Builder_History_Labels::label( $step['key'], $want );
		/* translators: %s: "Home", "the header", "the menu". */
		$back = '' === $label ? '' : sprintf( __( '%s is as it was then', 'wpbun-ai-builder' ), WPBun_AI_Builder_History_Labels::upper( $label ) );

		if ( 'seo' === $kind ) {
			WPBun_AI_Builder_History_Above::seo_apply( (int) $name, $want );

			return $back;
		}
		if ( 'option' === $kind ) {
			return self::option( $name, $want ) ? $back : '';
		}
		if ( WPBun_AI_Builder_History_Above::has_kind( $kind ) ) {
			WPBun_AI_Builder_History_Above::kind( $kind, 'apply', array( $name, $want ) );

			return $back;
		}
		if ( 'part' === $kind ) {
			return self::part( $name, $want ) ? $back : '';
		}

		$id   = (int) $name;
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		if ( 'status' === $step['aspect'] ) {
			return self::status( $id, $post, $want, $label );
		}
		self::content( $id, $post, $want );

		return $back;
	}

	/**
	 * Put one thing that is kept whole in its state (the SEO fields of a page, an option of OPTIONS) back to a
	 * state, without recording anything. For a turn of protocol 2 that failed half way.
	 *
	 * @param string $key   `seo:ID` or `option:NAME`.
	 * @param array  $state The state to put back.
	 */
	public static function put( string $key, array $state ): void {
		if ( WPBun_AI_Builder_History_State::whole( $key ) ) {
			self::apply(
				array(
					'key'    => $key,
					'aspect' => 'content',
					'want'   => $state,
				)
			);
		}
	}

	/**
	 * A site setting gets its earlier value, or goes when there was none.
	 *
	 * @param string $name The option.
	 * @param array  $want The state to put back.
	 * @return bool False for an option the history does not hold: it is left alone.
	 */
	private static function option( string $name, array $want ): bool {
		if ( ! in_array( $name, WPBun_AI_Builder_History_State::OPTIONS, true ) ) {
			return false;
		}
		if ( ! empty( $want['none'] ) ) {
			delete_option( $name );
		} elseif ( 0 === strpos( $name, 'wpbun_ai_builder_' ) ) {
			update_option( $name, $want['value'], in_array( $name, WPBun_AI_Builder_Options::autoloaded(), true ) );
		} else {
			update_option( $name, $want['value'] );
		}

		return true;
	}

	/**
	 * The header or the footer gets its earlier content, or is the theme's file again.
	 *
	 * @param string $name `header` or `footer`.
	 * @param array  $want The state to put back.
	 * @return bool False when there was no such part then: it is left alone.
	 */
	private static function part( string $name, array $want ): bool {
		if ( ! empty( $want['none'] ) ) {
			return false;
		}
		if ( ! empty( $want['file'] ) ) {
			WPBun_AI_Builder_Edit_Target::restore(
				array(
					'post' => 0,
					'part' => $name,
				)
			);

			return true;
		}
		$target = WPBun_AI_Builder_Edit_Target::find( array( 'part' => $name ) );
		if ( ! is_wp_error( $target ) ) {
			$target->save( (string) WPBun_AI_Builder_History_State::content( $want ) );
		}

		return true;
	}

	/**
	 * A post goes to the bin, comes back from it, or gets its earlier status.
	 *
	 * @param int     $id    The post's id.
	 * @param WP_Post $post  The post as it is now.
	 * @param array   $want  The state to put back.
	 * @param string  $label What a person calls the post.
	 * @return string What was done.
	 */
	private static function status( int $id, WP_Post $post, array $want, string $label ): string {
		$name = WPBun_AI_Builder_History_Labels::upper( $label );
		if ( ! empty( $want['gone'] ) ) {
			wp_trash_post( $id );

			/* translators: %s: page title. */
			return sprintf( __( '%s was moved to the Trash', 'wpbun-ai-builder' ), $name );
		}
		$was_gone = 'trash' === $post->post_status;
		if ( $was_gone ) {
			wp_untrash_post( $id );
		}
		$status = (string) ( $want['status'] ?? '' );
		if ( '' !== $status && get_post_status( $id ) !== $status ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => $status,
				)
			);
		}
		if ( $was_gone ) {
			/* translators: %s: page title. */
			return sprintf( __( '%s was brought back from the bin', 'wpbun-ai-builder' ), $name );
		}

		return 'publish' === $status
			/* translators: %s: page title. */
			? sprintf( __( '%s is live again', 'wpbun-ai-builder' ), $name )
			/* translators: %s: page title. */
			: sprintf( __( '%s is not live any more', 'wpbun-ai-builder' ), $name );
	}

	/**
	 * A post gets its earlier content, and a page of the builder the two marks that say who wrote it.
	 *
	 * @param int     $id   The post's id.
	 * @param WP_Post $post The post as it is now.
	 * @param array   $want The state to put back.
	 */
	private static function content( int $id, WP_Post $post, array $want ): void {
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_content' => (string) WPBun_AI_Builder_History_State::content( $want ),
				)
			)
		);
		foreach ( array( 'hash' => WPBun_AI_Builder_Options::META_HASH, 'sent' => WPBun_AI_Builder_Options::META_SENT ) as $field => $meta ) {
			if ( ! isset( $want['meta'][ $field ] ) ) {
				continue;
			}
			if ( '' === $want['meta'][ $field ] ) {
				delete_post_meta( $id, $meta );
			} else {
				update_post_meta( $id, $meta, (string) $want['meta'][ $field ] );
			}
		}
		if ( isset( $want['popup'] ) && WPBun_AI_Builder_Options::POSTS_POPUP === $post->post_type ) {
			// A popup's settings go back with its body.
			update_post_meta( $id, WPBun_AI_Builder_Options::META_POPUP, wp_slash( (string) $want['popup'] ) );
		}
		if ( 'wp_global_styles' === $post->post_type && function_exists( 'wp_clean_theme_json_cache' ) ) {
			wp_clean_theme_json_cache();
		}
	}
}
