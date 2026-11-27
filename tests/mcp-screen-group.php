<?php
/**
 * Part of tests/mcp.php: the screen WPBun AI Builder > MCP (WPBun_AI_Builder_Mcp_Screen, Mcp_Card and its
 * views, Mcp_Card_Rest). What it shows when on and off, the warning for a site the internet cannot reach, the
 * permissions against the scopes and the approve screen, the site token shown once, the connected apps with their
 * questions, and the check with the fix for each failure.
 */

/** One request to a route of the screen, answered as its HTML. */
function mcps_send( string $method, array $body = array() ): string {
	$request       = new WP_REST_Request();
	$request->body = (string) json_encode( $body );
	$answer        = WPBun_AI_Builder_Mcp_Card_Rest::$method( $request );
	truthy( $answer instanceof WP_REST_Response, $method . ' did not answer the screen: ' . json_encode( $answer ) );
	same( 'no-store', $answer->headers['Cache-Control'] ?? '', 'the answer may be cached' );

	return (string) $answer->data['html'];
}

/** How often a text is in a text. */
function mcps_count( string $html, string $text ): int {
	return substr_count( $html, $text );
}

group(
	'connect ai: the screen',
	static function (): void {
		check(
			'its name is one constant, and every place it is named reads it',
			static function (): void {
				same( 'MCP', WPBun_AI_Builder_Mcp_Screen::LABEL );
				same( 'MCP', WPBun_AI_Builder_Mcp_Screen::label() );
				same( 'WPBun AI Builder > MCP', WPBun_AI_Builder_Mcp_Screen::PLACE );
				same( 'WPBun AI Builder > MCP', WPBun_AI_Builder_Mcp_Screen::place() );
				truthy( WPBun_AI_Builder_Mcp_Screen::PAGE !== WPBun_AI_Builder_Mcp::APPROVE_PAGE, 'the screen shares the approve screen\'s slug' );
				same( 'wpbun-ai-builder-mcp', WPBun_AI_Builder_Mcp_Screen::PAGE );
				truthy( in_array( 'wpbun-ai-builder-connect-ai', WPBun_AI_Builder_Mcp_Screen::OLD_PAGES, true ), 'the old address of the screen goes nowhere' );
				$code = '';
				foreach ( array( 'endpoint', 'oauth-token', 'oauth-authorize' ) as $file ) {
					$code .= (string) file_get_contents( WPBUN_AI_BUILDER_DIR . '/includes/mcp/class-wpbun-ai-builder-mcp-' . $file . '.php' );
				}
				$code .= (string) file_get_contents( WPBUN_AI_BUILDER_DIR . '/includes/mcp/views/approve.php' );
				truthy( false === strpos( $code, 'Settings > Connect Claude' ), 'a text still sends the owner to Settings' );
				truthy( false === strpos( (string) file_get_contents( WPBUN_AI_BUILDER_DIR . '/includes/mcp/class-wpbun-ai-builder-mcp.php' ), 'settings_after_cards' ), 'the card is still printed in Settings' );
			}
		);
		check(
			'switched off: the switch, the connected apps to disconnect, and no steps or token',
			static function (): void {
				mcp_switch( false );
				WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'c1', 'name' => 'Claude', 'user' => 1, 'scopes' => array( 'read', 'edit' ), 'kind' => 'oauth' ) );
				$html = WPBun_AI_Builder_Mcp_Card::html();
				truthy( false !== strpos( $html, 'Connecting is off' ) && false !== strpos( $html, 'data-on="1"' ), 'no way to switch on' );
				truthy( false === strpos( $html, 'data-mcp-panel' ) && false === strpos( $html, 'data-mcp="token"' ), 'steps or the token while off' );
				truthy( false !== strpos( $html, 'data-mcp="end" data-id="c1"' ), 'an app cannot be disconnected while off' );
			}
		);
		check(
			'switched on: four apps to choose, one panel each, Switch off asks first',
			static function (): void {
				mcp_switch();
				$html = WPBun_AI_Builder_Mcp_Card::html();
				same( 4, mcps_count( $html, 'data-mcp-app' ), 'tiles' );
				same( 4, mcps_count( $html, 'data-mcp-panel=' ), 'panels' );
				same( 3, mcps_count( $html, 'Needs a public HTTPS site' ), 'tiles tagged for a public site' );
				truthy( 1 === preg_match( '/data-mcp="switch" data-on="0"\s+data-ask-title=/', $html ), 'Switch off does not ask first' );
				truthy( false !== strpos( $html, 'No browser on that computer?' ), 'the site token route of Claude Code' );
				truthy( false !== strpos( $html, 'claude mcp add --transport http my-site https://example.test/wp-json/' ), 'the command' );
				same( 0, mcps_count( $html, 'data-tone="warning"' ), 'a warning on a public HTTPS site' );
			}
		);
		check(
			'a site on this computer or without HTTPS: the warning only on the apps from the internet, and why',
			static function (): void {
				mcp_switch();
				$GLOBALS['fake_mcp']['home'] = 'http://localhost:8080';
				$html = WPBun_AI_Builder_Mcp_Card::html();
				same( 3, mcps_count( $html, 'This site runs on your computer, so apps on the internet can&#039;t reach it.' ), 'the reason, once per app from the internet' );
				same( 3, mcps_count( $html, 'data-badge="warning"' ) - mcps_count( $html, 'Bigger permission' ), 'tiles marked' );
				$GLOBALS['fake_mcp']['home'] = 'http://example.test';
				same( 3, mcps_count( WPBun_AI_Builder_Mcp_Card::html(), 'This site has no HTTPS' ), 'the reason without HTTPS' );
			}
		);
	}
);

group(
	'connect ai: permissions and the site token',
	static function (): void {
		check(
			'the permissions are the scopes, in order; Publish and Add-ons are bigger; the token starts as the approve screen does',
			static function (): void {
				same( WPBun_AI_Builder_Mcp::SCOPES, array_keys( WPBun_AI_Builder_Mcp_Card::permissions() ) );
				$big = array();
				foreach ( WPBun_AI_Builder_Mcp_Card::permissions() as $scope => $permission ) {
					if ( $permission['big'] ) {
						$big[] = $scope;
					}
				}
				same( array( 'publish', 'addons' ), $big );
				mcp_switch();
				$view   = WPBun_AI_Builder_Mcp_Oauth_Authorize::view( mcp_asked( mcp_app(), array( 'scope' => '' ) ) );
				$ticked = array();
				foreach ( $view['scopes'] as $scope ) {
					if ( $scope['ticked'] ) {
						$ticked[] = $scope['name'];
					}
				}
				same( $ticked, WPBun_AI_Builder_Mcp_Card::PICKED, 'the token and the approve screen start differently' );
				$html = WPBun_AI_Builder_Mcp_Card::html();
				same( 6, mcps_count( $html, 'role="switch"' ), 'switches' );
				same( 3, mcps_count( $html, 'aria-checked="true"' ), 'switches on' );
				truthy( 1 === preg_match( '/data-mcp-scope="read"\s*disabled/', $html ), 'Read can be switched off' );
			}
		);
		check(
			'a token is shown once, with what was switched on; a second asks first, as it replaces the first',
			static function (): void {
				mcp_switch();
				$html = mcps_send( 'token', array( 'scopes' => array( 'edit', 'publish', 'nonsense' ) ) );
				truthy( 1 === preg_match( '/data-mcp-made>(wpbm_s_[^<]+)</', $html, $made ), 'no token shown' );
				truthy( null !== WPBun_AI_Builder_Mcp_Tokens::find( $made[1] ), 'the shown token does not work' );
				same( array( 'read', 'edit', 'publish' ), WPBun_AI_Builder_Mcp_Connections::get( 'site' )['scopes'] );
				truthy( 1 === preg_match( '/aria-checked="true"[^>]*data-mcp-scope="publish"/', $html ), 'the switches went back after the token' );
				$again = WPBun_AI_Builder_Mcp_Card::html();
				truthy( false === strpos( $again, $made[1] ), 'the token is shown a second time' );
				truthy( 1 === preg_match( '/data-mcp="token"\s+data-ask-title=/', $again ), 'a new token does not ask first' );
			}
		);
	}
);

group(
	'connect ai: connected apps and the check',
	static function (): void {
		check(
			'each app: how it connected, what it may, who approved it, last used; publishing and Disconnect ask first; no token',
			static function (): void {
				mcp_switch();
				$token = WPBun_AI_Builder_Mcp_Connections::site_token( array( 'read', 'edit' ), 1 );
				WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'c2', 'name' => 'ChatGPT', 'user' => 1, 'scopes' => array( 'read', 'publish' ), 'kind' => 'oauth' ) );
				$html = WPBun_AI_Builder_Mcp_Card::html();
				truthy( false === strpos( $html, $token ), 'the token is on the screen' );
				foreach ( array( 'Sign-in', 'Site token', 'Read, Publish', 'Last used', 'Never', 'Disconnect ChatGPT?', 'Stop publishing for ChatGPT?', 'Let Site token publish?' ) as $text ) {
					truthy( false !== strpos( $html, $text ), 'missing: ' . $text );
				}
				truthy( false !== strpos( $html, 'Connected: Site token, ChatGPT.' ), 'the head does not name the apps' );
				$open = mcps_send( 'log', array( 'id' => 'c2' ) );
				truthy( false !== strpos( $open, 'aria-expanded="true"' ) && false !== strpos( $open, 'This app has done nothing yet.' ), 'Last actions did not open' );
				truthy( false === strpos( mcps_send( 'log', array( 'id' => '' ) ), 'aria-expanded="true"' ), 'Last actions did not close' );
				truthy( false === strpos( mcps_send( 'end', array( 'id' => 'c2' ) ), 'data-id="c2"' ), 'still listed after Disconnect' );
			}
		);
		check(
			'the site token\'s row names the app that uses it, from its initialize; a key and "not used yet" before',
			static function (): void {
				$token = mcp_token( array( 'read', 'edit' ) );
				$C     = 'WPBun_AI_Builder_Mcp_Connections';
				$html  = WPBun_AI_Builder_Mcp_Card::html();
				foreach ( array( 'Site token, not used yet', 'data-mcp-logo="key"', 'data-mcp-token-line', 'Disconnect Site token?', 'data-mcp="log"', 'data-mcp="publish"' ) as $text ) {
					truthy( false !== strpos( $html, $text ), 'before: ' . $text );
				}
				same( 1, mcps_count( $html, 'data-mcp-token-line' ), 'one sentence on what it is' );
				truthy( false === strpos( $html, 'data-mcp-logo="letter">S<' ), 'the letter tile of "Site token"' );
				$init = static function ( $info ) use ( $token ): void {
					mcp_send( 'initialize', array( 'protocolVersion' => WPBun_AI_Builder_Mcp::LEGACY[0], 'capabilities' => new stdClass(), 'clientInfo' => $info ), array( 'token' => $token, 'era' => 'legacy' ) );
				};
				$init( array( 'name' => 'claude-code', 'version' => '2.1.0' ) );
				$row = $C::get( 'site' );
				same( array( 'claude-code', '2.1.0' ), array( $row['app'], $row['app_version'] ), 'stored' );
				$html = WPBun_AI_Builder_Mcp_Card::html();
				foreach ( array( 'Claude Code (site token)', 'data-mcp-logo="file"', 'claude-code.svg', 'Disconnect Claude Code (site token)?', 'Connected: Claude Code (site token).' ) as $text ) {
					truthy( false !== strpos( $html, $text ), 'after: ' . $text );
				}
				truthy( false === strpos( $html, 'not used yet' ) && false === strpos( $html, 'data-mcp-logo="key"' ), 'still the key' );
				truthy( false === strpos( $html, $token ), 'the token is on the screen' );
				// Cleaned: tags and line breaks out, 60 and 20 characters at most; something like a key is not kept.
				$init( array( 'name' => "<b>My
App</b>" . str_repeat( ' x', 60 ), 'version' => '1.0 <script>"' . str_repeat( '9', 40 ) ) );
				$row = $C::get( 'site' );
				same( 'My App', substr( $row['app'], 0, 6 ), 'tags and line breaks' );
				truthy( strlen( $row['app'] ) <= 60 && strlen( $row['app_version'] ) <= 20 && 1 !== preg_match( '/[<>"\s]/', $row['app_version'] ), 'cut: ' . $row['app_version'] );
				$init( array( 'name' => 'sk-ant-' . str_repeat( 'a1B2', 10 ), 'version' => '1' ) );
				same( 'My App', substr( $C::get( 'site' )['app'], 0, 6 ), 'a name like a key is not kept' );
				$init( 'not an object' );
				same( 'My App', substr( $C::get( 'site' )['app'], 0, 6 ), 'no clientInfo changes nothing' );
				same( 'My App', substr( WPBun_AI_Builder_Mcp_Card::connections()[0]['name'], 0, 6 ), 'a name with spaces is shown as it is' );
				// A sign-in connection keeps the name it was approved with.
				$C::add( array( 'id' => 'c9', 'name' => 'ChatGPT', 'user' => 1, 'scopes' => array( 'read' ), 'kind' => 'oauth' ) );
				$C::note_app( 'c9', array( 'name' => 'other' ) );
				truthy( ! isset( $C::get( 'c9' )['app'] ), 'a sign-in row got an app' );
				// A new token starts without one.
				mcp_token( array( 'read' ) );
				truthy( false !== strpos( WPBun_AI_Builder_Mcp_Card::html(), 'Site token, not used yet' ), 'a new token keeps the old app' );
				same( 'Grok', $C::app_label( 'grok' ) );
				same( 'ChatGPT', $C::app_label( 'openai-mcp' ) );
				same( 'Cursor (beta)', $C::app_label( 'Cursor (beta)' ) );
			}
		);
		check(
			'the check says what is wrong and shows the fix with it',
			static function (): void {
				mcp_switch();
				update_option( 'permalink_structure', '/%postname%/' );
				same( 'root', WPBun_AI_Builder_Mcp_Self_Test::run( false )['why'] );
				$html = mcps_send( 'test', array( 'found' => false ) );
				$said = substr( $html, (int) strpos( $html, 'data-mcp-result' ) );
				truthy( false !== strpos( $said, 'data-tone="error"' ) && false !== strpos( $said, 'RewriteRule' ), 'the root lines are not with the failure' );
				truthy( false === strpos( $html, 'An app cannot find the sign-in?' ), 'the lines are shown twice' );
				$good = mcps_send( 'test', array( 'found' => true ) );
				truthy( false !== strpos( $good, 'data-tone="success"' ) && false !== strpos( $good, 'An app cannot find the sign-in?' ), 'a pass' );
				update_option( 'permalink_structure', '' );
				truthy( false !== strpos( mcps_send( 'test', array( 'found' => true ) ), 'options-permalink.php' ), 'no way to Permalinks' );
			}
		);
	}
);
