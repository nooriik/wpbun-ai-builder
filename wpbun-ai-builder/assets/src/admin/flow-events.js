	// -------------------------------------------------------------- events

	function initFlowEvents() {
		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
		} );
		form.addEventListener( 'keydown', function ( event ) {
			// Enter in a one-line field goes on, as Continue does; it never sends the form.
			if ( event.key === 'Enter' && event.target.tagName === 'INPUT' && [ 'text', 'email', 'tel', 'url', 'search' ].indexOf( event.target.type ) !== -1 ) {
				event.preventDefault();
				if ( event.target.type !== 'search' && current !== 'review' ) {
					next();
				}
			}
		} );
		form.addEventListener( 'click', flowClick );
		initFlowFieldEvents();
		nav.addEventListener( 'click', flowNavClick );

		nameCountries();
		syncBusiness();
		syncLanguage();
		syncSocial();
		go( current, false );
	}

	/** A button of the form: Continue, Back, Skip, Build, and the rows of the social links. */
	function flowClick( event ) {
		var target = event.target.closest ? event.target.closest( 'button' ) : null;
		if ( ! target || busy ) {
			return;
		}
		if ( target.hasAttribute( 'data-next' ) ) {
			next();
		} else if ( target.hasAttribute( 'data-back' ) ) {
			setFormError( '' );
			go( order[ Math.max( 0, order.indexOf( current ) - 1 ) ], true );
		} else if ( target.hasAttribute( 'data-skip' ) ) {
			if ( current === 'contact' ) {
				clearContact();
			} else if ( current === 'brand' ) {
				brand.reset();
			}
			go( order[ order.indexOf( current ) + 1 ], true );
		} else if ( target.hasAttribute( 'data-build' ) ) {
			startBuild( false );
		} else if ( target.hasAttribute( 'data-social-add' ) ) {
			addSocialRow();
		} else if ( target.hasAttribute( 'data-social-remove' ) ) {
			var row = target.closest( '[data-social-row]' );
			row.parentNode.removeChild( row );
			syncSocial();
			form.querySelector( '[data-social-add]' ).focus();
		}
	}

	function initFlowFieldEvents() {
		form.addEventListener( 'change', function ( event ) {
			if ( event.target.name === 'business_pick' ) {
				// Every sentence about the kind of business goes with a new pick, and so does the open search.
				clearBusinessErrors();
				syncBusiness();
			} else if ( event.target.name === 'language' ) {
				syncLanguage();
			} else if ( event.target.name === 'design' ) {
				setError( form, 'design', '' );
			}
		} );
		form.addEventListener( 'input', function ( event ) {
			if ( event.target.hasAttribute( 'data-social-url' ) ) {
				var found = detectNetwork( completeLink( event.target.value, '' ) );
				if ( found ) {
					setRowNetwork( event.target.closest( '[data-social-row]' ), found );
				}
			} else if ( event.target.hasAttribute( 'data-design-search' ) ) {
				filterDesigns( event.target.value );
			}
		} );
		form.addEventListener( 'focusout', function ( event ) {
			if ( event.target.hasAttribute && event.target.hasAttribute( 'data-social-url' ) ) {
				completeRow( event.target.closest( '[data-social-row]' ) );
			}
		} );
	}

	/** A step of the list at the top. */
	function flowNavClick( event ) {
		var button = event.target.closest ? event.target.closest( '[data-go]' ) : null;
		if ( ! button || button.disabled || busy ) {
			return;
		}
		var step = button.getAttribute( 'data-go' );
		// Going forward is only possible over steps that are fine; going back always is.
		if ( order.indexOf( step ) > order.indexOf( current ) && ! validateBefore( step ) ) {
			return;
		}
		setFormError( '' );
		go( step, true );
	}
