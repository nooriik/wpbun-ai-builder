<?php
/**
 * Prints, as JSON, the colours the plugin gives a design for a list of brand picks. The Pest test
 * tests/Unit/WordPress/WordPressBuilderFolderTest.php compares them with what WPBun's own brand code gives the Astro
 * design, so a logo colour lands on the same shade on both sides.
 *
 *   php tests/brand-colours.php local-service-volt '[["#166534","#fb7185"],["#facc15",null]]'
 */

if ( PHP_SAPI !== 'cli' || ! isset( $argv[2] ) ) {
	exit( 1 );
}

require __DIR__ . '/stubs.php';
wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'colour', 'brand-palette', 'blocks', 'content', 'pattern', 'design', 'designs', 'design-sources' ) );

// The plugin ships no designs: every design of the repository, installed through the download path (lib/designs.php).
require_once __DIR__ . '/lib/designs.php';
$installed = wpbun_test_designs();
WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );

$design = WPBun_AI_Builder_Designs::get( (string) $argv[1] );
$picks  = json_decode( (string) $argv[2], true );
if ( $design === null || ! is_array( $picks ) ) {
	exit( 1 );
}

$out = array();
foreach ( $picks as $pick ) {
	$out[] = WPBun_AI_Builder_Brand_Palette::apply( $design->generated( 'tokens' ), $pick[0] ?? null, $pick[1] ?? null )['colors'];
}
echo json_encode( $out );
