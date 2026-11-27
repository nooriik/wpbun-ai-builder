	// ------------------------------------------------------------------ requests

	/**
	 * One request to admin-ajax. Always resolves: { ok, status, data }. `data.message` is a sentence for the
	 * customer in every failure, also when the site could not be reached or answered something that is not JSON.
	 */
	function post( action, data ) {
		return uiAjax.ajax( {
			url: cfg.ajaxUrl,
			action: action,
			nonce: cfg.nonce,
			data: data,
			lists: false,
			strings: { badAnswer: S.badAnswer, offline: S.offline },
		} );
	}
