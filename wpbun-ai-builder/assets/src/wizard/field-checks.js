	function emailError( email ) {
		return uiValidators.emailError( email, S.emailLong, S.emailBad );
	}

	function phoneError( phone ) {
		return uiValidators.phoneError( phone, S.phoneLong, S.phoneBad );
	}

	// The logo.
	var logoBox = form.querySelector( '[data-brand-logo]' );
	var logoId = logoBox.querySelector( '[data-logo-id]' );
	var canvas = logoBox.querySelector( '[data-mark]' );
	var logoPreview = logoBox.querySelector( '[data-logo-preview]' );
	var chooseButton = logoBox.querySelector( '[data-logo-choose]' );
	var mediaFrame = null;
	var canDraw = true;
	var upload = { id: 0, url: logoBox.getAttribute( 'data-logo-url' ) || '' };
	var mark = { id: parseInt( logoBox.getAttribute( 'data-mark-id' ), 10 ) || 0, signature: logoBox.getAttribute( 'data-mark-signature' ) || '' };
	if ( upload.url ) {
		upload.id = parseInt( logoId.value, 10 ) || 0;
	}

