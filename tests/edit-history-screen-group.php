<?php
/**
 * WPBun AI Builder > History (WPBun_AI_Builder_History_Rows, WPBun_AI_Builder_History_Screen): every kept change in
 * one table, who made it, the filters and their counts, paging, Undo through the existing routes, and the Overview's
 * short "Latest changes". Run by edit-history.php (php tests/edit-history.php screen).
 */

foreach ( array( 'undo-log', 'history-rows', 'history-screen', 'admin-ajax' ) as $wpbun_name ) {
	$wpbun_class = 'WPBun_AI_Builder_' . str_replace( ' ', '_', ucwords( str_replace( '-', ' ', $wpbun_name ) ) );
	if ( ! class_exists( $wpbun_class, false ) ) {
		require_once wpbun_plugin_class_file( $wpbun_name );
	}
}
if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( $path = '' ) {
		return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' );
	}
}
if ( ! function_exists( 'rest_url' ) ) {
	function rest_url( $path = '' ) {
		return 'https://example.test/wp-json/' . ltrim( (string) $path, '/' );
	}
}
if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( $action = -1 ) {
		return substr( md5( (string) $action ), 0, 10 );
	}
}
if ( ! function_exists( 'human_time_diff' ) ) {
	function human_time_diff( $from, $to = 0 ) {
		return max( 1, (int) round( abs( (int) $to - (int) $from ) / 60 ) ) . ' mins';
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
if ( ! function_exists( 'absint' ) ) {
	function absint( $value ) {
		return abs( (int) $value );
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return (string) $url;
	}
}

/** A version made through MCP, as WPBun_AI_Builder_Mcp_Run::sign() leaves it. */
function screen_mcp_version( int $page, string $app ): string {
	$id    = turn( $page, '<!-- wp:paragraph --><p>From ' . $app . '</p><!-- /wp:paragraph -->', 'ai', $app . ': Text on Home changed' );
	$found = WPBun_AI_Builder_Edit_History::find( $id );
	WPBun_AI_Builder_History_Store::update(
		$found,
		array(
			'via' => 'mcp',
			'app' => $app,
		)
	);
	WPBun_AI_Builder_Edit_History::reset();

	return $id;
}

group(
	'history screen: every change in one table',
	static function (): void {
		check(
			'a version says what changed, who made it, the page and when; an MCP app is named and its name leaves the text',
			static function (): void {
				$page = make_page( 'Home' );
				turn( $page, '<!-- wp:paragraph --><p>Mine</p><!-- /wp:paragraph -->', 'you', 'text on Home changed' );
				turn( $page, '<!-- wp:paragraph --><p>AI</p><!-- /wp:paragraph -->', 'ai', 'Hero rewritten' );
				screen_mcp_version( $page, 'Claude Code' );
				$rows = WPBun_AI_Builder_History_Rows::all();
				same( 3, count( $rows ), 'three rows' );
				same( array( 'Claude Code', 'Edit with AI', 'You' ), array_column( $rows, 'by' ), 'who, newest first' );
				same( array( 'mcp', 'ai', 'you' ), array_column( $rows, 'by_kind' ), 'by kind' );
				same( 'Text on Home changed', $rows[0]['what'], 'the app name is in By, not in front of the change' );
				same( 'Text on Home changed', $rows[2]['what'], 'a change starts with a capital' );
				same( 'Home', $rows[0]['page'], 'the page' );
				same( array( 'version' ), array_values( array_unique( array_column( $rows, 'source' ) ) ), 'undone through /edit/undo' );
				same( array( 'pages', 'mcp' ), $rows[0]['groups'], 'an MCP change to a page is in Pages and By MCP apps' );
			}
		);

		check(
			'an older MCP version without a stored app is named from its summary, and one without either is "An MCP app"',
			static function (): void {
				same( 'Cursor', WPBun_AI_Builder_History_Rows::app( array( 'summary' => 'Cursor: Menu changed' ) ), 'from the summary' );
				same( 'An MCP app', WPBun_AI_Builder_History_Rows::app( array( 'summary' => 'Menu changed' ) ), 'unknown' );
				same( 'Claude (site token)', WPBun_AI_Builder_History_Rows::app( array( 'app' => 'Claude (site token)' ) ), 'stored' );
			}
		);

		check(
			'the filters: the header and the styles are Design, the SEO kind is SEO, the popups kind is Popups',
			static function (): void {
				$groups = static function ( array $version ): array {
					return WPBun_AI_Builder_History_Rows::groups( $version + array( 'things' => array() ), false );
				};
				same( array( 'design' ), $groups( array( 'things' => array( 'part:header' => array() ) ) ), 'header' );
				same( array( 'design' ), $groups( array( 'things' => array( 'option:site_logo' => array() ) ) ), 'logo' );
				same( array( 'seo' ), $groups( array( 'kind' => 'seo' ) ), 'seo kind' );
				same( array( 'seo' ), $groups( array( 'things' => array( 'seo:4' => array() ) ) ), 'a page\'s SEO fields' );
				same( array( 'popups' ), $groups( array( 'kind' => 'popups' ) ), 'popups kind' );
				same( array( 'popups' ), $groups( array( 'things' => array( 'post:99' => array( 'after' => array( 'type' => WPBun_AI_Builder_Options::POSTS_POPUP ) ) ) ) ), 'a popup that is gone' );
				same( array(), $groups( array( 'things' => array( 'option:posts_per_page' => array() ) ) ), 'another setting is only in All' );
			}
		);

		check(
			'the builder\'s own steps are rows too (Undo through admin-ajax), but a turn of Edit with AI is listed once',
			static function (): void {
				$page = make_page( 'About' );
				update_option(
					WPBun_AI_Builder_Options::LOG,
					array(
						array(
							'id'   => 'aaaaaaaaaaaa1111',
							'do'   => 'create_page',
							'at'   => 100,
							'undo' => array( 'page' => $page ),
						),
						array(
							'id' => 'bbbbbbbbbbbb2222',
							'do' => 'apply_design',
							'at' => 90,
						),
						array(
							'id'   => 'cccccccccccc3333',
							'do'   => 'edit_with_ai',
							'at'   => 80,
							'turn' => 'x',
						),
					)
				);
				$rows = WPBun_AI_Builder_History_Rows::all();
				same( array( 'Page built', 'Design applied' ), array_column( $rows, 'what' ), 'two steps' );
				same( array( 'log', 'log' ), array_column( $rows, 'source' ), 'undone through admin-ajax' );
				same( 'About', $rows[0]['page'], 'the page built' );
				same( 'Website builder', $rows[1]['by'], 'by the builder' );
				same( array( 'design' ), $rows[1]['groups'], 'the design is Design' );
			}
		);

		check(
			'counts for every filter, the rows of the one asked for, 20 to a page, and a filter that is not one is All',
			static function (): void {
				$rows = array();
				for ( $i = 0; $i < 45; $i++ ) {
					$rows[] = array(
						'id'      => 'r' . $i,
						'source'  => 'version',
						'what'    => 'Change ' . $i,
						'by'      => 'You',
						'by_kind' => 'you',
						'page'    => '',
						'at'      => 1000 - $i,
						'undone'  => false,
						'groups'  => 0 === $i % 3 ? array( 'seo' ) : array( 'pages', 'mcp' ),
					);
				}
				$picked = WPBun_AI_Builder_History_Rows::filtered( $rows, 'seo' );
				same( 15, count( $picked['rows'] ), 'SEO rows' );
				same(
					array(
						'all'    => 45,
						'pages'  => 30,
						'design' => 0,
						'seo'    => 15,
						'popups' => 0,
						'mcp'    => 30,
					),
					$picked['counts'],
					'counts'
				);
				same( 20, WPBun_AI_Builder_History_Rows::PER_PAGE, 'twenty to a page' );
				$_GET = array(
					'filter' => 'nonsense',
					'paged'  => '-3',
				);
				same(
					array(
						'filter' => 'all',
						'paged'  => 3,
					),
					WPBun_AI_Builder_History_Screen::asked(),
					'cleaned'
				);
				$_GET = array();
				same( 'https://example.test/wp-admin/admin.php?page=wpbun-ai-builder-history&filter=seo&paged=2', WPBun_AI_Builder_History_Screen::url( 'seo', 2 ), 'address' );
			}
		);

		check(
			'the view: a page past the last is the last, and Undo goes to the existing routes with their nonces',
			static function (): void {
				$page = make_page( 'Home' );
				turn( $page, '<!-- wp:paragraph --><p>One</p><!-- /wp:paragraph -->', 'you', 'One' );
				$view = WPBun_AI_Builder_History_Screen::view( 'all', 9 );
				same( 1, $view['paged'], 'the last page' );
				same( 1, count( $view['rows'] ), 'one row' );
				truthy( '' !== $view['rows'][0]['ago'] && '' !== $view['rows'][0]['when'], 'when' );
				truthy( false !== strpos( $view['rest'], 'wpbun-ai-builder/v1/edit/undo' ), 'versions: POST /edit/undo' );
				same( wp_create_nonce( 'wp_rest' ), $view['nonce'], 'rest nonce' );
				same( wp_create_nonce( WPBun_AI_Builder_Admin_Ajax::NONCE ), $view['ajax_ok'], 'the Overview\'s undo nonce' );
				same( WPBun_AI_Builder_Edit_History::keep(), $view['keep'], 'how many the site keeps (unchanged)' );
			}
		);

		check(
			'every builder change has a name a person reads, never the instruction itself (set_look showed raw)',
			static function (): void {
				foreach ( array_keys( WPBun_AI_Builder_Instruction_Runner::INSTRUCTIONS ) as $do ) {
					$name = WPBun_AI_Builder_History_Labels::change_name( $do );
					truthy( 'A change' !== $name && false === strpos( $name, '_' ), $do . ' is named: ' . $name );
					same( $name, WPBun_AI_Builder_History_Rows::from_log( array( 'id' => 'x', 'do' => $do ) )['what'], 'History uses it for ' . $do );
				}
				same( 'A change', WPBun_AI_Builder_History_Labels::change_name( 'some_new_thing' ), 'an unknown one reads A change' );
			}
		);

		check(
			'the screen: History after Submissions, a confirm Modal before Undo, and the Overview keeps only the newest 5',
			static function (): void {
				$screen = (string) file_get_contents( wpbun_plugin_dir() . '/includes/admin/class-wpbun-ai-builder-history-screen.php' );
				truthy( false !== strpos( $screen, "add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );" ), 'menu after Submissions and Add-ons (25), before MCP (28)' );
				$script = (string) file_get_contents( wpbun_plugin_dir() . '/assets/src/history-screen/screen.js' );
				truthy( false !== strpos( $script, 'uiConfirmTw.ask(' ) && strpos( $script, 'uiConfirmTw.ask(' ) < strpos( $script, 'wbhSend( button )' ), 'asks before it undoes' );
				truthy( false !== strpos( $script, "'wpbun_ai_builder_undo'" ), 'a builder step through the Overview\'s ajax' );
				$view = (string) file_get_contents( wpbun_plugin_dir() . '/includes/admin/views/history-screen.php' );
				foreach ( array( 'data-history-undo', 'data-source', 'data-history-filter', 'aria-current="page"', 'FILTER_COUNT', 'PAGE_LINK' ) as $hook ) {
					truthy( false !== strpos( $view, $hook ), 'the view has ' . $hook );
				}
				$status = (string) file_get_contents( wpbun_plugin_dir() . '/includes/admin/views/status.php' );
				truthy( false !== strpos( $status, "array_slice( \$view['changes'], 0, 5 )" ), 'the Overview lists 5' );
				truthy( false !== strpos( $status, 'WPBun_AI_Builder_History_Screen::url()' ) && false !== strpos( $status, 'See all history' ), 'and links to History' );
				truthy( false === strpos( $status, 'data-changes-all' ), 'no Show all in place any more' );
				// On a phone the filter tabs wrap onto a second line instead of running off the screen.
				truthy( 1 === preg_match( '/<nav class="[^"]*flex-wrap[^"]*" aria-label="<\?php esc_attr_e\( \'Show changes to\'/', $view ) && false === strpos( $view, 'overflow-x-auto' ), 'the tabs wrap' );
				// A card's footer shows only when it holds something visible (an Import button still hidden is not).
				truthy( false !== strpos( (string) file_get_contents( wpbun_plugin_dir() . '/includes/support/class-wpbun-ai-builder-ui.php' ), 'has-[>:not(:empty):not([hidden])]:flex' ), 'CARD_FOOT' );
				truthy( false !== strpos( (string) file_get_contents( wpbun_plugin_dir() . '/assets/src/ui/tw.js' ), 'has-[>:not(:empty):not([hidden])]:flex' ), 'tw.js CARD_FOOT' );
			}
		);
	}
);
