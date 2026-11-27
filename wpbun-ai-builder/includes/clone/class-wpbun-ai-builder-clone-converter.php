<?php
/**
 * Round 11, the site clone: a checked snapshot of one page as block markup and a scoped stylesheet. No model is
 * asked and nothing is sent anywhere: this runs on the owner's own site. Each section of the source becomes one
 * group with the classes `wpbun-clone wpc-sec wpc-sec-<n>`; the header and the footer are converted the same way,
 * for the site's two template parts. page() adds what the build keeps with a page: its files, fonts and counts.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Converts a snapshot.
 */
final class WPBun_AI_Builder_Clone_Converter {

	/**
	 * Blocks and styles of a snapshot.
	 *
	 * @param array                             $snapshot WPBun_AI_Builder_Clone_Snapshot::clean().
	 * @param WPBun_AI_Builder_Clone_Link_Map   $links    The clone's links.
	 * @param WPBun_AI_Builder_Clone_Media_Book $media    The page's pictures.
	 * @param WPBun_AI_Builder_Clone_Font_Plan  $fonts    The page's fonts, or null to write families as they are.
	 * @param bool                              $parts    Also convert the header and the footer (the home page).
	 * @return array content, css, header, footer (each content, css, or null), counts, left.
	 */
	public static function convert( array $snapshot, WPBun_AI_Builder_Clone_Link_Map $links, WPBun_AI_Builder_Clone_Media_Book $media, $fonts = null, bool $parts = false ): array {
		$book     = 'WPBun_AI_Builder_Clone_Style_Book';
		$family   = null === $fonts ? null : array( $fonts, 'family' );
		$link     = array( $links, 'to' );
		$sections = array();
		$out      = array(
			'header' => null,
			'footer' => null,
			'counts' => array(),
			'left'   => array(),
		);
		$ground   = (string) ( $snapshot['page']['background'] ?? '' );
		$ground   = '' !== $ground && 'rgba(0, 0, 0, 0)' !== $ground ? $book::SCOPE . '.wpc-sec{background-color:' . $ground . "}\n" : '';
		foreach ( $snapshot['sections'] as $index => $node ) {
			$styles     = new $book( $family );
			$writer     = new WPBun_AI_Builder_Clone_Block_Writer( $styles, $media, $link, 'main' );
			$sections[] = array(
				'blocks' => self::wrap( 'section', 'wpbun-clone wpc-sec wpc-sec-' . ( $index + 1 ), $writer->node( $node ) ),
				'css'    => $styles->css(),
			);
			self::add( $out['counts'], $writer->counts );
			self::add( $out['left'], $writer->left );
		}
		$out += self::assemble( $sections, $ground );
		foreach ( $parts ? array( 'header', 'footer' ) : array() as $zone ) {
			if ( array() === $snapshot[ $zone ] ) {
				continue;
			}
			$styles       = new $book( $family );
			$writer       = new WPBun_AI_Builder_Clone_Block_Writer( $styles, $media, $link, $zone );
			$over         = 'header' === $zone && ! empty( $snapshot['fixedHeader'] ) ? ' wpc-over' : '';
			$out[ $zone ] = array(
				'content' => self::wrap( 'div', 'wpbun-clone wpc-part-' . $zone . $over, $writer->nodes( WPBun_AI_Builder_Clone_Logo::mark( $snapshot[ $zone ], $links ) ) ),
				'css'     => $styles->css(),
			);
			self::add( $out['counts'], $writer->counts );
			self::add( $out['left'], $writer->left );
		}

		return $out;
	}

	/**
	 * The page from its sections: the markup in order, and one stylesheet in which a rule stands once.
	 *
	 * @param array[] $sections Each blocks, css.
	 * @param string  $ground   The rule of the page's background, or ''.
	 * @return array content, css.
	 */
	public static function assemble( array $sections, string $ground = '' ): array {
		$base  = array();
		$media = array();
		foreach ( $sections as $section ) {
			$query = 0;
			foreach ( explode( "\n", $section['css'] ) as $line ) {
				if ( 1 === preg_match( '/^@media \(max-width:(\d+)px\)\{$/', $line, $m ) ) {
					$query = (int) $m[1];
				} elseif ( '}' === $line ) {
					$query = 0;
				} elseif ( '' !== $line && 0 === $query ) {
					$base[ $line ] = true;
				} elseif ( '' !== $line ) {
					$media[ $query ][ $line ] = true;
				}
			}
		}
		krsort( $media );
		$css = $ground . implode( "\n", array_keys( $base ) ) . "\n";
		foreach ( $media as $width => $lines ) {
			$css .= '@media (max-width:' . $width . "px){\n" . implode( "\n", array_keys( $lines ) ) . "\n}\n";
		}

		return array(
			'content' => implode( "\n\n", array_column( $sections, 'blocks' ) ),
			'css'     => $css,
		);
	}

	/**
	 * Add counts to counts.
	 *
	 * @param array $into The sum.
	 * @param array $more What is added.
	 */
	private static function add( array &$into, array $more ): void {
		foreach ( $more as $kind => $count ) {
			$into[ $kind ] = ( $into[ $kind ] ?? 0 ) + $count;
		}
	}

	/**
	 * The group around a section or a part: full width, carrying the scope class.
	 *
	 * @param string $tag   `section` or `div`.
	 * @param string $class Its classes.
	 * @param string $inner Its blocks.
	 */
	public static function wrap( string $tag, string $class, string $inner ): string {
		$attrs = ( 'div' === $tag ? array() : array( 'tagName' => $tag ) ) + array(
			'align'     => 'full',
			'className' => $class,
		);

		return WPBun_AI_Builder_Clone_Markup::block( 'group', $attrs, '<' . $tag . ' class="wp-block-group alignfull ' . $class . '">' . $inner . '</' . $tag . '>' );
	}

	/**
	 * One page as the build keeps it: blocks, styles, the list of its files, its fonts and what was counted.
	 *
	 * @param array    $snapshot A cleaned snapshot.
	 * @param string   $root     The source's root address.
	 * @param string   $path     The page's path, '' for the home page.
	 * @param string[] $paths    The paths of every page the clone knows.
	 * @return array
	 */
	public static function page( array $snapshot, string $root, string $path, array $paths ): array {
		$parts = '' === $path;
		$media = new WPBun_AI_Builder_Clone_Media_Book();
		$fonts = new WPBun_AI_Builder_Clone_Font_Plan(
			$snapshot['fonts']['faces'] ?? array(),
			static function ( string $url ): bool {
				return 1 === preg_match( '#^https?://#', $url );
			}
		);
		$links = new WPBun_AI_Builder_Clone_Link_Map( $root, array_merge( array( '/' ), $paths ) );
		$made  = self::convert( $snapshot, $links, $media, $fonts, $parts );
		$files = array();
		foreach ( $media->items() as $item ) {
			$files[] = array(
				'key'    => $item['key'],
				'kind'   => $item['kind'],
				'alt'    => WPBun_AI_Builder_Clone_Snapshot_Parts::cut( $item['alt'], 200 ),
				'source' => $item['source'],
				'svg'    => $item['svg'] ?? '',
			);
		}
		$icon = (string) ( $snapshot['page']['icon'] ?? '' );
		$logo = $parts ? WPBun_AI_Builder_Clone_Logo::source( array_merge( $snapshot['header'], $snapshot['footer'] ), $links ) : '';
		if ( $parts && '' !== $icon ) {
			$files[] = array(
				'key'    => sha1( $icon ),
				'kind'   => 'image',
				'alt'    => '',
				'source' => $icon,
				'svg'    => '',
			);
		}

		return array(
			'path'        => $path,
			'title'       => $snapshot['page']['title'],
			'description' => $snapshot['page']['description'],
			'content'     => $made['content'],
			'css'         => $made['css'],
			'header'      => $made['header'],
			'footer'      => $made['footer'],
			'media'       => $files,
			'fonts'       => $fonts->faces(),
			'mapped'      => $fonts->mapped,
			'icon'        => $parts && '' !== $icon ? sha1( $icon ) : '',
			'logo'        => '' !== $logo ? sha1( $logo ) : '',
			'counts'      => $made['counts'],
			'left'        => $made['left'] + array( 'drawings_refused' => $media->refused ),
			'dropped'     => array_slice( $snapshot['dropped'], 0, 20 ),
			'heights'     => $snapshot['page']['heights'] ?? array(),
		);
	}
}
