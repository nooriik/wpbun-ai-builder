	// ------------------------------------------------------------------ the confirm dialog (the app's Modal)

	function confirmFirst( opts ) {
		return uiConfirmTw.ask( document.getElementById( 'wpbun-settings' ), { title: opts.title, text: opts.text, yes: opts.yes, no: __( 'Cancel', D ) } );
	}
