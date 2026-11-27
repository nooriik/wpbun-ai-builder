<?php
/**
 * What a list of protocol 2 shows, worked out from the instruction: which posts, pages or entries (the query),
 * what a card says about each, the words around the list, and the link to everything of that kind.
 *
 * add_listing, a carousel of cards and the list of a pillar page all get their content here, so the three are
 * checked the same way.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The content of a listing pattern.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Listing_Content {

	/**
	 * An error of a listing.
	 *
	 * @param string $message What is wrong.
	 */
	private static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_listing', $message );
	}

	/**
	 * What a list shows, worked out from the instruction: the query and the parts of a card.
	 *
	 * @param array $in  The instruction.
	 * @param int   $max The most entries.
	 * @param int   $def How many when the instruction does not say.
	 * @return array|WP_Error Content for a listing pattern. `_taxonomy` is the taxonomy of what is listed ('' when
	 *                        it has none); the caller takes it out again.
	 */
	public static function of( array $in, int $max, int $def ) {
		$what = WPBun_AI_Builder_Protocol2_Dynamic_Support::listable( $in['type'] ?? null );
		if ( is_wp_error( $what ) ) {
			return $what;
		}
		$order = $in['order'] ?? 'newest';
		if ( ! in_array( $order, array( 'newest', 'oldest', 'title', 'menu' ), true ) ) {
			return self::bad( 'order is newest, oldest, title or menu (the order set by hand).' );
		}
		$count = $in['count'] ?? $def;
		if ( ! is_int( $count ) || $count < 1 || $count > $max ) {
			return self::bad( 'count is a number from 1 to ' . $max . '.' );
		}
		$content = array(
			'type'  => $what['type'],
			'count' => $count,
			'order' => $order,
		);
		$limits = self::limits( $in, $what );
		if ( is_wp_error( $limits ) ) {
			return $limits;
		}
		$card = self::card( $in, $what );
		if ( is_wp_error( $card ) ) {
			return $card;
		}
		$words = self::words( $in );
		if ( is_wp_error( $words ) ) {
			return $words;
		}
		$all = self::all( $in, $what );
		if ( is_wp_error( $all ) ) {
			return $all;
		}

		return $content + $limits + $card + $words + $all + array( '_taxonomy' => $what['taxonomy'] );
	}

	/**
	 * What limits the list: one category, one tag, the pages under one page.
	 *
	 * @param array $in   The instruction.
	 * @param array $what What is listed (WPBun_AI_Builder_Protocol2_Dynamic_Support::listable()).
	 * @return array|WP_Error `terms` and `parents`, each only when set.
	 */
	private static function limits( array $in, array $what ) {
		$out   = array();
		$terms = array();
		if ( isset( $in['category'] ) ) {
			if ( '' === $what['taxonomy'] ) {
				return self::bad( __( 'This kind of content has no categories, so the list cannot be limited to one.', 'wpbun-ai-builder' ) );
			}
			$term = WPBun_AI_Builder_Protocol2_Dynamic_Support::term( $what['taxonomy'], $in['category'] );
			if ( is_wp_error( $term ) ) {
				return $term;
			}
			$terms[ $what['taxonomy'] ] = array( $term );
		}
		if ( isset( $in['tag'] ) ) {
			if ( 'post' !== $what['type'] ) {
				return self::bad( __( 'Only blog posts have tags.', 'wpbun-ai-builder' ) );
			}
			$term = WPBun_AI_Builder_Protocol2_Dynamic_Support::term( 'post_tag', $in['tag'] );
			if ( is_wp_error( $term ) ) {
				return $term;
			}
			$terms['post_tag'] = array( $term );
		}
		if ( array() !== $terms ) {
			$out['terms'] = $terms;
		}
		if ( isset( $in['parent'] ) ) {
			if ( 'page' !== $what['type'] ) {
				return self::bad( __( 'Only pages have a parent page. To list the pages under a page, set type to page.', 'wpbun-ai-builder' ) );
			}
			$parent = is_int( $in['parent'] ) ? get_post( $in['parent'] ) : ( is_string( $in['parent'] ) ? get_page_by_path( trim( $in['parent'], '/' ), OBJECT, 'page' ) : null );
			if ( ! $parent instanceof WP_Post || 'page' !== $parent->post_type || 'trash' === $parent->post_status ) {
				return new WP_Error( 'wpbun_unknown_page', __( 'There is no such parent page. Name it by its address (services) or its number.', 'wpbun-ai-builder' ) );
			}
			$out['parents'] = array( (int) $parent->ID );
		}

		return $out;
	}

	/**
	 * The parts of a card: the date (posts), the category, up to two fields.
	 *
	 * @param array $in   The instruction.
	 * @param array $what What is listed.
	 * @return array|WP_Error `card`.
	 */
	private static function card( array $in, array $what ) {
		$show = $in['show'] ?? array();
		if ( ! is_array( $show ) || array() !== array_diff( array_keys( $show ), array( 'date', 'category', 'fields' ) ) ) {
			return self::bad( 'show is { date?: true|false, category?: true|false, fields?: [field names, at most 2] }.' );
		}
		$card = array( 'date' => isset( $show['date'] ) ? true === $show['date'] : 'post' === $what['type'] );
		if ( true === ( $show['category'] ?? false ) && '' !== $what['taxonomy'] ) {
			$card['terms'] = $what['taxonomy'];
		}
		$names = $show['fields'] ?? null;
		if ( null === $names ) {
			// Without a word about it, a card of a content type shows its first two fields that are not links.
			$names = array();
			foreach ( $what['fields'] as $name => $field ) {
				if ( 'link' !== $field['kind'] && count( $names ) < 2 ) {
					$names[] = $name;
				}
			}
		}
		if ( ! is_array( $names ) || count( $names ) > 2 ) {
			return self::bad( 'show.fields is a list of at most 2 field names.' );
		}
		$card['fields'] = array();
		foreach ( $names as $name ) {
			if ( ! is_string( $name ) || ! isset( $what['fields'][ $name ] ) ) {
				/* translators: %s: list of field names. */
				return self::bad( sprintf( __( 'A card can show these fields: %s.', 'wpbun-ai-builder' ), array() === $what['fields'] ? __( 'none', 'wpbun-ai-builder' ) : implode( ', ', array_keys( $what['fields'] ) ) ) );
			}
			$card['fields'][] = $what['fields'][ $name ];
		}

		return array( 'card' => $card );
	}

	/**
	 * The words around the list: its heading (which it must have), the lines above and under it, and what it says
	 * when there is nothing to list.
	 *
	 * @param array $in The instruction.
	 * @return array|WP_Error `eyebrow`, `title`, `intro` (each when sent) and `empty`.
	 */
	private static function words( array $in ) {
		$out = WPBun_AI_Builder_Protocol2_Dynamic_Support::texts(
			$in,
			array(
				'eyebrow' => 40,
				'title'   => 80,
				'intro'   => 240,
			)
		);
		if ( '' === ( $out['title'] ?? '' ) ) {
			return self::bad( __( 'The section needs a heading: send title.', 'wpbun-ai-builder' ) );
		}
		$empty        = isset( $in['empty'] ) ? WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['empty'], 160 ) : '';
		$out['empty'] = '' !== $empty ? $empty : __( 'Nothing to show here yet.', 'wpbun-ai-builder' );

		return $out;
	}

	/**
	 * A link to everything of this kind: the blog, or the list of the content type.
	 *
	 * @param array $in   The instruction.
	 * @param array $what What is listed.
	 * @return array|WP_Error `all`, or nothing.
	 */
	private static function all( array $in, array $what ) {
		$all = $in['all'] ?? false;
		if ( is_array( $all ) && '' !== WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $all['label'] ?? '', 40 ) && is_string( $all['href'] ?? null ) ) {
			return array(
				'all' => array(
					'label' => WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $all['label'], 40 ),
					'href'  => WPBun_AI_Builder_Content::safe_href( $all['href'] ),
				),
			);
		}
		if ( true === $all && '' !== $what['archive'] ) {
			return array(
				'all' => array(
					/* translators: %s: "posts", "projects". */
					'label' => sprintf( __( 'All %s', 'wpbun-ai-builder' ), $what['plural'] ),
					'href'  => $what['archive'],
				),
			);
		}

		return false !== $all && true !== $all ? self::bad( 'all is true (a link to the blog or to the list of the content type) or { label, href }.' ) : array();
	}
}
