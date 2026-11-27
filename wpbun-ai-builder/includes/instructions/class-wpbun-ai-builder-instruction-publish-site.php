<?php
/**
 * publish_site: put the built site live. The draft pages the builder made are published and the home page becomes
 * the site's front page. Nothing is rebuilt, so edits made by hand stay. A dry run answers the same lists and
 * changes nothing, which is how a screen asks first.
 *
 * Left as they are, and listed under `skipped` with the reason: a placeholder page nobody wrote yet (`placeholder`),
 * a page the owner set to pending, private or scheduled (that status), a page this account may not publish
 * (`forbidden`). `missing` lists pages that were asked for and are not on the site.
 *
 * With status draft the site is taken offline again (WPBun_AI_Builder_Site_Unpublisher).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The instruction publish_site.
 */
final class WPBun_AI_Builder_Instruction_Publish_Site implements WPBun_AI_Builder_Instruction {

	/**
	 * Whether a page is a placeholder nobody has written yet: built from placeholder patterns and not edited since.
	 *
	 * @param WP_Post $page The page.
	 */
	public static function is_unwritten_placeholder( WP_Post $page ): bool {
		return '' !== (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_PLACEHOLDER, true )
			&& md5( $page->post_content ) === (string) get_post_meta( $page->ID, WPBun_AI_Builder_Options::META_HASH, true );
	}

	/**
	 * The row of an answer for a page.
	 *
	 * @param WP_Post $page The page.
	 * @param string  $slug Its address.
	 */
	public static function describe( WP_Post $page, string $slug ): array {
		return array(
			'page'  => (int) $page->ID,
			'slug'  => $slug,
			'title' => (string) $page->post_title,
		);
	}

	/**
	 * Carry the instruction out.
	 *
	 * @param array $in  The instruction.
	 * @param bool  $dry True to check only.
	 * @return array|WP_Error
	 */
	public function run( array $in, bool $dry ) {
		$design = WPBun_AI_Builder_Plugin::active_design();
		$built  = $this->built();
		if ( array() === $built ) {
			return new WP_Error( 'wpbun_nothing_built', __( 'There are no pages from the AI builder on this site yet. Build the website first, then publish it.', 'wpbun-ai-builder' ) );
		}
		$meant = $this->meant( $built, $in['pages'] );
		if ( 'draft' === $in['status'] ) {
			return ( new WPBun_AI_Builder_Site_Unpublisher() )->run( $meant['wanted'], $meant['missing'], $dry );
		}

		$lists = $this->sort( $meant['wanted'] );
		$front = $this->front( $in['front_page'], $design, $built, $lists['published'] );
		$out   = array(
			'changed' => false,
			'status'  => 'publish',
		) + $lists + array(
			'missing'    => $meant['missing'],
			'front_page' => $front,
			'home'       => (string) home_url( '/' ),
			// Addresses such as /about/ only open with "pretty" permalinks. With plain ones the menu's links fail.
			'plain_permalinks' => '' === (string) get_option( 'permalink_structure', '' ),
		);

		return $dry ? $out : $this->go_live( $out, $design );
	}

	/**
	 * The pages the builder made, by address, in the order a person reads the site: the questions a screen asks
	 * list Home first and legal pages last (audit 1).
	 *
	 * @return WP_Post[]
	 */
	private function built(): array {
		$found = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => 200,
				'meta_key'    => WPBun_AI_Builder_Options::META_PAGE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup per request.
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		$rows  = array();
		foreach ( $found as $page ) {
			$rows[] = array(
				'id'    => (int) $page->ID,
				'title' => (string) $page->post_title,
				'slug'  => (string) get_page_uri( $page ),
				'page'  => $page,
			);
		}
		$built = array();
		foreach ( WPBun_AI_Builder_Admin_Plan::in_site_order( $rows, 'slug' ) as $row ) {
			$built[ $row['slug'] ] = $row['page'];
		}

		return $built;
	}

	/**
	 * The pages the instruction means, parents first, so a child never goes live before the page above it.
	 *
	 * Without `pages`, every built page is meant and nothing can be missing: what a site should have is its own
	 * build's plan (WPBun's, or the wp-admin flow's), not the design's sample pages. A caller that wants to hear
	 * about a page that was not built names its pages.
	 *
	 * @param WP_Post[]     $built The built pages, by address.
	 * @param string[]|null $pages The addresses asked for; null for every built page.
	 * @return array `wanted` (pages by address) and `missing` (addresses that are not there).
	 */
	private function meant( array $built, $pages ): array {
		$missing = array();
		$wanted  = $built;
		if ( is_array( $pages ) ) {
			$wanted = array();
			foreach ( $pages as $slug ) {
				if ( isset( $built[ $slug ] ) ) {
					$wanted[ $slug ] = $built[ $slug ];
				} else {
					$missing[] = $slug;
				}
			}
		}
		uksort(
			$wanted,
			static function ( string $a, string $b ): int {
				return substr_count( $a, '/' ) - substr_count( $b, '/' );
			}
		);

		return array(
			'wanted'  => $wanted,
			'missing' => $missing,
		);
	}

	/**
	 * Sort the pages meant into those to publish, those live already and those left as they are.
	 *
	 * @param WP_Post[] $wanted The pages meant, by address.
	 * @return array `published`, `already`, `skipped`: lists of rows.
	 */
	private function sort( array $wanted ): array {
		$lists = array(
			'published' => array(),
			'already'   => array(),
			'skipped'   => array(),
		);
		foreach ( $wanted as $slug => $page ) {
			$row = self::describe( $page, $slug );
			if ( 'publish' === $page->post_status ) {
				$lists['already'][] = $row;
			} elseif ( 'draft' !== $page->post_status ) {
				$lists['skipped'][] = $row + array( 'reason' => (string) $page->post_status );
			} elseif ( self::is_unwritten_placeholder( $page ) ) {
				$lists['skipped'][] = $row + array( 'reason' => 'placeholder' );
			} elseif ( ! current_user_can( 'publish_post', $page->ID ) ) {
				$lists['skipped'][] = $row + array( 'reason' => 'forbidden' );
			} else {
				$lists['published'][] = $row;
			}
		}

		return $lists;
	}

	/**
	 * The front page: the one named, or the home page of the design's plan, and whether it will change.
	 *
	 * @param string|false|null            $slug    The address named; false leaves the setting alone; null asks the design.
	 * @param WPBun_AI_Builder_Design|null $design  The design in use.
	 * @param WP_Post[]                    $built   The built pages, by address.
	 * @param array[]                      $publish The rows of the pages that go live now.
	 * @return array `page`, `slug`, `changed`, `reason`.
	 */
	private function front( $slug, $design, array $built, array $publish ): array {
		if ( null === $slug && null !== $design ) {
			foreach ( $design->plan() as $planned ) {
				if ( ! empty( $planned['front_page'] ) ) {
					$slug = $planned['slug'];
					break;
				}
			}
		}
		$front = array(
			'page'    => 0,
			'slug'    => is_string( $slug ) ? $slug : '',
			'changed' => false,
			'reason'  => '',
		);
		$page  = is_string( $slug ) && isset( $built[ $slug ] ) ? $built[ $slug ] : null;
		if ( false === $slug ) {
			$front['reason'] = 'not_asked';
		} elseif ( null === $page ) {
			$front['reason'] = 'missing';
		} else {
			$front['page'] = (int) $page->ID;
			$live_after    = 'publish' === $page->post_status || in_array( $page->ID, array_column( $publish, 'page' ), true );
			$is_front      = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === (int) $page->ID;
			if ( $is_front ) {
				$front['reason'] = 'already';
			} elseif ( ! $live_after ) {
				$front['reason'] = 'not_published';
			} elseif ( ! current_user_can( 'manage_options' ) ) {
				$front['reason'] = 'forbidden';
			} else {
				$front['changed'] = true;
			}
		}

		return $front;
	}

	/**
	 * Publish the pages, set the front page and write the footer again.
	 *
	 * @param array                        $out    The answer of the dry run.
	 * @param WPBun_AI_Builder_Design|null $design The design in use.
	 * @return array The answer, with `undo`.
	 */
	private function go_live( array $out, $design ): array {
		$undo = array( 'published' => array() );
		foreach ( $out['published'] as $index => $row ) {
			// wp_publish_post changes the status only: the content, and so the page's fingerprint, stays as it is.
			wp_publish_post( $row['page'] );
			if ( 'publish' !== get_post_status( $row['page'] ) ) {
				unset( $out['published'][ $index ] );
				$out['skipped'][] = $row + array( 'reason' => 'failed' );
				continue;
			}
			$undo['published'][] = $row['page'];
			$out['changed']      = true;
		}
		$out['published'] = array_values( $out['published'] );

		$front = $out['front_page'];
		if ( $front['changed'] && 'publish' === get_post_status( $front['page'] ) ) {
			$undo['front'] = array(
				'show_on_front' => get_option( 'show_on_front' ),
				'page_on_front' => get_option( 'page_on_front' ),
			);
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front['page'] );
			$out['changed'] = true;
		} else {
			$out['front_page']['changed'] = false;
		}

		// The footer links to pages that are live now (a privacy policy that was written and published).
		if ( $out['changed'] && null !== $design && WPBun_AI_Builder_Plugin::theme_ready() && current_user_can( 'edit_theme_options' ) ) {
			$undo += WPBun_AI_Builder_Site_Parts::footer_undo( $design );
		}
		$out['undo'] = $undo;

		return $out;
	}
}
