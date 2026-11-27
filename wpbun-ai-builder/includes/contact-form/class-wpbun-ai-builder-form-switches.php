<?php
/**
 * The "Form fields" panel of the preview of Edit with WPBun: its script, and saving which fields a form shows and
 * requires, as one version of the history.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The switches of a form, changed from the preview.
 */
final class WPBun_AI_Builder_Form_Switches {

	/**
	 * The script and stylesheet of the preview's "Form settings" panel. Only for the preview of Edit with WPBun.
	 */
	public static function preview_assets(): void {
		if ( wp_script_is( 'wpbun-ai-builder-contact-form-preview', 'enqueued' ) ) {
			return;
		}
		$rest = WPBun_AI_Builder_Contact_Form_Above::rest();
		wp_enqueue_script( 'wpbun-ai-builder-contact-form-preview', WPBun_AI_Builder_Assets::url( 'contact-form-preview.js' ), array(), WPBUN_AI_BUILDER_VERSION, true );
		wp_add_inline_script(
			'wpbun-ai-builder-contact-form-preview',
			'window.wpbunFormPreview = ' . wp_json_encode(
				array(
					'post'    => (int) get_queried_object_id(),
					'rest'    => esc_url_raw( rest_url( $rest::ROUTE_NAMESPACE . '/contact-form/settings' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'strings' => array(
						'open'     => __( 'Form fields', 'wpbun-ai-builder' ),
						'title'    => __( 'Which fields this form shows', 'wpbun-ai-builder' ),
						'email'    => __( 'Email', 'wpbun-ai-builder' ),
						'phone'    => __( 'Phone', 'wpbun-ai-builder' ),
						'place'    => __( 'Postcode or town', 'wpbun-ai-builder' ),
						'topic'    => __( 'What they need help with (your services)', 'wpbun-ai-builder' ),
						'show'     => __( 'Show', 'wpbun-ai-builder' ),
						'required' => __( 'Required', 'wpbun-ai-builder' ),
						'save'     => __( 'Save fields', 'wpbun-ai-builder' ),
						'cancel'   => __( 'Cancel', 'wpbun-ai-builder' ),
						'always'   => __( 'Name and message are always asked for.', 'wpbun-ai-builder' ),
						'failed'   => __( 'The fields were not saved. Reload the preview and try again.', 'wpbun-ai-builder' ),
					),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * The answer when the page is no longer what the preview showed.
	 */
	private static function stale(): WP_Error {
		return new WP_Error( 'wpbun_stale', __( 'This page was changed somewhere else since the preview was loaded. Reload the preview and try again.', 'wpbun-ai-builder' ), array( 'status' => 409 ) );
	}

	/**
	 * The preview's "Form fields" panel saves which fields a form shows and requires: one version of the history.
	 *
	 * @param WP_REST_Request $request The request: `post`, `ref` (the block's ref in the preview), `was` (the
	 *                                 switches as they were, JSON), `switches`.
	 */
	public static function save( $request ) {
		$post_id  = (int) $request->get_param( 'post' );
		$ref      = (string) $request->get_param( 'ref' );
		$switches = $request->get_param( 'switches' );
		$was      = (string) $request->get_param( 'was' );
		if ( $post_id <= 0 || '' === $ref || strlen( $ref ) > 200 || ! is_array( $switches ) ) {
			return new WP_Error( 'wpbun_bad_edits', __( 'These settings could not be read, so nothing was saved.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		$target = WPBun_AI_Builder_Edit_Target::find( array( 'post' => $post_id ) );
		if ( is_wp_error( $target ) ) {
			$target->add_data( array( 'status' => 404 ) );

			return $target;
		}
		if ( ! $target->can_edit() ) {
			return new WP_Error( 'rest_forbidden', __( 'Your WordPress account is not allowed to edit this page, so nothing was saved.', 'wpbun-ai-builder' ), array( 'status' => 403 ) );
		}
		$blocks = parse_blocks( $target->content() );
		$where  = WPBun_AI_Builder_Page_Outline::index( $blocks )[ $ref ] ?? null;
		$block  = null === $where ? null : WPBun_AI_Builder_Page_Outline::at( $blocks, $where['path'] );
		if ( null === $block || WPBun_AI_Builder_Contact_Form::NAME !== ( $block['blockName'] ?? '' ) ) {
			return self::stale();
		}
		$before = WPBun_AI_Builder_Form_Settings::switches( WPBun_AI_Builder_Form_Settings::settings( $block['attrs'] ?? array() ) );
		if ( ! hash_equals( (string) wp_json_encode( $before ), $was ) ) {
			return self::stale();
		}
		$after = self::changed( $before, $switches );
		if ( ! $after['showEmail'] && ! $after['showPhone'] ) {
			return new WP_Error( 'wpbun_no_contact', __( 'Keep email or phone, so you can reply.', 'wpbun-ai-builder' ), array( 'status' => 400 ) );
		}
		if ( $after === $before ) {
			return array(
				'version' => null,
				'saved'   => 0,
				'changes' => array(),
			);
		}
		$block['attrs'] = array_merge( is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array(), $after );

		return self::store( $target, $post_id, serialize_blocks( WPBun_AI_Builder_Page_Outline::put( $blocks, $where['path'], $block ) ) );
	}

	/**
	 * The switches with what the panel sent put over them.
	 *
	 * @param array $before   The switches as they are.
	 * @param array $switches What the panel sent: name => true, 'true' or '1' for on.
	 */
	private static function changed( array $before, array $switches ): array {
		$after = $before;
		foreach ( array_keys( WPBun_AI_Builder_Contact_Form::SWITCHES ) as $name ) {
			if ( isset( $switches[ $name ] ) ) {
				$after[ $name ] = true === $switches[ $name ] || 'true' === $switches[ $name ] || '1' === $switches[ $name ];
			}
		}

		return $after;
	}

	/**
	 * Store the page with the changed form, as one version of the history.
	 *
	 * @param WPBun_AI_Builder_Edit_Target $target  The page.
	 * @param int                          $post_id The post the preview shows.
	 * @param string                       $content The page's new content.
	 * @return array|WP_Error `version`, `saved`, `changes`.
	 */
	private static function store( $target, int $post_id, string $content ) {
		if ( array() !== WPBun_AI_Builder_Blocks::check( $content )['errors'] ) {
			return new WP_Error( 'wpbun_bad_markup', __( 'The page would not open in the editor after this change, so nothing was saved.', 'wpbun-ai-builder' ), array( 'status' => 422 ) );
		}
		$key   = $target->slot();
		$state = WPBun_AI_Builder_Edit_History::state( $key );
		$saved = $target->save( $content );
		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 500 ) );

			return $saved;
		}
		$change  = __( 'Contact form: changed which fields show', 'wpbun-ai-builder' );
		$version = WPBun_AI_Builder_Edit_History::record(
			array(
				'by'      => 'you',
				'kind'    => 'inline',
				'origin'  => $post_id,
				/* translators: %s: page name. */
				'summary' => sprintf( __( 'Changed the contact form on %s', 'wpbun-ai-builder' ), WPBun_AI_Builder_Edit_History::label( $key ) ),
				'changes' => array( $change ),
				'things'  => array(
					$key => array(
						'before' => $state,
						'after'  => WPBun_AI_Builder_Edit_History::state( $key ),
					),
				),
			)
		);

		return array(
			'version' => '' === $version ? null : $version,
			'saved'   => 1,
			'changes' => array( $change ),
		);
	}
}
