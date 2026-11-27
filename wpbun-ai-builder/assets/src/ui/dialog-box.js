// ---------------------------------------------------------------------- ui/dialog-box: a hidden box as the shell of a question

var uiDialogBox = ( function () {
	/** A hidden box of the page as the shell of ask(): shown and hidden; Escape says no. */
	function shell( box ) {
		return {
			hideEmptyText: false,
			open: function () {
				box.hidden = false;
			},
			close: function () {
				box.hidden = true;
			},
			watch: function ( dismiss ) {
				function onKey( event ) {
					if ( event.key === 'Escape' ) {
						event.preventDefault();
						dismiss();
					}
				}
				box.addEventListener( 'keydown', onKey );
				return function () {
					box.removeEventListener( 'keydown', onKey );
				};
			},
		};
	}

	return { shell: shell };
} )();

