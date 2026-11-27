<?php
/**
 * TEST TOOL. What tests/mcp.php adds to the WordPress in memory (lib/fake-wordpress.php): addresses, transients with
 * a clock of their own, the users who are administrators, nonces and the REST request and response.
 *
 *   $GLOBALS['fake_mcp']['home']      the site's address
 *   $GLOBALS['fake_mcp']['transient'] name => value, time it ends
 *   $GLOBALS['fake_mcp']['admins']    ids of the users who may manage the site
 *   $GLOBALS['fake_mcp']['routes']    what register_rest_route() was called with
 */

function fake_mcp_reset(): void {
	$GLOBALS['fake_mcp'] = array(
		'home'      => 'https://example.test',
		'transient' => array(),
		'admins'    => array( 1 ),
		'routes'    => array(),
		'redirect'  => '',
	);
}
fake_mcp_reset();

define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

function home_url( $path = '' ) {
	return $GLOBALS['fake_mcp']['home'] . ( '' === (string) $path ? '' : '/' . ltrim( (string) $path, '/' ) );
}
function rest_url( $path = '' ) {
	return home_url( 'wp-json/' . ltrim( (string) $path, '/' ) );
}
function admin_url( $path = '' ) {
	return home_url( 'wp-admin/' . ltrim( (string) $path, '/' ) );
}
function is_ssl() {
	return 0 === strpos( $GLOBALS['fake_mcp']['home'], 'https://' );
}
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( (string) $url, $component );
}
function untrailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' );
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function esc_url_raw( $url ) {
	return (string) $url;
}
function wp_specialchars_decode( $text, $quotes = ENT_NOQUOTES ) {
	return htmlspecialchars_decode( (string) $text, ENT_QUOTES );
}
function get_template() {
	return 'hello-wpbun';
}
function wp_get_theme( $stylesheet = '' ) {
	return new class() {
		public function get( $what ) {
			return 'Version' === $what ? '1.0.0' : 'Hello WPBun';
		}
		public function get_stylesheet() {
			return 'hello-wpbun';
		}
		public function get_template() {
			return 'hello-wpbun';
		}
		public function exists() {
			return true;
		}
		public function get_page_templates( $post = null, $type = 'page' ) {
			return array( 'wpbun-canvas' => 'Canvas' );
		}
	};
}
function get_edit_post_link( $id = 0, $context = 'display' ) {
	return admin_url( 'post.php?post=' . (int) $id . '&action=edit' );
}
function get_preview_post_link( $id = 0 ) {
	return home_url( '?page_id=' . (int) ( is_object( $id ) ? $id->ID : $id ) . '&preview=true' );
}
function get_permalink( $post = 0 ) {
	$post = is_object( $post ) ? $post : get_post( (int) $post );

	return $post ? home_url( $post->post_name . '/' ) : false;
}
function get_post_thumbnail_id( $post = 0 ) {
	return (int) get_post_meta( (int) ( is_object( $post ) ? $post->ID : $post ), '_thumbnail_id', true );
}
function wp_attachment_is_image( $post = null ) {
	$post = is_object( $post ) ? $post : get_post( (int) $post );

	return $post && 'attachment' === $post->post_type;
}
function wp_get_attachment_image_src( $id, $size = 'thumbnail' ) {
	return array( home_url( 'wp-content/uploads/picture-' . (int) $id . '.png' ), 800, 200, false );
}
function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) {
	$GLOBALS['fake_mcp']['loaded'][] = 'style:' . basename( (string) $src );
}
function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $args = false ) {
	$GLOBALS['fake_mcp']['loaded'][] = 'script:' . basename( (string) $src );
}
function wp_script_is( $handle, $status = 'enqueued' ) {
	return in_array( 'script:kit.js', $GLOBALS['fake_mcp']['loaded'] ?? array(), true );
}
function wp_localize_script( $handle, $name, $data ) {
	return true;
}
function plugins_url( $path = '', $plugin = '' ) {
	return home_url( 'wp-content/plugins/wpbun-ai-builder/' . ltrim( (string) $path, '/' ) );
}
function attachment_url_to_postid( $url ) {
	return 1 === preg_match( '#/uploads/known-(\d+)(-scaled)?\.webp$#', (string) $url, $m ) ? (int) $m[1] : 0;
}
function wp_get_upload_dir() {
	return array( 'baseurl' => home_url( 'wp-content/uploads' ) );
}
function wp_remote_get( $url, $args = array() ) {
	// Every request is noted, so a test can say none was made.
	$GLOBALS['fake_http'][] = (string) $url;

	return new WP_Error( 'offline', 'The tests reach no network.' );
}
function wp_remote_retrieve_response_code( $answer ) {
	return 0;
}
function wp_remote_retrieve_body( $answer ) {
	return '';
}
function wp_count_posts( $type = 'post' ) {
	$count = 0;
	foreach ( $GLOBALS['fake_wp']['posts'] as $post ) {
		$count += $post->post_type === $type && 'publish' === $post->post_status ? 1 : 0;
	}

	return (object) array(
		'publish' => $count,
		'draft'   => 0,
	);
}
function esc_html_e( $text, $domain = '' ) {
	echo esc_html( $text );
}
function esc_attr_e( $text, $domain = '' ) {
	echo esc_attr( $text );
}
function esc_html__( $text, $domain = '' ) {
	return esc_html( $text );
}
function esc_attr__( $text, $domain = '' ) {
	return esc_attr( $text );
}
if ( ! function_exists( 'translate' ) ) {
	function translate( $text, $domain = 'default' ) {
		return $text;
	}
}
if ( ! function_exists( 'is_email' ) ) {
	function is_email( $value ) {
		return is_string( $value ) && false !== filter_var( $value, FILTER_VALIDATE_EMAIL ) ? $value : false;
	}
}
function checked( $value, $current = true, $echo = true ) {
	$out = $value === $current ? " checked='checked'" : '';
	if ( $echo ) {
		echo $out;
	}

	return $out;
}
function disabled( $value, $current = true, $echo = true ) {
	$out = $value === $current ? " disabled='disabled'" : '';
	if ( $echo ) {
		echo $out;
	}

	return $out;
}
function get_bloginfo( $what = '' ) {
	return 'name' === $what ? 'Example site' : '';
}
function nocache_headers() {
}
function status_header( $code ) {
}
function date_i18n( $format, $time = false ) {
	return gmdate( 'j M Y', (int) $time );
}
function human_time_diff( $from, $to = 0 ) {
	return ( (int) $to - (int) $from ) . ' seconds';
}

function set_transient( $name, $value, $life = 0 ) {
	$GLOBALS['fake_mcp']['transient'][ $name ] = array( $value, $life > 0 ? time() + (int) $life : 0 );

	return true;
}
function get_transient( $name ) {
	$row = $GLOBALS['fake_mcp']['transient'][ $name ] ?? null;
	if ( null === $row || ( $row[1] > 0 && $row[1] < time() ) ) {
		return false;
	}

	return $row[0];
}
function delete_transient( $name ) {
	unset( $GLOBALS['fake_mcp']['transient'][ $name ] );

	return true;
}

function user_can( $user, $cap ) {
	$id = is_object( $user ) ? (int) $user->ID : (int) $user;

	return in_array( $id, $GLOBALS['fake_mcp']['admins'], true );
}
function wp_set_current_user( $id ) {
	$GLOBALS['fake_wp']['user'] = (int) $id;
}
function wp_get_current_user() {
	return get_userdata( (int) $GLOBALS['fake_wp']['user'] );
}
function wp_create_nonce( $action ) {
	return 'nonce-' . md5( $action . '|' . $GLOBALS['fake_wp']['user'] );
}
function wp_verify_nonce( $nonce, $action ) {
	return wp_create_nonce( $action ) === $nonce ? 1 : false;
}
function wp_redirect( $url ) {
	$GLOBALS['fake_mcp']['redirect'] = (string) $url;

	return true;
}
function register_rest_route( $space, $route, $args = array() ) {
	$GLOBALS['fake_mcp']['routes'][ $route ] = $args;

	return true;
}
function get_page_by_path( $path, $output = 'OBJECT', $type = 'page' ) {
	foreach ( $GLOBALS['fake_wp']['posts'] as $post ) {
		if ( $post->post_type === $type && $post->post_name === $path ) {
			return $post;
		}
	}

	return null;
}

/** The request of a REST route, as far as the plugin reads it. */
class WP_REST_Request {
	public $method  = 'POST';
	public $route   = '';
	public $body    = '';
	public $headers = array();
	public $params  = array();

	public function get_method() {
		return $this->method;
	}
	public function get_route() {
		return $this->route;
	}
	public function get_body() {
		return $this->body;
	}
	public function get_header( $name ) {
		return $this->headers[ strtolower( str_replace( '_', '-', $name ) ) ] ?? null;
	}
	public function get_headers() {
		return $this->headers;
	}
	public function get_json_params() {
		$json = json_decode( $this->body, true );

		return is_array( $json ) ? $json : null;
	}
	public function get_body_params() {
		return $this->params;
	}
	public function get_param( $name ) {
		return $this->params[ $name ] ?? null;
	}
}

/** The answer of a REST route. */
class WP_REST_Response {
	public $data;
	public $status;
	public $headers = array();

	public function __construct( $data = null, $status = 200 ) {
		$this->data   = $data;
		$this->status = $status;
	}
	public function header( $name, $value ) {
		$this->headers[ $name ] = $value;
	}
	public function set_headers( $headers ) {
		$this->headers = (array) $headers;
	}
	public function get_status() {
		return $this->status;
	}
	public function get_data() {
		return $this->data;
	}
}
