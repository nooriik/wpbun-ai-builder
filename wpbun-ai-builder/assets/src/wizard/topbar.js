	// ------------------------------------------------------------------ the top bar

	all( root, '[data-steps] [data-go]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			if ( ! button.disabled ) {
				go( button.getAttribute( 'data-go' ), true );
			}
		} );
	} );

	// "Exit" and "Skip, I'll set up later": the answers are kept first.
	all( root, '[data-exit], [data-later]' ).forEach( function ( link ) {
		link.addEventListener( 'click', function () {
			if ( ! building ) {
				save( true );
			}
		} );
	} );

