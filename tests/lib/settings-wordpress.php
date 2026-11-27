<?php
/**
 * The WordPress functions the Settings tests need beyond lib/fake-wordpress.php: options with their autoload flag,
 * user meta, transients, an HTTP client that records every request (fake_http) and answers from fake_http_answer or
 * the queue fake_http_queue, and the REST routes (fake_routes). Shared by settings.php and own-key.php.
 */

// ---------------------------------------------------------------------- what the WordPress in memory does not have

$GLOBALS['fake_autoload'] = array();
$GLOBALS['fake_http']     = array();
$GLOBALS['fake_routes']   = array();
$GLOBALS['fake_umeta']    = array();

function untrailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' );
}
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( (string) $url, $component );
}
function add_option( $name, $value = '', $deprecated = '', $autoload = null ) {
	$GLOBALS['fake_wp']['options'][ $name ] = $value;
	$GLOBALS['fake_autoload'][ $name ]      = $autoload;

	return true;
}
function is_admin() {
	return false;
}
function get_user_meta( $id, $key = '', $single = false ) {
	$check = apply_filters( 'get_user_metadata', null, $id, $key, $single );
	if ( null !== $check ) {
		return $single && is_array( $check ) ? $check[0] : $check;
	}

	return $GLOBALS['fake_umeta'][ $id ][ $key ] ?? '';
}
function delete_metadata( $type, $id, $key, $value = '', $all = false ) {
	foreach ( $GLOBALS['fake_umeta'] as $user => $meta ) {
		unset( $GLOBALS['fake_umeta'][ $user ][ $key ] );
	}

	return true;
}
// "Connect WPBun account" (account-connect): the few WordPress functions it needs, kept in memory.
function get_transient( $name ) {
	return $GLOBALS['fake_wp']['options'][ '_transient_' . $name ] ?? false;
}
function set_transient( $name, $value, $ttl = 0 ) {
	$GLOBALS['fake_wp']['options'][ '_transient_' . $name ] = $value;

	return true;
}
function update_user_meta( $id, $key, $value ) {
	$GLOBALS['fake_umeta'][ $id ][ $key ] = $value;

	return true;
}
function delete_user_meta( $id, $key ) {
	unset( $GLOBALS['fake_umeta'][ $id ][ $key ] );

	return true;
}
function home_url( $path = '' ) {
	return 'https://shop.example.com' . $path;
}
function admin_url( $path = '' ) {
	return 'https://shop.example.com/wp-admin/' . $path;
}
function wp_generate_password( $length = 12, $special = true, $extra = false ) {
	return substr( str_repeat( bin2hex( random_bytes( 64 ) ), 2 ), 0, $length );
}
function wp_nonce_url( $url, $action = -1 ) {
	return $url . '&_wpnonce=nonce';
}
function get_bloginfo( $what = '' ) {
	return 'name' === $what ? 'Corner Shop' : '';
}
function sanitize_email( $email ) {
	return filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : '';
}
function esc_url_raw( $url ) {
	return (string) $url;
}

function delete_transient( $name ) {
	unset( $GLOBALS['fake_wp']['options'][ '_transient_' . $name ] );

	return true;
}
function wp_remote_post( $url, $args ) {
	$GLOBALS['fake_http'][] = array(
		'url'  => $url,
		'args' => $args,
	);
	// Answers in turn when a test queues them, else the one answer.
	if ( ! empty( $GLOBALS['fake_http_queue'] ) ) {
		return array_shift( $GLOBALS['fake_http_queue'] );
	}

	return $GLOBALS['fake_http_answer'];
}
function wp_remote_retrieve_response_code( $answer ) {
	return is_array( $answer ) ? (int) ( $answer['response']['code'] ?? 0 ) : '';
}
function wp_remote_retrieve_body( $answer ) {
	return is_array( $answer ) ? (string) ( $answer['body'] ?? '' ) : '';
}
function register_rest_route( $ns, $route, $args ) {
	$GLOBALS['fake_routes'][ $ns . $route ] = $args;

	return true;
}
function get_post_types( $args = array(), $output = 'names' ) {
	$types = array(
		'post'       => (object) array( 'name' => 'post', 'labels' => (object) array( 'name' => 'Posts' ) ),
		'page'       => (object) array( 'name' => 'page', 'labels' => (object) array( 'name' => 'Pages' ) ),
		'attachment' => (object) array( 'name' => 'attachment', 'labels' => (object) array( 'name' => 'Media' ) ),
		'product'    => (object) array( 'name' => 'product', 'labels' => (object) array( 'name' => 'Products' ) ),
	);

	return 'objects' === $output ? $types : array_combine( array_keys( $types ), array_keys( $types ) );
}
function answer( int $code, array $body ): array {
	return array(
		'response' => array( 'code' => $code ),
		'body'     => json_encode( $body ),
	);
}
