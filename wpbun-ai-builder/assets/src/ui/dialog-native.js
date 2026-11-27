// ---------------------------------------------------------------------- ui/dialog-native: a <dialog> as the shell of a question

var uiDialogNative = ( function () {
	/**
	 * A <dialog> of the page as the shell of ask(): opened as a modal. Escape says no, and so does anything else
	 * that closes it; a click on the backdrop says no unless `keepOnBackdrop`.
	 */
	function shell( dialog, keepOnBackdrop ) {
		return {
			hideEmptyText: true,
			open: function () {
				if ( dialog.showModal ) {
					dialog.showModal();
				} else {
					dialog.setAttribute( 'open', '' );
				}
			},
			close: function () {
				if ( dialog.open && dialog.close ) {
					dialog.close();
				} else {
					dialog.removeAttribute( 'open' );
				}
			},
			watch: function ( dismiss ) {
				function onCancel( event ) {
					event.preventDefault();
					dismiss();
				}
				function onBackdrop( event ) {
					if ( event.target === dialog && ! keepOnBackdrop ) {
						dismiss();
					}
				}
				dialog.addEventListener( 'cancel', onCancel );
				dialog.addEventListener( 'close', dismiss );
				dialog.addEventListener( 'click', onBackdrop );
				return function () {
					dialog.removeEventListener( 'cancel', onCancel );
					dialog.removeEventListener( 'close', dismiss );
					dialog.removeEventListener( 'click', onBackdrop );
				};
			},
		};
	}

	return { shell: shell };
} )();

