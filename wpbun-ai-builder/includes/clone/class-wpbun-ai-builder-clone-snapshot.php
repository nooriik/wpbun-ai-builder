<?php
/**
 * Round 11, the site clone: the snapshot the capture made of a page, checked. It was made in the owner's browser
 * from a page of somebody's website and posted here, so nothing of it is believed: the shape is rebuilt node by
 * node, texts are cut and kept as plain text, addresses must be http(s), mailto or tel, and every style goes
 * through WPBun_AI_Builder_Clone_Css::value(). The format is in docs/wordpress-builder/round-11-clone.md.
 *
 * A node after clean(): `k` (box, text, img, svg, embed, form, hr, nav), `t` (tag), `s` (one map of styles per
 * width), `r` (one box per width), and by kind `c`, `runs`, `src`, `alt`, `svg`, `form`, `items`, `href`.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The cleaner of a snapshot.
 */
final class WPBun_AI_Builder_Clone_Snapshot {

	const NODES = 4500;

	const DEPTH = 48;

	const BYTES = 6000000;

	const KINDS = array( 'box', 'text', 'img', 'svg', 'embed', 'form', 'hr', 'nav' );

	const TAGS = array(
		'div', 'section', 'article', 'aside', 'header', 'footer', 'main', 'nav', 'ul', 'ol', 'li', 'a', 'button', 'span', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
		'figure', 'figcaption', 'blockquote', 'details', 'summary', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'img', 'picture', 'svg', 'iframe', 'video', 'form', 'hr', 'label',
		'strong', 'em', 'b', 'i', 'small', 'address', 'dl', 'dt', 'dd', 'time', 'cite', 'body', '#text', 'fieldset', 'legend', 'pre', 'code', 'mark', 'u', 'sup', 'sub', 'abbr',
	);

	/**
	 * How many nodes were kept so far.
	 *
	 * @var int
	 */
	private $nodes = 0;

	/**
	 * How many widths the snapshot was read at.
	 *
	 * @var int
	 */
	private $views;

	/**
	 * @param int $views How many widths.
	 */
	private function __construct( int $views ) {
		$this->views = $views;
	}

	/**
	 * A snapshot with nothing in it but what the converter reads, or null when it is not one.
	 *
	 * @param mixed $raw What arrived.
	 * @return array|null header, sections, footer, page, fonts, dropped, fixedHeader.
	 */
	public static function clean( $raw ) {
		if ( ! is_array( $raw ) || ! is_array( $raw['page'] ?? null ) ) {
			return null;
		}
		$views = count( is_array( $raw['page']['widths'] ?? null ) ? $raw['page']['widths'] : array() );
		if ( $views < 1 || $views > 4 ) {
			return null;
		}
		$self = new self( $views );
		$out  = array(
			'header'   => array(),
			'sections' => array(),
			'footer'   => array(),
		);
		foreach ( array_keys( $out ) as $zone ) {
			foreach ( array_slice( is_array( $raw[ $zone ] ?? null ) ? array_values( $raw[ $zone ] ) : array(), 0, 60 ) as $node ) {
				$clean = $self->node( $node, 0 );
				if ( null !== $clean ) {
					$out[ $zone ][] = $clean;
				}
			}
		}
		$page        = $raw['page'];
		$ground      = WPBun_AI_Builder_Clone_Css::value( 'background-color', is_string( $page['background'] ?? null ) ? $page['background'] : '' );
		$out['page'] = array(
			'url'         => WPBun_AI_Builder_Clone_Snapshot_Parts::address( $page['url'] ?? '' ),
			'title'       => WPBun_AI_Builder_Clone_Snapshot_Parts::line( $page['title'] ?? '', 200 ),
			'description' => WPBun_AI_Builder_Clone_Snapshot_Parts::line( $page['description'] ?? '', 400 ),
			'h1'          => WPBun_AI_Builder_Clone_Snapshot_Parts::line( $page['h1'] ?? '', 200 ),
			'icon'        => WPBun_AI_Builder_Clone_Snapshot_Parts::address( $page['icon'] ?? '', false ),
			'lang'        => 1 === preg_match( '/^[A-Za-z-]{2,12}$/', is_string( $page['lang'] ?? null ) ? $page['lang'] : '' ) ? (string) $page['lang'] : '',
			'background'  => null === $ground ? '' : $ground,
			'heights'     => array_map( 'intval', array_slice( array_values( (array) ( $page['heights'] ?? array() ) ), 0, $views ) ),
			'widths'      => array_map( 'intval', array_slice( array_values( (array) $page['widths'] ), 0, $views ) ),
		);
		$out['fonts']   = WPBun_AI_Builder_Clone_Snapshot_Parts::fonts( $raw['fonts'] ?? null );
		$out['dropped'] = array();
		foreach ( array_slice( array_filter( (array) ( $raw['dropped'] ?? array() ), 'is_string' ), 0, 60 ) as $dropped ) {
			$out['dropped'][] = WPBun_AI_Builder_Clone_Snapshot_Parts::line( $dropped, 90 );
		}
		$out['fixedHeader'] = ! empty( $raw['fixedHeader'] );

		return $out;
	}

	/**
	 * One node, or null when it is not kept.
	 *
	 * @param mixed $raw   What arrived.
	 * @param int   $depth How deep it is.
	 * @return array|null
	 */
	private function node( $raw, int $depth ) {
		if ( ! is_array( $raw ) || $depth > self::DEPTH || ++$this->nodes > self::NODES || ! in_array( $raw['k'] ?? '', self::KINDS, true ) ) {
			return null;
		}
		$kind = $raw['k'];
		$node = array(
			'k' => $kind,
			't' => is_string( $raw['t'] ?? null ) && in_array( $raw['t'], self::TAGS, true ) ? $raw['t'] : 'div',
			's' => $this->styles( $raw['s'] ?? null ),
			'r' => $this->boxes( $raw['r'] ?? null ),
		);
		foreach ( array( 'pb', 'pa' ) as $pseudo ) {
			if ( is_array( $raw[ $pseudo ] ?? null ) ) {
				$node[ $pseudo ] = $this->styles( $raw[ $pseudo ], true );
			}
		}
		if ( is_string( $raw['id'] ?? null ) && 1 === preg_match( '/^[A-Za-z][\w-]{0,60}$/', $raw['id'] ) ) {
			$node['id'] = $raw['id'];
		}
		$href = WPBun_AI_Builder_Clone_Snapshot_Parts::address( $raw['href'] ?? '', true, true );
		if ( '' !== $href ) {
			$node['href'] = $href;
		}
		if ( ! empty( $raw['open'] ) ) {
			$node['open'] = true;
		}
		foreach ( array( 'sum', 'panel' ) as $key ) {
			if ( is_string( $raw[ $key ] ?? null ) && 1 === preg_match( '/^[\w:.-]{1,80}$/', $raw[ $key ] ) ) {
				$node[ $key ] = $raw[ $key ];
			}
		}

		return 'box' === $kind ? $this->box( $node, $raw, $depth ) : $this->leaf( $node, $raw );
	}

	/**
	 * A node that is not a box, by its kind.
	 *
	 * @param array $node What is kept so far.
	 * @param array $raw  What arrived.
	 * @return array|null
	 */
	private function leaf( array $node, array $raw ) {
		$parts = 'WPBun_AI_Builder_Clone_Snapshot_Parts';
		switch ( $node['k'] ) {
			case 'text':
				$node['runs'] = $parts::runs( $raw['runs'] ?? null );
				foreach ( array( 'span', 'rows' ) as $key ) {
					if ( isset( $raw[ $key ] ) && is_numeric( $raw[ $key ] ) && $raw[ $key ] > 1 && $raw[ $key ] < 40 ) {
						$node[ $key ] = (int) $raw[ $key ];
					}
				}
				return array() === $node['runs'] ? null : $node;
			case 'img':
				$node['src'] = $parts::address( $raw['src'] ?? '', false );
				$node['alt'] = $parts::line( $raw['alt'] ?? '', 300 );
				$node['fit'] = $this->fit( $raw['fit'] ?? null );
				return '' === $node['src'] ? null : $node;
			case 'svg':
				return is_string( $raw['svg'] ?? null ) && strlen( $raw['svg'] ) <= 30000 ? $node + array( 'svg' => $raw['svg'] ) : null;
			case 'embed':
				return $node + array(
					'src'    => $parts::address( $raw['src'] ?? '', false ),
					'poster' => $parts::address( $raw['poster'] ?? '', false ),
					'title'  => $parts::line( $raw['title'] ?? '', 120 ),
				);
			case 'form':
				return $node + array( 'form' => $parts::form( $raw['form'] ?? null ) );
			case 'nav':
				$look = array();
				foreach ( array_slice( is_array( $raw['link'] ?? null ) ? $raw['link'] : array(), 0, 8, true ) as $prop => $value ) {
					if ( is_string( $value ) && '' !== $value ) {
						$look[ $prop ] = $value;
					}
				}
				return $node + array(
					'items' => $parts::items( $raw['items'] ?? null ),
					'gap'   => max( 0, min( 80, (int) ( $raw['gap'] ?? 24 ) ) ),
					'link'  => $look,
				);
		}

		return $node;
	}

	/**
	 * A box with its children.
	 *
	 * @param array $node  What is kept so far.
	 * @param array $raw   What arrived.
	 * @param int   $depth How deep it is.
	 */
	private function box( array $node, array $raw, int $depth ): array {
		$node['c'] = array();
		foreach ( array_slice( is_array( $raw['c'] ?? null ) ? array_values( $raw['c'] ) : array(), 0, 400 ) as $child ) {
			$clean = $this->node( $child, $depth + 1 );
			if ( null !== $clean ) {
				$node['c'][] = $clean;
			}
		}
		if ( ! empty( $raw['details'] ) ) {
			$node['details'] = true;
		}
		if ( is_array( $raw['slider'] ?? null ) && 2 === count( $raw['slider'] ) ) {
			$node['slider'] = array( (int) $raw['slider'][0], (int) $raw['slider'][1] );
		}
		foreach ( array( 'span', 'rows' ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_numeric( $raw[ $key ] ) && $raw[ $key ] > 1 && $raw[ $key ] < 40 ) {
				$node[ $key ] = (int) $raw[ $key ];
			}
		}

		return $node;
	}

	/**
	 * The styles of a node, one map per width.
	 *
	 * @param mixed $raw    What arrived.
	 * @param bool  $pseudo Whether these are the styles of a `::before` or `::after`.
	 * @return array[]
	 */
	private function styles( $raw, bool $pseudo = false ): array {
		$out = array();
		for ( $v = 0; $v < $this->views; $v++ ) {
			$map = array();
			foreach ( array_slice( is_array( $raw ) && is_array( $raw[ $v ] ?? null ) ? $raw[ $v ] : array(), 0, 120, true ) as $prop => $value ) {
				if ( ! is_string( $prop ) || ! is_string( $value ) ) {
					continue;
				}
				if ( $pseudo && 'content' === $prop ) {
					$map['content'] = '"' . preg_replace( '/[^\p{L}\p{N} .,:;!?&%+*\x{2013}\x{2014}\x{2022}\x{2192}\x{203A}\x{00BB}\x{2713}\x{2605}-]/u', '', WPBun_AI_Builder_Clone_Snapshot_Parts::cut( WPBun_AI_Builder_Clone_Snapshot_Parts::scrub( $value ), 80 ) ) . '"';
					continue;
				}
				$clean = WPBun_AI_Builder_Clone_Css::value( $prop, $value );
				if ( null !== $clean ) {
					$map[ $prop ] = $clean;
				}
			}
			$out[] = $map;
		}

		return $out;
	}

	/**
	 * The boxes of a node, one per width: x, y, width, height.
	 *
	 * @param mixed $raw What arrived.
	 * @return array[]
	 */
	private function boxes( $raw ): array {
		$out = array();
		for ( $v = 0; $v < $this->views; $v++ ) {
			$box   = is_array( $raw ) && is_array( $raw[ $v ] ?? null ) ? array_values( $raw[ $v ] ) : array();
			$out[] = array( (int) ( $box[0] ?? 0 ), (int) ( $box[1] ?? 0 ), max( 0, (int) ( $box[2] ?? 0 ) ), max( 0, (int) ( $box[3] ?? 0 ) ) );
		}

		return $out;
	}

	/**
	 * How a picture fills its box, and where it is held.
	 *
	 * @param mixed $raw What arrived.
	 */
	private function fit( $raw ): array {
		$fit = is_array( $raw ) && in_array( $raw[0] ?? '', array( 'cover', 'contain', 'fill', 'none', 'scale-down' ), true ) ? $raw[0] : 'fill';
		$at  = is_array( $raw ) && is_string( $raw[1] ?? null ) ? WPBun_AI_Builder_Clone_Css::value( 'object-position', $raw[1] ) : null;

		return array( $fit, null === $at ? '50% 50%' : $at );
	}
}
