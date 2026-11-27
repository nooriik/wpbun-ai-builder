	// ------------------------------------------------------------------ Start from a design (round 9)

	var startKind = form.querySelector( '[data-start-kind]' );
	var reference = cfg.reference || { has: false };
	var referenceFile = root.querySelector( '[data-reference-file]' );
	var referenceRemove = root.querySelector( '[data-reference-remove]' );
	var referenceBusy = false;
	var NAME_BRAND = NAMES.brand;
	var TITLE_BRAND = '';

	/** Whether this site is started from a screenshot. */
	function fromDesign() {
		return path === 'scratch' && Boolean( cfg.aiReady ) && startKind.value === 'design';
	}

	/** Start from a design, from a website, or any other way: another way takes a kept screenshot away, so no plan follows it. */
	function setStart( kind ) {
		startKind.value = kind === 'design' || kind === 'website' ? kind : '';
		// Round 10: the picture of a website that was read is the kept screenshot, and stays while the start is that website.
		if ( kind !== 'design' && reference.has && ! ( kind === 'website' && website.shot ) ) {
			reference = { has: false };
			post( 'wpbun_ai_builder_wizard_reference', { remove: '1' } );
		}
		// Round 10: the same for what was read from a website (the regions and towns of its area pages).
		if ( kind !== 'website' && website.has ) {
			reference = website.shot ? { has: false } : reference;
			website = { has: false };
			post( 'wpbun_ai_builder_wizard_website', { remove: '1' } );
		}
		syncDesign();
		syncWebsite();
	}

	/** The colours step shows the screenshot instead of the colours and the fonts, with its own name. */
	function syncDesign() {
		var on = fromDesign();
		all( root, '[data-design-only]' ).forEach( function ( node ) {
			show( node, on );
		} );
		// Round 10: a site that follows its website's look has no colours and fonts to pick either.
		var site = websiteLook();
		all( root, '[data-design-hide]' ).forEach( function ( node ) {
			show( node, ! on && ! site );
		} );
		all( root, '[data-website-look-only]' ).forEach( function ( node ) {
			show( node, site && ! on );
		} );
		var title = section( 'brand' ).querySelector( '.wwz-title' );
		TITLE_BRAND = TITLE_BRAND || title.textContent;
		title.textContent = on ? S.designTitle : TITLE_BRAND;
		NAMES.brand = on ? S.designStep : NAME_BRAND;
		var label = root.querySelector( '[data-steps] [data-for="brand"] .wwz-steps__label' );
		if ( label ) {
			label.textContent = NAMES.brand;
		}
		var state = root.querySelector( '[data-reference-state]' );
		var words = '';
		if ( referenceBusy ) {
			words = S.referenceSending;
		} else if ( reference.has ) {
			words = reference.sent ? S.referenceRead : fmt( S.referenceReady, reference.width, reference.height ) + ( reference.cut ? ' ' + S.referenceCut : '' );
		}
		state.textContent = words;
		show( referenceRemove, Boolean( reference.has ) && ! referenceBusy );
	}

	referenceFile.addEventListener( 'change', function () {
		var file = referenceFile.files && referenceFile.files[ 0 ];
		if ( ! file ) {
			return;
		}
		setError( 'reference', '' );
		if ( file.size > 12 * 1024 * 1024 ) {
			referenceFile.value = '';
			setError( 'reference', S.referenceBig );
			return;
		}
		var body = new FormData();
		body.append( 'file', file );
		referenceBusy = true;
		syncDesign();
		post( 'wpbun_ai_builder_wizard_reference', body ).then( function ( result ) {
			referenceBusy = false;
			if ( result.ok && result.data && result.data.has ) {
				reference = result.data;
			} else {
				referenceFile.value = '';
				setError( 'reference', ( result.data && result.data.message ) || S.referenceFailed );
			}
			syncDesign();
		} );
	} );
	referenceRemove.addEventListener( 'click', function () {
		reference = { has: false };
		referenceFile.value = '';
		post( 'wpbun_ai_builder_wizard_reference', { remove: '1' } );
		syncDesign();
		referenceFile.focus();
	} );

