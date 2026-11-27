<?php
/**
 * Round 11, the site clone: the elements that are not words, pictures or boxes. A map or a video has no block of
 * its own here: its place is kept, with a link to it. A form of the source becomes the plugin's own contact form.
 * A table becomes a table block.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Forms, tables, maps and videos of a snapshot.
 */
final class WPBun_AI_Builder_Clone_Block_Extras {

	/**
	 * A map or a video: its place, with a link to it.
	 *
	 * @param WPBun_AI_Builder_Clone_Block_Writer $writer The writer.
	 * @param array                               $node   The node.
	 */
	public static function embed( WPBun_AI_Builder_Clone_Block_Writer $writer, array $node ): string {
		$m = 'WPBun_AI_Builder_Clone_Markup';
		$writer->leave( 'embed' );
		$src          = (string) ( $node['src'] ?? '' );
		$map          = false !== strpos( $src, 'google.com/maps' ) || false !== strpos( $src, 'openstreetmap' );
		$box          = $node;
		$box['s'][0] += array(
			'display'          => 'flex',
			'align-items'      => 'center',
			'justify-content'  => 'center',
			'background-color' => 'rgba(127, 127, 127, 0.12)',
		);
		$class        = $writer->cls( 'box', $box );
		$words        = '' !== $src ? '<a href="' . $m::esc( $src ) . '">' . ( $map ? 'Open the map' : 'Open the video' ) . '</a>' : $m::esc( (string) ( $node['title'] ?? '' ) );
		if ( '' === $words ) {
			return '';
		}

		return $writer->counted(
			'group',
			$m::block( 'group', array( 'className' => $class ), '<div class="' . $m::classes( 'wp-block-group', $class ) . '">' . $m::block( 'paragraph', array( 'className' => 'wpc' ), '<p class="wpc">' . $words . '</p>' ) . '</div>' )
		);
	}

	/**
	 * A form of the source: the plugin's own contact form in its place.
	 *
	 * @param WPBun_AI_Builder_Clone_Block_Writer $writer The writer.
	 * @param array                               $node   The node.
	 */
	public static function form( WPBun_AI_Builder_Clone_Block_Writer $writer, array $node ): string {
		$m = 'WPBun_AI_Builder_Clone_Markup';
		$writer->leave( 'form fields', count( $node['form']['fields'] ?? array() ) );
		$box = $node;
		foreach ( $box['s'] as $v => $map ) {
			$box['s'][ $v ] = array_diff_key( $map, array_flip( array( 'display', 'flex-direction', 'grid-template-columns', 'grid-template-rows', 'height', 'min-height', 'max-height' ) ) );
		}
		$class = $writer->cls( 'box', $box );

		return $writer->counted( 'contact-form', $m::block( 'group', array( 'className' => $class ), '<div class="' . $m::classes( 'wp-block-group', $class ) . '">' . $m::open( 'wpbun/contact-form', array(), true ) . '</div>' ) );
	}

	/**
	 * A table as a table block, or '' when it is not a plain table of words (a table that holds pictures, buttons
	 * or boxes stays a group of groups, as before).
	 *
	 * @param WPBun_AI_Builder_Clone_Block_Writer $writer The writer.
	 * @param array                               $node   The node.
	 */
	public static function table( WPBun_AI_Builder_Clone_Block_Writer $writer, array $node ): string {
		$m     = 'WPBun_AI_Builder_Clone_Markup';
		$parts = array(
			'thead' => array(),
			'tbody' => array(),
			'tfoot' => array(),
		);
		$look  = array();
		foreach ( $node['c'] ?? array() as $child ) {
			$rows = 'tr' === $child['t'] ? array( $child ) : ( in_array( $child['t'], array( 'thead', 'tbody', 'tfoot' ), true ) ? ( $child['c'] ?? array() ) : null );
			if ( null === $rows ) {
				if ( 'caption' === $child['t'] ) {
					continue;
				}
				return '';
			}
			foreach ( $rows as $row ) {
				$cells = 'tr' === $row['t'] ? self::cells( $writer, $row, $look ) : null;
				if ( null === $cells ) {
					return '';
				}
				$parts[ isset( $parts[ $child['t'] ] ) ? $child['t'] : 'tbody' ][] = '<tr>' . $cells . '</tr>';
			}
		}
		if ( array() === $parts['tbody'] && array() === $parts['thead'] ) {
			return '';
		}
		$extra = array( array( 0, ' table', array( 'width' => '100%', 'border-collapse' => 'collapse' ) ) );
		foreach ( $look as $tag => $views ) {
			foreach ( $views as $v => $map ) {
				$extra[] = array( $v, ' ' . $tag, array_diff_key( $map, array_flip( array( 'display', 'width', 'height', 'min-width', 'max-width' ) ) ) );
			}
		}
		$box = $node;
		foreach ( $box['s'] as $v => $map ) {
			$box['s'][ $v ] = array( 'display' => 'block' ) + array_diff_key( $map, array_flip( array( 'display', 'border-collapse', 'border-spacing', 'height' ) ) );
		}
		$class = $writer->cls( 'box', $box, $extra );
		$html  = '';
		foreach ( $parts as $tag => $rows ) {
			$html .= array() === $rows ? '' : '<' . $tag . '>' . implode( '', $rows ) . '</' . $tag . '>';
		}

		return $writer->counted( 'table', $m::block( 'table', array( 'hasFixedLayout' => false, 'className' => $class ), '<figure class="' . $m::classes( 'wp-block-table', $class ) . '"><table>' . $html . '</table></figure>' ) );
	}

	/**
	 * The cells of a table's row as HTML, or null when a cell holds more than words.
	 *
	 * @param WPBun_AI_Builder_Clone_Block_Writer $writer The writer.
	 * @param array                               $row    The row.
	 * @param array                               $look   By reference: the styles of the first `td` and `th`.
	 * @return string|null
	 */
	private static function cells( WPBun_AI_Builder_Clone_Block_Writer $writer, array $row, array &$look ) {
		$m    = 'WPBun_AI_Builder_Clone_Markup';
		$html = '';
		foreach ( $row['c'] ?? array() as $cell ) {
			if ( ! in_array( $cell['t'], array( 'td', 'th' ), true ) ) {
				return null;
			}
			$words = array();
			foreach ( 'text' === $cell['k'] ? array( $cell ) : ( $cell['c'] ?? array() ) as $piece ) {
				if ( 'text' !== $piece['k'] ) {
					return null;
				}
				$words[] = $m::words( $piece['runs'], $writer->media, $writer->link );
			}
			if ( 'text' !== $cell['k'] && 'box' !== $cell['k'] ) {
				return null;
			}
			$look[ $cell['t'] ] = $look[ $cell['t'] ] ?? $cell['s'];
			$span               = ( isset( $cell['span'] ) ? ' colspan="' . (int) $cell['span'] . '"' : '' ) . ( isset( $cell['rows'] ) ? ' rowspan="' . (int) $cell['rows'] . '"' : '' );
			$html              .= '<' . $cell['t'] . $span . '>' . implode( '<br>', $words ) . '</' . $cell['t'] . '>';
		}

		return '' === $html ? null : $html;
	}
}
