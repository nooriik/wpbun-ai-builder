/*
 * WPBun AI Builder > Popups: Add new opens the designs in a dialog (Esc, the close button or a click beside it close
 * it), a row's ⋮ menu closes on Esc or a click elsewhere, and Move to Trash asks first (ui/confirm-tw). Everything else is a plain
 * form sent to admin-post.php.
 */
var wbpRoot = document.getElementById( 'wpbun-popups' );
if ( wbpRoot ) {
	var wbpDialog = wbpRoot.querySelector( '[data-wbp-designs]' );
	var wbpOpener = null;
	var wbpMenus = wbpRoot.querySelectorAll( '[data-wbp-menu]' );
	wbpRoot.querySelectorAll( '[data-wbp-add]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			if ( ! wbpDialog || typeof wbpDialog.showModal !== 'function' ) {
				return;
			}
			wbpOpener = button;
			wbpDialog.showModal();
			var title = wbpDialog.querySelector( '[data-wbp-title]' );
			if ( title ) {
				title.focus();
			}
		} );
	} );
	if ( wbpDialog ) {
		wbpDialog.querySelector( '[data-wbp-close]' ).addEventListener( 'click', function () {
			wbpDialog.close();
		} );
		wbpDialog.addEventListener( 'click', function ( event ) {
			if ( event.target === wbpDialog ) {
				wbpDialog.close();
			}
		} );
		wbpDialog.addEventListener( 'close', function () {
			if ( wbpOpener ) {
				wbpOpener.focus();
			}
		} );
	}
	// One row menu open at a time; a click outside it or Esc closes it.
	wbpMenus.forEach( function ( menu ) {
		menu.addEventListener( 'toggle', function () {
			if ( menu.open ) {
				wbpMenus.forEach( function ( other ) {
					if ( other !== menu ) {
						other.open = false;
					}
				} );
			}
		} );
	} );
	document.addEventListener( 'click', function ( event ) {
		wbpMenus.forEach( function ( menu ) {
			if ( menu.open && ! menu.contains( event.target ) ) {
				menu.open = false;
			}
		} );
	} );
	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' !== event.key ) {
			return;
		}
		wbpMenus.forEach( function ( menu ) {
			if ( menu.open ) {
				menu.open = false;
				menu.querySelector( 'summary' ).focus();
			}
		} );
	} );
	// Move to Trash asks first, in the app's confirm Modal; the words come from the button, in the page's language.
	wbpRoot.querySelectorAll( '[data-wbp-trash]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			var button = form.querySelector( 'button[data-confirm-title]' );
			event.preventDefault();
			form.closest( 'details' ).open = false;
			uiConfirmTw.ask( wbpRoot, {
				title: button.getAttribute( 'data-confirm-title' ),
				text: button.getAttribute( 'data-confirm-text' ),
				yes: button.getAttribute( 'data-confirm-yes' ),
				no: button.getAttribute( 'data-confirm-no' ),
			} ).then( function ( yes ) {
				if ( yes ) {
					form.submit();
				}
			} );
		} );
	} );
}
