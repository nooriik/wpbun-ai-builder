	/** "2:41 pm". */
	function clock( time ) {
		try {
			return new Date( time ).toLocaleTimeString( [], { hour: 'numeric', minute: '2-digit' } ).replace( /\s?(AM|PM)$/i, function ( all, half ) {
				return ' ' + half.toLowerCase();
			} );
		} catch ( e ) {
			return '';
		}
	}

	/** "2:41 pm" for today, "18 Nov, 2:41 pm" for another day. */
	function dayAndClock( time ) {
		var date = new Date( time );
		if ( date.toDateString() === new Date().toDateString() ) {
			return sprintf( /* translators: %s: time of day. */ __( 'Today, %s', D ), clock( time ) );
		}
		try {
			return date.toLocaleDateString( [], { day: 'numeric', month: 'short' } ) + ', ' + clock( time );
		} catch ( e ) {
			return clock( time );
		}
	}

	function ago( time ) {
		var seconds = Math.max( 0, Math.round( ( Date.now() - time ) / 1000 ) );
		if ( seconds < 45 ) {
			return __( 'just now', D );
		}
		var minutes = Math.round( seconds / 60 );
		if ( minutes < 60 ) {
			return sprintf( /* translators: %d: minutes. */ __( '%d min ago', D ), minutes );
		}
		return sprintf( /* translators: %d: hours. */ __( '%d h ago', D ), Math.round( minutes / 60 ) );
	}

	function storeKey() {
		return 'wpbun-edit-ai:' + config.home + ':' + ( state ? state.post : 0 );
	}

	function remember() {
		try {
			window.sessionStorage.setItem( storeKey(), JSON.stringify( messages.slice( -40 ) ) );
		} catch ( e ) {
			// Private windows may refuse: the chat then starts empty after a reload, nothing else is lost.
		}
	}

	function recall() {
		try {
			var kept = JSON.parse( window.sessionStorage.getItem( storeKey() ) || '[]' );
			return Array.isArray( kept ) ? kept : [];
		} catch ( e ) {
			return [];
		}
	}

	/** Turns the site still has in its undo list, by id. */
	function knownTurns() {
		var known = {};
		( state && state.turns ? state.turns : [] ).forEach( function ( turn ) {
			known[ turn.id ] = turn;
		} );
		return known;
	}

	/** The newest turn of this conversation that can still be taken back. */
	function newestTurn() {
		var i;
		for ( i = messages.length - 1; i >= 0; i-- ) {
			if ( messages[ i ].turn && ! messages[ i ].undone ) {
				return messages[ i ].turn;
			}
		}
		return null;
	}

	function isPost( page ) {
		// A page always has a path; a post is listed without one.
		return page.path === '';
	}

	/** The address of the open page as a visitor will type it: "/about/". A draft has none yet, so its future one. */
	function pathOf() {
		var found = ( state.pages || [] ).filter( function ( page ) {
			return page.id === state.post;
		} )[ 0 ];
		if ( state.live ) {
			try {
				return decodeURI( new URL( state.view ).pathname );
			} catch ( e ) {
				return '/';
			}
		}
		return found && found.path ? '/' + found.path + '/' : __( 'Draft, no address yet', D );
	}

	/** What went wrong, in the words the site sent; `fallback` when it sent none. */
	function errorText( error, fallback ) {
		if ( error && error.errors && error.errors[ 0 ] && error.errors[ 0 ].message ) {
			return error.errors[ 0 ].message;
		}
		if ( error && error.message && error.code !== 'fetch_error' ) {
			return error.message;
		}
		return error && error.code === 'fetch_error' ? config.errors.unreachable : fallback;
	}

