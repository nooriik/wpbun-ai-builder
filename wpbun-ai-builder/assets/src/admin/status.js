	// ------------------------------------------------------------------ the overview

	var lines, working;

	function initStatus( root ) {
		lines = { error: root.querySelector( '[data-status-line="error"]' ), info: root.querySelector( '[data-status-line="info"]' ) };
		working = false;

		all( root, '[data-chip]' ).forEach( function ( chip ) {
			var colour = normaliseHex( chip.getAttribute( 'data-chip' ) );
			if ( colour ) {
				chip.style.backgroundColor = colour;
			}
		} );

		all( root, '[data-site-preview]' ).forEach( fitPreview );

		root.addEventListener( 'click', function ( event ) {
			var button = event.target.closest ? event.target.closest( '[data-undo], [data-rebuild], [data-publish]' ) : null;
			if ( ! button || working ) {
				return;
			}
			var menu = button.closest( '[data-page-menu]' );
			if ( menu ) {
				menu.open = false;
			}
			if ( button.hasAttribute( 'data-publish' ) ) {
				statusPublish( button );
			} else if ( button.hasAttribute( 'data-undo' ) ) {
				statusUndo( button );
			} else {
				statusRebuild( button );
			}
		} );
	}

	/** The home page, small: its frame is drawn 1280 px wide and scaled to the width of its box, now and on resize. */
	function fitPreview( box ) {
		var frame = box.querySelector( '[data-site-preview-frame]' );
		var fit = function () {
			frame.style.transform = 'scale(' + ( box.clientWidth / 1280 ) + ')';
		};
		fit();
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( fit ).observe( box );
		}
	}

	/** After an undo or a page built again: the screen is drawn again, or the reason is said. */
	function reloadOrFail( result ) {
		if ( result && result.ok ) {
			window.location.reload();
		} else if ( result ) {
			fail( result.data.message );
		}
	}

	function statusPublish( button ) {
		working = true;
		hideLines();
		button.setAttribute( 'aria-busy', 'true' );
		publishSite( button.getAttribute( 'data-publish' ) ).then( function ( result ) {
			working = false;
			button.removeAttribute( 'aria-busy' );
			if ( result && result.ok && result.data.reload ) {
				window.location.reload();
			} else if ( result ) {
				fail( result.data.message, result.ok );
			}
		} );
	}

	function statusUndo( button ) {
		ask( { title: S.undoTitle, text: S.undoText, yes: S.undoYes, no: S.undoNo } ).then( function ( yes ) {
			if ( ! yes ) {
				return;
			}
			send( 'wpbun_ai_builder_undo', { entry: button.getAttribute( 'data-undo' ) }, button ).then( reloadOrFail );
		} );
	}

	/** Building a page again loses edits made by hand, so it always asks first. */
	function statusRebuild( button ) {
		ask( {
			title: S.replaceTitle,
			text: fmt( S.replaceText, button.getAttribute( 'data-title' ) || '' ),
			yes: S.replaceYes,
			no: S.replaceNo,
		} ).then( function ( yes ) {
			if ( ! yes ) {
				return;
			}
			send( 'wpbun_ai_builder_rebuild', { page: button.getAttribute( 'data-rebuild' ), confirmed: '1' }, button ).then( reloadOrFail );
		} );
	}

	/** A line at the top of the screen: a problem, or (with `fine`) a plain note such as "nothing was changed". */
	function fail( sentence, fine ) {
		var box = fine ? lines.info : lines.error;
		hideLines();
		box.querySelector( '[data-status-line-text]' ).textContent = sentence;
		show( box, true );
		box.focus();
	}

	function hideLines() {
		show( lines.error, false );
		show( lines.info, false );
	}

	function send( action, data, button ) {
		if ( working ) {
			return Promise.resolve( null );
		}
		working = true;
		hideLines();
		if ( button ) {
			button.setAttribute( 'aria-busy', 'true' );
		}
		return post( action, data ).then( function ( result ) {
			working = false;
			if ( button ) {
				button.removeAttribute( 'aria-busy' );
			}
			return result;
		} );
	}
