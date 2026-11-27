<?php
/**
 * TEST TOOL. The designs the plugin's tests run against: the ones the free plugin ships in its own folder
 * (wpbun-ai-builder/designs/<slug>/, Base and Volt). They are read in place; nothing is downloaded or installed.
 *
 *   require __DIR__ . '/lib/designs.php';
 *   $installed = wpbun_test_designs();          // root, url, designs (slug => version)
 *   WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );
 */

require_once __DIR__ . '/plugin.php';

/**
 * The folder that holds the designs' files: the plugin's own designs/ folder. WPBUN_WP_TEMPLATES names another one.
 */
function wpbun_test_repository(): string {
	$env = getenv( 'WPBUN_WP_TEMPLATES' );
	if ( is_string( $env ) && '' !== $env ) {
		return rtrim( $env, '/' );
	}

	return wpbun_plugin_dir() . '/designs';
}

/**
 * The bundled designs, as the tests read them.
 *
 * @return array root (the folder holding <slug>/), url, designs (slug => version).
 */
function wpbun_test_designs(): array {
	$root = wpbun_test_repository();
	$done = array(
		'root'    => $root,
		'url'     => 'https://example.test/wp-content/plugins/wpbun-ai-builder/designs',
		'designs' => array(),
	);
	foreach ( glob( $root . '/*/design.json' ) ?: array() as $file ) {
		$manifest = json_decode( (string) file_get_contents( $file ), true );
		$done['designs'][ basename( dirname( $file ) ) ] = (string) ( $manifest['version'] ?? '' );
	}

	return $done;
}

/**
 * How the tests run a pattern file of a design they read from a folder (the bundled copies, a scratch folder): the
 * job a source's `render` does (WPBun_AI_Builder_Design_Sources).
 *
 *   WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );
 */
function wpbun_test_render(): callable {
	return static function ( string $file, $h ) {
		return include $file;
	};
}

/**
 * A design a test loaded itself (WPBun_AI_Builder_Design::load on a scratch folder), with wpbun_test_render() as the
 * way its pattern files are run, as a source would give it.
 *
 * @param WPBun_AI_Builder_Design|null $design The design.
 * @return WPBun_AI_Builder_Design|null
 */
function wpbun_test_rendered( $design ) {
	if ( null !== $design ) {
		WPBun_AI_Builder_Design_Memory::now()->renderers[ $design->dir() ] = wpbun_test_render();
	}

	return $design;
}
