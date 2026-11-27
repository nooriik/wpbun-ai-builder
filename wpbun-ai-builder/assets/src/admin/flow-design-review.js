	// -------------------------------------------------------------- moving between steps

	function initFlowSteps() {
		validators = {
			business: validateBusiness,
			contact: validateContact,
			design: validateDesign,
			brand: function () {
				return brand.validate();
			},
			review: function () {
				return true;
			},
		};
	}

	// -------------------------------------------------------------- Design

	function validateDesign() {
		var ok = Boolean( design() );
		setError( form, 'design', ok ? '' : S.designMissing );
		return ok;
	}

	function filterDesigns( query ) {
		var words = String( query || '' ).toLowerCase().split( /\s+/ ).filter( Boolean );
		var shown = 0;
		all( form, '[data-design-card]' ).forEach( function ( card ) {
			var text = card.getAttribute( 'data-search' ) || '';
			var match = words.every( function ( word ) {
				return text.indexOf( word ) !== -1;
			} );
			show( card, match );
			shown += match ? 1 : 0;
		} );
		show( form.querySelector( '[data-design-empty]' ), shown === 0 );
	}

	// -------------------------------------------------------------- Review

	function renderSummary() {
		var body = form.querySelector( '[data-summary]' );
		var chosen = design();
		var language = cfg.languages[ value( form, 'language' ) ];
		var rows = [
			[ S.summaryName, businessName(), 'business' ],
			[ S.summaryBusiness, businessLabel(), 'business' ],
			[ S.summaryLanguage, language ? language.name : '', 'business' ],
			[ S.summaryContact, contactSummary(), 'contact' ],
			[ S.summaryDesign, chosen ? chosen.name : '', 'design' ],
			[ S.summaryBrand, brand.summary(), 'brand' ],
		];
		if ( chosen && chosen.pages && chosen.pages.length ) {
			var toWrite = chosen.toWrite && chosen.toWrite.length ? ' ' + fmt( S.summaryToWrite, chosen.toWrite.join( ', ' ) ) : '';
			// Round 8: a page built only for several places (Volt's "Areas we cover") is listed only when the
			// owner gave that many: the places of `area`, else the town (WPBun_AI_Builder_Own_Content::areas()).
			var places = value( form, 'area' ).split( ',' ).filter( function ( one ) {
				return one.trim() !== '';
			} ).length || ( value( form, 'city' ) ? 1 : 0 );
			var byAreas = chosen.byAreas || {};
			var listed = chosen.pages.filter( function ( title ) {
				return ! Object.prototype.hasOwnProperty.call( byAreas, title ) || places >= byAreas[ title ];
			} );
			rows.push( [ S.summaryPages, fmt( S.summaryPublished, listed.length ) + ' ' + listed.join( ', ' ) + '.' + toWrite, '' ] );
		}
		body.textContent = '';
		rows.forEach( function ( row ) {
			var line = el( 'tr' );
			var head = el( 'th', '', row[ 0 ] );
			head.scope = 'row';
			line.appendChild( head );
			line.appendChild( el( 'td', '', row[ 1 ] ) );
			body.appendChild( line );
		} );
		var themeNote = form.querySelector( '[data-theme-note]' );
		themeNote.textContent = cfg.themeNote || '';
		show( themeNote, Boolean( cfg.themeNote ) );
	}

	/** Checks the steps before `until`; opens the first one with a problem. True when all are fine. */
	function validateBefore( until ) {
		var i;
		for ( i = 0; i < order.indexOf( until ); i++ ) {
			if ( ! validators[ order[ i ] ]() ) {
				go( order[ i ], false );
				focusFirstError( section( order[ i ] ) );
				return false;
			}
		}
		return true;
	}

	function next() {
		if ( busy ) {
			return;
		}
		setFormError( '' );
		var here = current;
		var index = order.indexOf( here );
		if ( ! validators[ here ]() ) {
			focusFirstError( section( here ) );
			return;
		}
		if ( here !== 'brand' ) {
			go( order[ index + 1 ], true );
			return;
		}
		setBusy( true );
		brand.prepare().then( function ( ok ) {
			setBusy( false );
			if ( ok ) {
				go( order[ index + 1 ], true );
			} else {
				focusFirstError( section( here ) );
			}
		} );
	}

	/** Puts the server's sentences next to their fields and opens the first step that has one. */
	function showServerErrors( errors ) {
		Object.keys( errors ).forEach( function ( name ) {
			var row = /^social_(\d+)$/.exec( name );
			if ( row && socialRows()[ parseInt( row[ 1 ], 10 ) ] ) {
				setRowError( socialRows()[ parseInt( row[ 1 ], 10 ) ], errors[ name ] );
			} else {
				setError( form, name, errors[ name ] );
			}
		} );
		var i;
		for ( i = 0; i < order.length; i++ ) {
			var marked = all( section( order[ i ] ), '[data-error-for], [data-social-error]' ).some( function ( node ) {
				return ! node.hidden;
			} );
			if ( marked ) {
				go( order[ i ], false );
				focusFirstError( section( order[ i ] ) );
				return;
			}
		}
	}
