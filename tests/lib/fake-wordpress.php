<?php
/**
 * TEST STUBS. Not WordPress.
 *
 * A WordPress that lives in memory, just big enough for tests/edit-history.php to run the history and the
 * inline edits of "Edit with AI" with plain PHP: options, posts with meta, revisions (with WordPress's own limit and
 * pruning), the bin, template parts, users with capabilities, hooks, and the block parser and serializer. Each
 * function does what the real one does for the values those tests use, and nothing more. What only a real WordPress
 * shows is checked in tests/in-wordpress/steps/14-history.php and tests/browser/inline-edit.mjs.
 *
 * Never load this file inside WordPress, and never together with tests/run.php's own checks: it defines functions
 * the plugin's pure classes test for with function_exists().
 */

if ( defined( 'ABSPATH' ) && ! defined( 'WPBUN_AI_BUILDER_TEST_STUBS' ) ) {
	return;
}

/**
 * Everything the fake site holds. Reset with fake_wp_reset().
 */
$GLOBALS['fake_wp'] = array();

/** Start a new, empty site. */
function fake_wp_reset(): void {
	$GLOBALS['fake_wp'] = array(
		'options'   => array(),
		'posts'     => array(),
		'meta'      => array(),
		'next'      => 1,
		'hooks'     => $GLOBALS['fake_wp']['hooks'] ?? array(),
		'user'      => 1,
		'caps'      => array( '*' ),
		'deny'      => array(),
		// What WP_POST_REVISIONS would be: true (keep all), false (off) or a number.
		'revisions' => true,
		'parts'     => array(
			'header' => "<!-- wp:paragraph -->\n<p>Theme header</p>\n<!-- /wp:paragraph -->",
			'footer' => "<!-- wp:paragraph -->\n<p>Theme footer</p>\n<!-- /wp:paragraph -->",
		),
		'types'     => array(
			'page'             => true,
			'post'             => true,
			'wp_navigation'    => true,
			'wp_global_styles' => true,
			'wp_template_part' => true,
			'revision'         => false,
		),
	);
	$GLOBALS['shortcode_tags'] = array( 'gallery' => '__return_empty_string' );
}

/** Test stub of WP_Error. */
class WP_Error {
	public $code;
	public $message;
	public $data;

	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}

	public function get_error_code() {
		return $this->code;
	}

	public function get_error_message() {
		return $this->message;
	}

	public function get_error_data() {
		return $this->data;
	}

	public function add_data( $data ) {
		$this->data = $data;
	}
}

/** Test stub of WP_Post. */
class WP_Post {
	public $ID = 0;
	public $post_type = 'post';
	public $post_status = 'draft';
	public $post_title = '';
	public $post_name = '';
	public $post_content = '';
	public $post_excerpt = '';
	public $post_parent = 0;
	public $post_author = 0;
	public $post_date = '';
	public $menu_order = 0;
	public $comment_status = 'open';
	public $comment_count = 0;

	public function __construct( array $fields ) {
		foreach ( $fields as $key => $value ) {
			$this->$key = $value;
		}
	}
}

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

// ---------------------------------------------------------------------- words

function __( $text, $domain = '' ) {
	return $text;
}

function _n( $single, $plural, $number, $domain = '' ) {
	return 1 === (int) $number ? $single : $plural;
}

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text ) ) );
}

function sanitize_text_field( $text ) {
	return trim( (string) preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) );
}

function wp_json_encode( $data, $flags = 0 ) {
	return json_encode( $data, $flags );
}

function wp_date( $format, $timestamp = null ) {
	return gmdate( $format, null === $timestamp ? time() : $timestamp );
}

function wp_slash( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'wp_slash', $value );
	}

	return is_string( $value ) ? addslashes( $value ) : $value;
}

function wp_unslash( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'wp_unslash', $value );
	}

	return is_string( $value ) ? stripslashes( $value ) : $value;
}

/** Test stub of wp_kses_allowed_html(): a few inline tags of the `post` list. */
function wp_kses_allowed_html( $context = 'post' ) {
	return array(
		'a'      => array( 'href' => true, 'title' => true, 'target' => true, 'rel' => true, 'class' => true ),
		'strong' => array( 'class' => true ),
		'em'     => array(),
		'span'   => array( 'class' => true ),
		'br'     => array(),
		'code'   => array(),
	);
}

/** Test stub of wp_kses(): tags not allowed go (their words stay), attributes not allowed go, script addresses go. */
function wp_kses( $html, $allowed, $protocols = array() ) {
	return (string) preg_replace_callback(
		'/<(\/?)([a-zA-Z][a-zA-Z0-9]*)\b([^>]*)>/',
		static function ( array $m ) use ( $allowed ): string {
			$name = strtolower( $m[2] );
			if ( ! isset( $allowed[ $name ] ) ) {
				return '';
			}
			if ( '/' === $m[1] ) {
				return '</' . $name . '>';
			}
			$attrs = '';
			preg_match_all( '/([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*"([^"]*)"/', $m[3], $found, PREG_SET_ORDER );
			foreach ( $found as $attr ) {
				$key = strtolower( $attr[1] );
				if ( empty( $allowed[ $name ][ $key ] ) || ( 'href' === $key && 1 === preg_match( '/^\s*(javascript|data|vbscript):/i', html_entity_decode( $attr[2] ) ) ) ) {
					continue;
				}
				$attrs .= ' ' . $key . '="' . $attr[2] . '"';
			}

			return '<' . $name . $attrs . '>';
		},
		(string) $html
	);
}

function has_shortcode( $content, $tag ) {
	return 1 === preg_match( '/\[' . preg_quote( $tag, '/' ) . '\b[^\]]*\]/', (string) $content );
}

// ---------------------------------------------------------------------- hooks

function add_filter( $name, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['fake_wp']['hooks'][ $name ][] = array( $callback, $args );

	return true;
}

function add_action( $name, $callback, $priority = 10, $args = 1 ) {
	return add_filter( $name, $callback, $priority, $args );
}

function has_filter( $name, $callback = false ) {
	return ! empty( $GLOBALS['fake_wp']['hooks'][ $name ] );
}

function has_action( $name, $callback = false ) {
	return has_filter( $name, $callback );
}

function apply_filters( $name, $value, ...$more ) {
	foreach ( $GLOBALS['fake_wp']['hooks'][ $name ] ?? array() as $hook ) {
		$value = call_user_func_array( $hook[0], array_slice( array_merge( array( $value ), $more ), 0, $hook[1] ) );
	}

	return $value;
}

function do_action( $name, ...$args ) {
	foreach ( $GLOBALS['fake_wp']['hooks'][ $name ] ?? array() as $hook ) {
		call_user_func_array( $hook[0], array_slice( $args, 0, $hook[1] ) );
	}
}

// ---------------------------------------------------------------------- options

function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['fake_wp']['options'] ) ? $GLOBALS['fake_wp']['options'][ $name ] : $default;
}

function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['fake_wp']['options'][ $name ] = $value;

	return true;
}

function delete_option( $name ) {
	unset( $GLOBALS['fake_wp']['options'][ $name ] );

	return true;
}

// ---------------------------------------------------------------------- users

function get_current_user_id() {
	return (int) $GLOBALS['fake_wp']['user'];
}

function is_user_logged_in() {
	return $GLOBALS['fake_wp']['user'] > 0;
}

function get_userdata( $id ) {
	return $id > 0 ? (object) array( 'ID' => $id, 'display_name' => 'User ' . $id ) : false;
}

/** Test stub of current_user_can(): the list in fake_wp.caps ('*' is everything); posts in fake_wp.deny are off limits. */
function current_user_can( $cap, ...$args ) {
	$caps = $GLOBALS['fake_wp']['caps'];
	if ( in_array( $cap, array( 'edit_post', 'delete_post', 'publish_post' ), true ) ) {
		if ( in_array( (int) ( $args[0] ?? 0 ), $GLOBALS['fake_wp']['deny'], true ) ) {
			return false;
		}
		$cap = 'edit_pages';
	}

	return in_array( '*', $caps, true ) ? 'unfiltered_html' !== $cap || ! in_array( '-unfiltered_html', $caps, true ) : in_array( $cap, $caps, true );
}

// ---------------------------------------------------------------------- posts

function register_post_type( $name, $args = array() ) {
	$GLOBALS['fake_wp']['types'][ $name ] = in_array( 'revisions', (array) ( $args['supports'] ?? array() ), true );
}

function post_type_supports( $type, $feature ) {
	return 'revisions' === $feature && ! empty( $GLOBALS['fake_wp']['types'][ $type ] );
}

function get_post( $id = null, $output = 'OBJECT' ) {
	if ( $id instanceof WP_Post ) {
		return $id;
	}
	$post = $GLOBALS['fake_wp']['posts'][ (int) $id ] ?? null;

	return null === $post ? null : clone $post;
}

function get_post_status( $id ) {
	$post = get_post( $id );

	return $post ? $post->post_status : false;
}

function get_post_type( $id ) {
	$post = get_post( $id );

	return $post ? $post->post_type : false;
}

function get_post_field( $field, $id, $context = 'display' ) {
	$post = get_post( $id );

	return $post ? $post->$field : '';
}

function get_page_uri( $id ) {
	$post = get_post( $id );

	return $post ? $post->post_name : '';
}

function get_post_meta( $id, $key = '', $single = false ) {
	if ( '' === $key ) {
		return array_map( static function ( $value ) { return array( $value ); }, $GLOBALS['fake_wp']['meta'][ (int) $id ] ?? array() );
	}
	$value = $GLOBALS['fake_wp']['meta'][ (int) $id ][ $key ] ?? null;

	return null === $value ? ( $single ? '' : array() ) : ( $single ? $value : array( $value ) );
}

function update_post_meta( $id, $key, $value ) {
	$GLOBALS['fake_wp']['meta'][ (int) $id ][ $key ] = wp_unslash( $value );

	return true;
}

function delete_post_meta( $id, $key ) {
	unset( $GLOBALS['fake_wp']['meta'][ (int) $id ][ $key ] );

	return true;
}

function wp_set_object_terms( $id, $terms, $taxonomy, $append = false ) {
	// tests/lib/term-wordpress.php keeps terms, when it is loaded.
	return function_exists( 'fake_terms_set' ) ? fake_terms_set( $id, $terms, $taxonomy, $append ) : array();
}

function wp_insert_post( $data, $wp_error = false ) {
	$data = wp_unslash( $data );
	$id   = $GLOBALS['fake_wp']['next']++;
	$post = new WP_Post(
		array(
			'ID'           => $id,
			'post_type'    => (string) ( $data['post_type'] ?? 'post' ),
			'post_status'  => (string) ( $data['post_status'] ?? 'draft' ),
			'post_title'   => (string) ( $data['post_title'] ?? '' ),
			'post_name'    => (string) ( $data['post_name'] ?? '' ),
			'post_content' => (string) ( $data['post_content'] ?? '' ),
			'post_parent'  => (int) ( $data['post_parent'] ?? 0 ),
			'post_author'  => (int) ( $data['post_author'] ?? get_current_user_id() ),
			'post_date'    => (string) ( $data['post_date'] ?? gmdate( 'Y-m-d H:i:s' ) ),
			'post_excerpt' => (string) ( $data['post_excerpt'] ?? '' ),
			'menu_order'   => (int) ( $data['menu_order'] ?? 0 ),
		)
	);
	$GLOBALS['fake_wp']['posts'][ $id ] = $post;

	return $id;
}

/** Test stub of wp_update_post(): stores the fields, then keeps a revision the way WordPress does (limit and pruning). */
function wp_update_post( $data, $wp_error = false ) {
	$data = wp_unslash( $data );
	$id   = (int) ( $data['ID'] ?? 0 );
	if ( ! isset( $GLOBALS['fake_wp']['posts'][ $id ] ) ) {
		return $wp_error ? new WP_Error( 'invalid_post', 'Invalid post ID.' ) : 0;
	}
	$post    = $GLOBALS['fake_wp']['posts'][ $id ];
	$changed = isset( $data['post_content'] ) && $data['post_content'] !== $post->post_content;
	foreach ( array( 'post_content', 'post_title', 'post_status', 'post_name', 'post_excerpt', 'post_author', 'post_date', 'comment_status' ) as $field ) {
		if ( isset( $data[ $field ] ) ) {
			$post->$field = (string) $data[ $field ];
		}
	}
	foreach ( array( 'post_parent', 'menu_order' ) as $field ) {
		if ( isset( $data[ $field ] ) ) {
			$post->$field = (int) $data[ $field ];
		}
	}
	$keep = $GLOBALS['fake_wp']['revisions'];
	if ( $changed && false !== $keep && 0 !== $keep && post_type_supports( $post->post_type, 'revisions' ) ) {
		_wp_put_post_revision( $id );
		if ( true !== $keep ) {
			$all = array_reverse( wp_get_post_revisions( $id, array( 'check_enabled' => false ) ) );
			foreach ( array_slice( $all, 0, max( 0, count( $all ) - (int) $keep ) ) as $old ) {
				wp_delete_post( $old->ID, true );
			}
		}
	}

	return $id;
}

function wp_publish_post( $id ) {
	wp_update_post( array( 'ID' => (int) $id, 'post_status' => 'publish' ) );
}

function _wp_put_post_revision( $post = null, $autosave = false ) {
	$parent = get_post( $post );

	return wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'revision',
				'post_status'  => 'inherit',
				'post_parent'  => $parent->ID,
				'post_name'    => $parent->ID . '-revision-v1',
				'post_title'   => $parent->post_title,
				'post_content' => $parent->post_content,
			)
		)
	);
}

/** Test stub of wp_get_post_revisions(): newest first; nothing when revisions are off, unless check_enabled is false. */
function wp_get_post_revisions( $id, $args = array() ) {
	$keep = $GLOBALS['fake_wp']['revisions'];
	if ( false !== ( $args['check_enabled'] ?? true ) && ( false === $keep || 0 === $keep ) ) {
		return array();
	}
	$out = array();
	foreach ( array_reverse( $GLOBALS['fake_wp']['posts'], true ) as $post ) {
		if ( 'revision' === $post->post_type && (int) $post->post_parent === (int) $id ) {
			$out[ $post->ID ] = clone $post;
		}
	}

	return isset( $args['numberposts'] ) ? array_slice( $out, 0, (int) $args['numberposts'], true ) : $out;
}

function wp_is_post_autosave( $post ) {
	return false;
}

function wp_delete_post( $id, $force = false ) {
	$post = get_post( $id );
	if ( ! $post ) {
		return false;
	}
	$check = apply_filters( 'pre_delete_post', null, $post, $force );
	if ( null !== $check ) {
		return $check;
	}
	do_action( 'before_delete_post', $post->ID, $post );
	foreach ( wp_get_post_revisions( $post->ID, array( 'check_enabled' => false ) ) as $revision ) {
		wp_delete_post( $revision->ID, true );
	}
	unset( $GLOBALS['fake_wp']['posts'][ $post->ID ], $GLOBALS['fake_wp']['meta'][ $post->ID ] );

	return $post;
}

function wp_trash_post( $id ) {
	$post = $GLOBALS['fake_wp']['posts'][ (int) $id ] ?? null;
	if ( ! $post || 'trash' === $post->post_status ) {
		return false;
	}
	update_post_meta( $post->ID, '_wp_trash_meta_status', $post->post_status );
	$post->post_status = 'trash';

	return $post;
}

function wp_untrash_post( $id ) {
	$post = $GLOBALS['fake_wp']['posts'][ (int) $id ] ?? null;
	if ( ! $post || 'trash' !== $post->post_status ) {
		return false;
	}
	$post->post_status = 'draft';
	delete_post_meta( $post->ID, '_wp_trash_meta_status' );

	return $post;
}

/** Test stub of get_posts(): by type and status, ordered by ID. */
function get_posts( $args = array() ) {
	$types    = (array) ( $args['post_type'] ?? 'post' );
	$statuses = (array) ( $args['post_status'] ?? 'publish' );
	$out      = array();
	foreach ( $GLOBALS['fake_wp']['posts'] as $post ) {
		if ( in_array( $post->post_type, $types, true ) && ( in_array( 'any', $statuses, true ) || in_array( $post->post_status, $statuses, true ) ) && ( ! isset( $args['name'] ) || $post->post_name === $args['name'] ) && ( ! isset( $args['title'] ) || $post->post_title === $args['title'] ) ) {
			$out[] = clone $post;
		}
	}
	usort(
		$out,
		static function ( $a, $b ) use ( $args ) {
			// By date when asked (the newest menu is the header's), then by ID.
			$by = 'date' === ( $args['orderby'] ?? '' ) ? array( $a->post_date, $a->ID ) <=> array( $b->post_date, $b->ID ) : $a->ID <=> $b->ID;

			return 'DESC' === ( $args['order'] ?? 'DESC' ) ? -$by : $by;
		}
	);
	$limit = (int) ( $args['numberposts'] ?? 5 );
	if ( $limit > 0 ) {
		$out = array_slice( $out, 0, $limit );
	}

	return 'ids' === ( $args['fields'] ?? '' ) ? array_map(
		static function ( $post ) {
			return $post->ID;
		},
		$out
	) : $out;
}

// ---------------------------------------------------------------------- the theme's header and footer

function wp_is_block_theme() {
	return true;
}

function get_stylesheet() {
	return 'hello-wpbun';
}

/** Test stub of get_block_template(): the customised template part when there is one, else the theme's file. */
function get_block_template( $id, $type = 'wp_template' ) {
	$slug = (string) substr( (string) strrchr( $id, '/' ), 1 );
	foreach ( $GLOBALS['fake_wp']['posts'] as $post ) {
		if ( 'wp_template_part' === $post->post_type && 'publish' === $post->post_status && $post->post_name === $slug ) {
			return (object) array( 'wp_id' => $post->ID, 'content' => $post->post_content );
		}
	}
	if ( ! isset( $GLOBALS['fake_wp']['parts'][ $slug ] ) ) {
		return null;
	}

	return (object) array( 'wp_id' => 0, 'content' => $GLOBALS['fake_wp']['parts'][ $slug ] );
}

// ---------------------------------------------------------------------- blocks

/** Test stub of parse_blocks(): the same tree WordPress's parser gives, for well-formed markup. */
function parse_blocks( $content ) {
	$content = (string) $content;
	$pattern = '/<!--\s+(\/)?wp:([a-z][a-z0-9_-]*\/)?([a-z][a-z0-9_-]*)\s+((?:\{(?:(?!\}\s+\/?-->).)*+\}\s+)?)(\/)?-->/s';
	$free    = static function ( string $html ): array {
		return array(
			'blockName'    => null,
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => $html,
			'innerContent' => array( $html ),
		);
	};
	$make    = static function ( string $name, string $json ): array {
		$attrs = '' === trim( $json ) ? array() : json_decode( trim( $json ), true );

		return array(
			'blockName'    => $name,
			'attrs'        => is_array( $attrs ) ? $attrs : array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
	};
	$out     = array();
	$stack   = array();
	$at      = 0;
	$add     = static function ( array $block ) use ( &$out, &$stack ): void {
		if ( array() === $stack ) {
			$out[] = $block;

			return;
		}
		$top                                    = count( $stack ) - 1;
		$stack[ $top ]['innerBlocks'][]  = $block;
		$stack[ $top ]['innerContent'][] = null;
	};
	$text    = static function ( string $html ) use ( &$out, &$stack, $free ): void {
		if ( '' === $html ) {
			return;
		}
		if ( array() === $stack ) {
			$out[] = $free( $html );

			return;
		}
		$top                                    = count( $stack ) - 1;
		$stack[ $top ]['innerHTML']     .= $html;
		$stack[ $top ]['innerContent'][] = $html;
	};
	preg_match_all( $pattern, $content, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	foreach ( $found as $m ) {
		$text( substr( $content, $at, $m[0][1] - $at ) );
		$at   = $m[0][1] + strlen( $m[0][0] );
		$name = ( '' === ( $m[2][0] ?? '' ) ? 'core/' : $m[2][0] ) . $m[3][0];
		if ( '/' === ( $m[1][0] ?? '' ) ) {
			$block = array_pop( $stack );
			$add( $block );
		} elseif ( '/' === ( $m[5][0] ?? '' ) ) {
			$add( $make( $name, $m[4][0] ?? '' ) );
		} else {
			$stack[] = $make( $name, $m[4][0] ?? '' );
		}
	}
	$text( (string) substr( $content, $at ) );

	return $out;
}

function serialize_block_attributes( $attrs ) {
	return str_replace(
		array( '--', '<', '>', '&', '\\"' ),
		array( '\\u002d\\u002d', '\\u003c', '\\u003e', '\\u0026', '\\u0022' ),
		(string) json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
	);
}

function serialize_block( $block ) {
	$content = '';
	$n       = 0;
	foreach ( $block['innerContent'] as $piece ) {
		$content .= is_string( $piece ) ? $piece : serialize_block( $block['innerBlocks'][ $n++ ] );
	}
	if ( null === $block['blockName'] ) {
		return $content;
	}
	$name  = 0 === strpos( $block['blockName'], 'core/' ) ? substr( $block['blockName'], 5 ) : $block['blockName'];
	$attrs = empty( $block['attrs'] ) ? '' : serialize_block_attributes( $block['attrs'] ) . ' ';

	return '' === $content ? '<!-- wp:' . $name . ' ' . $attrs . '/-->' : '<!-- wp:' . $name . ' ' . $attrs . '-->' . $content . '<!-- /wp:' . $name . ' -->';
}

function serialize_blocks( $blocks ) {
	return implode( '', array_map( 'serialize_block', $blocks ) );
}

// Read by get_site (WPBun_AI_Builder_Dynamic::summary): no categories, unless tests/lib/term-wordpress.php is loaded.
function get_terms( $args = array() ) {
	return function_exists( 'fake_terms_get' ) ? fake_terms_get( (array) $args ) : array();
}

fake_wp_reset();

// ---------------------------------------------------------------------- popups

if ( ! function_exists( 'current_time' ) ) {
	/** Test stub of current_time(): the date in UTC, or the one a test set. */
	function current_time( $type ) {
		return 'Y-m-d' === $type && isset( $GLOBALS['fake_wp']['today'] ) ? $GLOBALS['fake_wp']['today'] : gmdate( 'mysql' === $type ? 'Y-m-d H:i:s' : $type );
	}
}

if ( ! function_exists( 'get_post_modified_time' ) ) {
	/** Test stub of get_post_modified_time(). */
	function get_post_modified_time( $format = 'U', $gmt = false, $post = null ) {
		return gmdate( $format );
	}
}

if ( ! function_exists( 'wp_get_attachment_image_url' ) ) {
	/** Test stub of wp_get_attachment_image_url(): an attachment's address in the fake uploads. */
	function wp_get_attachment_image_url( $id, $size = 'thumbnail' ) {
		$post = get_post( (int) $id );

		return $post && 'attachment' === $post->post_type ? 'http://example.test/wp-content/uploads/' . $post->post_name . '.jpg' : false;
	}
}

if ( ! function_exists( 'do_blocks' ) ) {
	/** Test stub of do_blocks(): the blocks' own HTML, without their comments and without render filters. */
	function do_blocks( $content ) {
		return (string) preg_replace( '/<!--\s+\/?wp:[^>]*?-->\n?/', '', (string) $content );
	}
}

if ( ! class_exists( 'WP_Block' ) ) {
	/** Test stub of WP_Block: draws a parsed block as do_blocks() does, with the filters of its type. */
	class WP_Block {
		/** @var array */
		public $parsed;
		/** @var array */
		public $context;

		public function __construct( $block, $context = array() ) {
			$this->parsed  = $block;
			$this->context = $context;
		}

		public function render() {
			$html = do_blocks( serialize_block( $this->parsed ) );

			return function_exists( 'apply_filters' ) ? apply_filters( 'render_block_' . $this->parsed['blockName'], $html, $this->parsed, $this ) : $html;
		}
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	/** Test stub of is_admin(): the front of the site. */
	function is_admin() {
		return false;
	}
}

if ( ! function_exists( 'wp_get_attachment_metadata' ) ) {
	/** Test stub of wp_get_attachment_metadata(). */
	function wp_get_attachment_metadata( $id ) {
		$meta = get_post_meta( (int) $id, '_wp_attachment_metadata', true );

		return is_array( $meta ) ? $meta : false;
	}
}

if ( ! function_exists( 'get_attached_file' ) ) {
	/** Test stub of get_attached_file(): the _wp_attached_file meta, empty when there is none. */
	function get_attached_file( $id ) {
		return (string) get_post_meta( (int) $id, '_wp_attached_file', true );
	}
}

if ( ! function_exists( 'post_type_exists' ) ) {
	function post_type_exists( $type ) {
		return in_array( $type, array( 'page', 'post', 'attachment' ), true ) || isset( $GLOBALS['wp_post_types'][ $type ] );
	}
}

if ( ! function_exists( 'is_post_type_viewable' ) ) {
	function is_post_type_viewable( $type ) {
		return 'attachment' !== $type;
	}
}

if ( ! function_exists( 'get_post_type_object' ) ) {
	/** Test stub of get_post_type_object(): a registered type, or the three built in, none with an archive. */
	function get_post_type_object( $type ) {
		if ( isset( $GLOBALS['wp_post_types'][ $type ] ) && is_object( $GLOBALS['wp_post_types'][ $type ] ) ) {
			return $GLOBALS['wp_post_types'][ $type ];
		}

		return post_type_exists( $type ) ? (object) array( 'name' => $type, 'has_archive' => false, 'public' => true ) : null;
	}
}

if ( ! function_exists( 'get_page_template_slug' ) ) {
	/** Test stub of get_page_template_slug(): the template a page picked, kept as `_wp_page_template`. */
	function get_page_template_slug( $post = null ) {
		$id = is_object( $post ) ? (int) $post->ID : (int) $post;

		return (string) get_post_meta( $id, '_wp_page_template', true );
	}
}

if ( ! function_exists( 'get_post_time' ) ) {
	/** Test stub of get_post_time(): the post's date (or a fixed one) in the format asked for. */
	function get_post_time( $format = 'U', $gmt = false, $post = null ) {
		$post = get_post( $post );
		$time = strtotime( (string) ( $post->post_date ?? '' ) );

		return gmdate( $format, false === $time ? 1764000000 : $time );
	}
}

if ( ! function_exists( 'get_post_modified_time' ) ) {
	/** Test stub of get_post_modified_time(): as get_post_time(). */
	function get_post_modified_time( $format = 'U', $gmt = false, $post = null ) {
		return get_post_time( $format, $gmt, $post );
	}
}

if ( ! function_exists( 'add_query_arg' ) ) {
	/** Test stub of add_query_arg( array, url ): the arguments added to the address. */
	function add_query_arg( $args, $url = '' ) {
		$url = (string) $url;

		return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( (array) $args );
	}
}

if ( ! function_exists( 'get_post_ancestors' ) ) {
	/** Test stub of get_post_ancestors(): the parents of a post, nearest first. */
	function get_post_ancestors( $post ) {
		$post = get_post( $post );
		$out  = array();
		while ( $post && (int) ( $post->post_parent ?? 0 ) > 0 && count( $out ) < 20 ) {
			$out[] = (int) $post->post_parent;
			$post  = get_post( (int) $post->post_parent );
		}

		return $out;
	}
}

if ( ! function_exists( 'get_the_title' ) ) {
	/** Test stub of get_the_title(): the post's title as stored. */
	function get_the_title( $post = 0 ) {
		$post = get_post( $post );

		return $post ? (string) $post->post_title : '';
	}
}
