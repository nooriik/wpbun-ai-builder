<?php
/**
 * The tools for the blog, SEO and undo.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The post, SEO and history tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Content {

	/**
	 * Set up the blog. It makes a page that is live at once, so it needs the permission to publish.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_up_blog( array $in ) {
		if ( ! WPBun_AI_Builder_Mcp_Run::may_publish() ) {
			WPBun_AI_Builder_Mcp_Run::touched( 'blog' );

			return WPBun_AI_Builder_Mcp_Run::no_publish();
		}

		return WPBun_AI_Builder_Mcp_Run::one(
			array( 'do' => 'setup_blog' )
				+ ( isset( $in['title'] ) ? array( 'title' => (string) $in['title'] ) : array() )
				+ ( isset( $in['path'] ) ? array( 'slug' => trim( (string) $in['path'], '/' ) ) : array() ),
			$in,
			'blog'
		);
	}

	/**
	 * Write a blog post (WPBun_AI_Builder_Mcp_Tools_Blog, with the blog's other tools).
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function create_post( array $in ) {
		return WPBun_AI_Builder_Mcp_Tools_Blog::create_post( $in );
	}

	/**
	 * Set a page's SEO.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_page_seo( array $in ) {
		$names  = array( 'title', 'description', 'focus', 'noindex', 'nofollow', 'canonical', 'social_title', 'social_description', 'social_image', 'schema' );
		$fields = array_intersect_key( $in, array_flip( $names ) );
		if ( array() === $fields ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Give at least one of: ' . implode( ', ', $names ) . '.' );
		}
		if ( isset( $fields['social_image'] ) && (int) $fields['social_image'] > 0 && ! wp_attachment_is_image( (int) $fields['social_image'] ) ) {
			return new WP_Error( 'wpbun_no_picture', 'social_image ' . (int) $fields['social_image'] . ' is not a picture of the media library. list_media gives the ids. Nothing was changed.' );
		}

		return WPBun_AI_Builder_Mcp_Run::one(
			array( 'do' => 'set_seo' ) + WPBun_AI_Builder_Mcp_Run::target( (string) $in['page'] ) + array( 'fields' => $fields ),
			$in,
			(string) $in['page']
		);
	}

	/**
	 * Set site-wide SEO.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_site_seo( array $in ) {
		if ( array() === (array) $in['settings'] ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Give at least one setting. get_seo without a page shows them.' );
		}

		$answer = WPBun_AI_Builder_Mcp_Run::turn(
			array(
				array(
					'do'       => 'set_site_seo',
					'settings' => (array) $in['settings'],
				),
			),
			$in,
			'site SEO'
		);
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		// A dry run has stored nothing: what it would hide is read from the settings it would keep.
		$settings = WPBun_AI_Builder_Seo_Settings::clean_settings( (array) $in['settings'], WPBun_AI_Builder_Seo_Settings::settings() );

		return WPBun_AI_Builder_Mcp_Run::written( $answer, array(), WPBun_AI_Builder_Seo_Overrides::warnings( is_wp_error( $settings ) ? null : $settings ) );
	}

	/**
	 * Set or remove a redirect.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_redirect( array $in ) {
		return WPBun_AI_Builder_Mcp_Run::one(
			array(
				'do'    => 'set_redirect',
				'from'  => (string) $in['from'],
				'to'    => (string) ( $in['to'] ?? '' ),
				'code'  => (int) ( $in['code'] ?? 301 ),
				'regex' => true === ( $in['regex'] ?? false ),
			),
			$in,
			'redirect ' . (string) $in['from']
		);
	}

	/**
	 * Undo a change.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function undo_change( array $in ) {
		$version = (string) $in['version'];
		$found   = WPBun_AI_Builder_Edit_History::find( $version );
		if ( ! is_array( $found ) ) {
			return new WP_Error( 'wpbun_undo_not_found', 'There is no version ' . substr( (string) preg_replace( '/[^A-Za-z0-9_-]/', '?', $version ), 0, 40 ) . ' in the history any more. ' . WPBun_AI_Builder_Mcp_Run::reach()['keeps'] . ' list_history shows them.' );
		}
		if ( ! empty( $found['undone'] ) ) {
			return new WP_Error( 'wpbun_undo_done', 'That change was already taken back.' );
		}
		$dry     = true === ( $in['dry_run'] ?? false );
		$changes = array();
		$made    = null;
		// A version of a batch (WPBun_AI_Builder_Mcp_Batch) takes the whole batch back, newest first.
		foreach ( self::of_batch( $found ) as $one ) {
			$undo = self::undo_one( (string) $one['id'], $dry );
			if ( is_wp_error( $undo ) ) {
				return $undo;
			}
			$changes[] = 'Taken back: ' . (string) ( $one['summary'] ?? 'a change' );
			$made      = $undo ?? $made;
		}

		return array(
			'ok'       => true,
			'dry_run'  => $dry,
			'changed'  => $dry ? array() : $changes,
			'version'  => $made,
			'warnings' => array(),
			'history'  => WPBun_AI_Builder_Mcp_Run::reach(),
		);
	}

	/**
	 * The versions to take back for one: the versions of its batch not taken back yet, newest first, or itself.
	 *
	 * @param array $found The version.
	 * @return array[]
	 */
	private static function of_batch( array $found ): array {
		if ( empty( $found['batch'] ) ) {
			return array( $found );
		}
		$out = array();
		foreach ( WPBun_AI_Builder_Edit_History::all() as $version ) {
			if ( ( $version['batch'] ?? '' ) === $found['batch'] && empty( $version['undone'] ) ) {
				$out[] = $version;
			}
		}

		return $out;
	}

	/**
	 * Take one version back as a turn of its own.
	 *
	 * @param string $version The version.
	 * @param bool   $dry     True to check only.
	 * @return string|null|WP_Error The version the undo made (null on a dry run).
	 */
	public static function undo_one( string $version, bool $dry = false ) {
		$answer = WPBun_AI_Builder_Mcp_Run::turn(
			array(
				array(
					'do'   => 'undo_turn',
					'turn' => $version,
				),
			),
			array( 'dry_run' => $dry ),
			'version ' . $version
		);
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		// The undo is a version of its own, the newest one.
		$newest = WPBun_AI_Builder_Edit_History::all();
		$made   = empty( $answer['dry_run'] ) && isset( $newest[0]['id'] ) && $newest[0]['id'] !== $version ? (string) $newest[0]['id'] : null;
		WPBun_AI_Builder_Mcp_Run::sign( (string) $made, false );
		WPBun_AI_Builder_Mcp_Run::touched( 'version ' . $version, (string) $made );

		return $made;
	}
}
