// ---------------------------------------------------------------------- ui/ajax: a request to admin-ajax

var uiAjax = ( function () {
	/** What admin-ajax answered, as { ok, status, data }: data.message is a sentence in every failure. */
	function ajaxAnswer( status, text, strings ) {
		var json = null;
		try {
			json = JSON.parse( text );
		} catch ( e ) {
			json = null;
		}
		if ( ! json || typeof json !== 'object' || typeof json.success !== 'boolean' ) {
			return { ok: false, status: status, data: { message: strings.badAnswer, code: 'bad_answer' } };
		}
		var answer = json.data && typeof json.data === 'object' ? json.data : {};
		if ( ! json.success && ! answer.message ) {
			answer.message = strings.badAnswer;
		}
		return { ok: json.success, status: status, data: answer };
	}

	/** The form of one request: a FormData as it is, or an object, a list as `key[]` fields when `lists` says so. */
	function ajaxBody( data, lists ) {
		var body = data instanceof FormData ? data : new FormData();
		if ( data && ! ( data instanceof FormData ) ) {
			Object.keys( data ).forEach( function ( key ) {
				if ( lists && Array.isArray( data[ key ] ) ) {
					data[ key ].forEach( function ( one ) {
						body.append( key + '[]', one );
					} );
				} else {
					body.append( key, data[ key ] );
				}
			} );
		}
		return body;
	}

	/**
	 * One request to admin-ajax. Always resolves: { ok, status, data }. `data.message` is a sentence for the
	 * customer in every failure, also when the site could not be reached or answered something that is not JSON.
	 *
	 * @param {{url: string, action: string, nonce: string, data: ?(Object|FormData), lists: boolean, strings: {badAnswer: string, offline: string}}} request
	 */
	function ajax( request ) {
		var body = ajaxBody( request.data, request.lists );
		body.set( 'action', request.action );
		body.set( 'nonce', request.nonce );
		return fetch( request.url, { method: 'POST', credentials: 'same-origin', body: body } ).then(
			function ( response ) {
				return response.text().then( function ( text ) {
					return ajaxAnswer( response.status, text, request.strings );
				} );
			},
			function () {
				return { ok: false, status: 0, data: { message: request.strings.offline, code: 'offline' } };
			}
		);
	}

	return { ajax: ajax };
} )();

