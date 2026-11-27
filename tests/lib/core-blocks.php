<?php
/**
 * What the block editor would say about a piece of block markup, worked out without the editor.
 *
 * The editor finds a block invalid ("This block contains unexpected or invalid content") when the HTML stored for
 * it is not what the block's own save function writes for its attributes. This file writes down that save output
 * for the core blocks the designs and the theme use, read from WordPress 7.1.4's block-library (save.mjs and
 * block.json of each block, and the class name, anchor, align and spacing supports), and compares it with the
 * stored HTML the way the editor does: tag by tag, classes as a set, whitespace and entities ignored.
 *
 * It checks the first pass only. The editor has two more chances for a block that fails it (it re-reads the class
 * names and the anchor from the HTML, then tries the block's deprecated versions), so markup that fails here may
 * still open, but it is then rewritten on the next save. Markup that passes here is stored exactly as the editor
 * would store it.
 *
 * Pure PHP: runs in tests/run.php and, inside WordPress, in tests/in-wordpress/ where its reading of the markup is
 * compared with parse_blocks().
 *
 * @package WPBun_AI_Builder
 */

/**
 * Block markup as a tree.
 *
 * @param string $markup Block markup.
 * @return array `blocks`: list of blocks, each name (with `core/`), attrs, html (its own HTML, inner blocks left
 *               out) and inner. `outside`: text that is in no block. `errors`: comments that do not pair up.
 */
function wpbun_test_block_tree( string $markup ): array {
	$pattern = '/<!--\s+(\/)?wp:([a-z][a-z0-9_-]*\/)?([a-z][a-z0-9_-]*)\s+(\{.*?\}\s+)?(\/)?-->/s';
	preg_match_all( $pattern, $markup, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );

	$root        = new stdClass();
	$root->name  = null;
	$root->attrs = array();
	$root->html  = '';
	$root->inner = array();
	$stack       = array( $root );
	$errors      = array();
	$pos         = 0;

	foreach ( $found as $m ) {
		$top        = $stack[ count( $stack ) - 1 ];
		$top->html .= substr( $markup, $pos, $m[0][1] - $pos );
		$pos        = $m[0][1] + strlen( $m[0][0] );
		$name       = ( '' === ( $m[2][0] ?? '' ) ? 'core/' : $m[2][0] ) . $m[3][0];

		if ( '/' === ( $m[1][0] ?? '' ) ) {
			if ( count( $stack ) < 2 || $top->name !== $name ) {
				$errors[] = 'A closing ' . $name . ' does not match the block that is open.';
				continue;
			}
			array_pop( $stack );
			continue;
		}

		$block        = new stdClass();
		$block->name  = $name;
		$json         = isset( $m[4] ) ? trim( (string) $m[4][0] ) : '';
		$attrs        = '' === $json ? array() : json_decode( $json, true );
		$block->attrs = is_array( $attrs ) ? $attrs : array();
		$block->html  = '';
		$block->inner = array();
		$top->inner[] = $block;
		if ( ! ( isset( $m[5] ) && '/' === $m[5][0] ) ) {
			$stack[] = $block;
		}
	}
	$top        = $stack[ count( $stack ) - 1 ];
	$top->html .= substr( $markup, $pos );
	if ( count( $stack ) > 1 ) {
		$errors[] = 'A ' . $top->name . ' block is never closed.';
	}

	return array(
		'blocks'  => wpbun_test_block_tree_export( $root->inner ),
		'outside' => trim( $root->html ),
		'errors'  => $errors,
	);
}

/**
 * The tree as plain arrays.
 *
 * @param stdClass[] $blocks Blocks.
 * @return array[]
 */
function wpbun_test_block_tree_export( array $blocks ): array {
	$out = array();
	foreach ( $blocks as $block ) {
		$out[] = array(
			'name'  => $block->name,
			'attrs' => $block->attrs,
			'html'  => $block->html,
			'inner' => wpbun_test_block_tree_export( $block->inner ),
		);
	}

	return $out;
}

/**
 * Every block of a tree in document order.
 *
 * @param array[] $blocks Blocks.
 * @return array[]
 */
function wpbun_test_block_list( array $blocks ): array {
	$out = array();
	foreach ( $blocks as $block ) {
		$out[] = $block;
		$out   = array_merge( $out, wpbun_test_block_list( $block['inner'] ) );
	}

	return $out;
}

/**
 * Blocks that have no HTML of their own: WordPress draws them when the page is shown.
 */
const WPBUN_TEST_DYNAMIC_BLOCKS = array(
	'core/site-title',
	'core/site-logo',
	'core/site-tagline',
	'core/navigation',
	'core/navigation-link',
	'core/page-list',
	'core/template-part',
	'core/post-title',
	'core/post-content',
	'core/post-date',
	'core/post-excerpt',
	'core/post-featured-image',
	'core/post-template',
	'core/query-title',
	'core/query-pagination',
	'core/query-pagination-previous',
	'core/query-pagination-numbers',
	'core/query-pagination-next',
	'core/query-no-results',
	// Round 5: the blog, search and content types.
	'core/post-terms',
	'core/post-author-name',
	'core/post-navigation-link',
	'core/term-description',
	'core/categories',
	'core/search',
	// Round 8: the plugin's contact form, drawn by the plugin (no HTML of its own).
	'wpbun/contact-form',
);

/**
 * Attributes that never change what a block's save function writes, on any block.
 */
const WPBUN_TEST_SILENT_ATTRS = array( 'metadata', 'lock', 'layout', 'templateLock', 'className', 'anchor' );

/**
 * A preset written the way block attributes hold it (`var:preset|spacing|40`) as the CSS the editor saves.
 *
 * @param string $value The value.
 */
function wpbun_test_style_value( string $value ): string {
	if ( 0 === strpos( $value, 'var:' ) ) {
		return 'var(--wp--' . str_replace( '|', '--', substr( $value, 4 ) ) . ')';
	}

	return $value;
}

/**
 * The inline style of the spacing support (padding, margin), or null when the block has a style this file does
 * not know how the editor writes.
 *
 * @param array $attrs Block attributes.
 * @return string|null
 */
function wpbun_test_spacing_style( array $attrs ) {
	if ( ! isset( $attrs['style'] ) ) {
		return '';
	}
	$style = $attrs['style'];
	if ( ! is_array( $style ) || array( 'spacing' ) !== array_keys( $style ) || ! is_array( $style['spacing'] ) ) {
		return null;
	}
	$css = array();
	foreach ( $style['spacing'] as $kind => $sides ) {
		if ( ! in_array( $kind, array( 'padding', 'margin' ), true ) || ! is_array( $sides ) ) {
			return null;
		}
		foreach ( $sides as $side => $value ) {
			if ( ! in_array( $side, array( 'top', 'right', 'bottom', 'left' ), true ) || ! is_string( $value ) ) {
				return null;
			}
			$css[] = $kind . '-' . $side . ':' . wpbun_test_style_value( $value );
		}
	}

	return implode( ';', $css );
}

/**
 * One opening tag.
 *
 * @param string   $tag     Tag name.
 * @param string[] $classes Class names (empty ones are dropped).
 * @param array    $more    Other attributes: name => value; null and '' are dropped, except `alt`.
 */
function wpbun_test_tag( string $tag, array $classes, array $more = array() ): string {
	$html    = '<' . $tag;
	$classes = array_values( array_filter( $classes, 'strlen' ) );
	foreach ( $more as $name => $value ) {
		if ( null === $value || ( '' === $value && 'alt' !== $name ) ) {
			continue;
		}
		$html .= ' ' . $name . '="' . htmlspecialchars( (string) $value, ENT_QUOTES ) . '"';
	}
	if ( array() !== $classes ) {
		$html .= ' class="' . htmlspecialchars( implode( ' ', $classes ), ENT_QUOTES ) . '"';
	}

	return $html . '>';
}

/**
 * What core's save function writes for a block: its own HTML, without the blocks inside it.
 *
 * @param array $block A block of wpbun_test_block_tree().
 * @return array `html`: the expected HTML ('' for a block WordPress draws itself). `unchecked`: a reason when this
 *               file cannot tell what the editor would write. `error`: a reason the block is wrong whatever it says.
 */
function wpbun_test_expected_save( array $block ): array {
	$name  = $block['name'];
	$attrs = $block['attrs'];
	$html  = $block['html'];
	$class = isset( $attrs['className'] ) && is_string( $attrs['className'] ) ? $attrs['className'] : '';
	$id    = isset( $attrs['anchor'] ) && is_string( $attrs['anchor'] ) && '' !== $attrs['anchor'] ? $attrs['anchor'] : null;
	$ok    = static function ( string $expected ): array {
		return array( 'html' => $expected );
	};

	if ( in_array( $name, WPBUN_TEST_DYNAMIC_BLOCKS, true ) ) {
		return $ok( '' );
	}

	// Attributes this file knows the effect of, per block. Anything else: say so instead of guessing.
	$known = array(
		'core/group'     => array( 'tagName', 'align', 'style' ),
		'core/columns'   => array( 'verticalAlignment', 'isStackedOnMobile', 'align' ),
		'core/column'    => array( 'verticalAlignment', 'width' ),
		'core/heading'   => array( 'level' ),
		'core/paragraph' => array(),
		'core/list'      => array( 'ordered' ),
		'core/list-item' => array(),
		'core/details'   => array( 'showContent' ),
		'core/buttons'   => array(),
		'core/button'    => array(),
		'core/image'     => array( 'id', 'sizeSlug', 'linkDestination', 'align' ),
		'core/query'     => array( 'queryId', 'query', 'tagName' ),
	);
	if ( ! isset( $known[ $name ] ) ) {
		return array( 'unchecked' => 'no save rule for this block here' );
	}
	$extra = array_diff( array_keys( $attrs ), $known[ $name ], WPBUN_TEST_SILENT_ATTRS );
	if ( array() !== $extra ) {
		return array( 'unchecked' => 'uses ' . implode( ', ', $extra ) );
	}
	$align = isset( $attrs['align'] ) && is_string( $attrs['align'] ) ? 'align' . $attrs['align'] : '';

	switch ( $name ) {
		case 'core/group':
			$style = wpbun_test_spacing_style( $attrs );
			if ( null === $style ) {
				return array( 'unchecked' => 'uses a style other than padding and margin' );
			}
			$tag = isset( $attrs['tagName'] ) ? (string) $attrs['tagName'] : 'div';

			return $ok(
				wpbun_test_tag(
					$tag,
					array( 'wp-block-group', $align, $class ),
					array(
						'id'    => $id,
						'style' => $style,
					)
				) . '</' . $tag . '>'
			);

		case 'core/query':
			$tag = isset( $attrs['tagName'] ) ? (string) $attrs['tagName'] : 'div';

			return $ok( wpbun_test_tag( $tag, array( 'wp-block-query', $class ), array( 'id' => $id ) ) . '</' . $tag . '>' );

		case 'core/columns':
			$classes = array( 'wp-block-columns', $align );
			if ( isset( $attrs['verticalAlignment'] ) ) {
				$classes[] = 'are-vertically-aligned-' . $attrs['verticalAlignment'];
			}
			if ( false === ( $attrs['isStackedOnMobile'] ?? true ) ) {
				$classes[] = 'is-not-stacked-on-mobile';
			}
			$classes[] = $class;

			return $ok( wpbun_test_tag( 'div', $classes, array( 'id' => $id ) ) . '</div>' );

		case 'core/column':
			$classes = array( 'wp-block-column' );
			if ( isset( $attrs['verticalAlignment'] ) ) {
				$classes[] = 'is-vertically-aligned-' . $attrs['verticalAlignment'];
			}
			$classes[] = $class;
			$width     = isset( $attrs['width'] ) && is_string( $attrs['width'] ) && 1 === preg_match( '/\d/', $attrs['width'] ) ? 'flex-basis:' . $attrs['width'] : '';

			return $ok(
				wpbun_test_tag(
					'div',
					$classes,
					array(
						'id'    => $id,
						'style' => $width,
					)
				) . '</div>'
			);

		case 'core/heading':
			$tag = 'h' . (int) ( $attrs['level'] ?? 2 );
			if ( 1 !== preg_match( '#^\s*<h[1-6]\b[^>]*>(.*)</h[1-6]>\s*$#s', $html, $m ) ) {
				return array( 'error' => 'the words are not inside one heading tag' );
			}

			return $ok( wpbun_test_tag( $tag, array( 'wp-block-heading', $class ), array( 'id' => $id ) ) . $m[1] . '</' . $tag . '>' );

		case 'core/paragraph':
			if ( 1 !== preg_match( '#^\s*<p\b[^>]*>(.*)</p>\s*$#s', $html, $m ) ) {
				return array( 'error' => 'the words are not inside one p tag' );
			}

			// The paragraph has no class name of its own (supports.className is false).
			return $ok( wpbun_test_tag( 'p', array( $class ), array( 'id' => $id ) ) . $m[1] . '</p>' );

		case 'core/list':
			$tag = empty( $attrs['ordered'] ) ? 'ul' : 'ol';

			// Since WordPress 6.6 a list is saved with the class wp-block-list.
			return $ok( wpbun_test_tag( $tag, array( 'wp-block-list', $class ), array( 'id' => $id ) ) . '</' . $tag . '>' );

		case 'core/list-item':
			if ( 1 !== preg_match( '#^\s*<li\b[^>]*>(.*)</li>\s*$#s', $html, $m ) ) {
				return array( 'error' => 'the words are not inside one li tag' );
			}

			return $ok( wpbun_test_tag( 'li', array( $class ) ) . $m[1] . '</li>' );

		case 'core/details':
			if ( 1 !== preg_match( '#<summary\b[^>]*>(.*?)</summary>#s', $html, $m ) ) {
				return array( 'error' => 'there is no summary' );
			}

			// `showContent` (the block starts open) is saved as the bare `open` attribute after the class; the editor
			// leaves the attribute out of the comment when it is false, so only `true` is a form it writes.
			if ( isset( $attrs['showContent'] ) && true !== $attrs['showContent'] ) {
				return array( 'error' => 'showContent is written only when it is true' );
			}
			$details = wpbun_test_tag( 'details', array( 'wp-block-details', $class ), array( 'id' => $id ) );
			if ( isset( $attrs['showContent'] ) ) {
				$details = substr( $details, 0, -1 ) . ' open>';
			}

			return $ok( $details . '<summary>' . $m[1] . '</summary></details>' );

		case 'core/buttons':
			return $ok( wpbun_test_tag( 'div', array( 'wp-block-buttons', $class ), array( 'id' => $id ) ) . '</div>' );

		case 'core/button':
			if ( 1 !== preg_match( '#<a\b([^>]*)>(.*)</a>#s', $html, $m ) ) {
				return array( 'error' => 'there is no link inside the button' );
			}
			$href = 1 === preg_match( '/\bhref="([^"]*)"/', $m[1], $h ) ? html_entity_decode( $h[1], ENT_QUOTES ) : null;
			if ( 1 === preg_match( '/\b(target|rel|title|style)=/', $m[1] ) ) {
				return array( 'unchecked' => 'the link has a target, rel, title or style' );
			}

			return $ok(
				wpbun_test_tag( 'div', array( 'wp-block-button', $class ), array( 'id' => $id ) )
				. wpbun_test_tag( 'a', array( 'wp-block-button__link', 'wp-element-button' ), array( 'href' => $href ) ) . $m[2] . '</a></div>'
			);

		case 'core/image':
			if ( 1 !== preg_match( '#<img\b([^>]*?)/?>#s', $html, $m ) || false !== strpos( $html, '<figcaption' ) || false !== strpos( $html, '<a ' ) ) {
				return array( 'unchecked' => 'the picture has a caption or a link, or no img tag' );
			}
			$src     = 1 === preg_match( '/\bsrc="([^"]*)"/', $m[1], $s ) ? html_entity_decode( $s[1], ENT_QUOTES ) : null;
			$alt     = 1 === preg_match( '/\balt="([^"]*)"/', $m[1], $a ) ? html_entity_decode( $a[1], ENT_QUOTES ) : '';
			$classes = array( 'wp-block-image' );
			if ( isset( $attrs['sizeSlug'] ) ) {
				$classes[] = 'size-' . $attrs['sizeSlug'];
			}
			$classes[] = $align;
			$classes[] = $class;
			$img_class = isset( $attrs['id'] ) ? array( 'wp-image-' . (int) $attrs['id'] ) : array();

			return $ok(
				wpbun_test_tag( 'figure', $classes, array( 'id' => $id ) )
				. wpbun_test_tag(
					'img',
					$img_class,
					array(
						'src' => $src,
						'alt' => $alt,
					)
				) . '</figure>'
			);
	}

	return array( 'unchecked' => 'no save rule for this block here' );
}

/**
 * A piece of HTML as the editor's comparison sees it: a list of tags and texts, with whitespace collapsed,
 * entities decoded, class names sorted and style declarations tidied.
 *
 * @param string $html HTML.
 * @return string[]
 */
function wpbun_test_html_tokens( string $html ): array {
	$tokens = array();
	$parts  = preg_split( '/(<\/?[a-zA-Z][a-zA-Z0-9]*\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( false === $parts ? array() : $parts as $index => $part ) {
		if ( 0 === $index % 2 ) {
			$text = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( $part, ENT_QUOTES | ENT_HTML5 ) ) );
			if ( '' !== $text ) {
				$tokens[] = 'text:' . $text;
			}
			continue;
		}
		if ( 1 !== preg_match( '/^<(\/)?([a-zA-Z][a-zA-Z0-9]*)(.*?)\/?>$/s', $part, $m ) ) {
			continue;
		}
		$tag = strtolower( $m[2] );
		if ( '/' === $m[1] ) {
			$tokens[] = 'close:' . $tag;
			continue;
		}
		$attrs = array();
		preg_match_all( '/([a-zA-Z_:][a-zA-Z0-9_:.-]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?/', $m[3], $found, PREG_SET_ORDER );
		foreach ( $found as $attr ) {
			$value = html_entity_decode( $attr[2] ?? '', ENT_QUOTES | ENT_HTML5 );
			if ( '' === $value && isset( $attr[3] ) && '' !== $attr[3] ) {
				$value = html_entity_decode( $attr[3], ENT_QUOTES | ENT_HTML5 );
			}
			if ( '' === $value && isset( $attr[4] ) ) {
				$value = $attr[4];
			}
			$key = strtolower( $attr[1] );
			if ( 'class' === $key ) {
				$list = array_values( array_unique( array_filter( preg_split( '/\s+/', $value ), 'strlen' ) ) );
				sort( $list );
				$value = implode( ' ', $list );
			} elseif ( 'style' === $key ) {
				$list = array_values( array_filter( array_map( 'trim', explode( ';', (string) preg_replace( '/\s*:\s*/', ':', $value ) ) ), 'strlen' ) );
				sort( $list );
				$value = implode( ';', $list );
			}
			$attrs[ $key ] = $value;
		}
		ksort( $attrs );
		$tokens[] = 'open:' . $tag . ' ' . json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	return $tokens;
}

/**
 * Check a piece of block markup against what the editor would save.
 *
 * @param string $markup Block markup.
 * @return array `problems`: sentences, one per block the editor would find invalid on its first pass.
 *               `unchecked`: block name => reason, for blocks this file cannot judge. `checked`: how many it judged.
 */
function wpbun_test_editor_problems( string $markup ): array {
	$tree      = wpbun_test_block_tree( $markup );
	$problems  = $tree['errors'];
	$unchecked = array();
	$checked   = 0;
	if ( '' !== $tree['outside'] ) {
		$problems[] = 'Text outside any block (the editor turns it into a Classic block): ' . substr( $tree['outside'], 0, 80 );
	}

	foreach ( wpbun_test_block_list( $tree['blocks'] ) as $block ) {
		$expected = wpbun_test_expected_save( $block );
		$label    = $block['name'] . ( isset( $block['attrs']['metadata']['wpbun'] ) ? ' (' . $block['attrs']['metadata']['wpbun'] . ')' : '' );
		if ( isset( $expected['unchecked'] ) ) {
			$unchecked[ $block['name'] ] = $expected['unchecked'];
			continue;
		}
		++$checked;
		if ( isset( $expected['error'] ) ) {
			$problems[] = $label . ': ' . $expected['error'] . '.';
			continue;
		}
		$want = wpbun_test_html_tokens( $expected['html'] );
		$have = wpbun_test_html_tokens( $block['html'] );
		if ( $want !== $have ) {
			$at = 0;
			while ( isset( $want[ $at ], $have[ $at ] ) && $want[ $at ] === $have[ $at ] ) {
				++$at;
			}
			$problems[] = $label . ': the editor would save ' . ( $want[ $at ] ?? '(nothing more)' ) . ' where the markup has ' . ( $have[ $at ] ?? '(nothing more)' ) . '.';
		}
	}

	return array(
		'problems'  => $problems,
		'unchecked' => $unchecked,
		'checked'   => $checked,
	);
}
