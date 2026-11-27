<?php
/**
 * The rules of a section pattern (docs/wordpress-builder/round-4-section-library.md), checked for one design.
 *
 * Shared by tests/run.php (plain PHP) and tests/in-wordpress/steps/03-patterns.php (inside WordPress), so both judge
 * a section the same way. Needs the plugin's classes and tests/lib/core-blocks.php. Nothing here writes a file.
 *
 * A section is a pattern that is not a header or footer. Each one is judged in every ready-made form it has: its
 * sample, each of its `variants`, and each use by a page of the design's plan.
 *
 * @package WPBun_AI_Builder
 */

/** Core blocks a section may be made of. A block outside this list needs a line in the docs first. */
// Round 8: and the plugin's contact form block (docs/wordpress-builder/round-8-contact-form.md).
const WPBUN_TEST_SECTION_BLOCKS = array( 'wpbun/contact-form', 'group', 'heading', 'paragraph', 'buttons', 'button', 'image', 'list', 'list-item', 'details', 'separator', 'spacer', 'query', 'query-no-results', 'post-template', 'post-title', 'post-excerpt', 'post-date', 'post-featured-image', 'post-terms', 'categories', 'search', 'query-pagination', 'query-pagination-previous', 'query-pagination-numbers', 'query-pagination-next' );

/** The kinds of page a section's record may say it suits. */
const WPBUN_TEST_PAGE_KINDS = array( 'home', 'about', 'services', 'service', 'contact', 'blog', 'legal', 'landing', '404' );

/** An address outside the site a section may link to (never load from): a map search for the business's address. */
const WPBUN_TEST_MAP_LINKS = array( 'https://www.google.com/maps/search/?api=1&query=', 'https://www.openstreetmap.org/search?query=' );

/**
 * Every class name that has a rule in a built stylesheet, as the HTML spells it.
 *
 * @param string $css The stylesheet.
 * @return array class => true
 */
function wpbun_test_css_classes( string $css ): array {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	preg_match_all( '/\.((?:\\\\[0-9a-fA-F]{1,6} ?|\\\\.|[A-Za-z0-9_-])+)/', $css, $m );
	$out = array();
	foreach ( $m[1] as $escaped ) {
		$name = (string) preg_replace_callback(
			'/\\\\([0-9a-fA-F]{1,6}) ?|\\\\(.)/s',
			static function ( array $hit ): string {
				return isset( $hit[2] ) && '' !== $hit[2] ? $hit[2] : (string) mb_chr( (int) hexdec( $hit[1] ), 'UTF-8' );
			},
			$escaped
		);
		$out[ $name ] = true;
	}

	return $out;
}

/**
 * The values a path such as `plans.*.features` points at in a section's content.
 *
 * @param mixed  $content The content.
 * @param string $path    Dotted path; `*` stands for every item of a list.
 * @return array
 */
function wpbun_test_content_at( $content, string $path ): array {
	$found = array( $content );
	foreach ( explode( '.', $path ) as $step ) {
		$next = array();
		foreach ( $found as $value ) {
			if ( ! is_array( $value ) ) {
				continue;
			}
			if ( '*' === $step ) {
				$next = array_merge( $next, array_values( $value ) );
			} elseif ( array_key_exists( $step, $value ) ) {
				$next[] = $value[ $step ];
			}
		}
		$found = $next;
	}

	return $found;
}

/**
 * What is wrong with the sections of a design.
 *
 * @param WPBun_AI_Builder_Design $design The design.
 * @return array[] `problems`: pattern name => string[] (only patterns with a problem). `forms`: how many forms were
 *                 read. `blocks`: how many blocks. `sections`: how many sections.
 */
function wpbun_test_section_problems( WPBun_AI_Builder_Design $design ): array {
	$base    = 'https://example.test/d';
	$photos  = WPBun_AI_Builder_Designs::bundled_photos( $design, $base );
	$site    = $design->sample_site();
	$dir     = $design->dir();
	$kinds   = $design->pattern_categories();
	$library = $design->library_samples();
	$styled  = is_file( $dir . '/design.css' ) ? wpbun_test_css_classes( (string) file_get_contents( $dir . '/design.css' ) ) : null;
	$view    = is_file( $dir . '/view.js' ) ? (string) file_get_contents( $dir . '/view.js' ) : '';

	$problems = array();
	$keys     = array();
	$titles   = array();
	$forms    = 0;
	$blocks   = 0;
	$sections = 0;

	foreach ( $design->patterns() as $name ) {
		$info = $design->pattern_info( $name );
		if ( isset( $info['part'] ) ) {
			continue;
		}
		++$sections;
		$bad = array();

		// 1. The record in design.json.
		$key = $info['key'] ?? null;
		if ( ! is_string( $key ) || 1 !== preg_match( '/^[a-z][a-z0-9-]{1,30}$/', $key ) ) {
			$bad[] = 'no "key" (lower-case letters, digits and hyphens)';
		} elseif ( isset( $keys[ $key ] ) ) {
			$bad[] = 'the key ' . $key . ' is also the key of ' . $keys[ $key ];
		} else {
			$keys[ $key ] = $name;
		}
		if ( ! is_string( $info['category'] ?? null ) || ! isset( $kinds[ $info['category'] ] ) ) {
			$bad[] = 'its "category" is not one of design.json "pattern_categories"';
		}
		$description = $info['description'] ?? '';
		if ( ! is_string( $description ) || strlen( $description ) < 30 || strlen( $description ) > 200 || '.' !== substr( $description, -1 ) ) {
			$bad[] = 'no "description" of one or two sentences (30 to 200 characters, ending with a full stop)';
		}
		$keywords = $info['keywords'] ?? null;
		if ( ! is_array( $keywords ) || count( $keywords ) < 3 || count( $keywords ) > 6 || $keywords !== array_values( array_unique( array_filter( $keywords, 'is_string' ) ) ) ) {
			$bad[] = '"keywords" must be 3 to 6 different words';
		}
		$suits = $info['suits'] ?? null;
		if ( ! is_array( $suits ) || array() === $suits || array() !== array_diff( $suits, WPBUN_TEST_PAGE_KINDS ) ) {
			$bad[] = '"suits" must name page kinds: ' . implode( ', ', WPBUN_TEST_PAGE_KINDS );
		}
		if ( ! is_string( $info['content'] ?? null ) || '{' !== substr( $info['content'], 0, 1 ) ) {
			$bad[] = 'no "content" (the shape of its content, as the pattern file\'s comment gives it)';
		} else {
			$source = (string) file_get_contents( $dir . '/patterns/' . $name . '.php' );
			if ( false === strpos( $source, ' * Content: ' . $info['content'] ) ) {
				$bad[] = '"content" is not the shape the comment of ' . $name . '.php gives';
			}
		}
		$texts = $info['texts'] ?? null;
		if ( ! is_array( $texts ) || array() === $texts ) {
			$bad[] = 'no "texts" (text key => longest length)';
			$texts = array();
		}
		foreach ( $texts as $text_key => $max ) {
			if ( ! is_int( $max ) || $max < 4 || $max > 2000 ) {
				$bad[] = 'the length limit of the text ' . $text_key . ' is not a number from 4 to 2000';
			}
		}
		foreach ( array( 'lists', 'images', 'options' ) as $field ) {
			if ( isset( $info[ $field ] ) && ( ! is_array( $info[ $field ] ) || array() === $info[ $field ] ) ) {
				$bad[] = '"' . $field . '" must be a map, or left out';
			}
		}

		// 2. Its forms: the sample, the variants, the uses by the plan.
		$sample = $design->sample( $name )['content'];
		$all    = array( 'sample' => $sample );
		// Round 8: a section a page now uses (Volt's areas page shows service-area with the site's own places) keeps
		// the form of samples.json as one more form, so its texts (`places`) are still checked.
		$library = $design->library_samples();
		if ( isset( $library[ $name ] ) && is_array( $library[ $name ] ) && $library[ $name ] !== $sample ) {
			$all['library sample'] = $library[ $name ];
		}
		foreach ( $design->pattern_variants( $name ) as $variant => $form ) {
			$all[ 'variant ' . $variant ] = $form['content'];
			$titles[ $form['title'] ][]   = $name . ' (' . $variant . ')';
		}
		$titles[ (string) ( $info['title'] ?? '' ) ][] = $name;
		foreach ( array_merge( $design->plan(), $design->placeholder_pages() ) as $page ) {
			foreach ( $page['sections'] as $section ) {
				if ( $section['pattern'] === $name ) {
					$all[ 'page ' . $page['slug'] ] = $section['content'];
				}
			}
		}
		if ( array() === $sample ) {
			$bad[] = 'no sample content (a page of the plan, or samples.json)';
		}

		$rendered = array();
		foreach ( $all as $form => $content ) {
			++$forms;
			$own    = 'page.' . ( is_string( $key ) ? $key : 'x' );
			$result = WPBun_AI_Builder_Designs::render( $design, $name, $content, $site, $photos, $own );
			$markup = $result['markup'];
			foreach ( $result['errors'] as $error ) {
				$bad[] = $form . ': ' . $error;
			}
			if ( '' === $markup ) {
				continue;
			}
			$check   = WPBun_AI_Builder_Blocks::check( $markup );
			$blocks += count( $check['blocks'] );

			// Core blocks only, written the way the editor saves them.
			foreach ( $check['blocks'] as $block ) {
				if ( ! in_array( $block['name'], WPBUN_TEST_SECTION_BLOCKS, true ) ) {
					$bad[] = $form . ': the block ' . $block['name'] . ' is not on the list of core blocks for sections';
				}
			}
			$editor = wpbun_test_editor_problems( $markup );
			foreach ( $editor['problems'] as $problem ) {
				$bad[] = $form . ': not what the editor saves: ' . $problem;
			}
			foreach ( $editor['unchecked'] as $block => $why ) {
				$bad[] = $form . ': ' . $block . ' cannot be compared with the editor\'s save (' . $why . ')';
			}
			if ( 1 === preg_match( '/<script|<style|<iframe|<form|<input|\son[a-z]+=|javascript:|\sstyle="/i', $markup ) ) {
				$bad[] = $form . ': holds a script, a style, a frame, a form field or an event handler';
			}

			// One outer group with its name and key; text keys under it, each once.
			$outer = array_values( array_filter( $check['blocks'], static fn ( array $b ): bool => 0 === $b['depth'] ) );
			$attrs = 1 === preg_match( '/^<!-- wp:group (\{.*?\}) -->/', $markup, $m ) ? json_decode( $m[1], true ) : null;
			if ( 1 !== count( $outer ) || 'group' !== $outer[0]['name'] || ! is_array( $attrs ) ) {
				$bad[] = $form . ': a section must be one outer group';
				continue;
			}
			if ( ! is_string( $attrs['metadata']['name'] ?? null ) || '' === $attrs['metadata']['name'] ) {
				$bad[] = $form . ': the outer group has no name for the editor\'s list view';
			}
			if ( $own !== ( $attrs['metadata']['wpbun'] ?? null ) ) {
				$bad[] = $form . ': the outer group does not carry the section key';
			}
			$counts = array_count_values( $check['keys'] );
			foreach ( $counts as $inner => $times ) {
				if ( $times > 1 ) {
					$bad[] = $form . ': the key ' . $inner . ' is used ' . $times . ' times';
				}
				if ( $inner !== $own && 0 !== strpos( $inner, $own . '.' ) ) {
					$bad[] = $form . ': the key ' . $inner . ' is not under the section key';
				}
			}

			// The texts: each keyed text is in the record, and no longer than the record allows.
			preg_match_all( '/<!-- wp:(heading|paragraph|button|list-item) (\{.*?\}) -->\s*(.*?)\s*<!-- \/wp:\1 -->/s', $markup, $found, PREG_SET_ORDER );
			foreach ( $found as $block ) {
				$data = json_decode( $block[2], true );
				if ( ! isset( $data['metadata']['wpbun'] ) || ! is_string( $data['metadata']['wpbun'] ) ) {
					continue;
				}
				$text_key              = (string) preg_replace( '/\.\d+(?=\.|$)/', '.*', substr( $data['metadata']['wpbun'], strlen( $own ) + 1 ) );
				$rendered[ $text_key ] = true;
				if ( ! isset( $texts[ $text_key ] ) ) {
					$bad[] = $form . ': the text ' . $text_key . ' is not in the record\'s "texts"';
					continue;
				}
				$length = mb_strlen( html_entity_decode( trim( wp_strip_all_tags_for_test( $block[3] ) ), ENT_QUOTES ) );
				if ( $length > $texts[ $text_key ] ) {
					$bad[] = $form . ': the text ' . $text_key . ' is ' . $length . ' characters, the record allows ' . $texts[ $text_key ];
				}
			}

			// Lists: as many items as the record allows.
			foreach ( (array) ( $info['lists'] ?? array() ) as $path => $range ) {
				if ( ! is_array( $range ) || 2 !== count( $range ) || ! is_int( $range[0] ) || ! is_int( $range[1] ) || $range[0] > $range[1] ) {
					$bad[] = 'the list ' . $path . ' needs [fewest, most]';
					continue;
				}
				foreach ( wpbun_test_content_at( $content, (string) $path ) as $list ) {
					if ( ! is_array( $list ) || count( $list ) < $range[0] || count( $list ) > $range[1] ) {
						$bad[] = $form . ': the list ' . $path . ' has ' . ( is_array( $list ) ? count( $list ) : 'no' ) . ' items, the record says ' . $range[0] . ' to ' . $range[1];
					}
				}
			}

			// Pictures: files of the design, each with words for someone who cannot see it. A slot the record lists
			// under "decorative" is a backdrop: the pattern writes it with an empty alternative text.
			$decorative = (array) ( $info['decorative'] ?? array() );
			if ( array() !== array_diff( $decorative, array_keys( (array) ( $info['images'] ?? array() ) ) ) ) {
				$bad[] = '"decorative" names a slot that is not in "images"';
			}
			foreach ( (array) ( $info['images'] ?? array() ) as $path => $ratio ) {
				if ( ! is_string( $ratio ) || 1 !== preg_match( '/^\d{1,2}:\d{1,2}$/', $ratio ) ) {
					$bad[] = 'the image slot ' . $path . ' needs a ratio such as 4:3';
				}
				$slots = wpbun_test_content_at( $content, (string) $path );
				if ( 'sample' === $form && array() === $slots ) {
					$bad[] = 'the sample has no picture in the slot ' . $path;
				}
				foreach ( $slots as $photo ) {
					if ( ! is_array( $photo ) || null === WPBun_AI_Builder_Designs::bundled_file( $design, $photo['src'] ?? null ) ) {
						$bad[] = $form . ': the picture in ' . $path . ' is not a file of assets/images';
					} elseif ( ! in_array( $path, $decorative, true ) && ( ! is_string( $photo['alt'] ?? null ) || strlen( trim( $photo['alt'] ) ) < 8 ) ) {
						$bad[] = $form . ': the picture in ' . $path . ' has no alternative text';
					}
				}
			}
			preg_match_all( '/<img\b[^>]*>/', $markup, $imgs );
			foreach ( $imgs[0] as $img ) {
				$src = 1 === preg_match( '/\ssrc="([^"]*)"/', $img, $s ) ? $s[1] : '';
				if ( 0 !== strpos( $src, $base . '/assets/images/' ) || ! is_file( $dir . '/assets/images/' . basename( $src ) ) ) {
					$bad[] = $form . ': a picture is not a file of the design: ' . $src;
				}
				if ( 1 !== preg_match( '/\salt="[^"]{8,}"/', $img ) && ! ( array() !== $decorative && 1 === preg_match( '/\salt=""/', $img ) ) ) {
					$bad[] = $form . ': a picture has no alternative text: ' . basename( $src );
				}
			}
			if ( count( $imgs[0] ) > 0 && ! isset( $info['images'] ) ) {
				$bad[] = $form . ': shows a picture, but the record has no "images"';
			}

			// No address outside the site, but a link to a map.
			preg_match_all( '/\s(href|src|srcset|poster|action)="([^"]*)"|"(url|href|src)":"([^"]*)"/', $markup, $urls, PREG_SET_ORDER );
			foreach ( $urls as $hit ) {
				$attr = '' !== $hit[1] ? $hit[1] : $hit[3];
				$url  = html_entity_decode( '' !== $hit[1] ? $hit[2] : stripslashes( $hit[4] ), ENT_QUOTES );
				if ( '' === $url || 1 === preg_match( '#^(/(?!/)|\#|mailto:|tel:)#', $url ) || 0 === strpos( $url, $base . '/' ) ) {
					continue;
				}
				$map = false;
				foreach ( WPBUN_TEST_MAP_LINKS as $prefix ) {
					$map = $map || ( 'href' === $attr && 0 === strpos( $url, $prefix ) );
				}
				if ( ! $map ) {
					$bad[] = $form . ': an address outside the site: ' . $attr . ' ' . $url;
				}
			}

			// Headings: at most one h1, and no level skipped on the way down.
			preg_match_all( '/<h([1-6])\b/', $markup, $levels );
			$levels = array_map( 'intval', $levels[1] );
			if ( count( array_keys( $levels, 1, true ) ) > 1 ) {
				$bad[] = $form . ': more than one h1';
			}
			if ( array() !== $levels && $levels[0] > 2 ) {
				$bad[] = $form . ': the first heading is an h' . $levels[0] . '; a section starts with an h2 (or the page\'s h1)';
			}
			foreach ( $levels as $at => $level ) {
				if ( $at > 0 && $level > $levels[ $at - 1 ] + 1 ) {
					$bad[] = $form . ': an h' . $level . ' follows an h' . $levels[ $at - 1 ];
				}
			}

			// Every class has a rule in the built stylesheet (or is a name the view script or the editor uses).
			if ( null !== $styled ) {
				preg_match_all( '/class="([^"]+)"/', $markup, $m );
				$root = 1 === preg_match( '/^<!-- wp:group \{.*?\} -->\s*<[a-z]+[^>]*class="([^"]+)"/', $markup, $r ) ? explode( ' ', $r[1] ) : array();
				foreach ( array_unique( explode( ' ', implode( ' ', $m[1] ) ) ) as $class ) {
					if ( '' === $class || isset( $styled[ $class ] ) || 1 === preg_match( '/^(wp-|align|size-|has-|is-)/', $class ) ) {
						continue;
					}
					// A section's own name on its outer group is a hook, and so is a name the view script looks for.
					if ( 0 === strpos( $class, 'wpbun-' ) && ( in_array( $class, $root, true ) || false !== strpos( $view, $class ) ) ) {
						continue;
					}
					$bad[] = $form . ': the class ' . $class . ' has no rule in design.css';
				}
			}
		}

		// Every text of the record is one the pattern writes in at least one form.
		foreach ( array_keys( $texts ) as $text_key ) {
			if ( ! isset( $rendered[ $text_key ] ) ) {
				$bad[] = 'the record names the text ' . $text_key . ', which no form of the pattern writes';
			}
		}

		// The sample of a library section is plain placeholder copy: no made-up figure.
		if ( isset( $library[ $name ] ) ) {
			array_walk_recursive(
				$library[ $name ],
				static function ( $value, $field ) use ( &$bad ): void {
					if ( is_string( $value ) && ! in_array( $field, array( 'src', 'href', 'alt' ), true ) && 1 === preg_match( '/[1-9]/', str_replace( '404', '', $value ) ) ) {
						$bad[] = 'the sample states a figure ("' . $value . '"): write a placeholder such as 00 or "Your number"';
					}
				}
			);
		}

		if ( array() !== $bad ) {
			$problems[ $name ] = array_values( array_unique( $bad ) );
		}
	}

	foreach ( $titles as $title => $names ) {
		if ( '' === $title || count( $names ) > 1 ) {
			$problems[ $names[0] ][] = '' === $title ? 'no title' : 'the title "' . $title . '" is shared by ' . implode( ', ', $names );
		}
	}

	return array(
		'problems' => $problems,
		'forms'    => $forms,
		'blocks'   => $blocks,
		'sections' => $sections,
	);
}

/**
 * The words of a block's HTML without its tags. (WordPress's wp_strip_all_tags is not there in the plain PHP run.)
 *
 * @param string $html The HTML.
 */
function wp_strip_all_tags_for_test( string $html ): string {
	return (string) preg_replace( '/<[^>]*>/', '', $html );
}
