	/** What was stored is now what the text is typed over. */
	function storeSaved( record, text ) {
			if ( text ) {
			record.el.innerHTML = text.html;
			record.was = text.was;
			cfg.texts[ record.slot ][ record.ref ] = { html: text.html, was: text.was, breaks: record.breaks };
		}
		if ( record.can.button ) {
			if ( text && typeof text.href === 'string' ) {
				record.href = text.href;
				record.el.setAttribute( 'href', text.href );
			}
			record.hrefStored = record.href;
			record.hrefDrawn = record.el.getAttribute( 'href' );
		}
		if ( record.el.hasAttribute( 'data-wpbun-pieces' ) ) {
			markPieces( record.el );
		}
		record.stored = htmlOf( record );
		record.drawn = record.el.innerHTML;
		record.dirty = false;
		record.el.classList.remove( 'wpbun-inline-dirty' );
	}

	/** The answer to a save: the stored texts are taken over and the screen is told, or it is told why not. */
	function saveDone( answer, sent ) {
		saving = false;
		if ( ! answer.ok || ! answer.data || ! answer.data.ok ) {
			tell( { type: 'wpbun-inline:error', message: ( answer.data && answer.data.message ) || cfg.strings.failed } );
			return;
		}
		// What was stored is now what each text is typed over.
		var texts = {};
		( answer.data.texts || [] ).forEach( function ( text ) {
			texts[ text.slot + ' ' + text.ref ] = text;
		} );
		sent.forEach( function ( record ) {
			storeSaved( record, texts[ record.slot + ' ' + record.ref ] );
		} );
		tell( { type: 'wpbun-inline:saved', version: answer.data.version || null, count: answer.data.saved || 0, changes: answer.data.changes || [] } );
		report();
	}

	function save() {
		if ( saving ) {
			return;
		}
		leave();
		var edits = [];
		var sent = [];
		var empty = false;
		records.forEach( function ( record ) {
			if ( ! record.dirty ) {
				return;
			}
			if ( ! record.el.textContent.replace( / /g, ' ' ).trim() ) {
				empty = true;
			}
			var edit = { slot: record.slot, ref: record.ref, html: htmlOf( record ), was: record.was };
			if ( record.can.button && record.href !== record.hrefStored ) {
				edit.href = record.href;
			}
			edits.push( edit );
			sent.push( record );
		} );
		if ( empty ) {
			tell( { type: 'wpbun-inline:error', message: cfg.strings.empty } );
			return;
		}
		if ( ! edits.length ) {
			tell( { type: 'wpbun-inline:saved', version: null, count: 0, changes: [] } );
			report();
			return;
		}
		saving = true;
		uiRest.rest( { url: cfg.rest, method: 'POST', nonce: cfg.nonce, body: { post: cfg.post, edits: edits }, accept: false, typed: true } ).then( function ( answer ) {
			saveDone( answer, sent );
		} ).catch( function () {
			saving = false;
			tell( { type: 'wpbun-inline:error', message: cfg.strings.offline } );
		} );
	}

	function discard() {
		Array.from( records.values() ).forEach( revert );
		report();
	}

	window.addEventListener( 'message', function ( event ) {
		if ( event.source !== window.parent || event.origin !== cfg.parent || ! event.data || typeof event.data.type !== 'string' ) {
			return;
		}
		if ( event.data.type === 'wpbun-inline:mode' ) {
			setMode( event.data.on );
			report();
		} else if ( event.data.type === 'wpbun-inline:save' ) {
			save();
		} else if ( event.data.type === 'wpbun-inline:discard' ) {
			discard();
		}
	} );

	/** The picture a click means: the one clicked, or the one behind what was clicked. */
	function pictureAt( event ) {
	var picture = event.target.closest ? event.target.closest( '[data-wpbun-kind="picture"][data-wpbun-ref]' ) : null;
	// Only a click on nothing in particular reaches a picture underneath: a link or button with words, or a part
	// that says why it cannot be edited (a menu over the photo of a hero), is what was meant. A link without words
	// stretched over a card (its picture under it) is not.
	var named = event.target.closest ? event.target.closest( 'a[href], button' ) : null;
	var meant = ( event.target.closest && event.target.closest( '[data-wpbun-noedit]' ) ) || ( named && named.textContent.trim() ? named : null );
	if ( ! picture && ! meant && document.elementsFromPoint ) {
		// A picture behind what was clicked (the photo of a hero, under its words) is the one that is meant.
		document.elementsFromPoint( event.clientX, event.clientY ).some( function ( under ) {
			picture = under.closest( '[data-wpbun-kind="picture"][data-wpbun-ref]' );
			return !! picture;
		} );
	}
		return picture;
	}

	/** A click on something that cannot be typed over says why. */
	function explain( event, link ) {
	var why = event.target.closest ? event.target.closest( '[data-wpbun-noedit]' ) : null;
	var words = ( event.target.textContent || '' ).trim();
	if ( why ) {
		say( why.getAttribute( 'data-wpbun-noedit' ), event.clientX, event.clientY );
	} else if ( link && link.matches( 'a[href]' ) && ! words ) {
		tellLink();
	} else if ( words && event.target.children.length === 0 ) {
		say( cfg.strings.not_here, event.clientX, event.clientY );
	} else if ( link ) {
		say( cfg.strings.no_links, event.clientX, event.clientY );
	}
	}

	// Clicks are taken at the window, before the page's own handlers and before the screen's (which would pick the
	// element or open the linked page): while editing is on, a click only ever places the caret or explains itself.
	window.addEventListener( 'click', function ( event ) {
		if ( ! on ) {
			return;
		}
		if ( ( host && event.target === host ) || ( shot && event.target === shot.host ) ) {
			// A click in the toolbar: its own buttons take it (and stop it there).
			return;
		}
		hidePicture();
		event.stopImmediatePropagation();
		var go = event.target.closest ? event.target.closest( 'a[href]' ) : null;
		if ( go && ( event.metaKey || event.ctrlKey ) ) {
			// Ctrl or Cmd with the click follows the link: the screen opens that page (or a new tab for another site).
			event.preventDefault();
			tell( { type: 'wpbun-inline:open', href: go.href } );
			return;
		}
		var found = textAt( event.target );
		var link = event.target.closest ? event.target.closest( 'a[href], button, summary, input[type="submit"], label' ) : null;
		if ( link ) {
			event.preventDefault();
		}
		if ( found ) {
			enter( found, event.clientX, event.clientY );
			if ( go ) {
				tellLink();
			}
			return;
		}
		if ( active && active.el.contains( event.target ) ) {
			return;
		}
		leave();
		var picture = pictureAt( event );
		if ( picture && ! ( go && ( event.metaKey || event.ctrlKey ) ) ) {
			showPicture( picture );
			return;
		}
		explain( event, link );
	}, true );

	window.addEventListener( 'keydown', function ( event ) {
		if ( ! on || ! active || ! active.el.contains( event.target ) ) {
			return;
		}
		if ( event.key === 'Escape' ) {
			event.preventDefault();
			event.stopImmediatePropagation();
			revert( active );
			report();
			return;
		}
		if ( event.key === 'Enter' ) {
			event.preventDefault();
			if ( event.shiftKey && active.breaks ) {
				document.execCommand( 'insertLineBreak' );
				touched( active );
			} else {
				leave();
			}
			return;
		}
		var letter = String( event.key ).toLowerCase();
		if ( ( event.metaKey || event.ctrlKey ) && ! event.altKey && [ 'b', 'i', 'u', 'k' ].indexOf( letter ) !== -1 ) {
			// The browser's own bold and italic never run: they write tags of their own. Underline does nothing.
			event.preventDefault();
			event.stopImmediatePropagation();
			if ( active.can.piece && letter !== 'k' ) {
				// One link of a row of links: its words and its address only.
				return;
			}
			if ( letter === 'b' ) {
				format( 'bold' );
			} else if ( letter === 'i' ) {
				format( 'italic' );
			} else if ( letter === 'k' ) {
				openLink();
			}
			return;
		}
		// Tab (and Alt+F10, as in the block editor) goes to the toolbar; Tab there comes back.
		if ( ( event.key === 'Tab' && ! event.shiftKey ) || ( event.key === 'F10' && event.altKey ) ) {
			if ( focusBar() ) {
				event.preventDefault();
				event.stopImmediatePropagation();
			}
		}
	}, true );

	// A summary opens and closes its details on space; while it is being typed in, space is a space.
	window.addEventListener( 'keyup', function ( event ) {
		if ( on && active && event.key === ' ' && active.el.tagName === 'SUMMARY' ) {
			event.preventDefault();
		}
	}, true );

	window.addEventListener( 'input', function ( event ) {
		var record = active && active.host === event.target ? active : records.get( event.target );
		if ( record ) {
			touched( record );
			// The text may have grown or shrunk by a line.
			placeSoon();
		}
	}, true );

	window.addEventListener( 'paste', function ( event ) {
		if ( ! active || ! active.el.contains( event.target ) ) {
			return;
		}
		event.preventDefault();
		var text = ( event.clipboardData || window.clipboardData ).getData( 'text/plain' ) || '';
		document.execCommand( 'insertText', false, text.replace( /\s*[\r\n]+\s*/g, ' ' ) );
	}, true );

	[ 'drop', 'dragstart' ].forEach( function ( name ) {
		window.addEventListener( name, function ( event ) {
			if ( on ) {
				event.preventDefault();
			}
		}, true );
	} );

	window.addEventListener( 'submit', function ( event ) {
		if ( on ) {
			event.preventDefault();
		}
	}, true );

	window.addEventListener( 'focusout', function ( event ) {
		if ( active && event.target === ( active.host || active.el ) && ! active.el.contains( event.relatedTarget ) ) {
			// Leaving a text keeps what was typed; only Escape and Discard take it back.
			window.setTimeout( function () {
				if ( active && document.activeElement !== ( active.host || active.el ) && document.activeElement !== host ) {
					leave();
				}
			}, 0 );
		}
	}, true );

