	// ------------------------------------------------------------------ events of the form

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
	} );
	form.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Enter' && event.target.tagName === 'INPUT' && [ 'text', 'email', 'tel', 'url' ].indexOf( event.target.type ) !== -1 ) {
			event.preventDefault();
			next();
		}
	} );
	form.addEventListener( 'click', function ( event ) {
		var target = event.target.closest ? event.target.closest( 'button' ) : null;
		if ( ! target || busy ) {
			return;
		}
		if ( target.hasAttribute( 'data-next' ) || target.hasAttribute( 'data-build' ) ) {
			next();
		} else if ( target.hasAttribute( 'data-back' ) ) {
			back();
		}
	} );
	form.addEventListener( 'input', function ( event ) {
		if ( event.target.name && event.target.name !== 'design' ) {
			save( false );
		}
	} );
	form.addEventListener( 'change', function () {
		save( false );
	} );

