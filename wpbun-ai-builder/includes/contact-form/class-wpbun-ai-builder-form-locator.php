<?php
/**
 * Where the contact forms are: the block in the content of a post, the post a form is drawn on, and whether the
 * site has a form at all.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finding contact forms.
 */
final class WPBun_AI_Builder_Form_Locator {

	/**
	 * Where a message is sent from this form, when it is not in a page (a template part): the post in view.
	 *
	 * @param mixed $block The block being drawn.
	 */
	public static function post_id( $block ): int {
		$id = $block instanceof WP_Block && isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;
		if ( $id <= 0 && function_exists( 'get_the_ID' ) ) {
			$id = (int) get_the_ID();
		}

		return max( 0, $id );
	}

	/**
	 * Find the attributes of a form on a post by the fingerprint of its settings.
	 *
	 * @param int    $post_id     The post.
	 * @param string $fingerprint What WPBun_AI_Builder_Form_Settings::fingerprint() gave when the form was drawn.
	 * @return array|null The attributes; null when the post holds no such form.
	 */
	public static function find( int $post_id, string $fingerprint ): ?array {
		$post = $post_id > 0 ? get_post( $post_id ) : null;
		if ( ! $post instanceof WP_Post || false === strpos( (string) $post->post_content, '<!-- wp:' . WPBun_AI_Builder_Contact_Form::NAME ) ) {
			return null;
		}
		foreach ( self::blocks( parse_blocks( (string) $post->post_content ) ) as $block ) {
			$attrs = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
			if ( hash_equals( WPBun_AI_Builder_Form_Settings::fingerprint( $attrs ), $fingerprint ) ) {
				return $attrs;
			}
		}

		return null;
	}

	/**
	 * Every contact form block in a list of parsed blocks, inner blocks included.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array[]
	 */
	public static function blocks( array $blocks ): array {
		$out = array();
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			if ( WPBun_AI_Builder_Contact_Form::NAME === ( $block['blockName'] ?? '' ) ) {
				$out[] = $block;
			}
			$out = array_merge( $out, self::blocks( (array) ( $block['innerBlocks'] ?? array() ) ) );
		}

		return $out;
	}

	/**
	 * The attributes of the form a token names: the block on that post with the same settings, else the first form
	 * on that post, else the defaults.
	 *
	 * @param string $form `<post id>-<fingerprint>`.
	 */
	public static function attrs_for( string $form ): array {
		$parts   = explode( '-', $form, 2 );
		$post_id = (int) $parts[0];
		$found   = self::find( $post_id, (string) ( $parts[1] ?? '' ) );
		if ( null !== $found ) {
			return $found;
		}
		$post = $post_id > 0 ? get_post( $post_id ) : null;
		if ( $post instanceof WP_Post ) {
			$all = self::blocks( parse_blocks( (string) $post->post_content ) );
			if ( array() !== $all ) {
				return is_array( $all[0]['attrs'] ?? null ) ? $all[0]['attrs'] : array();
			}
		}

		return array();
	}

	/**
	 * Whether the site has a contact form: a page, post or template part that holds the block, or a pattern of the
	 * active design that draws it (its contact page is built with it).
	 */
	public static function on_site(): bool {
		$found = get_posts(
			array(
				'post_type'        => array( 'page', 'post', 'wp_template', 'wp_template_part' ),
				'post_status'      => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				's'                => 'wp:' . WPBun_AI_Builder_Contact_Form::NAME,
				'sentence'         => true,
				'numberposts'      => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
			)
		);
		if ( array() !== $found ) {
			return true;
		}
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( null === $design ) {
			return false;
		}
		foreach ( glob( $design->dir() . '/patterns/*.php' ) ?: array() as $file ) {
			if ( false !== strpos( (string) file_get_contents( $file ), "'" . WPBun_AI_Builder_Contact_Form::NAME . "'" ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file of the design.
				return true;
			}
		}

		return false;
	}
}
