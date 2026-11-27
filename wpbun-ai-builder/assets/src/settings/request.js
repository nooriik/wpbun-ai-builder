	// ------------------------------------------------------------------ requests

	function request( method, path, body ) {
		return uiRest.rest( { url: config.rest + path, method: method, nonce: config.nonce, body: body, accept: true, typed: false } ).then(
			function ( answer ) {
				var data = answer.data;
				if ( answer.ok && data ) {
					return data;
				}
				var problem = new Error( data && data.message ? data.message : sprintf( __( 'Your site answered with an error (HTTP %d). Reload the page, then try again.', D ), answer.status ) );
				if ( data && data.code === 'rest_cookie_invalid_nonce' ) {
					problem.message = __( 'Your session has expired. Reload the page, then try again. Nothing was changed.', D );
				}
				problem.fields = data && data.data && data.data.fields ? data.data.fields : null;
				throw problem;
			},
			function () {
				throw new Error( __( 'Your site did not answer. Check your connection, then try again. Nothing was changed.', D ) );
			}
		);
	}

	/** Run a request from a button: busy while it runs, then draw the card again with the outcome. */
	function act( from, cardId, method, path, body, done ) {
		var section = from.closest( '[data-card]' );
		var focusName = from.getAttribute( 'data-wbs' );
		from.setAttribute( 'aria-busy', 'true' );
		from.setAttribute( 'aria-disabled', 'true' );
		section.querySelectorAll( 'button' ).forEach( function ( node ) {
			node.disabled = true;
		} );
		return request( method, path, body ).then(
			function ( data ) {
				if ( data.view ) {
					view = data.view;
				}
				var flash = done ? done( data ) : { status: { tone: 'success', message: data.message || __( 'Saved.', D ) } };
				redraw( cardId, flash, focusName );
				if ( data.view ) {
					// The AI card and the model card follow each other: the payment decides the model card's line.
					if ( cardId === 'ai' ) {
						redraw( 'model', null, null, true );
					}
				}
			},
			function ( problem ) {
				redraw( cardId, { alert: { tone: 'error', message: problem.message }, fields: problem.fields, keep: section }, focusName );
			}
		);
	}

