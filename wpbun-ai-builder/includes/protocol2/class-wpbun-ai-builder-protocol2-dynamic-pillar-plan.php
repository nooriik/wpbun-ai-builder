<?php
/**
 * What create_pillar_page of protocol 2 is asked to make, checked before any page is made, and the sections its
 * pages are built from.
 *
 * A pillar page is a guide: a page that introduces a topic, lists its own parts in a table of contents, and lists
 * what belongs to the topic by itself. Each part is one long-text section with its anchor. A child page has its
 * own parts and, at its end, the link back to the guide with the other pages of it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The plan of a pillar page.
 */
final class WPBun_AI_Builder_Protocol2_Dynamic_Pillar_Plan {

	/**
	 * An error of a pillar page.
	 *
	 * @param string $message What is wrong.
	 */
	private static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_pillar', $message );
	}

	/**
	 * Check an instruction and work out what to make.
	 *
	 * @param array $in The instruction.
	 * @return array|WP_Error `slug`, `title`, `status`, `parts`, `patterns` (role => pattern), `pages` (child
	 *                        address => title, intro, parts), `listing` (an add_listing, or null).
	 */
	public static function check( array $in ) {
		$slug  = is_string( $in['slug'] ?? null ) ? trim( $in['slug'], '/' ) : '';
		$title = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['title'] ?? '', 80 );
		if ( 1 !== preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug ) || strlen( $slug ) > 60 || '' === $title ) {
			return self::bad( 'A pillar page needs slug (its address: lower-case letters, digits and hyphens) and title.' );
		}
		$status = $in['status'] ?? 'draft';
		if ( ! in_array( $status, array( 'draft', 'publish' ), true ) ) {
			return self::bad( 'status is draft or publish.' );
		}
		$parts = self::parts( $in['parts'] ?? null, 2 );
		if ( is_wp_error( $parts ) ) {
			return $parts;
		}
		$patterns = self::patterns();
		if ( is_wp_error( $patterns ) ) {
			return $patterns;
		}
		$pages = self::children( $in['children'] ?? array() );
		if ( is_wp_error( $pages ) ) {
			return $pages;
		}
		$listing = self::listing( $in, $slug, array() !== $pages );
		if ( is_wp_error( $listing ) ) {
			return $listing;
		}

		return compact( 'slug', 'title', 'status', 'parts', 'patterns', 'pages', 'listing' );
	}

	/**
	 * The patterns of the design a pillar page is built from: role => pattern.
	 *
	 * @return array|WP_Error
	 */
	private static function patterns() {
		$patterns = array();
		$names    = array(
			'header'   => __( 'the top of a page', 'wpbun-ai-builder' ),
			'contents' => __( 'a table of contents', 'wpbun-ai-builder' ),
			'text'     => __( 'a long text', 'wpbun-ai-builder' ),
			'back'     => __( 'a link back to a guide', 'wpbun-ai-builder' ),
		);
		foreach ( $names as $what => $name ) {
			$patterns[ $what ] = WPBun_AI_Builder_Protocol2_Dynamic_Support::pattern( 'pillar.' . $what, $name );
			if ( is_wp_error( $patterns[ $what ] ) ) {
				return $patterns[ $what ];
			}
		}

		return $patterns;
	}

	/**
	 * The parts of a long page, checked: each a heading with paragraphs and, optionally, points.
	 *
	 * @param mixed $parts What was sent.
	 * @param int   $least The fewest parts.
	 * @return array|WP_Error List of {title, anchor, paragraphs, points}.
	 */
	private static function parts( $parts, int $least ) {
		$most = WPBun_AI_Builder_Protocol2_Dynamic::MAX_PARTS;
		if ( ! is_array( $parts ) || array_values( $parts ) !== $parts || count( $parts ) < $least || count( $parts ) > $most ) {
			return self::bad( 'parts is a list of ' . $least . ' to ' . $most . ' of { title, paragraphs: [text], points?: [text] }.' );
		}
		$out  = array();
		$used = array();
		foreach ( $parts as $part ) {
			$title = is_array( $part ) ? WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $part['title'] ?? '', 80 ) : '';
			$texts = self::lines( is_array( $part ) ? ( $part['paragraphs'] ?? null ) : null, 1200 );
			if ( '' === $title || array() === $texts ) {
				return self::bad( 'Each part needs a title and at least one paragraph.' );
			}
			$anchor = sanitize_title( $title );
			$anchor = '' === $anchor || is_numeric( $anchor[0] ) ? 'part-' . $anchor : $anchor;
			$anchor = substr( $anchor, 0, 50 );
			$n      = 2;
			$base   = $anchor;
			while ( isset( $used[ $anchor ] ) ) {
				$anchor = $base . '-' . $n;
				++$n;
			}
			$used[ $anchor ] = true;
			$out[]           = array(
				'title'      => $title,
				'anchor'     => $anchor,
				'paragraphs' => $texts,
				'points'     => self::lines( $part['points'] ?? null, 240 ),
			);
		}

		return $out;
	}

	/**
	 * Up to twelve texts of a part, each made safe; what is not a text or is empty is left out.
	 *
	 * @param mixed $list What was sent.
	 * @param int   $max  The most characters of one.
	 * @return string[]
	 */
	private static function lines( $list, int $max ): array {
		$out = array();
		foreach ( is_array( $list ) ? array_slice( $list, 0, 12 ) : array() as $line ) {
			$line = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $line, $max );
			if ( '' !== $line ) {
				$out[] = $line;
			}
		}

		return $out;
	}

	/**
	 * The child pages, checked: address => title, intro, parts.
	 *
	 * @param mixed $children What was sent.
	 * @return array|WP_Error
	 */
	private static function children( $children ) {
		$most = WPBun_AI_Builder_Protocol2_Dynamic::MAX_PARTS;
		if ( ! is_array( $children ) || array_values( $children ) !== $children || count( $children ) > $most ) {
			return self::bad( 'children is a list of at most ' . $most . ' of { slug, title, intro?, parts }.' );
		}
		$pages = array();
		foreach ( $children as $child ) {
			$slug  = is_array( $child ) && is_string( $child['slug'] ?? null ) ? trim( $child['slug'], '/' ) : '';
			$title = is_array( $child ) ? WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $child['title'] ?? '', 80 ) : '';
			if ( 1 !== preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug ) || strlen( $slug ) > 60 || '' === $title || isset( $pages[ $slug ] ) ) {
				return self::bad( 'Each child page needs its own slug (lower-case letters, digits and hyphens) and a title.' );
			}
			$parts = self::parts( $child['parts'] ?? null, 1 );
			if ( is_wp_error( $parts ) ) {
				return $parts;
			}
			$pages[ $slug ] = array(
				'title' => $title,
				'intro' => WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $child['intro'] ?? '', 240 ),
				'parts' => $parts,
			);
		}

		return $pages;
	}

	/**
	 * What the page lists by itself, as an add_listing: its child pages, or the posts or entries of one category
	 * or tag. A page with child pages lists them unless the instruction says otherwise.
	 *
	 * @param array  $in       The instruction.
	 * @param string $slug     The pillar page's address.
	 * @param bool   $children True when child pages are made with it.
	 * @return array|null|WP_Error The add_listing, null for no list.
	 */
	private static function listing( array $in, string $slug, bool $children ) {
		$list = $in['list'] ?? ( $children ? array( 'children' => true ) : null );
		if ( null !== $list && ( ! is_array( $list ) || array() !== array_diff( array_keys( $list ), array( 'children', 'type', 'category', 'tag', 'title', 'intro', 'layout', 'count' ) ) ) ) {
			return self::bad( 'list is { children: true } (the pages under this page) or { type, category? | tag? }, with title?, intro?, layout?, count?.' );
		}
		if ( ! is_array( $list ) ) {
			return null;
		}
		$of_children = true === ( $list['children'] ?? false );
		if ( $of_children === isset( $list['type'] ) ) {
			return self::bad( 'list names either children: true or a type (with a category or a tag), not both.' );
		}
		$title   = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $list['title'] ?? '', 80 );
		$listing = array(
			'do'     => 'add_listing',
			'layout' => $list['layout'] ?? 'grid',
			'count'  => $list['count'] ?? ( $of_children ? 12 : 6 ),
			'title'  => '' !== $title ? $title : __( 'More on this topic', 'wpbun-ai-builder' ),
			'key'    => self::key_of( $slug ) . '.more',
			'anchor' => 'more',
		) + ( isset( $list['intro'] ) ? array( 'intro' => $list['intro'] ) : array() );
		if ( $of_children ) {
			return $listing + array(
				'type'  => 'page',
				'order' => 'menu',
				'show'  => array( 'date' => false ),
			);
		}
		$listing += array_intersect_key( $list, array_flip( array( 'type', 'category', 'tag' ) ) ) + array( 'all' => true );
		// Checked now, before any page is made.
		$dynamic = WPBun_AI_Builder_Protocol2_Above::dynamic();
		$check   = WPBun_AI_Builder_Protocol2_Dynamic_Listing_Content::of( $listing, $dynamic::MAX_PER_PAGE, 6 );

		return is_wp_error( $check ) ? $check : $listing;
	}

	/**
	 * The start of a page's section keys: its address without the hyphens (a key holds letters and digits only).
	 *
	 * @param string $slug The page's address.
	 */
	public static function key_of( string $slug ): string {
		$key = str_replace( '-', '', $slug );

		return is_numeric( $key[0] ?? '0' ) ? 'p' . $key : $key;
	}

	/**
	 * The sections that hold the parts of a long page: one long-text section each, with its anchor.
	 *
	 * @param array  $parts   From parts().
	 * @param string $pattern The design's pattern for a long text.
	 * @param string $prefix  The start of the section keys.
	 * @return array[] Sections for create_page.
	 */
	private static function part_sections( array $parts, string $pattern, string $prefix ): array {
		$out = array();
		foreach ( $parts as $n => $part ) {
			$out[] = array(
				'pattern' => $pattern,
				'key'     => $prefix . '.part' . ( $n + 1 ),
				'anchor'  => $part['anchor'],
				'content' => array(
					'title'    => $part['title'],
					'sections' => array(
						array_filter(
							array(
								'paragraphs' => $part['paragraphs'],
								'points'     => $part['points'],
							)
						),
					),
				),
			);
		}

		return $out;
	}

	/**
	 * The sections of the pillar page: its top, the table of contents, its parts.
	 *
	 * @param array $plan What check() gave.
	 * @param array $in   The instruction (`eyebrow`, `intro`, `contents`).
	 * @return array[] Sections for create_page.
	 */
	public static function hub_sections( array $plan, array $in ): array {
		$key      = self::key_of( $plan['slug'] );
		$contents = array();
		foreach ( $plan['parts'] as $part ) {
			$contents[] = array(
				'label' => $part['title'],
				'href'  => '#' . $part['anchor'],
			);
		}
		if ( null !== $plan['listing'] ) {
			$contents[] = array(
				'label' => $plan['listing']['title'],
				'href'  => '#more',
			);
		}
		$heading = WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['contents'] ?? '', 80 );

		return array_merge(
			array(
				array(
					'pattern' => $plan['patterns']['header'],
					'key'     => $key . '.top',
					'content' => array_filter(
						array(
							'eyebrow' => WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['eyebrow'] ?? '', 40 ),
							'title'   => $plan['title'],
							'text'    => WPBun_AI_Builder_Protocol2_Dynamic_Support::text( $in['intro'] ?? '', 240 ),
						),
						'strlen'
					) + array( 'crumbs' => true ), // The SEO round's breadcrumb trail: Home, the guide.
				),
				array(
					'pattern' => $plan['patterns']['contents'],
					'key'     => $key . '.contents',
					'content' => array(
						'title' => '' !== $heading ? $heading : __( 'On this page', 'wpbun-ai-builder' ),
						'links' => $contents,
					),
				),
			),
			self::part_sections( $plan['parts'], $plan['patterns']['text'], $key )
		);
	}

	/**
	 * The sections of a child page: its top, its parts, and the link back with the other pages of the guide.
	 *
	 * @param array  $plan  What check() gave.
	 * @param string $slug  The child page's own address.
	 * @param array  $child Its title, intro and parts.
	 * @param int    $hub   The pillar page.
	 * @return array[] Sections for create_page.
	 */
	public static function child_sections( array $plan, string $slug, array $child, int $hub ): array {
		$key  = self::key_of( $slug );
		$home = array(
			'label' => $plan['title'],
			'href'  => '/' . $plan['slug'] . '/',
		);
		$top  = array(
			'pattern' => $plan['patterns']['header'],
			'key'     => $key . '.top',
			'content' => array_filter(
				array(
					'eyebrow' => $plan['title'],
					'title'   => $child['title'],
					'text'    => $child['intro'],
				),
				'strlen'
			) + array(
				// The SEO round's breadcrumb trail (Home, the guide, this page): the link up to the hub.
				'crumbs' => array( $home ),
			),
		);
		$back = array(
			'pattern' => $plan['patterns']['back'],
			'key'     => $key . '.guide',
			'content' => array(
				'eyebrow' => __( 'Part of a guide', 'wpbun-ai-builder' ),
				'title'   => $plan['title'],
				'hub'     => array(
					/* translators: %s: title of the pillar page. */
					'label' => sprintf( __( 'Back to %s', 'wpbun-ai-builder' ), $plan['title'] ),
					'href'  => $home['href'],
				),
				'parents' => array( $hub ),
				'empty'   => __( 'No other pages in this guide yet.', 'wpbun-ai-builder' ),
			),
		);

		return array_merge( array( $top ), self::part_sections( $child['parts'], $plan['patterns']['text'], $key ), array( $back ) );
	}
}
