<?php
/**
 * create_pillar_page of protocol 2: a page that introduces a topic, lists its own parts in a table of contents,
 * and lists what belongs to the topic by itself: its child pages, or the posts or entries of one category or tag.
 * Child pages can be made in the same step; each links back to the pillar page and to the others.
 *
 * Everything is checked first (WPBun_AI_Builder_Protocol2_Dynamic_Pillar_Plan). The pages are made by create_page
 * of protocol 1, one request each, so each has its own entry in the undo list; when a later page or the list
 * fails, the pages made so far are taken back before the instruction fails.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Makes a pillar page.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Pillar {

	/**
	 * Make a pillar page, with its child pages and its list.
	 *
	 * @param array  $in  The instruction.
	 * @param string $id  The request's id.
	 * @param bool   $dry True to check only.
	 * @return array|WP_Error
	 */
	public static function create( array $in, string $id, bool $dry ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'wpbun_forbidden', __( 'Your WordPress account is not allowed to make pages.', 'wpbun-ai-builder' ) );
		}
		$plan = WPBun_AI_Builder_Protocol2_Dynamic_Pillar_Plan::check( $in );
		if ( is_wp_error( $plan ) ) {
			return $plan;
		}
		$made = self::page( $plan, $plan['slug'], $plan['title'], WPBun_AI_Builder_Protocol2_Dynamic_Pillar_Plan::hub_sections( $plan, $in ), $id, $dry );
		if ( is_wp_error( $made ) || $dry ) {
			return is_wp_error( $made ) ? $made : array(
				'changed'  => false,
				'children' => array_keys( $plan['pages'] ),
			);
		}
		$hub = (int) $made['page'];
		// Its summary is what the search results and a list of pages say about it, not the start of its markup.
		$summary = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['intro'] ?? '', 240 );
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $hub,
					'post_excerpt' => '' !== $summary ? $summary : wp_trim_words( $plan['parts'][0]['paragraphs'][0], 30 ),
				)
			)
		);
		$undo     = isset( $made['handler_undo'] ) ? array( (string) $made['handler_undo'] ) : array();
		$children = self::children( $plan, $hub, $id );
		$undo     = array_merge( $undo, $children['undo'] );
		$fail     = $children['fail'];

		// The list of what belongs to the topic, as the last section of the pillar page.
		$listing = $plan['listing'];
		if ( null === $fail && null !== $listing ) {
			$listed = WPBun_AI_Builder_Protocol2_Dynamic_Listings::add( $listing + array( 'post' => $hub ) + ( isset( $listing['type'] ) && 'page' === $listing['type'] ? array( 'parent' => $hub ) : array() ), $id, false );
			$fail   = is_wp_error( $listed ) ? $listed : null;
		}
		if ( null !== $fail ) {
			// Nothing of a half-made guide stays: the pages made so far are taken back before the request fails.
			WPBun_AI_Builder_Protocol2_Legacy_Bridge::take_back( $undo, $id );

			return $fail;
		}

		return self::answer( $plan, $hub, $children['built'], $undo, true === ( $in['menu'] ?? false ) );
	}

	/**
	 * Make one page of the guide through create_page.
	 *
	 * @param array  $plan     The plan.
	 * @param string $path     The page's address.
	 * @param string $title    Its title.
	 * @param array  $sections Its sections.
	 * @param string $id       The request's id.
	 * @param bool   $dry      True to check only.
	 * @return array|WP_Error What create_page answered.
	 */
	private static function page( array $plan, string $path, string $title, array $sections, string $id, bool $dry ) {
		return WPBun_AI_Builder_Protocol2_Request::step(
			array(
				'do'       => 'create_page',
				'slug'     => $path,
				'title'    => $title,
				'sections' => $sections,
				'status'   => $plan['status'],
			),
			$id,
			$dry
		);
	}

	/**
	 * Make the child pages, in the order they were sent: that is the order the pillar page lists them in.
	 *
	 * @param array  $plan The plan.
	 * @param int    $hub  The pillar page.
	 * @param string $id   The request's id.
	 * @return array `built` (page, path, title of each one made), `undo` (their entries in the undo list) and
	 *               `fail` (the error that stopped it, or null).
	 */
	private static function children( array $plan, int $hub, string $id ): array {
		$out   = array(
			'built' => array(),
			'undo'  => array(),
			'fail'  => null,
		);
		$order = 0;
		foreach ( $plan['pages'] as $slug => $child ) {
			++$order;
			$slug = (string) $slug;
			$made = self::page( $plan, $plan['slug'] . '/' . $slug, $child['title'], WPBun_AI_Builder_Protocol2_Dynamic_Pillar_Plan::child_sections( $plan, $slug, $child, $hub ), $id, false );
			if ( is_wp_error( $made ) ) {
				$out['fail'] = $made;
				break;
			}
			if ( isset( $made['handler_undo'] ) ) {
				$out['undo'][] = (string) $made['handler_undo'];
			}
			// Its summary is what a card of the pillar page's list says about it.
			wp_update_post(
				wp_slash(
					array(
						'ID'           => (int) $made['page'],
						'menu_order'   => $order,
						'post_excerpt' => '' !== $child['intro'] ? $child['intro'] : wp_trim_words( $child['parts'][0]['paragraphs'][0], 30 ),
					)
				)
			);
			$out['built'][] = array(
				'page'  => (int) $made['page'],
				'path'  => $plan['slug'] . '/' . $slug,
				'title' => $child['title'],
			);
		}

		return $out;
	}

	/**
	 * What the instruction answers once the guide is made, with the link in the menu when one was asked for.
	 *
	 * @param array    $plan  The plan.
	 * @param int      $hub   The pillar page.
	 * @param array    $built The child pages made.
	 * @param string[] $undo  The entries of the undo list so far.
	 * @param bool     $menu  True to link the pillar page from the menu (when it is published).
	 * @return array
	 */
	private static function answer( array $plan, int $hub, array $built, array $undo, bool $menu ): array {
		$title = $plan['title'];
		$out   = array(
			'changed'  => true,
			'page'     => $hub,
			'status'   => $plan['status'],
			'path'     => $plan['slug'],
			'view'     => (string) get_permalink( $hub ),
			'children' => $built,
			'change'   => array() === $built
				/* translators: %s: page title. */
				? sprintf( __( 'Pillar page made: %s', 'wpbun-ai-builder' ), $title )
				/* translators: 1: page title, 2: number of pages. */
				: sprintf( _n( 'Pillar page made: %1$s, with %2$d page under it', 'Pillar page made: %1$s, with %2$d pages under it', count( $built ), 'wpbun-ai-builder' ), $title, count( $built ) ),
		);
		if ( $menu && 'publish' === $plan['status'] ) {
			$link = WPBun_AI_Builder_Protocol2_Legacy_Bridge::menu_link( $title, '/' . $plan['slug'] . '/', 'menu-link-' );
			if ( '' !== $link ) {
				$undo[] = $link;
			}
		}
		// The request keeps one entry per instruction; the others ride along.
		if ( array() !== $undo ) {
			$out['handler_undo']  = array_shift( $undo );
			$out['handler_undos'] = $undo;
		}

		return $out;
	}
}
