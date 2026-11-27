<?php
/**
 * Part of tests/mcp.php: the limits on requests, the list of tool calls, and how long a change made through a
 * connection can be taken back.
 */

/** A stored version, as the history records one. */
function mcp_version( string $id, bool $connected ): void {
	WPBun_AI_Builder_History_Store::add(
		array(
			'id'      => $id,
			'summary' => 'Change ' . $id,
			'changes' => array( 'Change ' . $id ),
			'things'  => array(),
			'at'      => time(),
			'by'      => $connected ? 'ai' : 'you',
		) + ( $connected ? array( 'via' => 'mcp' ) : array() )
	);
}

/** The ids of the kept versions, newest first. */
function mcp_kept(): array {
	WPBun_AI_Builder_Edit_History::reset();

	return array_column( WPBun_AI_Builder_History_Store::all(), 'id' );
}

group(
	'connect claude: limits',
	static function (): void {
		check(
			'120 requests a minute for a connection, then 429 with Retry-After; another connection is not held up',
			static function (): void {
				$token = mcp_token();
				for ( $i = 0; $i < 120; $i++ ) {
					same( 0, WPBun_AI_Builder_Mcp_Limits::request( 'site' ), 'request ' . $i );
				}
				$reply = mcp_send( 'tools/list', array(), array( 'token' => $token ) );
				same( 429, $reply['status'] );
				truthy( (int) $reply['headers']['Retry-After'] >= 1 && (int) $reply['headers']['Retry-After'] <= 60, 'Retry-After is ' . $reply['headers']['Retry-After'] );
				WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'c1', 'name' => 'App', 'user' => 1, 'scopes' => array( 'read' ) ) );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => WPBun_AI_Builder_Mcp_Tokens::issue( 'c1', array( 'read' ) )['access_token'] ) )['status'] );
			}
		);
		check(
			'the window ends: after it the connection goes on',
			static function (): void {
				for ( $i = 0; $i < 121; $i++ ) {
					WPBun_AI_Builder_Mcp_Limits::hit( 'x', 120, 60 );
				}
				truthy( WPBun_AI_Builder_Mcp_Limits::hit( 'x', 120, 60 ) > 0, 'not held up' );
				foreach ( $GLOBALS['fake_mcp']['transient'] as $name => $row ) {
					$GLOBALS['fake_mcp']['transient'][ $name ][0]['until'] = time() - 1;
				}
				same( 0, WPBun_AI_Builder_Mcp_Limits::hit( 'x', 120, 60 ) );
			}
		);
		check(
			'twenty wrong tokens from one address lock that address out for ten minutes, even with a good token; another address goes on',
			static function (): void {
				$token = mcp_token();
				for ( $i = 0; $i < 20; $i++ ) {
					same( 401, mcp_send( 'tools/list', array(), array( 'token' => WPBun_AI_Builder_Mcp_Tokens::make( 'wpbm_a_' ), 'ip' => '198.51.100.20' ) )['status'] );
				}
				$locked = mcp_send( 'tools/list', array(), array( 'token' => $token, 'ip' => '198.51.100.20' ) );
				same( 429, $locked['status'] );
				truthy( (int) $locked['headers']['Retry-After'] > 0 && (int) $locked['headers']['Retry-After'] <= 600, 'Retry-After is ' . $locked['headers']['Retry-After'] );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $token, 'ip' => '198.51.100.21' ) )['status'] );
			}
		);
		check(
			'wrong codes at the token endpoint count the same way',
			static function (): void {
				mcp_switch();
				$client = mcp_app();
				for ( $i = 0; $i < 20; $i++ ) {
					same( 400, WPBun_AI_Builder_Mcp_Oauth_Token::token( array( 'grant_type' => 'authorization_code', 'code' => 'x' . $i, 'client_id' => $client ), '198.51.100.30' )['status'] );
				}
				same( 429, WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( $client ), '198.51.100.30' )['status'] );
				same( 200, WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( $client ), '198.51.100.31' )['status'] );
			}
		);
		check(
			'600 changes an hour for a connection, then 429; reading and a dry run still go through',
			static function (): void {
				mcp_design();
				$token = mcp_token();
				for ( $i = 0; $i < 600; $i++ ) {
					same( 0, WPBun_AI_Builder_Mcp_Limits::write( 'site' ), 'change ' . $i );
				}
				$row   = array( 'section' => 'hero-statement', 'content' => array( 'title' => str_repeat( 'a', 90 ) ) );
				$write = mcp_tool( $token, 'create_page', array( 'path' => 'home', 'title' => 'Home', 'sections' => array( $row ) ) );
				same( 429, $write['status'] );
				truthy( false !== strpos( $write['text'], 'Too many changes' ), $write['text'] );
				same( 200, mcp_tool( $token, 'create_page', array( 'path' => 'home', 'title' => 'Home', 'sections' => array( $row ), 'dry_run' => true ) )['status'] );
				same( 200, mcp_tool( $token, 'list_history' )['status'] );
			}
		);
	}
);

group(
	'connect claude: the list of tool calls',
	static function (): void {
		check(
			'each call is a row: when, which connection, which tool, what it touched, how it ended; never its arguments',
			static function (): void {
				mcp_design();
				$token  = mcp_token();
				$secret = 'Private words ' . bin2hex( random_bytes( 6 ) );
				mcp_tool( $token, 'list_history' );
				mcp_tool( $token, 'create_page', array( 'path' => 'about', 'title' => $secret, 'sections' => array( array( 'section' => 'hero-statement', 'content' => array( 'title' => str_repeat( 'a', 90 ), 'text' => $secret ) ) ) ) );
				mcp_tool( $token, 'publish_site' );
				$rows = WPBun_AI_Builder_Mcp_Log::all();
				same( array( 'publish_site', 'create_page', 'list_history' ), array_column( $rows, 'tool' ) );
				same( array( 'publish_not_allowed', 'bad_content', 'ok' ), array_column( $rows, 'result' ) );
				same( array( 'site', 'Site token' ), array( $rows[0]['connection'], $rows[0]['name'] ) );
				truthy( abs( $rows[0]['at'] - time() ) < 5, 'the time is off' );
				same( array( 'at', 'connection', 'name', 'tool', 'thing', 'result', 'version' ), array_keys( $rows[0] ) );
				$stored = (string) json_encode( $rows );
				truthy( false === strpos( $stored, $secret ) && false === strpos( $stored, $token ), 'arguments or the token are in the list' );
			}
		);
		check(
			'a call that is refused before it runs (no token, no scope, bad arguments) is not a row, and the list keeps 300',
			static function (): void {
				$token = mcp_token( array( 'read' ) );
				mcp_send( 'tools/call', array( 'name' => 'get_site' ), array( 'token' => '' ) );
				mcp_tool( $token, 'create_page', array() );
				mcp_tool( $token, 'get_page', array() );
				same( array(), WPBun_AI_Builder_Mcp_Log::all() );
				WPBun_AI_Builder_Mcp_Memory::now()->connection = array( 'id' => 'c9', 'name' => 'Other' );
				for ( $i = 0; $i < 310; $i++ ) {
					WPBun_AI_Builder_Mcp_Log::add( 'set_text', 'page ' . $i, 'ok', 't' . $i );
				}
				same( 300, count( WPBun_AI_Builder_Mcp_Log::all() ) );
				same( 'page 309', WPBun_AI_Builder_Mcp_Log::all()[0]['thing'] );
				same( 20, count( WPBun_AI_Builder_Mcp_Log::of( 'c9' ) ) );
				same( array(), WPBun_AI_Builder_Mcp_Log::of( 'site' ) );
			}
		);
	}
);

group(
	'connect claude: how far back a change can be undone',
	static function (): void {
		check(
			'one limit for every version: of 104 changes, from a connection and from the owner mixed, the newest 100 stay and the oldest go first',
			static function (): void {
				same( 100, WPBun_AI_Builder_History_Store::keep() );
				for ( $i = 1; $i <= 104; $i++ ) {
					mcp_version( 'v' . $i, 0 === $i % 2 );
				}
				$kept = mcp_kept();
				same( 100, count( $kept ) );
				same( array( 'v104', 'v5' ), array( $kept[0], $kept[99] ) );
				$reach = WPBun_AI_Builder_Mcp_Run::reach();
				same( array( 100, 'v5' ), array( $reach['can_undo'], $reach['oldest_version'] ) );
				truthy( false !== strpos( $reach['keeps'], 'last 100 changes' ), $reach['keeps'] );
				same( false, get_option( WPBun_AI_Builder_Settings::OPTION, false ), 'the settings were written' );
			}
		);
		check(
			'a build of twenty tool calls stays undoable from its first call after the owner\'s own edits',
			static function (): void {
				for ( $i = 1; $i <= 20; $i++ ) {
					mcp_version( 'm' . $i, true );
				}
				for ( $i = 1; $i <= 30; $i++ ) {
					mcp_version( 'o' . $i, false );
				}
				same( 50, count( mcp_kept() ) );
				truthy( is_array( WPBun_AI_Builder_History_Store::find( 'm1' ) ), 'the first call is gone' );
			}
		);
		check(
			'a tool marks the version it made, with the connection\'s name in front; an undo is marked without a second name',
			static function (): void {
				$token = mcp_token();
				mcp_send( 'tools/list', array(), array( 'token' => $token ) );
				same( 'Site token', WPBun_AI_Builder_Mcp_Run::who(), 'no app has named itself yet' );
				// The app names itself in `initialize`: the history names it.
				mcp_send( 'initialize', array( 'protocolVersion' => WPBun_AI_Builder_Mcp::LEGACY[0], 'capabilities' => new stdClass(), 'clientInfo' => array( 'name' => 'claude-code', 'version' => '2.1.0' ) ), array( 'token' => $token, 'era' => 'legacy' ) );
				mcp_send( 'tools/list', array(), array( 'token' => $token ) );
				mcp_version( 'plain', false );
				WPBun_AI_Builder_Mcp_Run::sign( 'plain' );
				WPBun_AI_Builder_Edit_History::reset();
				$found = WPBun_AI_Builder_History_Store::find( 'plain' );
				same( array( 'mcp', 'Claude Code (site token): Change plain', 'Claude Code (site token)' ), array( $found['via'], $found['summary'], $found['app'] ) );
				WPBun_AI_Builder_Mcp_Run::sign( 'plain', false );
				WPBun_AI_Builder_Edit_History::reset();
				same( 'Claude Code (site token): Change plain', WPBun_AI_Builder_History_Store::find( 'plain' )['summary'] );
				WPBun_AI_Builder_Mcp_Run::sign( 'nothing-there' );
				WPBun_AI_Builder_Mcp_Run::sign( '' );
			}
		);
		check(
			'a change that was taken back does not count, and list_history says how far undo reaches',
			static function (): void {
				$token = mcp_token();
				for ( $i = 1; $i <= 8; $i++ ) {
					mcp_version( 'vers' . $i, true );
				}
				WPBun_AI_Builder_Edit_History::reset();
				WPBun_AI_Builder_History_Store::update( WPBun_AI_Builder_History_Store::find( 'vers1' ), array( 'undone' => true ) );
				WPBun_AI_Builder_Edit_History::reset();
				$out = mcp_tool( $token, 'list_history', array( 'limit' => 3 ) );
				truthy( $out['ok'], $out['text'] );
				same( array( 7, 'vers2', 3 ), array( $out['data']['can_undo'], $out['data']['oldest_version'], count( $out['data']['versions'] ) ) );
				same( 'a connection', $out['data']['versions'][0]['by'] );
				$gone = mcp_tool( $token, 'undo_change', array( 'version' => 'never-there' ) );
				truthy( ! $gone['ok'] && false !== strpos( $gone['text'], 'last 100 changes' ), $gone['text'] );
				$twice = mcp_tool( $token, 'undo_change', array( 'version' => 'vers1' ) );
				truthy( ! $twice['ok'] && false !== strpos( $twice['text'], 'already taken back' ), $twice['text'] );
			}
		);
		check(
			'the clean-up of versions stored before the rule follows the same limit',
			static function (): void {
				// Versions stored before the rule: put there without the clean-up of add().
				for ( $i = 1; $i <= 103; $i++ ) {
					$id = wp_insert_post( array( 'post_type' => WPBun_AI_Builder_History_Store::POST_TYPE, 'post_status' => 'publish', 'post_title' => 'x', 'post_name' => 'o' . $i ) );
					update_post_meta( $id, WPBun_AI_Builder_History_Store::META, array( 'id' => 'o' . $i, 'summary' => 'x', 'things' => array(), 'via' => 0 === $i % 3 ? 'mcp' : '' ) );
				}
				same( 3, WPBun_AI_Builder_History_Store::trim() );
				$kept = mcp_kept();
				same( 100, count( $kept ) );
				truthy( in_array( 'o4', $kept, true ) && ! in_array( 'o3', $kept, true ), 'the wrong versions went: ' . implode( ' ', array_slice( $kept, -3 ) ) );
			}
		);
	}
);
