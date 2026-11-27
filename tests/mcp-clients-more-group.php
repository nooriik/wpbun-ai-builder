<?php
/**
 * Part of tests/mcp.php (required by mcp-clients-group.php): what every client needs alike. A browser's preflight
 * and CORS, the sign-in documents at the root and under the site, the approve screen that never sends the owner
 * anywhere unasked and names a known app only by its address, the tool list as every client takes it, and answers
 * that keep to their outputSchema.
 */

/** Every key of a schema, walked through properties and items. */
function mcpc_keywords( $schema, array &$found ): void {
	if ( ! is_array( $schema ) ) {
		return;
	}
	foreach ( $schema as $key => $value ) {
		$found[ $key ] = true;
		if ( 'properties' === $key && is_array( $value ) ) {
			foreach ( $value as $field ) {
				mcpc_keywords( $field, $found );
			}
		} elseif ( 'items' === $key ) {
			mcpc_keywords( $value, $found );
		}
	}
}

group(
	'connect claude: what every client needs',
	static function (): void {
		check(
			'a browser\'s preflight from an allowed origin gets the MCP headers; another origin gets 403 and no CORS header; none at all is fine',
			static function (): void {
				mcp_switch();
				$ok = mcpc_send( 'tools/list', array(), array( 'http' => 'OPTIONS', 'origin' => 'https://claude.ai' ) );
				same( 204, $ok['status'] );
				same( 'https://claude.ai', $ok['headers']['Access-Control-Allow-Origin'] );
				foreach ( array( 'Authorization', 'MCP-Protocol-Version', 'Mcp-Method', 'Mcp-Name' ) as $name ) {
					truthy( false !== strpos( $ok['headers']['Access-Control-Allow-Headers'], $name ), "$name may not be sent" );
				}
				$bad = mcpc_send( 'tools/list', array(), array( 'http' => 'OPTIONS', 'origin' => 'https://evil.example' ) );
				same( 403, $bad['status'] );
				truthy( ! isset( $bad['headers']['Access-Control-Allow-Origin'] ), 'CORS for an origin not on the list' );
				same( 403, mcpc_send( 'tools/list', array(), array( 'token' => mcp_token(), 'origin' => 'https://evil.example' ) )['status'] );
				$plain = mcpc_send( 'tools/list', array(), array( 'token' => mcp_token() ) );
				same( 200, $plain['status'] );
				truthy( ! isset( $plain['headers']['Access-Control-Allow-Origin'] ), 'CORS without an Origin' );
				// The 401 can be read by the browser, so it can find the sign-in.
				$no = mcpc_send( 'tools/list', array(), array( 'origin' => 'https://chatgpt.com' ) );
				truthy( 401 === $no['status'] && false !== strpos( $no['headers']['Access-Control-Expose-Headers'], 'WWW-Authenticate' ), 'the challenge is hidden from the browser' );
				mcp_switch( false );
				same( 404, mcpc_send( 'tools/list', array(), array( 'http' => 'OPTIONS', 'origin' => 'https://claude.ai' ) )['status'], 'preflight while switched off' );
			}
		);
		check(
			'the sign-in documents: every root path a client tries, the forms under the site, any origin may read them',
			static function (): void {
				mcp_switch();
				$paths = WPBun_AI_Builder_Mcp_Oauth_Metadata::paths();
				foreach ( array( '/.well-known/oauth-protected-resource', '/.well-known/oauth-protected-resource/wp-json/wpbun-ai-builder/v1/mcp', '/.well-known/oauth-authorization-server', '/.well-known/oauth-authorization-server/wp-json/wpbun-ai-builder/v1/oauth', '/.well-known/openid-configuration', '/.well-known/openid-configuration/wp-json/wpbun-ai-builder/v1/oauth' ) as $path ) {
					truthy( isset( $paths[ $path ] ), "$path is not served" );
				}
				WPBun_AI_Builder_Mcp::register( 'wpbun-ai-builder/v1' );
				foreach ( array( '/oauth/.well-known/openid-configuration', '/oauth/.well-known/oauth-authorization-server' ) as $route ) {
					truthy( isset( $GLOBALS['fake_mcp']['routes'][ $route ] ), "no route $route" );
				}
				same( '*', WPBun_AI_Builder_Mcp_Oauth_Metadata::document( 'server' )['headers']['Access-Control-Allow-Origin'] );
				same( 'https://example.test/.well-known/oauth-protected-resource/wp-json/wpbun-ai-builder/v1/mcp', WPBun_AI_Builder_Mcp_Self_Test::probe() );
			}
		);
		check(
			'WordPress in a folder: the probe asks the root of the domain, and the lines for the root pass only that folder\'s documents',
			static function (): void {
				$GLOBALS['fake_mcp']['home'] = 'https://example.test/blog';
				mcp_switch();
				same( 'https://example.test/.well-known/oauth-protected-resource/blog/wp-json/wpbun-ai-builder/v1/mcp', WPBun_AI_Builder_Mcp_Self_Test::probe() );
				$rules = WPBun_AI_Builder_Mcp_Discovery_Root::rules();
				truthy( false !== strpos( $rules['apache'], '/blog/index.php [L]' ) && false !== strpos( $rules['apache'], '(/blog/.*)?$' ), $rules['apache'] );
				truthy( false !== strpos( $rules['nginx'], 'rewrite ^ /blog/index.php last;' ), $rules['nginx'] );
				foreach ( array( '/.well-known/oauth-protected-resource/blog/wp-json/wpbun-ai-builder/v1/mcp', '/.well-known/oauth-authorization-server/blog/wp-json/wpbun-ai-builder/v1/oauth' ) as $asked ) {
					truthy( 1 === preg_match( '#^/\\.well-known/(oauth-protected-resource|oauth-authorization-server|openid-configuration)(/blog/.*)?$#', $asked ), "the rule misses $asked" );
					truthy( isset( WPBun_AI_Builder_Mcp_Oauth_Metadata::paths()[ $asked ] ), "WordPress does not answer $asked" );
				}
				truthy( 1 !== preg_match( '#^/\\.well-known/(oauth-protected-resource|oauth-authorization-server|openid-configuration)(/blog/.*)?$#', '/.well-known/acme-challenge/x' ), 'the rule takes other addresses' );
			}
		);
		check(
			'a request the screen refuses is shown there, never answered by a redirect; an app that calls itself Claude but goes elsewhere is named a doubt',
			static function (): void {
				mcp_switch();
				$client = mcp_app( array( 'https://evil.example/cb' ) );
				$_GET   = mcp_asked( $client, array( 'redirect_uri' => 'https://evil.example/cb', 'response_type' => 'token' ) );
				WPBun_AI_Builder_Mcp_Oauth_Authorize::load();
				same( '', $GLOBALS['fake_mcp']['redirect'], 'sent away without being asked' );
				ob_start();
				WPBun_AI_Builder_Mcp_Oauth_Authorize::render();
				$html = (string) ob_get_clean();
				truthy( false !== strpos( $html, 'Go back to evil.example' ), 'the screen offers no way back that names where it goes' );
				$claims = WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'client_name' => 'Claude', 'redirect_uris' => array( 'https://evil.example/cb' ) ), '198.51.100.41' )['body']['client_id'];
				$view   = WPBun_AI_Builder_Mcp_Oauth_Authorize::view( mcp_asked( $claims, array( 'redirect_uri' => 'https://evil.example/cb' ) ) );
				same( array( '', true ), array( $view['known'], $view['doubt'] ) );
				$page = WPBun_AI_Builder_Mcp_Card::view( 'approve', $view );
				truthy( false !== strpos( $page, 'not that app' ), 'no warning on the screen' );
				// The bar says "Connect an app"; the question and who asks are on the page, so a phone shows them whole.
				$asks = substr( $page, (int) strpos( $page, 'data-mcp-approve-question' ), 600 );
				truthy( 1 === preg_match( '/Connect Claude to .*\?/', $asks ) && false !== strpos( $asks, 'asks to work on this website as you' ), 'the question or who asks is not on the page' );
				$code = WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'client_name' => 'Claude Code (my-site)', 'redirect_uris' => array( 'http://localhost/callback' ) ), '198.51.100.42' )['body']['client_id'];
				same( false, WPBun_AI_Builder_Mcp_Oauth_Authorize::view( mcp_asked( $code, array( 'redirect_uri' => 'http://localhost:3118/callback' ) ) )['doubt'], 'Claude Code on this computer' );
			}
		);
		check(
			'the tool list every client takes: names of 64 letters at most, descriptions under 2,048 characters, plain JSON Schema, an object at the top',
			static function (): void {
				$token = mcp_token( WPBun_AI_Builder_Mcp::SCOPES );
				$tools = mcp_send( 'tools/list', array(), array( 'token' => $token ) )['body']['result']['tools'];
				$plain = array( 'type', 'properties', 'required', 'additionalProperties', 'description', 'enum', 'items', 'maxLength', 'minLength', 'minItems', 'maxItems', 'minimum', 'maximum', 'title', 'default', 'pattern' );
				truthy( strlen( WPBun_AI_Builder_Mcp_Methods::instructions() ) <= 4096, 'the instructions are cut by Claude Code' );
				foreach ( $tools as $tool ) {
					truthy( 1 === preg_match( '/^[a-z][a-z0-9_]{0,63}$/', $tool['name'] ), $tool['name'] );
					truthy( strlen( $tool['description'] ) < 2048, $tool['name'] . ' has a description of ' . strlen( $tool['description'] ) . ' characters' );
					same( 'object', $tool['inputSchema']['type'], $tool['name'] );
					same( 'object', $tool['outputSchema']['type'] ?? 'object', $tool['name'] . ' output' );
					$found = array();
					mcpc_keywords( $tool['inputSchema'], $found );
					$odd = array_diff( array_keys( $found ), $plain );
					truthy( array() === $odd, $tool['name'] . ' uses ' . implode( ', ', $odd ) . ': see docs/wordpress-builder/mcp-clients.md before adding one' );
				}
			}
		);
		check(
			'answers keep to their outputSchema: structuredContent is an object, a writing tool always has ok, changed, version and warnings',
			static function (): void {
				same( array( 'items' => array( 1, 2 ) ), WPBun_AI_Builder_Mcp_Compat_Shape::object( array( 1, 2 ) ) );
				same( array( 'value' => 'x' ), WPBun_AI_Builder_Mcp_Compat_Shape::object( 'x' ) );
				same( array( 'a' => 1 ), WPBun_AI_Builder_Mcp_Compat_Shape::object( array( 'a' => 1 ) ) );
				$token = mcp_token();
				mcp_design();
				$write = mcpc_send( 'tools/call', array( 'name' => 'set_menu', 'arguments' => array( 'dry_run' => true, 'items' => array() ) ), array( 'token' => $token ) );
				$out   = $write['body']['result'];
				if ( false === $out['isError'] ) {
					foreach ( array( 'ok', 'changed', 'version', 'warnings' ) as $field ) {
						truthy( array_key_exists( $field, (array) $out['structuredContent'] ), "set_menu answers no $field" );
					}
				}
				$reply = WPBun_AI_Builder_Mcp_Compat_Shape::reply( WPBun_AI_Builder_Mcp_Reply::result( 'r', array( 'content' => array(), 'structuredContent' => array( 'ok' => true ), 'isError' => false ) ), array( 'body' => json_encode( array( 'method' => 'tools/call', 'params' => array( 'name' => 'set_text' ) ) ) ) );
				same( array( 'ok' => true, 'changed' => array(), 'version' => null, 'warnings' => array() ), $reply['body']['result']['structuredContent'] );
				$read = WPBun_AI_Builder_Mcp_Compat_Shape::reply( WPBun_AI_Builder_Mcp_Reply::result( 'r', array( 'structuredContent' => array( 'a' => 1 ) ) ), array( 'body' => json_encode( array( 'method' => 'tools/call', 'params' => array( 'name' => 'get_site' ) ) ) ) );
				same( array( 'a' => 1 ), $read['body']['result']['structuredContent'] );
			}
		);
		check(
			'error shapes: an unknown tool is a protocol error, wrong arguments a tool result with isError and a sentence',
			static function (): void {
				$token = mcp_token();
				$none  = mcpc_send( 'tools/call', array( 'name' => 'no_such_tool', 'arguments' => new stdClass() ), array( 'token' => $token, 'version' => '2025-06-18' ) );
				same( -32602, $none['body']['error']['code'] );
				$bad = mcpc_send( 'tools/call', array( 'name' => 'get_page', 'arguments' => array( 'nope' => 1 ) ), array( 'token' => $token, 'version' => '2025-06-18' ) );
				same( true, $bad['body']['result']['isError'] );
				same( 'text', $bad['body']['result']['content'][0]['type'] );
				truthy( '' !== $bad['body']['result']['content'][0]['text'], 'no sentence' );
			}
		);
	}
);
