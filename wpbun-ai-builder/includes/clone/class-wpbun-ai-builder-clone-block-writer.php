<?php
/**
 * Round 11, the site clone: one element of a snapshot as WordPress blocks. Boxes become groups, words become
 * headings, paragraphs, buttons and lists, pictures become image blocks, the header's links a navigation block.
 * The look of each block is a class of the page's style book, never an inline style. What needs a writer of its
 * own (a form, a table, a map or a video) is written by WPBun_AI_Builder_Clone_Block_Extras.
 *
 * No `core/html` block is written: what has no block is left out, and `$left` counts it.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes the blocks of one section or part.
 */
final class WPBun_AI_Builder_Clone_Block_Writer {

	/**
	 * What could not be carried over, by reason.
	 *
	 * @var array<string, int>
	 */
	public $left = array();

	/**
	 * How many blocks of each kind were written.
	 *
	 * @var array<string, int>
	 */
	public $counts = array();

	/**
	 * @var WPBun_AI_Builder_Clone_Style_Book
	 */
	public $styles;

	/**
	 * @var WPBun_AI_Builder_Clone_Media_Book
	 */
	public $media;

	/**
	 * An address of the source as it is written on the clone.
	 *
	 * @var callable
	 */
	public $link;

	/**
	 * `main`, `header` or `footer`.
	 *
	 * @var string
	 */
	private $zone;

	/**
	 * @param WPBun_AI_Builder_Clone_Style_Book $styles The stylesheet the classes go to.
	 * @param WPBun_AI_Builder_Clone_Media_Book $media  The page's pictures.
	 * @param callable                          $link   fn( string $href ): string.
	 * @param string                            $zone   `main`, `header` or `footer`.
	 */
	public function __construct( WPBun_AI_Builder_Clone_Style_Book $styles, WPBun_AI_Builder_Clone_Media_Book $media, callable $link, string $zone = 'main' ) {
		$this->styles = $styles;
		$this->media  = $media;
		$this->link   = $link;
		$this->zone   = $zone;
	}

	/**
	 * One node as blocks.
	 *
	 * @param array $node A cleaned node.
	 */
	public function node( array $node ): string {
		$m    = 'WPBun_AI_Builder_Clone_Markup';
		$node = WPBun_AI_Builder_Clone_Shapes::prepare( $node );
		switch ( $node['k'] ) {
			case 'text':
				return $this->text( $node );
			case 'img':
				return $this->image( $node, $this->media->picture( $node['src'], $node['alt'] ) );
			case 'svg':
				return $this->drawing( $node );
			case 'hr':
				$class = $this->cls( 'box', $node );
				return $this->counted( 'separator', $m::block( 'separator', array( 'className' => $class ), '<hr class="' . $m::classes( 'wp-block-separator has-alpha-channel-opacity', $class ) . '"/>' ) );
			case 'embed':
				return WPBun_AI_Builder_Clone_Block_Extras::embed( $this, $node );
			case 'form':
				return WPBun_AI_Builder_Clone_Block_Extras::form( $this, $node );
			case 'nav':
				return $this->counted( 'navigation', WPBun_AI_Builder_Clone_Nav_Block::markup( $node, $this->styles, $this->link ) );
		}

		return $this->box( $node );
	}

	/**
	 * Several nodes as blocks, one after the other.
	 *
	 * @param array[] $nodes Cleaned nodes.
	 */
	public function nodes( array $nodes ): string {
		$out = array();
		foreach ( $nodes as $node ) {
			$block = $this->node( $node );
			if ( '' !== $block ) {
				$out[] = $block;
			}
		}

		return implode( "\n", $out );
	}

	/**
	 * The classes of a node: `wpc`, the class of its styles, and its marks.
	 *
	 * @param string  $kind  The kind of block.
	 * @param array   $node  The node.
	 * @param array[] $extra More rules for its class.
	 */
	public function cls( string $kind, array $node, array $extra = array() ): string {
		$views = $node['s'];
		foreach ( $views as $v => $map ) {
			if ( isset( $map['background-image'] ) ) {
				$views[ $v ]['background-image'] = $this->media->background( $map['background-image'] );
			}
		}
		foreach ( array( 'pb' => '::before', 'pa' => '::after' ) as $key => $after ) {
			foreach ( $node[ $key ] ?? array() as $v => $map ) {
				if ( isset( $map['background-image'] ) ) {
					$map['background-image'] = $this->media->background( $map['background-image'] );
				}
				$extra[] = array( $v, ( 'button' === $kind ? ' > .wp-block-button__link' : '' ) . $after, $map );
			}
		}
		$class = $this->styles->cls( $kind, $views, $extra );

		return WPBun_AI_Builder_Clone_Markup::classes( 'wpc', $class, ...( $node['mark'] ?? array() ) );
	}

	/**
	 * Count a block and hand its markup back.
	 *
	 * @param string $kind   The kind of block.
	 * @param string $markup Its markup.
	 */
	public function counted( string $kind, string $markup ): string {
		$this->counts[ $kind ] = ( $this->counts[ $kind ] ?? 0 ) + 1;

		return $markup;
	}

	/**
	 * Count something that could not be carried over.
	 *
	 * @param string $why  The reason.
	 * @param int    $more How many.
	 */
	public function leave( string $why, int $more = 1 ): void {
		$this->left[ $why ] = ( $this->left[ $why ] ?? 0 ) + $more;
	}

	/**
	 * Words: a button, a heading or a paragraph.
	 *
	 * @param array $node The node.
	 */
	private function text( array $node ): string {
		$m    = 'WPBun_AI_Builder_Clone_Markup';
		$href = isset( $node['href'] ) ? (string) call_user_func( $this->link, $node['href'] ) : '';
		$tag  = $node['t'];
		if ( ( 'a' === $tag || 'button' === $tag ) && WPBun_AI_Builder_Clone_Shapes::is_button( $node ) ) {
			$class  = $this->cls( 'button', $node );
			$words  = $m::words( $node['runs'], $this->media, array( __CLASS__, 'no_link' ) );
			$anchor = '<a class="wp-block-button__link wp-element-button"' . ( '' !== $href ? ' href="' . $m::esc( $href ) . '"' : '' ) . '>' . $words . '</a>';

			return $this->counted(
				'button',
				$m::block(
					'buttons',
					array( 'className' => 'wpc-btns' ),
					'<div class="wp-block-buttons wpc-btns">' . $m::block( 'button', array( 'className' => $class ), '<div class="' . $m::classes( 'wp-block-button', $class ) . '">' . $anchor . '</div>' ) . '</div>'
				)
			);
		}
		$words = $m::words( $node['runs'], $this->media, $this->link, '' !== $href ? $href : ( isset( $node['wrap'] ) ? (string) call_user_func( $this->link, (string) $node['wrap'] ) : '' ) );
		if ( '' === $words ) {
			return '';
		}
		$class = $this->cls( 'text', $node );
		if ( 1 === preg_match( '/^h([1-6])$/', $tag, $found ) ) {
			$attrs = ( 2 === (int) $found[1] ? array() : array( 'level' => (int) $found[1] ) ) + array( 'className' => $class );

			return $this->counted( 'heading', $m::block( 'heading', $attrs, '<h' . $found[1] . ' class="' . $m::classes( 'wp-block-heading', $class ) . '">' . $words . '</h' . $found[1] . '>' ) );
		}

		return $this->counted( 'paragraph', $m::block( 'paragraph', array( 'className' => $class ), '<p class="' . $class . '">' . $words . '</p>' ) );
	}

	/**
	 * The link of a piece of words inside a button: none, the button is the link.
	 *
	 * @param string $href The piece's own link.
	 */
	public static function no_link( string $href ): string {
		unset( $href );

		return '';
	}

	/**
	 * A picture: an image block, or the site logo.
	 *
	 * @param array  $node The node.
	 * @param string $src  The picture's token.
	 */
	public function image( array $node, string $src ): string {
		$m = 'WPBun_AI_Builder_Clone_Markup';
		if ( ! empty( $node['logo'] ) ) {
			$class = $this->cls( 'box', $node );

			return $this->counted(
				'site-logo',
				$m::open(
					'site-logo',
					array(
						'width'     => max( 24, min( 600, (int) $node['r'][0][2] ) ),
						'className' => $class,
					),
					true
				)
			);
		}
		$node['s'][0] += array(
			'object-fit'      => $node['fit'][0] ?? 'fill',
			'object-position' => $node['fit'][1] ?? '50% 50%',
		);
		$class         = $this->cls( 'box', $node );
		$href          = isset( $node['wrap'] ) ? (string) call_user_func( $this->link, (string) $node['wrap'] ) : '';
		$img           = '<img src="' . $m::esc( $src ) . '" alt="' . $m::esc( (string) ( $node['alt'] ?? '' ) ) . '"/>';
		$inner         = '' !== $href ? '<a href="' . $m::esc( $href ) . '">' . $img . '</a>' : $img;
		$attrs         = array(
			'sizeSlug'        => 'full',
			'linkDestination' => '' !== $href ? 'custom' : 'none',
			'className'       => $class,
		);

		return $this->counted( 'image', $m::block( 'image', $attrs, '<figure class="' . $m::classes( 'wp-block-image size-full', $class ) . '">' . $inner . '</figure>' ) );
	}

	/**
	 * An inline drawing as a picture, when the sanitiser keeps it.
	 *
	 * @param array $node The node.
	 */
	private function drawing( array $node ): string {
		$src = $this->media->drawing( $node['svg'] );
		if ( null === $src ) {
			$this->leave( 'drawing' );

			return '';
		}

		return $this->image(
			$node + array(
				'alt' => '',
				'fit' => array( 'contain', '50% 50%' ),
			),
			$src
		);
	}

	/**
	 * A box: a details block, a list, a table, or a group.
	 *
	 * @param array $node The node.
	 */
	private function box( array $node ): string {
		$m = 'WPBun_AI_Builder_Clone_Markup';
		if ( isset( $node['details'] ) ) {
			return $this->details( $node );
		}
		if ( ! empty( $node['list'] ) ) {
			return $this->listing( $node );
		}
		if ( 'table' === $node['t'] ) {
			$table = WPBun_AI_Builder_Clone_Block_Extras::table( $this, $node );
			if ( '' !== $table ) {
				return $table;
			}
		}
		$inner = $this->nodes( $node['c'] ?? array() );
		$class = $this->cls( 'box', $node );
		$tag   = in_array( $node['t'], array( 'section', 'article', 'aside' ), true ) && 'main' === $this->zone ? $node['t'] : 'div';

		return $this->counted( 'group', $m::block( 'group', ( 'div' === $tag ? array() : array( 'tagName' => $tag ) ) + array( 'className' => $class ), '<' . $tag . ' class="' . $m::classes( 'wp-block-group', $class ) . '">' . $inner . '</' . $tag . '>' ) );
	}

	/**
	 * A question that opens: the summary's words, and the answer's blocks inside.
	 *
	 * @param array $node The node.
	 */
	private function details( array $node ): string {
		$m     = 'WPBun_AI_Builder_Clone_Markup';
		$open  = ! empty( $node['details']['open'] );
		$class = $this->cls( 'box', $node, WPBun_AI_Builder_Clone_Folds::summary_rules( $node['details']['chain'] ) );
		$attrs = ( $open ? array( 'showContent' => true ) : array() ) + array( 'className' => $class );

		return $this->counted(
			'details',
			$m::block( 'details', $attrs, '<details class="' . $m::classes( 'wp-block-details', $class ) . '"' . ( $open ? ' open' : '' ) . '><summary>' . $m::esc( $node['details']['summary'] ) . '</summary>' . $this->nodes( $node['details']['inner'] ) . '</details>' )
		);
	}

	/**
	 * A list of plain lines.
	 *
	 * @param array $node The node.
	 */
	private function listing( array $node ): string {
		$m     = 'WPBun_AI_Builder_Clone_Markup';
		$class = $this->cls( 'box', $node );
		$tag   = 'ol' === $node['t'] ? 'ol' : 'ul';
		$items = '';
		foreach ( $node['c'] as $item ) {
			$own    = $this->cls( 'text', WPBun_AI_Builder_Clone_Shapes::tap_line( $item ) );
			$items .= $m::block( 'list-item', array( 'className' => $own ), '<li class="' . $own . '">' . $m::words( $item['runs'], $this->media, $this->link ) . '</li>' );
		}

		return $this->counted( 'list', $m::block( 'list', ( 'ol' === $tag ? array( 'ordered' => true ) : array() ) + array( 'className' => $class ), '<' . $tag . ' class="' . $m::classes( 'wp-block-list', $class ) . '">' . $items . '</' . $tag . '>' ) );
	}
}
