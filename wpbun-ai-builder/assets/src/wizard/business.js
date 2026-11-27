	// ------------------------------------------------------------------ c. Business

	// The kind of business: one dropdown (made below with the Language and Country ones). Its value is "kind:<key>",
	// "type:<type>" or "other"; what is saved and posted are the three fields the pills had: business_pick (a kind's
	// key, "more" or "other"), business_type and business_other.
	var kindSelect = form.querySelector( '[data-business-select]' );

	function syncKind() {
		var chosenValue = kindSelect.value;
		var pick = '';
		var type = '';
		var other = '';
		if ( chosenValue.indexOf( 'kind:' ) === 0 ) {
			pick = chosenValue.slice( 5 );
		} else if ( chosenValue.indexOf( 'type:' ) === 0 ) {
			pick = 'more';
			type = chosenValue.slice( 5 );
		} else if ( chosenValue === 'other' ) {
			pick = 'other';
			other = kindSelect.options[ kindSelect.selectedIndex ].textContent;
		}
		field( form, 'business_pick' ).value = pick;
		field( form, 'business_type' ).value = type;
		field( form, 'business_other' ).value = other;
		setError( 'business', '' );
		save( false );
	}
	kindSelect.addEventListener( 'change', syncKind );

	/** The owner's own words as the one "other" option of the list (made, or renamed). */
	function ownKind( typed ) {
		var option = kindSelect.querySelector( 'option[value="other"]' );
		if ( ! option ) {
			option = document.createElement( 'option' );
			option.value = 'other';
			// Right after the placeholder, outside the groups (options[ 1 ] is inside a group: not a child here).
			kindSelect.insertBefore( option, kindSelect.options[ 0 ].nextSibling );
		}
		option.textContent = typed;
		option.setAttribute( 'data-words', typed );
		return option;
	}

	function syncLanguage() {
		var note = form.querySelector( '[data-language-note]' );
		var language = cfg.languages[ value( form, 'language' ) ];
		var sentence = '';
		if ( language && language.rtl ) {
			sentence = fmt( S.languageRtl, language.name );
		} else if ( language && language.fonts ) {
			sentence = fmt( S.languageFonts, language.name );
		}
		note.textContent = sentence;
		show( note, Boolean( sentence ) );
	}
	field( form, 'language' ).addEventListener( 'change', syncLanguage );

	var description = field( form, 'description' );
	function syncCount() {
		form.querySelector( '[data-description-count]' ).textContent = fmt( S.descriptionCount, Array.from( description.value ).length, cfg.limits.description_max );
	}
	description.addEventListener( 'input', syncCount );

	/** The country codes get their names from the browser, sorted by name (as on the builder screen). */
	( function nameCountries() {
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
		var keep = select.value;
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
		select.value = keep;
	}() );

