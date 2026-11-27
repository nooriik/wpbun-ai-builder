	function designColours() {
		return ( cfg.colours && cfg.colours[ designInput.value ] ) || { primary: '', accent: '' };
	}

	function markColour() {
		var own = picked( form, 'colour_mode' ) === 'own' ? normaliseHex( value( form, 'primary' ) ) : null;
		return own || normaliseHex( designColours().primary ) || '#1d2327';
	}

	function signature() {
		return [ initials( value( form, 'name' ) ), markColour(), picked( form, 'mark_shape' ) || 'square' ].join( '|' );
	}

	/** Round 7: "Let WPBun design one" (ai) or the initials. Only on a site connected to WPBun. */
	function logoStyle() {
		return cfg.aiReady && ! useSample && ( picked( form, 'logo_style' ) || value( form, 'logo_style' ) ) !== 'initials' ? 'ai' : 'initials';
	}

	function syncMark() {
		var mode = picked( form, 'logo_mode' ) || 'none';
		var style = logoStyle();
		all( logoBox, '[data-logo-style-help]' ).forEach( function ( help ) {
			show( help, help.getAttribute( 'data-logo-style-help' ) === style );
		} );
		var shapeBox = logoBox.querySelector( '[data-logo-shape]' );
		if ( shapeBox ) {
			show( shapeBox, style === 'initials' );
		}
		all( logoBox, '[data-logo-panel]' ).forEach( function ( panel ) {
			show( panel, panel.getAttribute( 'data-logo-panel' ) === mode );
		} );
		if ( mode === 'upload' ) {
			logoId.value = String( upload.id || 0 );
			show( logoPreview, Boolean( upload.url ) );
			if ( upload.url ) {
				logoPreview.querySelector( 'img' ).src = upload.url;
			}
			chooseButton.textContent = upload.url ? S.logoReplace : S.logoChoose;
		} else if ( mode === 'generated' ) {
			logoId.value = String( mark.signature === signature() ? mark.id : 0 );
			canDraw = drawMark( canvas, initials( value( form, 'name' ) ), markColour(), picked( form, 'mark_shape' ) || 'square' );
		} else {
			logoId.value = '0';
		}
	}

	function chooseLogo() {
		if ( ! cfg.canUpload || ! window.wp || ! window.wp.media ) {
			setError( 'logo', S.logoNoUpload );
			return;
		}
		if ( ! mediaFrame ) {
			mediaFrame = window.wp.media( { title: S.mediaTitle, button: { text: S.mediaButton }, library: { type: 'image' }, multiple: false } );
			mediaFrame.on( 'select', function () {
				var one = mediaFrame.state().get( 'selection' ).first();
				var file = one ? one.toJSON() : null;
				if ( ! file || file.type !== 'image' || ! file.url ) {
					setError( 'logo', S.logoNotImage );
					return;
				}
				upload = { id: parseInt( file.id, 10 ) || 0, url: String( file.url ) };
				setError( 'logo', '' );
				syncMark();
				save( false );
				// A logo fills the colours by itself when none were picked (as on the builder screen).
				if ( picked( form, 'colour_mode' ) !== 'own' && ! normaliseHex( value( form, 'primary' ) ) ) {
					detect( true );
				}
			} );
			mediaFrame.on( 'close', function () {
				chooseButton.focus();
			} );
		}
		mediaFrame.open();
	}
	chooseButton.addEventListener( 'click', chooseLogo );
	logoBox.addEventListener( 'change', function ( event ) {
		if ( event.target.name === 'logo_mode' ) {
			setError( 'logo', '' );
		}
		syncMark();
	} );
	field( form, 'name' ).addEventListener( 'input', syncMark );

	/**
	 * Round 7: WPBun's AI designs the mark (an SVG, cleaned on WPBun and again by the plugin), drawn here onto the
	 * 512 x 512 canvas so it is saved as the initials mark is. Resolves to the mark's signature, or '' when the
	 * initials are used instead (any failure).
	 */
	// Audit 1: why the initials were used although WPBun was to design the logo ('' when it did, or was not asked).
	// Shown on the Done screen; "Try again" before anything was built asks WPBun for the logo once more.
	var logoFallback = '';

	function designMark() {
		var colours = designColours();
		var own = picked( form, 'colour_mode' ) === 'own';
		var main1 = ( own && normaliseHex( value( form, 'primary' ) ) ) || normaliseHex( colours.primary ) || '';
		var second = ( own && normaliseHex( value( form, 'accent' ) ) ) || normaliseHex( colours.accent ) || '';
		setFormError( '' );
		formNote( S.logoDesigning );
		return post( 'wpbun_ai_builder_wizard_logo', {
			name: value( form, 'name' ),
			kind: kindText(),
			description: value( form, 'description' ),
			primary: main1,
			accent: second,
			design: designInput.value,
		} ).then( function ( result ) {
			if ( ! result.ok || ! result.data || ! result.data.svg || ! result.data.signature ) {
				throw new Error( ( result.data && result.data.message ) || S.logoAiFailed );
			}
			return drawSvg( canvas, result.data.svg ).then( function () {
				logoFallback = '';
				return { signature: result.data.signature, svg: result.data.svg };
			} );
		} ).then( null, function ( problem ) {
			// The initials, drawn again, and one plain line saying why. The build goes on.
			logoFallback = ( problem && problem.message ) || S.logoAiFailed;
			formNote( logoFallback );
			drawMark( canvas, initials( value( form, 'name' ) ), markColour(), 'square' );
			return null;
		} );
	}

	/** Draw a cleaned SVG onto the canvas (a picture made of shapes only, so the canvas stays readable). */
	function drawSvg( target, svg ) {
		return new Promise( function ( resolve, reject ) {
			var image = new Image();
			image.onload = function () {
				var context = target.getContext( '2d' );
				context.clearRect( 0, 0, target.width, target.height );
				context.drawImage( image, 0, 0, target.width, target.height );
				resolve();
			};
			image.onerror = function () {
				reject( new Error( S.logoAiFailed ) );
			};
			image.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( svg.replace( /^<svg /, '<svg width="512" height="512" ' ) );
		} );
	}

	/** A line under the build button that is not an error. */
	function formNote( text ) {
		var note = root.querySelector( '[data-logo-note]' );
		if ( note ) {
			note.textContent = text || '';
			show( note, Boolean( text ) );
		}
	}

	/** Upload what the canvas holds, as the mark with this signature. */
	function uploadMark( wanted, svg ) {
		var data = '';
		try {
			data = canvas.toDataURL( 'image/png' ).split( ',' )[ 1 ] || '';
		} catch ( e ) {
			data = '';
		}
		if ( ! data ) {
			setError( 'logo', S.markFailed );
			return Promise.resolve( false );
		}
		return post( 'wpbun_ai_builder_logo_mark', { data: data, name: value( form, 'name' ), signature: wanted, svg: svg || '' }, true ).then( function ( result ) {
			if ( ! result.ok || ! result.data.id ) {
				setError( 'logo', result.data.message || S.markFailed );
				return false;
			}
			mark = { id: parseInt( result.data.id, 10 ) || 0, signature: wanted };
			logoId.value = String( mark.id );
			return true;
		} );
	}

	/** Before the build: a made logo is saved to the media library, once per look. */
	function prepareMark() {
		logoFallback = '';
		syncMark();
		if ( ( picked( form, 'logo_mode' ) || 'none' ) !== 'generated' ) {
			return Promise.resolve( true );
		}
		if ( logoStyle() === 'ai' ) {
			return designMark().then( function ( designed ) {
				if ( designed ) {
					if ( mark.signature === designed.signature && mark.id ) {
						logoId.value = String( mark.id );
						return true;
					}
					return uploadMark( designed.signature, designed.svg );
				}
				// The fallback: the initials in a rounded square, as before.
				return uploadMark( [ initials( value( form, 'name' ) ), markColour(), 'square' ].join( '|' ) );
			} );
		}
		var wanted = signature();
		if ( mark.signature === wanted && mark.id ) {
			logoId.value = String( mark.id );
			return Promise.resolve( true );
		}
		var data = '';
		try {
			data = canvas.toDataURL( 'image/png' ).split( ',' )[ 1 ] || '';
		} catch ( e ) {
			data = '';
		}
		if ( ! data ) {
			setError( 'logo', S.markFailed );
			return Promise.resolve( false );
		}
		return post( 'wpbun_ai_builder_logo_mark', { data: data, name: value( form, 'name' ), signature: wanted }, true ).then( function ( result ) {
			if ( ! result.ok || ! result.data.id ) {
				setError( 'logo', result.data.message || S.markFailed );
				return false;
			}
			mark = { id: parseInt( result.data.id, 10 ) || 0, signature: wanted };
			logoId.value = String( mark.id );
			return true;
		} );
	}

