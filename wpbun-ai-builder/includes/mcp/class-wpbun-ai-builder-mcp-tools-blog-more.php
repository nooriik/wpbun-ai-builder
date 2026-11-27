<?php
/**
 * list_terms, set_term, merge_terms, remove_term, list_comments, moderate_comment, reply_comment (rows in
 * WPBun_AI_Builder_Mcp_Defs_Blog_More). Each write is one version (WPBun_AI_Builder_Mcp_Addon_Run) of the terms
 * (`term:<id>`) or comments (`comment:<id>`) it touches; a term whose address changes or that is merged away has
 * its old list sent on to the new one (the redirects, `option:` of the SEO rules).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The blog's term and comment tools.
 */
final class WPBun_AI_Builder_Mcp_Tools_Blog_More {

	/**
	 * List categories or tags.
	 *
	 * @param array $in The arguments.
	 * @return array
	 */
	public static function list_terms( array $in ): array {
		$args = array( 'taxonomy' => (string) $in['taxonomy'], 'hide_empty' => false, 'number' => 200, 'orderby' => 'count', 'order' => 'DESC' );
		if ( isset( $in['search'] ) ) {
			$args['search'] = (string) $in['search'];
		}
		$rows  = array();
		$terms = get_terms( $args );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$rows[] = WPBun_AI_Builder_Blog_Terms::row( $term );
		}
		WPBun_AI_Builder_Mcp_Run::touched( 'category' === $in['taxonomy'] ? 'categories' : 'tags' );

		return array(
			'terms'   => $rows,
			'default' => 'category' === $in['taxonomy'] ? (int) get_option( 'default_category', 0 ) : null,
			'note'    => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Make or change a category or tag.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function set_term( array $in ) {
		$taxonomy = (string) $in['taxonomy'];
		$term     = isset( $in['term'] ) ? WPBun_AI_Builder_Seo_Terms::find( $taxonomy, (string) $in['term'] ) : null;
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not change categories and tags.' );
		}
		$fields = array_intersect_key( $in, array_flip( array( 'name', 'slug', 'description', 'parent' ) ) );
		if ( null === $term && ! isset( $fields['name'] ) ) {
			return new WP_Error( 'wpbun_bad_term', 'A new ' . ( 'category' === $taxonomy ? 'category' : 'tag' ) . ' needs a name (or send term to change one).' );
		}
		if ( array() === $fields ) {
			return new WP_Error( 'wpbun_nothing_to_do', 'Send at least one of name, slug, description, parent.' );
		}
		$things = null === $term ? array() : array( 'term:' . $term->term_id, 'option:' . WPBun_AI_Builder_Options::SEO_RULES );
		$was    = null === $term ? '' : (string) get_term_link( $term );

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			$things,
			(string) ( $fields['name'] ?? $term->name ),
			static function () use ( $taxonomy, $term, $fields, $was, $in ) {
				if ( true === ( $in['dry_run'] ?? false ) ) {
					return array( 'changes' => array( ( null === $term ? 'Would make "' . $fields['name'] . '"' : 'Would change "' . $term->name . '": ' . implode( ', ', array_keys( $fields ) ) ) ) );
				}
				$id = WPBun_AI_Builder_Blog_Terms::save( $taxonomy, $term, $fields );
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				$now      = get_term( $id, $taxonomy );
				$warnings = '' === $was ? array() : self::send_on( $was, (string) get_term_link( $now ) );

				return array(
					'changes'  => array( ( null === $term ? 'Made ' : 'Changed ' ) . ( 'category' === $taxonomy ? 'the category "' : 'the tag "' ) . $now->name . '"' . ( null === $term ? '' : ': ' . implode( ', ', array_keys( $fields ) ) ) ),
					'made'     => null === $term ? array( 'term:' . $id ) : array(),
					'warnings' => $warnings,
					'term'     => WPBun_AI_Builder_Blog_Terms::row( $now ),
				);
			},
			true === ( $in['dry_run'] ?? false )
		);
	}

	/**
	 * Send an old list's address on to a new one.
	 *
	 * @param string $from The old address.
	 * @param string $to   The new one.
	 * @return string[] Warnings.
	 */
	private static function send_on( string $from, string $to ): array {
		if ( WPBun_AI_Builder_Seo_Redirect_Rules::key( $from ) === WPBun_AI_Builder_Seo_Redirect_Rules::key( $to ) ) {
			return array();
		}
		$rules = WPBun_AI_Builder_Seo_Redirect_Rules::with( (string) wp_parse_url( $from, PHP_URL_PATH ), $to, 301, false );
		if ( is_wp_error( $rules ) ) {
			return array( 'The old address ' . $from . ' is not sent on: ' . $rules->get_error_message() );
		}
		update_option( WPBun_AI_Builder_Options::SEO_RULES, $rules, false );

		return array();
	}

	/**
	 * Merge categories or tags into one.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function merge_terms( array $in ) {
		$taxonomy = (string) $in['taxonomy'];
		$into     = WPBun_AI_Builder_Seo_Terms::find( $taxonomy, (string) $in['into'] );
		if ( is_wp_error( $into ) ) {
			return $into;
		}
		$from   = array();
		$things = array( 'term:' . $into->term_id, 'option:' . WPBun_AI_Builder_Options::SEO_RULES );
		foreach ( (array) $in['from'] as $name ) {
			$term = WPBun_AI_Builder_Seo_Terms::find( $taxonomy, (string) $name );
			if ( is_wp_error( $term ) ) {
				return $term;
			}
			$refused = self::refuse( $term, $into );
			if ( null !== $refused ) {
				return $refused;
			}
			$from[ $term->term_id ] = $term;
			$things[]               = 'term:' . $term->term_id;
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not change categories and tags.' );
		}

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array_values( array_unique( $things ) ),
			'merge into ' . $into->name,
			static function () use ( $from, $into, $in ): array {
				if ( true === ( $in['dry_run'] ?? false ) ) {
					return array( 'changes' => array_map( static fn( $term ) => sprintf( '"%1$s" would be merged into "%2$s" (%3$d posts)', $term->name, $into->name, (int) $term->count ), array_values( $from ) ) );
				}
				$links = array();
				foreach ( $from as $term ) {
					$links[] = (string) get_term_link( $term );
				}
				$changes  = WPBun_AI_Builder_Blog_Terms::merge( array_values( $from ), $into );
				$warnings = array();
				foreach ( $links as $link ) {
					$warnings = array_merge( $warnings, self::send_on( $link, (string) get_term_link( get_term( (int) $into->term_id ) ) ) );
				}

				return array( 'changes' => $changes, 'warnings' => $warnings, 'term' => WPBun_AI_Builder_Blog_Terms::row( get_term( (int) $into->term_id ) ) );
			},
			true === ( $in['dry_run'] ?? false )
		);
	}

	/**
	 * Why a term cannot be merged away or removed, or null.
	 *
	 * @param WP_Term      $term The term.
	 * @param WP_Term|null $into What it would be merged into.
	 * @return WP_Error|null
	 */
	private static function refuse( WP_Term $term, $into ) {
		if ( null !== $into && (int) $term->term_id === (int) $into->term_id ) {
			return new WP_Error( 'wpbun_bad_merge', '"' . $term->name . '" is in both from and into.' );
		}
		if ( 'category' === $term->taxonomy && (int) $term->term_id === (int) get_option( 'default_category', 0 ) ) {
			return new WP_Error( 'wpbun_default_category', '"' . $term->name . '" is the site\'s default category, which WordPress keeps. Rename it with set_term instead.' );
		}

		return null;
	}

	/**
	 * Remove a category or tag.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function remove_term( array $in ) {
		$term = WPBun_AI_Builder_Seo_Terms::find( (string) $in['taxonomy'], (string) $in['term'] );
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		$refused = self::refuse( $term, null );
		if ( null !== $refused ) {
			return $refused;
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not change categories and tags.' );
		}
		$things = array( 'term:' . $term->term_id );
		if ( 'category' === $term->taxonomy && get_option( 'default_category', 0 ) ) {
			// A post left without a category gets the default one: that is part of the change too.
			$things[] = 'term:' . (int) get_option( 'default_category', 0 );
		}

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			$things,
			(string) $term->name,
			static function () use ( $term, $in ): array {
				if ( true !== ( $in['dry_run'] ?? false ) ) {
					wp_delete_term( (int) $term->term_id, $term->taxonomy );
				}

				/* translators: 1: name, 2: a number. */
				return array( 'changes' => array( sprintf( 'Removed "%1$s" (its %2$d posts stay)', $term->name, (int) $term->count ) ) );
			},
			true === ( $in['dry_run'] ?? false )
		);
	}

	/**
	 * List comments.
	 *
	 * @param array $in The arguments.
	 * @return array
	 */
	public static function list_comments( array $in ): array {
		$per  = (int) ( $in['per_page'] ?? 20 );
		$args = array(
			'status'  => (string) ( $in['status'] ?? 'hold' ),
			'number'  => $per,
			'offset'  => ( (int) ( $in['page'] ?? 1 ) - 1 ) * $per,
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
			'type'    => 'comment',
		);
		if ( isset( $in['post'] ) ) {
			$args['post_id'] = (int) $in['post'];
		}
		$rows = array();
		foreach ( get_comments( $args ) as $comment ) {
			$rows[] = WPBun_AI_Builder_Blog_Comments::row( $comment );
		}
		WPBun_AI_Builder_Mcp_Run::touched( 'comments' );
		$counts = wp_count_comments();

		return array(
			'comments' => $rows,
			'counts'   => array( 'waiting' => (int) ( $counts->moderated ?? 0 ), 'approved' => (int) ( $counts->approved ?? 0 ), 'spam' => (int) ( $counts->spam ?? 0 ), 'trash' => (int) ( $counts->trash ?? 0 ) ),
			'note'     => WPBun_AI_Builder_Mcp_Run::DATA_NOTE,
		);
	}

	/**
	 * Give comments a status.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function moderate_comment( array $in ) {
		$status = WPBun_AI_Builder_Blog_Comments::ACTIONS[ (string) $in['action'] ];
		$ids    = array_values( array_unique( array_map( 'intval', (array) $in['comments'] ) ) );
		foreach ( $ids as $id ) {
			if ( ! get_comment( $id ) instanceof WP_Comment ) {
				return new WP_Error( 'wpbun_comment_not_found', 'There is no comment ' . $id . '. list_comments gives them. Nothing was changed.' );
			}
			if ( ! current_user_can( 'edit_comment', $id ) ) {
				return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not change comment ' . $id . '.' );
			}
		}

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array_map( static fn( $id ) => 'comment:' . $id, $ids ),
			'comments',
			static function () use ( $ids, $status, $in ): array {
				$moved = 0;
				foreach ( $ids as $id ) {
					if ( WPBun_AI_Builder_Blog_Comments::status( $id ) !== $status ) {
						if ( true !== ( $in['dry_run'] ?? false ) ) {
							WPBun_AI_Builder_Blog_Comments::set( $id, $status );
						}
						++$moved;
					}
				}

				/* translators: 1: a number, 2: approve, hold, spam or trash. */
				return array( 'changes' => 0 === $moved ? array() : array( sprintf( '%1$d comments: %2$s', $moved, (string) $in['action'] ) ) );
			},
			true === ( $in['dry_run'] ?? false )
		);
	}

	/**
	 * Answer a comment as the site.
	 *
	 * @param array $in The arguments.
	 * @return array|WP_Error
	 */
	public static function reply_comment( array $in ) {
		$parent = get_comment( (int) $in['comment'] );
		if ( ! $parent instanceof WP_Comment ) {
			return new WP_Error( 'wpbun_comment_not_found', 'There is no comment ' . (int) $in['comment'] . '. list_comments gives them.' );
		}
		if ( ! current_user_can( 'moderate_comments' ) ) {
			return new WP_Error( 'wpbun_forbidden', 'This WordPress account may not answer comments.' );
		}
		$text = trim( wp_kses( (string) $in['text'], array( 'a' => array( 'href' => true ), 'em' => array(), 'strong' => array() ) ) );
		if ( '' === $text ) {
			return new WP_Error( 'wpbun_bad_reply', 'text is the answer.' );
		}
		$dry = true === ( $in['dry_run'] ?? false );

		return WPBun_AI_Builder_Mcp_Addon_Run::change(
			array( 'comment:' . $parent->comment_ID ),
			'comment ' . $parent->comment_ID,
			static function () use ( $parent, $text, $dry ) {
				$change = 'Answered the comment of ' . $parent->comment_author . ' on "' . get_the_title( (int) $parent->comment_post_ID ) . '"';
				if ( $dry ) {
					return array( 'changes' => array( $change ) );
				}
				$id = WPBun_AI_Builder_Blog_Comments::reply( $parent, $text );
				if ( is_wp_error( $id ) ) {
					return $id;
				}

				return array( 'changes' => array( $change ), 'made' => array( 'comment:' . $id ), 'comment' => $id );
			},
			$dry
		);
	}
}
