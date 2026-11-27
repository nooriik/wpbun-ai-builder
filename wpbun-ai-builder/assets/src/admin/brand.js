	// ------------------------------------------------------------------ logo and colours (the one-page form)

	/**
	 * Wires the logo and colours fields inside `root`.
	 *
	 * @param {Element}  root
	 * @param {Object}   context  name(): the business name; design(): { primary, accent } of the design;
	 *                            currentLogo(): the address of the logo the site has now, or ''.
	 */
	function initBrand( root, context ) {
		var b = { context: context };
		b.box = root.querySelector( '[data-brand]' );
		if ( ! b.box ) {
			return null;
		}
		b.preview = b.box.querySelector( '[data-logo-preview]' );
		b.chooseButton = b.box.querySelector( '[data-logo-choose]' );
		b.logoId = b.box.querySelector( '[data-logo-id]' );
		b.canvas = b.box.querySelector( '[data-mark]' );
		b.primary = field( b.box, 'primary' );
		b.accent = field( b.box, 'accent' );
		b.detectNote = b.box.querySelector( '[data-detect-note]' );
		b.warning = b.box.querySelector( '[data-contrast]' );
		b.frame = null;
		b.canDraw = true;

		// What was chosen in "Upload mine", and the mark last saved for "Make one for me".
		b.upload = { id: 0, url: '' };
		b.mark = { id: parseInt( b.box.getAttribute( 'data-mark-id' ), 10 ) || 0, signature: b.box.getAttribute( 'data-mark-signature' ) || '' };
		if ( picked( b.box, 'logo_mode' ) === 'upload' && b.preview.getAttribute( 'data-logo-url' ) ) {
			b.upload = { id: parseInt( b.logoId.value, 10 ) || 0, url: b.preview.getAttribute( 'data-logo-url' ) };
		}

		brandListen( b );
		brandSync( b );

		return {
			validate: function () {
				return brandValidate( b );
			},
			prepare: function () {
				return brandPrepare( b );
			},
			summary: function () {
				return brandSummary( b );
			},
			reset: function () {
				brandReset( b );
			},
			sync: function () {
				brandSync( b );
			},
			box: b.box,
		};
	}

	/** The fields answer: a colour picked or typed, a logo chosen, the colours read from the logo. */
	function brandListen( b ) {
		b.box.addEventListener( 'change', function ( event ) {
			var pick = event.target.getAttribute && event.target.getAttribute( 'data-colour-pick' );
			if ( pick ) {
				field( b.box, pick ).value = event.target.value;
			}
			if ( event.target.name === 'logo_mode' ) {
				setError( b.box, 'logo', '' );
			}
			brandSync( b );
		} );
		b.box.addEventListener( 'input', function ( event ) {
			var pick = event.target.getAttribute && event.target.getAttribute( 'data-colour-pick' );
			if ( pick ) {
				field( b.box, pick ).value = event.target.value;
			}
			if ( pick || event.target === b.primary || event.target === b.accent ) {
				brandSync( b );
			}
		} );
		b.chooseButton.addEventListener( 'click', function () {
			brandChooseLogo( b );
		} );
		b.box.querySelector( '[data-detect]' ).addEventListener( 'click', function () {
			brandDetect( b, false );
		} );
		b.box.querySelector( '[data-accent-clear]' ).addEventListener( 'click', function () {
			b.accent.value = '';
			setError( b.box, 'accent', '' );
			brandSync( b );
			b.accent.focus();
		} );
	}

	function brandMarkColour( b ) {
		var own = picked( b.box, 'colour_mode' ) === 'own' ? normaliseHex( b.primary.value ) : null;
		return own || normaliseHex( b.context.design().primary ) || '#1d2327';
	}

	function brandSignature( b ) {
		return [ initials( b.context.name() ), brandMarkColour( b ), picked( b.box, 'mark_shape' ) || 'square' ].join( '|' );
	}

	function brandSync( b ) {
		var mode = picked( b.box, 'logo_mode' ) || 'none';
		var colours = picked( b.box, 'colour_mode' ) === 'own';

		all( b.box, '[data-logo-panel]' ).forEach( function ( panel ) {
			show( panel, panel.getAttribute( 'data-logo-panel' ) === mode );
		} );
		show( b.box.querySelector( '[data-colour-panel]' ), colours );

		if ( mode === 'upload' ) {
			b.logoId.value = String( b.upload.id || 0 );
			show( b.preview, Boolean( b.upload.url ) );
			all( b.preview, 'img' ).forEach( function ( image ) {
				if ( b.upload.url && image.getAttribute( 'src' ) !== b.upload.url ) {
					image.setAttribute( 'src', b.upload.url );
				}
			} );
			b.chooseButton.textContent = b.upload.url ? S.logoReplace : S.logoChoose;
		} else if ( mode === 'generated' ) {
			b.logoId.value = String( b.mark.signature === brandSignature( b ) ? b.mark.id : 0 );
			b.canDraw = drawMark( b.canvas, initials( b.context.name() ), brandMarkColour( b ), picked( b.box, 'mark_shape' ) || 'square' );
		} else {
			b.logoId.value = '0';
		}

		var main = normaliseHex( b.primary.value );
		var second = normaliseHex( b.accent.value );
		var samplePrimary = b.box.querySelector( '[data-sample-primary]' );
		var sampleAccent = b.box.querySelector( '[data-sample-accent]' );
		show( b.box.querySelector( '[data-colour-sample]' ), Boolean( main ) );
		if ( main ) {
			samplePrimary.style.backgroundColor = main;
			samplePrimary.style.color = readableOn( main );
			b.box.querySelector( '[data-colour-pick="primary"]' ).value = main;
		}
		show( sampleAccent, Boolean( second ) );
		if ( second ) {
			sampleAccent.style.backgroundColor = second;
			sampleAccent.style.color = readableOn( second );
			b.box.querySelector( '[data-colour-pick="accent"]' ).value = second;
		} else {
			// An empty second colour means the design's own: the picker shows that one, not the last pick.
			b.box.querySelector( '[data-colour-pick="accent"]' ).value = normaliseHex( b.context.design().accent ) || '#ffffff';
		}

		// The plain contrast check: a light main colour on a white page, and two colours that look the same.
		var sentence = '';
		if ( colours && main && contrast( main, '#ffffff' ) < 3 ) {
			sentence = S.contrastLight;
		} else if ( colours && main && second && contrast( main, second ) < 1.25 ) {
			sentence = S.contrastSame;
		}
		b.warning.querySelector( 'p' ).textContent = sentence;
		show( b.warning, Boolean( sentence ) );
	}

	function brandChooseLogo( b ) {
		if ( ! cfg.canUpload || ! window.wp || ! window.wp.media ) {
			setError( b.box, 'logo', S.logoNoUpload );
			return;
		}
		if ( ! b.frame ) {
			b.frame = window.wp.media( {
				title: S.mediaTitle,
				button: { text: S.mediaButton },
				library: { type: 'image' },
				multiple: false,
			} );
			b.frame.on( 'select', function () {
				var chosen = b.frame.state().get( 'selection' ).first();
				var file = chosen ? chosen.toJSON() : null;
				if ( ! file || file.type !== 'image' || ! file.url ) {
					setError( b.box, 'logo', S.logoNotImage );
					return;
				}
				b.upload = { id: parseInt( file.id, 10 ) || 0, url: String( file.url ) };
				setError( b.box, 'logo', '' );
				brandSync( b );
				// An upload fills the colours by itself when the customer has set none (as in the builder).
				if ( picked( b.box, 'colour_mode' ) !== 'own' && ! normaliseHex( b.primary.value ) ) {
					brandDetect( b, true );
				}
			} );
		}
		b.frame.open();
	}

	function brandLogoSource( b ) {
		var mode = picked( b.box, 'logo_mode' ) || 'none';
		if ( mode === 'upload' ) {
			return b.upload.url;
		}
		return mode === 'none' ? b.context.currentLogo() : '';
	}

	/** Reads the colours of the logo into the two fields. `quiet`: say nothing when there is nothing to read. */
	function brandDetect( b, quiet ) {
		var source = brandLogoSource( b );
		b.detectNote.textContent = '';
		if ( ! source ) {
			if ( ! quiet ) {
				b.detectNote.textContent = S.detectNoLogo;
			}
			return;
		}
		var image = new Image();
		image.onload = function () {
			var found = dominantColours( image );
			if ( found.error ) {
				if ( ! quiet ) {
					b.detectNote.textContent = found.error === 'none' ? S.detectNone : found.error === 'blocked' ? S.detectBlocked : S.detectFailed;
				}
				return;
			}
			var own = b.box.querySelector( 'input[name="colour_mode"][value="own"]' );
			own.checked = true;
			b.primary.value = found.primary;
			b.accent.value = found.accent;
			setError( b.box, 'primary', '' );
			setError( b.box, 'accent', '' );
			b.detectNote.textContent = S.detectDone;
			brandSync( b );
		};
		image.onerror = function () {
			if ( ! quiet ) {
				b.detectNote.textContent = S.detectFailed;
			}
		};
		image.src = source;
	}

	function brandValidate( b ) {
		var ok = true;
		var mode = picked( b.box, 'logo_mode' ) || 'none';
		setError( b.box, 'logo', '' );
		setError( b.box, 'primary', '' );
		setError( b.box, 'accent', '' );
		if ( mode === 'upload' && ! b.upload.id ) {
			setError( b.box, 'logo', cfg.canUpload ? S.logoMissing : S.logoNoUpload );
			ok = false;
		}
		if ( mode === 'generated' && ( ! b.canDraw || ! cfg.canUpload ) ) {
			setError( b.box, 'logo', cfg.canUpload ? S.markFailed : S.logoNoUpload );
			ok = false;
		}
		if ( picked( b.box, 'colour_mode' ) === 'own' ) {
			if ( b.primary.value.trim() === '' ) {
				setError( b.box, 'primary', S.primaryMissing );
				ok = false;
			} else if ( ! normaliseHex( b.primary.value ) ) {
				setError( b.box, 'primary', S.primaryBad );
				ok = false;
			}
			if ( b.accent.value.trim() !== '' && ! normaliseHex( b.accent.value ) ) {
				setError( b.box, 'accent', S.accentBad );
				ok = false;
			}
		}
		return ok;
	}

	/**
	 * Before the choice is sent: with "Make one for me", saves the mark to the media library unless this very
	 * mark was saved already. Resolves false, with the reason under the logo, when that did not work.
	 */
	function brandPrepare( b ) {
		if ( ( picked( b.box, 'logo_mode' ) || 'none' ) !== 'generated' ) {
			return Promise.resolve( true );
		}
		var wanted = brandSignature( b );
		if ( b.mark.signature === wanted && b.mark.id ) {
			b.logoId.value = String( b.mark.id );
			return Promise.resolve( true );
		}
		var data = '';
		try {
			data = b.canvas.toDataURL( 'image/png' ).split( ',' )[ 1 ] || '';
		} catch ( e ) {
			data = '';
		}
		if ( ! data ) {
			setError( b.box, 'logo', S.markFailed );
			return Promise.resolve( false );
		}
		return post( 'wpbun_ai_builder_logo_mark', { data: data, name: b.context.name(), signature: wanted } ).then( function ( result ) {
			if ( ! result.ok || ! result.data.id ) {
				setError( b.box, 'logo', result.data.message || S.markFailed );
				return false;
			}
			b.mark = { id: parseInt( result.data.id, 10 ) || 0, signature: wanted };
			b.logoId.value = String( b.mark.id );
			return true;
		} );
	}

	function brandSummary( b ) {
		var mode = picked( b.box, 'logo_mode' ) || 'none';
		var logo = mode === 'upload' && b.upload.id ? S.summaryLogoOwn : mode === 'generated' ? S.summaryLogoMade : S.summaryLogoNone;
		var own = picked( b.box, 'colour_mode' ) === 'own' && normaliseHex( b.primary.value );
		var colours = own ? ( normaliseHex( b.accent.value ) ? S.summaryColoursTwo : S.summaryColoursOne ) : S.summaryColoursNone;
		return logo + ', ' + colours;
	}

	/**
	 * "Skip for now": the design's colours, and a logo made from the initials, so the header never shows the
	 * bare name. Without a name to take initials from, no logo.
	 */
	function brandReset( b ) {
		var none = b.box.querySelector( 'input[name="logo_mode"][value="none"]' );
		var made = b.box.querySelector( 'input[name="logo_mode"][value="generated"]' );
		var design = b.box.querySelector( 'input[name="colour_mode"][value="design"]' );
		design.checked = true;
		( made || none ).checked = true;
		brandSync( b );
		if ( ! b.canDraw ) {
			none.checked = true;
		}
		brandValidate( b );
		brandSync( b );
	}
