<?php
/**
 * Round 9, "Start from a design" (docs/wordpress-builder/round-9-from-screenshot.md), as far as it is plain PHP: the
 * check of a look, what it prints as CSS, the colours it puts into the global styles, and set_look in the
 * instruction check. A WordPress that lives in memory (lib/fake-wordpress.php); no network, no model.
 *
 *   php tests/look.php
 *
 * tests/run.php runs this file as one of its groups. The browser half is tests/browser/from-design.mjs.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

error_reporting( E_ALL );
ini_set( 'display_errors', '1' );
set_error_handler(
	static function ( int $level, string $message, string $file, int $line ): bool {
		throw new ErrorException( $message, 0, $level, $file, $line );
	}
);

require __DIR__ . '/stubs.php';
require __DIR__ . '/lib/fake-wordpress.php';
$plugin = dirname( __DIR__ ) . '/wpbun-ai-builder';
define( 'WPBUN_AI_BUILDER_VERSION', '0.1.0' );
define( 'WPBUN_AI_BUILDER_FILE', $plugin . '/wpbun-ai-builder.php' );
define( 'WPBUN_AI_BUILDER_DIR', $plugin );

wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'colour', 'brand-palette', 'blocks', 'content', 'pattern', 'design', 'designs', 'design-sources', 'look', 'instructions', 'global-styles' ) );

// The plugin ships no designs: every design of the repository, installed through the download path (lib/designs.php).
require_once __DIR__ . '/lib/designs.php';
$installed = wpbun_test_designs();
WPBun_AI_Builder_Designs::use_dir( $installed['root'], $installed['url'], wpbun_test_render() );

$passed = 0;
$failed = array();
$group  = '';

function group( string $name, callable $tests ): void {
	if ( ! wpbun_test_runs_group( $name ) ) {
		return; // The other phase runs it (tests/lib/phases.php).
	}
	global $group;
	$group = $name;
	echo "\n$name\n";
	$tests();
}
function check( string $what, callable $test ): void {
	global $passed, $failed, $group;
	try {
		fake_wp_reset();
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
		throw new Exception( ( '' !== $what ? $what . ': ' : '' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

/** A look that passes: the cream, lime and cyan one of the fake reply. */
function look( array $over = array() ): array {
	return array_replace(
		array(
			'v'         => 1,
			'page'      => '#fbf6ea',
			'panel'     => '#ffffff',
			'radius'    => 28,
			'primary'   => '#c8f53c',
			'secondary' => '#3fd8f4',
			'gradient'  => array(
				'stops' => array( '#b9f23a', '#35c8f2', '#8d7bf7' ),
				'angle' => 120,
				'ink'   => '#050505',
			),
			'button'    => array(
				'shape'      => 'pill',
				'colour'     => '#c8f53c',
				'ink'        => '#050505',
				'second'     => '#3fd8f4',
				'second_ink' => '#050505',
			),
			'heading'   => array(
				'scale'    => 1.2,
				'weight'   => 500,
				'tracking' => -0.045,
			),
			'fonts'     => 'clean',
			'cards'     => 'flat',
			'spacing'   => 'airy',
			'footer'    => 'centred',
			'hero'      => 'card',
		),
		$over
	);
}

/** What a look is checked against in these tests: three pairings, the base design's text colours. */
function env(): array {
	return array(
		'pairings' => array(
			'clean'    => array( 300, 800 ),
			'classic'  => array( 400, 400 ),
			'friendly' => array( 300, 800 ),
		),
		'ink'      => '#17191c',
		'muted'    => '#575e66',
	);
}

group(
	'start from a design: the look',
	static function (): void {
		check(
			'a good look passes; one with a field too many, one too few or of another version does not',
			static function (): void {
				same( array(), WPBun_AI_Builder_Look::check( look(), env() ) );
				same( array(), WPBun_AI_Builder_Look::check( look( array( 'gradient' => null ) ), env() ) );
				truthy( array() !== WPBun_AI_Builder_Look::check( look() + array( 'css' => 'body{display:none}' ), env() ), 'a field of its own was accepted' );
				truthy( array() !== WPBun_AI_Builder_Look::check( array_diff_key( look(), array( 'hero' => 1 ) ), env() ), 'a look without its hero was accepted' );
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'v' => 2 ) ), env() ), 'another version was accepted' );
				truthy( array() !== WPBun_AI_Builder_Look::check( 'pill', env() ), 'a word was accepted as a look' );
				truthy( array() !== WPBun_AI_Builder_Look::check( array( look() ), env() ), 'a list was accepted as a look' );
			}
		);
		check(
			'colours are six-digit hex only: no CSS, no names, no functions',
			static function (): void {
				foreach ( array( 'red', '#fff', '#FBF6EA', 'rgb(1,2,3)', 'url(x)', '#fbf6ea;}body{x:y', '', null, 12, array( '#ffffff' ) ) as $bad ) {
					truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'primary' => $bad ) ), env() ), 'primary ' . var_export( $bad, true ) . ' was accepted' );
				}
				$button = look()['button'];
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'button' => array_replace( $button, array( 'colour' => 'linear-gradient(red,blue)' ) ) ) ), env() ), 'a gradient was accepted as a button colour' );
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'gradient' => array( 'stops' => array( '#b9f23a', 'blue' ), 'angle' => 120, 'ink' => '#050505' ) ) ), env() ), 'a colour name was accepted as a gradient stop' );
			}
		);
		check(
			'numbers stay inside their ranges, and a heading weight inside what the font pairing has',
			static function (): void {
				foreach ( array( -1, 41, 28.5, '28', null ) as $bad ) {
					truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'radius' => $bad ) ), env() ), 'radius ' . var_export( $bad, true ) . ' was accepted' );
				}
				$heading = look()['heading'];
				foreach ( array( array( 'scale' => 0.5 ), array( 'scale' => 2 ), array( 'weight' => 900 ), array( 'weight' => 525 ), array( 'weight' => '500' ), array( 'tracking' => -0.2 ), array( 'tracking' => 0.1 ) ) as $bad ) {
					truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'heading' => array_replace( $heading, $bad ) ) ), env() ), 'heading ' . wp_json_encode( $bad ) . ' was accepted' );
				}
				// The serif of Classic has one weight: 500 is not it.
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'fonts' => 'classic' ) ), env() ), 'a weight the pairing does not have was accepted' );
				same( array(), WPBun_AI_Builder_Look::check( look( array( 'fonts' => 'classic', 'heading' => array_replace( $heading, array( 'weight' => 400 ) ) ) ), env() ) );
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'fonts' => 'comic' ) ), env() ), 'a pairing the design does not have was accepted' );
				foreach ( array( 'cards' => 'glass', 'spacing' => 'huge', 'footer' => 'mega', 'hero' => 'video' ) as $key => $bad ) {
					truthy( array() !== WPBun_AI_Builder_Look::check( look( array( $key => $bad ) ), env() ), $key . ' ' . $bad . ' was accepted' );
				}
				$button = look()['button'];
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'button' => array_replace( $button, array( 'shape' => 'star' ) ) ) ), env() ), 'a button shape of its own was accepted' );
			}
		);
		check(
			'contrast: text on the page and on panels, a label on its button and the words on every gradient colour reach 4.5 to 1',
			static function (): void {
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'page' => '#1b1d22' ) ), env() ), 'a dark page was accepted under dark text' );
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'panel' => '#8a8f98' ) ), env() ), 'a grey panel the muted text cannot be read on was accepted' );
				$button = look()['button'];
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'button' => array_replace( $button, array( 'ink' => '#ffffff' ) ) ) ), env() ), 'white on lime was accepted' );
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'button' => array_replace( $button, array( 'ink' => '#333333' ) ) ) ), env() ), 'an ink of its own was accepted' );
				truthy( array() !== WPBun_AI_Builder_Look::check( look( array( 'gradient' => array( 'stops' => array( '#b9f23a', '#1b2a8a' ), 'angle' => 120, 'ink' => '#050505' ) ) ), env() ), 'dark words on a dark gradient colour were accepted' );
				// Every pair of a look that passes really reaches AA.
				$look = look();
				foreach ( array( $look['page'], $look['panel'] ) as $surface ) {
					truthy( WPBun_AI_Builder_Colour::contrast( '#575e66', $surface ) >= 4.5, 'muted text on ' . $surface );
				}
				foreach ( $look['gradient']['stops'] as $stop ) {
					truthy( WPBun_AI_Builder_Colour::contrast( $look['gradient']['ink'], $stop ) >= 4.5, 'gradient ink on ' . $stop );
				}
			}
		);
		check(
			'the CSS is custom properties on the root, made from checked values only',
			static function (): void {
				$css = WPBun_AI_Builder_Look::css( look() );
				truthy( 1 === preg_match( '/^:root:root\{[^{}]+\}$/', $css ), 'the CSS is more than one rule: ' . $css );
				foreach ( array( '--look-radius:28px', '--look-button-radius:999px', '--look-heading-scale:1.2', '--wp--custom--heading-weight:500', '--wp--custom--heading-tracking:-0.045em', '--look-space:1.2', '--look-gradient:linear-gradient(120deg, #b9f23a, #35c8f2, #8d7bf7)', '--look-gradient-ink:#050505', '--look-footer-align:center', '--look-card-shadow:none' ) as $part ) {
					truthy( false !== strpos( $css, $part ), 'missing ' . $part . ' in ' . $css );
				}
				// Every declaration is a known name, and no value can close the rule or open another.
				preg_match_all( '/(--[a-z-]+):([^;]+);/', substr( $css, 11, -1 ), $found );
				foreach ( $found[1] as $i => $name ) {
					truthy( 1 === preg_match( '/^--(look-[a-z-]+|wp--custom--heading-(weight|tracking))$/', $name ), 'a property of its own: ' . $name );
					truthy( 1 === preg_match( '/^[#a-z0-9 .,()\/%-]+$/', $found[2][ $i ] ), 'an odd value for ' . $name . ': ' . $found[2][ $i ] );
				}
				// A plain look: no gradient, a plain footer, rounded buttons, outlined cards.
				$plain = WPBun_AI_Builder_Look::css( look( array( 'gradient' => null, 'footer' => 'plain', 'cards' => 'outline', 'button' => array_replace( look()['button'], array( 'shape' => 'rounded' ) ) ) ) );
				truthy( false === strpos( $plain, '--look-gradient' ) && false === strpos( $plain, '--look-footer' ), 'a plain look still prints a gradient or a footer: ' . $plain );
				truthy( false !== strpos( $plain, '--look-button-radius:14px' ) && false !== strpos( $plain, '--look-card-border:1px solid var(--color-line)' ), $plain );
				// Even a look that was never checked prints nothing of its own (css() is the last line of defence).
				$forced = WPBun_AI_Builder_Look::css( look( array( 'primary' => 'red;}body{display:none', 'radius' => 900, 'spacing' => 'x;y', 'heading' => array( 'scale' => 99, 'weight' => 9000, 'tracking' => 5 ) ) ) );
				truthy( false === strpos( $forced, 'display' ) && false !== strpos( $forced, '--look-radius:40px' ) && false !== strpos( $forced, '--look-heading-scale:1.35' ) && false !== strpos( $forced, '--wp--custom--heading-weight:800' ), $forced );
			}
		);
		check(
			'the colours of a look go over the design\'s and the brand\'s in the global styles, and stay when colours change',
			static function (): void {
				$design  = WPBun_AI_Builder_Designs::get( 'base' );
				$env     = WPBun_AI_Builder_Look::env( $design );
				$palette = WPBun_AI_Builder_Look::palette( look(), $env );
				same( '#fbf6ea', $palette['cream'] );
				same( '#ffffff', $palette['surface'] );
				same( '#c8f53c', $palette['button'] );
				same( '#050505', $palette['button-ink'] );
				same( '#3fd8f4', $palette['button-light'] );
				foreach ( array( array( 'button', 'button-ink' ), array( 'button-light', 'button-light-ink' ) ) as $pair ) {
					truthy( WPBun_AI_Builder_Colour::contrast( $palette[ $pair[0] ], $palette[ $pair[1] ] ) >= 4.5, $pair[0] . ' and its ink' );
				}
				truthy( WPBun_AI_Builder_Colour::contrast( $env['muted'], $palette['soft'] ) >= 4.5, 'muted text on the soft panel' );

				// No look: the tree is the design's own.
				$before = array_column( WPBun_AI_Builder_Global_Styles::tree( $design, null )['settings']['color']['palette']['theme'], 'color', 'slug' );
				truthy( '#fbf6ea' !== $before['cream'], 'the design already has the look\'s page colour: the test proves nothing' );
				update_option( WPBun_AI_Builder_Look::OPTION, look() );
				foreach ( array( null, array( 'primary' => '#1a6fe0', 'accent' => null ) ) as $brand ) {
					$after = array_column( WPBun_AI_Builder_Global_Styles::tree( $design, $brand )['settings']['color']['palette']['theme'], 'color', 'slug' );
					foreach ( $palette as $slug => $colour ) {
						same( $colour, $after[ $slug ], $slug . ( null === $brand ? '' : ' with brand colours' ) );
					}
					same( $before['ink'], $after['ink'], 'the ink is not the look\'s to change' );
				}
				// What is stored and has lost its shape is no look.
				update_option( WPBun_AI_Builder_Look::OPTION, array( 'page' => '#000000' ) );
				same( null, WPBun_AI_Builder_Look::stored() );
			}
		);
		check(
			'colours picked after a look change its accents and buttons, with inks that can be read; the rest stays',
			static function (): void {
				$next = WPBun_AI_Builder_Look::with_colours( look(), '#1a3a8a', null );
				same( '#1a3a8a', $next['button']['colour'] );
				same( '#ffffff', $next['button']['ink'] );
				same( '#3fd8f4', $next['button']['second'] );
				same( look()['gradient'], $next['gradient'] );
				same( look()['page'], $next['page'] );
				same( array(), WPBun_AI_Builder_Look::check( $next, env() ) );
			}
		);
		check(
			'set_look is an instruction: a look with exactly its fields, nothing else',
			static function (): void {
				$request = static function ( array $instruction ): array {
					return WPBun_AI_Builder_Instructions::validate( array( 'protocol' => 1, 'id' => 'look-0001', 'instructions' => array( $instruction ) ), array() );
				};
				$ok = $request( array( 'do' => 'set_look', 'look' => look() ) );
				same( array(), $ok['errors'] );
				same( look(), $ok['instructions'][0]['look'] );
				same( 'edit_theme_options', WPBun_AI_Builder_Instructions::CAPABILITIES['set_look'] );
				truthy( array() !== $request( array( 'do' => 'set_look' ) )['errors'], 'set_look without a look was accepted' );
				truthy( array() !== $request( array( 'do' => 'set_look', 'look' => look() + array( 'css' => 'x' ) ) )['errors'], 'a look with a field of its own was accepted' );
				truthy( array() !== $request( array( 'do' => 'set_look', 'look' => look(), 'css' => 'x' ) )['errors'], 'set_look with a field of its own was accepted' );
				truthy( array() !== $request( array( 'do' => 'set_look', 'look' => 'pill' ) )['errors'], 'a word was accepted as a look' );
			}
		);
		check(
			'the base design\'s pairings say which heading weights their fonts have',
			static function (): void {
				$env = WPBun_AI_Builder_Look::env( WPBun_AI_Builder_Designs::get( 'base' ) );
				same( array( 'clean', 'classic', 'friendly' ), array_keys( $env['pairings'] ) );
				same( array( 400, 400 ), $env['pairings']['classic'] );
				same( '#17191c', $env['ink'] );
			}
		);
		check(
			'the seven sections of a reference plan are whole: a pattern file, a record with its texts, a sample, a built rule and a kind offered only with a screenshot',
			static function (): void {
				$design   = WPBun_AI_Builder_Designs::get( 'base' );
				$manifest = $design->manifest();
				$css      = (string) file_get_contents( $design->dir() . '/design.css' );
				$photos   = WPBun_AI_Builder_Designs::bundled_photos( $design, 'https://example.test/d' );
				$hooks    = array(
					'hero-card'      => array( 'wpbun-base-glow', 'wpbun-base-chips' ),
					'portrait-cards' => array( 'wpbun-base-portrait', 'wpbun-base-panel-1' ),
					'feature-rows'   => array( 'wpbun-base-feature', 'wpbun-base-panel' ),
					'cta-card'       => array( 'wpbun-base-glow-soft' ),
					'steps-round'    => array( 'wpbun-base-round-step', 'wpbun-base-round' ),
					'faq-open'       => array( 'wpbun-base-faq-cards' ),
					'cta-gradient'   => array( 'wpbun-base-glow' ),
				);
				foreach ( $hooks as $name => $classes ) {
					truthy( null !== $design->pattern_file( $name ), $name . ' has no pattern file' );
					$info = $design->pattern_info( $name );
					truthy( is_array( $info['texts'] ?? null ) && isset( $info['texts']['title'] ), $name . ' has no record with its texts' );
					truthy( in_array( $name, $manifest['tailwind']['patterns'], true ), $name . ' is not in design.json "tailwind.patterns"' );
					$sample = $design->sample( $name );
					truthy( array() !== $sample['content'], $name . ' has no sample' );
					$markup = WPBun_AI_Builder_Designs::render( $design, $name, $sample['content'], $design->sample_site(), $photos, $sample['key'] );
					same( array(), $markup['errors'], $name );
					foreach ( $classes as $class ) {
						truthy( false !== strpos( $markup['markup'], $class ), $name . ' does not write the class ' . $class );
						truthy( false !== strpos( $css, '.' . $class ), 'design.css has no rule for ' . $class . ' (' . $name . ')' );
					}
					$kind = $manifest['scratch']['kinds'][ $name ] ?? null;
					truthy( is_array( $kind ) && $name === $kind['pattern'], $name . ' is not a kind of the plan step' );
					same( 'reference', $kind['when'] ?? null, $name . ': a plan without a screenshot must not be offered it' );
				}
				// The first question of faq-open is open: the details block's own attribute, as the editor saves it.
				$faq = $design->sample( 'faq-open' );
				$out = WPBun_AI_Builder_Designs::render( $design, 'faq-open', $faq['content'], $design->sample_site(), $photos, $faq['key'] )['markup'];
				same( 1, substr_count( $out, '<!-- wp:details {"showContent":true} -->' ) );
				same( 1, substr_count( $out, '<details class="wp-block-details" open>' ) );
			}
		);
	}
);

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . ' failed' . "\n";
if ( $failed !== array() ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
