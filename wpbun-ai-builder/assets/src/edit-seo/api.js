	function api( method, path, body ) {
		var base = state.restBase.replace( /\/$/, '' );
		var url = base + path;
		if ( base.indexOf( '?' ) !== -1 ) {
			// The ?rest_route= form: the path joins the route, the query of the path joins the query.
			url = base + path.replace( '?', '&' );
		}
		return uiRest.rest( { url: url, method: method, nonce: state.nonce, body: body ? body : undefined, accept: false, typed: true } ).then( function ( answer ) {
			if ( ! answer.parsed ) {
				throw new Error( 'WordPress did not answer as expected (' + answer.status + '). Reload the screen and try again.' );
			}
			if ( ! answer.ok ) {
				throw new Error( answer.data && answer.data.message ? answer.data.message : 'WordPress answered with an error (' + answer.status + '). Reload the screen and try again.' );
			}
			return answer.data;
		}, function () {
			throw new Error( 'The site could not be reached. Check your connection, then try again.' );
		} );
	}

	function same( a, b ) {
		return JSON.stringify( a ) === JSON.stringify( b );
	}

	function copy( value ) {
		return JSON.parse( JSON.stringify( value ) );
	}

	function dirtyPage() {
		return !! ( state && state.page && state.draft && ! same( state.draft, state.page.fields ) );
	}

	function dirtySettings() {
		return !! ( state && state.site && state.siteDraft && ! same( state.siteDraft, state.site.settings ) );
	}

	function dirtySite() {
		return dirtySettings() || !! ( state && state.site && ( dirtyTerms() || dirtyAlts() ) );
	}

	function fail( error ) {
		state.busy = false;
		state.error = error && error.message ? error.message : String( error );
		state.notice = '';
		render();
	}

	// ------------------------------------------------------------------ loading

	function loadPage() {
		return api( 'GET', '/seo/page?post=' + state.post ).then( function ( data ) {
			state.page = data;
			state.draft = copy( data.fields );
			state.preview = data.preview;
			state.picked = data.social_image;
			if ( kept && kept.post === state.post && kept.draft ) {
				state.draft = kept.draft;
				state.picked = kept.picked;
				kept.draft = null;
				state.refresh = true;
			}
		} );
	}

	function loadCheck() {
		return api( 'GET', '/seo/check?post=' + state.post ).then( function ( data ) {
			state.check = data;
		} );
	}

	function loadSite() {
		return Promise.all( [ api( 'GET', '/seo/settings' ), api( 'GET', '/seo/site' ) ] ).then( function ( got ) {
			state.site = got[ 0 ];
			state.siteDraft = copy( got[ 0 ].settings );
			state.sitePicked = got[ 0 ].social_image;
			state.summary = got[ 1 ];
			if ( kept && kept.post === state.post && kept.siteDraft ) {
				state.siteDraft = kept.siteDraft;
				state.sitePicked = kept.sitePicked;
				kept.siteDraft = null;
			}
		} ).then( loadMore );
	}

	function open( tab ) {
		state.tab = tab;
		state.error = '';
		state.notice = '';
		closeMenu();
		var need = tab === 'page' ? ( state.page ? null : loadPage ) : tab === 'check' ? loadCheck : ( state.site && state.summary ? null : loadSite );
		if ( tab === 'check' && state.layout === 'sidebar' && ! ( state.site && state.summary ) ) {
			// The Overview section of the SEO screen shows the whole site's score over the check.
			need = function () {
				return Promise.all( [ loadCheck(), loadSite() ] );
			};
		}
		if ( ! need ) {
			render();
			return;
		}
		state.busy = true;
		render();
		need().then( function () {
			state.busy = false;
			render();
			if ( state.refresh && state.tab === 'page' ) {
				state.refresh = false;
				changed();
			}
		}, fail );
	}

	// ------------------------------------------------------------------ saving

	function savePage( fields, after ) {
		state.busy = true;
		state.error = '';
		render();
		api( 'POST', '/seo/page', { post: state.post, fields: fields } ).then( function ( data ) {
			var draft = state.draft;
			var before = state.page.fields;
			state.busy = false;
			state.page = data;
			state.preview = data.preview;
			state.check = data.check;
			state.summary = null;
			if ( after === 'fix' ) {
				// A fix saves its own fields only: what is being typed stays.
				Object.keys( data.fields ).forEach( function ( key ) {
					if ( same( draft[ key ], before[ key ] ) ) {
						draft[ key ] = data.fields[ key ];
					}
				} );
			} else {
				state.draft = copy( data.fields );
				state.picked = data.social_image;
			}
			state.notice = data.saved > 0 ? 'Saved. You can undo it in History.' : 'Nothing was changed.';
			render();
			if ( data.saved > 0 && state.onSaved ) {
				state.onSaved( { kind: 'page', version: data.version, changed: data.changed } );
			}
		}, fail );
	}

	function saveSite() {
		state.busy = true;
		state.error = '';
		render();
		var versions = [];
		var settings = dirtySettings() ? api( 'POST', '/seo/settings', { post: state.post, settings: state.siteDraft } ).then( function ( data ) {
			state.site = data;
			state.siteDraft = copy( data.settings );
			state.sitePicked = data.social_image;
			// What a page comes to may follow the settings (the title pattern): it is read again when the tab opens.
			state.page = null;
			if ( data.version ) {
				versions.push( data.version );
			}
		} ) : Promise.resolve();
		settings.then( function () {
			return saveMore( versions );
		} ).then( function () {
			return api( 'GET', '/seo/site' );
		} ).then( function ( summary ) {
			state.busy = false;
			state.summary = summary;
			state.notice = versions.length ? 'Saved. You can undo it in History.' : 'Nothing was changed.';
			render();
			if ( versions.length && state.onSaved ) {
				state.onSaved( { kind: 'site', version: versions[ versions.length - 1 ], changed: [ 'settings' ] } );
			}
		} ).catch( fail );
	}
