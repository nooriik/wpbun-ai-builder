<?php
/**
 * Site transfer (includes/transfer/), as far as it is plain PHP: a site file is refused when an entry's name points
 * outside it, is a kind of file it never holds, is a link, is encrypted or too big; a part must have its shape; markup
 * with script, events or unsafe addresses is refused; the old site's ids and addresses become the new site's; nothing
 * named like a secret goes in. A WordPress that lives in memory (lib/fake-wordpress.php); no network.
 *
 *   php tests/transfer.php
 *
 * tests/run.php runs this file as one of its groups. The round trip between two real sites (export, import, the
 * pages compared over HTTP, undo) is run by hand on Playground; see docs/wordpress-builder/site-transfer.md.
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
wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'settings-transfer', 'transfer', 'transfer-collect-content', 'transfer-collect-terms', 'transfer-collect-options', 'transfer-zip', 'transfer-schema', 'transfer-remap', 'transfer-markup', 'content-type-cleaner', 'content-types', 'transfer-types' ) );

/** The blocks this test's site has. */
final class WP_Block_Type_Registry {
	/** The one registry. */
	public static function get_instance(): self {
		static $one = null;

		return $one ? $one : ( $one = new self() );
	}
	/** Whether a block is registered. @param string $name The block. */
	public function is_registered( string $name ): bool {
		return in_array( $name, array( 'core/paragraph', 'core/image', 'core/group', 'core/navigation', 'core/heading' ), true );
	}
}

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

$Z   = 'WPBun_AI_Builder_Transfer_Zip';
$DIR = sys_get_temp_dir() . '/wpbun-transfer-test-' . getmypid();
if ( ! is_dir( $DIR ) ) {
	mkdir( $DIR );
}

/**
 * A zip with these entries (name => bytes), with a hook to change it before it is closed.
 *
 * @param string        $dir     Where.
 * @param array         $entries Name => bytes.
 * @param callable|null $more    Gets the open ZipArchive.
 */
function transfer_zip( string $dir, array $entries, ?callable $more = null ): string {
	static $n = 0;
	$file     = $dir . '/t' . ( ++$n ) . '.zip';
	$zip      = new ZipArchive();
	$zip->open( $file, ZipArchive::CREATE | ZipArchive::OVERWRITE );
	foreach ( $entries as $name => $bytes ) {
		$zip->addFromString( $name, $bytes );
	}
	if ( null !== $more ) {
		$more( $zip );
	}
	$zip->close();

	return $file;
}

/** Why a zip is refused, or '' when it opens. @param string $file The zip. */
function transfer_refused( string $file ): string {
	$open = WPBun_AI_Builder_Transfer_Zip::open( $file );
	if ( is_wp_error( $open ) ) {
		return $open->get_error_message();
	}
	$open['zip']->close();

	return '';
}

// ---------------------------------------------------------------------- the file

group(
	'transfer: a hostile site file is refused before anything is read from it',
	static function () use ( $Z, $DIR ): void {
		check(
			'names: no .., no absolute path, no drive, no backslash, no NUL; only manifest, parts and media of allowed kinds',
			static function () use ( $Z ): void {
				foreach ( array( '../wp-config.php', 'media/../../x.jpg', '/etc/passwd', 'C:/x.jpg', 'media\\x.jpg', "media/x\0.jpg", 'media/./x.jpg', 'media//x.jpg', 'x.php', 'media/shell.php', 'media/x.jpg.php', 'media/x.svg', 'media/x.html', 'parts/../manifest.json', 'other/x.json', 'media/fonts/../x.woff2', '' ) as $bad ) {
					truthy( '' !== $Z::why_name( $bad ), var_export( $bad, true ) . ' was allowed' );
				}
				foreach ( array( 'manifest.json' => 'manifest', 'parts/content.json' => 'part', 'parts/future.json' => 'other-part', 'media/16-hero.webp' => 'media', 'media/fonts/inter.woff2' => 'media' ) as $good => $kind ) {
					$part = '';
					same( '', $Z::why_name( $good, $part ), $good );
					same( $kind, $part, $good );
				}
			}
		);
		check(
			'a zip with a path traversal, a .php file or an unknown kind of file is refused whole, and says so',
			static function () use ( $DIR ): void {
				$cases = array(
					'points outside the file' => array( 'manifest.json' => '{}', 'media/../../evil.jpg' => 'x' ),
					'is not a kind of file'   => array( 'manifest.json' => '{}', 'media/shell.php' => '<?php echo 1;' ),
					'not a kind of file a'    => array( 'manifest.json' => '{}', 'wp-content/plugins/x/x.php' => '<?php' ),
				);
				foreach ( $cases as $said => $entries ) {
					$why = transfer_refused( transfer_zip( $DIR, $entries ) );
					truthy( false !== strpos( $why, 'cannot be imported' ) && false !== strpos( $why, $said ) && false !== strpos( $why, 'Nothing was changed' ), 'refused with: ' . $why );
				}
			}
		);
		check(
			'a link (symlink) entry and an encrypted entry are refused',
			static function () use ( $DIR ): void {
				$link = transfer_zip(
					$DIR,
					array( 'manifest.json' => '{}', 'media/x.jpg' => '/etc/passwd' ),
					static function ( ZipArchive $zip ): void {
						$zip->setExternalAttributesName( 'media/x.jpg', ZipArchive::OPSYS_UNIX, ( 0120777 << 16 ) );
					}
				);
				truthy( false !== strpos( transfer_refused( $link ), 'is a link' ), 'a symlink was accepted: ' . transfer_refused( $link ) );
				if ( method_exists( 'ZipArchive', 'setEncryptionName' ) ) {
					$locked = transfer_zip(
						$DIR,
						array( 'manifest.json' => '{}', 'parts/content.json' => '[]' ),
						static function ( ZipArchive $zip ): void {
							$zip->setEncryptionName( 'parts/content.json', ZipArchive::EM_AES_256, 'pw' );
						}
					);
					truthy( false !== strpos( transfer_refused( $locked ), 'encrypted' ), 'an encrypted entry was accepted: ' . transfer_refused( $locked ) );
				}
			}
		);
		check(
			'an oversized part and a zip bomb (packed suspiciously small) are refused; not a zip is refused',
			static function () use ( $DIR ): void {
				$big = transfer_refused( transfer_zip( $DIR, array( 'manifest.json' => '{}', 'parts/content.json' => str_repeat( ' ', WPBun_AI_Builder_Transfer::MAX_PART + 1 ) ) ) );
				truthy( false !== strpos( $big, 'larger than' ) || false !== strpos( $big, 'suspiciously small' ), 'an oversized part was accepted: ' . $big );
				$bomb = transfer_refused( transfer_zip( $DIR, array( 'manifest.json' => '{}', 'media/a.png' => str_repeat( "\0", 4 * 1048576 ) ) ) );
				truthy( false !== strpos( $bomb, 'suspiciously small' ), 'a bomb was accepted: ' . $bomb );
				file_put_contents( $DIR . '/not.zip', 'hello' );
				truthy( false !== strpos( transfer_refused( $DIR . '/not.zip' ), 'not a zip file' ), 'a text file was taken for a zip' );
			}
		);
		check(
			'a part this version does not know is left out with a note; a clean file opens',
			static function () use ( $DIR ): void {
				$open = WPBun_AI_Builder_Transfer_Zip::open( transfer_zip( $DIR, array( 'manifest.json' => '{}', 'parts/content.json' => '[]', 'parts/future.json' => '[]' ) ) );
				truthy( is_array( $open ), 'refused: ' . ( is_wp_error( $open ) ? $open->get_error_message() : '' ) );
				$open['zip']->close();
				same( array( 'manifest.json', 'parts/content.json' ), array_keys( $open['entries'] ) );
				truthy( 1 === count( $open['notes'] ) && false !== strpos( $open['notes'][0], 'parts/future.json' ), 'no note for the unknown part' );
			}
		);
		check(
			'a part whose checksum does not match the manifest is refused',
			static function () use ( $DIR ): void {
				$open = WPBun_AI_Builder_Transfer_Zip::open( transfer_zip( $DIR, array( 'manifest.json' => '{}', 'parts/content.json' => '[1]' ) ) );
				$got  = WPBun_AI_Builder_Transfer_Zip::json( $open['zip'], $open['entries']['parts/content.json'], hash( 'sha256', '[2]' ) );
				$open['zip']->close();
				truthy( is_string( $got ) && false !== strpos( $got, 'checksum' ), 'a changed part was read' );
			}
		);
	}
);

// ---------------------------------------------------------------------- the parts

group(
	'transfer: every part has its shape; markup and secrets are checked',
	static function (): void {
		$S = 'WPBun_AI_Builder_Transfer_Schema';
		$M = 'WPBun_AI_Builder_Transfer_Markup';
		check(
			'a content row of the wrong shape, type or status is refused with where it is',
			static function () use ( $S ): void {
				$row = array( 'id' => 5, 'type' => 'page', 'slug' => 'home', 'title' => 'Home', 'content' => '', 'excerpt' => '', 'status' => 'publish', 'parent' => 0, 'order' => 0, 'date' => '2026-11-25 10:00:00', 'image' => 0, 'sticky' => false, 'comments' => false, 'meta' => array(), 'terms' => array() );
				same( '', $S::why( array( $row ), $S::of( 'content' ), 'content' ) );
				foreach ( array( 'type' => 'User', 'status' => 'inherit', 'id' => 'x', 'slug' => str_repeat( 'a', 300 ) ) as $key => $bad ) {
					$why = $S::why( array( array( $key => $bad ) + $row ), $S::of( 'content' ), 'content' );
					truthy( false !== strpos( $why, 'content[0]' ), $key . ' passed: ' . $why );
				}
				truthy( '' !== $S::why( array( 'a' => $row ), $S::of( 'content' ), 'content' ), 'rows keyed by name passed' );
			}
		);
		check(
			'markup with script, an iframe, an event, a javascript: or data: address, or a style with expression is refused',
			static function () use ( $M ): void {
				foreach ( array( '<script>x</script>', '<iframe src="https://x.test"></iframe>', '<p onclick="x()">a</p>', '<a href="javascript:alert(1)">a</a>', '<img src="data:text/html;base64,AA">', '<p style="width:expression(1)">a</p>', '<svg><style>@import url(x)</style></svg>', '<form action="x"></form>' ) as $bad ) {
					truthy( '' !== $M::why( '<!-- wp:paragraph --><p>a</p><!-- /wp:paragraph -->' . $bad ), $bad . ' passed' );
				}
				same( '', $M::why( '<!-- wp:paragraph --><p>Hello <a href="https://example.com/">there</a></p><!-- /wp:paragraph -->' ) );
				truthy( false !== strpos( $M::why( '<!-- wp:evil/thing /-->' ), 'evil/thing' ), 'an unknown block passed' );
			}
		);
		check(
			'options or add-on settings with anything named like a secret are refused',
			static function (): void {
				foreach ( array( array( 'site_key' => 'x' ), array( 'a' => array( 'api_token' => 'x' ) ), array( 'smtp_password' => 'x' ), array( 'client_secret' => 'x' ), array( 'pass' => 'x' ) ) as $bad ) {
					truthy( WPBun_AI_Builder_Transfer::holds_secret( $bad ), json_encode( $bad ) . ' passed' );
				}
				truthy( ! WPBun_AI_Builder_Transfer::holds_secret( array( 'blogname' => 'x', 'look' => array( 'radius' => 4 ) ) ), 'plain settings were refused' );
			}
		);
	}
);

// ---------------------------------------------------------------------- the new site's ids and addresses

group(
	'transfer: the old site\'s ids and addresses become the new site\'s',
	static function (): void {
		$remap = new WPBun_AI_Builder_Transfer_Remap(
			array(
				'media'   => array( 16 => 9, 18 => 11 ),
				'posts'   => array( 63 => 115, 42 => 34 ),
				'files'   => array( 'https://old.test/wp-content/uploads/2026/11/hero' => 'https://new.test/wp-content/uploads/2026/11/hero-1' ),
				'home'    => array( 'https://old.test' => 'https://new.test' ),
				'uploads' => array( 'https://old.test/wp-content/uploads' => 'https://new.test/wp-content/uploads' ),
				'nav'     => 115,
			)
		);
		check(
			'image ids, wp-image-N, menu refs and links are remapped; unknown ids are left alone',
			static function () use ( $remap ): void {
				$old = '<!-- wp:image {"id":16,"sizeSlug":"large"} --><figure><img src="https://old.test/wp-content/uploads/2026/11/hero-1024x768.webp" class="wp-image-16"/></figure><!-- /wp:image -->'
					. '<!-- wp:navigation {"ref":63} /--><!-- wp:image {"id":99} /--><p><a href="https://old.test/services/">Services</a></p>';
				$new = $remap->markup( $old );
				truthy( false !== strpos( $new, '"id":9' ) && false !== strpos( $new, 'wp-image-9' ), 'the image id: ' . $new );
				truthy( false !== strpos( $new, 'uploads/2026/11/hero-1-1024x768.webp' ), 'the renamed file: ' . $new );
				truthy( false !== strpos( $new, '"ref":115' ), 'the menu ref: ' . $new );
				truthy( false !== strpos( $new, '"id":99' ), 'an unknown id changed' );
				truthy( false !== strpos( $new, 'https://new.test/services/' ) && false === strpos( $new, 'old.test' ), 'the domain: ' . $new );
			}
		);
		check(
			'a picture whose main file lost its "-scaled" copy on the new site is named by its new main file',
			static function (): void {
				$moved = new WPBun_AI_Builder_Transfer_Remap(
					array(
						'exact'   => array( 'https://old.test/wp-content/uploads/2026/11/wall-scaled.webp' => 'https://new.test/wp-content/uploads/2026/11/wall-2.webp' ),
						'files'   => array( 'https://old.test/wp-content/uploads/2026/11/wall' => 'https://new.test/wp-content/uploads/2026/11/wall-2' ),
						'uploads' => array( 'https://old.test/wp-content/uploads' => 'https://new.test/wp-content/uploads' ),
					)
				);
				same( '<img src="https://new.test/wp-content/uploads/2026/11/wall-2.webp" srcset="https://new.test/wp-content/uploads/2026/11/wall-2-300x200.webp 300w">', $moved->text( '<img src="https://old.test/wp-content/uploads/2026/11/wall-scaled.webp" srcset="https://old.test/wp-content/uploads/2026/11/wall-300x200.webp 300w">' ) );
			}
		);
		check(
			'a menu block that names no menu names the one it showed on the old site',
			static function () use ( $remap ): void {
				same( '<!-- wp:navigation {"ref":115} /-->', $remap->markup( '<!-- wp:navigation /-->' ) );
				truthy( false !== strpos( $remap->markup( '<!-- wp:navigation {"overlayMenu":"mobile"} /-->' ), '"ref":115' ), 'with attributes' );
			}
		);
		check(
			'a new address that begins with the old one is not replaced twice (a site moved into a subfolder)',
			static function (): void {
				$sub = new WPBun_AI_Builder_Transfer_Remap( array( 'home' => array( 'https://a.test' => 'https://a.test/site' ) ) );
				same( 'https://a.test/site/about/', $sub->text( 'https://a.test/about/' ) );
				same( 'https:\\/\\/a.test\\/site\\/about\\/', $sub->text( 'https:\\/\\/a.test\\/about\\/' ) );
			}
		);
	}
);

if ( ! function_exists( 'taxonomy_exists' ) ) {
	/** Test stub of taxonomy_exists(): categories and tags only. @param string $taxonomy The taxonomy. */
	function taxonomy_exists( $taxonomy ) {
		return in_array( $taxonomy, array( 'category', 'post_tag' ), true );
	}
}
defined( 'OBJECT' ) || define( 'OBJECT', 'OBJECT' );
if ( ! function_exists( 'sanitize_key' ) ) {
	/** Test stub of sanitize_key(). @param string $key The key. */
	function sanitize_key( $key ) {
		return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
if ( ! function_exists( 'get_page_by_path' ) ) {
	/** Test stub of get_page_by_path(): this site has no pages. */
	function get_page_by_path( $path, $output = 'OBJECT', $type = 'page' ) {
		return null;
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	/** Test stub of sanitize_title(). @param string $title The title. */
	function sanitize_title( $title ) {
		return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $title ) ), '-' );
	}
}

group(
	'the owner\'s content types come before their entries',
	static function (): void {
		$T = 'WPBun_AI_Builder_Transfer_Types';
		check(
			'a type of the file passes the content types\' own check, so its entries are not left out',
			static function () use ( $T ): void {
				$read = $T::of(
					array(
						WPBun_AI_Builder_Options::TYPES => array(
							'project' => array(
								'singular'   => 'Project',
								'plural'     => 'Projects',
								'path'       => 'projects',
								'categories' => true,
								'fields'     => array( array( 'name' => 'client', 'label' => 'Client', 'kind' => 'text' ) ),
							),
						),
					)
				);
				same( array( 'project' ), array_keys( $read['types'] ) );
				same( 'projects', $read['types']['project']['path'] );
				same( array(), $read['problems'] );
				same( array( 'project' ), $T::slugs( array( WPBun_AI_Builder_Options::TYPES => array( 'project' => $read['types']['project'] ) ) ) );
			}
		);
		check(
			'a type named like WordPress\'s own, or with a bad shape, is left out with the reason',
			static function () use ( $T ): void {
				$read = $T::of(
					array(
						WPBun_AI_Builder_Options::TYPES => array(
							'page'     => array( 'singular' => 'Page', 'plural' => 'Pages', 'path' => 'pages' ),
							'wp_thing' => array( 'singular' => 'Thing', 'plural' => 'Things' ),
							'Bad Name' => array( 'singular' => 'Bad', 'plural' => 'Bads' ),
							'team'     => 'not a definition',
						),
					)
				);
				same( array(), $read['types'] );
				same( 4, count( $read['problems'] ) );
			}
		);
		check(
			'the rewrite fingerprint of the old site is never written: the import sets the types up itself',
			static function (): void {
				$code = (string) file_get_contents( wpbun_plugin_class_file( 'transfer-write-site' ) );
				truthy( false !== strpos( $code, 'array( WPBun_AI_Builder_Options::TYPES, WPBun_AI_Builder_Options::TYPES_RULES )' ), 'Write_Site skips TYPES and TYPES_RULES' );
				$import = (string) file_get_contents( wpbun_plugin_class_file( 'transfer-import' ) );
				truthy( 1 === preg_match( "/'design', 'types', 'media', 'terms', 'place'/", $import ), 'the types step comes before the terms and the posts' );
			}
		);
	}
);

group(
	'preferences of an older file',
	static function (): void {
		check(
			'an old file that still carries remove_data imports its preferences without an error; Allow Claude to connect stays as this site has it',
			static function (): void {
				foreach ( array( 'settings-cleaner', 'settings', 'transfer-undo', 'transfer-write-site' ) as $name ) {
					require_once wpbun_plugin_class_file( $name );
				}
				same( array( 'mcp_enabled' ), WPBun_AI_Builder_Transfer_Collect_Options::SETTINGS_KEPT );
				$state = array( 'before' => array(), 'problems' => array() );
				$remap = new WPBun_AI_Builder_Transfer_Remap( array() );
				WPBun_AI_Builder_Transfer_Write_Site::options(
					array( WPBun_AI_Builder_Options::SETTINGS => array( 'toolbar_link' => false, 'remove_data' => true, 'mcp_enabled' => true ) ),
					$remap,
					$state
				);
				same( array(), $state['problems'], 'problems' );
				$now = WPBun_AI_Builder_Settings::all();
				same( false, $now['toolbar_link'], 'toolbar_link imported' );
				same( false, $now['mcp_enabled'], 'mcp_enabled untouched' );
				truthy( ! array_key_exists( 'remove_data', (array) get_option( WPBun_AI_Builder_Options::SETTINGS, array() ) ), 'remove_data not stored' );
				WPBun_AI_Builder_Transfer_Write_Site::options( array( WPBun_AI_Builder_Options::SETTINGS => array( 'remove_data' => true ) ), $remap, $state );
				same( array(), $state['problems'], 'a file with only the old preference: nothing to save, no note' );
			}
		);
		check(
			'"Reset settings" names every setting it resets, read from the defaults (none left without a name)',
			static function (): void {
				$code = (string) file_get_contents( wpbun_plugin_class_file( 'transfer-tab' ) );
				foreach ( array_keys( WPBun_AI_Builder_Settings::defaults() ) as $key ) {
					truthy( 1 === preg_match( "/'" . preg_quote( $key, '/' ) . "'\\s*=> __\\(/", $code ), 'the reset card has no name for the setting ' . $key );
				}
				foreach ( array( 'editor theme', 'versions are kept', 'AI quality' ) as $gone ) {
					truthy( false === strpos( $code, $gone ), 'the reset card still names ' . $gone );
				}
			}
		);
		check(
			'the tab is short: what is in the export folds away as chips, the photos line follows the choice, the list of what Reset puts back is in its dialog',
			static function (): void {
				$code = (string) file_get_contents( wpbun_plugin_class_file( 'transfer-tab' ) );
				$js   = (string) file_get_contents( dirname( __DIR__ ) . '/wpbun-ai-builder/assets/src/transfer/transfer.js' );
				truthy( false !== strpos( $code, 'WPBun_AI_Builder_Ui::disclosure( __( \'What’s in the file\'' ), 'what is in the file is not folded away' );
				foreach ( array( 'Pages and posts', 'Add-on settings', 'Users and passwords', 'API keys', 'Form messages', 'Comments' ) as $chip ) {
					truthy( false !== strpos( $code, '__( \'' . $chip . '\'' ), 'no chip ' . $chip );
				}
				foreach ( array( 'What is in the file', 'Never in it', 'during the import, so this site must still be online' ) as $gone ) {
					truthy( false === strpos( $code, $gone ), 'the export card still says ' . $gone );
				}
				truthy( false !== strpos( $code, "'data-with'" ) && false !== strpos( $code, "'data-without'" ), 'the photos line has no text per choice' );
				truthy( false !== strpos( $js, "'data-with' : 'data-without'" ), 'transfer.js does not change the photos line' );
				truthy( 1 === preg_match( "/'reset'\\s*=> self::reset_text\\(\\)/", $code ) && false !== strpos( $js, 'config.reset ||' ), 'the reset dialog does not get its list' );
				truthy( false === strpos( $code, 'Puts the plugin’s own settings back to their defaults: %s' ), 'the reset card still lists every setting' );
				require_once wpbun_plugin_class_file( 'transfer-tab' );
				$text = WPBun_AI_Builder_Transfer_Tab::reset_text();
				foreach ( WPBun_AI_Builder_Transfer_Tab::reset_names() as $name ) {
					truthy( false !== strpos( $text, $name ), 'the reset dialog does not name ' . $name );
				}
			}
		);
	}
);

foreach ( (array) glob( $DIR . '/*.zip' ) as $file ) {
	unlink( $file );
}
if ( is_file( $DIR . '/not.zip' ) ) {
	unlink( $DIR . '/not.zip' );
}
rmdir( $DIR );

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . ' failed' . "\n";
if ( $failed !== array() ) {
	echo "\nFailed:\n  " . implode( "\n  ", $failed ) . "\n";
	exit( 1 );
}
exit( 0 );
