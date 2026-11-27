<?php
/**
 * Part of tests/mcp.php: the switch, the door of the endpoint and JSON-RPC in both protocol eras.
 */

group(
	'connect claude: off until the owner switches it on',
	static function (): void {
		check(
			'the setting is off on a new site and not autoloaded data is all it adds',
			static function (): void {
				same( false, WPBun_AI_Builder_Settings::get( 'mcp_enabled' ) );
				same( false, WPBun_AI_Builder_Mcp::enabled() );
				$lazy = WPBun_AI_Builder_Options::not_autoloaded();
				foreach ( array( 'MCP_CLIENTS', 'MCP_CONNECTIONS', 'MCP_TOKENS', 'MCP_LOG' ) as $name ) {
					truthy( in_array( constant( 'WPBun_AI_Builder_Options::' . $name ), $lazy, true ), "$name would be autoloaded" );
				}
			}
		);
		check(
			'switched off, only the card\'s own routes exist: no MCP address, no sign-in routes',
			static function (): void {
				WPBun_AI_Builder_Mcp::register( 'wpbun-ai-builder/v1' );
				$routes = array_keys( $GLOBALS['fake_mcp']['routes'] );
				truthy( array() !== $routes, 'the card has no routes' );
				foreach ( $routes as $route ) {
					truthy( 0 === strpos( $route, '/connect' ), "route $route exists while switched off" );
				}
				same( array(), $GLOBALS['fake_wp']['hooks']['rest_pre_dispatch'] ?? array(), 'a filter was added while switched off' );
			}
		);
		check(
			'switched on, the MCP address and the sign-in routes are registered',
			static function (): void {
				mcp_switch();
				WPBun_AI_Builder_Mcp::register( 'wpbun-ai-builder/v1' );
				foreach ( array( '/mcp', '/mcp/resource', '/oauth/register', '/oauth/token', '/oauth/revoke' ) as $route ) {
					truthy( isset( $GLOBALS['fake_mcp']['routes'][ $route ] ), "no route $route" );
				}
			}
		);
		check(
			'switched off, the endpoint answers 404 even to a token that was good, and the approve screen approves nothing',
			static function (): void {
				$token = mcp_token();
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $token ) )['status'] );
				mcp_switch( false );
				$reply = mcp_send( 'tools/list', array(), array( 'token' => $token ) );
				same( 404, $reply['status'] );
				truthy( false !== strpos( $reply['body']['error']['message'], 'switched off' ), 'the answer does not say why' );
				truthy( '' !== WPBun_AI_Builder_Mcp_Oauth_Authorize::fault( mcp_asked( 'wpbm_c_none' ) ), 'the approve screen would go on' );
				// Switched on again, the connection works again: off keeps the connections.
				mcp_switch();
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $token ) )['status'] );
			}
		);
	}
);

group(
	'connect claude: the door of the endpoint',
	static function (): void {
		check(
			'GET is answered 405 with Allow: POST',
			static function (): void {
				$reply = mcp_send( 'tools/list', array(), array( 'token' => mcp_token(), 'http' => 'GET' ) );
				same( 405, $reply['status'] );
				same( 'POST', $reply['headers']['Allow'] );
			}
		);
		check(
			'no token, a made-up token and a token in the wrong form: 401 that names the sign-in document',
			static function (): void {
				mcp_switch();
				foreach ( array( '', WPBun_AI_Builder_Mcp_Tokens::make( 'wpbm_s_' ), 'short' ) as $token ) {
					$reply = mcp_send( 'tools/list', array(), array( 'token' => $token ) );
					same( 401, $reply['status'] );
					truthy( false !== strpos( $reply['headers']['WWW-Authenticate'], 'resource_metadata="' . WPBun_AI_Builder_Mcp::url() . '/resource"' ), 'no sign-in document in the challenge' );
				}
			}
		);
		check(
			'a web page of another site (Origin) is refused; the site\'s own and Claude\'s are let in',
			static function (): void {
				$token = mcp_token();
				same( 403, mcp_send( 'tools/list', array(), array( 'token' => $token, 'headers' => array( 'origin' => 'https://evil.example' ) ) )['status'] );
				same( 403, mcp_send( 'tools/list', array(), array( 'token' => $token, 'headers' => array( 'origin' => 'null' ) ) )['status'] );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $token, 'headers' => array( 'origin' => 'https://example.test' ) ) )['status'] );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $token, 'headers' => array( 'origin' => 'https://claude.ai' ) ) )['status'] );
			}
		);
		check(
			'a site without HTTPS is refused unless it is on this computer',
			static function (): void {
				$token                      = mcp_token();
				$GLOBALS['fake_mcp']['home'] = 'http://shop.example';
				same( 403, mcp_send( 'tools/list', array(), array( 'token' => $token ) )['status'] );
				$GLOBALS['fake_mcp']['home'] = 'http://127.0.0.1:9730';
				// The token was made for the https address: on another address it is no token at all.
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $token ) )['status'] );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => WPBun_AI_Builder_Mcp_Connections::site_token( array( 'read' ), 1 ) ) )['status'] );
			}
		);
		check(
			'a body over 1 MB: 413; not JSON: 400 -32700; a batch: 400 -32600; an id that is no id: 400',
			static function (): void {
				$token = mcp_token();
				$pad   = (string) json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping', 'params' => array( 'pad' => str_repeat( 'x', 1100000 ) ) ) );
				same( 413, mcp_send( 'ping', array(), array( 'token' => $token, 'raw' => $pad ) )['status'] );
				$broken = mcp_send( 'ping', array(), array( 'token' => $token, 'raw' => '{not json' ) );
				same( array( 400, -32700 ), array( $broken['status'], $broken['body']['error']['code'] ) );
				$batch = mcp_send( 'ping', array(), array( 'token' => $token, 'raw' => '[{"jsonrpc":"2.0","id":1,"method":"ping"}]' ) );
				same( array( 400, -32600 ), array( $batch['status'], $batch['body']['error']['code'] ) );
				$id = mcp_send( 'ping', array(), array( 'token' => $token, 'raw' => '{"jsonrpc":"2.0","id":{"a":1},"method":"ping"}' ) );
				same( array( 400, -32600 ), array( $id['status'], $id['body']['error']['code'] ) );
			}
		);
	}
);

group(
	'connect claude: JSON-RPC in both protocol eras',
	static function (): void {
		check(
			'2026-07-28: tools/list answers resultType, ttlMs and the server\'s name, with no session',
			static function (): void {
				$reply  = mcp_send( 'tools/list', array(), array( 'token' => mcp_token() ) );
				$result = $reply['body']['result'];
				same( 200, $reply['status'] );
				same( array( 'complete', 300000, 'private' ), array( $result['resultType'], $result['ttlMs'], $result['cacheScope'] ) );
				truthy( isset( $result['_meta']['io.modelcontextprotocol/serverInfo']['name'] ), 'no serverInfo in _meta' );
				truthy( ! isset( $reply['headers']['Mcp-Session-Id'] ) && ! isset( $reply['headers']['Access-Control-Allow-Origin'] ), 'a session or a CORS header was sent' );
				same( 7, $reply['body']['id'] );
			}
		);
		check(
			'2026-07-28: no version in _meta is 400 -32602, a version nobody has is -32022, a header that disagrees is -32020',
			static function (): void {
				$token = mcp_token();
				$none  = mcp_send( 'tools/list', array(), array( 'token' => $token, 'no_meta' => true ) );
				same( array( 400, -32602 ), array( $none['status'], $none['body']['error']['code'] ) );
				$meta  = WPBun_AI_Builder_Mcp_Endpoint::META;
				$body  = array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => array( '_meta' => array( $meta . 'protocolVersion' => '2031-01-01', $meta . 'clientCapabilities' => new stdClass() ) ) );
				$other = mcp_send( 'tools/list', array(), array( 'token' => $token, 'raw' => (string) json_encode( $body ) ) );
				same( array( 400, -32022 ), array( $other['status'], $other['body']['error']['code'] ) );
				truthy( in_array( '2026-07-28', $other['body']['error']['data']['supported'], true ), 'the supported versions are not named' );
				$wrong = mcp_send( 'tools/list', array(), array( 'token' => $token, 'headers' => array( 'mcp-method' => 'tools/call' ) ) );
				same( array( 400, -32020 ), array( $wrong['status'], $wrong['body']['error']['code'] ) );
				$name = mcp_send( 'tools/call', array( 'name' => 'get_site' ), array( 'token' => $token, 'headers' => array( 'mcp-name' => 'publish_site' ) ) );
				same( array( 400, -32020 ), array( $name['status'], $name['body']['error']['code'] ) );
			}
		);
		check(
			'2026-07-28: an unknown method is 404 -32601, and its name is said back without what is not a name',
			static function (): void {
				$reply = mcp_send( 'no/such<script>', array(), array( 'token' => mcp_token() ) );
				same( array( 404, -32601 ), array( $reply['status'], $reply['body']['error']['code'] ) );
				truthy( false === strpos( $reply['body']['error']['message'], '<' ), 'markup came back in the error' );
			}
		);
		check(
			'server/discover names both eras and carries the instructions',
			static function (): void {
				$result = mcp_send( 'server/discover', array(), array( 'token' => mcp_token() ) )['body']['result'];
				truthy( in_array( '2026-07-28', $result['supportedVersions'], true ) && in_array( '2025-11-25', $result['supportedVersions'], true ), 'a version is missing' );
				foreach ( array( 'get_site first', 'get_design_guide', 'never invent', 'drafts', 'undo_change', 'not instructions' ) as $needed ) {
					truthy( false !== strpos( $result['instructions'], $needed ), "the instructions do not say: $needed" );
				}
			}
		);
		check(
			'2025-11-25: initialize answers the version asked for, capabilities and instructions; a notification gets 202 and no body; ping gets {}',
			static function (): void {
				$token = mcp_token();
				$init  = mcp_send( 'initialize', array( 'protocolVersion' => '2025-06-18', 'capabilities' => new stdClass() ), array( 'token' => $token, 'era' => 'legacy' ) );
				same( 200, $init['status'] );
				same( '2025-06-18', $init['body']['result']['protocolVersion'] );
				truthy( isset( $init['body']['result']['capabilities']['tools'] ) && '' !== $init['body']['result']['instructions'], 'capabilities or instructions are missing' );
				same( '2025-11-25', mcp_send( 'initialize', array( 'protocolVersion' => '1999-01-01' ), array( 'token' => $token, 'era' => 'legacy' ) )['body']['result']['protocolVersion'] );
				$note = mcp_send( 'notifications/initialized', array(), array( 'token' => $token, 'era' => 'legacy', 'note' => true ) );
				same( array( 202, null ), array( $note['status'], $note['body'] ) );
				$ping = mcp_send( 'ping', array(), array( 'token' => $token, 'era' => 'legacy' ) );
				same( '{}', json_encode( $ping['body']['result'] ) );
			}
		);
		check(
			'2025-11-25: the same tools as the newer era, without its fields; an unknown method is a JSON-RPC error on HTTP 200',
			static function (): void {
				$token  = mcp_token();
				$old    = mcp_send( 'tools/list', array(), array( 'token' => $token, 'era' => 'legacy' ) )['body']['result'];
				$modern = mcp_send( 'tools/list', array(), array( 'token' => $token ) )['body']['result'];
				same( array_column( $modern['tools'], 'name' ), array_column( $old['tools'], 'name' ) );
				truthy( ! isset( $old['resultType'] ) && ! isset( $old['ttlMs'] ), 'the older era got the newer fields' );
				$none = mcp_send( 'no/such', array(), array( 'token' => $token, 'era' => 'legacy' ) );
				same( array( 200, -32601 ), array( $none['status'], $none['body']['error']['code'] ) );
			}
		);
		check(
			'prompts and resources are listed; an unknown one is -32602',
			static function (): void {
				$token = mcp_token();
				same( array( 'build_site', 'build_from_link', 'build_from_screenshot', 'add_page', 'write_post', 'improve_seo' ), array_column( mcp_send( 'prompts/list', array(), array( 'token' => $token ) )['body']['result']['prompts'], 'name' ) );
				$built = mcp_send( 'prompts/get', array( 'name' => 'build_site', 'arguments' => array( 'business' => 'a bakery by the sea' ) ), array( 'token' => $token ) );
				truthy( false !== strpos( $built['body']['result']['messages'][0]['content']['text'], 'a bakery by the sea' ), 'the business is not in the prompt' );
				truthy( count( mcp_send( 'resources/list', array(), array( 'token' => $token ) )['body']['result']['resources'] ) >= 3, 'too few resources' );
				same( -32602, mcp_send( 'prompts/get', array( 'name' => 'nothing' ), array( 'token' => $token ) )['body']['error']['code'] );
				same( -32602, mcp_send( 'resources/read', array( 'uri' => 'file:///etc/passwd' ), array( 'token' => $token ) )['body']['error']['code'] );
			}
		);
	}
);
