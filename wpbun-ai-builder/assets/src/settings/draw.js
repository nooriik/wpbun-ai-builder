	// ------------------------------------------------------------------ drawing

	/** The cards of each tab, in order. The tab list itself is printed by the server (Settings_Page::render). */
	var DRAW = {
		// The owner's own Claude key on this site. WPBun AI Builder Pro draws the card of a WPBun account instead.
		ai: ownKeyCard,
		model: modelCard,
		editor: editorCard,
		about: aboutCard,
	};
	var TABS = {
		ai: [ 'ai', 'model' ],
		editor: [ 'editor' ],
		about: [ 'about' ],
	};

	/**
	 * Cards of another plugin (WPBun AI Builder Pro: the Connection tab, the AI card of a WPBun account): each item
	 * of window.wpbunAiBuilderSettingsCards is a function given this screen's helpers, answering
	 * { cards: { id: draw }, tabs: { tab: [ ids ] } }. Its script runs before this one.
	 */
	var kit = {
		__: __,
		_n: _n,
		sprintf: sprintf,
		uiTw: uiTw,
		h: h,
		icon: icon,
		button: button,
		badge: badge,
		alertBox: alertBox,
		row: row,
		card: card,
		status: status,
		toggle: toggle,
		isOn: isOn,
		clearStatus: clearStatus,
		clearOn: clearOn,
		markFields: markFields,
		act: act,
		confirmFirst: confirmFirst,
		choices: choices,
		ownKeyCard: ownKeyCard,
		CONNECTION_STATE: CONNECTION_STATE,
		config: config,
		get view() {
			return view;
		},
	};
	( Array.isArray( window.wpbunAiBuilderSettingsCards ) ? window.wpbunAiBuilderSettingsCards : [] ).forEach( function ( add ) {
		var more = typeof add === 'function' ? add( kit ) : null;
		if ( more && more.cards ) {
			Object.assign( DRAW, more.cards );
		}
		if ( more && more.tabs ) {
			Object.assign( TABS, more.tabs );
		}
	} );

	/**
	 * Draw one card again. flash: { status: {tone, message} } for the foot, { alert: {tone, message, name} } above
	 * it, { fields: {name: message} } to mark fields, { keep: section } to keep what was typed (after an error).
	 */
	/** What was typed stays after an error (never the key: it is typed again). */
	function keepTyped( from, fresh ) {
		from.querySelectorAll( 'input[data-wbs]:not([type="password"]):not([type="file"])' ).forEach( function ( input ) {
			var twin = fresh.querySelector( 'input[data-wbs="' + input.getAttribute( 'data-wbs' ) + '"]' );
			if ( twin ) {
				twin.value = input.value;
			}
		} );
		from.querySelectorAll( '[role="switch"][data-wbs]' ).forEach( function ( node ) {
			var twin = fresh.querySelector( '[data-wbs="' + node.getAttribute( 'data-wbs' ) + '"]' );
			if ( twin ) {
				twin.setAttribute( 'aria-checked', node.getAttribute( 'aria-checked' ) );
			}
		} );
		from.querySelectorAll( '[data-choices][data-wbs]' ).forEach( function ( group ) {
			var twinGroup = fresh.querySelector( '[data-choices][data-wbs="' + group.getAttribute( 'data-wbs' ) + '"]' );
			var twinRadio = twinGroup ? twinGroup.querySelector( 'input[type="radio"][value="' + group.getAttribute( 'data-value' ) + '"]' ) : null;
			if ( twinRadio && ! twinRadio.checked ) {
				// The card is not in the page yet, so a click checks the radio without its change event: send it,
				// so the picked choice shows its own controls (the key field after a refused key).
				twinRadio.checked = true;
				twinRadio.dispatchEvent( new Event( 'change' ) );
			}
		} );
	}

	/** After a card is drawn again the focus goes back to the control that was used, or to the line that says how it went. */
	function focusAfter( fresh, focusName ) {
		var target = fresh.querySelector( '[data-wbs="' + focusName + '"]' );
		if ( target && ! target.disabled ) {
			target.focus();
		} else {
			var line = fresh.querySelector( '[data-wbs="status"]' );
			if ( line ) {
				line.setAttribute( 'tabindex', '-1' );
				line.focus();
			}
		}
	}

	function redraw( id, flash, focusName, quiet ) {
		var old = cards.querySelector( '[data-card="' + id + '"]' );
		// A card of another tab is not on this page: nothing to draw again.
		if ( ! old && ( TABS[ config.tab ] || [] ).indexOf( id ) === -1 ) {
			return;
		}
		var fresh = DRAW[ id ]( flash && ! flash.alert ? flash : null );
		if ( ! fresh ) {
			if ( old ) {
				old.remove();
			}
			return;
		}
		if ( flash && flash.keep ) {
			keepTyped( flash.keep, fresh );
		}
		if ( flash && flash.alert ) {
			var foot = fresh.querySelector( '[data-card-foot]' );
			var box = alertBox( flash.alert.tone, flash.alert.message, flash.alert.name || 'card-alert' );
			if ( foot ) {
				foot.parentNode.insertBefore( box, foot );
			} else {
				fresh.appendChild( box );
			}
		}
		if ( old ) {
			old.replaceWith( fresh );
		} else {
			cards.appendChild( fresh );
		}
		if ( flash && flash.fields ) {
			markFields( fresh, flash.fields );
			return;
		}
		if ( focusName && ! quiet ) {
			focusAfter( fresh, focusName );
		}
	}

	/** The cards of the open tab (config.tab). Another tab is another address, so a reload keeps it. */
	function drawAll() {
		cards.textContent = '';
		( TABS[ config.tab ] || TABS.ai ).forEach( function ( id ) {
			redraw( id );
		} );
	}

	drawAll();
}() );
