#!/usr/bin/env node
/*
 * A small MCP client for the plugin's "Connect Claude" server, for tests and for trying a site by hand. Plain Node
 * (18 or newer), nothing to install.
 *
 *   WPBUN_MCP_TOKEN=<site token> node tools/mcp-client.mjs tools --url=<address for Claude>
 *   WPBUN_MCP_TOKEN=... node tools/mcp-client.mjs call get_site --url=...
 *   WPBUN_MCP_TOKEN=... node tools/mcp-client.mjs call create_page @page.json --url=...
 *   WPBUN_MCP_TOKEN=... node tools/mcp-client.mjs run plan.json --url=...      (a list of calls)
 *   WPBUN_MCP_TOKEN=... node tools/mcp-client.mjs check --url=...              (the protocol checks)
 *   WPBUN_MCP_TOKEN=... node tools/mcp-client.mjs check --profile=claude|chatgpt|grok --url=...
 *                                                       (one client's handshake, tools/mcp-client-profiles.mjs)
 *   node tools/mcp-client.mjs discover --url=...                               (no token: what a client finds)
 *   node tools/mcp-client.mjs oauth --url=... --cookie-jar=<curl cookie file>  (sign-in by script, local test sites)
 *
 * --cookie=name=value sends a cookie with every request. --era=legacy speaks the 2025-11-25 protocol (initialize first); the default is 2026-07-28. The token is read
 * from the environment so it is in no command line and no log. `run` takes a JSON file: a list of
 * {"tool": "...", "arguments": {...}, "expect": "ok" | "error", "says": "words the answer holds", "never": "words it
 * does not hold"}; "@last.version" in an argument is replaced by the
 * version the call before answered. It prints one line per call and ends with 1 when a call did not go as expected.
 */
import { readFileSync } from 'node:fs';
import { createHash, randomBytes } from 'node:crypto';

const MODERN = '2026-07-28';
const LEGACY = '2025-11-25';
const META = 'io.modelcontextprotocol/protocolVersion';
const args = process.argv.slice( 2 );
const flags = Object.fromEntries( args.filter( ( a ) => a.startsWith( '--' ) ).map( ( a ) => {
	const at = a.indexOf( '=' );
	return at < 0 ? [ a.slice( 2 ), 'true' ] : [ a.slice( 2, at ), a.slice( at + 1 ) ];
} ) );
const words = args.filter( ( a ) => ! a.startsWith( '--' ) );
const url = ( flags.url || '' ).replace( /\/$/, '' );
const legacy = flags.era === 'legacy';
let token = process.env.WPBUN_MCP_TOKEN || '';
let failed = 0;
let counter = 0;

function line( ok, text, detail ) {
	console.log( ( ok ? 'ok      ' : 'NOT OK  ' ) + text );
	if ( ! ok ) {
		failed++;
		if ( detail ) {
			console.log( '        ' + String( detail ).slice( 0, 600 ) );
		}
	}
}

/** One HTTP request; resolves { status, headers, text, json }. */
async function http( address, init = {} ) {
	// --cookie: a cookie for every request (WordPress Playground redirects a request without its own one).
	const headers = { ...( flags.cookie && ! ( init.headers && init.headers.Cookie ) ? { Cookie: flags.cookie } : {} ), ...( init.headers || {} ) };
	const answer = await fetch( address, { redirect: 'manual', ...init, headers } );
	const text = await answer.text();
	let json = null;
	try {
		json = JSON.parse( text );
	} catch ( e ) {
		json = null;
	}
	return { status: answer.status, headers: answer.headers, text, json };
}

/** One JSON-RPC request to the MCP address. `how`: { era, bearer, headers, raw, noMeta }. */
async function rpc( method, params = {}, how = {} ) {
	const old = how.era ? how.era === 'legacy' : legacy;
	const headers = { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream' };
	const bearer = how.bearer === undefined ? token : how.bearer;
	if ( bearer ) {
		headers.Authorization = 'Bearer ' + bearer;
	}
	const body = { jsonrpc: '2.0', id: ++counter, method, params: { ...params } };
	if ( old ) {
		headers[ 'MCP-Protocol-Version' ] = LEGACY;
	} else {
		headers[ 'MCP-Protocol-Version' ] = MODERN;
		headers[ 'Mcp-Method' ] = method;
		if ( params.name || params.uri ) {
			headers[ 'Mcp-Name' ] = params.name || params.uri;
		}
		if ( ! how.noMeta ) {
			body.params._meta = { [ META ]: MODERN, 'io.modelcontextprotocol/clientCapabilities': {} };
		}
	}
	return http( url, { method: 'POST', headers: { ...headers, ...( how.headers || {} ) }, body: how.raw === undefined ? JSON.stringify( body ) : how.raw } );
}

/** Call a tool; resolves { ok, data, text, status, ms }. */
async function tool( name, input = {}, how = {} ) {
	const start = Date.now();
	const answer = await rpc( 'tools/call', { name, arguments: input }, how );
	const result = answer.json && answer.json.result;
	return {
		status: answer.status,
		ok: !! result && result.isError === false,
		data: result && result.structuredContent ? result.structuredContent : null,
		text: result && result.content && result.content[ 0 ] ? result.content[ 0 ].text : ( answer.json && answer.json.error ? answer.json.error.message : answer.text ),
		ms: Date.now() - start,
	};
}

function jsonArgument( word ) {
	if ( ! word ) {
		return {};
	}
	return JSON.parse( word.startsWith( '@' ) ? readFileSync( word.slice( 1 ), 'utf8' ) : word );
}

async function runPlan( file ) {
	const plan = JSON.parse( readFileSync( file, 'utf8' ) );
	let last = {};
	let total = 0;
	for ( const step of plan ) {
		const input = JSON.parse( JSON.stringify( step.arguments || {} ).replace( /@last\.version/g, String( last.version || '' ) ) );
		const answer = await tool( step.tool, input );
		const want = step.expect || 'ok';
		total += answer.ms;
		// "says": words the answer must hold; "never": words it must not.
		const told = ( ! step.says || answer.text.includes( step.says ) ) && ( ! step.never || ! answer.text.includes( step.never ) );
		line( ( want === 'ok' ) === answer.ok && told, step.tool + ' ' + ( step.note || input.path || input.page || '' ) + ' (' + answer.ms + ' ms)' + ( want === 'error' ? ' is refused' : '' ), answer.text.slice( 0, 700 ) );
		if ( answer.ok && answer.data && answer.data.version ) {
			last = answer.data;
		}
		if ( want === 'error' && ! answer.ok && flags.verbose ) {
			console.log( '        ' + answer.text );
		}
	}
	console.log( 'note    ' + plan.length + ' calls, ' + total + ' ms' );
}

/** What a client that knows only the address finds: the 401, the two documents. */
async function discover() {
	const first = await rpc( 'tools/list', {}, { bearer: '' } );
	const challenge = first.headers.get( 'www-authenticate' ) || '';
	const found = /resource_metadata="([^"]+)"/.exec( challenge );
	line( first.status === 401 && !! found, 'without a token the server answers 401 and names its sign-in document', first.status + ' ' + challenge );
	const origin = new URL( url ).origin;
	const path = new URL( url ).pathname;
	const resource = await http( origin + '/.well-known/oauth-protected-resource' + path );
	line( resource.status === 200 && resource.json && resource.json.resource === url, 'the document at /.well-known/oauth-protected-resource names this address', resource.status + ' ' + resource.text.slice( 0, 200 ) );
	const rest = found ? await http( found[ 1 ] ) : { status: 0, json: null, text: '' };
	line( rest.status === 200 && rest.json && rest.json.resource === url, 'the document the 401 names is the same', rest.status );
	const issuer = resource.json && resource.json.authorization_servers ? resource.json.authorization_servers[ 0 ] : '';
	const server = await http( origin + '/.well-known/oauth-authorization-server' + ( issuer ? new URL( issuer ).pathname : '' ) );
	const good = server.json && server.json.issuer === issuer && server.json.code_challenge_methods_supported.includes( 'S256' ) && !! server.json.registration_endpoint;
	line( server.status === 200 && good, 'the server document names the issuer, registration and PKCE S256', server.status + ' ' + server.text.slice( 0, 200 ) );
	return server.json;
}

function cookies( file ) {
	return readFileSync( file, 'utf8' ).split( '\n' ).filter( ( row ) => row && ( ! row.startsWith( '#' ) || row.startsWith( '#HttpOnly_' ) ) ).map( ( row ) => row.split( '\t' ) ).filter( ( cells ) => cells.length >= 7 ).map( ( cells ) => cells[ 5 ] + '=' + cells[ 6 ] ).join( '; ' );
}

function form( fields ) {
	return { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams( fields ).toString() };
}

/** The whole sign-in by script: register, approve as the signed-in administrator, tokens, refresh, reuse. */
async function oauth() {
	const server = await discover();
	const cookie = cookies( flags[ 'cookie-jar' ] );
	const redirect = 'http://127.0.0.1:53682/callback';
	const client = await http( server.registration_endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { client_name: 'WPBun test client', redirect_uris: [ 'http://127.0.0.1:1/callback' ] } ) } );
	line( client.status === 201 && !! client.json.client_id, 'an app registers itself', client.status + ' ' + client.text.slice( 0, 200 ) );
	const verifier = randomBytes( 32 ).toString( 'base64url' );
	const ask = { response_type: 'code', client_id: client.json.client_id, redirect_uri: redirect, state: 'st-' + randomBytes( 6 ).toString( 'hex' ), scope: 'read edit build', code_challenge: createHash( 'sha256' ).update( verifier ).digest( 'base64url' ), code_challenge_method: 'S256', resource: url };
	const screenAddress = server.authorization_endpoint + '&' + new URLSearchParams( ask ).toString();
	const anonymous = await http( screenAddress );
	line( anonymous.status === 302 && /wp-login\.php/.test( anonymous.headers.get( 'location' ) || '' ), 'without a WordPress sign-in the approve screen sends to the login page', anonymous.status );
	const screen = await http( screenAddress, { headers: { Cookie: cookie } } );
	const nonce = /name="_wpnonce" value="([a-f0-9]+)"/.exec( screen.text );
	line( screen.status === 200 && !! nonce && screen.text.includes( 'WPBun test client' ) && /frame-ancestors 'none'/.test( screen.headers.get( 'content-security-policy' ) || '' ), 'the approve screen names the app, has a nonce and forbids framing (the port of a loopback address may differ)', screen.status + ' ' + screen.text.slice( 0, 300 ) );
	const post = ( extra ) => http( server.authorization_endpoint, { ...form( { ...ask, ...extra } ), headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookie } } );
	const forged = await post( { decision: 'approve', _wpnonce: 'abcdef1234', 'scopes[]': 'edit' } );
	line( forged.status === 200 && ! /code=/.test( forged.headers.get( 'location' ) || '' ), 'approving without the screen\'s nonce approves nothing (CSRF)', forged.status + ' ' + ( forged.headers.get( 'location' ) || '' ) );
	const body = new URLSearchParams( { ...ask, decision: 'approve', _wpnonce: nonce ? nonce[ 1 ] : '' } );
	[ 'edit', 'build' ].concat( flags.publish ? [ 'publish' ] : [] ).forEach( ( scope ) => body.append( 'scopes[]', scope ) );
	const approved = await http( server.authorization_endpoint, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookie }, body: body.toString() } );
	const back = new URL( approved.headers.get( 'location' ) || 'http://none/' );
	const code = back.searchParams.get( 'code' ) || '';
	line( approved.status === 302 && back.origin + back.pathname === redirect && back.searchParams.get( 'state' ) === ask.state && back.searchParams.get( 'iss' ) === server.issuer && !! code, 'approving sends back to the app with a code, the state and the issuer', approved.status + ' ' + back.origin + back.pathname );
	const exchange = { grant_type: 'authorization_code', code, client_id: ask.client_id, redirect_uri: redirect, resource: url };
	const wrong = await http( server.token_endpoint, form( { ...exchange, code_verifier: randomBytes( 32 ).toString( 'base64url' ) } ) );
	line( wrong.status === 400 && wrong.json.error === 'invalid_grant', 'a wrong PKCE secret gets no token', wrong.status );
	const spent = await http( server.token_endpoint, form( { ...exchange, code_verifier: verifier } ) );
	line( spent.status === 400, 'and the code is spent by that try', spent.status );
	// A second approval for the real exchange.
	const again = await http( server.authorization_endpoint, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookie }, body: body.toString() } );
	const tokens = await http( server.token_endpoint, form( { ...exchange, code: new URL( again.headers.get( 'location' ) || 'http://none/' ).searchParams.get( 'code' ) || '', code_verifier: verifier } ) );
	line( tokens.status === 200 && tokens.json.token_type === 'Bearer' && tokens.json.expires_in === 3600 && !! tokens.json.refresh_token, 'the code and the right secret give an access token for an hour and a refresh token', tokens.status + ' ' + ( tokens.json ? tokens.json.error_description : '' ) );
	token = tokens.json.access_token;
	const site = await tool( 'get_site' );
	line( site.ok && site.data.connection.name === 'WPBun test client' && site.data.connection.may_publish === !! flags.publish, 'the access token works, as the app that was approved' + ( flags.publish ? ', with publishing' : ', without publishing' ), site.text );
	const fresh = await http( server.token_endpoint, form( { grant_type: 'refresh_token', refresh_token: tokens.json.refresh_token, client_id: ask.client_id } ) );
	const old = await tool( 'get_site' );
	line( fresh.status === 200 && fresh.json.refresh_token !== tokens.json.refresh_token && ! old.ok && old.status === 401, 'a refresh gives a new pair and ends the access token before', fresh.status + ' ' + old.status );
	token = fresh.json.access_token;
	line( ( await tool( 'get_site' ) ).ok, 'the new access token works' );
	if ( flags.keep ) {
		return;
	}
	const reuse = await http( server.token_endpoint, form( { grant_type: 'refresh_token', refresh_token: tokens.json.refresh_token, client_id: ask.client_id } ) );
	const after = await tool( 'get_site' );
	line( reuse.status === 400 && after.status === 401, 'a used refresh token shown again ends the whole connection', reuse.status + ' ' + after.status );
}

async function main() {
	if ( ! url || ! words[ 0 ] ) {
		console.log( 'Usage: node tools/mcp-client.mjs discover|tools|call <tool> [json|@file]|run <plan.json>|check [--profile=claude|chatgpt|grok]|oauth --url=<address for Claude> [--era=legacy]' );
		process.exit( 2 );
	}
	if ( words[ 0 ] === 'discover' ) {
		await discover();
	} else if ( words[ 0 ] === 'oauth' ) {
		await oauth();
	} else if ( words[ 0 ] === 'tools' ) {
		const answer = await rpc( 'tools/list' );
		( answer.json && answer.json.result ? answer.json.result.tools : [] ).forEach( ( t ) => console.log( t.name.padEnd( 18 ) + ( t.annotations.readOnlyHint ? 'reads   ' : t.annotations.destructiveHint ? 'DESTROYS' : 'writes  ' ) + '  ' + t.title ) );
		if ( ! answer.json || ! answer.json.result ) {
			line( false, 'tools/list', answer.status + ' ' + answer.text );
		}
	} else if ( words[ 0 ] === 'call' ) {
		const answer = await tool( words[ 1 ], jsonArgument( words[ 2 ] ) );
		console.log( answer.data ? JSON.stringify( answer.data, null, 2 ) : answer.text );
		failed += answer.ok ? 0 : 1;
	} else if ( words[ 0 ] === 'run' ) {
		await runPlan( words[ 1 ] );
	} else if ( words[ 0 ] === 'check' && flags.profile ) {
		const { profile } = await import( './mcp-client-profiles.mjs' );
		await profile( flags.profile, { http, line, url, token } );
	} else if ( words[ 0 ] === 'check' ) {
		const { check } = await import( './mcp-client-checks.mjs' );
		await check( { rpc, tool, http, line, url, MODERN, LEGACY } );
	}
	process.exit( failed > 0 ? 1 : 0 );
}

main().catch( ( error ) => {
	console.log( 'NOT OK  the client stopped: ' + error.message );
	process.exit( 1 );
} );
