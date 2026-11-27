	// ------------------------------------------------------------------ typing into a text of the page

	function postInline( message ) {
		if ( ! inline.ready || ! ui.frame || ! ui.frame.contentWindow ) {
			return;
		}
		try {
			ui.frame.contentWindow.postMessage( message, ORIGIN );
		} catch ( e ) {
			// The preview is between two pages.
		}
	}

	function renderInline() {
		if ( ! ui.unsaved ) {
			return;
		}
		ui.unsaved.hidden = inline.dirty === 0;
		ui.unsavedCount.textContent = sprintf( /* translators: %d: number of unsaved changes. */ _n( '%d unsaved change', '%d unsaved changes', inline.dirty, D ), inline.dirty );
		ui.save.disabled = inline.saving;
		ui.discard.disabled = inline.saving;
		ui.save.lastChild.textContent = inline.saving ? __( 'Saving…', D ) : __( 'Save', D );
		renderComposer();
		renderSide();
	}

	window.addEventListener( 'message', function ( event ) {
		var data = event.data;
		// Only the preview of this site, and only its own messages.
		if ( event.origin !== ORIGIN || ! ui.frame || event.source !== ui.frame.contentWindow || ! data || typeof data.type !== 'string' || data.type.indexOf( 'wpbun-inline:' ) !== 0 ) {
			return;
		}
		if ( data.type === 'wpbun-inline:ready' ) {
			// Typing into the texts of the page is always on. It only rests while Select points a part out to the AI.
			inline.ready = data.editable === undefined || parseInt( data.editable, 10 ) > 0;
			inline.dirty = 0;
			inline.saving = false;
			postInline( { type: 'wpbun-inline:mode', on: ! selecting } );
			renderInline();
		} else if ( data.type === 'wpbun-inline:ask-ai' ) {
			// "Edit with AI" of the text toolbar: the same chip a click with Select gives, and the chat ready to type.
			var doc = frameDoc();
			var asked = null;
			try {
				asked = doc ? doc.querySelector( '[data-wpbun-target="' + window.CSS.escape( String( data.slot || '' ) ) + '"][data-wpbun-ref="' + window.CSS.escape( String( data.ref || '' ) ) + '"]' ) : null;
			} catch ( e ) {
				asked = null;
			}
			if ( asked ) {
				addPick( describe( asked ) );
				showPanel( 'chat' );
				ui.input.focus();
				if ( inline.dirty > 0 && ! inline.saving ) {
					// What was typed is saved first (one version in History), so the AI works on the page as it reads now.
					inline.saving = true;
					renderInline();
					postInline( { type: 'wpbun-inline:save' } );
				}
			}
		} else if ( data.type === 'wpbun-inline:open' ) {
			// Ctrl or Cmd with a click on a link of the preview: a page of this site opens here, anything else in a new tab.
			followLink( typeof data.href === 'string' ? data.href : '' );
		} else if ( data.type === 'wpbun-inline:dirty' ) {
			inline.dirty = Math.max( 0, parseInt( data.count, 10 ) || 0 );
			renderInline();
		} else if ( data.type === 'wpbun-inline:saved' ) {
			inline.dirty = 0;
			inline.saving = false;
			updatedAt = Date.now();
			setStatus( __( 'Text saved', D ), 'ok' );
			speak( __( 'Your text changes are saved.', D ) );
			renderInline();
			loadState();
			loadOutline();
			loadHistory();
		} else if ( data.type === 'wpbun-inline:error' ) {
			inline.saving = false;
			var text = typeof data.message === 'string' && data.message !== '' ? data.message.slice( 0, 300 ) : __( 'Your text changes were not saved. Try Save again.', D );
			setStatus( text, 'error' );
			speak( text );
			renderInline();
		}
	} );

	window.addEventListener( 'pagehide', function () {
		if ( ui.seo ) {
			mountSeo( false );
		}
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( inline.dirty > 0 ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

