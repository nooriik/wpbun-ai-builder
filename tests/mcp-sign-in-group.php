<?php
/**
 * Part of tests/mcp.php: tokens as stored, the sign-in of an app (registration, redirect addresses, PKCE, codes,
 * refresh), the approve screen, and the user a connection acts as.
 */

group(
	'connect claude: tokens',
	static function (): void {
		check(
			'only the SHA-256 of a token is stored, never the token',
			static function (): void {
				$token  = mcp_token();
				$stored = (string) json_encode( $GLOBALS['fake_wp']['options'] );
				truthy( 1 === preg_match( '/^wpbm_s_[0-9a-f]{64}$/', $token ), 'the site token has another form' );
				truthy( false === strpos( $stored, $token ) && false === strpos( $stored, substr( $token, 7 ) ), 'the token is stored' );
				truthy( false !== strpos( $stored, hash( 'sha256', $token ) ), 'its hash is not what is stored' );
				$pair   = WPBun_AI_Builder_Mcp_Tokens::issue( 'site', array( 'read' ) );
				$stored = (string) json_encode( $GLOBALS['fake_wp']['options'] );
				truthy( false === strpos( $stored, $pair['access_token'] ) && false === strpos( $stored, $pair['refresh_token'] ), 'an access or refresh token is stored' );
				same( 64, strlen( substr( $pair['access_token'], 7 ) ) );
				truthy( $pair['access_token'] !== WPBun_AI_Builder_Mcp_Tokens::issue( 'site', array( 'read' ) )['access_token'], 'two tokens are the same' );
			}
		);
		check(
			'a new site token ends the one before it',
			static function (): void {
				$first  = mcp_token();
				$second = WPBun_AI_Builder_Mcp_Connections::site_token( array( 'read' ), 1 );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $first ) )['status'] );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $second ) )['status'] );
			}
		);
		check(
			'an access token ends after an hour, a refresh token after sixty days',
			static function (): void {
				mcp_switch();
				WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'c1', 'name' => 'App', 'user' => 1, 'scopes' => array( 'read' ) ) );
				$pair = WPBun_AI_Builder_Mcp_Tokens::issue( 'c1', array( 'read' ) );
				same( 3600, $pair['expires_in'] );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $pair['access_token'] ) )['status'] );
				$rows = WPBun_AI_Builder_Mcp_Tokens::all();
				$life = array();
				foreach ( $rows as $hash => $row ) {
					$life[ $row['k'] ] = $row['x'] - time();
					$rows[ $hash ]['x'] = time() - 1;
				}
				truthy( abs( $life['a'] - 3600 ) < 5 && abs( $life['r'] - 5184000 ) < 5, 'the lifetimes are ' . json_encode( $life ) );
				update_option( WPBun_AI_Builder_Mcp_Tokens::OPTION, $rows );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $pair['access_token'] ) )['status'] );
				same( '', WPBun_AI_Builder_Mcp_Tokens::spend( $pair['refresh_token'] ) );
			}
		);
		check(
			'a token made for another address is not taken here (audience)',
			static function (): void {
				$token                       = mcp_token();
				$GLOBALS['fake_mcp']['home'] = 'https://other.example';
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $token ) )['status'] );
				$GLOBALS['fake_mcp']['home'] = 'https://example.test';
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $token ) )['status'] );
			}
		);
		check(
			'a refresh token is no access token, and an access token is no refresh token',
			static function (): void {
				mcp_switch();
				WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'c1', 'name' => 'App', 'user' => 1, 'scopes' => array( 'read' ) ) );
				$pair = WPBun_AI_Builder_Mcp_Tokens::issue( 'c1', array( 'read' ) );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $pair['refresh_token'] ) )['status'] );
				same( '', WPBun_AI_Builder_Mcp_Tokens::spend( $pair['access_token'] ) );
			}
		);
		check(
			'the token of a user who is gone or no administrator any more ends its connection',
			static function (): void {
				$GLOBALS['fake_mcp']['admins'] = array( 1, 5 );
				mcp_switch();
				WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'c5', 'name' => 'App', 'user' => 5, 'scopes' => array( 'read', 'edit' ) ) );
				$pair = WPBun_AI_Builder_Mcp_Tokens::issue( 'c5', array( 'read' ) );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $pair['access_token'] ) )['status'] );
				// Demoted or deleted: WordPress no longer says this user may manage the site.
				$GLOBALS['fake_mcp']['admins'] = array( 1 );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $pair['access_token'] ) )['status'] );
				same( null, WPBun_AI_Builder_Mcp_Connections::get( 'c5' ), 'the connection is still listed' );
				same( array(), WPBun_AI_Builder_Mcp_Tokens::all(), 'its tokens are still stored' );
				// Made an administrator again, the old token stays dead.
				$GLOBALS['fake_mcp']['admins'] = array( 1, 5 );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $pair['access_token'] ) )['status'] );
				// A user WordPress does not know at all.
				WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'c0', 'name' => 'App', 'user' => 0, 'scopes' => array( 'read' ) ) );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => WPBun_AI_Builder_Mcp_Tokens::issue( 'c0', array( 'read' ) )['access_token'] ) )['status'] );
			}
		);
		check(
			'ending a connection ends every token of it and leaves the others',
			static function (): void {
				$site = mcp_token();
				WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'c1', 'name' => 'App', 'user' => 1, 'scopes' => array( 'read' ) ) );
				$pair = WPBun_AI_Builder_Mcp_Tokens::issue( 'c1', array( 'read' ) );
				truthy( WPBun_AI_Builder_Mcp_Connections::end( 'c1' ), 'there was nothing to end' );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $pair['access_token'] ) )['status'] );
				same( '', WPBun_AI_Builder_Mcp_Tokens::spend( $pair['refresh_token'] ) );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $site ) )['status'] );
				same( false, WPBun_AI_Builder_Mcp_Connections::end( 'c1' ) );
			}
		);
	}
);

group(
	'connect claude: an app signs in',
	static function (): void {
		check(
			'the two documents name this address, the issuer, registration, PKCE S256 and no other way in',
			static function (): void {
				mcp_switch();
				$resource = WPBun_AI_Builder_Mcp_Oauth_Metadata::resource();
				$server   = WPBun_AI_Builder_Mcp_Oauth_Metadata::server();
				same( WPBun_AI_Builder_Mcp::url(), $resource['resource'] );
				same( array( WPBun_AI_Builder_Mcp::issuer() ), $resource['authorization_servers'] );
				same( WPBun_AI_Builder_Mcp::issuer(), $server['issuer'] );
				same( array( 'S256' ), $server['code_challenge_methods_supported'] );
				same( array( 'code' ), $server['response_types_supported'] );
				same( array( 'none' ), $server['token_endpoint_auth_methods_supported'] );
				truthy( isset( $server['registration_endpoint'], $server['revocation_endpoint'] ), 'registration or revoke is missing' );
				truthy( in_array( '/.well-known/oauth-protected-resource', array_keys( WPBun_AI_Builder_Mcp_Oauth_Metadata::paths() ), true ), 'the root document has no path' );
			}
		);
		check(
			'redirect addresses: https, or http on this computer; no fragment, no user name, no other scheme',
			static function (): void {
				$allowed = array( 'https://claude.ai/api/mcp/auth_callback', 'http://127.0.0.1:5000/cb', 'http://localhost/cb', 'http://[::1]:99/cb' );
				$refused = array( 'http://evil.example/cb', 'https://a.example/cb#x', 'https://user@a.example/cb', 'https://u:p@a.example/cb', 'javascript:alert(1)', 'data:text/html,x', 'ftp://a.example/x', '/cb', '', 7, 'https://a.example/' . str_repeat( 'a', 600 ), 'http://127.0.0.1.evil.example/cb' );
				foreach ( $allowed as $uri ) {
					same( true, WPBun_AI_Builder_Mcp_Oauth_Clients::redirect_allowed( $uri ), $uri );
				}
				foreach ( $refused as $uri ) {
					same( false, WPBun_AI_Builder_Mcp_Oauth_Clients::redirect_allowed( $uri ), (string) json_encode( $uri ) );
				}
			}
		);
		check(
			'the address asked for must be one the app registered: the same text, or on this computer the same but for the port',
			static function (): void {
				$known = array( 'https://app.example/cb', 'http://127.0.0.1:5000/cb' );
				$yes   = array( 'https://app.example/cb', 'http://127.0.0.1:5000/cb', 'http://127.0.0.1:61234/cb' );
				$no    = array( 'https://app.example/cb/', 'https://app.example/cb?x=1', 'https://app.example.evil.example/cb', 'https://app.example:8443/cb', 'http://127.0.0.1:5000/other', 'http://localhost:5000/cb', 'http://127.0.0.1:5000/cb?next=1', '' );
				foreach ( $yes as $uri ) {
					same( true, WPBun_AI_Builder_Mcp_Oauth_Clients::redirect_matches( $uri, $known ), $uri );
				}
				foreach ( $no as $uri ) {
					same( false, WPBun_AI_Builder_Mcp_Oauth_Clients::redirect_matches( $uri, $known ), $uri );
				}
			}
		);
		check(
			'registration refuses bad addresses and too many of them, cleans the name, and gives no secret',
			static function (): void {
				mcp_switch();
				$bad = WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'client_name' => 'x', 'redirect_uris' => array( 'https://a.example/cb', 'http://evil.example/cb' ) ), '198.51.100.1' );
				same( array( 400, 'invalid_redirect_uri' ), array( $bad['status'], $bad['body']['error'] ) );
				same( 400, WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'redirect_uris' => array_fill( 0, 6, 'https://a.example/cb' ) ), '198.51.100.1' )['status'] );
				same( 400, WPBun_AI_Builder_Mcp_Oauth_Clients::register( 'not an object', '198.51.100.1' )['status'] );
				$good = WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'client_name' => '<b>Claude</b><script>x</script>' . str_repeat( 'n', 200 ), 'redirect_uris' => array( 'https://a.example/cb' ) ), '198.51.100.1' );
				same( 201, $good['status'] );
				truthy( false === strpos( $good['body']['client_name'], '<' ) && strlen( $good['body']['client_name'] ) <= 80, 'the name is ' . $good['body']['client_name'] );
				truthy( ! isset( $good['body']['client_secret'] ) && 'none' === $good['body']['token_endpoint_auth_method'], 'a secret was given' );
			}
		);
		check(
			'registration is limited: ten an hour from one address, thirty waiting for approval in all',
			static function (): void {
				mcp_switch();
				for ( $i = 0; $i < 10; $i++ ) {
					mcp_app( array( 'https://a.example/cb' ), '198.51.100.1' );
				}
				$more = WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'redirect_uris' => array( 'https://a.example/cb' ) ), '198.51.100.1' );
				same( 429, $more['status'] );
				truthy( (int) $more['headers']['Retry-After'] > 0, 'no Retry-After' );
				for ( $i = 0; $i < 20; $i++ ) {
					mcp_app( array( 'https://a.example/cb' ), '198.51.100.' . ( 10 + $i ) );
				}
				same( 429, WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'redirect_uris' => array( 'https://a.example/cb' ) ), '198.51.100.99' )['status'] );
				same( 30, count( WPBun_AI_Builder_Mcp_Oauth_Clients::all() ) );
				// An app nobody approved is forgotten after a day.
				$rows = WPBun_AI_Builder_Mcp_Oauth_Clients::all();
				foreach ( $rows as $id => $row ) {
					$rows[ $id ]['made'] = time() - 90000;
				}
				update_option( WPBun_AI_Builder_Mcp_Oauth_Clients::OPTION, $rows );
				same( 201, WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'redirect_uris' => array( 'https://a.example/cb' ) ), '198.51.100.99' )['status'] );
				same( 1, count( WPBun_AI_Builder_Mcp_Oauth_Clients::all() ) );
			}
		);
		check(
			'PKCE: the plugin\'s challenge is the base64url SHA-256 of the secret; only S256 with a 43-letter challenge is taken',
			static function (): void {
				mcp_switch();
				list( $verifier, $challenge ) = mcp_pkce();
				same( $challenge, WPBun_AI_Builder_Mcp_Oauth_Token::challenge( $verifier ) );
				same( 43, strlen( $challenge ) );
				$client = mcp_app();
				same( '', WPBun_AI_Builder_Mcp_Oauth_Authorize::refusal( mcp_asked( $client ) ) );
				same( 'invalid_request', WPBun_AI_Builder_Mcp_Oauth_Authorize::refusal( mcp_asked( $client, array( 'code_challenge_method' => 'plain' ) ) ) );
				same( 'invalid_request', WPBun_AI_Builder_Mcp_Oauth_Authorize::refusal( mcp_asked( $client, array( 'code_challenge_method' => '' ) ) ) );
				same( 'invalid_request', WPBun_AI_Builder_Mcp_Oauth_Authorize::refusal( mcp_asked( $client, array( 'code_challenge' => '' ) ) ) );
				same( 'unsupported_response_type', WPBun_AI_Builder_Mcp_Oauth_Authorize::refusal( mcp_asked( $client, array( 'response_type' => 'token' ) ) ) );
				same( 'invalid_target', WPBun_AI_Builder_Mcp_Oauth_Authorize::refusal( mcp_asked( $client, array( 'resource' => 'https://other.example/wp-json/wpbun-ai-builder/v1/mcp' ) ) ) );
			}
		);
		check(
			'a code with the right secret gives a token pair that works, as the app and with what was ticked',
			static function (): void {
				mcp_switch();
				$client = mcp_app();
				$reply  = WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( $client, array( 'read', 'edit' ) ), '203.0.113.5' );
				same( 200, $reply['status'] );
				same( array( 'Bearer', 3600, 'read edit' ), array( $reply['body']['token_type'], $reply['body']['expires_in'], $reply['body']['scope'] ) );
				$names = array_column( mcp_send( 'tools/list', array(), array( 'token' => $reply['body']['access_token'] ) )['body']['result']['tools'], 'name' );
				truthy( in_array( 'set_text', $names, true ) && ! in_array( 'create_page', $names, true ), 'the tools are not those of read and edit' );
				$rows = array_values( WPBun_AI_Builder_Mcp_Connections::all() );
				same( array( 'Test app', $client, 1, 'oauth' ), array( $rows[0]['name'], $rows[0]['client'], $rows[0]['user'], $rows[0]['kind'] ) );
			}
		);
		check(
			'a code is refused with a wrong secret, a second time, for another app, another address, another resource, and after a minute',
			static function (): void {
				mcp_switch();
				$client = mcp_app();
				$other  = mcp_app( array( 'http://127.0.0.1:7777/callback' ), '198.51.100.77' );
				$refused = static function ( array $form ): void {
					$reply = WPBun_AI_Builder_Mcp_Oauth_Token::token( $form, '203.0.113.' . random_int( 10, 250 ) );
					same( array( 400, 'invalid_grant' ), array( $reply['status'], $reply['body']['error'] ) );
				};
				$form = mcp_code( $client );
				$refused( array( 'code_verifier' => mcp_pkce()[0] ) + $form );
				// That try spent the code: the right secret is too late.
				$refused( $form );
				$form = mcp_code( $client );
				same( 200, WPBun_AI_Builder_Mcp_Oauth_Token::token( $form, '203.0.113.5' )['status'] );
				$refused( $form );
				$refused( array( 'client_id' => $other ) + mcp_code( $client ) );
				$refused( array( 'redirect_uri' => 'http://127.0.0.1:7777/other' ) + mcp_code( $client ) );
				$refused( array( 'resource' => 'https://other.example/mcp' ) + mcp_code( $client ) );
				$refused( array( 'code_verifier' => '' ) + mcp_code( $client ) );
				$refused( array( 'code' => 'wpbm_o_' . bin2hex( random_bytes( 24 ) ) ) + mcp_code( $client ) );
				$late = mcp_code( $client );
				foreach ( $GLOBALS['fake_mcp']['transient'] as $name => $row ) {
					if ( is_array( $row[0] ) && isset( $row[0]['challenge'] ) ) {
						$GLOBALS['fake_mcp']['transient'][ $name ][0]['x'] = time() - 1;
					}
				}
				$refused( $late );
				same( 400, WPBun_AI_Builder_Mcp_Oauth_Token::token( array( 'grant_type' => 'password' ), '203.0.113.5' )['status'] );
			}
		);
		check(
			'a code approved by a user who is no administrator any more gives nothing',
			static function (): void {
				$GLOBALS['fake_mcp']['admins'] = array( 1, 5 );
				mcp_switch();
				$form                          = mcp_code( mcp_app(), array( 'read' ), 5 );
				$GLOBALS['fake_mcp']['admins'] = array( 1 );
				same( 400, WPBun_AI_Builder_Mcp_Oauth_Token::token( $form, '203.0.113.5' )['status'] );
				same( array(), WPBun_AI_Builder_Mcp_Connections::all() );
			}
		);
		check(
			'a refresh gives a new pair and ends the access token before; shown a second time it ends the whole connection',
			static function (): void {
				mcp_switch();
				$client = mcp_app();
				$first  = WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( $client ), '203.0.113.5' )['body'];
				$form   = array( 'grant_type' => 'refresh_token', 'client_id' => $client, 'refresh_token' => $first['refresh_token'] );
				$second = WPBun_AI_Builder_Mcp_Oauth_Token::token( $form, '203.0.113.5' );
				same( 200, $second['status'] );
				truthy( $second['body']['refresh_token'] !== $first['refresh_token'] && $second['body']['access_token'] !== $first['access_token'], 'the pair is not new' );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $first['access_token'] ) )['status'] );
				same( 200, mcp_send( 'tools/list', array(), array( 'token' => $second['body']['access_token'] ) )['status'] );
				// Someone shows the used refresh token again: a copy is out there, so everything ends.
				same( 400, WPBun_AI_Builder_Mcp_Oauth_Token::token( $form, '203.0.113.5' )['status'] );
				same( array(), WPBun_AI_Builder_Mcp_Connections::all() );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $second['body']['access_token'] ) )['status'] );
				same( 400, WPBun_AI_Builder_Mcp_Oauth_Token::token( array( 'refresh_token' => $second['body']['refresh_token'] ) + $form, '203.0.113.5' )['status'] );
			}
		);
		check(
			'another app cannot use up or use someone\'s refresh token',
			static function (): void {
				mcp_switch();
				$client = mcp_app();
				$other  = mcp_app( array( 'http://127.0.0.1:7777/callback' ), '198.51.100.77' );
				$first  = WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( $client ), '203.0.113.5' )['body'];
				same( 400, WPBun_AI_Builder_Mcp_Oauth_Token::token( array( 'grant_type' => 'refresh_token', 'client_id' => $other, 'refresh_token' => $first['refresh_token'] ), '203.0.113.9' )['status'] );
				same( 200, WPBun_AI_Builder_Mcp_Oauth_Token::token( array( 'grant_type' => 'refresh_token', 'client_id' => $client, 'refresh_token' => $first['refresh_token'] ), '203.0.113.5' )['status'] );
			}
		);
		check(
			'revoke ends the connection of a token and answers the same for a token nobody has',
			static function (): void {
				mcp_switch();
				$pair = WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( mcp_app() ), '203.0.113.5' )['body'];
				$none = WPBun_AI_Builder_Mcp_Oauth_Token::revoke( array( 'token' => 'wpbm_r_' . bin2hex( random_bytes( 32 ) ) ) );
				$done = WPBun_AI_Builder_Mcp_Oauth_Token::revoke( array( 'token' => $pair['refresh_token'] ) );
				same( array( 200, 200 ), array( $none['status'], $done['status'] ) );
				same( json_encode( $none['body'] ), json_encode( $done['body'] ) );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $pair['access_token'] ) )['status'] );
			}
		);
		check(
			'an app that connects again replaces its connection, and the list holds twenty at most',
			static function (): void {
				mcp_switch();
				$client = mcp_app();
				$first  = WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( $client ), '203.0.113.5' )['body'];
				same( 200, WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( $client ), '203.0.113.5' )['status'] );
				same( 1, count( WPBun_AI_Builder_Mcp_Connections::all() ) );
				same( 401, mcp_send( 'tools/list', array(), array( 'token' => $first['access_token'] ) )['status'] );
				for ( $i = 0; $i < 19; $i++ ) {
					WPBun_AI_Builder_Mcp_Connections::add( array( 'id' => 'x' . $i, 'name' => 'App', 'user' => 1, 'scopes' => array( 'read' ) ) );
				}
				$full = WPBun_AI_Builder_Mcp_Oauth_Token::token( mcp_code( mcp_app( array( 'http://127.0.0.1:7777/callback' ), '198.51.100.77' ) ), '203.0.113.5' );
				same( 400, $full['status'] );
				truthy( false !== strpos( $full['body']['error_description'], 'Disconnect one' ), 'the answer does not say what to do' );
			}
		);
	}
);

group(
	'connect claude: the approve screen',
	static function (): void {
		check(
			'it approves nothing for someone who is no administrator, for an unknown app, or for an address the app did not register',
			static function (): void {
				mcp_switch();
				$client = mcp_app();
				same( '', WPBun_AI_Builder_Mcp_Oauth_Authorize::fault( mcp_asked( $client ) ) );
				truthy( '' !== WPBun_AI_Builder_Mcp_Oauth_Authorize::fault( mcp_asked( 'wpbm_c_' . bin2hex( random_bytes( 12 ) ) ) ), 'an unknown app goes on' );
				truthy( '' !== WPBun_AI_Builder_Mcp_Oauth_Authorize::fault( mcp_asked( $client, array( 'redirect_uri' => 'https://evil.example/cb' ) ) ), 'an address that was not registered goes on' );
				$GLOBALS['fake_wp']['caps'] = array( 'read', 'edit_pages' );
				truthy( false !== strpos( WPBun_AI_Builder_Mcp_Oauth_Authorize::fault( mcp_asked( $client ) ), 'administrator' ), 'an editor may approve' );
			}
		);
		check(
			'a decision posted without the screen\'s nonce approves nothing: no code is made and the owner is not sent anywhere (CSRF)',
			static function (): void {
				mcp_switch();
				$client                    = mcp_app();
				$_SERVER['REQUEST_METHOD'] = 'POST';
				$_POST                     = mcp_asked( $client ) + array( 'decision' => 'approve', 'scopes' => array( 'read', 'edit', 'build', 'publish' ) );
				WPBun_AI_Builder_Mcp_Oauth_Authorize::load();
				$codes = static function (): int {
					$count = 0;
					foreach ( array_keys( $GLOBALS['fake_mcp']['transient'] ) as $name ) {
						$count += 0 === strpos( $name, WPBun_AI_Builder_Mcp_Oauth_Token::CODE ) ? 1 : 0;
					}

					return $count;
				};
				same( '', $GLOBALS['fake_mcp']['redirect'] );
				same( 0, $codes() );
				$_POST['_wpnonce'] = 'nonce-of-another-screen';
				WPBun_AI_Builder_Mcp_Oauth_Authorize::load();
				$_POST['_wpnonce'] = wp_create_nonce( WPBun_AI_Builder_Mcp_Oauth_Authorize::NONCE . '|' . mcp_app( array( 'https://b.example/cb' ), '198.51.100.3' ) );
				WPBun_AI_Builder_Mcp_Oauth_Authorize::load();
				same( '', $GLOBALS['fake_mcp']['redirect'], 'the nonce of another app was taken' );
				same( 0, $codes() );
				// The same nonce is what the screen itself carries: the test would see a code if the check were skipped.
				same( wp_create_nonce( WPBun_AI_Builder_Mcp_Oauth_Authorize::NONCE . '|' . $client ), WPBun_AI_Builder_Mcp_Oauth_Authorize::view( mcp_asked( $client ) )['nonce'] );
			}
		);
		check(
			'the address the owner is sent back to carries the code or the error, the state and the issuer, after the app\'s own query',
			static function (): void {
				mcp_switch();
				$asked = mcp_asked( mcp_app( array( 'https://app.example/cb?tenant=1' ) ), array( 'redirect_uri' => 'https://app.example/cb?tenant=1', 'state' => 'a b&c' ) );
				$back  = WPBun_AI_Builder_Mcp_Oauth_Authorize::back( $asked, array( 'code' => 'wpbm_o_x' ) );
				same( 'https://app.example/cb?tenant=1&code=wpbm_o_x&state=a%20b%26c&iss=' . rawurlencode( WPBun_AI_Builder_Mcp::issuer() ), $back );
				truthy( false !== strpos( WPBun_AI_Builder_Mcp_Oauth_Authorize::back( $asked, array( 'error' => 'access_denied' ) ), 'error=access_denied' ), 'the error is not carried' );
			}
		);
		check(
			'the screen shows the app\'s name as text, where it sends the owner, and whether that is this computer',
			static function (): void {
				mcp_switch();
				$reply = WPBun_AI_Builder_Mcp_Oauth_Clients::register( array( 'client_name' => 'Claude <img src=x onerror=alert(1)>', 'redirect_uris' => array( 'https://claude.ai/api/mcp/auth_callback' ) ), '198.51.100.9' );
				$view  = WPBun_AI_Builder_Mcp_Oauth_Authorize::view( mcp_asked( $reply['body']['client_id'], array( 'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback' ) ) );
				same( array( 'claude.ai', false ), array( $view['host'], $view['local'] ) );
				$html = WPBun_AI_Builder_Mcp_Card::view( 'approve', $view );
				truthy( false === strpos( $html, '<img' ) && false === strpos( $html, 'onerror=alert(1)>' ), 'the app\'s name reached the page as markup' );
				truthy( false !== strpos( $html, 'claude.ai' ) && false !== strpos( $html, $view['nonce'] ), 'the screen lacks the address or the nonce' );
			}
		);
	}
);
