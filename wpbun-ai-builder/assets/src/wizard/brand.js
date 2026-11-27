	// ------------------------------------------------------------------ d. Colours

	var brandBox = form.querySelector( '[data-colour-panel]' );
	var primary = field( form, 'primary' );
	var accent = field( form, 'accent' );
	var detectNote = form.querySelector( '[data-detect-note]' );
	var warning = form.querySelector( '[data-contrast]' );
	var frame = form.querySelector( '[data-preview-frame]' );
	var frameState = form.querySelector( '[data-preview-state]' );
	var previewKey = '';
	var previewTimer = 0;

	function syncBrand() {
		var own = picked( form, 'colour_mode' ) === 'own';
		var colours = designColours();
		show( brandBox, own );
		var main1 = normaliseHex( primary.value );
		var second = normaliseHex( accent.value );
		brandBox.querySelector( '[data-colour-pick="primary"]' ).value = main1 || normaliseHex( colours.primary ) || '#1a6fe0';
		brandBox.querySelector( '[data-colour-pick="accent"]' ).value = second || normaliseHex( colours.accent ) || '#ffffff';
		var sentence = '';
		if ( own && main1 && contrast( main1, '#ffffff' ) < 3 ) {
			sentence = S.contrastLight;
		} else if ( own && main1 && second && contrast( main1, second ) < 1.25 ) {
			sentence = S.contrastSame;
		}
		warning.querySelector( 'span' ).textContent = sentence;
		show( warning, Boolean( sentence ) );
		var one = chosen();
		// Reading colours needs a picture: the button is there once a logo of their own is chosen.
		show( form.querySelector( '[data-detect]' ), Boolean( logoSource() ) );
		var fonts = form.querySelector( '[data-fonts-note]' );
		// Font pairs are offered only when the template has more than one; no bundled template does yet.
		fonts.textContent = '';
		show( fonts, false );
		form.querySelector( '[data-preview-label]' ).textContent = one ? one.name : '';
	}

	function previewUrl() {
		var own = picked( form, 'colour_mode' ) === 'own';
		var params = new URLSearchParams( {
			action: 'wpbun_ai_builder_wizard_preview',
			nonce: cfg.nonce,
			design: designInput.value,
			primary: own ? normaliseHex( primary.value ) || '' : '',
			accent: own ? normaliseHex( accent.value ) || '' : '',
			name: value( form, 'name' ),
			logo: picked( form, 'logo_mode' ) === 'upload' ? String( upload.id || 0 ) : '0',
		} );
		return cfg.ajaxUrl + '?' + params.toString();
	}

	/** A page is drawn at a desktop width (or a phone's, in a narrow window) and scaled down to its frame. */
	function scaleFrames() {
		all( root, '.wwz-preview__frame, .wwz-done__frame' ).forEach( function ( box ) {
			var width = box.clientWidth;
			if ( width > 0 ) {
				var page = width < 560 ? 430 : 1280;
				var scale = Math.min( 1, width / page );
				box.style.setProperty( '--wwz-scale', String( scale ) );
				box.style.setProperty( '--wwz-frame-w', page + 'px' );
				box.style.setProperty( '--wwz-frame-h', Math.ceil( box.clientHeight / scale ) + 'px' );
			}
		} );
	}
	window.addEventListener( 'resize', scaleFrames );

	// One preview loads at a time (audit 1). A change made while one is loading is kept in previewWanted and loaded as
	// soon as that one is done, so the frame always ends on the newest colours. Before, every change replaced the
	// frame's address mid-load: the server still drew each replaced page, a slow server fell further behind with
	// every key, and the owner could look at the old colours for many seconds after typing a new one.
	var previewWanted = '';
	var previewBusy = false;
	var previewGuard = 0;

	function startPreview( url ) {
		previewBusy = true;
		previewKey = url;
		frameState.textContent = S.previewLoading;
		frame.src = url;
		scaleFrames();
		// A load that never reports back (a dropped request) does not hold the newest colours back for good.
		window.clearTimeout( previewGuard );
		previewGuard = window.setTimeout( previewDone, 30000 );
	}

	function previewDone() {
		window.clearTimeout( previewGuard );
		previewBusy = false;
		if ( previewWanted && previewWanted !== previewKey ) {
			startPreview( previewWanted );
		}
	}

	function loadPreview( now ) {
		window.clearTimeout( previewTimer );
		previewTimer = window.setTimeout( function () {
			var url = previewUrl();
			if ( ! designInput.value ) {
				scaleFrames();
				return;
			}
			previewWanted = url;
			if ( previewBusy || url === previewKey ) {
				scaleFrames();
				return;
			}
			startPreview( url );
		}, now ? 0 : 450 );
	}
	frame.addEventListener( 'load', function () {
		// The empty frame's own load (about:blank) comes before any preview was asked for. previewKey is not the test:
		// picking another template clears it while a preview may still be loading.
		if ( ! previewBusy ) {
			return;
		}
		frameState.textContent = previewWanted && previewWanted !== previewKey ? S.previewLoading : '';
		scaleFrames();
		previewDone();
	} );
	frame.addEventListener( 'error', function () {
		frameState.textContent = S.previewFailed;
	} );

	function logoSource() {
		return ( picked( form, 'logo_mode' ) || 'none' ) === 'upload' ? upload.url : '';
	}

	function detect( quiet ) {
		var source = logoSource();
		detectNote.textContent = '';
		if ( ! source ) {
			if ( ! quiet ) {
				detectNote.textContent = S.detectNoLogo;
			}
			return;
		}
		var image = new Image();
		image.onload = function () {
			var found = dominantColours( image );
			if ( found.error ) {
				if ( ! quiet ) {
					detectNote.textContent = found.error === 'none' ? S.detectNone : found.error === 'blocked' ? S.detectBlocked : S.detectFailed;
				}
				return;
			}
			form.querySelector( 'input[name="colour_mode"][value="own"]' ).checked = true;
			primary.value = found.primary;
			accent.value = found.accent;
			setError( 'primary', '' );
			setError( 'accent', '' );
			detectNote.textContent = S.detectDone;
			syncBrand();
			syncMark();
			loadPreview( false );
		};
		image.onerror = function () {
			if ( ! quiet ) {
				detectNote.textContent = S.detectFailed;
			}
		};
		image.src = source;
	}

	form.querySelector( '[data-detect]' ).addEventListener( 'click', function () {
		detect( false );
	} );
	form.querySelector( '[data-accent-clear]' ).addEventListener( 'click', function () {
		accent.value = '';
		setError( 'accent', '' );
		syncBrand();
		loadPreview( false );
		accent.focus();
	} );
	section( 'brand' ).addEventListener( 'input', function ( event ) {
		var pick = event.target.getAttribute && event.target.getAttribute( 'data-colour-pick' );
		if ( pick ) {
			field( form, pick ).value = event.target.value;
		}
		if ( pick || event.target === primary || event.target === accent ) {
			setError( 'primary', '' );
			setError( 'accent', '' );
			syncBrand();
			loadPreview( false );
		}
	} );
	section( 'brand' ).addEventListener( 'change', function ( event ) {
		if ( event.target.name === 'colour_mode' ) {
			// "My colours" starts from the template's own main colour, so there is something to change.
			if ( event.target.value === 'own' && primary.value.trim() === '' && designColours().primary ) {
				primary.value = designColours().primary;
			}
			syncBrand();
			loadPreview( false );
		}
	} );

