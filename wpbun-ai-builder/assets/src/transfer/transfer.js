// ---------------------------------------------------------------------- transfer: the tab "Import and export"

/*
 * The cards are printed by the site (WPBun_AI_Builder_Transfer_Tab). This script runs the export and the import in
 * steps through the routes of WPBun_AI_Builder_Transfer_Rest, draws the progress, the preview before an import and
 * the result after it. Stable hooks for tests: data-wbt="<name>".
 */
var transferTab = ( function () {
	var config = window.wpbunAiBuilderTransfer || null;
	var root = document.querySelector( '[data-wbt-root]' );
	if ( ! config || ! root || ! window.wp || ! window.wp.i18n ) {
		return null;
	}
	var D = 'wpbun-ai-builder';
	var __ = window.wp.i18n.__;
	var sprintf = window.wp.i18n.sprintf;
	var job = '';

	function q( name ) {
		return root.querySelector( '[data-wbt="' + name + '"]' );
	}

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			if ( key === 'text' ) {
				node.textContent = attrs[ key ];
			} else if ( attrs[ key ] !== null && attrs[ key ] !== undefined ) {
				node.setAttribute( key, attrs[ key ] );
			}
		} );
		( children || [] ).forEach( function ( child ) {
			if ( child ) {
				node.appendChild( typeof child === 'string' ? document.createTextNode( child ) : child );
			}
		} );
		return node;
	}

	function say( name, tone, text ) {
		var line = q( name );
		line.className = uiTw.STATUS + ' ' + ( uiTw.STATUS_TONE[ tone ] || uiTw.STATUS_TONE.info );
		line.textContent = text || '';
	}

	function failed( answer ) {
		var data = answer && answer.data;
		if ( data && data.code === 'rest_cookie_invalid_nonce' ) {
			return __( 'Your session has expired. Reload the page, then try again. Nothing was changed.', D );
		}
		return data && data.message ? data.message : sprintf( __( 'Your site answered with an error (HTTP %d). Reload the page, then try again.', D ), answer ? answer.status : 0 );
	}

	function call( path, body ) {
		return uiRest.rest( { url: config.rest + path, method: 'POST', nonce: config.nonce, body: body || {}, accept: true } ).then( function ( answer ) {
			if ( answer.ok && answer.data ) {
				return answer.data;
			}
			throw new Error( failed( answer ) );
		}, function () {
			throw new Error( __( 'Your site did not answer. Check your connection, then try again.', D ) );
		} );
	}

	function progress( name, percent, label ) {
		var box = q( name );
		box.hidden = false;
		box.textContent = '';
		box.appendChild( el( 'div', { class: 'mt-4 h-2 overflow-hidden rounded-full bg-[#f3f4f6]', role: 'progressbar', 'aria-valuemin': '0', 'aria-valuemax': '100', 'aria-valuenow': String( percent ), 'aria-label': label }, [
			el( 'div', { class: 'h-full rounded-[inherit] bg-[#0057A5] transition-[width] duration-300 ease-out', style: 'width:' + Math.max( 2, percent ) + '%' } ),
		] ) );
		box.appendChild( el( 'p', { class: 'mt-2 text-sm text-[#6b7280] tabular-nums', text: label + ' · ' + percent + '%' } ) );
	}

	function busy( button, on ) {
		button.disabled = on;
		if ( on ) {
			button.setAttribute( 'aria-busy', 'true' );
		} else {
			button.removeAttribute( 'aria-busy' );
		}
	}

	// ------------------------------------------------------------------ export

	function exportSteps( data ) {
		var label = data.done ? __( 'Done', D ) : sprintf( __( 'Adding files: %1$d of %2$d', D ), data.files, data.total );
		progress( 'export-progress', data.percent, label );
		if ( ! data.done ) {
			return call( '/export/step', { job: data.job } ).then( exportSteps );
		}
		return data;
	}

	function exportSite( event ) {
		var button = event.currentTarget;
		var photos = root.querySelector( '[data-wbt="photos"][aria-checked="true"]' );
		busy( button, true );
		say( 'export-status', '', __( 'Reading the site…', D ) );
		progress( 'export-progress', 2, __( 'Reading the site', D ) );
		call( '/export', { photos: ! photos || photos.getAttribute( 'data-value' ) === '1' } ).then( exportSteps ).then( function ( data ) {
			busy( button, false );
			window.location.href = data.download;
			say( 'export-status', 'success', sprintf( __( 'Exported %1$s (%2$s MB). The download starts now and works once; export again for another copy.', D ), data.name, ( data.size / 1048576 ).toFixed( 1 ) ) );
		}, function ( problem ) {
			busy( button, false );
			q( 'export-progress' ).hidden = true;
			say( 'export-status', 'error', problem.message );
		} );
	}

	function pickPhotos( event ) {
		var hint = q( 'photos-hint' );
		root.querySelectorAll( '[data-wbt="photos"]' ).forEach( function ( option ) {
			option.setAttribute( 'aria-checked', option === event.currentTarget ? 'true' : 'false' );
		} );
		// The line under the choice says what it means; both texts come from the page (data-with, data-without).
		if ( hint ) {
			hint.textContent = hint.getAttribute( event.currentTarget.getAttribute( 'data-value' ) === '1' ? 'data-with' : 'data-without' );
		}
	}

	// ------------------------------------------------------------------ import: upload and preview

	function sendPiece( file, offset ) {
		var end = Math.min( file.size, offset + config.chunk );
		var url = config.rest + '/import/chunk?offset=' + offset + '&total=' + file.size + ( job ? '&job=' + job : '' );
		progress( 'import-progress', Math.floor( 40 * offset / file.size ), __( 'Uploading the file', D ) );
		return window.fetch( url, { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': config.nonce, 'Content-Type': 'application/octet-stream', Accept: 'application/json' }, body: file.slice( offset, end ) } ).then( function ( answer ) {
			return answer.json().then( function ( data ) {
				return { ok: answer.ok, status: answer.status, data: data };
			}, function () {
				return { ok: false, status: answer.status, data: null };
			} );
		} ).then( function ( answer ) {
			if ( ! answer.ok || ! answer.data ) {
				throw new Error( failed( answer ) );
			}
			job = answer.data.job;
			return answer.data.done ? answer.data : sendPiece( file, answer.data.got );
		} );
	}

	function chosen( event ) {
		var file = event.currentTarget.files && event.currentTarget.files[ 0 ];
		if ( ! file ) {
			return;
		}
		job = '';
		[ 'preview', 'result' ].forEach( function ( name ) {
			q( name ).hidden = true;
		} );
		q( 'import' ).hidden = true;
		q( 'file-name' ).textContent = file.name;
		if ( ! /\.zip$/i.test( file.name ) || file.size > config.max ) {
			say( 'import-status', 'error', __( 'Choose the .zip file from “Export this site”. It can be up to 512 MB.', D ) );
			return;
		}
		say( 'import-status', '', __( 'Uploading and checking the file. Nothing on this site changes yet.', D ) );
		sendPiece( file, 0 ).then( function () {
			progress( 'import-progress', 45, __( 'Checking the file', D ) );
			return call( '/import/inspect', { job: job } );
		} ).then( function ( preview ) {
			q( 'import-progress' ).hidden = true;
			transferPreview.draw( q( 'preview' ), preview );
			q( 'import' ).hidden = false;
			say( 'import-status', '', __( 'Read the preview, then choose Import.', D ) );
		}, function ( problem ) {
			q( 'import-progress' ).hidden = true;
			say( 'import-status', 'error', problem.message );
		} );
	}

	// ------------------------------------------------------------------ import: run, undo, reset

	function importSteps( data, choices ) {
		progress( 'import-progress', data.percent, data.label || __( 'Importing', D ) );
		if ( data.failed ) {
			throw new Error( data.message );
		}
		if ( ! data.done ) {
			return call( '/import/run', { job: data.job, choices: choices } ).then( function ( next ) {
				return importSteps( next, choices );
			} );
		}
		return data;
	}

	function importSite( event ) {
		var button = event.currentTarget;
		var same = root.querySelector( '[data-wbt="same"][aria-checked="true"]' );
		var choices = { same: same ? same.getAttribute( 'data-value' ) : 'replace' };
		ask( {
			title: __( 'Import this site now?', D ),
			text: __( 'The preview lists what changes. Undo import can take it back.', D ),
			yes: __( 'Import', D ),
			tone: 'primary',
		} ).then( function ( yes ) {
			if ( yes ) {
				runImport( button, choices );
			}
		} );
	}

	/** Ask first, in the app's confirm Modal. */
	function ask( opts ) {
		return uiConfirmTw.ask( root.closest( '.wbs' ) || document.body, Object.assign( { no: __( 'Cancel', D ) }, opts ) );
	}

	function runImport( button, choices ) {
		busy( button, true );
		q( 'preview' ).hidden = true;
		say( 'import-status', '', __( 'Importing. Keep this page open until it is done.', D ) );
		importSteps( { job: job, percent: 1, done: false }, choices ).then( function ( data ) {
			busy( button, false );
			button.hidden = true;
			// The row about the import before this one is out of date; the result has its own "Undo import".
			if ( q( 'undo-row' ) ) {
				q( 'undo-row' ).remove();
			}
			q( 'import-progress' ).hidden = true;
			transferPreview.result( q( 'result' ), data );
			say( 'import-status', 'success', data.message );
		}, function ( problem ) {
			busy( button, false );
			button.hidden = true;
			say( 'import-status', 'error', problem.message );
		} );
	}

	function simple( button, path, url, question, statusName ) {
		ask( question ).then( function ( yes ) {
			if ( yes ) {
				send( button, path, url, statusName );
			}
		} );
	}

	function send( button, path, url, statusName ) {
		busy( button, true );
		uiRest.rest( { url: url + path, method: 'POST', nonce: config.nonce, body: {}, accept: true } ).then( function ( answer ) {
			busy( button, false );
			say( statusName, answer.ok ? 'success' : 'error', answer.ok && answer.data ? answer.data.message : failed( answer ) );
		}, function () {
			busy( button, false );
			say( statusName, 'error', __( 'Your site did not answer. Check your connection, then try again.', D ) );
		} );
	}

	root.addEventListener( 'click', function ( event ) {
		var target = event.target.closest( '[data-wbt]' );
		var name = target ? target.getAttribute( 'data-wbt' ) : '';
		if ( name === 'photos' || name === 'same' ) {
			( name === 'photos' ? pickPhotos : transferPreview.pick )( { currentTarget: target } );
		} else if ( name === 'export' ) {
			exportSite( { currentTarget: target } );
		} else if ( name === 'choose' ) {
			q( 'file' ).value = '';
			q( 'file' ).click();
		} else if ( name === 'import' ) {
			importSite( { currentTarget: target } );
		} else if ( name === 'undo' ) {
			simple( target, '/undo', config.rest, {
				title: __( 'Undo the last import?', D ),
				text: __( 'The settings and the pages it replaced go back, and what it added moves to the Trash.', D ),
				yes: __( 'Undo import', D ),
			}, 'import-status' );
		} else if ( name === 'reset' ) {
			simple( target, '/reset', config.settings, {
				title: __( 'Reset the plugin’s settings?', D ),
				text: config.reset || __( 'They go back to their defaults. Your pages, photos, WPBun connection and history stay.', D ),
				yes: __( 'Reset settings', D ),
			}, 'reset-status' );
		}
	} );
	q( 'file' ).addEventListener( 'change', chosen );

	return { root: root };
} )();
