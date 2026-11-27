// ---------------------------------------------------------------------- messages-screen/inbox: Submissions

/*
 * The list of submissions (WPBun_AI_Builder_Messages_Inbox): the box that ticks every row, a line when Apply has
 * nothing ticked or no action, the app's confirm Modal before Delete permanently, and one row menu open at a time.
 * The words come from the page ([data-wbm-words]). Hooks: data-wbm-*.
 */
var wbmRoot = document.querySelector( '[data-wbm-root]' );

if ( wbmRoot ) {
	( function () {
		var form = wbmRoot.querySelector( '[data-wbm-bulk]' );
		var all = wbmRoot.querySelector( '[data-wbm-all]' );
		var words = wbmRoot.querySelector( '[data-wbm-words]' );
		var said = wbmRoot.querySelector( '[data-wbm-said]' );
		var sure = false;

		function picks() {
			return Array.prototype.slice.call( wbmRoot.querySelectorAll( '[data-wbm-pick]' ) );
		}

		function sync() {
			var on = picks().filter( function ( box ) {
				return box.checked;
			} ).length;
			all.checked = on > 0 && on === picks().length;
			all.indeterminate = on > 0 && on < picks().length;
		}

		if ( form && all ) {
			all.addEventListener( 'change', function () {
				picks().forEach( function ( box ) {
					box.checked = all.checked;
				} );
			} );
			picks().forEach( function ( box ) {
				box.addEventListener( 'change', sync );
			} );
			form.addEventListener( 'submit', function ( event ) {
				var action = form.querySelector( '[data-wbm-do]' ).value;
				var ticked = picks().some( function ( box ) {
					return box.checked;
				} );
				said.textContent = '';
				if ( ! action || ! ticked ) {
					event.preventDefault();
					said.textContent = words.getAttribute( action ? 'data-wbm-none' : 'data-wbm-pick' );
					return;
				}
				if ( action !== 'delete' || sure ) {
					return;
				}
				event.preventDefault();
				uiConfirmTw.ask( wbmRoot, {
					title: words.getAttribute( 'data-wbm-confirm-title' ),
					text: words.getAttribute( 'data-wbm-confirm-text' ),
					yes: words.getAttribute( 'data-wbm-confirm-yes' ),
					no: words.getAttribute( 'data-wbm-confirm-no' ),
				} ).then( function ( yes ) {
					if ( yes ) {
						sure = true;
						form.submit();
					}
				} );
			} );
		}

		wbmRoot.addEventListener( 'toggle', function ( event ) {
			if ( ! event.target.matches( '[data-wbm-menu]' ) || ! event.target.open ) {
				return;
			}
			wbmRoot.querySelectorAll( '[data-wbm-menu][open]' ).forEach( function ( menu ) {
				if ( menu !== event.target ) {
					menu.open = false;
				}
			} );
		}, true );
	} )();
}
