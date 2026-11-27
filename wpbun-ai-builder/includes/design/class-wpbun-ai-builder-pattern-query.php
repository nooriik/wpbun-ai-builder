<?php
/**
 * The blocks WordPress fills in when a page is shown, as a pattern file writes them: the latest posts as cards,
 * core's Query Loop with its post template, page links and empty state, the date of a post, and the other blocks
 * WordPress draws itself. One of the classes WPBun_AI_Builder_Pattern hands on to.
 *
 * Uses esc_attr from WordPress (stubbed in WPBun's tests).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Query Loop and dynamic blocks of a pattern.
 */
final class WPBun_AI_Builder_Pattern_Query {

	/**
	 * The key of the section, for example `home.hero`, or ''.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * The containers (a card is a group).
	 *
	 * @var WPBun_AI_Builder_Pattern_Layout
	 */
	private $layout;

	/**
	 * The text blocks (the line for a site without posts).
	 *
	 * @var WPBun_AI_Builder_Pattern_Text
	 */
	private $text;

	/**
	 * Set up for one section.
	 *
	 * @param string                          $key    The section key, or ''.
	 * @param WPBun_AI_Builder_Pattern_Layout $layout The containers of the section.
	 * @param WPBun_AI_Builder_Pattern_Text   $text   The text blocks of the section.
	 */
	public function __construct( string $key, WPBun_AI_Builder_Pattern_Layout $layout, WPBun_AI_Builder_Pattern_Text $text ) {
		$this->key    = $key;
		$this->layout = $layout;
		$this->text   = $text;
	}

	/**
	 * The attributes that bind a block to the date of the post in view, the way the editor of WordPress 7 saves it.
	 * Without the binding the block is valid, but the editor would rewrite the comment on the first save.
	 */
	private static function date_binding(): array {
		return array(
			'metadata' => array(
				'bindings' => array(
					'datetime' => array(
						'source' => 'core/post-data',
						'args'   => array( 'field' => 'date' ),
					),
				),
			),
		);
	}

	/**
	 * The class of one part of posts() as block attributes: `className`, or nothing for a part without a class.
	 *
	 * @param array  $classes Class names by part.
	 * @param string $part    The part.
	 */
	private static function part_class( array $classes, string $part ): array {
		return isset( $classes[ $part ] ) && is_string( $classes[ $part ] ) && '' !== trim( $classes[ $part ] ) ? array( 'className' => trim( $classes[ $part ] ) ) : array();
	}

	/**
	 * The site's latest posts as cards: core's Query Loop with a post template (picture, date, linked title,
	 * summary) and a line for a site without posts. WordPress fills in the posts; the customer changes the number,
	 * the order and the parts of a card in the editor, as for any Query Loop.
	 *
	 * @param array  $classes Class names by part: `query`, `list` (the row of cards), `card`, `image`, `date`,
	 *                        `title`, `excerpt`, `empty`. A part without a class gets none.
	 * @param int    $count   How many posts, 1 to 12.
	 * @param string $empty   The line shown while the site has no posts ('' for none).
	 * @param int    $level   The heading level of a post's title, 2 to 4.
	 */
	public function posts( array $classes = array(), int $count = 3, string $empty = '', int $level = 3 ): string {
		$query = array(
			'queryId' => 21,
			'query'   => array(
				'perPage'  => max( 1, min( 12, $count ) ),
				'pages'    => 0,
				'offset'   => 0,
				'postType' => 'post',
				'order'    => 'desc',
				'orderBy'  => 'date',
				'author'   => '',
				'search'   => '',
				'exclude'  => array(),
				'sticky'   => '',
				'inherit'  => false,
			),
		) + self::part_class( $classes, 'query' );

		$inner = array(
			WPBun_AI_Builder_Blocks::open( 'post-template', self::part_class( $classes, 'list' ) ) . "\n" . $this->post_card( $classes, $level ) . "\n" . WPBun_AI_Builder_Blocks::close( 'post-template' ),
		);
		if ( '' !== trim( $empty ) ) {
			$inner[] = WPBun_AI_Builder_Blocks::open( 'query-no-results' ) . "\n" . $this->text->text( trim( $empty ), self::part_class( $classes, 'empty' )['className'] ?? '' ) . "\n" . WPBun_AI_Builder_Blocks::close( 'query-no-results' );
		}

		return WPBun_AI_Builder_Blocks::open( 'query', $query ) . "\n"
			. '<div class="' . esc_attr( trim( 'wp-block-query ' . ( $query['className'] ?? '' ) ) ) . '">' . WPBun_AI_Builder_Pattern_Layout::join( $inner ) . '</div>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'query' );
	}

	/**
	 * One card of posts(): the picture, the date, the linked title and the summary of a post, in a group.
	 *
	 * @param array $classes Class names by part.
	 * @param int   $level   The heading level of the title, 2 to 4.
	 */
	private function post_card( array $classes, int $level ): string {
		return $this->layout->group(
			self::part_class( $classes, 'card' )['className'] ?? '',
			array(
				WPBun_AI_Builder_Blocks::open(
					'post-featured-image',
					array(
						'isLink'      => true,
						'aspectRatio' => '3/2',
					) + self::part_class( $classes, 'image' ),
					true
				),
				WPBun_AI_Builder_Blocks::open( 'post-date', self::date_binding() + self::part_class( $classes, 'date' ), true ),
				WPBun_AI_Builder_Blocks::open(
					'post-title',
					array(
						'level'  => max( 2, min( 4, $level ) ),
						'isLink' => true,
					) + self::part_class( $classes, 'title' ),
					true
				),
				WPBun_AI_Builder_Blocks::open( 'post-excerpt', array( 'excerptLength' => 24 ) + self::part_class( $classes, 'excerpt' ), true ),
			)
		);
	}

	/**
	 * A block WordPress draws itself: the title of the post in view, its content, the search field, the list of
	 * categories. Returns '' for a block that is not on the list (WPBun_AI_Builder_Pattern::DYNAMIC).
	 *
	 * @param string $name  Block name without `core/`.
	 * @param array  $attrs Block attributes.
	 * @param string $class Class names.
	 */
	public function dynamic( string $name, array $attrs = array(), string $class = '' ): string {
		if ( ! in_array( $name, WPBun_AI_Builder_Pattern::DYNAMIC, true ) ) {
			return '';
		}
		if ( '' !== trim( $class ) ) {
			$attrs['className'] = trim( $class );
		}

		return WPBun_AI_Builder_Blocks::open( $name, $attrs, true );
	}

	/**
	 * The date of the post in view, written the way the editor of WordPress 7 saves it.
	 *
	 * @param string $class Class names.
	 */
	public function post_date( string $class = '' ): string {
		$attrs = self::date_binding();
		if ( '' !== trim( $class ) ) {
			$attrs['className'] = trim( $class );
		}

		return WPBun_AI_Builder_Blocks::open( 'post-date', $attrs, true );
	}

	/**
	 * A number for a Query Loop that is the same for the same section and differs between sections, so two lists on
	 * one page each keep their own page number in the address.
	 *
	 * @param string $salt What tells this list from another one of the same section.
	 */
	public function query_id( string $salt = '' ): int {
		return 100 + (int) ( abs( crc32( $this->key . '|' . $salt ) ) % 8900 );
	}

	/**
	 * Core's Query Loop: a list WordPress fills with posts, pages or the entries of a content type.
	 *
	 * @param array    $args     `type` (post type), `count` (1 to 24), `order` (asc, desc), `order_by` (date, title,
	 *                           menu_order, modified), `offset`, `terms` (taxonomy => term ids), `parents` (page ids),
	 *                           `inherit` (true in a template: the posts of the address in view), `exclude_current`
	 *                           (true to leave the post in view out), `id` (the list's number on the page).
	 * @param string[] $children The blocks inside: post_template(), pagination(), no_results().
	 * @param string   $class    Class names.
	 */
	public function query( array $args, array $children, string $class = '' ): string {
		$type  = isset( $args['type'] ) && is_string( $args['type'] ) && 1 === preg_match( '/^[a-z][a-z0-9_-]{0,19}$/', $args['type'] ) ? $args['type'] : 'post';
		$query = array(
			'perPage'  => max( 1, min( 24, (int) ( $args['count'] ?? 6 ) ) ),
			'pages'    => 0,
			'offset'   => max( 0, min( 100, (int) ( $args['offset'] ?? 0 ) ) ),
			'postType' => $type,
			'order'    => 'asc' === ( $args['order'] ?? 'desc' ) ? 'asc' : 'desc',
			'orderBy'  => in_array( $args['order_by'] ?? 'date', array( 'date', 'title', 'menu_order', 'modified' ), true ) ? (string) ( $args['order_by'] ?? 'date' ) : 'date',
			'author'   => '',
			'search'   => '',
			'exclude'  => array(),
			'sticky'   => '',
			'inherit'  => ! empty( $args['inherit'] ),
		);
		$terms = array();
		foreach ( is_array( $args['terms'] ?? null ) ? $args['terms'] : array() as $taxonomy => $ids ) {
			$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
			if ( is_string( $taxonomy ) && 1 === preg_match( '/^[a-z][a-z0-9_-]{0,31}$/', $taxonomy ) && array() !== $ids ) {
				$terms[ $taxonomy ] = array_slice( $ids, 0, 10 );
			}
		}
		if ( array() !== $terms ) {
			$query['taxQuery'] = array( 'include' => $terms );
		}
		$parents = array_values( array_filter( array_map( 'intval', (array) ( $args['parents'] ?? array() ) ) ) );
		if ( array() !== $parents ) {
			$query['parents'] = array_slice( $parents, 0, 10 );
		}
		if ( ! empty( $args['exclude_current'] ) ) {
			$query['excludeCurrent'] = true;
		}
		$attrs = array(
			'queryId' => max( 1, (int) ( $args['id'] ?? $this->query_id() ) ),
			'query'   => $query,
		);
		if ( '' !== trim( $class ) ) {
			$attrs['className'] = trim( $class );
		}

		return WPBun_AI_Builder_Blocks::open( 'query', $attrs ) . "\n"
			. '<div class="' . esc_attr( trim( 'wp-block-query ' . $class ) ) . '">' . WPBun_AI_Builder_Pattern_Layout::join( $children ) . '</div>' . "\n"
			. WPBun_AI_Builder_Blocks::close( 'query' );
	}

	/**
	 * What a Query Loop repeats for every post it finds.
	 *
	 * @param string[] $children The blocks of one post.
	 * @param string   $class    Class names of the list.
	 */
	public function post_template( array $children, string $class = '' ): string {
		return WPBun_AI_Builder_Blocks::open( 'post-template', '' === trim( $class ) ? array() : array( 'className' => trim( $class ) ) ) . "\n"
			. WPBun_AI_Builder_Pattern_Layout::join( $children ) . "\n"
			. WPBun_AI_Builder_Blocks::close( 'post-template' );
	}

	/**
	 * The page links under a Query Loop: previous, the page numbers, next.
	 *
	 * @param string $class Class names.
	 */
	public function pagination( string $class = '' ): string {
		return WPBun_AI_Builder_Blocks::open( 'query-pagination', '' === trim( $class ) ? array() : array( 'className' => trim( $class ) ) ) . "\n"
			. WPBun_AI_Builder_Pattern_Layout::join(
				array(
					WPBun_AI_Builder_Blocks::open( 'query-pagination-previous', array(), true ),
					WPBun_AI_Builder_Blocks::open( 'query-pagination-numbers', array(), true ),
					WPBun_AI_Builder_Blocks::open( 'query-pagination-next', array(), true ),
				)
			) . "\n"
			. WPBun_AI_Builder_Blocks::close( 'query-pagination' );
	}

	/**
	 * What a Query Loop shows when it finds nothing.
	 *
	 * @param string[] $children Block markup.
	 */
	public function no_results( array $children ): string {
		$inner = WPBun_AI_Builder_Pattern_Layout::join( $children );

		return '' === $inner ? '' : WPBun_AI_Builder_Blocks::open( 'query-no-results' ) . "\n" . $inner . "\n" . WPBun_AI_Builder_Blocks::close( 'query-no-results' );
	}
}
