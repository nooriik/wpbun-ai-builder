// ---------------------------------------------------------------------- ui/rest: a request to a REST route

var uiRest = ( function () {
	/**
	 * One request to a REST route of the site, with its nonce. Resolves { ok, status, data, parsed }: `data` is the
	 * JSON that was answered, or null when the answer was not JSON (`parsed` false). Rejects when the site could not
	 * be reached. What a failure means to the customer is the screen's to say.
	 *
	 * @param {{url: string, method: string, nonce: string, body: *, accept: boolean, typed: boolean}} request
	 *        `body` undefined: no body. `accept`: ask for JSON with an Accept header. `typed`: send Content-Type
	 *        also without a body.
	 */
	function rest( request ) {
		var init = { method: request.method, credentials: 'same-origin', headers: { 'X-WP-Nonce': request.nonce } };
		if ( request.accept ) {
			init.headers.Accept = 'application/json';
		}
		if ( request.typed || request.body !== undefined ) {
			init.headers[ 'Content-Type' ] = 'application/json';
		}
		if ( request.body !== undefined ) {
			init.body = JSON.stringify( request.body );
		}
		return window.fetch( request.url, init ).then( function ( answer ) {
			return answer.json().then( function ( data ) {
				return { ok: answer.ok, status: answer.status, data: data, parsed: true };
			}, function () {
				return { ok: answer.ok, status: answer.status, data: null, parsed: false };
			} );
		} );
	}

	return { rest: rest };
} )();

