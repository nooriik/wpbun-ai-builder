<?php
/**
 * Audit 1 (docs/wordpress-builder/audit-1.md): one reproduction per defect fixed in the plugin, against the same
 * in-memory WordPress as edit-history.php (lib/fake-wordpress.php, test stubs). No WordPress, no network, no model.
 *
 *   php tests/audit-1.php
 *
 * tests/run.php runs this file as one of its groups (audit-1-group.php).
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
// content-types, dynamic, protocol2-dynamic and the seo classes: the history and protocol 2 name their constants.
wpbun_plugin_shared();
wpbun_plugin_require_present( array( 'colour', 'brand-palette', 'pattern', 'design', 'designs', 'design-sources', 'admin-plan', 'package', 'edit-context', 'editor-ai', 'plugin', 'blocks', 'content', 'look', 'instructions', 'handler', 'page-outline', 'content-types', 'dynamic', 'edit-target', 'edit-history', 'edit-turns', 'edit-inline', 'protocol2', 'protocol2-dynamic', 'seo-text', 'seo', 'seo-check', 'protocol2-seo' ) );
// No design is installed: the classes that ask for one get none.
$audit_designs = sys_get_temp_dir() . '/wpbun-audit-1-designs-' . getmypid();
@mkdir( $audit_designs );
WPBun_AI_Builder_Designs::use_dir( $audit_designs, 'http://127.0.0.1/designs' );
WPBun_AI_Builder_Edit_History::boot();
// edit/ hands the page, its outline and the site's context to protocol 2, as it does when the plugin is loaded.
WPBun_AI_Builder_Editor_Ai::hand();
// seo/ names itself to the version history and to protocol 2, as it does when the plugin starts.
WPBun_AI_Builder_Seo::hand();
do_action( 'init' );

$only   = $argv[1] ?? '';
$passed = 0;
$failed = array();
$group  = '';

function group( string $name, callable $tests ): void {
	if ( ! wpbun_test_runs_group( $name ) ) {
		return; // The other phase runs it (tests/lib/phases.php).
	}
	global $only, $group;
	if ( $only !== '' && strpos( $name, $only ) === false ) {
		return;
	}
	$group = $name;
	echo "\n$name\n";
	$tests();
}

function check( string $what, callable $test ): void {
	global $passed, $failed, $group;
	fake_wp_reset();
	// The history reads its versions once a request; every check is a new request.
	WPBun_AI_Builder_Edit_History::reset();
	try {
		$test();
		++$passed;
		echo "  ok    $what\n";
	} catch ( Throwable $e ) {
		$failed[] = "$group: $what";
		echo "  FAIL  $what\n        " . str_replace( "\n", "\n        ", $e->getMessage() ) . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
	}
}

function same( $expected, $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( ( $what === '' ? '' : $what . ': ' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

function truthy( $value, string $what ): void {
	if ( ! $value ) {
		throw new RuntimeException( $what );
	}
}

// ---------------------------------------------------------------------- helpers

/** A page of the kind the builder writes: a hero with a heading, a text with a link and a button, and a list. */
function sample_page( string $title = 'Power, <em>sorted</em>' ): string {
	return '<!-- wp:group {"metadata":{"wpbun":"home.hero","name":"Hero"},"className":"wpbun-section"} -->' . "\n"
		. '<div class="wp-block-group wpbun-section"><!-- wp:heading {"level":1,"metadata":{"wpbun":"home.hero.title"}} -->' . "\n"
		. '<h1 class="wp-block-heading">' . $title . '</h1>' . "\n"
		. '<!-- /wp:heading -->' . "\n\n"
		. '<!-- wp:paragraph {"metadata":{"wpbun":"home.hero.text"}} -->' . "\n"
		. '<p>Call <a href="tel:5550142">555-0142</a> day &amp; <strong class="x">night</strong>.</p>' . "\n"
		. '<!-- /wp:paragraph -->' . "\n\n"
		. '<!-- wp:buttons -->' . "\n"
		. '<div class="wp-block-buttons"><!-- wp:button {"metadata":{"wpbun":"home.hero.cta"}} -->' . "\n"
		. '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/">Get a quote</a></div>' . "\n"
		. '<!-- /wp:button --></div>' . "\n"
		. '<!-- /wp:buttons --></div>' . "\n"
		. '<!-- /wp:group -->' . "\n\n"
		. '<!-- wp:group {"metadata":{"wpbun":"home.list","name":"Why us"}} -->' . "\n"
		. '<div class="wp-block-group"><!-- wp:list -->' . "\n"
		. '<ul class="wp-block-list"><!-- wp:list-item -->' . "\n"
		. '<li>Fixed prices</li>' . "\n"
		. '<!-- /wp:list-item -->' . "\n\n"
		. '<!-- wp:list-item -->' . "\n"
		. '<li>Outer<!-- wp:list -->' . "\n"
		. '<ul class="wp-block-list"><!-- wp:list-item -->' . "\n"
		. '<li>Inner</li>' . "\n"
		. '<!-- /wp:list-item --></ul>' . "\n"
		. '<!-- /wp:list --></li>' . "\n"
		. '<!-- /wp:list-item --></ul>' . "\n"
		. '<!-- /wp:list -->' . "\n\n"
		. '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"wpbun/copyright"}}}} -->' . "\n"
		. '<p>Bound words</p>' . "\n"
		. '<!-- /wp:paragraph -->' . "\n\n"
		. '<!-- wp:site-title /-->' . "\n\n"
		. '<!-- wp:query {"queryId":1} -->' . "\n"
		. '<div class="wp-block-query"><!-- wp:post-template -->' . "\n"
		. '<!-- wp:paragraph -->' . "\n"
		. '<p>Once per post</p>' . "\n"
		. '<!-- /wp:paragraph -->' . "\n"
		. '<!-- /wp:post-template --></div>' . "\n"
		. '<!-- /wp:query --></div>' . "\n"
		. '<!-- /wp:group -->';
}

function make_page( string $title = 'Home', string $content = '' ): int {
	return (int) wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => strtolower( $title ),
			'post_content' => '' === $content ? sample_page() : $content,
		)
	);
}

/** One change to a page made on the screen: stored, and recorded as a version. */
function turn( int $id, string $content, string $by = 'ai', string $summary = '' ): string {
	$key    = 'post:' . $id;
	$before = WPBun_AI_Builder_Edit_History::state( $key );
	wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $content ) ) );

	return WPBun_AI_Builder_Edit_History::record(
		array(
			'by'      => $by,
			'summary' => '' === $summary ? 'Changed to ' . substr( md5( $content ), 0, 6 ) : $summary,
			'changes' => array( 'A change' ),
			'things'  => array(
				$key => array(
					'before' => $before,
					'after'  => WPBun_AI_Builder_Edit_History::state( $key ),
				),
			),
		)
	);
}

/** The same for the header. */
function header_turn( string $content ): string {
	$before = WPBun_AI_Builder_Edit_History::state( 'part:header' );
	WPBun_AI_Builder_Edit_Target::find( array( 'part' => 'header' ) )->save( $content );

	return WPBun_AI_Builder_Edit_History::record(
		array(
			'summary' => 'Header changed',
			'things'  => array(
				'part:header' => array(
					'before' => $before,
					'after'  => WPBun_AI_Builder_Edit_History::state( 'part:header' ),
				),
			),
		)
	);
}

/** A change made somewhere else: the block editor, the Site Editor. */
function outside( int $id, string $content ): void {
	wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $content ) ) );
}

function content_of( int $id ): string {
	return (string) get_post_field( 'post_content', $id, 'raw' );
}

function versions( int $post ): array {
	return WPBun_AI_Builder_Edit_History::listing( $post )['versions'];
}

function p( string $words ): string {
	return "<!-- wp:paragraph -->\n<p>$words</p>\n<!-- /wp:paragraph -->";
}

if ( ! function_exists( 'wp_specialchars_decode' ) ) {
	/** Test stub of wp_specialchars_decode(). */
	function wp_specialchars_decode( $text, $quotes = ENT_NOQUOTES ) {
		return htmlspecialchars_decode( (string) $text, ENT_QUOTES );
	}
}

// ---------------------------------------------------------------------- the version history

group(
	'audit 1: the version history',
	static function (): void {
		check(
			'restoring the oldest kept version after an edit outside the screen works (it was pruned first: a fatal error)',
			static function (): void {
				$page  = make_page( 'Home', p( 'One' ) );
				$first = turn( $page, p( 'Two' ) );
				for ( $n = 3; $n <= WPBun_AI_Builder_Edit_History::keep() + 1; $n++ ) {
					turn( $page, p( 'v' . $n ) );
				}
				same( WPBun_AI_Builder_Edit_History::keep(), count( WPBun_AI_Builder_Edit_History::all() ), 'the history is full' );
				$all    = WPBun_AI_Builder_Edit_History::all();
				$oldest = (string) end( $all )['id'];
				same( $first, $oldest, 'the oldest kept is the first' );
				outside( $page, p( 'Typed in the editor' ) );
				$done = WPBun_AI_Builder_Edit_History::restore( $oldest, $page );
				truthy( is_array( $done ), 'the restore answers: ' . ( is_wp_error( $done ) ? $done->get_error_code() : gettype( $done ) ) );
				same( p( 'Two' ), content_of( $page ), 'the page is as it was right after that version' );
				$kinds = array_column( WPBun_AI_Builder_Edit_History::all(), 'kind' );
				same( array( 'restore', 'outside' ), array_slice( $kinds, 0, 2 ), 'the editor\'s text is kept as a version' );
			}
		);

		check(
			'a restore the user may not make writes nothing: no "outside" version, no revision',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$a    = turn( $page, p( 'Two' ) );
				turn( $page, p( 'Three' ) );
				outside( $page, p( 'Typed in the editor' ) );
				$versions  = count( WPBun_AI_Builder_Edit_History::all() );
				$revisions = count( wp_get_post_revisions( $page ) );
				$GLOBALS['fake_wp']['deny'] = array( $page );
				$done                       = WPBun_AI_Builder_Edit_History::restore( $a, $page );
				truthy( is_wp_error( $done ) && 'wpbun_forbidden' === $done->get_error_code(), 'refused' );
				same( $versions, count( WPBun_AI_Builder_Edit_History::all() ), 'no version was recorded' );
				same( $revisions, count( wp_get_post_revisions( $page ) ), 'no revision was written' );
				same( p( 'Typed in the editor' ), content_of( $page ) );
			}
		);

		check(
			'undoing an Edit with AI turn from the undo list keeps the "undone" mark of the steps inside it',
			static function (): void {
				update_option( 'blogname', 'New name' );
				update_option(
					WPBun_AI_Builder_Plugin::OPTION_LOG,
					array(
						array(
							'id'     => 'a1b2c3d4e5f60718',
							'do'     => 'set_site',
							'at'     => time(),
							'user'   => 1,
							'undone' => false,
							'undo'   => array( 'options' => array( 'blogname' => 'Old name' ) ),
						),
					)
				);
				$page = make_page( 'Home', p( 'One' ) );
				$before = WPBun_AI_Builder_Edit_History::state( 'post:' . $page );
				wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => p( 'Two' ) ) ) );
				WPBun_AI_Builder_Edit_History::record(
					array(
						'summary' => 'A turn with a protocol 1 step',
						'things'  => array( 'post:' . $page => array( 'before' => $before, 'after' => WPBun_AI_Builder_Edit_History::state( 'post:' . $page ) ) ),
						'handler' => array( 'a1b2c3d4e5f60718' ),
					)
				);
				$outer = WPBun_AI_Builder_Handler::entries()[0];
				same( 'edit_with_ai', $outer['do'] );
				$answer = WPBun_AI_Builder_Handler::handle(
					array(
						'protocol'     => 1,
						'id'           => 'audit-undo',
						'instructions' => array( array( 'do' => 'undo', 'entry' => (string) $outer['id'] ) ),
					)
				);
				truthy( $answer['ok'], 'the undo ran: ' . wp_json_encode( $answer ) );
				same( 'Old name', get_option( 'blogname' ), 'the step inside was taken back' );
				same( p( 'One' ), content_of( $page ), 'and the page' );
				$marks = array_column( WPBun_AI_Builder_Handler::entries(), 'undone', 'id' );
				same( true, $marks[ $outer['id'] ], 'the turn is marked undone' );
				same( true, $marks['a1b2c3d4e5f60718'], 'the step inside is marked undone too (a second undo would put old values back)' );
			}
		);
	}
);

// ---------------------------------------------------------------------- Edit with AI: who sees and spends what

/** A REST request as the routes read it. */
function audit_request( array $json ): object {
	return new class( $json ) {
		private $json;
		public function __construct( array $json ) {
			$this->json = $json;
		}
		public function get_json_params() {
			return $this->json;
		}
	};
}

group(
	'audit 1: Edit with AI permissions',
	static function (): void {
		check(
			'a user who may write posts but not pages (an author) cannot send chat messages that spend the site\'s AI credits',
			static function (): void {
				// The route itself refuses, before it looks at any post (in WordPress an author may edit_post a draft of
				// their own, which the test stand-in cannot tell apart; post 0 shows which check answers).
				$GLOBALS['fake_wp']['caps'] = array( 'edit_posts', 'publish_posts' );
				$answer                     = WPBun_AI_Builder_Editor_Ai::chat( audit_request( array( 'post' => 0, 'message' => 'Rewrite this' ) ) );
				truthy( is_wp_error( $answer ) && 403 === ( $answer->get_error_data()['status'] ?? 0 ), 'refused with 403: ' . ( is_wp_error( $answer ) ? $answer->get_error_code() . ' ' . wp_json_encode( $answer->get_error_data() ) : 'answered' ) );
			}
		);

		check(
			'the posts the screen and the AI are told about are only the ones this user may edit',
			static function (): void {
				$mine   = (int) wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'Mine', 'post_content' => p( 'x' ) ) );
				$theirs = (int) wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'Secret plans', 'post_content' => p( 'y' ) ) );
				$GLOBALS['fake_wp']['deny'] = array( $theirs );
				$titles                     = array_column( WPBun_AI_Builder_Edit_Context::posts(), 'title' );
				same( array( 'Mine' ), $titles );
			}
		);
	}
);

// ---------------------------------------------------------------------- uninstall

group(
	'audit 1: uninstall',
	static function (): void {
		check(
			'every option the plugin keeps under its own name is removed by uninstall.php (when the owner asked for it)',
			static function (): void {
				$plugin    = dirname( __DIR__ ) . '/wpbun-ai-builder';
				// uninstall.php removes the list of WPBun_AI_Builder_Options::stored(), so a name has to be on that list.
				$uninstall = '';
				foreach ( WPBun_AI_Builder_Options::stored() as $row ) {
					$uninstall .= "'" . $row[1] . "' ";
				}
				$missing   = array();
				foreach ( wpbun_plugin_class_files() as $file ) {
					preg_match_all( "/const (?:OPTION\w*|RULES|UPDATES|RESTORE|REDIRECT)\s*=\s*'(wpbun_ai_builder_[a-z_]+)'/", (string) file_get_contents( $file ), $found );
					// Most classes take the name from the registry (WPBun_AI_Builder_Options), whose list uninstall reads.
					preg_match_all( '/const (?:OPTION\w*|RULES|UPDATES|RESTORE|REDIRECT|\w+_META|POST_TYPE|TYPE)\s*=\s*WPBun_AI_Builder_Options::(\w+);/', (string) file_get_contents( $file ), $alias );
					foreach ( $alias[1] as $constant ) {
						$found[1][] = constant( 'WPBun_AI_Builder_Options::' . $constant );
					}
					foreach ( $found[1] as $name ) {
						if ( false === strpos( $uninstall, "'" . $name . "'" ) ) {
							$missing[] = $name . ' (' . basename( $file ) . ')';
						}
					}
				}
				same( array(), $missing, 'kept after uninstall' );
				truthy( ! in_array( 'wpbun_ai_builder_catalogue', WPBun_AI_Builder_Options::names( 'transient' ), true ), 'no transient of that name is ever written' );
			}
		);
	}
);

// ---------------------------------------------------------------------- the order of pages

group(
	'audit 1: the order of pages',
	static function (): void {
		check(
			'Home first and the privacy policy last, never by id (WordPress\'s own privacy page is older than every built page)',
			static function (): void {
				$privacy = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Privacy Policy', 'post_name' => 'privacy-policy' ) );
				$home    = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home' ) );
				$about   = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'About', 'post_name' => 'about' ) );
				update_option( 'wp_page_for_privacy_policy', $privacy );
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $home );
				$rows = array();
				foreach ( array( $privacy => 'privacy-policy', $about => 'about', $home => 'home' ) as $id => $slug ) {
					$rows[] = array( 'id' => $id, 'title' => (string) get_post_field( 'post_title', $id ), 'path' => $slug );
				}
				same( array( 'Home', 'About', 'Privacy Policy' ), array_column( WPBun_AI_Builder_Admin_Plan::in_site_order( $rows, 'path' ), 'title' ) );
			}
		);
	}
);

// ---------------------------------------------------------------------- work done on every request

group(
	'audit 1: performance',
	static function (): void {
		check(
			'the inserter\'s patterns are not drawn for admin-ajax.php (the Heartbeat) or cron, only where an editor asks',
			static function (): void {
				// The bootstrap hands the hook on to the class that registers the patterns.
				truthy( false !== strpos( wpbun_plugin_source( 'plugin' ), "call_user_func( array( WPBun_AI_Builder_Core_Above::patterns(), 'register' ) );" ), 'register_patterns() hands on to the registrar' );
				$code = wpbun_plugin_source( 'pattern-registrar' );
				truthy( false !== strpos( $code, 'public static function register()' ), 'the registrar has register()' );
				$body = substr( $code, (int) strpos( $code, 'public static function register()' ), 1400 );
				truthy( false !== strpos( $body, 'wp_doing_ajax()' ) && false !== strpos( $body, 'wp_doing_cron()' ), 'register_patterns() returns early for AJAX and cron' );
				// register() calls the two methods that register (the categories, then each pattern) after the early returns,
				// and nothing else in the file registers.
				truthy( false !== strpos( $body, 'self::categories( $design )' ) && strpos( $body, 'wp_doing_ajax()' ) < strpos( $body, 'self::categories( $design )' ), 'before any pattern is registered' );
				truthy( false !== strpos( $code, 'self::register_forms(' ) && strpos( $code, 'self::categories( $design )' ) < strpos( $code, 'self::register_forms(' ), 'the patterns are registered after the categories' );
				$guard = (int) strpos( $code, 'wp_doing_ajax()' );
				truthy( $guard < (int) strpos( $code, 'register_block_pattern_category(' ) && $guard < (int) strpos( $code, 'register_block_pattern(' ), 'the registrations come after the early returns' );
				same( 2, substr_count( $code, 'register_block_pattern_category(' ), 'the categories are registered in one method' );
				same( 1, substr_count( $code, 'register_block_pattern(' ), 'a pattern is registered in one place' );
			}
		);
	}
);

// ---------------------------------------------------------------------- templates: package, folders, record

// ---------------------------------------------------------------------- summary

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . " failed\n";
foreach ( $failed as $name ) {
	echo '  ' . $name . "\n";
}
exit( $failed === array() ? 0 : 1 );
