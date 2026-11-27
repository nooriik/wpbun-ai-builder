<?php
/**
 * The SEO check of the whole site: every page with its score, sorted so the one where a fix gains most comes first,
 * and what is wrong between pages (the same title, the same description, nearly the same words, no link in).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The summary of the site.
 */
final class WPBun_AI_Builder_Seo_Check_Site {

	/**
	 * The whole site.
	 *
	 * @return array `pages`, `totals`, `duplicates` (titles, descriptions, content), `orphans`, `redirects`,
	 *               `discouraged`, `other_plugin`.
	 */
	public static function site(): array {
		$index  = WPBun_AI_Builder_Seo_Check_Index::index();
		$rows   = array();
		$titles = array();
		$descs  = array();
		$orphan = array();
		foreach ( $index['pages'] as $id => $page ) {
			$post = $page['post'];
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$check  = WPBun_AI_Builder_Seo_Check::page( $post );
			$name   = wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES );
			$rows[] = self::row( $id, $page, $check, $name );
			if ( 'publish' === $post->post_status ) {
				$titles[ WPBun_AI_Builder_Seo_Text::fold( $page['resolved']['title'] ) ][]       = $name;
				$descs[ WPBun_AI_Builder_Seo_Text::fold( $page['resolved']['description'] ) ][] = $name;
			}
			foreach ( $check['items'] as $item ) {
				if ( 'links_in' === $item['id'] && 'problem' === $item['status'] && 'publish' === $post->post_status ) {
					$orphan[] = $name;
				}
			}
		}
		// Most to gain first: a live page before a draft, then by the weight it does not earn.
		usort(
			$rows,
			static function ( array $a, array $b ): int {
				$live = ( 'publish' === $b['status'] ? 1 : 0 ) <=> ( 'publish' === $a['status'] ? 1 : 0 );

				return 0 !== $live ? $live : ( $b['lost'] <=> $a['lost'] );
			}
		);
		$near = self::near( $index['pages'] );

		return array(
			'pages'        => $rows,
			'totals'       => self::totals( $rows ),
			'duplicates'   => array(
				'titles'       => self::shared( $titles ),
				'descriptions' => self::shared( $descs ),
				'content'      => $near,
			),
			'orphans'      => array_values( array_unique( $orphan ) ),
			'redirects'    => count( WPBun_AI_Builder_Seo_Redirects::redirects() ),
			'discouraged'  => '0' === (string) get_option( 'blog_public', '1' ),
			'other_plugin' => WPBun_AI_Builder_Seo::other_plugin(),
		);
	}

	/**
	 * One page in the list.
	 *
	 * @param int    $id    The post.
	 * @param array  $page  What the index keeps of it.
	 * @param array  $check Its check.
	 * @param string $name  Its name.
	 * @return array
	 */
	private static function row( int $id, array $page, array $check, string $name ): array {
		$post  = $page['post'];
		$first = self::first_of( $check['items'], 'problem' );
		if ( '' === $first ) {
			$first = self::first_of( $check['items'], 'improve' );
		}

		return array(
			'id'       => $id,
			'title'    => '' === $name ? __( '(no title)', 'wpbun-ai-builder' ) : $name,
			'type'     => (string) $post->post_type,
			'status'   => (string) $post->post_status,
			'path'     => '/' . ( '' === $page['path'] ? '' : $page['path'] . '/' ),
			'score'    => $check['score'],
			'problems' => $check['counts']['problem'],
			'improve'  => $check['counts']['improve'],
			'lost'     => $check['lost'],
			'first'    => $first,
			'noindex'  => $page['resolved']['noindex'],
			'edit'     => WPBun_AI_Builder_Edit_Screen::url( $id ),
		);
	}

	/**
	 * The sentence of the first item with a status, or ''.
	 *
	 * @param array[] $items  The items of a check.
	 * @param string  $status problem or improve.
	 */
	private static function first_of( array $items, string $status ) {
		foreach ( $items as $item ) {
			if ( $status === $item['status'] ) {
				return $item['message'];
			}
		}

		return '';
	}

	/**
	 * The groups of pages that share a title or a description.
	 *
	 * @param array $map The folded title or description => the names of the live pages that have it.
	 * @return array[] The groups of two or more.
	 */
	private static function shared( array $map ): array {
		$out = array();
		foreach ( $map as $key => $names ) {
			if ( '' !== $key && count( $names ) > 1 ) {
				$out[] = array_values( $names );
			}
		}

		return $out;
	}

	/**
	 * The pairs of live pages that say nearly the same.
	 *
	 * @param array[] $pages The pages of the index, by id.
	 * @return array[] Each: `pages` (two titles), `percent`.
	 */
	private static function near( array $pages ): array {
		$near  = array();
		$ids   = array_keys( $pages );
		$count = count( $ids );
		for ( $i = 0; $i < $count; $i++ ) {
			for ( $j = $i + 1; $j < $count; $j++ ) {
				$a = $pages[ $ids[ $i ] ];
				$b = $pages[ $ids[ $j ] ];
				if ( 'publish' !== $a['post']->post_status || 'publish' !== $b['post']->post_status ) {
					continue;
				}
				$s = WPBun_AI_Builder_Seo_Text::similarity( $a['shingles'], $b['shingles'] );
				if ( $s >= WPBun_AI_Builder_Seo_Check_Items::NEAR ) {
					$near[] = array(
						'pages'   => array( (string) $a['post']->post_title, (string) $b['post']->post_title ),
						'percent' => (int) round( 100 * $s ),
					);
				}
			}
		}

		return $near;
	}

	/**
	 * The sums over the list.
	 *
	 * @param array[] $rows The pages.
	 * @return array `pages`, `with_problems`, `score` (the average).
	 */
	private static function totals( array $rows ): array {
		$with  = 0;
		$total = 0;
		foreach ( $rows as $row ) {
			$with  += $row['problems'] > 0 ? 1 : 0;
			$total += $row['score'];
		}

		return array(
			'pages'         => count( $rows ),
			'with_problems' => $with,
			'score'         => count( $rows ) > 0 ? (int) round( $total / count( $rows ) ) : 0,
		);
	}
}
