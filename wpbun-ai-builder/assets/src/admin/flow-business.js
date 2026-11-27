	// -------------------------------------------------------------- Business

	function initFlowBusiness() {
		// The kind of business is one radio group: the common kinds, then the kind found through "Other…".
		// "Other…" opens a search over every other kind (a combobox with a listbox under it, written by PHP);
		// what is picked there becomes a pill of the group. Posted as before: business_pick is a kind's key,
		// `more` (with business_type) or `other` (with business_other, the customer's own words).
		kindOpen = form.querySelector( '[data-business-open]' );
		kindPanel = form.querySelector( '[data-business-search]' );
		kindFind = form.querySelector( '[data-business-find]' );
		kindList = form.querySelector( '[data-business-list]' );
		kindOwn = form.querySelector( '[data-business-own]' );
		kindCount = form.querySelector( '[data-business-count]' );
		kindChosen = form.querySelector( '[data-business-chosen]' );
		kindOptions = all( kindList, '[data-business-option]' );
		kindActive = null;

		kindOpen.addEventListener( 'click', function () {
			if ( kindPanel.hidden ) {
				openKinds();
			} else {
				closeKinds( null );
			}
		} );
		kindFind.addEventListener( 'input', filterKinds );
		kindFind.addEventListener( 'keydown', function ( event ) {
			var shown = shownKinds();
			var at = shown.indexOf( kindActive );
			if ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
				event.preventDefault();
				if ( shown.length ) {
					setActiveKind( shown[ ( at + ( event.key === 'ArrowDown' ? 1 : ( at === -1 ? 0 : -1 ) ) + shown.length ) % shown.length ] );
				}
			} else if ( event.key === 'Enter' ) {
				// Enter picks here; it must not also press Continue.
				event.preventDefault();
				event.stopPropagation();
				if ( kindActive ) {
					chooseKind( kindActive );
				}
			} else if ( event.key === 'Escape' ) {
				event.preventDefault();
				closeKinds( kindOpen );
			}
		} );
		// A click on an option must not take the focus out of the search field first.
		kindList.addEventListener( 'mousedown', function ( event ) {
			event.preventDefault();
		} );
		kindList.addEventListener( 'click', function ( event ) {
			var option = event.target.closest ? event.target.closest( '[role="option"]' ) : null;
			if ( option ) {
				chooseKind( option );
			}
		} );
	}

	/** Lower case, no accents, single spaces: what the search compares. */
	function foldKind( text ) {
		var folded = String( text ).toLowerCase();
		if ( folded.normalize ) {
			folded = folded.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
		}
		return folded.replace( /\s+/g, ' ' ).trim();
	}

	function shownKinds() {
		return all( kindList, '[role="option"]' ).filter( function ( option ) {
			return ! option.hidden;
		} );
	}

	/** Marks the option the arrow keys are on, for the eye and for screen readers, and keeps it in view. */
	function setActiveKind( option ) {
		if ( kindActive ) {
			kindActive.removeAttribute( 'data-active' );
			kindActive.setAttribute( 'aria-selected', 'false' );
		}
		kindActive = option || null;
		if ( ! kindActive ) {
			kindFind.removeAttribute( 'aria-activedescendant' );
			return;
		}
		kindActive.setAttribute( 'data-active', 'true' );
		kindActive.setAttribute( 'aria-selected', 'true' );
		kindFind.setAttribute( 'aria-activedescendant', kindActive.id );
		if ( kindActive.offsetTop < kindList.scrollTop ) {
			kindList.scrollTop = kindActive.offsetTop;
		} else if ( kindActive.offsetTop + kindActive.offsetHeight > kindList.scrollTop + kindList.clientHeight ) {
			kindList.scrollTop = kindActive.offsetTop + kindActive.offsetHeight - kindList.clientHeight;
		}
	}

	/**
	 * Shows the kinds that hold every typed word: a label that starts with the words first, then a word that
	 * starts with them, then the rest. With nothing typed: the whole list, A to Z, without the pills.
	 */
	function filterKinds() {
		var typed = kindFind.value.replace( /\s+/g, ' ' ).trim();
		var query = foldKind( typed );
		var words = query === '' ? [] : query.split( ' ' );
		var exact = false;
		var found = [];
		kindOptions.forEach( function ( option, index ) {
			var names = foldKind( option.getAttribute( 'data-words' ) );
			var rank = -1;
			if ( query === '' ) {
				rank = option.getAttribute( 'data-kind' ) === '' ? 0 : -1;
			} else if ( words.every( function ( word ) {
				return names.indexOf( word ) !== -1;
			} ) ) {
				rank = 2;
				if ( names.indexOf( query ) === 0 ) {
					rank = 0;
				} else if ( words.every( function ( word ) {
					return ( ' ' + names ).indexOf( ' ' + word ) !== -1;
				} ) ) {
					rank = 1;
				}
				exact = exact || names.split( ' / ' ).indexOf( query ) !== -1;
			}
			show( option, rank !== -1 );
			if ( rank !== -1 ) {
				found.push( { option: option, rank: rank, index: index } );
			}
		} );
		found.sort( function ( a, b ) {
			return a.rank - b.rank || a.index - b.index;
		} );
		found.forEach( function ( one ) {
			kindList.appendChild( one.option );
		} );
		// The customer's own words, unless they are a kind of the list already.
		kindOwn.textContent = fmt( S.businessUse, typed );
		show( kindOwn, query !== '' && ! exact );
		kindList.appendChild( kindOwn );
		kindList.scrollTop = 0;
		setActiveKind( query === '' ? null : shownKinds()[ 0 ] );

		if ( query === '' ) {
			kindCount.textContent = fmt( S.businessCountAll, found.length );
		} else if ( found.length === 0 ) {
			kindCount.textContent = S.businessCountNone;
		} else {
			kindCount.textContent = found.length === 1 ? S.businessCountOne : fmt( S.businessCountSome, found.length );
		}
	}

	function closeKinds( focusOn ) {
		show( kindPanel, false );
		kindOpen.setAttribute( 'aria-expanded', 'false' );
		setActiveKind( null );
		if ( focusOn ) {
			focusOn.focus();
		}
	}

	function openKinds() {
		show( kindPanel, true );
		kindOpen.setAttribute( 'aria-expanded', 'true' );
		kindFind.value = '';
		filterKinds();
		kindFind.focus();
	}

	function clearBusinessErrors() {
		setError( form, 'business', '' );
		setError( form, 'business_type', '' );
		setError( form, 'business_other', '' );
	}

	/** Takes an option of the search: a pill is picked, anything else becomes the pill before "Other…". */
	function chooseKind( option ) {
		var radio = kindChosen.querySelector( 'input' );
		var own = option === kindOwn ? kindFind.value.replace( /\s+/g, ' ' ).trim() : '';
		if ( option === kindOwn && own === '' ) {
			return;
		}
		if ( option !== kindOwn && option.getAttribute( 'data-kind' ) !== '' ) {
			radio = form.querySelector( 'input[name="business_pick"][value="' + option.getAttribute( 'data-kind' ) + '"]' );
		} else {
			radio.value = option === kindOwn ? 'other' : 'more';
			field( form, 'business_type' ).value = option === kindOwn ? '' : option.getAttribute( 'data-type' );
			field( form, 'business_other' ).value = own;
			kindChosen.querySelector( '[data-business-chosen-label]' ).textContent = option === kindOwn ? own : option.textContent;
			show( kindChosen, true );
		}
		radio.checked = true;
		clearBusinessErrors();
		closeKinds( radio );
	}

	/** A pill was picked: the search is not needed any more. */
	function syncBusiness() {
		if ( ! kindPanel.hidden ) {
			closeKinds( null );
		}
	}

	function businessLabel() {
		var input = form.querySelector( 'input[name="business_pick"]:checked' );
		return input ? input.parentNode.textContent.trim() : '';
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

	function validateBusiness() {
		var ok = true;
		var name = businessName();
		var pick = picked( form, 'business_pick' );
		[ 'name', 'business', 'business_type', 'business_other', 'description', 'language' ].forEach( function ( one ) {
			setError( form, one, '' );
		} );
		if ( name === '' ) {
			setError( form, 'name', S.nameMissing );
			ok = false;
		} else if ( Array.from( name ).length > cfg.limits.name_max ) {
			setError( form, 'name', S.nameLong );
			ok = false;
		}
		if ( pick === '' || ( pick === 'more' && value( form, 'business_type' ) === '' ) || ( pick === 'other' && value( form, 'business_other' ) === '' ) ) {
			setError( form, 'business', S.businessMissing );
			ok = false;
		}
		if ( value( form, 'description' ) === '' ) {
			setError( form, 'description', S.descriptionMissing );
			ok = false;
		}
		return ok;
	}
