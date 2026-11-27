	function boot() {
		var flow = document.getElementById( 'wpbun-ai-flow' );
		var status = document.getElementById( 'wpbun-ai-status' );
		if ( flow ) {
			initFlow( flow );
		}
		if ( status ) {
			initStatus( status );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
