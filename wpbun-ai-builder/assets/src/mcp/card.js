// ---------------------------------------------------------------------- mcp: the screen MCP

/*
 * The screen is drawn by the site (includes/mcp/views/card*.php). A button sends its action to the screen's REST
 * route, and the answer is the screen drawn again, which takes the place of the one shown. A button with
 * `data-ask-title` asks first, in the screen's dialog. What changed is said in the screen's live line.
 */
var mcpCard = ( function () {
	var config = window.wpbunAiBuilderMcp || null;
	var root = document.querySelector( '[data-wpbun-mcp]' );
	var live = document.querySelector( '[data-mcp-live]' );
	var dialog = document.querySelector( '[data-mcp-ask]' );
	var KEEP = 'wpbunConnectApp';
	var shown = 'code';

	function all( selector ) {
		return Array.prototype.slice.call( root.querySelectorAll( selector ) );
	}

	/* The live line: empty first, so the same words are said again. */
	function say( text ) {
		if ( ! live ) {
			return;
		}
		live.textContent = '';
		window.setTimeout( function () {
			live.textContent = text;
		}, 60 );
	}

	function remembered() {
		try {
			return window.localStorage.getItem( KEEP ) || '';
		} catch ( e ) {
			return '';
		}
	}

	/* One app's steps at a time. Without this script the tiles are hidden and every app's steps are shown. */
	function pick( app, keep ) {
		var tiles = all( '[data-mcp-app]' );
		if ( ! tiles.length ) {
			return;
		}
		if ( ! tiles.some( function ( tile ) {
			return tile.value === app;
		} ) ) {
			app = 'code';
		}
		shown = app;
		all( '[data-mcp-pick]' ).forEach( function ( card ) {
			card.hidden = false;
		} );
		all( '[data-mcp-steps]' ).forEach( function ( card ) {
			card.setAttribute( 'data-picked', app );
		} );
		tiles.forEach( function ( tile ) {
			tile.checked = tile.value === app;
			// The tile is the app's choice row: white with the brand border when picked.
			tile.closest( 'label' ).setAttribute( 'data-picked', tile.checked ? 'true' : 'false' );
		} );
		all( '[data-mcp-panel]' ).forEach( function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-mcp-panel' ) !== app;
		} );
		if ( keep ) {
			try {
				window.localStorage.setItem( KEEP, app );
			} catch ( e ) {}
		}
	}

	function body( button ) {
		var what = button.getAttribute( 'data-mcp' );
		if ( what === 'switch' ) {
			return { on: button.getAttribute( 'data-on' ) === '1' };
		}
		if ( what === 'token' ) {
			return {
				scopes: all( '[data-mcp-scope][aria-checked="true"]' ).map( function ( item ) {
					return item.getAttribute( 'data-mcp-scope' );
				} ),
			};
		}
		if ( what === 'publish' ) {
			return { id: button.getAttribute( 'data-id' ), may: button.getAttribute( 'data-may' ) === '1' };
		}
		return { id: button.getAttribute( 'data-id' ) || '' };
	}

	/* The same control after the screen is drawn again, so the focus stays where the owner was. */
	function again( button ) {
		var what = button.getAttribute( 'data-mcp' );
		var key = button.getAttribute( 'data-key' ) || button.getAttribute( 'data-id' );
		var found = all( '[data-mcp="' + what + '"]' ).filter( function ( other ) {
			return ! key || ( other.getAttribute( 'data-key' ) || other.getAttribute( 'data-id' ) ) === key;
		} )[ 0 ];
		return found || null;
	}

	/* Put the answer in place, keep the app shown, and say what happened. */
	function drawn( html, button ) {
		var focus;
		root.innerHTML = html;
		pick( shown, false );
		var made = root.querySelector( '[data-mcp-made]' );
		var words = root.querySelector( '[data-mcp-message]' ) || root.querySelector( '[data-mcp-said]' ) || ( made ? root.querySelector( '[data-mcp-made-note]' ) : null );
		if ( made ) {
			focus = root.querySelector( '#wbm-token-title' );
		} else {
			focus = again( button ) || root.querySelector( '#wbm-state-title' );
		}
		if ( focus ) {
			if ( ! focus.matches( 'button, a, input' ) ) {
				focus.setAttribute( 'tabindex', '-1' );
			}
			focus.focus();
		}
		if ( words ) {
			say( words.textContent.replace( /\s+/g, ' ' ).trim() );
		}
	}

	function send( button, extra ) {
		var what = button.getAttribute( 'data-mcp' );
		button.disabled = true;
		button.setAttribute( 'aria-busy', 'true' );
		uiRest.rest( { url: config.rest + '/' + what, method: 'POST', nonce: config.nonce, body: extra || body( button ), accept: true } ).then( function ( answer ) {
			if ( answer.ok && answer.data && typeof answer.data.html === 'string' ) {
				// The site's own markup, escaped where it was drawn.
				drawn( answer.data.html, button );
				return;
			}
			button.disabled = false;
			button.removeAttribute( 'aria-busy' );
			say( answer.data && answer.data.message ? answer.data.message : config.failed );
		}, function () {
			button.disabled = false;
			button.removeAttribute( 'aria-busy' );
			say( config.failed );
		} );
	}

	/* The self-test: this browser asks for the sign-in document the way an app would, then the site says what it means. */
	function probe( button ) {
		button.disabled = true;
		button.setAttribute( 'aria-busy', 'true' );
		window.fetch( config.probe, { credentials: 'omit', redirect: 'manual' } ).then( function ( answer ) {
			return answer.json();
		} ).then( function ( data ) {
			return !! data && data.resource === config.mcp;
		}, function () {
			return false;
		} ).then( function ( found ) {
			send( button, { found: found } );
		} );
	}

	/* Ask first when the button says so. Resolves true to go on. */
	function ask( button ) {
		var title = button.getAttribute( 'data-ask-title' );
		if ( ! title ) {
			return Promise.resolve( true );
		}
		if ( ! dialog ) {
			return Promise.resolve( window.confirm( title + '\n\n' + ( button.getAttribute( 'data-ask-text' ) || '' ) ) );
		}
		var yes = dialog.querySelector( '[data-mcp-ask-yes]' );
		var no = dialog.querySelector( '[data-mcp-ask-no]' );
		yes.className = uiTw.button( button.getAttribute( 'data-ask-plain' ) ? 'primary' : 'danger' );
		// The safe choice has the focus first, as in the app's confirm dialogs.
		return uiDialog.ask( {
			title: dialog.querySelector( '#wbm-ask-title' ),
			text: dialog.querySelector( '#wbm-ask-text' ),
			yes: yes,
			no: no,
			focus: no,
		}, {
			title: title,
			text: button.getAttribute( 'data-ask-text' ) || '',
			yes: button.getAttribute( 'data-ask-yes' ) || title,
		}, uiDialogNative.shell( dialog, true ) );
	}

	function copy( button ) {
		var text = button.parentNode.querySelector( '[data-mcp-text]' );
		if ( ! text ) {
			return;
		}
		var done = function () {
			var was = button.textContent;
			button.textContent = config.copied;
			say( config.said );
			window.setTimeout( function () {
				button.textContent = was;
			}, 2000 );
		};
		if ( ! window.navigator.clipboard ) {
			say( config.nocopy );
			return;
		}
		window.navigator.clipboard.writeText( text.textContent ).then( done, function () {
			say( config.nocopy );
		} );
	}

	function click( event ) {
		var flip = event.target.closest( '[data-mcp-scope]' );
		if ( flip && root.contains( flip ) && ! flip.disabled ) {
			flip.setAttribute( 'aria-checked', flip.getAttribute( 'aria-checked' ) === 'true' ? 'false' : 'true' );
			return;
		}
		var button = event.target.closest( '[data-mcp]' );
		if ( ! button || ! root.contains( button ) || button.disabled ) {
			return;
		}
		var what = button.getAttribute( 'data-mcp' );
		if ( what === 'copy' ) {
			copy( button );
		} else if ( what === 'test' ) {
			probe( button );
		} else {
			ask( button ).then( function ( yes ) {
				if ( yes === true ) {
					send( button );
				}
			} );
		}
	}

	function boot() {
		if ( ! config || ! root ) {
			return;
		}
		pick( remembered() || 'code', false );
		root.addEventListener( 'click', click );
		root.addEventListener( 'change', function ( event ) {
			if ( event.target.matches( '[data-mcp-app]' ) && event.target.checked ) {
				pick( event.target.value, true );
			}
		} );
	}

	return { boot: boot };
} )();

mcpCard.boot();
