	// ------------------------------------------------------------------ talking to the site

	var requests = 0;

	/** An answer of protocol 2 that did not go through is thrown, with the sentence of the instruction that failed. */
	function settled( answer ) {
		if ( ! answer || ! answer.ok ) {
			var failed = ( ( answer && answer.results ) || [] ).filter( function ( result ) {
				return result.error;
			} )[ 0 ];
			throw { message: failed ? failed.error.message : '', code: failed ? failed.error.code : 'failed', errors: answer && answer.errors };
		}
		return answer;
	}

	/** A request of protocol 2 from the screen itself: no AI, the plugin carries it out as one turn. */
	function run( instructions ) {
		var id = 'screen-' + Date.now().toString( 36 ) + '-' + ( ++requests ) + '-' + Math.random().toString( 36 ).slice( 2, 8 );
		return wp.apiFetch( { path: NS + '/v2/instructions', method: 'POST', data: { protocol: 2, id: id, instructions: instructions } } ).then( settled );
	}

	// What /edit/direct takes: changes made by hand, kept in History as "You". The rest goes to /v2/instructions.
	var DIRECT = { move_section: true, remove_section: true, remove_block: true, update_block_text: true, set_image: true };
	var directRoute = true;

	/** A change made by hand in a panel. */
	function change( instructions ) {
		var byHand = directRoute && instructions.every( function ( instruction ) {
			return DIRECT[ instruction.do ];
		} );
		if ( ! byHand ) {
			return run( instructions );
		}
		return wp.apiFetch( { path: NS + '/edit/direct', method: 'POST', data: { post: state.post, instructions: instructions } } ).then( settled, function ( error ) {
			// A plugin without that route yet: the same instructions, the long way round.
			if ( error && error.code === 'rest_no_route' ) {
				directRoute = false;
				return run( instructions );
			}
			throw error;
		} );
	}

	function loadOutline() {
		var jobs = [
			run( [ { do: 'read_page', post: state.post } ] ).then( function ( answer ) {
				outline = answer.results[ 0 ];
			} ).catch( function () {
				outline = null;
			} ),
		];
		if ( state.parts ) {
			[ 'header', 'footer' ].forEach( function ( part ) {
				jobs.push( run( [ { do: 'read_page', part: part } ] ).then( function ( answer ) {
					parts[ part ] = answer.results[ 0 ];
				} ).catch( function () {
					// A theme without that part: the panel then leaves the row out.
					parts[ part ] = null;
				} ) );
			} );
		}
		return Promise.all( jobs ).then( renderSide );
	}

	function loadSite() {
		return run( [ { do: 'read_site' } ] ).then( function ( answer ) {
			site = answer.results[ 0 ];
			return site;
		} );
	}

	function loadState() {
		return wp.apiFetch( { path: NS + '/edit/state?post=' + encodeURIComponent( state.post ) } ).then( function ( answer ) {
			state = answer;
		} ).catch( function () {
			// The screen keeps what it had.
		} );
	}

	/** The versions. Until the site has the route (404), History shows its empty state and is not asked again. */
	function loadHistory() {
		if ( ! history.available ) {
			return Promise.resolve();
		}
		var ask = function ( base ) {
			return wp.apiFetch( { path: base + '?post=' + encodeURIComponent( state.post ) } ).then( function ( answer ) {
				history.base = base;
				return answer;
			} );
		};
		return ask( history.base ).catch( function ( error ) {
			// The same route may be spelled without "edit/".
			if ( error && error.code === 'rest_no_route' && history.base !== NS + '/history' ) {
				return ask( NS + '/history' );
			}
			throw error;
		} ).then( function ( answer ) {
			history.loaded = true;
			history.error = '';
			history.versions = answer && Array.isArray( answer.versions ) ? answer.versions : [];
			history.elsewhere = answer && Array.isArray( answer.edited_elsewhere ) ? answer.edited_elsewhere : [];
		} ).catch( function ( error ) {
			history.loaded = true;
			history.versions = [];
			if ( error && ( error.code === 'rest_no_route' || ( error.data && error.data.status === 404 ) ) ) {
				history.available = false;
				history.error = '';
			} else {
				history.error = errorText( error, __( 'The versions could not be read. Try again.', D ) );
			}
		} ).then( function () {
			renderSide();
			renderMessages();
		} );
	}

	/** After anything changed the saved page: read it again, everywhere it shows. */
	function afterChange( statusText ) {
		updatedAt = Date.now();
		reloadPreview( true );
		setStatus( statusText || '', 'ok' );
		return Promise.all( [ loadState().then( renderHeader ), loadOutline(), loadHistory(), site ? loadSite().catch( function () {} ) : null ] ).then( function () {
			renderSide();
			renderMessages();
		} );
	}

