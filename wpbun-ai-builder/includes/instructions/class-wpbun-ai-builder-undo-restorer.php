<?php
/**
 * Puts back what one entry of the undo list remembers. A page this plugin created goes to the bin (not deleted); a
 * changed page, menu, header or footer gets its earlier content; styles, options, logo and theme get their earlier
 * values.
 *
 * The record of an entry is a map; each key is one thing that goes back, and a key that is not there is left alone:
 * `turn`, `styles`, `parts`, `page` (with `created` or `content`, `title`, `status`, `hash`, `follow`, `adopted`,
 * `template`), `published`, `unpublished`, `design`, `brand`, `look`, `logo`, `site_icon`, `options`,
 * `privacy_page`, `trashed`, `front`, `theme`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Restores what an undo entry remembers.
 */
final class WPBun_AI_Builder_Undo_Restorer {

	/**
	 * Takes a chat turn of "Edit with AI" back: called with the id of the turn and true (the undo list asked).
	 *
	 * @var callable|null
	 */
	private static $turn_undo = null;

	/**
	 * Say who takes a turn of "Edit with AI" back. A turn keeps what it replaced in its own list, which belongs to
	 * the editing side of the plugin; that side names itself here when the plugin starts, so this class does not
	 * have to know it.
	 *
	 * @param callable $undo Called with the id of the turn and true; answers an array, or a WP_Error.
	 */
	public static function undo_turns_with( callable $undo ): void {
		self::$turn_undo = $undo;
	}

	/**
	 * Put everything of one record back, in the order the changes depend on each other.
	 *
	 * @param array $undo The record of the entry.
	 * @return WP_Error|null An error when the turn or the styles could not go back; nothing after them is touched.
	 */
	public static function restore( array $undo ) {
		// A chat turn of "Edit with AI" keeps what it replaced in its own list.
		if ( isset( $undo['turn'] ) && is_string( $undo['turn'] ) ) {
			$turn = null === self::$turn_undo
				? new WP_Error( 'wpbun_step_failed', 'Nothing on this site takes a turn of Edit with AI back, so nothing was changed.' )
				: call_user_func( self::$turn_undo, $undo['turn'], true );
			if ( is_wp_error( $turn ) ) {
				return $turn;
			}
		}
		if ( isset( $undo['styles'] ) && is_string( $undo['styles'] ) ) {
			$restored = WPBun_AI_Builder_Global_Styles::restore( $undo['styles'] );
			if ( is_wp_error( $restored ) ) {
				return $restored;
			}
		}
		self::posts( $undo );
		self::brand( $undo );
		self::site( $undo );
		if ( isset( $undo['theme'] ) && is_string( $undo['theme'] ) && current_user_can( 'switch_themes' ) && wp_get_theme( $undo['theme'] )->exists() ) {
			switch_theme( $undo['theme'] );
		}

		return null;
	}

	/**
	 * The header and footer, the page or menu, and the pages publish_site put live or took offline.
	 *
	 * @param array $undo The record of the entry.
	 */
	private static function posts( array $undo ): void {
		foreach ( (array) ( $undo['parts'] ?? array() ) as $name => $part ) {
			if ( is_array( $part ) && ! empty( $part['changed'] ) ) {
				self::restore_post( $part );
				// The fingerprint goes back with the content.
				WPBun_AI_Builder_Site_Parts::restored( (string) $name, $part );
			}
		}
		if ( isset( $undo['page'] ) ) {
			self::restore_post( $undo );
		}
		foreach ( (array) ( $undo['published'] ?? array() ) as $page_id ) {
			// A page publish_site put live goes back to a draft. One that was moved to the bin since is left there.
			WPBun_AI_Builder_Site_Unpublisher::to_draft( (int) $page_id );
		}
		foreach ( (array) ( $undo['unpublished'] ?? array() ) as $page_id ) {
			// A page publish_site took offline goes live again, unless it was changed to something else since.
			if ( 'draft' === get_post_status( (int) $page_id ) && current_user_can( 'publish_post', (int) $page_id ) ) {
				wp_publish_post( (int) $page_id );
			}
		}
	}

	/**
	 * The design, the colours, the look, the logo and the site icon.
	 *
	 * @param array $undo The record of the entry.
	 */
	private static function brand( array $undo ): void {
		if ( array_key_exists( 'design', $undo ) ) {
			update_option( WPBun_AI_Builder_Options::DESIGN, (string) $undo['design'], true );
		}
		if ( array_key_exists( 'brand', $undo ) ) {
			null === $undo['brand'] ? delete_option( WPBun_AI_Builder_Options::BRAND ) : update_option( WPBun_AI_Builder_Options::BRAND, $undo['brand'], true );
		}
		// Round 9: the look that was in use before (set_look, or set_brand colours over a look).
		if ( array_key_exists( 'look', $undo ) ) {
			is_array( $undo['look'] ) ? update_option( WPBun_AI_Builder_Options::LOOK, $undo['look'], true ) : delete_option( WPBun_AI_Builder_Options::LOOK );
		}
		if ( array_key_exists( 'logo', $undo ) ) {
			0 === (int) $undo['logo'] ? delete_option( 'site_logo' ) : update_option( 'site_logo', (int) $undo['logo'] );
		}
		if ( array_key_exists( 'site_icon', $undo ) ) {
			0 === (int) $undo['site_icon'] ? delete_option( 'site_icon' ) : update_option( 'site_icon', (int) $undo['site_icon'] );
		}
	}

	/**
	 * The name, tagline and facts, the privacy page, WordPress's sample content and the front page.
	 *
	 * @param array $undo The record of the entry.
	 */
	private static function site( array $undo ): void {
		$facts_back = false;
		foreach ( (array) ( $undo['options'] ?? array() ) as $option => $value ) {
			if ( in_array( $option, array( 'blogname', 'blogdescription', WPBun_AI_Builder_Options::SITE, WPBun_AI_Builder_Options::PART_OPTIONS ), true ) ) {
				update_option( $option, $value );
				$facts_back = true;
			}
		}
		if ( $facts_back ) {
			// The header and footer show the name and facts that are back (audit 1).
			WPBun_AI_Builder_Site_Parts::refresh_parts();
		}
		if ( array_key_exists( 'privacy_page', $undo ) ) {
			update_option( 'wp_page_for_privacy_policy', (int) $undo['privacy_page'] );
		}
		if ( is_array( $undo['trashed'] ?? null ) ) {
			WPBun_AI_Builder_Sample_Content::restore( $undo['trashed'] );
		}
		if ( isset( $undo['front']['show_on_front'] ) ) {
			update_option( 'show_on_front', 'page' === $undo['front']['show_on_front'] ? 'page' : 'posts' );
			update_option( 'page_on_front', (int) ( $undo['front']['page_on_front'] ?? 0 ) );
		}
	}

	/**
	 * Put a post back: to the bin when this plugin created it, to its earlier content otherwise.
	 *
	 * @param array $undo `page` or `id`, and `created` or `content`, `title`, `status`, `hash`.
	 */
	private static function restore_post( array $undo ): void {
		$id = (int) ( $undo['page'] ?? $undo['id'] ?? 0 );
		if ( $id < 1 || ! get_post( $id ) ) {
			return;
		}
		if ( ! empty( $undo['created'] ) ) {
			wp_trash_post( $id );

			return;
		}
		$post = array(
			'ID'           => $id,
			'post_content' => (string) ( $undo['content'] ?? $undo['previous'] ?? '' ),
		);
		if ( isset( $undo['title'], $undo['status'] ) ) {
			$post['post_title']  = (string) $undo['title'];
			$post['post_status'] = (string) $undo['status'];
		}
		if ( isset( $undo['date'], $undo['date_gmt'] ) && '' !== (string) $undo['date'] ) {
			// A menu's date says which one the header shows (WPBun_AI_Builder_Menu_Places).
			$post['post_date']     = (string) $undo['date'];
			$post['post_date_gmt'] = (string) $undo['date_gmt'];
			$post['edit_date']     = true;
		}
		wp_update_post( wp_slash( $post ) );
		if ( isset( $undo['follow'] ) && is_string( $undo['follow'] ) ) {
			// A menu put back follows the pages again only if it did before (WPBun_AI_Builder_Menu).
			'' === $undo['follow'] ? delete_post_meta( $id, WPBun_AI_Builder_Menu::META ) : update_post_meta( $id, WPBun_AI_Builder_Menu::META, $undo['follow'] );
		}
		if ( ! empty( $undo['adopted'] ) ) {
			self::give_back( $id, (string) ( $undo['template'] ?? '' ) );
		}
		// The fingerprint goes back with the content. Without it, a page nobody touched would count as edited by
		// hand after an undo, and the next build would refuse to write to it.
		delete_post_meta( $id, WPBun_AI_Builder_Options::META_SENT );
		if ( isset( $undo['hash'] ) && is_string( $undo['hash'] ) ) {
			if ( '' === $undo['hash'] ) {
				delete_post_meta( $id, WPBun_AI_Builder_Options::META_HASH );
			} else {
				update_post_meta( $id, WPBun_AI_Builder_Options::META_HASH, $undo['hash'] );
			}
		}
	}

	/**
	 * WordPress's own privacy page the build had written into (audit 1): no longer the builder's page, its template
	 * as it was, and marked so a next build may write into it again.
	 *
	 * @param int    $id       The page.
	 * @param string $template Its page template before the build; empty for none.
	 */
	private static function give_back( int $id, string $template ): void {
		delete_post_meta( $id, WPBun_AI_Builder_Options::META_PAGE );
		delete_post_meta( $id, WPBun_AI_Builder_Options::META_PLACEHOLDER );
		if ( '' === $template ) {
			delete_post_meta( $id, '_wp_page_template' );
		} else {
			update_post_meta( $id, '_wp_page_template', $template );
		}
		update_post_meta( $id, WPBun_AI_Builder_Sample_Content::META_PRIVACY, '1' );
	}
}
