	// ------------------------------------------------------------------ problems next to their field

	/** Shows or clears the sentence under a field and marks the field for screen readers. */
	function setError( root, name, sentence ) {
		var place = root.querySelector( '[data-error-for="' + name + '"]' );
		if ( place ) {
			place.textContent = sentence || '';
			show( place, Boolean( sentence ) );
		}
		all( root, '[name="' + name + '"]' ).forEach( function ( input ) {
			if ( sentence ) {
				input.setAttribute( 'aria-invalid', 'true' );
				if ( place && place.id && input.type !== 'radio' ) {
					input.setAttribute( 'aria-errormessage', place.id );
				}
			} else {
				input.removeAttribute( 'aria-invalid' );
				input.removeAttribute( 'aria-errormessage' );
			}
		} );
	}

	/** Puts the focus on the field of the first problem shown inside a root. */
	function focusFirstError( root ) {
		var place = all( root, '[data-error-for], [data-social-error]' ).filter( function ( node ) {
			return ! node.hidden;
		} )[ 0 ];
		if ( ! place ) {
			return;
		}
		var target = null;
		if ( place.hasAttribute( 'data-social-error' ) ) {
			target = place.parentNode.querySelector( '[data-social-url]' );
		} else {
			var name = place.getAttribute( 'data-error-for' );
			var names = { business: 'business_pick', business_type: 'business_pick', business_other: 'business_pick', logo: 'logo_mode', social_count: 'social_url[]' };
			target = root.querySelector( '[name="' + ( names[ name ] || name ) + '"]:not([type="hidden"])' );
		}
		if ( target && target.focus ) {
			target.focus();
		}
	}

