	// ------------------------------------------------------------------ errors

	function setError( name, sentence ) {
		var place = root.querySelector( '[data-error-for="' + name + '"]' );
		if ( place ) {
			place.textContent = sentence || '';
			show( place, Boolean( sentence ) );
		}
		all( form, '[name="' + name + '"]' ).forEach( function ( input ) {
			if ( input.type === 'hidden' ) {
				return;
			}
			if ( sentence ) {
				input.setAttribute( 'aria-invalid', 'true' );
				if ( place && input.type !== 'radio' ) {
					input.setAttribute( 'aria-errormessage', place.id );
				}
			} else {
				input.removeAttribute( 'aria-invalid' );
				input.removeAttribute( 'aria-errormessage' );
			}
		} );
	}

	function focusFirstError( where ) {
		var place = all( where, '.wwz-error' ).filter( function ( node ) {
			return ! node.hidden;
		} )[ 0 ];
		if ( ! place ) {
			return;
		}
		var name = place.getAttribute( 'data-error-for' );
		var names = { logo: 'logo_mode' };
		var target = name === 'reference' ? where.querySelector( '[data-reference-file]' ) : name === 'design' ? where.querySelector( '.wwz-tpl__pick[tabindex="0"]' ) : name.indexOf( 'business' ) === 0 ? kindSelect : where.querySelector( '[name="' + ( names[ name ] || name ) + '"]:not([type="hidden"])' );
		// A select shown as a dropdown: its button takes the focus.
		if ( target && target.hidden && target.id && document.getElementById( target.id + '-picker' ) ) {
			target = document.getElementById( target.id + '-picker' );
		}
		if ( target && target.focus ) {
			target.focus();
		}
	}

	function setFormError( sentence ) {
		formError.querySelector( 'span' ).textContent = sentence || '';
		show( formError, Boolean( sentence ) );
	}

