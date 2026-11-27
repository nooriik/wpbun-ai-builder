	// ------------------------------------------------------------------ checks per step

	function validate( step ) {
		var ok = true;
		if ( step === 'template' ) {
			ok = Boolean( chosen() );
			setError( 'design', ok ? '' : S.designMissing );
		} else if ( step === 'business' ) {
			[ 'name', 'business', 'description', 'email', 'phone', 'street', 'city', 'hours', 'area', 'logo' ].forEach( function ( one ) {
				setError( one, '' );
			} );
			// Every part is checked, so every problem shows at once.
			ok = [ validateWho(), validateReach(), validateLogo() ].every( Boolean );
		} else if ( step === 'brand' && fromDesign() ) {
			// Round 9: the screenshot is the design; there are no colours to check.
			setError( 'reference', '' );
			if ( ! reference.has || referenceBusy ) {
				setError( 'reference', referenceBusy ? S.referenceSending : S.referenceMissing );
				ok = false;
			}
		} else if ( step === 'brand' ) {
			ok = validateColours();
		}
		if ( ! ok ) {
			say( S.invalid );
		}
		return ok;
	}

	/** The Business step: the name, the kind of business and the description. */
	function validateWho() {
		var ok = true;
		var name = value( form, 'name' );
		var pick = value( form, 'business_pick' );
		if ( name === '' ) {
			setError( 'name', S.nameMissing );
			ok = false;
		} else if ( Array.from( name ).length > cfg.limits.name_max ) {
			setError( 'name', S.nameLong );
			ok = false;
		}
		if ( pick === '' || ( pick === 'more' && value( form, 'business_type' ) === '' ) || ( pick === 'other' && value( form, 'business_other' ) === '' ) ) {
			setError( 'business', S.businessMissing );
			ok = false;
		}
		if ( value( form, 'description' ) === '' ) {
			setError( 'description', S.descriptionMissing );
			ok = false;
		}
		return ok;
	}

	/** The Business step: e-mail, phone, address, hours and area. */
	function validateReach() {
		var email = emailError( value( form, 'email' ) );
		var phone = phoneError( value( form, 'phone' ) );
		setError( 'email', email );
		setError( 'phone', phone );
		var ok = ! email && ! phone;
		var street = value( form, 'street' );
		var city = value( form, 'city' );
		var postcode = value( form, 'postcode' );
		if ( ( city || postcode ) && ! street ) {
			setError( 'street', S.streetMissing );
			ok = false;
		}
		if ( street && ! city ) {
			setError( 'city', S.cityMissing );
			ok = false;
		}
		if ( Array.from( value( form, 'hours' ) ).length > 120 ) {
			setError( 'hours', S.hoursLong );
			ok = false;
		}
		if ( Array.from( value( form, 'area' ) ).length > 160 ) {
			setError( 'area', S.areaLong );
			ok = false;
		}
		return ok;
	}

	/** The Business step: the logo. */
	function validateLogo() {
		var mode = picked( form, 'logo_mode' ) || 'none';
		if ( mode === 'upload' && ! upload.id ) {
			setError( 'logo', cfg.canUpload ? S.logoMissing : S.logoNoUpload );
			return false;
		}
		if ( mode === 'generated' && ( ! canDraw || ! cfg.canUpload ) ) {
			setError( 'logo', cfg.canUpload ? S.markFailed : S.logoNoUpload );
			return false;
		}
		return true;
	}

	/** The Colours step. */
	function validateColours() {
		var ok = true;
		setError( 'primary', '' );
		setError( 'accent', '' );
		if ( picked( form, 'colour_mode' ) === 'own' ) {
			if ( primary.value.trim() === '' ) {
				setError( 'primary', path === 'scratch' && S.primaryMissingScratch ? S.primaryMissingScratch : S.primaryMissing );
				ok = false;
			} else if ( ! normaliseHex( primary.value ) ) {
				setError( 'primary', S.primaryBad );
				ok = false;
			}
			if ( accent.value.trim() !== '' && ! normaliseHex( accent.value ) ) {
				setError( 'accent', S.accentBad );
				ok = false;
			}
		}
		return ok;
	}

	/** The server's own check found problems: each goes on its step, and the first such step opens. */
	var FIELD_STEP = { design: 'template', primary: 'brand', accent: 'brand', colour_mode: 'brand' };
	function showServerErrors( errors ) {
		var first = '';
		Object.keys( errors ).forEach( function ( name ) {
			setError( name, errors[ name ] );
			var step = FIELD_STEP[ name ] || ( root.querySelector( '[data-error-for="' + name + '"]' ) ? 'business' : '' );
			if ( step && ( first === '' || order().indexOf( step ) < order().indexOf( first ) ) ) {
				first = step;
			}
		} );
		if ( first ) {
			go( first, false );
			setFormError( S.invalid );
			focusFirstError( section( first ) );
		}
	}

