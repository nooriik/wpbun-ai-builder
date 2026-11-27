<?php
/**
 * The version history and the inline edits of "Edit with AI", checked with plain PHP against a WordPress that lives
 * in memory (lib/fake-wordpress.php, test stubs). No WordPress, no network, no model.
 *
 *   php tests/edit-history.php            run everything
 *   php tests/edit-history.php restore    run the groups whose name holds "restore"
 *
 * tests/run.php runs this file as one of its groups. What needs a real WordPress (real revisions, real kses, the
 * REST routes, the browser) is in tests/in-wordpress/steps/14-history.php and tests/browser/inline-edit.mjs.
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
wpbun_plugin_require_present( array( 'plugin', 'blocks', 'content', 'look', 'instructions', 'handler', 'page-outline', 'content-types', 'dynamic', 'edit-target', 'edit-history', 'edit-turns', 'edit-inline', 'editor-ai', 'protocol2', 'protocol2-dynamic', 'seo-text', 'seo', 'seo-check', 'protocol2-seo' ) );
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

// ---------------------------------------------------------------------- recording and listing

group(
	'history: recording and listing',
	static function (): void {
		check(
			'a change is one version: id, time, who, summary, changes',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$id   = turn( $page, p( 'Two' ), 'ai', 'Make it two' );
				truthy( 1 === preg_match( '/^t[0-9a-f]{16}$/', $id ), 'the id is t and 16 hex characters: ' . $id );
				$list = versions( $page );
				same( 1, count( $list ) );
				same( array( 'id', 'at', 'by', 'user', 'kind', 'summary', 'changes', 'current', 'can_restore' ), array_keys( $list[0] ) );
				same( $id, $list[0]['id'] );
				same( 'ai', $list[0]['by'] );
				same( 'Make it two', $list[0]['summary'] );
				same( array( 'A change' ), $list[0]['changes'] );
				same( 'User 1', $list[0]['user'] );
				truthy( abs( time() - $list[0]['at'] ) < 5, 'at is now, in unix seconds' );
				truthy( true === $list[0]['current'] && false === $list[0]['can_restore'], 'the newest version is the current one and has nothing to restore' );
			}
		);

		check(
			'a version is stored as a private post, not in an option, and nothing is autoloaded',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				turn( $page, p( 'Two' ) );
				$stored = get_posts( array( 'post_type' => WPBun_AI_Builder_Edit_History::POST_TYPE, 'post_status' => 'publish', 'numberposts' => 10 ) );
				same( 1, count( $stored ) );
				truthy( ! array_key_exists( 'wpbun_ai_builder_turns', $GLOBALS['fake_wp']['options'] ), 'the old option is not written any more' );
			}
		);

		check(
			'the content is not copied: the state points at a WordPress revision and carries the md5',
			static function (): void {
				$page  = make_page( 'Home', p( 'One' ) );
				$id    = turn( $page, p( 'Two' ) );
				$state = WPBun_AI_Builder_Edit_History::find( $id )['things'][ 'post:' . $page ];
				foreach ( array( 'before', 'after' ) as $side ) {
					truthy( $state[ $side ]['rev'] > 0 && ! isset( $state[ $side ]['content'] ), "$side holds a revision id and no copy" );
					same( 'revision', get_post_type( $state[ $side ]['rev'] ) );
				}
				same( p( 'One' ), WPBun_AI_Builder_Edit_History::content( $state['before'] ) );
				same( p( 'Two' ), WPBun_AI_Builder_Edit_History::content( $state['after'] ) );
			}
		);

		check(
			'a change that changes nothing is no version',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				same( '', turn( $page, p( 'One' ) ) );
				same( array(), versions( $page ) );
			}
		);

		check(
			'the history of a page shows its own versions and the site-wide ones, not another page\'s texts',
			static function (): void {
				$home  = make_page( 'Home', p( 'One' ) );
				$about = make_page( 'About', p( 'About one' ) );
				$a     = turn( $home, p( 'Two' ) );
				$b     = turn( $about, p( 'About two' ) );
				$c     = header_turn( p( 'New header' ) );
				same( array( $c, $a ), array_column( versions( $home ), 'id' ) );
				same( array( $c, $b ), array_column( versions( $about ), 'id' ) );
			}
		);

		check(
			'the newest keep() versions are kept (100, one limit for every version); one more drops the oldest, and its id is gone',
			static function (): void {
				$page  = make_page( 'Home', p( 'v0' ) );
				$first = turn( $page, p( 'v1' ) );
				// One limit for every version, made by the owner or by a connected app (History_Store::KEEP).
				$keep  = WPBun_AI_Builder_Edit_History::keep();
				same( 100, $keep, 'the number to keep' );
				for ( $n = 2; $n <= $keep; $n++ ) {
					turn( $page, p( 'v' . $n ) );
				}
				same( $keep, count( WPBun_AI_Builder_Edit_History::all() ) );
				truthy( null !== WPBun_AI_Builder_Edit_History::find( $first ), 'the first is still there at keep()' );
				turn( $page, p( 'v' . ( $keep + 1 ) ) );
				same( $keep, count( WPBun_AI_Builder_Edit_History::all() ) );
				truthy( null === WPBun_AI_Builder_Edit_History::find( $first ), 'the first is dropped at keep() + 1' );
				same( $keep, count( get_posts( array( 'post_type' => WPBun_AI_Builder_Edit_History::POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1 ) ) ), 'and its post is deleted' );
				$gone = WPBun_AI_Builder_Edit_History::restore( $first, $page );
				truthy( is_wp_error( $gone ) && 'wpbun_version_not_found' === $gone->get_error_code(), 'restoring it says it is no longer in the history' );
				truthy( false !== strpos( $gone->get_error_message(), 'last ' . $keep . ' ' ), 'and how many are kept' );
			}
		);
	}
);

// ---------------------------------------------------------------------- revisions

group(
	'history: WordPress revisions',
	static function (): void {
		check(
			'with revisions switched off (WP_POST_REVISIONS false) the history makes its own and can still restore',
			static function (): void {
				$GLOBALS['fake_wp']['revisions'] = false;
				$page                            = make_page( 'Home', p( 'One' ) );
				$a                               = turn( $page, p( 'Two' ) );
				turn( $page, p( 'Three' ) );
				same( array(), wp_get_post_revisions( $page ), 'WordPress itself says there are none' );
				same( 3, count( wp_get_post_revisions( $page, array( 'check_enabled' => false ) ) ), 'one per state: One, Two, Three' );
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $page );
				truthy( ! is_wp_error( $done ), 'the restore works' );
				same( p( 'Two' ), content_of( $page ) );
			}
		);

		check(
			'with a low limit (WP_POST_REVISIONS 1) the revisions a version points at are not pruned',
			static function (): void {
				$GLOBALS['fake_wp']['revisions'] = 1;
				$page                            = make_page( 'Home', p( 'One' ) );
				$a                               = turn( $page, p( 'Two' ) );
				turn( $page, p( 'Three' ) );
				turn( $page, p( 'Four' ) );
				// Saves from the editor that are in no version: WordPress prunes those down to its limit.
				outside( $page, p( 'Five' ) );
				outside( $page, p( 'Six' ) );
				$contents = array();
				foreach ( wp_get_post_revisions( $page ) as $revision ) {
					$contents[] = $revision->post_content;
				}
				foreach ( array( 'One', 'Two', 'Three', 'Four' ) as $kept ) {
					truthy( in_array( p( $kept ), $contents, true ), "the revision of $kept is still there" );
				}
				truthy( ! in_array( p( 'Five' ), $contents, true ), 'a revision no version points at is pruned as WordPress would' );
				truthy( ! is_wp_error( WPBun_AI_Builder_Edit_History::restore( $a, $page ) ) && p( 'Two' ) === content_of( $page ), 'and the old version restores' );
			}
		);

		check(
			'a pinned revision is let go when its post is deleted for good, and when its version ages out',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$id   = turn( $page, p( 'Two' ) );
				$rev  = WPBun_AI_Builder_Edit_History::find( $id )['things'][ 'post:' . $page ]['before']['rev'];
				same( false, wp_delete_post( $rev, true ), 'deleting the revision alone is refused' );
				truthy( null !== get_post( $rev ), 'so it is still there' );
				$other = make_page( 'Other', p( 'x' ) );
				for ( $n = 0; $n < WPBun_AI_Builder_Edit_History::KEEP; $n++ ) {
					turn( $other, p( 'o' . $n ) );
				}
				truthy( ! in_array( $rev, get_option( WPBun_AI_Builder_Edit_History::OPTION_PINS ), true ), 'once the version aged out the revision is no longer pinned' );
				$page2 = make_page( 'Two', p( 'One' ) );
				$id2   = turn( $page2, p( 'Two' ) );
				$rev2  = WPBun_AI_Builder_Edit_History::find( $id2 )['things'][ 'post:' . $page2 ]['after']['rev'];
				wp_delete_post( $page2, true );
				truthy( null === get_post( $rev2 ), 'deleting the page for good takes its pinned revisions along' );
			}
		);

		check(
			'when a revision was deleted behind WordPress\'s back, the version says so instead of restoring something else',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$a    = turn( $page, p( 'Two' ) );
				turn( $page, p( 'Three' ) );
				$rev = WPBun_AI_Builder_Edit_History::find( $a )['things'][ 'post:' . $page ]['after']['rev'];
				unset( $GLOBALS['fake_wp']['posts'][ $rev ] );
				$list = versions( $page );
				same( false, $list[1]['can_restore'], 'can_restore is false' );
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $page );
				truthy( is_wp_error( $done ) && 'wpbun_version_incomplete' === $done->get_error_code(), 'the restore is refused' );
				truthy( false !== strpos( $done->get_error_message(), 'Pick a newer version' ), 'with what to do next' );
				same( p( 'Three' ), content_of( $page ), 'and the page is untouched' );
			}
		);

		check(
			'a kind of post that keeps no revisions gets its content kept in the version itself',
			static function (): void {
				$GLOBALS['fake_wp']['types']['page'] = false;
				$page                                = make_page( 'Home', p( 'One' ) );
				$a                                   = turn( $page, p( 'Two' ) );
				turn( $page, p( 'Three' ) );
				$state = WPBun_AI_Builder_Edit_History::find( $a )['things'][ 'post:' . $page ]['after'];
				truthy( ! isset( $state['rev'] ) && p( 'Two' ) === $state['content'], 'no revision, the content itself' );
				truthy( ! is_wp_error( WPBun_AI_Builder_Edit_History::restore( $a, $page ) ) && p( 'Two' ) === content_of( $page ), 'and it restores' );
			}
		);
	}
);

// ---------------------------------------------------------------------- restore

group(
	'history: restore',
	static function (): void {
		check(
			'restoring a version puts the page back to how it was right after it, and is a new version by you',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$a    = turn( $page, p( 'Two' ) );
				$b    = turn( $page, p( 'Three' ) );
				$c    = turn( $page, p( 'Four' ) );
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $page );
				same( p( 'Two' ), content_of( $page ) );
				$list = versions( $page );
				same( 4, count( $list ) );
				same( $done['version'], $list[0]['id'] );
				same( 'you', $list[0]['by'] );
				same( 'restore', $list[0]['kind'] );
				truthy( 0 === strpos( $list[0]['summary'], 'Restored the version from ' ), $list[0]['summary'] );
				same( array( 'Home is as it was then' ), $list[0]['changes'] );
				truthy( $list[0]['current'] && ! $list[0]['can_restore'], 'the restore is the current version' );
				truthy( $list[1]['can_restore'] && $list[2]['can_restore'], 'the versions gone back over can be restored' );
				same( false, $list[3]['can_restore'], 'the version restored to is how the page is now: nothing to restore' );
				same( array( $c, $b, $a ), array_column( array_slice( $list, 1 ), 'id' ) );
			}
		);

		check(
			'a restore can be undone by restoring the version before it (restore of a restore)',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$a    = turn( $page, p( 'Two' ) );
				$b    = turn( $page, p( 'Three' ) );
				WPBun_AI_Builder_Edit_History::restore( $a, $page );
				same( p( 'Two' ), content_of( $page ) );
				$again = WPBun_AI_Builder_Edit_History::restore( $b, $page );
				truthy( ! is_wp_error( $again ), 'the second restore works' );
				same( p( 'Three' ), content_of( $page ) );
				$list = versions( $page );
				same( array( 'restore', 'restore', 'turn', 'turn' ), array_column( $list, 'kind' ) );
				// And once more, back to the first restore.
				WPBun_AI_Builder_Edit_History::restore( $list[1]['id'], $page );
				same( p( 'Two' ), content_of( $page ) );
			}
		);

		check(
			'restoring the version the site already is at changes nothing and says so',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				turn( $page, p( 'Two' ) );
				$b    = turn( $page, p( 'Three' ) );
				$done = WPBun_AI_Builder_Edit_History::restore( $b, $page );
				truthy( is_wp_error( $done ) && 'wpbun_nothing_to_restore' === $done->get_error_code(), 'refused' );
				same( 2, count( versions( $page ) ), 'and no version is added' );
			}
		);

		check(
			'a restore from one page puts the header back too, and leaves the texts of other pages alone',
			static function (): void {
				$home  = make_page( 'Home', p( 'One' ) );
				$about = make_page( 'About', p( 'About one' ) );
				$a     = turn( $home, p( 'Two' ) );
				header_turn( p( 'New header' ) );
				turn( $about, p( 'About two' ) );
				turn( $home, p( 'Three' ) );
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $home );
				same( p( 'Two' ), content_of( $home ) );
				same( $GLOBALS['fake_wp']['parts']['header'], WPBun_AI_Builder_Edit_Target::find( array( 'part' => 'header' ) )->content(), 'the header is the theme\'s again' );
				same( 0, WPBun_AI_Builder_Edit_Target::find( array( 'part' => 'header' ) )->id(), 'as a file, not a customised copy' );
				same( p( 'About two' ), content_of( $about ), 'About keeps its newer text' );
				sort( $done['changes'] );
				same( array( 'Home is as it was then', 'The header is as it was then' ), $done['changes'] );
			}
		);

		check(
			'a page made after the version goes to the bin on restore, and comes back when the restore is undone',
			static function (): void {
				$home = make_page( 'Home', p( 'One' ) );
				$a    = turn( $home, p( 'Two' ) );
				$new  = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Pricing', 'post_content' => p( 'Prices' ) ) );
				$b    = WPBun_AI_Builder_Edit_History::record(
					array(
						'summary' => 'Add a pricing page',
						'origin'  => $home,
						'things'  => array(
							'post:' . $new => array(
								'before' => WPBun_AI_Builder_Edit_History::gone(),
								'after'  => WPBun_AI_Builder_Edit_History::state( 'post:' . $new ),
							),
						),
					)
				);
				truthy( in_array( $b, array_column( versions( $home ), 'id' ), true ), 'a version that makes a page is in the history of the page it was made from' );
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $home );
				same( 'trash', get_post_status( $new ) );
				same( array( 'Pricing was moved to the Trash' ), $done['changes'] );
				WPBun_AI_Builder_Edit_History::restore( $b, $home );
				same( 'draft', get_post_status( $new ), 'out of the bin, a draft as before' );
				same( p( 'Prices' ), content_of( $new ) );
			}
		);

		check(
			'a site setting a version changed is put back',
			static function (): void {
				$home = make_page( 'Home', p( 'One' ) );
				update_option( 'blogname', 'Kestrel' );
				$a      = turn( $home, p( 'Two' ) );
				$before = WPBun_AI_Builder_Edit_History::state( 'option:blogname' );
				update_option( 'blogname', 'Kestrel & Sons' );
				WPBun_AI_Builder_Edit_History::record(
					array(
						'summary' => 'Rename',
						'things'  => array(
							'option:blogname' => array(
								'before' => $before,
								'after'  => WPBun_AI_Builder_Edit_History::state( 'option:blogname' ),
							),
						),
					)
				);
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $home );
				same( 'Kestrel', get_option( 'blogname' ) );
				same( array( 'The site name is as it was then' ), $done['changes'] );
			}
		);
	}
);

// ---------------------------------------------------------------------- edited somewhere else

group(
	'history: a page edited somewhere else in between',
	static function (): void {
		check(
			'the list says so, and no version is the current one',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				turn( $page, p( 'Two' ) );
				same( array(), WPBun_AI_Builder_Edit_History::listing( $page )['edited_elsewhere'] );
				outside( $page, p( 'Typed in the editor' ) );
				$list = WPBun_AI_Builder_Edit_History::listing( $page );
				same( array( 'Home' ), $list['edited_elsewhere'] );
				same( false, $list['versions'][0]['current'] );
				same( true, $list['versions'][0]['can_restore'], 'the newest version can be restored: it differs from what is there' );
			}
		);

		check(
			'a restore never loses the outside edit: it becomes a version first, and can be restored itself',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$a    = turn( $page, p( 'Two' ) );
				turn( $page, p( 'Three' ) );
				outside( $page, p( 'Typed in the editor' ) );
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $page );
				same( p( 'Two' ), content_of( $page ) );
				truthy( false !== strpos( $done['notice'], 'Home' ) && false !== strpos( $done['notice'], 'Edited outside this screen' ), 'the answer says what was replaced and where it is: ' . $done['notice'] );
				$list = versions( $page );
				same( array( 'restore', 'outside', 'turn', 'turn' ), array_column( $list, 'kind' ) );
				same( 'Edited outside this screen: Home', $list[1]['summary'] );
				same( 'you', $list[1]['by'] );
				truthy( $list[1]['can_restore'], 'the outside version can be restored' );
				WPBun_AI_Builder_Edit_History::restore( $list[1]['id'], $page );
				same( p( 'Typed in the editor' ), content_of( $page ), 'and that brings the editor\'s text back' );
			}
		);

		check(
			'restoring the newest version after an outside edit takes the outside edit back',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$a    = turn( $page, p( 'Two' ) );
				outside( $page, p( 'Typed in the editor' ) );
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $page );
				truthy( ! is_wp_error( $done ), 'it works' );
				same( p( 'Two' ), content_of( $page ) );
			}
		);

		check(
			'the next change after an outside edit records the outside edit first',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				turn( $page, p( 'Two' ) );
				outside( $page, p( 'Typed in the editor' ) );
				turn( $page, p( 'Three' ) );
				same( array( 'turn', 'outside', 'turn' ), array_column( versions( $page ), 'kind' ) );
				same( array(), WPBun_AI_Builder_Edit_History::listing( $page )['edited_elsewhere'] );
			}
		);

		check(
			'a header changed in the Site Editor is noticed too',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				turn( $page, p( 'Two' ) );
				header_turn( p( 'Header one' ) );
				$part = WPBun_AI_Builder_Edit_Target::find( array( 'part' => 'header' ) )->id();
				wp_update_post( wp_slash( array( 'ID' => $part, 'post_content' => p( 'Header from the Site Editor' ) ) ) );
				same( array( 'the header' ), WPBun_AI_Builder_Edit_History::listing( $page )['edited_elsewhere'] );
			}
		);
	}
);

// ---------------------------------------------------------------------- permissions

group(
	'history: who may restore',
	static function (): void {
		check(
			'a version that changed the header cannot be restored by someone who may not change the theme',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$a    = turn( $page, p( 'Two' ) );
				header_turn( p( 'New header' ) );
				$GLOBALS['fake_wp']['caps'] = array( 'edit_pages' );
				same( false, versions( $page )[1]['can_restore'] );
				$done = WPBun_AI_Builder_Edit_History::restore( $a, $page );
				truthy( is_wp_error( $done ) && 'wpbun_forbidden' === $done->get_error_code() && 403 === $done->get_error_data()['status'], 'refused with 403' );
				truthy( false !== strpos( $done->get_error_message(), 'Ask an administrator' ), 'and what to do' );
				truthy( 0 !== WPBun_AI_Builder_Edit_Target::find( array( 'part' => 'header' ) )->id(), 'the header is untouched' );
			}
		);

		check(
			'a page the user may not edit is not restored',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$a    = turn( $page, p( 'Two' ) );
				turn( $page, p( 'Three' ) );
				$GLOBALS['fake_wp']['deny'] = array( $page );
				$done                       = WPBun_AI_Builder_Edit_History::restore( $a, $page );
				truthy( is_wp_error( $done ) && 'wpbun_forbidden' === $done->get_error_code(), 'refused' );
				same( p( 'Three' ), content_of( $page ) );
			}
		);
	}
);

// ---------------------------------------------------------------------- undo of one turn

group(
	'history: undo of one turn (undo_turn, the chat\'s Undo, the Overview)',
	static function (): void {
		check(
			'a turn is taken back, marked, listed in the plugin\'s own undo list, and the undo is a version',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$id   = turn( $page, p( 'Two' ), 'ai', 'Make it two' );
				$log  = WPBun_AI_Builder_Handler::entries();
				same( 'edit_with_ai', $log[0]['do'] );
				same( array( 'turn' => $id ), $log[0]['undo'] );
				$done = WPBun_AI_Builder_Edit_Turns::undo( $id );
				same( array( 'changed' => true, 'slots' => array( 'post:' . $page ) ), $done );
				same( p( 'One' ), content_of( $page ) );
				$turns = WPBun_AI_Builder_Edit_Turns::listing();
				same( array( 'undo', 'turn' ), array_column( $turns, 'kind' ) );
				same( true, $turns[1]['undone'] );
				same( 'Undid: Make it two', versions( $page )[0]['summary'] );
				$log = WPBun_AI_Builder_Handler::entries();
				truthy( true === $log[1]['undone'] && false === $log[0]['undone'], 'the turn\'s entry is marked undone, the undo has its own entry' );
				same( array( 'changed' => false, 'slots' => array() ), WPBun_AI_Builder_Edit_Turns::undo( $id ), 'undoing twice changes nothing' );
			}
		);

		check(
			'an undo can be undone, which makes the turn count again',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$id   = turn( $page, p( 'Two' ) );
				WPBun_AI_Builder_Edit_Turns::undo( $id );
				$undo = WPBun_AI_Builder_Edit_Turns::listing()[0]['id'];
				WPBun_AI_Builder_Edit_Turns::undo( $undo );
				same( p( 'Two' ), content_of( $page ) );
				$turns = array_column( WPBun_AI_Builder_Edit_Turns::listing(), 'undone', 'id' );
				same( false, $turns[ $id ] );
				same( true, $turns[ $undo ] );
			}
		);

		check(
			'asked by the plugin\'s own undo list, it leaves that list to the caller',
			static function (): void {
				$page = make_page( 'Home', p( 'One' ) );
				$id   = turn( $page, p( 'Two' ) );
				$size = count( WPBun_AI_Builder_Handler::entries() );
				WPBun_AI_Builder_Edit_Turns::undo( $id, true );
				same( p( 'One' ), content_of( $page ) );
				$log = WPBun_AI_Builder_Handler::entries();
				same( $size, count( $log ), 'no entry added' );
				same( false, $log[0]['undone'], 'and the entry is the caller\'s to mark' );
			}
		);

		check(
			'a turn that is not in the history is refused with a sentence; one from before the history is still taken back',
			static function (): void {
				$page = make_page( 'Home', p( 'Two' ) );
				$none = WPBun_AI_Builder_Edit_Turns::undo( 't0000000000000000' );
				truthy( is_wp_error( $none ) && 'wpbun_undo_not_found' === $none->get_error_code(), 'not found' );
				update_option(
					WPBun_AI_Builder_Edit_Turns::OPTION,
					array(
						array(
							'id'        => 'tlegacy000000000',
							'undone'    => false,
							'snapshots' => array(
								array(
									'slot'    => 'post:' . $page,
									'post'    => $page,
									'part'    => '',
									'content' => p( 'One' ),
									'created' => false,
								),
							),
							'handler'   => array(),
							'options'   => array(),
						),
					)
				);
				$done = WPBun_AI_Builder_Edit_Turns::undo( 'tlegacy000000000' );
				truthy( ! is_wp_error( $done ) && true === $done['changed'], 'the old turn is undone' );
				same( p( 'One' ), content_of( $page ) );
			}
		);

		check(
			'someone who may not edit the page cannot undo a turn on it',
			static function (): void {
				$page                       = make_page( 'Home', p( 'One' ) );
				$id                         = turn( $page, p( 'Two' ) );
				$GLOBALS['fake_wp']['deny'] = array( $page );
				$done                       = WPBun_AI_Builder_Edit_Turns::undo( $id );
				truthy( is_wp_error( $done ) && 'wpbun_forbidden' === $done->get_error_code(), 'refused' );
				same( p( 'Two' ), content_of( $page ) );
			}
		);
	}
);

// ---------------------------------------------------------------------- inline: what can be typed over

group(
	'inline: which texts can be typed over',
	static function (): void {
		check(
			'the preview marks carry the stored words of a heading, a text, a button and a list item',
			static function (): void {
				$marked = parse_blocks( WPBun_AI_Builder_Page_Outline::marked( sample_page(), 'page' ) );
				$marks  = array();
				$walk   = static function ( array $blocks ) use ( &$walk, &$marks ): void {
					foreach ( $blocks as $block ) {
						if ( isset( $block['attrs']['wpbunMark'] ) ) {
							$marks[ $block['attrs']['wpbunMark']['ref'] ] = $block['attrs']['wpbunMark'];
						}
						$walk( $block['innerBlocks'] );
					}
				};
				$walk( $marked );
				same( 'self', $marks['home.hero.title']['edit'] );
				same( 'Power, <em>sorted</em>', $marks['home.hero.title']['html'] );
				same( false, $marks['home.hero.title']['breaks'] );
				same( 'self', $marks['home.hero.text']['edit'] );
				same( true, $marks['home.hero.text']['breaks'] );
				same( 'link', $marks['home.hero.cta']['edit'] );
				same( 'Get a quote', $marks['home.hero.cta']['html'] );
				same( 'self', $marks['home.list/0.0']['edit'] );
				same( WPBun_AI_Builder_Edit_Inline::was( 'Fixed prices' ), $marks['home.list/0.0']['was'] );
			}
		);

		check(
			'what is not one stored text says why instead: a nested list item, a bound text, the site name, a text in a post list',
			static function (): void {
				$blocks = parse_blocks( sample_page() );
				$index  = WPBun_AI_Builder_Page_Outline::index( $blocks );
				$about  = static function ( string $ref ) use ( $blocks, $index ): array {
					return WPBun_AI_Builder_Edit_Inline::about( WPBun_AI_Builder_Page_Outline::at( $blocks, $index[ $ref ]['path'] ), WPBun_AI_Builder_Edit_Inline::ancestors( $blocks, $index[ $ref ]['path'] ) );
				};
				truthy( false !== strpos( $about( 'home.list/0.1' )['noedit'], 'holds another list' ), 'a list item with a list inside' );
				truthy( false !== strpos( $about( 'home.list/1' )['noedit'], 'WordPress fills in this text itself' ), 'a text bound to a source' );
				truthy( false !== strpos( $about( 'home.list/2' )['noedit'], 'site name' ), 'the site title block' );
				truthy( false !== strpos( $about( 'home.list/3.0.0' )['noedit'], 'repeated for every post' ), 'a paragraph inside a query loop' );
				same( array(), $about( 'home.list/0' ), 'a list has no words of its own' );
				foreach ( array( 'home.list/0.1', 'home.list/1', 'home.list/2', 'home.list/3.0.0' ) as $ref ) {
					truthy( ! isset( $about( $ref )['edit'] ), "$ref is not editable" );
				}
				$code = parse_blocks( p( 'See [gallery ids="1"] here' ) )[0];
				truthy( false !== strpos( WPBun_AI_Builder_Edit_Inline::about( $code )['noedit'], 'shortcode' ), 'a text with a shortcode' );
			}
		);
	}
);

// ---------------------------------------------------------------------- inline: making typed text safe

group(
	'inline: what was typed is made safe',
	static function (): void {
		$old = 'Call <a href="tel:5550142">555-0142</a> day &amp; <strong class="x">night</strong>.';

		check(
			'text changes, and the formatting the block already had stays exactly as stored',
			static function () use ( $old ): void {
				same( 'Ring <a href="tel:5550142">555-0142</a> any time, <strong class="x">day or night</strong>!', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Ring <a href="tel:5550142">555-0142</a> any time, <strong class="x">day or night</strong>!' ) );
				same( 'Call <a href="tel:5550142">now</a>', WPBun_AI_Builder_Edit_Inline::clean( $old, "Call <a  href='tel:5550142' >now</a>" ), 'other quoting and spacing of the same tag is the same tag' );
			}
		);

		check(
			'a tag that is not on the list and that the block did not have is dropped and its words kept: script, styled spans, pictures',
			static function () use ( $old ): void {
				same( 'Hi alert(1) there', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Hi <script>alert(1)</script> there' ) );
				same( 'Hi there', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Hi <img src=x onerror=alert(1)>there' ) );
				same( 'Hi span', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Hi <span style="color:red" onclick="x()">span</span>' ) );
				same( 'A B', WPBun_AI_Builder_Edit_Inline::clean( $old, '<div>A</div> <font color="red">B</font>' ) );
				same( 'A B C', WPBun_AI_Builder_Edit_Inline::clean( $old, 'A <u>B</u> <mark>C</mark><iframe src="https://x.example/"></iframe><object data="x"></object>' ) );
				same( 'night', WPBun_AI_Builder_Edit_Inline::clean( $old, '<svg onload="x()"><title>night</title></svg>' ) );
			}
		);

		check(
			'bold and italic can be added to a paragraph, a heading and a list item; b and i become strong and em',
			static function (): void {
				foreach ( array( 'core/paragraph', 'core/heading', 'core/list-item' ) as $block ) {
					same( 'Hi <strong>bold</strong> and <em>slanted</em>', WPBun_AI_Builder_Edit_Inline::clean( 'Hi bold and slanted', 'Hi <b>bold</b> and <i>slanted</i>', false, $block ), $block );
					same( '<strong>All <em>of</em> it</strong>', WPBun_AI_Builder_Edit_Inline::clean( 'All of it', '<strong>All <em>of</em> it</strong>', false, $block ), $block );
				}
				same( array( 'strong', 'em', 'a' ), WPBun_AI_Builder_Edit_Inline::FORMATS['core/paragraph'] );
				same( 'Hi <strong>bold</strong>', WPBun_AI_Builder_Edit_Inline::clean( 'Hi bold', 'Hi <b>bold</b>' ), 'a paragraph is what clean() takes a text for when it is not told' );
			}
		);

		check(
			'attributes on new bold, italic and links do not survive: no class, no style, no handler',
			static function (): void {
				same( '<strong>a</strong> <em>b</em>', WPBun_AI_Builder_Edit_Inline::clean( 'a b', '<strong class="x" onclick="steal()" style="color:red">a</strong> <em id="y" onmouseover="x()">b</em>' ) );
				same( 'See <a href="https://example.com/">it</a>', WPBun_AI_Builder_Edit_Inline::clean( 'See it', 'See <a href="https://example.com/" onclick="steal()" class="x" style="color:red" id="y" download title="t" data-x="1">it</a>' ) );
			}
		);

		check(
			'a link keeps href, target and rel, in that order; a new tab gets rel="noopener"; any other target goes',
			static function (): void {
				$clean = static function ( string $html ): string {
					return WPBun_AI_Builder_Edit_Inline::clean( 'See it', $html );
				};
				same( 'See <a href="https://example.com/a?b=1&amp;c=2#d">it</a>', $clean( 'See <a href="https://example.com/a?b=1&amp;c=2#d">it</a>' ) );
				same( 'See <a href="https://example.com/" target="_blank" rel="noopener">it</a>', $clean( 'See <a target="_blank" href="https://example.com/">it</a>' ) );
				same( 'See <a href="https://example.com/" target="_blank" rel="noreferrer noopener">it</a>', $clean( 'See <a rel="noreferrer noopener" target="_blank" href="https://example.com/">it</a>' ) );
				same( 'See <a href="https://example.com/" target="_blank" rel="nofollow noopener">it</a>', $clean( 'See <a href="https://example.com/" target="_BLANK" rel="nofollow opener made-up">it</a>' ) );
				same( 'See <a href="https://example.com/">it</a>', $clean( 'See <a href="https://example.com/" target="_top">it</a>' ) );
				same( 'See <a href="https://example.com/">it</a>', $clean( 'See <a href="https://example.com/" target="evil-frame">it</a>' ) );
				same( 'See <a href="https://example.com/" rel="nofollow">it</a>', $clean( 'See <a href="https://example.com/" rel="nofollow">it</a>' ) );
			}
		);

		check(
			'where a link may lead: http, https, mailto, tel, a path of the site, an anchor',
			static function (): void {
				foreach ( array( 'https://example.com/', 'http://example.com/a/b?c=d', 'mailto:hello@example.com', 'mailto:hello@example.com?subject=Hi', 'tel:+15550142', 'tel:555-0142', '/contact/', '/contact/?from=home#form', '#prices', '?p=12' ) as $href ) {
					same( $href, WPBun_AI_Builder_Edit_Inline::address( $href ), $href );
					same( 'See <a href="' . str_replace( '&', '&amp;', $href ) . '">it</a>', WPBun_AI_Builder_Edit_Inline::clean( 'See it', 'See <a href="' . htmlspecialchars( $href ) . '">it</a>' ), $href );
				}
			}
		);

		check(
			'any other address drops the link and keeps its words: javascript, data, vbscript, and the ways they are hidden',
			static function (): void {
				$bad = array(
					'javascript:alert(1)',
					'JaVaScRiPt:alert(1)',
					' javascript:alert(1)',
					"java\tscript:alert(1)",
					"java\nscript:alert(1)",
					'javascript&#58;alert(1)',
					'javascript&colon;alert(1)',
					'&#106;avascript:alert(1)',
					'&#x6A;avascript:alert(1)',
					'data:text/html,<script>alert(1)</script>',
					'data:text/html;base64,PHNjcmlwdD4=',
					'vbscript:msgbox(1)',
					'file:///etc/passwd',
					'ftp://example.com/x',
					'blob:https://example.com/1',
					'//evil.example/x',
					'example.com',
					'contact',
					'https://',
					'https://user:pass@example.com/',
					'https://example.com/a b',
					'https://example.com/"onmouseover="x()',
					'/a"><script>alert(1)</script>',
					'mailto:not-an-address',
					'tel:call me',
					'',
				);
				foreach ( $bad as $href ) {
					$out = WPBun_AI_Builder_Edit_Inline::clean( 'See it', 'See <a href="' . str_replace( '"', '&quot;', $href ) . '">it</a>' );
					if ( false !== strpos( $href, '<' ) ) {
						// An angle bracket inside the address ends the tag early: what is left of it is text, never a tag.
						truthy( false === strpos( $out, '<' ) && 0 === strpos( $out, 'See ' ), $href . ': ' . $out );
						continue;
					}
					same( 'See it', $out, $href );
				}
				same( 'See it', WPBun_AI_Builder_Edit_Inline::clean( 'See it', 'See <a>it</a>' ), 'a link without an address' );
				same( 'See it', WPBun_AI_Builder_Edit_Inline::clean( 'See it', "See <a href='javascript:alert(1)'>it</a>" ), 'single quotes' );
				same( 'See it', WPBun_AI_Builder_Edit_Inline::clean( 'See it', 'See <a href=javascript:alert(1)>it</a>' ), 'no quotes' );
				same( 'See it', WPBun_AI_Builder_Edit_Inline::clean( 'See it', 'See <A HREF="JAVASCRIPT:alert(1)">it</A>' ), 'capitals' );
				same( null, WPBun_AI_Builder_Edit_Inline::address( array( 'https://example.com/' ) ), 'not a string' );
				same( null, WPBun_AI_Builder_Edit_Inline::address( 'https://example.com/' . str_repeat( 'a', 2000 ) ), 'too long' );
			}
		);

		check(
			'a link in a link, formatting around nothing and pieces that touch are tidied',
			static function (): void {
				same( '<a href="/a">one two</a>', WPBun_AI_Builder_Edit_Inline::clean( 'one two', '<a href="/a">one <a href="/b">two</a></a>' ), 'the inner link goes' );
				same( '<strong>one two</strong>', WPBun_AI_Builder_Edit_Inline::clean( 'one two', '<strong>one <b>two</b></strong>' ), 'bold in bold is bold once' );
				same( '<strong>onetwo</strong>', WPBun_AI_Builder_Edit_Inline::clean( 'onetwo', '<strong>one</strong><b>two</b>' ), 'two pieces of bold that touch are one' );
				same( 'one two', WPBun_AI_Builder_Edit_Inline::clean( 'one two', 'one <strong></strong><em> </em><a href="/a"></a>two' ), 'empty formatting goes' );
				same( '<em>open</em>', WPBun_AI_Builder_Edit_Inline::clean( 'open', '<em>open' ), 'a tag left open is closed' );
				same( 'a <strong>b</strong> c', WPBun_AI_Builder_Edit_Inline::clean( 'a b c', 'a <strong>b</em></strong> c</strong>' ), 'a closing tag with nothing to close is dropped' );
				same( 'x <a href="/a">y</a>', WPBun_AI_Builder_Edit_Inline::clean( 'x y', 'x <a href="javascript:x()"><a href="/a">y</a></a>' ), 'a refused link around a good one' );
			}
		);

		check(
			'a button\'s label takes no formatting at all, and the question of a details block no link',
			static function (): void {
				same( 'Book a visit now', WPBun_AI_Builder_Edit_Inline::clean( 'Book a visit', '<strong>Book</strong> <em>a</em> <a href="https://example.com/">visit</a> <b>now</b>', false, 'core/button' ) );
				same( array(), WPBun_AI_Builder_Edit_Inline::allowed( 'core/button' ) );
				same( '<strong>How</strong> <em>much</em> is it?', WPBun_AI_Builder_Edit_Inline::clean( 'How much is it?', '<b>How</b> <i>much</i> <a href="https://example.com/">is it?</a>', false, 'core/details' ) );
				same( 'Plain words', WPBun_AI_Builder_Edit_Inline::clean( 'Plain', '<strong>Plain</strong> <a href="/a">words</a>', false, 'core/made-up' ), 'a block that is not on the list takes none' );
				same(
					array(
						'br'     => array(),
						'strong' => array(),
						'em'     => array(),
						'a'      => array(
							'href'   => true,
							'target' => true,
							'rel'    => true,
						),
					),
					WPBun_AI_Builder_Edit_Inline::allowed( 'core/paragraph', true )
				);
			}
		);

		check(
			'a link the block already had can be repointed; a handler typed onto it never survives',
			static function () use ( $old ): void {
				same( 'Call <a href="tel:5550199">x</a>', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Call <a href="tel:5550199">x</a>' ) );
				same( 'Call <a href="tel:5550142">x</a>', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Call <a href="tel:5550142" onclick="steal()">x</a>' ) );
				same( 'Call x', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Call <a href="javascript:alert(1)">x</a>' ) );
				same( '<strong>night</strong>', WPBun_AI_Builder_Edit_Inline::clean( $old, '<strong class="y">night</strong>' ), 'bold with a class the stored bold did not have is plain bold' );
				same( 'Old <span class="tag">words</span> <strong>now</strong>', WPBun_AI_Builder_Edit_Inline::clean( 'Old <span class="tag">words</span> now', 'Old <span class="tag">words</span> <b>now</b>' ), 'a styled span of the design stays as stored next to new bold' );
			}
		);

		check(
			'characters are stored as text: < > & never become markup',
			static function () use ( $old ): void {
				same( '1 &lt; 2 &amp; 3 &gt; 2', WPBun_AI_Builder_Edit_Inline::clean( $old, '1 &lt; 2 &amp; 3 &gt; 2' ) );
				same( '&lt;script&gt;', WPBun_AI_Builder_Edit_Inline::clean( $old, '&lt;script&gt;' ) );
				same( 'Tom &amp; "Jerry\'s"', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Tom &amp; &quot;Jerry&#39;s&quot;' ) );
			}
		);

		check(
			'what a browser leaves behind is tidied: non-breaking spaces, a trailing line break, tags left open',
			static function () use ( $old ): void {
				same( 'Two words', WPBun_AI_Builder_Edit_Inline::clean( $old, 'Two&nbsp; words<br>' ) );
				same( '<strong class="x">open</strong>', WPBun_AI_Builder_Edit_Inline::clean( $old, '<strong class="x">open' ) );
				same( 'a b', WPBun_AI_Builder_Edit_Inline::clean( $old, "a\nb" ) );
				same( 'kept&nbsp;here', WPBun_AI_Builder_Edit_Inline::clean( 'was&nbsp;here', 'kept&nbsp;here' ), 'a text that had a non-breaking space keeps them' );
			}
		);

		check(
			'a line break stays in a paragraph and becomes a space in a heading or button',
			static function () use ( $old ): void {
				same( 'One<br>two', WPBun_AI_Builder_Edit_Inline::clean( $old, 'One<br>two', true ) );
				same( 'One two', WPBun_AI_Builder_Edit_Inline::clean( $old, 'One<br>two', false ) );
				same( 'One two', WPBun_AI_Builder_Edit_Inline::clean( $old, '<div>One</div><br/>two', false ) );
			}
		);

		check(
			'for a user WordPress does not trust with raw HTML the result also goes through wp_kses',
			static function (): void {
				$stored = 'Old <span class="tag" onclick="x()">words</span>';
				same( 'New <span class="tag" onclick="x()">words</span>', WPBun_AI_Builder_Edit_Inline::clean( $stored, 'New <span class="tag" onclick="x()">words</span>' ), 'an administrator stores the tag as it was' );
				$GLOBALS['fake_wp']['caps'] = array( '*', '-unfiltered_html' );
				same( 'New <span class="tag">words</span>', WPBun_AI_Builder_Edit_Inline::clean( $stored, 'New <span class="tag" onclick="x()">words</span>' ), 'an editor does not' );
				same( 'New <span class="tag">words</span> <strong>b</strong> <a href="/a" target="_blank" rel="noopener">l</a>', WPBun_AI_Builder_Edit_Inline::clean( $stored, 'New <span class="tag" onclick="x()">words</span> <b onclick="x()">b</b> <a href="/a" target="_blank" onclick="x()">l</a>' ), 'and gets the same bold and links as anyone' );
				same( 'x', WPBun_AI_Builder_Edit_Inline::clean( 'Old <object data="x.swf">x</object>', '<object data="x.swf">x</object>' ), 'a stored tag WordPress would not let this user store is not kept' );
			}
		);
	}
);

// ---------------------------------------------------------------------- inline: saving

group(
	'inline: saving',
	static function (): void {
		$edit = static function ( string $slot, string $ref, string $html, string $old ): array {
			return array(
				'slot' => $slot,
				'ref'  => $ref,
				'html' => $html,
				'was'  => WPBun_AI_Builder_Edit_Inline::was( $old ),
			);
		};
		$footer = '<!-- wp:group {"metadata":{"name":"Footer"}} -->' . "\n" . '<div class="wp-block-group"><!-- wp:paragraph -->' . "\n" . '<p>Open 8 to 5</p>' . "\n" . '<!-- /wp:paragraph --></div>' . "\n" . '<!-- /wp:group -->';

		check(
			'three texts on the page and one in the footer are stored as ONE version by you, and the blocks keep their shape',
			static function () use ( $edit, $footer ): void {
				$GLOBALS['fake_wp']['parts']['footer'] = $footer;
				$page                                  = make_page();
				$done                                  = WPBun_AI_Builder_Edit_Inline::save(
					$page,
					array(
						$edit( 'page', 'home.hero.title', 'Lights on, <em>fast</em>', 'Power, <em>sorted</em>' ),
						$edit( 'page', 'home.hero.text', 'Ring <a href="tel:5550142">555-0142</a> any time.', 'Call <a href="tel:5550142">555-0142</a> day &amp; <strong class="x">night</strong>.' ),
						$edit( 'page', 'home.hero.cta', 'Book a visit', 'Get a quote' ),
						$edit( 'footer', '@1/0', 'Open 7 to 6', 'Open 8 to 5' ),
					)
				);
				truthy( ! is_wp_error( $done ), is_wp_error( $done ) ? $done->get_error_message() : '' );
				same( 4, $done['saved'] );
				$stored = content_of( $page );
				truthy( false !== strpos( $stored, '<h1 class="wp-block-heading">Lights on, <em>fast</em></h1>' ), 'the heading' );
				truthy( false !== strpos( $stored, '<p>Ring <a href="tel:5550142">555-0142</a> any time.</p>' ), 'the paragraph, its link intact' );
				truthy( false !== strpos( $stored, '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/">Book a visit</a></div>' ), 'the button, its link and classes intact' );
				same( array(), WPBun_AI_Builder_Blocks::check( $stored )['errors'], 'the stored page is well-formed block markup' );
				same( str_replace( array( 'Power, <em>sorted</em>', 'Call <a href="tel:5550142">555-0142</a> day &amp; <strong class="x">night</strong>.', 'Get a quote' ), array( 'Lights on, <em>fast</em>', 'Ring <a href="tel:5550142">555-0142</a> any time.', 'Book a visit' ), sample_page() ), $stored, 'and nothing but the three texts changed' );
				truthy( false !== strpos( WPBun_AI_Builder_Edit_Target::find( array( 'part' => 'footer' ) )->content(), '<p>Open 7 to 6</p>' ), 'the footer' );

				same( 1, count( WPBun_AI_Builder_Edit_History::all() ), 'one version' );
				$version = versions( $page )[0];
				same( $done['version'], $version['id'] );
				same( 'you', $version['by'] );
				same( 'inline', $version['kind'] );
				same( 'Edited 4 texts on Home and the footer', $version['summary'] );
				same( 4, count( $version['changes'] ) );
				same( 'Heading: "Power, sorted" is now "Lights on, fast"', $version['changes'][0] );
				same( WPBun_AI_Builder_Edit_Inline::was( 'Book a visit' ), $done['texts'][2]['was'], 'the answer hands back what each text is typed over next' );
			}
		);

		check(
			'an inline save can be restored like any version',
			static function () use ( $edit ): void {
				$page = make_page();
				$a    = turn( $page, sample_page( 'First' ) );
				WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.title', 'Second', 'First' ) ) );
				truthy( false !== strpos( content_of( $page ), '>Second</h1>' ), 'saved' );
				WPBun_AI_Builder_Edit_History::restore( $a, $page );
				same( sample_page( 'First' ), content_of( $page ) );
			}
		);

		check(
			'one text: the summary says "1 text"; only the header: "in the header"',
			static function () use ( $edit ): void {
				$page = make_page();
				WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.cta', 'Book', 'Get a quote' ) ) );
				same( 'Edited 1 text on Home', versions( $page )[0]['summary'] );
				WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'header', '@1', 'Hello', 'Theme header' ) ) );
				same( 'Edited 1 text in the header', versions( $page )[0]['summary'] );
			}
		);

		check(
			'a text that changed underneath (stale) is refused and nothing is saved, not even the other edits',
			static function () use ( $edit ): void {
				$page = make_page();
				$done = WPBun_AI_Builder_Edit_Inline::save(
					$page,
					array(
						$edit( 'page', 'home.hero.cta', 'Book a visit', 'Get a quote' ),
						$edit( 'page', 'home.hero.title', 'New', 'What it said before somebody else changed it' ),
					)
				);
				truthy( is_wp_error( $done ) && 'wpbun_stale' === $done->get_error_code() && 409 === $done->get_error_data()['status'], 'refused with 409' );
				truthy( false !== strpos( $done->get_error_message(), 'Reload the preview' ), 'with what to do' );
				same( sample_page(), content_of( $page ) );
				same( array(), WPBun_AI_Builder_Edit_History::all() );
				$gone = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.no.such', 'New', 'Old' ) ) );
				truthy( is_wp_error( $gone ) && 'wpbun_stale' === $gone->get_error_code(), 'a ref that names nothing any more is stale too' );
			}
		);

		check(
			'a ref that names something that cannot be typed over is refused',
			static function () use ( $edit ): void {
				$page = make_page();
				foreach ( array( 'home.list/1' => 'Bound words', 'home.list/0.1' => 'Outer', 'home.hero' => '' ) as $ref => $old ) {
					$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', $ref, 'New words', $old ) ) );
					truthy( is_wp_error( $done ), "$ref is refused" );
				}
				same( sample_page(), content_of( $page ) );
			}
		);

		check(
			'an emptied text is refused; a text typed back to what it was is no version',
			static function () use ( $edit ): void {
				$page = make_page();
				foreach ( array( '', '  ', '<br>', '&nbsp;', '<em></em>' ) as $nothing ) {
					$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.title', $nothing, 'Power, <em>sorted</em>' ) ) );
					truthy( is_wp_error( $done ) && 'wpbun_empty_text' === $done->get_error_code(), 'empty: ' . var_export( $nothing, true ) );
				}
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.title', 'Power, <em>sorted</em>', 'Power, <em>sorted</em>' ) ) );
				same( array( 'version' => null, 'saved' => 0, 'changes' => array(), 'texts' => array() ), $done );
				same( array(), WPBun_AI_Builder_Edit_History::all() );
			}
		);

		check(
			'requests that are not a list of edits are refused before anything is read',
			static function () use ( $edit ): void {
				$page = make_page();
				$good = $edit( 'page', 'home.hero.cta', 'Book', 'Get a quote' );
				$bad  = array(
					'not a list'         => 'edits',
					'an empty list'      => array(),
					'a map'              => array( 'a' => $good ),
					'more than 100'      => array_fill( 0, 101, $good ),
					'an unknown slot'    => array( array( 'slot' => 'sidebar' ) + $good ),
					'no html'            => array( array_diff_key( $good, array( 'html' => 1 ) ) ),
					'no was'             => array( array_diff_key( $good, array( 'was' => 1 ) ) ),
					'html that is a map' => array( array( 'html' => array( 'x' ) ) + $good ),
					'html over 20 KB'    => array( array( 'html' => str_repeat( 'a', 20001 ) ) + $good ),
					'the same ref twice' => array( $good, $good ),
				);
				foreach ( $bad as $what => $edits ) {
					$done = WPBun_AI_Builder_Edit_Inline::save( $page, $edits );
					truthy( is_wp_error( $done ) && 'wpbun_bad_edits' === $done->get_error_code() && 400 === $done->get_error_data()['status'], $what );
				}
				same( sample_page(), content_of( $page ) );
			}
		);

		check(
			'permission: a page the user may not edit, and a header without the right to change the theme',
			static function () use ( $edit ): void {
				$page                       = make_page();
				$GLOBALS['fake_wp']['deny'] = array( $page );
				$done                       = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.cta', 'Book', 'Get a quote' ) ) );
				truthy( is_wp_error( $done ) && 'rest_forbidden' === $done->get_error_code() && 403 === $done->get_error_data()['status'], 'the page: 403' );
				$GLOBALS['fake_wp']['deny'] = array();
				$GLOBALS['fake_wp']['caps'] = array( 'edit_pages' );
				$done                       = WPBun_AI_Builder_Edit_Inline::save(
					$page,
					array(
						$edit( 'page', 'home.hero.cta', 'Book', 'Get a quote' ),
						$edit( 'header', '@1', 'Hello', 'Theme header' ),
					)
				);
				truthy( is_wp_error( $done ) && 403 === $done->get_error_data()['status'] && false !== strpos( $done->get_error_message(), 'header and footer' ), 'the header: 403' );
				same( sample_page(), content_of( $page ), 'and the page edit of the same request is not saved either' );
				same( array(), WPBun_AI_Builder_Edit_History::all() );
			}
		);

		check(
			'markup typed into a text never reaches the page',
			static function () use ( $edit ): void {
				$page = make_page();
				WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.title', 'Hi <script>alert(1)</script><img src=x onerror=alert(1)> <a href="javascript:alert(1)">x</a></h1><!-- /wp:heading --><!-- wp:html -->', 'Power, <em>sorted</em>' ) ) );
				$stored = content_of( $page );
				truthy( 1 !== preg_match( '/<script|onerror|javascript:|<img|wp:html/', $stored ), 'no script, handler, picture or block comment' );
				truthy( false !== strpos( $stored, '<h1 class="wp-block-heading">Hi alert(1) x</h1>' ), 'the words are kept as text' );
				same( array(), WPBun_AI_Builder_Blocks::check( $stored )['errors'] );
			}
		);

		check(
			'bold, italic and a link added with the toolbar are stored inside the block\'s own tag, as the block editor writes them',
			static function () use ( $edit ): void {
				$page = make_page();
				$done = WPBun_AI_Builder_Edit_Inline::save(
					$page,
					array(
						$edit( 'page', 'home.hero.title', '<b>Power</b>, <em>sorted</em>', 'Power, <em>sorted</em>' ),
						$edit( 'page', 'home.list/0.0', 'Fixed <i>prices</i>, see <a href="/prices/" target="_blank">the list</a>', 'Fixed prices' ),
					)
				);
				truthy( ! is_wp_error( $done ), is_wp_error( $done ) ? $done->get_error_message() : '' );
				$stored = content_of( $page );
				truthy( false !== strpos( $stored, '<h1 class="wp-block-heading"><strong>Power</strong>, <em>sorted</em></h1>' ), 'the heading: ' . $stored );
				truthy( false !== strpos( $stored, '<li>Fixed <em>prices</em>, see <a href="/prices/" target="_blank" rel="noopener">the list</a></li>' ), 'the list item' );
				same( array(), WPBun_AI_Builder_Blocks::check( $stored )['errors'] );
				same( 'Heading "Power, sorted": bold or italic was changed', $done['changes'][0], 'words that only changed their formatting get a sentence that says so' );
				same( 'List item: "Fixed prices" is now "Fixed prices, see the list"', $done['changes'][1] );
				same( '<strong>Power</strong>, <em>sorted</em>', $done['texts'][0]['html'] );
				truthy( ! array_key_exists( 'href', $done['texts'][0] ), 'only a button\'s text carries href' );
				same( 'inline', versions( $page )[0]['kind'] );
			}
		);

		check(
			'a link in a text is repointed or removed: the sentence says its link was changed',
			static function () use ( $edit ): void {
				$page = make_page();
				$old  = 'Call <a href="tel:5550142">555-0142</a> day &amp; <strong class="x">night</strong>.';
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.text', 'Call <a href="tel:5550199">555-0142</a> day &amp; <strong class="x">night</strong>.', $old ) ) );
				truthy( false !== strpos( content_of( $page ), '<p>Call <a href="tel:5550199">555-0142</a> day &amp; <strong class="x">night</strong>.</p>' ), 'repointed, the stored bold with its class untouched' );
				truthy( false !== strpos( $done['changes'][0], 'its link was changed' ), $done['changes'][0] );
				$now  = 'Call <a href="tel:5550199">555-0142</a> day &amp; <strong class="x">night</strong>.';
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.text', 'Call 555-0142 day &amp; <strong class="x">night</strong>.', $now ) ) );
				truthy( false !== strpos( content_of( $page ), '<p>Call 555-0142 day &amp; <strong class="x">night</strong>.</p>' ), 'removed' );
				truthy( false !== strpos( $done['changes'][0], 'its link was changed' ), $done['changes'][0] );
			}
		);

		check(
			'a button: `href` changes where the block itself leads; its label takes no tags',
			static function () use ( $edit ): void {
				$page = make_page();
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.cta', '<strong>Get</strong> a <a href="https://example.com/">quote</a>', 'Get a quote' ) + array( 'href' => 'https://example.com/book?a=1&b=2' ) ) );
				truthy( ! is_wp_error( $done ), is_wp_error( $done ) ? $done->get_error_message() : '' );
				$stored = content_of( $page );
				truthy( false !== strpos( $stored, '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://example.com/book?a=1&amp;b=2">Get a quote</a></div>' ), $stored );
				same( str_replace( 'href="/contact/"', 'href="https://example.com/book?a=1&amp;b=2"', sample_page() ), $stored, 'nothing but the address changed' );
				same( 'Button "Get a quote": its link was changed', $done['changes'][0] );
				same( 'https://example.com/book?a=1&b=2', $done['texts'][0]['href'], 'the answer hands the address back' );
				same( 'Edited 1 text on Home', versions( $page )[0]['summary'] );

				// Label and address together; and an address that is the stored one is no change.
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.cta', 'Book now', 'Get a quote' ) + array( 'href' => '#book' ) ) );
				truthy( false !== strpos( content_of( $page ), 'href="#book">Book now</a>' ), 'label and address in one edit' );
				same( 'Button: "Get a quote" is now "Book now"', $done['changes'][0] );
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.cta', 'Book now', 'Book now' ) + array( 'href' => '#book' ) ) );
				same( null, $done['version'], 'the same label and the same address: no version' );
			}
		);

		check(
			'a button whose link has no address yet gets one right after its class',
			static function () use ( $edit ): void {
				$page = make_page( 'Home', str_replace( ' href="/contact/"', '', sample_page() ) );
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.cta', 'Get a quote', 'Get a quote' ) + array( 'href' => 'mailto:hello@example.com' ) ) );
				truthy( ! is_wp_error( $done ), is_wp_error( $done ) ? $done->get_error_message() : '' );
				truthy( false !== strpos( content_of( $page ), '<a class="wp-block-button__link wp-element-button" href="mailto:hello@example.com">Get a quote</a>' ), content_of( $page ) );
			}
		);

		check(
			'an address that is not allowed is refused for a button, and `href` on anything but a button; nothing is saved',
			static function () use ( $edit ): void {
				$page = make_page();
				foreach ( array( 'javascript:alert(1)', 'data:text/html,x', 'vbscript:x', '', 'example.com', '//evil.example/', ' https://example.com/' . "\n" . 'x' ) as $href ) {
					$done = WPBun_AI_Builder_Edit_Inline::save(
						$page,
						array(
							$edit( 'page', 'home.hero.title', 'Would be saved', 'Power, <em>sorted</em>' ),
							$edit( 'page', 'home.hero.cta', 'Get a quote', 'Get a quote' ) + array( 'href' => $href ),
						)
					);
					truthy( is_wp_error( $done ) && 'wpbun_bad_address' === $done->get_error_code() && 400 === $done->get_error_data()['status'], 'refused: ' . $href );
				}
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.title', 'New', 'Power, <em>sorted</em>' ) + array( 'href' => 'https://example.com/' ) ) );
				truthy( is_wp_error( $done ) && 'wpbun_bad_address' === $done->get_error_code(), 'a heading has no address of its own' );
				$done = WPBun_AI_Builder_Edit_Inline::save( $page, array( $edit( 'page', 'home.hero.cta', 'Get a quote', 'Get a quote' ) + array( 'href' => array( 'x' ) ) ) );
				truthy( is_wp_error( $done ) && 'wpbun_bad_edits' === $done->get_error_code(), 'an address that is not a string' );
				same( sample_page(), content_of( $page ), 'the page is untouched' );
				same( 0, count( WPBun_AI_Builder_Edit_History::all() ), 'and there is no version' );
			}
		);
	}
);

// WPBun AI Builder > History.
require __DIR__ . '/edit-history-screen-group.php';

// ---------------------------------------------------------------------- summary

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo $passed . ' passed, ' . count( $failed ) . " failed\n";
foreach ( $failed as $name ) {
	echo '  ' . $name . "\n";
}
exit( $failed === array() ? 0 : 1 );
