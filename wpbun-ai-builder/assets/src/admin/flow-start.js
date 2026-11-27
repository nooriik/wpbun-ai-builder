	var root, form, nav, formError, order, current, reached, busy, socialList, brand, kindOpen, kindPanel,
		kindFind, kindList, kindOwn, kindCount, kindChosen, kindOptions, kindActive, validators;

	// ------------------------------------------------------------------ the flow

	function initFlow( givenRoot ) {
		root = givenRoot;
		form = root.querySelector( '[data-flow]' );
		nav = root.querySelector( '[data-steps]' );
		formError = root.querySelector( '[data-form-error]' );
		order = all( form, '[data-step]' ).map( function ( section ) {
			return section.getAttribute( 'data-step' );
		} );
		current = order[ 0 ];
		reached = 0;
		busy = false;
		socialList = form.querySelector( '[data-social]' );

		brand = initBrand( section( 'brand' ), {
			name: businessName,
			design: function () {
				var chosen = design();
				return chosen ? chosen.colours : { primary: '', accent: '' };
			},
			currentLogo: function () {
				return '';
			},
		} );
		initFlowBusiness();
		initFlowSteps();
		initFlowEvents();
	}

	function section( step ) {
		return form.querySelector( '[data-step="' + step + '"]' );
	}

	function businessName() {
		return value( form, 'name' );
	}

	function design() {
		return cfg.designs[ picked( form, 'design' ) ] || null;
	}

	function setFormError( sentence ) {
		formError.querySelector( 'p' ).textContent = sentence || '';
		show( formError, Boolean( sentence ) );
	}

	function setBusy( on ) {
		busy = on;
		all( form, '[data-next], [data-build], [data-back], [data-skip]' ).forEach( function ( button ) {
			if ( on ) {
				button.setAttribute( 'aria-disabled', 'true' );
			} else {
				button.removeAttribute( 'aria-disabled' );
			}
		} );
		form.setAttribute( 'data-busy', on ? 'true' : 'false' );
	}

	function go( step, focus ) {
		current = step;
		reached = Math.max( reached, order.indexOf( step ) );
		order.forEach( function ( name ) {
			show( section( name ), name === step );
		} );
		all( nav, '[data-go]' ).forEach( function ( button ) {
			var index = order.indexOf( button.getAttribute( 'data-go' ) );
			if ( button.getAttribute( 'data-go' ) === step ) {
				button.setAttribute( 'aria-current', 'step' );
				// On a phone the step list scrolls sideways: keep the current step in view.
				if ( button.scrollIntoView && nav.scrollWidth > nav.clientWidth + 1 ) {
					button.scrollIntoView( { block: 'nearest', inline: 'nearest' } );
				}
			} else {
				button.removeAttribute( 'aria-current' );
			}
			button.disabled = index > reached;
			button.setAttribute( 'data-done', index < order.indexOf( step ) ? 'true' : 'false' );
		} );
		if ( step === 'contact' ) {
			var contactTitle = form.querySelector( '[data-contact-title]' );
			if ( businessName() ) {
				contactTitle.textContent = fmt( S.contactTitle, businessName() );
			}
		}
		if ( step === 'brand' ) {
			if ( businessName() ) {
				form.querySelector( '[data-logo-title]' ).textContent = fmt( S.logoTitle, businessName() );
			}
			brand.sync();
		}
		if ( step === 'review' ) {
			renderSummary();
		}
		if ( focus ) {
			var heading = section( step ).querySelector( 'h2' );
			heading.focus();
			if ( heading.scrollIntoView ) {
				root.scrollIntoView( { block: 'start' } );
			}
		}
	}
