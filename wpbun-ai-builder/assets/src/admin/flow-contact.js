	// -------------------------------------------------------------- Contact

	function socialRows() {
		return all( socialList, '[data-social-row]' );
	}

	function syncSocial() {
		var rows = socialRows();
		rows.forEach( function ( row, index ) {
			row.querySelector( '[data-social-network]' ).setAttribute( 'aria-label', fmt( S.linkNetwork, index + 1 ) );
			row.querySelector( '[data-social-url]' ).setAttribute( 'aria-label', fmt( S.linkAddress, index + 1 ) );
			row.querySelector( '[data-social-remove]' ).setAttribute( 'aria-label', fmt( S.linkRemove, index + 1 ) );
		} );
		var full = rows.length >= cfg.limits.social_max;
		show( form.querySelector( '[data-social-add]' ), ! full );
		var note = form.querySelector( '[data-social-full]' );
		note.textContent = full ? S.linksFull : '';
		show( note, full );
	}

	function setRowNetwork( row, key ) {
		var select = row.querySelector( '[data-social-network]' );
		var has = all( select, 'option' ).some( function ( option ) {
			return option.value === key;
		} );
		if ( ! has ) {
			// A network that is only recognised from its address (Google, Yelp) gets its own option.
			var known = networkOf( key );
			if ( ! known ) {
				return;
			}
			var option = el( 'option', '', known.label );
			option.value = key;
			select.insertBefore( option, select.lastElementChild );
		}
		select.value = key;
	}

	function setRowError( row, sentence ) {
		var place = row.querySelector( '[data-social-error]' );
		var input = row.querySelector( '[data-social-url]' );
		place.textContent = sentence || '';
		show( place, Boolean( sentence ) );
		if ( sentence ) {
			input.setAttribute( 'aria-invalid', 'true' );
		} else {
			input.removeAttribute( 'aria-invalid' );
		}
	}

	function addSocialRow() {
		var template = form.querySelector( '[data-social-template]' );
		var row = template.content.firstElementChild.cloneNode( true );
		socialList.appendChild( row );
		syncSocial();
		row.querySelector( '[data-social-network]' ).focus();
	}

	function completeRow( row ) {
		var input = row.querySelector( '[data-social-url]' );
		var select = row.querySelector( '[data-social-network]' );
		var url = completeLink( input.value, select.value );
		if ( url !== input.value ) {
			input.value = url;
			var found = detectNetwork( url );
			if ( found ) {
				setRowNetwork( row, found );
			}
		}
		return url;
	}

	function validateContact() {
		var ok = true;
		var street = value( form, 'street' );
		var city = value( form, 'city' );
		var postcode = value( form, 'postcode' );
		[ 'email', 'phone', 'street', 'city', 'postcode', 'country', 'social_count' ].forEach( function ( one ) {
			setError( form, one, '' );
		} );
		var problem = emailError( value( form, 'email' ) );
		if ( problem ) {
			setError( form, 'email', problem );
			ok = false;
		}
		problem = phoneError( value( form, 'phone' ) );
		if ( problem ) {
			setError( form, 'phone', problem );
			ok = false;
		}
		if ( street !== '' || city !== '' || postcode !== '' ) {
			if ( street === '' ) {
				setError( form, 'street', S.streetMissing );
				ok = false;
			}
			if ( city === '' ) {
				setError( form, 'city', S.cityMissing );
				ok = false;
			}
		}
		var links = [];
		socialRows().forEach( function ( row ) {
			var url = completeRow( row );
			var wrong = linkError( url );
			setRowError( row, wrong );
			if ( wrong ) {
				ok = false;
			} else if ( url !== '' && links.indexOf( url ) === -1 ) {
				links.push( url );
			}
		} );
		if ( links.length > cfg.limits.social_max ) {
			setError( form, 'social_count', S.linksMany );
			ok = false;
		}
		return ok;
	}

	function clearContact() {
		[ 'email', 'phone', 'street', 'city', 'postcode', 'country' ].forEach( function ( one ) {
			field( form, one ).value = '';
		} );
		socialList.textContent = '';
		syncSocial();
		validateContact();
	}

	function contactSummary() {
		var parts = [];
		if ( value( form, 'email' ) ) {
			parts.push( S.summaryEmail );
		}
		if ( value( form, 'phone' ) ) {
			parts.push( S.summaryPhone );
		}
		if ( value( form, 'street' ) && value( form, 'city' ) ) {
			parts.push( S.summaryAddress );
		}
		var links = socialRows().filter( function ( row ) {
			return row.querySelector( '[data-social-url]' ).value.trim() !== '';
		} ).length;
		if ( links > 0 ) {
			parts.push( links === 1 ? S.summaryOneLink : fmt( S.summaryLinks, links ) );
		}
		if ( parts.length === 0 ) {
			return S.summaryNone;
		}
		var text = parts.length === 1 ? parts[ 0 ] : parts.slice( 0, -1 ).join( ', ' ) + ' ' + S.summaryAnd + ' ' + parts[ parts.length - 1 ];
		return text.charAt( 0 ).toUpperCase() + text.slice( 1 );
	}

	/** The country codes get their names from the browser, as in the builder, and are sorted by name. */
	function nameCountries() {
		var select = form.querySelector( '[data-countries]' );
		var names = null;
		try {
			names = new Intl.DisplayNames( [ document.documentElement.lang || 'en', 'en' ], { type: 'region' } );
		} catch ( e ) {
			names = null;
		}
		if ( ! select || ! names ) {
			return;
		}
		var chosen = select.value;
		var options = all( select, 'option' ).slice( 1 );
		options.forEach( function ( option ) {
			var label = '';
			try {
				label = names.of( option.value ) || '';
			} catch ( e ) {
				label = '';
			}
			option.textContent = label || option.value;
		} );
		options.sort( function ( a, b ) {
			return a.textContent.localeCompare( b.textContent );
		} ).forEach( function ( option ) {
			select.appendChild( option );
		} );
		select.value = chosen;
	}
