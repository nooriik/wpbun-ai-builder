<?php
/**
 * set_term_seo, set_seo_bulk, set_alt_texts and suggest_links (rows in WPBun_AI_Builder_Mcp_Defs_Seo_More).
 *
 * set_seo_bulk is one turn of protocol 2 with a set_seo per page, so the rules, the dry run and the one version are
 * the tested ones. The term's SEO and the alt texts are changes of their own (WPBun_AI_Builder_Mcp_Addon_Run): the
 * things they touch are read before and after and recorded as one version.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * More SEO tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Seo_More {

	/**
	 * Set a category's or tag's SEO.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_term_seo( array $in ) {
		$term = WPBun_AI_Builder_Seo_Terms::find( (string) $in['taxonomy'], $in['term'] );
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not change categories and tags.' );
		}
		$send = array_intersect_key( $in, array_flip( array( 'title', 'description' ) ) );
		if ( isset( $in['noindex'] ) ) {
			$send['noindex'] = array( 'keep_out' => true, 'list' => false, 'default' => '' )[ (string) $in['noindex'] ] ?? '';
		}
		$fields = WPBun_AI_Builder_Seo_Terms::clean( $send );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		$id = (int) $term->term_id;

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array( 'term-seo:' . $id ),
			'SEO of ' . $term->name,
			static function () use ( $id, $fields, $term ): array {
				$now     = WPBun_AI_Builder_Seo_Terms::fields( $id );
				$changed = array_keys( array_filter( $fields, static fn( $value, $field ) => $now[ $field ] !== $value, ARRAY_FILTER_USE_BOTH ) );
				WPBun_AI_Builder_Seo_Terms::save( $id, $fields );

				return array(
					/* translators: 1: name of a category or tag, 2: fields. */
					'changes' => array() === $changed ? array() : array( sprintf( 'SEO of "%1$s": %2$s', $term->name, implode( ', ', $changed ) ) ),
					'term'    => array( 'id' => $id, 'taxonomy' => $term->taxonomy, 'name' => $term->name ) + WPBun_AI_Builder_Seo_Terms::fields( $id ),
				);
			},
			true === ( $in['dry_run'] ?? false )
		);
	}

	/**
	 * Set the SEO of many pages as one change, with the diff.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_seo_bulk( array $in ) {
		$list = array();
		$diff = array();
		$seen = array();
		foreach ( (array) $in['pages'] as $n => $row ) {
			$post = self::post( (string) $row['page'] );
			if ( null === $post ) {
				return new WP_Error( 'wpbun_page_not_found', 'pages[' . ( $n + 1 ) . ']: there is no page or post "' . substr( (string) $row['page'], 0, 80 ) . '". Nothing was changed.' );
			}
			if ( isset( $seen[ $post->ID ] ) ) {
				return new WP_Error( 'wpbun_twice', 'pages[' . ( $n + 1 ) . ']: "' . $post->post_title . '" is named twice. Send each page once. Nothing was changed.' );
			}
			$seen[ $post->ID ] = true;
			$fields            = array_intersect_key( (array) $row, array_flip( array( 'title', 'description', 'focus', 'noindex' ) ) );
			if ( array() === $fields ) {
				continue;
			}
			$now = WPBun_AI_Builder_Seo_Fields::fields( (int) $post->ID );
			foreach ( $fields as $field => $value ) {
				if ( $now[ $field ] !== $value ) {
					$diff[] = array(
						'page'   => (int) $post->ID,
						'title'  => (string) $post->post_title,
						'field'  => $field,
						'now'    => $now[ $field ],
						'new'    => $value,
					);
				}
			}
			$list[] = array(
				'do'     => 'set_seo',
				'post'   => (int) $post->ID,
				'fields' => $fields,
			);
		}
		if ( array() === $list ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Give each page at least one of title, description, focus, noindex.' );
		}
		$answer = WPBun_AI_Builder_Mcp_Run::turn( $list, $in, 'SEO of ' . count( $list ) . ' pages' );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		return WPBun_AI_Builder_Mcp_Run::written( $answer, array( 'diff' => $diff ) );
	}

	/**
	 * A page or post by its number or its path.
	 *
	 * @param string $page "42" or "services/roofing".
	 */
	private static function post( string $page ) {
		$target = WPBun_AI_Builder_Mcp_Run::target( $page );
		$post   = isset( $target['post'] ) ? get_post( $target['post'] ) : get_page_by_path( $target['page'], OBJECT, 'page' );
		if ( ! $post instanceof WP_Post && isset( $target['page'] ) && '' === $target['page'] ) {
			$post = get_post( (int) get_option( 'page_on_front', 0 ) );
		}

		return $post instanceof WP_Post && in_array( $post->post_type, WPBun_AI_Builder_Seo_Fields::post_types(), true ) ? $post : null;
	}

	/**
	 * Set the alt texts of many pictures.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_alt_texts( array $in ) {
		$alts = WPBun_AI_Builder_Seo_Alt::clean( $in['images'] ?? null );
		if ( is_wp_error( $alts ) ) {
			return $alts;
		}
		$replace = true === ( $in['replace'] ?? false );
		$things  = array();
		foreach ( array_keys( $alts ) as $id ) {
			$things[] = 'alt:' . $id;
		}
		foreach ( WPBun_AI_Builder_Seo_Alt::pages_with( array_keys( $alts ) ) as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not change "' . $post->post_title . '", which shows one of these pictures.' );
			}
			$things[] = 'post:' . $post->ID;
		}

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			$things,
			'alt texts',
			static function () use ( $alts, $replace ): array {
				$done = WPBun_AI_Builder_Seo_Alt::write( $alts, $replace );

				return array(
					'changes' => $done['changes'],
					'pages'   => $done['pages'],
				);
			},
			true === ( $in['dry_run'] ?? false )
		);
	}

	/**
	 * Internal links of a page, or the pages nothing links to.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function suggest_links( array $in ) {
		WPBun_AI_Builder_Mcp_Run::touched( 'links' );
		if ( ! isset( $in['page'] ) ) {
			return array(
				'orphans' => WPBun_AI_Builder_Seo_Links::orphans(),
				'use'     => 'Each of these live pages has no link from another page\'s words. suggest_links with a page that is about the same thing shows where a link would fit.',
				'note'    => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
			);
		}
		$post = self::post( (string) $in['page'] );
		if ( null === $post ) {
			return new WP_Error( 'wpbun_page_not_found', 'There is no page or post "' . substr( (string) $in['page'], 0, 80 ) . '".' );
		}

		return array(
			'page' => (int) $post->ID,
			'use'  => 'suggest: pages this page names but does not link to; the phrase is where a link could go. linked_from: the pages whose words link here.',
			'note' => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		) + WPBun_AI_Builder_Seo_Links::for_page( $post );
	}
}
