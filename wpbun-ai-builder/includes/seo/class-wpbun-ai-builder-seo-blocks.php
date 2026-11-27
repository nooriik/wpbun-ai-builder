<?php
/**
 * The SEO components of a design, as far as WordPress fills them in when the page is shown. All of them are core
 * blocks in the stored page, so the page stays valid in the editor and readable with the plugin switched off:
 *
 *   breadcrumbs       a paragraph bound to `wpbun-ai-builder/breadcrumbs`: Home / Services / This page, as links
 *   last updated      a paragraph bound to `wpbun-ai-builder/updated`: "Last updated 19 November 2026"
 *   table of contents a list with the class `wpbun-toc-auto`: its items become links to the page's own h2 headings,
 *                     and each of those headings gets an id to link to (kept when it has one already)
 *
 * The questions of a page (FAQ) need nothing here: they are details blocks, and WPBun_AI_Builder_Seo_Head reads
 * them for the FAQPage structured data.
 *
 * These are parts of the page, not SEO tags, so they also work while another SEO plugin is active. What is
 * remembered while a page is drawn (the headings of its table of contents, whether the rules of the trail were
 * printed) is in WPBun_AI_Builder_Seo_Memory.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Breadcrumbs, last updated, table of contents.
 */
final class WPBun_AI_Builder_Seo_Blocks {

	const TOC_CLASS = 'wpbun-toc-auto';

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'init', array( __CLASS__, 'register_bindings' ) );
		add_filter( 'render_block_core/list', array( __CLASS__, 'contents' ), 10, 2 );
		add_filter( 'render_block_core/heading', array( __CLASS__, 'anchor' ), 10, 2 );
		add_filter( 'render_block_core/paragraph', array( __CLASS__, 'crumbs' ), 10, 2 );
		// Round 10: the Sitemap page's list, drawn from the live pages where a group carries its class.
		add_filter( 'render_block_core/group', array( 'WPBun_AI_Builder_Seo_Sitemap_Page', 'render' ), 10, 2 );
	}

	/**
	 * What a paragraph can be bound to (WordPress 6.5 and later).
	 */
	public static function register_bindings(): void {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'wpbun-ai-builder/breadcrumbs',
			array(
				'label'              => __( 'Breadcrumbs', 'wpbun-ai-builder' ),
				'get_value_callback' => array( __CLASS__, 'breadcrumbs' ),
				'uses_context'       => array( 'postId' ),
			)
		);
		register_block_bindings_source(
			'wpbun-ai-builder/updated',
			array(
				'label'              => __( 'Last updated', 'wpbun-ai-builder' ),
				'get_value_callback' => array( __CLASS__, 'updated' ),
				'uses_context'       => array( 'postId' ),
			)
		);
	}

	/**
	 * The post a block is shown for.
	 *
	 * @param mixed $block The block.
	 */
	private static function post_of( $block ): int {
		$id = is_object( $block ) && isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;

		return $id > 0 ? $id : (int) get_the_ID();
	}

	/**
	 * The breadcrumbs of the page in view: every step a link, the page itself plain words.
	 *
	 * @param mixed $args  Unused.
	 * @param mixed $block The block.
	 * @return string|null Null keeps the stored words.
	 */
	public static function breadcrumbs( $args, $block ) {
		$post  = get_post( self::post_of( $block ) );
		$trail = WPBun_AI_Builder_Seo_Schema_Trail::trail( $post instanceof WP_Post ? $post : null );
		if ( count( $trail ) < 2 ) {
			return null;
		}
		$last  = count( $trail ) - 1;
		$steps = array();
		foreach ( $trail as $n => $step ) {
			$steps[] = $n === $last || '' === $step['url']
				? '<span aria-current="page">' . esc_html( $step['name'] ) . '</span>'
				: '<a href="' . esc_url( $step['url'] ) . '">' . esc_html( $step['name'] ) . '</a>';
		}

		return implode( ' <span aria-hidden="true">/</span> ', $steps );
	}

	const CRUMBS_CLASS = 'wpbun-crumbs';

	/**
	 * The breadcrumb trail as a visitor gets it. In the stored page it is ONE paragraph (bound
	 * to `wpbun-ai-builder/breadcrumbs`, or with the class `wpbun-crumbs`) with plain links as its stored words, so the page is valid in the editor
	 * and readable without this plugin. When the page is shown, the paragraph becomes
	 * `<nav aria-label="Breadcrumb"><ol>`: Home, every parent of the page, the page itself last and not a link.
	 * The steps come from the page's real parent and title, so a renamed or moved page needs no edit.
	 *
	 * Pages built before this had a hand-written paragraph of two links ("Home / All services") at the top of a
	 * service page, with a class the design names as its `old_crumbs` role in design.json. That paragraph is
	 * recognised and drawn as the same trail; the stored page is not touched.
	 *
	 * @param mixed $html  The rendered paragraph.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function crumbs( $html, $block ) {
		if ( ! is_string( $html ) || ! is_array( $block ) ) {
			return $html;
		}
		$class = is_string( $block['attrs']['className'] ?? null ) ? $block['attrs']['className'] : '';
		$mine  = false !== strpos( ' ' . $class . ' ', ' ' . self::CRUMBS_CLASS . ' ' ) || 'wpbun-ai-builder/breadcrumbs' === ( $block['attrs']['metadata']['bindings']['content']['source'] ?? '' );
		$old   = ! $mine && array() !== array_intersect( preg_split( '/\s+/', $class ), WPBun_AI_Builder_Seo_Text::role( 'old_crumbs' ) ) && 1 === preg_match( '#^\s*<p\b[^>]*>\s*<a\b[^>]*>[^<]*</a>\s*/\s*<a\b[^>]*>[^<]*</a>\s*</p>\s*$#', (string) ( $block['innerHTML'] ?? '' ) );
		if ( ( ! $mine && ! $old ) || ! is_singular() ) {
			return $html;
		}
		$post  = get_post( (int) get_queried_object_id() );
		$trail = $post instanceof WP_Post ? WPBun_AI_Builder_Seo_Schema_Trail::trail( $post ) : array();
		if ( count( $trail ) < 2 ) {
			return $mine ? '' : $html;
		}
		$last  = count( $trail ) - 1;
		$items = '';
		foreach ( $trail as $n => $step ) {
			$items .= '<li>' . ( $n > 0 ? '<span class="wpbun-crumbs__sep" aria-hidden="true">&rsaquo;</span>' : '' )
				. ( $n === $last || '' === (string) $step['url']
					? '<span aria-current="page">' . esc_html( $step['name'] ) . '</span>'
					: '<a href="' . esc_url( $step['url'] ) . '">' . esc_html( $step['name'] ) . '</a>' )
				. '</li>';
		}
		$class = trim( self::CRUMBS_CLASS . ' ' . preg_replace( '/(^|\s)(' . self::CRUMBS_CLASS . '|flex|flex-wrap|items-center|gap-\S+)(?=\s|$)/', ' ', $class ) );
		$style = '';
		if ( ! WPBun_AI_Builder_Seo_Memory::now()->styled ) {
			WPBun_AI_Builder_Seo_Memory::now()->styled = true;
			// Colours are the surrounding text's, so the trail reads on a dark photo and on a light section alike.
			$style = '<style>.wpbun-crumbs ol{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;margin:0;padding:0;list-style:none}'
				. '.wpbun-crumbs li{display:inline-flex;align-items:center;gap:8px;margin:0;min-width:0}'
				. '.wpbun-crumbs a{color:inherit;text-decoration:none}.wpbun-crumbs a:hover,.wpbun-crumbs a:focus-visible{text-decoration:underline;text-underline-offset:4px}'
				. '.wpbun-crumbs [aria-current]{font-weight:600;overflow-wrap:anywhere}.wpbun-crumbs__sep{opacity:.7}</style>';
		}

		return $style . '<nav class="' . esc_attr( preg_replace( '/\s+/', ' ', $class ) ) . '" aria-label="' . esc_attr__( 'Breadcrumb', 'wpbun-ai-builder' ) . '"><ol>' . $items . '</ol></nav>';
	}

	/**
	 * "Last updated" and the day the page was last changed. The words before the date are the stored ones.
	 *
	 * @param mixed $args  Unused.
	 * @param mixed $block The block.
	 * @return string|null
	 */
	public static function updated( $args, $block ) {
		$post = get_post( self::post_of( $block ) );
		if ( ! $post instanceof WP_Post ) {
			return null;
		}
		$stored = is_object( $block ) && isset( $block->parsed_block['innerHTML'] ) ? WPBun_AI_Builder_Seo_Text::plain( (string) $block->parsed_block['innerHTML'] ) : '';
		// The stored words end in the date of the day the section was added: everything before its first digit stays.
		$label = trim( (string) preg_replace( '/\d.*$/su', '', $stored ), " \t:" );
		if ( '' === $label ) {
			$label = __( 'Last updated', 'wpbun-ai-builder' );
		}
		$time = (int) get_post_modified_time( 'U', true, $post );

		return esc_html( $label ) . ' <time datetime="' . esc_attr( gmdate( 'Y-m-d', $time ) ) . '">' . esc_html( wp_date( (string) get_option( 'date_format', 'j F Y' ), $time ) ) . '</time>';
	}

	/**
	 * The h2 headings of a post that a table of contents lists, each with the id it has or gets. The section that
	 * holds the table itself is left out, so "On this page" does not list itself.
	 *
	 * @param int $post_id The post.
	 * @return array[] Each: `text`, `id`.
	 */
	public static function headings( int $post_id ): array {
		$memory = WPBun_AI_Builder_Seo_Memory::now();
		if ( isset( $memory->headings[ $post_id ] ) ) {
			return $memory->headings[ $post_id ];
		}
		$content = (string) get_post_field( 'post_content', $post_id, 'raw' );
		$out     = self::headings_of( $content );
		$queue   = array();
		foreach ( $out as $heading ) {
			$queue[ $heading['text'] ][] = $heading['id'];
		}
		$memory->headings[ $post_id ] = $out;
		$memory->queue[ $post_id ]    = $queue;

		return $out;
	}

	/**
	 * The same, from block markup. Pure but for `parse_blocks`.
	 *
	 * @param string $content Block markup.
	 * @return array[]
	 */
	public static function headings_of( string $content ): array {
		if ( false === strpos( $content, self::TOC_CLASS ) ) {
			return array();
		}
		$found = array();
		$walk  = static function ( array $blocks ) use ( &$walk, &$found ): void {
			foreach ( $blocks as $block ) {
				if ( 'core/heading' === ( $block['blockName'] ?? '' ) && 2 === (int) ( $block['attrs']['level'] ?? 2 ) ) {
					$html = (string) ( $block['innerHTML'] ?? '' );
					$text = WPBun_AI_Builder_Seo_Text::plain( $html );
					if ( '' !== $text ) {
						$found[] = array(
							'text' => $text,
							'id'   => 1 === preg_match( '/<h2\b[^>]*\sid="([^"]+)"/i', $html, $id ) ? html_entity_decode( $id[1], ENT_QUOTES, 'UTF-8' ) : '',
						);
					}
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'] );
				}
			}
		};
		foreach ( parse_blocks( $content ) as $top ) {
			// The section with the table of contents does not list its own heading.
			if ( false !== strpos( serialize_block( $top ), self::TOC_CLASS ) ) {
				continue;
			}
			$walk( array( $top ) );
		}
		$used = array();
		foreach ( $found as $heading ) {
			if ( '' !== $heading['id'] ) {
				$used[ $heading['id'] ] = true;
			}
		}
		foreach ( $found as $n => $heading ) {
			if ( '' !== $heading['id'] ) {
				continue;
			}
			$base = sanitize_title( $heading['text'] );
			$base = '' === $base || 1 === preg_match( '/^\d/', $base ) ? 'part-' . $base : $base;
			$base = substr( rtrim( $base, '-' ), 0, 60 );
			$id   = $base;
			$k    = 2;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '-' . $k++;
			}
			$used[ $id ]       = true;
			$found[ $n ]['id'] = $id;
		}

		return array_slice( $found, 0, 30 );
	}

	/**
	 * A list marked as the table of contents: its items are replaced by links to the page's headings. With no
	 * heading to list, the list is left out.
	 *
	 * @param mixed $html  The rendered list.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function contents( $html, $block ) {
		$class = is_array( $block ) && is_string( $block['attrs']['className'] ?? null ) ? ' ' . $block['attrs']['className'] . ' ' : '';
		if ( false === strpos( $class, ' ' . self::TOC_CLASS . ' ' ) || ! is_string( $html ) ) {
			return $html;
		}
		$post_id = (int) get_the_ID();
		if ( $post_id < 1 || ! is_singular() ) {
			return $html;
		}
		$headings = self::headings( $post_id );
		if ( array() === $headings ) {
			return '';
		}
		$items = '';
		foreach ( $headings as $heading ) {
			$items .= '<li><a href="#' . esc_attr( $heading['id'] ) . '">' . esc_html( $heading['text'] ) . '</a></li>';
		}
		// The list's own opening tag is kept with its classes; only what is between the tags is replaced.
		if ( 1 !== preg_match( '/^\s*(<(ul|ol)\b[^>]*>)/i', $html, $open ) ) {
			return $html;
		}

		return $open[1] . $items . '</' . strtolower( $open[2] ) . '>';
	}

	/**
	 * A heading the table of contents links to gets its id, unless it has one.
	 *
	 * @param mixed $html  The rendered heading.
	 * @param mixed $block The parsed block.
	 * @return mixed
	 */
	public static function anchor( $html, $block ) {
		if ( ! is_string( $html ) || ! is_array( $block ) || 2 !== (int) ( $block['attrs']['level'] ?? 2 ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$post_id = (int) get_the_ID();
		if ( $post_id < 1 || ! is_singular() || array() === self::headings( $post_id ) ) {
			return $html;
		}
		$text   = WPBun_AI_Builder_Text::plain( $html );
		$memory = WPBun_AI_Builder_Seo_Memory::now();
		if ( empty( $memory->queue[ $post_id ][ $text ] ) ) {
			return $html;
		}
		// The same page may be drawn more than once in a request: the ids are handed out in order, then again.
		$ids  = $memory->queue[ $post_id ][ $text ];
		$nth  = (int) ( $memory->given[ $post_id ][ $text ] ?? 0 );
		$id   = $ids[ $nth % count( $ids ) ];
		$memory->given[ $post_id ][ $text ] = $nth + 1;
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'h2' ) && null === $tags->get_attribute( 'id' ) ) {
			$tags->set_attribute( 'id', $id );

			return $tags->get_updated_html();
		}

		return $html;
	}
}
