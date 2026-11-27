/*
 * The handshakes of the clients the card names, replayed against a running site by tools/mcp-client.mjs:
 *
 *   WPBUN_MCP_TOKEN=<site token> node tools/mcp-client.mjs check --profile=claude|chatgpt|grok --url=...
 *
 * Each profile does what that client does, as far as its documentation says (docs/wordpress-builder/mcp-clients.md):
 *   claude   claude.ai, Claude Desktop and Claude Code: the sign-in documents it looks for, registration with
 *            Claude's callback, 2026-07-28 (server/discover) and the 2025-06-18 handshake, GET answered 405
 *   chatgpt  ChatGPT developer mode: S256 and iss in the metadata, registration with ChatGPT's callback, a browser's
 *            preflight from chatgpt.com, the 2025-06-18 handshake with that Origin, every tool annotated
 *   grok     the xAI API's remote MCP tool: the token in the authorization field, bare and with Bearer, 2025-03-26,
 *            later calls without a version header
 * A registration leaves an app waiting for approval; the site forgets it after a day.
 */

const META = 'io.modelcontextprotocol/';

/** One JSON-RPC request as a client of the handshake era sends it. */
function legacy( c, method, params, version, extra = {} ) {
	const headers = { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', ...extra };
	if ( version && method !== 'initialize' ) {
		headers[ 'MCP-Protocol-Version' ] = version;
	}
	if ( ! ( 'Authorization' in headers ) && c.token ) {
		headers.Authorization = 'Bearer ' + c.token;
	}
	if ( ! headers.Authorization ) {
		// No token: what a client sends before it signed in.
		delete headers.Authorization;
	}
	const body = { jsonrpc: '2.0', method, params };
	if ( ! method.startsWith( 'notifications/' ) ) {
		body.id = 'p' + Math.random().toString( 36 ).slice( 2, 8 );
	}
	return c.http( c.url, { method: 'POST', headers, body: JSON.stringify( body ) } );
}

/** initialize, initialized, tools/list, get_site. */
async function handshake( c, version, extra = {}, laterVersion = version ) {
	const init = await legacy( c, 'initialize', { protocolVersion: version, capabilities: {}, clientInfo: { name: 'profile', version: '1' } }, version, extra );
	c.line( init.status === 200 && init.json && init.json.result && init.json.result.protocolVersion === version, 'initialize ' + version + ' is answered with ' + version, init.status + ' ' + init.text.slice( 0, 300 ) );
	const note = await legacy( c, 'notifications/initialized', {}, laterVersion, extra );
	c.line( note.status === 202, 'notifications/initialized: 202', note.status );
	const list = await legacy( c, 'tools/list', {}, laterVersion, extra );
	const tools = list.json && list.json.result ? list.json.result.tools : [];
	c.line( tools.length > 0, 'tools/list: ' + tools.length + ' tools', list.status + ' ' + list.text.slice( 0, 300 ) );
	const call = await legacy( c, 'tools/call', { name: 'get_site', arguments: {} }, laterVersion, extra );
	const result = call.json && call.json.result;
	c.line( !! result && result.isError === false && !! result.structuredContent && ! Array.isArray( result.structuredContent ), 'get_site answers structuredContent as an object', call.status + ' ' + call.text.slice( 0, 300 ) );
	return { list, tools };
}

/** The sign-in documents and a registration with the client's callback. */
async function signIn( c, callback ) {
	const first = await legacy( c, 'initialize', { protocolVersion: '2025-06-18', capabilities: {} }, '', { Authorization: '' } );
	const hint = /resource_metadata="([^"]+)"/.exec( first.headers.get( 'www-authenticate' ) || '' );
	c.line( first.status === 401 && !! hint, 'without a token: 401 with resource_metadata', first.status );
	const at = new URL( c.url );
	const prm = await c.http( at.origin + '/.well-known/oauth-protected-resource' + at.pathname );
	const viaHint = hint ? await c.http( hint[ 1 ] ) : { status: 0, json: null };
	const resource = prm.status === 200 ? prm.json : viaHint.json;
	c.line( !! resource && resource.resource === c.url, 'the protected-resource document names this address (root: ' + prm.status + ', hint: ' + viaHint.status + ')' );
	const issuer = resource ? resource.authorization_servers[ 0 ] : '';
	const tries = [ at.origin + '/.well-known/oauth-authorization-server' + new URL( issuer ).pathname, at.origin + '/.well-known/oauth-authorization-server', at.origin + '/.well-known/openid-configuration', issuer + '/.well-known/openid-configuration' ];
	let server = null;
	for ( const address of tries ) {
		const answer = await c.http( address );
		c.line( answer.status === 200 && answer.json && answer.json.issuer === issuer, 'server document at ' + address.replace( at.origin, '' ), answer.status );
		server = server || ( answer.status === 200 ? answer.json : null );
	}
	c.line( !! server && server.code_challenge_methods_supported.includes( 'S256' ) && server.token_endpoint_auth_methods_supported.includes( 'none' ) && server.authorization_response_iss_parameter_supported === true, 'S256, none and iss are advertised' );
	const app = await c.http( server.registration_endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { client_name: 'Profile test', redirect_uris: [ callback ], token_endpoint_auth_method: 'none', grant_types: [ 'authorization_code', 'refresh_token' ], response_types: [ 'code' ], application_type: 'web' } ) } );
	c.line( app.status === 201 && app.json && !! app.json.client_id && app.json.token_endpoint_auth_method === 'none', 'registration with ' + callback, app.status + ' ' + app.text.slice( 0, 200 ) );
	return server;
}

async function claude( c ) {
	await signIn( c, 'https://claude.ai/api/mcp/auth_callback' );
	const modern = { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', Authorization: 'Bearer ' + c.token, 'MCP-Protocol-Version': '2026-07-28', 'Mcp-Method': 'server/discover' };
	const body = { jsonrpc: '2.0', id: 1, method: 'server/discover', params: { _meta: { [ META + 'protocolVersion' ]: '2026-07-28', [ META + 'clientCapabilities' ]: {} } } };
	const disc = await c.http( c.url, { method: 'POST', headers: modern, body: JSON.stringify( body ) } );
	c.line( disc.status === 200 && disc.json.result.supportedVersions.includes( '2026-07-28' ), '2026-07-28: server/discover', disc.status );
	const get = await c.http( c.url, { headers: { Authorization: 'Bearer ' + c.token, Accept: 'text/event-stream' } } );
	c.line( get.status === 405, 'GET (an event stream) is answered 405', get.status );
	await handshake( c, '2025-06-18' );
}

async function chatgpt( c ) {
	await signIn( c, 'https://chatgpt.com/connector_platform_oauth_redirect' );
	const pre = await c.http( c.url, { method: 'OPTIONS', headers: { Origin: 'https://chatgpt.com', 'Access-Control-Request-Method': 'POST', 'Access-Control-Request-Headers': 'authorization, content-type, mcp-protocol-version' } } );
	c.line( pre.status === 204 && pre.headers.get( 'access-control-allow-origin' ) === 'https://chatgpt.com' && /MCP-Protocol-Version/i.test( pre.headers.get( 'access-control-allow-headers' ) || '' ), 'a preflight from chatgpt.com is allowed', pre.status );
	const { list, tools } = await handshake( c, '2025-06-18', { Origin: 'https://chatgpt.com' } );
	c.line( list.headers.get( 'access-control-allow-origin' ) === 'https://chatgpt.com', 'the answer may be read from chatgpt.com' );
	const bare = tools.filter( ( t ) => ! t.annotations || [ 'readOnlyHint', 'destructiveHint', 'openWorldHint' ].some( ( h ) => typeof t.annotations[ h ] !== 'boolean' ) );
	c.line( bare.length === 0, 'every tool has readOnlyHint, destructiveHint and openWorldHint', bare.map( ( t ) => t.name ).join( ', ' ) );
	const evil = await c.http( c.url, { method: 'OPTIONS', headers: { Origin: 'https://evil.example', 'Access-Control-Request-Method': 'POST' } } );
	c.line( evil.status === 403 && ! evil.headers.get( 'access-control-allow-origin' ), 'a preflight from another origin is refused', evil.status );
}

async function grok( c ) {
	await handshake( c, '2025-03-26', { Authorization: 'Bearer ' + c.token }, '' );
	await handshake( c, '2025-03-26', { Authorization: c.token }, '' );
}

export async function profile( name, c ) {
	const run = { claude, chatgpt, grok }[ name ];
	if ( ! run ) {
		c.line( false, 'unknown profile ' + name + ' (claude, chatgpt, grok)' );
		return;
	}
	await run( c );
}
