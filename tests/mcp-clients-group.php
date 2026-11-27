<?php
/**
 * Part of tests/mcp.php: what each client the card names does, replayed offline (docs/wordpress-builder/mcp-clients.md).
 * Claude Code (2026-07-28 and the handshake), claude.ai and Claude Desktop, ChatGPT, and xAI's Grok: their
 * handshake, the sign-in documents they look for, registration with their callback, PKCE, the code, the refresh,
 * a tool call, the error shapes, a browser's preflight, and the tool list as every one of them takes it.
 */

/** One request as a client sends it. `$o`: version (none: no header), era (modern|legacy), token, origin, raw header `auth`, http. */
function mcpc_send( string $method, array $params = array(), array $o = array() ): array {
	$headers = array( 'content-type' => 'application/json', 'accept' => 'application/json, text/event-stream' );
	if ( isset( $o['auth'] ) ) {
		$headers['authorization'] = $o['auth'];
	} elseif ( '' !== ( $o['token'] ?? '' ) ) {
		$headers['authorization'] = 'Bearer ' . $o['token'];
	}
	if ( isset( $o['origin'] ) ) {
		$headers['origin'] = $o['origin'];
	}
	$version = $o['version'] ?? '';
	if ( 'modern' === ( $o['era'] ?? 'legacy' ) ) {
		$meta            = WPBun_AI_Builder_Mcp_Endpoint::META;
		$params['_meta'] = array( $meta . 'protocolVersion' => $version, $meta . 'clientCapabilities' => new stdClass() );
		$headers        += array( 'mcp-method' => $method );
		if ( isset( $params['name'] ) ) {
			$headers['mcp-name'] = $params['name'];
		}
	}
	if ( '' !== $version && 'initialize' !== $method ) {
		$headers['mcp-protocol-version'] = $version;
	}
	$message = array( 'jsonrpc' => '2.0', 'method' => $method, 'params' => array() === $params ? new stdClass() : $params );
	if ( 0 !== strpos( $method, 'notifications/' ) ) {
		$message['id'] = 'r1';
	}
	WPBun_AI_Builder_Mcp_Memory::reset();

	return WPBun_AI_Builder_Mcp_Endpoint::handle(
		array(
			'method'  => $o['http'] ?? 'POST',
			'headers' => $headers,
			'body'    => (string) json_encode( $message ),
			'ip'      => '203.0.113.20',
		)
	);
}

/** The handshake era as each client opens it: initialize, initialized, tools/list, one tool call. */
function mcpc_handshake( string $version, array $o ): array {
	$init = mcpc_send( 'initialize', array( 'protocolVersion' => $version, 'capabilities' => new stdClass(), 'clientInfo' => array( 'name' => 'test', 'version' => '1' ) ), $o );
	same( 200, $init['status'], 'initialize' );
	same( $version, $init['body']['result']['protocolVersion'], 'the version answered' );
	same( 202, mcpc_send( 'notifications/initialized', array(), $o + array( 'version' => $version ) )['status'], 'initialized' );
	$list = mcpc_send( 'tools/list', array(), $o + array( 'version' => $version ) );
	same( 200, $list['status'], 'tools/list' );
	$call = mcpc_send( 'tools/call', array( 'name' => 'get_site', 'arguments' => new stdClass() ), $o + array( 'version' => $version ) );
	same( false, $call['body']['result']['isError'] ?? null, 'get_site: ' . json_encode( $call['body'] ) );

	return $call['body']['result'];
}

/** The whole sign-in of a hosted client: discovery, registration with its callback, approve, code, token, refresh. */
function mcpc_sign_in( string $name, string $callback, array $token_extra = array() ): array {
	mcp_switch();
	$challenge = mcpc_send( 'initialize', array( 'protocolVersion' => '2025-06-18' ) );
	same( 401, $challenge['status'] );
	truthy( 1 === preg_match( '/resource_metadata="([^"]+)"/', $challenge['headers']['WWW-Authenticate'], $m ), 'no resource_metadata' );
	same( WPBun_AI_Builder_Mcp::url() . '/resource', $m[1] );
	$resource = WPBun_AI_Builder_Mcp_Oauth_Metadata::resource();
	same( WPBun_AI_Builder_Mcp::url(), $resource['resource'] );
	$server = WPBun_AI_Builder_Mcp_Oauth_Metadata::server();
	truthy( in_array( 'S256', $server['code_challenge_methods_supported'], true ) && in_array( 'none', $server['token_endpoint_auth_methods_supported'], true ), 'PKCE or none missing' );
	same( true, $server['authorization_response_iss_parameter_supported'] );
	$app = WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'client_name' => $name, 'redirect_uris' => array( $callback ), 'token_endpoint_auth_method' => 'none', 'application_type' => 'web' ), '198.51.100.40' );
	same( 201, $app['status'], 'registration' );
	$client = $app['body']['client_id'];
	list( $verifier, $pkce ) = mcp_pkce();
	// The resource as the client writes it: Claude sends the canonical form, others the address as pasted.
	$asked = mcp_asked( $client, array( 'redirect_uri' => $callback, 'code_challenge' => $pkce, 'resource' => WPBun_AI_Builder_Mcp::url() . '/' ) );
	same( '', WPBun_AI_Builder_Mcp_Oauth_Authorize::fault( $asked ) . WPBun_AI_Builder_Mcp_Oauth_Authorize::refusal( $asked ) );
	$view = WPBun_AI_Builder_Mcp_Oauth_Authorize::view( $asked );
	$code = WPBun_AI_Builder_Mcp_Oauth_Token::code( array( 'client' => $client, 'redirect' => $callback, 'challenge' => $pkce, 'scopes' => array( 'read', 'edit', 'build' ), 'user' => 1 ) );
	$back = WPBun_AI_Builder_Mcp_Oauth_Authorize::back( $asked, array( 'code' => $code ) );
	truthy( false !== strpos( $back, 'iss=' . rawurlencode( WPBun_AI_Builder_Mcp::issuer() ) ), 'no iss on the way back' );
	$form   = array( 'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $callback, 'code_verifier' => $verifier, 'resource' => strtoupper( substr( WPBun_AI_Builder_Mcp::url(), 0, 8 ) ) . substr( WPBun_AI_Builder_Mcp::url(), 8 ) ) + $token_extra;
	$header = '' !== ( $form['client_id'] ?? '' ) ? '' : 'Basic ' . base64_encode( $client . ':' );
	$tokens = WPBun_AI_Builder_Mcp_Oauth_Token::token( WPBun_AI_Builder_Mcp_Oauth_Token::with_client( $form, $header ), '203.0.113.20' );
	same( 200, $tokens['status'], 'token: ' . json_encode( $tokens['body'] ) );
	$fresh = WPBun_AI_Builder_Mcp_Oauth_Token::token( array( 'grant_type' => 'refresh_token', 'refresh_token' => $tokens['body']['refresh_token'], 'client_id' => $client, 'resource' => WPBun_AI_Builder_Mcp::url() ), '203.0.113.20' );
	same( 200, $fresh['status'], 'refresh' );
	truthy( $fresh['body']['refresh_token'] !== $tokens['body']['refresh_token'], 'the refresh token was not rotated' );
	$dead = WPBun_AI_Builder_Mcp_Oauth_Token::token( array( 'grant_type' => 'refresh_token', 'refresh_token' => 'wpbm_r_' . str_repeat( 'a', 64 ), 'client_id' => $client ), '203.0.113.20' );
	same( array( 400, 'invalid_grant' ), array( $dead['status'], $dead['body']['error'] ) );

	return array( 'view' => $view, 'token' => $fresh['body']['access_token'] );
}

group(
	'connect claude: each client as it connects',
	static function (): void {
		check(
			'Claude Code, 2026-07-28: server/discover, the tool list and a call, with the site token in a header',
			static function (): void {
				$token = mcp_token();
				$o     = array( 'era' => 'modern', 'version' => '2026-07-28', 'token' => $token );
				$disc  = mcpc_send( 'server/discover', array(), $o );
				truthy( in_array( '2026-07-28', $disc['body']['result']['supportedVersions'], true ) && in_array( '2025-06-18', $disc['body']['result']['supportedVersions'], true ), 'versions' );
				same( 'complete', mcpc_send( 'tools/list', array(), $o )['body']['result']['resultType'] );
				$call = mcpc_send( 'tools/call', array( 'name' => 'get_site', 'arguments' => new stdClass() ), $o );
				same( false, $call['body']['result']['isError'] );
				same( 404, mcpc_send( 'no/such', array(), $o )['status'], 'unknown method' );
				$odd = mcpc_send( 'tools/list', array(), array( 'era' => 'modern', 'version' => '2027-01-01', 'token' => $token ) );
				same( array( 400, -32022 ), array( $odd['status'], $odd['body']['error']['code'] ) );
			}
		);
		check(
			'Claude Code and the MCP SDKs, the handshake: 2025-11-25 and 2025-06-18; an unknown version is answered with the newest',
			static function (): void {
				$token = mcp_token();
				mcpc_handshake( '2025-11-25', array( 'token' => $token ) );
				mcpc_handshake( '2025-06-18', array( 'token' => $token ) );
				$init = mcpc_send( 'initialize', array( 'protocolVersion' => '2099-01-01', 'capabilities' => new stdClass() ), array( 'token' => $token ) );
				same( WPBun_AI_Builder_Mcp::LEGACY[0], $init['body']['result']['protocolVersion'] );
			}
		);
		check(
			'claude.ai and Claude Desktop: 401, the documents, registration with Claude\'s callback, the screen names Claude, tokens, then the handshake',
			static function (): void {
				$in = mcpc_sign_in( 'Claude', 'https://claude.ai/api/mcp/auth_callback' );
				same( array( 'Claude', false ), array( $in['view']['known'], $in['view']['doubt'] ) );
				same( 405, mcpc_send( 'tools/list', array(), array( 'token' => $in['token'], 'http' => 'GET' ) )['status'] );
				mcpc_handshake( '2025-06-18', array( 'token' => $in['token'] ) );
				$future = mcpc_sign_in( 'Claude', 'https://claude.com/api/mcp/auth_callback' );
				same( 'Claude', $future['view']['known'] );
			}
		);
		check(
			'ChatGPT: the stable callback (iss is sent), its id in HTTP Basic, the handshake with Origin chatgpt.com, every tool annotated',
			static function (): void {
				$in = mcpc_sign_in( 'ChatGPT', 'https://chatgpt.com/connector_platform_oauth_redirect' );
				same( 'ChatGPT', $in['view']['known'] );
				same( 'ChatGPT', mcpc_sign_in( 'ChatGPT', 'https://chatgpt.com/connector/oauth/abc123' )['view']['known'] );
				$o = array( 'token' => $in['token'], 'origin' => 'https://chatgpt.com' );
				mcpc_handshake( '2025-06-18', $o );
				$list = mcpc_send( 'tools/list', array(), $o + array( 'version' => '2025-06-18' ) );
				same( 'https://chatgpt.com', $list['headers']['Access-Control-Allow-Origin'] ?? '' );
				foreach ( $list['body']['result']['tools'] as $tool ) {
					foreach ( array( 'readOnlyHint', 'destructiveHint', 'openWorldHint' ) as $hint ) {
						truthy( is_bool( $tool['annotations'][ $hint ] ?? null ), $tool['name'] . ' has no ' . $hint );
					}
				}
			}
		);
		check(
			'xAI\'s Grok API: the token in the authorization field (with or without Bearer), 2025-03-26, later calls without a version header',
			static function (): void {
				$token = mcp_token();
				foreach ( array( 'Bearer ' . $token, $token ) as $auth ) {
					$init = mcpc_send( 'initialize', array( 'protocolVersion' => '2025-03-26', 'capabilities' => new stdClass() ), array( 'auth' => $auth ) );
					same( '2025-03-26', $init['body']['result']['protocolVersion'] ?? '', 'with ' . ( 0 === strpos( $auth, 'Bearer' ) ? 'Bearer' : 'the bare token' ) );
					$call = mcpc_send( 'tools/call', array( 'name' => 'get_site', 'arguments' => new stdClass() ), array( 'auth' => $auth ) );
					same( false, $call['body']['result']['isError'] ?? null );
				}
				same( 401, mcpc_send( 'tools/list', array(), array( 'auth' => 'wpbm_s_' . str_repeat( '0', 64 ) ) )['status'], 'a made-up bare token' );
				same( 401, mcpc_send( 'tools/list', array(), array( 'auth' => 'some-other-token-of-forty-letters-xxxxxxxx' ) )['status'], 'a bare token of another kind' );
			}
		);
	}
);

require __DIR__ . '/mcp-clients-more-group.php';
