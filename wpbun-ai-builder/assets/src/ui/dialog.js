// ---------------------------------------------------------------------- ui/dialog: a question

var uiDialog = ( function () {
	/** The words of a question put into the parts of a dialog. A dialog may have no second choice and no list. */
	function fill( parts, options, shell ) {
		parts.title.textContent = options.title;
		if ( parts.other ) {
			parts.other.textContent = options.other || '';
			parts.other.hidden = ! options.other;
		}
		parts.text.textContent = options.text || '';
		if ( shell.hideEmptyText ) {
			parts.text.hidden = ! options.text;
		}
		if ( parts.list ) {
			parts.list.textContent = '';
			( options.items || [] ).forEach( function ( item ) {
				var line = document.createElement( 'li' );
				line.textContent = item;
				parts.list.appendChild( line );
			} );
			parts.list.hidden = ( options.items || [] ).length === 0;
		}
		parts.yes.textContent = options.yes;
		if ( options.no !== undefined ) {
			parts.no.textContent = options.no;
		}
	}

	/**
	 * Asks a yes or no question in a dialog the page already has. Resolves true for yes; false for no and for what
	 * the shell takes as no (Escape, the backdrop); 'other' for the second choice, when `options.other` names one.
	 * The focus goes to the title (or to `parts.focus`), and back to where it was.
	 *
	 * @param {{title: Element, text: Element, list: ?Element, yes: Element, no: Element, other: ?Element, focus: ?Element}} parts
	 * @param {{title: string, text: ?string, items: ?string[], yes: string, no: string, other: ?string}} options
	 * @param {{open: Function, close: Function, watch: Function, hideEmptyText: boolean}} shell The shell of ui/dialog-native or of ui/dialog-box.
	 */
	function ask( parts, options, shell ) {
		return new Promise( function ( resolve ) {
			var opener = document.activeElement;
			var stop = null;
			fill( parts, options, shell );

			function finish( answer ) {
				parts.yes.removeEventListener( 'click', onYes );
				parts.no.removeEventListener( 'click', onNo );
				if ( parts.other ) {
					parts.other.removeEventListener( 'click', onOther );
				}
				stop();
				shell.close();
				if ( opener && opener.focus && document.body.contains( opener ) ) {
					opener.focus();
				}
				resolve( answer );
			}
			function onYes() {
				finish( true );
			}
			function onNo() {
				finish( false );
			}
			function onOther() {
				finish( 'other' );
			}
			parts.yes.addEventListener( 'click', onYes );
			parts.no.addEventListener( 'click', onNo );
			if ( parts.other ) {
				parts.other.addEventListener( 'click', onOther );
			}
			stop = shell.watch( onNo );
			shell.open();
			( parts.focus || parts.title ).focus();
		} );
	}

	return { ask: ask };
} )();

