	// ------------------------------------------------------------------ a. Welcome

	all( root, '[data-start]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var start = button.getAttribute( 'data-start' );
			// Round 9: Start from a design is the clean design too, with a screenshot in place of the colours.
			// Round 10: Start from a website is the clean design as well, with the business read from the owner's link.
			var clean = start === 'design' || start === 'website';
			// Round 11: Start from a website needs no connection: this site and this browser copy the pages.
			if ( start === 'design' && ! cfg.aiReady ) {
				return;
			}
			setStart( start );
			start = clean ? 'scratch' : start;
			path = start === 'scratch' ? 'scratch' : start === 'ai' && cfg.aiReady ? 'ai' : 'template';
			if ( path !== 'scratch' ) {
				// The clean design is never a template the owner picked.
				if ( designInput.value === SCRATCH ) {
					designInput.value = '';
					pagesOff = [];
				}
				go( order()[ 1 ], true );
				return;
			}
			// Start from scratch: the clean design, downloaded first when this site does not have it.
			button.setAttribute( 'aria-busy', 'true' );
			useScratch().then( function ( ok ) {
				button.removeAttribute( 'aria-busy' );
				if ( ok ) {
					go( order()[ 1 ], true );
				}
			} );
		} );
	} );
	show( root.querySelector( '[data-built-note]' ), Boolean( cfg.built ) );

