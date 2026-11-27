/*
 * The protocol checks of tools/mcp-client.mjs (`check`): what a real MCP client relies on, asked over
 * HTTP of a running site. Both protocol eras, the refusals, the shape of the tool list and of a tool's answer.
 */
export async function check( { rpc, tool, http, line, url, MODERN, LEGACY } ) {
	const get = await http( url, { method: 'GET' } );
	line( get.status === 405 && /POST/.test( get.headers.get( 'allow' ) || '' ), 'GET is answered 405 with Allow: POST (no stream, no session)', get.status );

	const none = await rpc( 'tools/list', {}, { bearer: '' } );
	line( none.status === 401 && /resource_metadata=/.test( none.headers.get( 'www-authenticate' ) || '' ), 'no token: 401 with the sign-in document', none.status );
	const bad = await rpc( 'tools/list', {}, { bearer: 'wpbm_s_' + '0'.repeat( 64 ) } );
	line( bad.status === 401, 'a token nobody made: 401', bad.status );
	const origin = await rpc( 'tools/list', {}, { headers: { Origin: 'https://evil.example' } } );
	line( origin.status === 403, 'a request from a web page of another site (Origin) is refused', origin.status );
	line( ! get.headers.get( 'access-control-allow-origin' ) && ! none.headers.get( 'access-control-allow-origin' ), 'no CORS header is sent' );

	const modern = await rpc( 'tools/list', {}, { era: 'modern' } );
	const tools = modern.json && modern.json.result ? modern.json.result.tools : [];
	line( modern.status === 200 && modern.json.result.resultType === 'complete' && modern.json.result.ttlMs === 300000 && tools.length > 0, '2026-07-28: tools/list answers with resultType, ttlMs and the tools', modern.status + ' ' + modern.text.slice( 0, 200 ) );
	const shaped = tools.every( ( t ) => /^[a-z_]{1,32}$/.test( t.name ) && t.title && t.description && t.inputSchema.type === 'object' && t.inputSchema.additionalProperties === false && t.outputSchema.type === 'object' && typeof t.annotations.readOnlyHint === 'boolean' && typeof t.annotations.destructiveHint === 'boolean' );
	line( shaped, 'every tool has a name, title, description, closed input schema, output schema and its marks (' + tools.length + ' tools)' );
	line( tools.filter( ( t ) => t.annotations.readOnlyHint ).every( ( t ) => ! t.annotations.destructiveHint ) && tools.some( ( t ) => t.annotations.destructiveHint ), 'reading tools are marked read-only, and the ones that take something away are marked destructive' );
	const noMeta = await rpc( 'tools/list', {}, { era: 'modern', noMeta: true } );
	line( noMeta.status === 400 && noMeta.json.error.code === -32602, '2026-07-28 without the protocol version in _meta: 400, -32602', noMeta.status );
	const mismatch = await rpc( 'tools/list', {}, { era: 'modern', headers: { 'Mcp-Method': 'tools/call' } } );
	line( mismatch.status === 400 && mismatch.json.error.code === -32020, 'a header that names another method than the body: 400, -32020', mismatch.status + ' ' + mismatch.text.slice( 0, 120 ) );
	const unknown = await rpc( 'nothing/here', {}, { era: 'modern' } );
	line( unknown.status === 404 && unknown.json.error.code === -32601, 'an unknown method: 404, -32601', unknown.status );
	const discover = await rpc( 'server/discover', {}, { era: 'modern' } );
	line( discover.status === 200 && discover.json.result.supportedVersions.includes( MODERN ) && discover.json.result.supportedVersions.includes( LEGACY ) && /get_design_guide/.test( discover.json.result.instructions ), 'server/discover names both protocol versions and carries the instructions' );

	const init = await rpc( 'initialize', { protocolVersion: LEGACY, capabilities: {}, clientInfo: { name: 'wpbun-test', version: '1' } }, { era: 'legacy' } );
	line( init.status === 200 && init.json.result.protocolVersion === LEGACY && !! init.json.result.capabilities.tools && ! init.headers.get( 'mcp-session-id' ), '2025-11-25: initialize answers the version and capabilities, with no session', init.status + ' ' + init.text.slice( 0, 200 ) );
	const note = await http( url, { method: 'POST', headers: { 'Content-Type': 'application/json', Authorization: 'Bearer ' + ( process.env.WPBUN_MCP_TOKEN || '' ), 'MCP-Protocol-Version': LEGACY }, body: JSON.stringify( { jsonrpc: '2.0', method: 'notifications/initialized' } ) } );
	line( note.status === 202 && note.text === '', 'a notification is answered 202 with no body', note.status + ' ' + note.text.slice( 0, 80 ) );
	const old = await rpc( 'tools/list', {}, { era: 'legacy' } );
	line( old.status === 200 && old.json.result.tools.length === tools.length && old.json.result.resultType === undefined, '2025-11-25: tools/list gives the same tools, without the newer fields' );
	const ping = await rpc( 'ping', {}, { era: 'legacy' } );
	line( ping.status === 200 && JSON.stringify( ping.json.result ) === '{}', 'ping answers {}' );

	const batch = await rpc( 'tools/list', {}, { raw: '[{"jsonrpc":"2.0","id":1,"method":"ping"}]' } );
	line( batch.status === 400 && batch.json.error.code === -32600, 'a batch is refused: 400, -32600', batch.status );
	const broken = await rpc( 'tools/list', {}, { raw: '{not json' } );
	line( broken.status === 400 && broken.json.error.code === -32700, 'a body that is not JSON: 400, -32700', broken.status );
	const large = await rpc( 'tools/list', {}, { raw: JSON.stringify( { jsonrpc: '2.0', id: 1, method: 'ping', params: { pad: 'x'.repeat( 1100000 ) } } ) } );
	line( large.status === 413, 'a body over 1 MB: 413', large.status );

	const site = await tool( 'get_site' );
	line( site.ok && typeof site.data.empty === 'boolean' && Array.isArray( site.data.pages ) && JSON.stringify( site.data ) === site.text, 'get_site answers structured content and the same JSON as text', site.text.slice( 0, 200 ) );
	line( site.ok && ! /wpbm_[a-z]_[0-9a-f]{16}|user_pass|user_email|\$P\$|\$wp\$/.test( site.text ), 'and nothing in it looks like a token, a password hash or a user\'s email' );
	const none2 = await tool( 'no_such_tool' );
	line( none2.status === 400 && ! none2.ok, 'an unknown tool: 400', none2.status );
	const extra = await tool( 'get_page', { page: 'home', surprise: 1 } );
	line( extra.status === 200 && ! extra.ok && /surprise/.test( extra.text ), 'an argument the tool does not have comes back as a tool error that names it', extra.text );
	const missing = await tool( 'get_page', {} );
	line( missing.status === 200 && ! missing.ok && /page is missing/.test( missing.text ), 'a missing argument comes back as a tool error that names it', missing.text );
	const guide = await tool( 'get_design_guide', { part: 'writing' } );
	line( guide.ok ? guide.data.rules.some( ( rule ) => /Never invent/.test( rule ) ) : /no design yet/.test( guide.text ), 'get_design_guide gives the writing rules (or says a site without a design must be started first)', guide.text.slice( 0, 160 ) );
	const prompts = await rpc( 'prompts/list' );
	const built = await rpc( 'prompts/get', { name: 'build_site', arguments: { business: 'a bakery' } } );
	line( prompts.json.result.prompts.length === 5 && /a bakery/.test( built.json.result.messages[ 0 ].content.text ), 'five prompts are listed and build_site fills in the business' );
	const resources = await rpc( 'resources/list' );
	const read = await rpc( 'resources/read', { uri: 'wpbun://site' } );
	line( resources.json.result.resources.length >= 3 && read.status === 200 && /"pages"/.test( read.json.result.contents[ 0 ].text ), 'resources are listed and wpbun://site reads the site' );
}
