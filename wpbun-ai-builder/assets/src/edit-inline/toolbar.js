	// ------------------------------------------------------------------ the toolbar

	var host = null;
	var bar = null;
	var ui = {};
	var barOpen = false;
	var pending = null;
	var placing = 0;
	// The selection the toolbar was put away over with Escape: it stays away until the selection is another one.
	var putAway = null;
	var mac = /Mac|iPhone|iPad/.test( navigator.platform || '' );

	var ICONS = {
		bold: '<path d="M6 12h9a4 4 0 0 1 0 8H7a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h7a4 4 0 0 1 0 8"/>',
		italic: '<line x1="19" x2="10" y1="4" y2="4"/><line x1="14" x2="5" y1="20" y2="20"/><line x1="15" x2="9" y1="4" y2="20"/>',
		link: '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		unlink: '<path d="m18.84 12.25 1.72-1.71h-.02a5.004 5.004 0 0 0-.12-7.07 5.006 5.006 0 0 0-6.95 0l-1.72 1.71"/><path d="m5.17 11.75-1.71 1.71a5.004 5.004 0 0 0 .12 7.07 5.006 5.006 0 0 0 6.95 0l1.71-1.71"/><line x1="8" x2="8" y1="2" y2="5"/><line x1="2" x2="5" y1="8" y2="8"/><line x1="16" x2="16" y1="19" y2="22"/><line x1="19" x2="22" y1="16" y2="16"/>',
		back: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		// WPBun's AI mark (resources/js/Components/Builder/AiBuilderTag.jsx, AiBuilderIcon): three filled four-point
		// sparks, one large and two small, the mark the app uses for its AI. Filled, not drawn in lines, so the
		// one button that costs AI credits does not look like the free tools beside it.
		ai: '<path d="M9.5 4.5c.5 3.9 2.6 6 6.5 6.5v1c-3.9.5-6 2.6-6.5 6.5h-1c-.5-3.9-2.6-6-6.5-6.5v-1c3.9-.5 6-2.6 6.5-6.5z"/><path d="M18.25 1.5c.25 2 1.25 3 3.25 3.25v.5c-2 .25-3 1.25-3.25 3.25h-.5c-.25-2-1.25-3-3.25-3.25v-.5c2-.25 3-1.25 3.25-3.25z"/><path d="M18.7 16c.2 1.5.8 2.1 2.3 2.3v.4c-1.5.2-2.1.8-2.3 2.3h-.4c-.2-1.5-.8-2.1-2.3-2.3v-.4c1.5-.2 2.1-.8 2.3-2.3z"/>',
	};

	var BAR_CSS = [
		':host { all: initial; }',
		'* { box-sizing: border-box; }',
		'[hidden] { display: none !important; }',
		'.bar { display: block; width: max-content; max-width: calc(100vw - 16px); padding: 4px; background: #1f1f1f; border: 1px solid rgba(255,255,255,.12); border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,.3); color: rgba(255,255,255,.93); font: 400 13px/1.3 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; text-align: left; -webkit-font-smoothing: antialiased; user-select: none; -webkit-user-select: none; }',
		'.row { display: flex; align-items: center; gap: 2px; }',
		'button { margin: 0; padding: 0; border: 0; border-radius: 6px; background: transparent; color: inherit; font: inherit; cursor: pointer; }',
		'button.icon { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 32px; height: 32px; }',
		'button.text { flex: none; height: 32px; padding: 0 12px; font-weight: 500; background: rgba(255,255,255,.1); }',
		'button.ai { color: #c4b5fd; }',
		'button.ai svg { fill: currentColor; stroke: none; }',
		'button:hover { background: rgba(255,255,255,.1); }',
		'button.text:hover, button:active, button[aria-pressed="true"], button[aria-expanded="true"] { background: rgba(255,255,255,.15); }',
		'button:focus { outline: none; }',
		'button:focus-visible { outline: 2px solid #3D8BD9; outline-offset: -2px; }',
		'svg { display: block; width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; pointer-events: none; }',
		'.sep { flex: none; width: 1px; height: 16px; margin: 0 4px; background: rgba(255,255,255,.12); }',
		'label { flex: none; padding: 0 8px 0 6px; color: rgba(255,255,255,.57); }',
		'input { flex: 1 1 auto; width: 232px; min-width: 0; height: 32px; margin: 0 2px 0 0; padding: 0 8px; border: 1px solid rgba(255,255,255,.12); border-radius: 6px; background: rgba(255,255,255,.06); color: inherit; font: inherit; font-size: 14px; }',
		'input::placeholder { color: rgba(255,255,255,.4); }',
		'input:focus { outline: 2px solid #3D8BD9; outline-offset: -1px; }',
		'.error { margin: 6px 6px 2px; max-width: 360px; color: #ffb4a8; line-height: 1.4; }',
	].join( '\n' );

	function button( name, label, title, kind ) {
		var node = document.createElement( 'button' );
		node.type = 'button';
		node.className = kind;
		node.setAttribute( 'data-do', name );
		node.setAttribute( 'aria-label', label );
		node.title = title || label;
		if ( kind === 'icon' ) {
			node.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + ICONS[ name ] + '</svg>';
		} else {
			node.textContent = label;
		}
		return node;
	}

	/** The first row: bold, italic, link and "Ask AI". */
	function buildTools() {
		var key = mac ? 'Cmd+' : 'Ctrl+';
		ui.tools = document.createElement( 'div' );
		ui.tools.className = 'row tools';
		ui.bold = button( 'bold', word( 'bold' ), word( 'bold' ) + ' (' + key + 'B)', 'icon' );
		ui.italic = button( 'italic', word( 'italic' ), word( 'italic' ) + ' (' + key + 'I)', 'icon' );
		ui.sep = document.createElement( 'span' );
		ui.sep.className = 'sep';
		ui.sep.setAttribute( 'aria-hidden', 'true' );
		ui.link = button( 'link', word( 'link' ), word( 'link' ) + ' (' + key + 'K)', 'icon' );
		ui.link.setAttribute( 'aria-expanded', 'false' );
		ui.sepAi = document.createElement( 'span' );
		ui.sepAi.className = 'sep';
		ui.sepAi.setAttribute( 'aria-hidden', 'true' );
		ui.ai = button( 'ai', word( 'ask_ai' ), word( 'ask_ai' ), 'icon' );
		ui.ai.classList.add( 'ai' );
		[ ui.bold, ui.italic, ui.sep, ui.link, ui.sepAi, ui.ai ].forEach( function ( node ) {
			ui.tools.appendChild( node );
		} );
	}

	/** The second row, for a link: its address, Apply, Remove and Back; and the line for what is wrong with it. */
	function buildLinkPanel() {
		ui.panel = document.createElement( 'div' );
		ui.panel.className = 'row panel';
		ui.panel.hidden = true;
		ui.label = document.createElement( 'label' );
		ui.label.setAttribute( 'for', 'wpbun-address' );
		ui.label.textContent = word( 'address' );
		ui.input = document.createElement( 'input' );
		ui.input.id = 'wpbun-address';
		ui.input.type = 'text';
		ui.input.setAttribute( 'inputmode', 'url' );
		ui.input.setAttribute( 'placeholder', 'https://' );
		ui.input.setAttribute( 'autocomplete', 'off' );
		ui.input.setAttribute( 'autocapitalize', 'off' );
		ui.input.setAttribute( 'spellcheck', 'false' );
		ui.input.setAttribute( 'aria-describedby', 'wpbun-address-error' );
		ui.apply = button( 'apply', word( 'apply' ), '', 'text' );
		ui.remove = button( 'unlink', word( 'remove_link' ), '', 'icon' );
		ui.back = button( 'back', word( 'back' ), '', 'icon' );
		[ ui.label, ui.input, ui.apply, ui.remove, ui.back ].forEach( function ( node ) {
			ui.panel.appendChild( node );
		} );
		ui.error = document.createElement( 'div' );
		ui.error.id = 'wpbun-address-error';
		ui.error.className = 'error';
		ui.error.setAttribute( 'role', 'alert' );
		ui.error.hidden = true;
	}

	function barEvents() {
		// A click on the toolbar must not take the caret out of the text; only the address field takes the focus.
		bar.addEventListener( 'mousedown', function ( event ) {
			if ( event.target !== ui.input ) {
				event.preventDefault();
			}
			event.stopPropagation();
		} );
		bar.addEventListener( 'click', function ( event ) {
			event.stopPropagation();
			var pressed = event.target.closest ? event.target.closest( 'button' ) : null;
			if ( pressed ) {
				act( pressed.getAttribute( 'data-do' ) );
			}
		} );
		bar.addEventListener( 'keydown', barKey );
		[ 'keyup', 'keypress', 'input', 'paste', 'mouseup', 'pointerdown', 'pointerup' ].forEach( function ( name ) {
			bar.addEventListener( name, function ( event ) {
				event.stopPropagation();
			} );
		} );
		ui.input.addEventListener( 'input', function () {
			fail( '' );
		} );
		// Focus that leaves the toolbar for anything but the text ends the edit, as leaving the text does.
		host.addEventListener( 'focusout', function () {
			window.setTimeout( function () {
				if ( active && document.activeElement !== ( active.host || active.el ) && document.activeElement !== host ) {
					leave();
				}
			}, 0 );
		} );
	}

	function build() {
		host = document.createElement( 'div' );
		host.id = 'wpbun-inline-toolbar';
		// The site's styles could reach this one element; inline and important, they cannot change it.
		[ [ 'all', 'initial' ], [ 'position', 'fixed' ], [ 'z-index', '2147483646' ], [ 'left', '0' ], [ 'top', '0' ], [ 'display', 'none' ] ].forEach( function ( pair ) {
			host.style.setProperty( pair[ 0 ], pair[ 1 ], 'important' );
		} );
		var root = host.attachShadow( { mode: 'open' } );
		var style = document.createElement( 'style' );
		style.textContent = BAR_CSS;
		root.appendChild( style );

		bar = document.createElement( 'div' );
		bar.className = 'bar';
		bar.setAttribute( 'role', 'toolbar' );
		bar.setAttribute( 'aria-label', word( 'toolbar' ) );
		bar.setAttribute( 'aria-orientation', 'horizontal' );

		buildTools();
		buildLinkPanel();

		bar.appendChild( ui.tools );
		bar.appendChild( ui.panel );
		bar.appendChild( ui.error );
		root.appendChild( bar );

		barEvents();
		// Under <html>, not <body>: a transform or a filter on the body would move a fixed element with the page.
		document.documentElement.appendChild( host );
	}

	/*
	 * A picture has no words to type over; a click on it shows the same bar with the one thing that applies:
	 * "Edit with AI".
	 */
	var shot = null;

