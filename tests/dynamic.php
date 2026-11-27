<?php
/**
 * Offline checks for the dynamic parts of a site (round 5, docs/wordpress-builder/round-5-dynamic.md): the
 * templates a design ships for the blog, search and content types, the listing, carousel, search and pillar
 * patterns, the carousel script and the rules for content types. No WordPress, no network, no model.
 *
 *   php tests/dynamic.php
 *
 * run.php runs this file as a process of its own and counts its checks. What needs a real WordPress (templates
 * taking over, entries, rewrite rules, undo) is in in-wordpress/steps/15-dynamic.php and browser/dynamic.mjs.
 *
 * @package WPBun_AI_Builder
 */

error_reporting( E_ALL );

$wordpress = dirname( __DIR__ );
$plugin    = $wordpress . '/wpbun-ai-builder';

require __DIR__ . '/stubs.php';
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( (string) preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) );
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return (string) $url;
	}
}
wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'colour', 'brand-palette', 'blocks', 'content', 'pattern', 'design', 'designs', 'design-sources', 'content-types', 'protocol2-dynamic' ) );

// The plugin ships no designs: every design of the repository, installed through the download path (lib/designs.php).
require_once __DIR__ . '/lib/designs.php';
$installed = wpbun_test_designs();
WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );

$passed = 0;
$failed = array();
$group  = '';

function group( string $name ): void {
	global $group;
	$group = $name;
	echo "\n$name\n";
}
function check( string $what, callable $test ): void {
	global $passed, $failed, $group;
	try {
		$test();
		++$passed;
		echo "  ok    $what\n";
	} catch ( Throwable $e ) {
		$failed[] = "$group: $what";
		echo "  FAIL  $what\n        " . str_replace( "\n", "\n        ", $e->getMessage() ) . "\n";
	}
}
function truthy( $value, string $what ): void {
	if ( ! $value ) {
		throw new Exception( $what );
	}
}
function same( $expected, $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new Exception( $what . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

/** Every block of some markup, flat: name => list of attributes. */
function blocks_of( string $markup ): array {
	preg_match_all( '/<!-- wp:([a-z][a-z0-9\/-]*)(?: (\{.*?\}))? \/?-->/s', $markup, $found, PREG_SET_ORDER );
	$out = array();
	foreach ( $found as $hit ) {
		$out[] = array(
			'name'  => $hit[1],
			'attrs' => isset( $hit[2] ) ? (array) json_decode( $hit[2], true ) : array(),
		);
	}

	return $out;
}
function named( array $blocks, string $name ): array {
	return array_values(
		array_filter(
			$blocks,
			static function ( array $block ) use ( $name ): bool {
				return $block['name'] === $name;
			}
		)
	);
}

$designs = WPBun_AI_Builder_Designs::all();
truthy( array() !== $designs, 'no design found' );

foreach ( $designs as $slug => $design ) {
	$manifest = json_decode( (string) file_get_contents( $design->dir() . '/design.json' ), true );
	$dynamic  = (array) ( $manifest['dynamic'] ?? array() );
	if ( array() === $design->templates() && array() === $dynamic ) {
		// A design may come without dynamic parts: the theme's plain templates serve it. Nothing to check.
		continue;
	}
	$site   = $design->sample_site();
	$photos = WPBun_AI_Builder_Designs::bundled_photos( $design );
	$vars   = array(
		'blog'           => '/blog/',
		'blog_name'      => 'Blog',
		'plural'         => 'Projects',
		'singular'       => 'Project',
		'plural_lower'   => 'projects',
		'singular_lower' => 'project',
		'path'           => '/projects/',
	);
	$fields = array(
		array( 'key' => 'project_location', 'label' => 'Location', 'kind' => 'text' ),
		array( 'key' => 'project_finished', 'label' => 'Finished', 'kind' => 'date' ),
		array( 'key' => 'project_more', 'label' => 'See more', 'kind' => 'link' ),
	);
	$template = static function ( string $name, array $more = array() ) use ( $design, $site, $vars ): array {
		$content = (array) WPBun_AI_Builder_Content::fill( (array) ( $design->templates()[ $name ]['content'] ?? array() ), array(), $vars );

		return WPBun_AI_Builder_Designs::render_template( $design, $name, $more + $content, $site );
	};
	$section  = static function ( string $name, array $content ) use ( $design, $site, $photos ): array {
		return WPBun_AI_Builder_Designs::render( $design, $name, $content, $site, $photos, 'test.' . str_replace( '-', '', $name ) );
	};
	$sample   = static function ( string $name ) use ( $design ): array {
		return (array) $design->sample( $name )['content'];
	};

	group( "$slug: the templates for the blog, search and content types" );

	check(
		'every template of design.json has a file, a title, a description and names the templates it stands for',
		static function () use ( $design, $manifest ): void {
			// `404`: the page for an unknown address (round 6, Volt). The plugin registers it as `wpbun-404`, first in
			// WordPress's 404 hierarchy, because the theme's own 404.html would win over a template of the same name.
			$allowed = array( 'home', 'single-post', 'category', 'tag', 'author', 'date', 'search', '404', 'archive-{type}', 'taxonomy-{type}_category', 'single-{type}' );
			$listed  = array_keys( (array) ( $manifest['templates'] ?? array() ) );
			same( $listed, array_keys( $design->templates() ), 'templates with a file against templates listed' );
			$files = array_map(
				static function ( string $file ): string {
					return basename( $file, '.php' );
				},
				(array) glob( $design->dir() . '/templates/*.php' )
			);
			sort( $files );
			sort( $listed );
			same( $listed, $files, 'files in templates/ against design.json' );
			$seen = array();
			foreach ( $design->templates() as $name => $info ) {
				truthy( '' !== trim( (string) ( $info['title'] ?? '' ) ) && '' !== trim( (string) ( $info['description'] ?? '' ) ), "$name has no title or description" );
				truthy( array() !== $info['for'], "$name stands for no template" );
				foreach ( $info['for'] as $for ) {
					truthy( in_array( $for, $allowed, true ), "$name: $for is not a template this plugin registers" );
					truthy( ! isset( $seen[ $for ] ), "$for is claimed by two templates" );
					$seen[ $for ] = true;
				}
			}
			foreach ( array( 'home', 'single-post', 'category', 'search' ) as $needed ) {
				truthy( isset( $seen[ $needed ] ), "no template stands for $needed" );
			}
		}
	);

	check(
		'every template builds into block markup the editor opens: header, one main, footer, one h1, no stray HTML',
		static function () use ( $design, $template, $fields ): void {
			foreach ( array_keys( $design->templates() ) as $name ) {
				$result = $template(
					$name,
					array(
						'type'     => 'project',
						'plural'   => 'Projects',
						'taxonomy' => 'project_category',
						'fields'   => $fields,
					)
				);
				same( array(), $result['errors'], "$name: errors" );
				$markup = $result['markup'];
				$blocks = blocks_of( $markup );
				$parts  = named( $blocks, 'template-part' );
				same( array( 'header', 'footer' ), array( $parts[0]['attrs']['slug'] ?? '', $parts[ count( $parts ) - 1 ]['attrs']['slug'] ?? '' ), "$name: first and last template part" );
				same( 1, substr_count( $markup, '<main ' ), "$name: main elements" );
				$h1 = substr_count( $markup, '<h1' );
				foreach ( $blocks as $block ) {
					$h1 += in_array( $block['name'], array( 'post-title', 'query-title' ), true ) && 1 === ( $block['attrs']['level'] ?? 2 ) ? 1 : 0;
				}
				same( 1, $h1, "$name: first-level headings" );
				truthy( 1 !== preg_match( '/<script|<style|<iframe|<form|<input|\son[a-z]+=|javascript:|\sstyle="/i', $markup ), "$name holds a script, a style, a form field or an event handler" );
				foreach ( explode( "\n", $markup ) as $line ) {
					truthy( strlen( $line ) < 2000, "$name: a line of markup is longer than 2000 characters" );
				}
			}
		}
	);

	check(
		'a template that lists (blog, archive, search, a content type) follows the address: inherited query, page links, a line for nothing found',
		static function () use ( $design, $template ): void {
			foreach ( $design->templates() as $name => $info ) {
				if ( array() === array_intersect( $info['for'], array( 'home', 'category', 'search', 'archive-{type}' ) ) ) {
					continue;
				}
				$blocks = blocks_of( $template( $name, array( 'type' => 'project', 'taxonomy' => 'project_category' ) )['markup'] );
				$query  = named( $blocks, 'query' );
				truthy( 1 === count( $query ) && true === ( $query[0]['attrs']['query']['inherit'] ?? false ), "$name: one query that inherits the address" );
				truthy( 1 === count( named( $blocks, 'query-pagination' ) ), "$name: page links" );
				truthy( 1 === count( named( $blocks, 'query-no-results' ) ), "$name: a line for nothing found" );
				truthy( 1 === count( named( $blocks, 'post-template' ) ), "$name: a post template" );
			}
		}
	);

	check(
		'the post template shows title, date, author, category, picture, content, tags, previous and next, and more posts without the one in view',
		static function () use ( $design, $template ): void {
			foreach ( $design->templates() as $name => $info ) {
				if ( ! in_array( 'single-post', $info['for'], true ) ) {
					continue;
				}
				$blocks = blocks_of( $template( $name )['markup'] );
				foreach ( array( 'post-title', 'post-date', 'post-author-name', 'post-terms', 'post-featured-image', 'post-content', 'post-navigation-link', 'query' ) as $needed ) {
					truthy( array() !== named( $blocks, $needed ), "$name has no $needed" );
				}
				$query = named( $blocks, 'query' )[0]['attrs']['query'];
				truthy( empty( $query['inherit'] ) && ! empty( $query['excludeCurrent'] ) && $query['perPage'] <= 6, "$name: the list of more posts leaves out the post in view" );
				same( 2, count( named( $blocks, 'post-terms' ) ), "$name: categories and tags" );
			}
		}
	);

	check(
		'the search template shows what was searched for, the field to search again, and next steps when nothing is found',
		static function () use ( $design, $template ): void {
			foreach ( $design->templates() as $name => $info ) {
				if ( ! in_array( 'search', $info['for'], true ) ) {
					continue;
				}
				$markup = $template( $name )['markup'];
				$blocks = blocks_of( $markup );
				same( 'search', named( $blocks, 'query-title' )[0]['attrs']['type'] ?? '', "$name: the heading names the search" );
				truthy( '' !== (string) ( named( $blocks, 'search' )[0]['attrs']['label'] ?? '' ), "$name: the search field has a label for screen readers" );
				$empty = substr( $markup, (int) strpos( $markup, '<!-- wp:query-no-results' ) );
				truthy( substr_count( $empty, '<li>' ) >= 2 && substr_count( $empty, 'wp-block-button__link' ) >= 1, "$name: nothing found gives tips and a button" );
			}
		}
	);

	check(
		'a content type gets its fields: bound to post meta, a date through the date binding, a link as a button, each in a row that can be left out',
		static function () use ( $design, $template, $fields ): void {
			foreach ( $design->templates() as $name => $info ) {
				if ( ! in_array( 'single-{type}', $info['for'], true ) ) {
					continue;
				}
				$markup = $template( $name, array( 'type' => 'project', 'taxonomy' => 'project_category', 'fields' => $fields ) )['markup'];
				$blocks = blocks_of( $markup );
				$bound  = array();
				foreach ( $blocks as $block ) {
					foreach ( (array) ( $block['attrs']['metadata']['bindings'] ?? array() ) as $attr => $binding ) {
						$bound[ $binding['args']['key'] ] = $block['name'] . ':' . $attr . ':' . $binding['source'];
					}
				}
				same(
					array(
						'project_location' => 'paragraph:content:core/post-meta',
						'project_finished' => 'paragraph:content:wpbun-ai-builder/date',
						'project_more'     => 'button:url:core/post-meta',
					),
					$bound,
					"$name: bindings"
				);
				same( 3, preg_match_all( '/"className":"wpbun-field[ "]/', $markup ), "$name: rows that hide when empty" );
				same( 'project', named( $blocks, 'query' )[0]['attrs']['query']['postType'] ?? '', "$name: more entries of the same type" );
				// Without fields there is no empty card.
				truthy( false === strpos( $template( $name, array( 'type' => 'project', 'fields' => array() ) )['markup'], 'wpbun-field' ), "$name: no fields, no rows" );
			}
		}
	);

	group( "$slug: listings, carousels, search and pillar sections" );

	check(
		'design.json names a pattern for every listing layout, carousel kind, the search section and the parts of a pillar page',
		static function () use ( $design, $dynamic, $section, $sample ): void {
			$needed = array(
				'listing'  => array( 'grid', 'list', 'featured' ),
				'carousel' => array( 'quotes', 'logos', 'photos', 'cards' ),
				'pillar'   => array( 'header', 'contents', 'text', 'children', 'back' ),
			);
			foreach ( $needed as $what => $kinds ) {
				foreach ( $kinds as $kind ) {
					$name = $dynamic[ $what ][ $kind ] ?? null;
					truthy( is_string( $name ) && null !== $design->pattern_file( $name ), "dynamic.$what.$kind names no pattern of the design" );
				}
			}
			truthy( null !== $design->pattern_file( (string) ( $dynamic['search']['section'] ?? '' ) ), 'dynamic.search.section names no pattern' );
			$header = $dynamic['search']['header'] ?? array();
			truthy( is_string( $header['into'] ?? null ) && is_string( $header['class'] ?? null ), 'dynamic.search.header needs into and class' );
			$part = $design->part_pattern( 'header' );
			truthy( null !== $part && false !== strpos( $section( $part, $sample( $part ) )['markup'], $header['into'] ), 'the header pattern has no group with the class dynamic.search.header.into' );
			$per_page = $dynamic['blog']['per_page'] ?? 10;
			truthy( is_int( $per_page ) && $per_page >= 1 && $per_page <= 24, 'dynamic.blog.per_page is 1 to 24' );
		}
	);

	check(
		'a listing is a Query Loop: type, number (at most 24), order, one category, the pages under a page; columns 2, 3 and 4 differ',
		static function () use ( $dynamic, $section ): void {
			$grid  = $dynamic['listing']['grid'];
			$base  = array( 'title' => 'Projects', 'type' => 'project', 'count' => 99, 'order' => 'title', 'terms' => array( 'project_category' => array( 7 ) ) );
			$made  = $section( $grid, $base );
			same( array(), $made['errors'], 'errors' );
			$query = named( blocks_of( $made['markup'] ), 'query' )[0]['attrs']['query'];
			same( array( 'project', 24, 'asc', 'title' ), array( $query['postType'], $query['perPage'], $query['order'], $query['orderBy'] ), 'the query' );
			same( array( 'include' => array( 'project_category' => array( 7 ) ) ), $query['taxQuery'], 'one category' );
			truthy( empty( $query['inherit'] ), 'a listing on a page does not follow the address' );
			$pages = named( blocks_of( $section( $grid, array( 'title' => 'Guides', 'type' => 'page', 'parents' => array( 12 ) ) )['markup'] ), 'query' )[0]['attrs']['query'];
			same( array( 'page', array( 12 ) ), array( $pages['postType'], $pages['parents'] ), 'pages under a page' );
			$seen = array();
			foreach ( array( 2, 3, 4 ) as $columns ) {
				$markup = $section( $grid, array( 'title' => 'Posts', 'columns' => $columns ) )['markup'];
				preg_match( '/<!-- wp:post-template (\{.*?\}) -->/', $markup, $m );
				$seen[] = (string) ( json_decode( $m[1], true )['className'] ?? '' );
			}
			same( 3, count( array_unique( $seen ) ), 'the three column counts give three grids' );
		}
	);

	check(
		'a listing shows the row of categories and the page links only when asked, and always a line for an empty list',
		static function () use ( $dynamic, $section ): void {
			foreach ( array( 'grid', 'list' ) as $layout ) {
				$plain = blocks_of( $section( $dynamic['listing'][ $layout ], array( 'title' => 'Posts', 'empty' => 'Nothing yet.' ) )['markup'] );
				truthy( array() === named( $plain, 'categories' ) && array() === named( $plain, 'query-pagination' ), "$layout: nothing extra by default" );
				truthy( 1 === count( named( $plain, 'query-no-results' ) ), "$layout: a line for an empty list" );
				$full = blocks_of( $section( $dynamic['listing'][ $layout ], array( 'title' => 'Posts', 'filter' => 'category', 'pagination' => true ) )['markup'] );
				same( 'category', named( $full, 'categories' )[0]['attrs']['taxonomy'] ?? '', "$layout: the filter lists the taxonomy" );
				truthy( 1 === count( named( $full, 'query-pagination' ) ), "$layout: page links" );
			}
			$featured = named( blocks_of( $section( $dynamic['listing']['featured'], array( 'title' => 'News', 'count' => 3 ) )['markup'] ), 'query' );
			same( 2, count( $featured ), 'featured: two queries' );
			same( array( 1, 0, 3, 1 ), array( $featured[0]['attrs']['query']['perPage'], $featured[0]['attrs']['query']['offset'] ?? 0, $featured[1]['attrs']['query']['perPage'], $featured[1]['attrs']['query']['offset'] ), 'featured: the first, then the rest' );
			truthy( $featured[0]['attrs']['queryId'] !== $featured[1]['attrs']['queryId'], 'featured: each query has its own id' );
		}
	);

	check(
		'a carousel is ordinary blocks in a row the plugin\'s script finds; it only plays by itself when asked',
		static function () use ( $dynamic, $section, $sample ): void {
			foreach ( $dynamic['carousel'] as $kind => $name ) {
				$made = $section( $name, $sample( $name ) );
				same( array(), $made['errors'], "$kind: errors" );
				$markup = $made['markup'];
				same( 1, preg_match_all( '/class="[^"]*\bwpbun-carousel\b(?!-)[^"]*"/', $markup ), "$kind: one carousel" );
				same( 1, preg_match_all( '/"className":"[^"]*\bwpbun-carousel-track\b[^"]*"/', $markup ), "$kind: one row" );
				truthy( false === strpos( $markup, 'wpbun-carousel-auto' ), "$kind: the sample does not play by itself" );
				truthy( false !== strpos( $section( $name, array( 'autoplay' => true ) + $sample( $name ) )['markup'], 'wpbun-carousel-auto' ), "$kind: autoplay when asked" );
				truthy( 1 !== preg_match( '/<script|<button|\son[a-z]+=/i', $markup ), "$kind: no script and no button in the stored markup" );
			}
			$cards = blocks_of( $section( $dynamic['carousel']['cards'], array( 'title' => 'Projects', 'type' => 'project', 'count' => 40 ) )['markup'] );
			same( array( 'project', 12 ), array( named( $cards, 'query' )[0]['attrs']['query']['postType'], named( $cards, 'query' )[0]['attrs']['query']['perPage'] ), 'cards: a Query Loop of at most 12' );
			truthy( false !== strpos( (string) ( named( $cards, 'post-template' )[0]['attrs']['className'] ?? '' ), 'wpbun-carousel-track' ), 'cards: the row is the list of the Query Loop' );
			$quotes = $section( $dynamic['carousel']['quotes'], array( 'title' => 'Reviews', 'items' => array( array( 'quote' => 'One' ), array( 'quote' => 'Two' ), array( 'quote' => 'Three' ) ) ) )['markup'];
			same( 3, preg_match_all( '/<p[^>]*>(One|Two|Three)<\/p>/', $quotes ), 'quotes: one slide an item' );
		}
	);

	check(
		'the table of contents links to anchors, and the link back lists the other pages of the guide without the one in view',
		static function () use ( $dynamic, $section ): void {
			$contents = $section( $dynamic['pillar']['contents'], array( 'title' => 'On this page', 'links' => array( array( 'label' => 'Costs', 'href' => '#costs' ), array( 'label' => 'Bad', 'href' => 'javascript:alert(1)' ), array( 'label' => '', 'href' => '#x' ) ) ) );
			same( array(), $contents['errors'], 'contents: errors' );
			truthy( false !== strpos( $contents['markup'], '<a href="#costs">Costs</a>' ), 'contents: a link to an anchor' );
			truthy( false === strpos( $contents['markup'], 'javascript:' ), 'contents: an unsafe address is not written' );
			$back  = $section( $dynamic['pillar']['back'], array( 'title' => 'The guide', 'hub' => array( 'label' => 'Back to the guide', 'href' => '/guide/' ), 'parents' => array( 9 ) ) );
			$query = named( blocks_of( $back['markup'] ), 'query' )[0]['attrs']['query'];
			same( array( 'page', array( 9 ), true ), array( $query['postType'], $query['parents'], ! empty( $query['excludeCurrent'] ) ), 'back: the pages under the same parent, without this one' );
			truthy( false !== strpos( $back['markup'], 'href="/guide/"' ), 'back: the link to the guide' );
			truthy( array() === named( blocks_of( $section( $dynamic['pillar']['back'], array( 'title' => 'The guide', 'hub' => array( 'label' => 'Back', 'href' => '/guide/' ) ) )['markup'] ), 'query' ), 'back: without a parent only the link' );
		}
	);
}

group( 'the carousel script and its base styles' );

check(
	'view.js: buttons, dots, arrow keys, names for screen readers, less motion respected, autoplay only on request and pausable, no markup from text',
	static function () use ( $plugin ): void {
		$js = (string) file_get_contents( wpbun_plugin_asset( 'view.js' ) );
		foreach ( array( '.wpbun-carousel-track', 'ArrowRight', 'ArrowLeft', "'Home'", 'End', 'aria-roledescription', 'aria-current', 'prefers-reduced-motion', 'wpbun-carousel-auto', 'wpbun-carousel__pause', 'document.hidden' ) as $needed ) {
			truthy( false !== strpos( $js, trim( $needed, "'" ) ), "view.js has no $needed" );
		}
		truthy( 1 !== preg_match( '/innerHTML|insertAdjacentHTML|document\.write|eval\(|fetch\(|XMLHttpRequest|https?:\/\//', $js ), 'view.js writes markup from text, or reaches for another host' );
		truthy( 1 === preg_match( "/classList\.contains\( 'wpbun-carousel-auto' \) \|\| calm\.matches/", $js ), 'autoplay is skipped unless asked for, and for a visitor who wants less motion' );
		truthy( strlen( $js ) < 14000, 'view.js has grown past 14 KB' );
	}
);

check(
	'blocks-adapter.css: the row scrolls and snaps without a script, and wraps onto rows in the editor',
	static function () use ( $plugin ): void {
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( wpbun_plugin_asset( 'blocks-adapter.css' ) ) );
		truthy( 1 === preg_match( '/:where\(\.wpbun-section \.wpbun-carousel-track\):not\(#wpbun\) \{[^}]*overflow-x: auto;[^}]*scroll-snap-type: x mandatory;/s', $css ), 'the row does not scroll and snap' );
		truthy( 1 === preg_match( '/:where\(\.editor-styles-wrapper \.wpbun-section \.wpbun-carousel-track\):not\(#wpbun\) \{[^}]*flex-wrap: wrap;[^}]*overflow-x: visible;/s', $css ), 'the row does not wrap in the editor' );
		truthy( false !== strpos( $css, 'scroll-snap-align: start' ), 'a slide has no snap point' );
	}
);

group( 'content types and the new instructions' );

check(
	'the short name of a content type: 3 to 20 lower-case letters, digits or underscores, and no name WordPress keeps',
	static function (): void {
		foreach ( array( 'project', 'team_member', 'a1b', 'location2' ) as $good ) {
			truthy( WPBun_AI_Builder_Content_Types::slug_ok( $good ), "$good is refused" );
		}
		foreach ( array( '', 'ab', 'Project', '1project', 'my-type', 'project_', 'a' . str_repeat( 'b', 20 ), 'pro ject', '../x' ) as $bad ) {
			truthy( ! WPBun_AI_Builder_Content_Types::slug_ok( $bad ), "$bad is accepted" );
		}
		foreach ( array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'category', 'tag', 'search', 'author', 'feed', 'blog', 'admin' ) as $reserved ) {
			truthy( in_array( $reserved, WPBun_AI_Builder_Content_Types::RESERVED, true ), "$reserved is not reserved" );
		}
		same( 'project_category', WPBun_AI_Builder_Content_Types::taxonomy( 'project' ), 'the taxonomy' );
		same( 'project_location', WPBun_AI_Builder_Content_Types::meta_key( 'project', 'location' ), 'the meta key' );
		truthy( WPBun_AI_Builder_Content_Types::MAX_TYPES <= 20 && WPBun_AI_Builder_Content_Types::MAX_FIELDS <= 12, 'the limits are small' );
	}
);

check(
	'a field value is stored only when it is a value of its kind',
	static function (): void {
		$clean = array( 'WPBun_AI_Builder_Content_Types', 'clean_value' );
		same( '12.5', $clean( 'number', ' 12.5 ' ), 'a number' );
		same( null, $clean( 'number', 'twelve' ), 'not a number' );
		same( '2026-03-31', $clean( 'date', '2026-03-31' ), 'a date' );
		same( null, $clean( 'date', '31/03/2026' ), 'a date in another shape' );
		same( null, $clean( 'date', '2026-02-30' ), 'a day that does not exist' );
		same( 'https://example.com/a', $clean( 'link', 'https://example.com/a' ), 'a link' );
		same( null, $clean( 'link', 'javascript:alert(1)' ), 'a script as a link' );
		same( 'Harlow Bay', $clean( 'text', '<b>Harlow Bay</b>' ), 'a text loses its tags' );
		same( null, $clean( 'text', str_repeat( 'a', 401 ) ), 'a text that is too long' );
		same( null, $clean( 'text', array( 'x' ) ), 'not a text' );
		same( '', $clean( 'number', '  ' ), 'an empty value' );
	}
);

check(
	'the instructions are wired: protocol 2 knows them, the history may put their settings back, uninstall keeps types that have entries',
	static function () use ( $plugin ): void {
		$fields = WPBun_AI_Builder_Protocol2_Dynamic::FIELDS;
		same( array( 'add_content_type', 'remove_content_type', 'create_entry', 'add_listing', 'add_carousel', 'setup_search', 'create_pillar_page' ), array_keys( $fields ), 'the instructions' );
		foreach ( WPBun_AI_Builder_Protocol2_Dynamic::SITE_WIDE as $do ) {
			truthy( isset( $fields[ $do ] ), "$do is site-wide but not an instruction" );
		}
		foreach ( array_keys( $fields ) as $do ) {
			// The table of the door names what carries each one out (the classes come from wpbun_plugin_shared()).
			truthy( isset( WPBun_AI_Builder_Protocol2_Dynamic::INSTRUCTIONS[ $do ] ) && is_callable( WPBun_AI_Builder_Protocol2_Dynamic::INSTRUCTIONS[ $do ] ), "no method for $do" );
		}
		same( array_keys( $fields ), array_keys( WPBun_AI_Builder_Protocol2_Dynamic::INSTRUCTIONS ), 'the table has one entry per instruction, no other' );
		// The fields are joined in the door of protocol 2; the request (protocol2-request) hands the instructions on
		// and reads the site's state before a site-wide one.
		$protocol = wpbun_plugin_source( 'protocol2' );
		$request  = wpbun_plugin_source( 'protocol2-request' );
		truthy( false !== strpos( $protocol, '+ WPBun_AI_Builder_Protocol2_Dynamic::FIELDS' ) && false !== strpos( $request, 'WPBun_AI_Builder_Protocol2_Dynamic::run(' ) && false !== strpos( $request, 'WPBun_AI_Builder_Protocol2_Dynamic::SITE_WIDE' ), 'protocol 2 does not hand them on' );
		// The list of settings a version may hold is in history-state; the door (edit-history) names it as its own.
		$history = wpbun_plugin_source( 'history-state' );
		truthy( false !== strpos( wpbun_plugin_source( 'edit-history' ), 'const OPTIONS = WPBun_AI_Builder_History_State::OPTIONS;' ), 'the door of the history does not hand its list of settings on' );
		preg_match( '/const OPTIONS = array\((.*?)\);/s', $history, $m );
		// The history names the two options by the registry's constants (core), not by the classes of dynamic/.
		foreach ( array( 'WPBun_AI_Builder_Options::TYPES', 'WPBun_AI_Builder_Options::DYNAMIC', "'posts_per_page'" ) as $option ) {
			truthy( false !== strpos( $m[1] ?? '', $option ), "the history cannot put $option back" );
		}
		// The types are their own kind on the list of what is stored. Deleting the plugin keeps them (uninstall.php
		// removes transients only), so content types with entries stay.
		truthy( false !== strpos( wpbun_plugin_source( 'options' ), "array( 'types', self::TYPES )" ) && false === strpos( (string) file_get_contents( dirname( wpbun_plugin_class_file( 'options' ), 3 ) . '/uninstall.php' ), 'TYPES' ), 'uninstall touches the content types' );
		// protocol2-dynamic is the door; the instructions are in the protocol2-dynamic-* classes.
		$sources = array( 'dynamic', 'content-types', 'protocol2-dynamic' );
		foreach ( preg_grep( '/class-wpbun-ai-builder-protocol2-dynamic-[a-z0-9-]+\.php$/', wpbun_plugin_class_files() ) as $part ) {
			$sources[] = substr( basename( $part, '.php' ), strlen( 'class-wpbun-ai-builder-' ) );
		}
		truthy( count( $sources ) >= 13, 'the classes of the round 5 instructions were not found' );
		foreach ( $sources as $name ) {
			$file = basename( wpbun_plugin_class_file( $name ) );
			$code = wpbun_plugin_source( $name );
			truthy( 1 !== preg_match( '/\$wpdb|->query\(|\beval\(|base64_decode|file_put_contents|wp_remote_|curl_/', $code ), "$file uses raw SQL, eval, a file write or the network" );
			truthy( 1 === preg_match( "/defined\( 'ABSPATH' \) \|\| exit;/", $code ), "$file can be opened directly" );
		}
	}
);

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . " failed\n";
if ( array() !== $failed ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
