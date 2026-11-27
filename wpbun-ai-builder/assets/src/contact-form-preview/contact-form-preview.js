/**
 * The "Form fields" panel of a contact form, in the preview of Edit with WPBun only (round 8,
 * docs/wordpress-builder/round-8-contact-form.md). The words of the form are typed over like every other text
 * (assets/edit-inline.js); which fields show and which are required are switched here and saved at once as one
 * version of the history, then the preview reloads.
 *
 * The preview's text editing takes every click at the window (assets/edit-inline.js), so the panel's buttons answer
 * to the pointer being released and to Enter and Space instead of to the click. Its checkboxes are not inside labels,
 * so a click toggles them.
 */
( function () {
	'use strict';

	var cfg = window.wpbunFormPreview;
	if ( ! cfg || ! window.fetch ) {
		return;
	}
	var S = cfg.strings || {};
	var FIELDS = [ 'email', 'phone', 'place', 'topic' ];
	var SHOW = { email: 'showEmail', phone: 'showPhone', place: 'showPlace', topic: 'showTopic' };
	var NEED = { email: 'requireEmail', phone: 'requirePhone', place: 'requirePlace', topic: 'requireTopic' };

	function press( button, act ) {
		button.addEventListener( 'pointerup', function ( event ) {
			if ( event.button === 0 ) {
				act();
			}
		} );
		button.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Enter' || event.key === ' ' ) {
				event.preventDefault();
				act();
			}
		} );
	}

	// An element: make( 'p', { class: 'x' }, 'Hi' ).
	var make = uiDom.builder();

	function tell( message ) {
		var inline = window.wpbunInline;
		if ( inline && inline.parent && window.parent !== window ) {
			window.parent.postMessage( message, inline.parent );
		}
	}

	/** The table of the panel: one row a field, a box for "show" and a box for "required". Fills f.boxes. */
	function panelTable( f, n ) {
		var table = make( 'table', { class: 'wpbun-form-panel__table' } );
		var head = make( 'tr' );
		head.appendChild( make( 'th', { scope: 'col' } ) );
		head.appendChild( make( 'th', { scope: 'col', id: 'wpbun-fp-show-' + n }, S.show ) );
		head.appendChild( make( 'th', { scope: 'col', id: 'wpbun-fp-need-' + n }, S.required ) );
		table.appendChild( head );
		FIELDS.forEach( function ( field ) {
			var row = make( 'tr' );
			row.appendChild( make( 'th', { scope: 'row', id: 'wpbun-fp-' + field + '-' + n }, S[ field ] ) );
			[ SHOW[ field ], NEED[ field ] ].forEach( function ( name, i ) {
				var cell = make( 'td' );
				var box = make( 'input', {
					type: 'checkbox',
					'aria-labelledby': 'wpbun-fp-' + field + '-' + n + ' wpbun-fp-' + ( i ? 'need' : 'show' ) + '-' + n,
				} );
				box.checked = !! f.state[ name ];
				f.boxes[ name ] = box;
				cell.appendChild( box );
				row.appendChild( cell );
			} );
			table.appendChild( row );
		} );
		return table;
	}

	/** Opens the panel on what is saved, or closes it and gives the focus back to its button. */
	function panelShow( f, on ) {
		f.panel.hidden = ! on;
		f.open.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
		if ( on ) {
			Object.keys( f.boxes ).forEach( function ( name ) {
				f.boxes[ name ].checked = !! f.state[ name ];
			} );
			f.error.hidden = true;
			var first = f.panel.querySelector( 'input' );
			if ( first ) {
				first.focus();
			}
		} else {
			f.open.focus();
		}
	}

	function panelFail( f, text ) {
		f.save.disabled = false;
		f.error.textContent = text;
		f.error.hidden = false;
	}

	/** Saves the switches as one version, tells the screen, and reloads the preview. */
	function panelSave( f ) {
		var switches = {};
		Object.keys( f.boxes ).forEach( function ( name ) {
			switches[ name ] = f.boxes[ name ].checked;
		} );
		f.save.disabled = true;
		uiRest.rest( { url: cfg.rest, method: 'POST', nonce: cfg.nonce, body: { post: cfg.post, ref: f.card.getAttribute( 'data-wpbun-ref' ), was: f.was, switches: switches }, accept: false, typed: true } ).then( function ( answer ) {
			if ( ! answer.parsed ) {
				// An answer that cannot be read is a save that failed.
				panelFail( f, S.failed );
				return;
			}
			if ( ! answer.ok ) {
				panelFail( f, ( answer.data && answer.data.message ) || S.failed );
				return;
			}
			f.save.disabled = false;
			tell( { type: 'wpbun-inline:saved', version: answer.data.version || null, count: answer.data.saved || 0, changes: answer.data.changes || [] } );
			window.location.reload();
		} ).catch( function () {
			panelFail( f, S.failed );
		} );
	}

	function panelEvents( f ) {
		press( f.open, function () {
			panelShow( f, f.panel.hidden );
		} );
		press( f.cancel, function () {
			panelShow( f, false );
		} );
		f.panel.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				event.preventDefault();
				panelShow( f, false );
			}
		} );
		press( f.save, function () {
			panelSave( f );
		} );
	}

	function setUp( form, n ) {
		var f = { card: form.closest( '[data-wpbun-ref]' ), was: form.getAttribute( 'data-wpbun-form-settings' ) || '{}', boxes: {} };
		try {
			f.state = JSON.parse( f.was );
		} catch ( e ) {
			return;
		}
		if ( ! f.card ) {
			return;
		}
		f.open = make( 'button', { type: 'button', class: 'wpbun-form-panel__open', 'aria-expanded': 'false', 'aria-controls': 'wpbun-form-panel-' + n }, S.open );
		f.panel = make( 'div', { class: 'wpbun-form-panel', id: 'wpbun-form-panel-' + n, role: 'dialog', 'aria-label': S.title || '' } );
		f.panel.hidden = true;
		f.panel.appendChild( make( 'p', { class: 'wpbun-form-panel__title' }, S.title ) );
		f.panel.appendChild( make( 'p', { class: 'wpbun-form-panel__help' }, S.always ) );
		f.panel.appendChild( panelTable( f, n ) );
		f.error = make( 'p', { class: 'wpbun-form-panel__error', role: 'alert' } );
		f.error.hidden = true;
		f.panel.appendChild( f.error );
		f.save = make( 'button', { type: 'button', class: 'wpbun-form-panel__save' }, S.save );
		f.cancel = make( 'button', { type: 'button', class: 'wpbun-form-panel__cancel' }, S.cancel );
		f.panel.appendChild( f.save );
		f.panel.appendChild( f.cancel );
		f.card.style.position = f.card.style.position || 'relative';
		f.card.appendChild( f.open );
		f.card.appendChild( f.panel );
		panelEvents( f );
	}

	var style = document.createElement( 'style' );
	style.textContent = '.wpbun-form-panel__open{position:absolute;top:12px;right:12px;z-index:5;padding:6px 12px;border:1px solid #1d2327;border-radius:6px;background:#fff;color:#1d2327;font:500 13px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;cursor:pointer}'
		+ '.wpbun-form-panel{position:absolute;top:52px;right:12px;z-index:6;width:min(320px,calc(100% - 24px));padding:16px;border:1px solid #c3c4c7;border-radius:8px;background:#fff;color:#1d2327;box-shadow:0 8px 24px rgba(0,0,0,.15);font:400 14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}'
		+ '.wpbun-form-panel[hidden]{display:none}.wpbun-form-panel p{margin:0 0 8px}.wpbun-form-panel__title{font-weight:600}.wpbun-form-panel__help{color:#50575e;font-size:13px}'
		+ '.wpbun-form-panel__table{width:100%;margin:0 0 12px;border-collapse:collapse}.wpbun-form-panel__table th,.wpbun-form-panel__table td{padding:4px;text-align:left;font-size:13px}.wpbun-form-panel__table td{text-align:center}'
		+ '.wpbun-form-panel__save,.wpbun-form-panel__cancel{margin-right:8px;padding:6px 12px;border:1px solid #2271b1;border-radius:6px;font:500 13px/1.4 inherit;cursor:pointer}.wpbun-form-panel__save{background:#2271b1;color:#fff}.wpbun-form-panel__cancel{background:#fff;color:#2271b1}'
		+ '.wpbun-form-panel__error{color:#b32d2e}.wpbun-form-panel button:focus-visible{outline:2px solid #2271b1;outline-offset:2px}';
	document.head.appendChild( style );

	function start() {
		Array.prototype.forEach.call( document.querySelectorAll( 'form[data-wpbun-form-settings]' ), setUp );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
