<?php
/**
 * TEST STUBS. Not WordPress.
 *
 * The few WordPress functions the plugin's pure classes and pattern files call, written as small stand-ins so
 * tests/run.php can load those classes with plain PHP. Each one does what the real function does for the
 * values these tests use, and nothing more. Never load this file inside WordPress.
 */

// Where the plugin's files are (lib/plugin.php): every test asks it, none names a folder of the plugin.
require_once __DIR__ . '/lib/plugin.php';

if ( defined( 'ABSPATH' ) ) {
	return;
}

define( 'ABSPATH', __DIR__ . '/not-wordpress/' );
define( 'WPBUN_AI_BUILDER_TEST_STUBS', true );

if ( ! function_exists( 'esc_html' ) ) {
	/** Test stub of esc_html(). */
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	/** Test stub of esc_attr(). */
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	/** Test stub of esc_url(): the address with HTML characters escaped; an unsafe protocol gives ''. */
	function esc_url( $url ) {
		$url = trim( (string) $url );
		if ( preg_match( '/^[a-z][a-z0-9+.-]*:/i', $url ) === 1 && preg_match( '/^(https?|mailto|tel):/i', $url ) !== 1 ) {
			return '';
		}

		return str_replace( array( '&', '"', "'", '<', '>' ), array( '&#038;', '&quot;', '&#039;', '&lt;', '&gt;' ), $url );
	}
}
