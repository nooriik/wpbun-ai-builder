<?php
/**
 * check_page with mode "layout": the sizes of a page the server can work out without a browser. For each section the
 * width it is laid out in, how many columns it has and whether they stack on a phone, its pictures with the size
 * they are drawn at and their shape, its least height, and its buttons with labels long enough to break onto a
 * second line on a phone. With the content and wide widths of the theme.
 *
 * It reads the blocks, never a drawn page: what the CSS of the design does with them (a grid of cards, a font that
 * grows with the window) is for a browser.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The layout of a page, from its blocks.
 */
final class WPBun_AI_Builder_Mcp_Page_Layout {

	/**
	 * A button label longer than this many characters may take two lines at 390 pixels.
	 */
	const LABEL = 22;

	/**
	 * The layout of one page.
	 *
	 * @param string $content The page's block markup.
	 * @return array `widths` (content and wide), `sections`, `notes` (what may not fit a phone).
	 */
	public static function of( string $content ): array {
		$widths   = self::widths();
		$sections = array();
		$notes    = array();
		foreach ( WPBun_AI_Builder_Mcp_Tools_Custom::sections( $content ) as $key => $section ) {
			$row        = self::section( (string) $key, parse_blocks( (string) ( $section['markup'] ?? '' ) ), $widths );
			$notes      = array_merge( $notes, $row['notes'] );
			$sections[] = array_diff_key( $row, array( 'notes' => true ) );
		}

		return array(
			'widths'   => $widths,
			'sections' => $sections,
			'notes'    => $notes,
		);
	}

	/**
	 * The content and wide widths of the theme (theme.json settings.layout), as WordPress has them.
	 *
	 * @return array `content`, `wide`: "1200px" or "".
	 */
	private static function widths(): array {
		$layout = function_exists( 'wp_get_global_settings' ) ? (array) wp_get_global_settings( array( 'layout' ) ) : array();

		return array(
			'content' => (string) ( $layout['contentSize'] ?? '' ),
			'wide'    => (string) ( $layout['wideSize'] ?? '' ),
		);
	}

	/**
	 * One section: its width, columns, pictures, height and buttons.
	 *
	 * @param string $key    The section's key.
	 * @param array  $blocks Its parsed blocks.
	 * @param array  $widths The theme's widths.
	 * @return array
	 */
	private static function section( string $key, array $blocks, array $widths ): array {
		$root  = $blocks[0] ?? array();
		$align = (string) ( $root['attrs']['align'] ?? '' );
		$found = array(
			'columns'  => 0,
			'stacks'   => true,
			'pictures' => array(),
			'buttons'  => array(),
			'height'   => (string) ( $root['attrs']['style']['dimensions']['minHeight'] ?? ( $root['attrs']['minHeight'] ?? '' ) ),
		);
		self::walk( $blocks, $found );
		$row   = array(
			'key'      => $key,
			'width'    => 'full' === $align ? 'the whole window' : ( 'wide' === $align ? 'wide' . ( '' !== $widths['wide'] ? ' (' . $widths['wide'] . ')' : '' ) : 'content' . ( '' !== $widths['content'] ? ' (' . $widths['content'] . ')' : '' ) ),
			'columns'  => $found['columns'],
			'pictures' => $found['pictures'],
			'buttons'  => $found['buttons'],
		);
		$notes = array();
		if ( $found['columns'] > 1 ) {
			$row['on_a_phone'] = $found['stacks'] ? 'the columns stack, one under the other' : 'the columns stay side by side';
			if ( ! $found['stacks'] && $found['columns'] > 2 ) {
				$notes[] = 'Section ' . $key . ': ' . $found['columns'] . ' columns stay side by side on a phone, each about ' . (int) floor( 358 / $found['columns'] ) . ' px wide. Let them stack (isStackedOnMobile).';
			}
		}
		if ( '' !== $found['height'] ) {
			$row['least_height'] = $found['height'];
			if ( 1 === preg_match( '/^(\d+)px$/', $found['height'], $m ) && (int) $m[1] > 844 ) {
				$notes[] = 'Section ' . $key . ': at least ' . $found['height'] . ' high, taller than a phone\'s screen (844 px).';
			}
		}
		foreach ( $found['buttons'] as $label ) {
			if ( WPBun_AI_Builder_Text::length( $label ) > self::LABEL ) {
				$notes[] = 'Section ' . $key . ': the button "' . $label . '" may take two lines on a phone. Shorten it to ' . self::LABEL . ' characters or fewer.';
			}
		}

		return $row + array( 'notes' => $notes );
	}

	/**
	 * Walk the blocks of a section and note what is laid out.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param array $found  By reference: columns, stacks, pictures, buttons.
	 */
	private static function walk( array $blocks, array &$found ): void {
		foreach ( $blocks as $block ) {
			$name  = (string) ( $block['blockName'] ?? '' );
			$attrs = (array) ( $block['attrs'] ?? array() );
			$inner = (array) ( $block['innerBlocks'] ?? array() );
			if ( 'core/columns' === $name ) {
				$found['columns'] = max( $found['columns'], count( $inner ) );
				$found['stacks']  = $found['stacks'] && false !== ( $attrs['isStackedOnMobile'] ?? true );
			} elseif ( 'core/image' === $name || 'core/cover' === $name ) {
				$found['pictures'][] = self::picture( (string) ( $block['innerHTML'] ?? '' ), $attrs );
			} elseif ( 'core/button' === $name ) {
				$label = trim( html_entity_decode( wp_strip_all_tags( (string) ( $block['innerHTML'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' !== $label ) {
					$found['buttons'][] = $label;
				}
			}
			self::walk( $inner, $found );
		}
	}

	/**
	 * A picture: its file, the size it is drawn at (the block's own or the tag's), and its shape.
	 *
	 * @param string $html  The block's markup.
	 * @param array  $attrs The block's attributes.
	 * @return array
	 */
	private static function picture( string $html, array $attrs ): array {
		$src    = preg_match( '/<img\b[^>]*\bsrc="([^"]*)"/i', $html, $m ) ? $m[1] : (string) ( $attrs['url'] ?? '' );
		$width  = (string) ( $attrs['width'] ?? ( preg_match( '/<img\b[^>]*\bwidth="(\d+)"/i', $html, $w ) ? $w[1] . 'px' : '' ) );
		$height = (string) ( $attrs['height'] ?? ( preg_match( '/<img\b[^>]*\bheight="(\d+)"/i', $html, $g ) ? $g[1] . 'px' : '' ) );
		$out    = array(
			'file'  => basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ),
			'drawn' => '' === $width && '' === $height ? 'as wide as its column' : trim( $width . ' by ' . $height, ' by' ),
		);
		if ( isset( $attrs['aspectRatio'] ) ) {
			$out['shape'] = (string) $attrs['aspectRatio'];
		}
		if ( isset( $attrs['id'] ) && function_exists( 'wp_get_attachment_metadata' ) ) {
			$meta = wp_get_attachment_metadata( (int) $attrs['id'] );
			if ( is_array( $meta ) && ! empty( $meta['width'] ) ) {
				$out['file_size'] = (int) $meta['width'] . ' by ' . (int) ( $meta['height'] ?? 0 );
			}
		}

		return $out;
	}
}
