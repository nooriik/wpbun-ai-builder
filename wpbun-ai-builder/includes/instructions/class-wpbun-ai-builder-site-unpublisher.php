<?php
/**
 * publish_site with status draft: take the built site offline again. The live pages the builder made go back to
 * drafts, and when one of them is the front page the site shows its latest posts there again, as a new WordPress
 * does. Nothing is deleted.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Takes the built site offline.
 */
final class WPBun_AI_Builder_Site_Unpublisher {

	/**
	 * Turn a live page back into a draft. Only the status changes, so a page nobody edited stays "not edited"
	 * (WordPress may store the content a little differently on a site that filters HTML).
	 *
	 * @param int $page_id The page.
	 * @return bool Whether it is a draft now.
	 */
	public static function to_draft( int $page_id ): bool {
		if ( 'publish' !== get_post_status( $page_id ) ) {
			return false;
		}
		$hash = (string) get_post_meta( $page_id, WPBun_AI_Builder_Options::META_HASH, true );
		$same = md5( (string) get_post_field( 'post_content', $page_id, 'raw' ) ) === $hash;
		wp_update_post(
			array(
				'ID'          => $page_id,
				'post_status' => 'draft',
			)
		);
		if ( $same ) {
			update_post_meta( $page_id, WPBun_AI_Builder_Options::META_HASH, md5( (string) get_post_field( 'post_content', $page_id, 'raw' ) ) );
		}

		return 'draft' === get_post_status( $page_id );
	}

	/**
	 * Take the pages offline.
	 *
	 * @param WP_Post[] $wanted  The pages meant, by address.
	 * @param string[]  $missing Addresses that were asked for and are not there.
	 * @param bool      $dry     True to check only.
	 * @return array
	 */
	public function run( array $wanted, array $missing, bool $dry ): array {
		$lists = $this->sort( $wanted );
		$out   = array(
			'changed' => false,
			'status'  => 'draft',
		) + $lists + array(
			'missing'          => $missing,
			'front_page'       => $this->front( $lists['unpublished'] ),
			'home'             => (string) home_url( '/' ),
			'plain_permalinks' => '' === (string) get_option( 'permalink_structure', '' ),
		);
		if ( $dry ) {
			return $out;
		}

		$undo = array( 'unpublished' => array() );
		foreach ( $out['unpublished'] as $row ) {
			if ( self::to_draft( $row['page'] ) ) {
				$undo['unpublished'][] = $row['page'];
				$out['changed']        = true;
			}
		}
		if ( $out['front_page']['changed'] ) {
			$undo['front'] = array(
				'show_on_front' => get_option( 'show_on_front' ),
				'page_on_front' => get_option( 'page_on_front' ),
			);
			update_option( 'show_on_front', 'posts' );
			update_option( 'page_on_front', 0 );
			$out['changed'] = true;
		}
		$design = WPBun_AI_Builder_Plugin::active_design();
		if ( $out['changed'] && null !== $design && WPBun_AI_Builder_Plugin::theme_ready() && current_user_can( 'edit_theme_options' ) ) {
			$undo += WPBun_AI_Builder_Site_Parts::footer_undo( $design );
		}
		$out['undo'] = $undo;

		return $out;
	}

	/**
	 * Sort the pages meant into those to take offline, those that are not live and those this account may not
	 * change.
	 *
	 * @param WP_Post[] $wanted The pages meant, by address.
	 * @return array `unpublished`, `already`, `skipped`: lists of rows.
	 */
	private function sort( array $wanted ): array {
		$lists = array(
			'unpublished' => array(),
			'already'     => array(),
			'skipped'     => array(),
		);
		foreach ( $wanted as $slug => $page ) {
			$row = WPBun_AI_Builder_Instruction_Publish_Site::describe( $page, $slug );
			if ( 'publish' !== $page->post_status ) {
				$lists['already'][] = $row;
			} elseif ( ! current_user_can( 'publish_post', $page->ID ) ) {
				$lists['skipped'][] = $row + array( 'reason' => 'forbidden' );
			} else {
				$lists['unpublished'][] = $row;
			}
		}

		return $lists;
	}

	/**
	 * The front page, when it is one of the pages that go offline: the site then shows its latest posts there.
	 *
	 * @param array[] $rows The rows of the pages that go offline.
	 * @return array `page`, `slug`, `changed`, `reason`.
	 */
	private function front( array $rows ): array {
		$front_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$is_front = $front_id > 0 && in_array( $front_id, array_column( $rows, 'page' ), true );

		return array(
			'page'    => $is_front ? $front_id : 0,
			'slug'    => '',
			'changed' => $is_front && current_user_can( 'manage_options' ),
			'reason'  => $is_front ? ( current_user_can( 'manage_options' ) ? '' : 'forbidden' ) : 'not_front',
		);
	}
}
