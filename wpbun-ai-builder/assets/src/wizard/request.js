	// ------------------------------------------------------------------ requests

	/**
	 * One request to admin-ajax. Always resolves { ok, status, data }; data.message is a sentence for the customer
	 * in every failure. `build` true: one of the builder's own actions, with the builder's nonce.
	 */
	function post( action, data, build ) {
		return uiAjax.ajax( {
			url: cfg.ajaxUrl,
			action: action,
			nonce: build ? cfg.buildNonce : cfg.nonce,
			data: data,
			lists: true,
			strings: { badAnswer: S.badAnswer, offline: S.offline },
		} );
	}

