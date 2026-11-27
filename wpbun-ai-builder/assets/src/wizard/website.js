	// ------------------------------------------------------------------ Start from a website (round 10)

	// The owner pastes the address of a website they have. This site reads it (round 11: its pages, for the copy);
	// on a site connected to WPBun, WPBun reads it as well for what its AI finds. The fields of this step are filled
	// with what was found, for the owner to correct like anything typed.
	var website = cfg.website || { has: false };
	var websiteUrl = root.querySelector( '[data-website-url]' );
	var websiteRead = root.querySelector( '[data-website-read]' );
	var websiteStatus = root.querySelector( '[data-website-status]' );
	var websiteFound = root.querySelector( '[data-website-found]' );
	var websiteBusy = false;

	/** Whether this site is started from a website. */
	function fromWebsite() {
		return path === 'scratch' && startKind.value === 'website';
	}

	function websiteSay( sentence, bad ) {
		websiteStatus.textContent = sentence;
		websiteStatus.classList.toggle( 'is-bad', Boolean( bad ) );
		show( websiteStatus, Boolean( sentence ) );
		if ( sentence ) {
			say( sentence );
		}
	}

	/** The card shows only on this path; another way to start takes away what was read. */
	function syncWebsite() {
		all( root, '[data-website-only]' ).forEach( function ( node ) {
			show( node, fromWebsite() );
		} );
		if ( website.has && ! websiteUrl.value ) {
			websiteUrl.value = website.url || '';
		}
		if ( website.has && ! websiteFound.firstChild ) {
			websiteAreas();
		}
		websiteDesign();
		websiteClone();
	}

	/** A field of the step takes what was found, when something was. */
	function websiteFill( name, text ) {
		var input = field( form, name );
		if ( input && text ) {
			input.value = text;
			input.dispatchEvent( new Event( input.tagName === 'SELECT' ? 'change' : 'input', { bubbles: true } ) );
		}
	}

	/** Names, separated by commas, as many as fit a field. */
	function websiteList( names, most ) {
		var out = '';
		names.some( function ( name ) {
			var longer = out ? out + ', ' + name : name;
			if ( longer.length > most ) {
				return true;
			}
			out = longer;
			return false;
		} );
		return out;
	}

	function websiteLine( label, text ) {
		if ( text ) {
			var row = el( 'p', 'wwz-website__line' );
			row.appendChild( el( 'strong', '', label + ' ' ) );
			row.appendChild( document.createTextNode( text ) );
			websiteFound.appendChild( row );
		}
	}

	/** What the area pages will be: how many regions and towns, and how many towns wait for later. */
	function websiteAreas() {
		if ( website.regions > 0 ) {
			var left = website.towns - website.built;
			websiteLine( S.websiteAreas, fmt( S.websiteAreasText, website.regions, website.built ) + ( left > 0 ? ' ' + fmt( S.websiteAreasLeft, left ) : '' ) );
		}
		show( websiteFound, Boolean( websiteFound.firstChild ) );
	}

	/** Put what WPBun found in the fields of the step and say what it was. */
	function websiteUse( found ) {
		websiteFill( 'name', found.name );
		if ( found.kind ) {
			ownKind( found.kind );
			kindSelect.value = 'other';
			kindSelect.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		websiteFill( 'description', String( found.description || '' ).slice( 0, cfg.limits.description_max ) );
		var services = ( found.services || [] ).map( function ( service ) {
			return service.name;
		} );
		websiteFill( 'services', services.join( ', ' ) );
		[ 'email', 'phone', 'street', 'city', 'postcode', 'country', 'hours' ].forEach( function ( name ) {
			websiteFill( name, found[ name ] );
		} );
		var regions = ( found.regions || [] ).map( function ( region ) {
			return region.name;
		} );
		websiteFill( 'area', websiteList( regions.length ? regions : found.towns || [], 160 ) );
		websiteFound.textContent = '';
		websiteLine( S.websiteName, found.name );
		websiteLine( S.websiteKind, found.kind );
		websiteLine( S.websiteContact, [ found.phone, found.email, [ found.street, found.city, found.postcode ].filter( Boolean ).join( ', ' ) ].filter( Boolean ).join( ' · ' ) );
		websiteLine( S.websiteServices, services.join( ', ' ) );
		websiteLine( S.websitePages, ( found.pages || [] ).join( ', ' ) );
		websiteAreas();
		var note = el( 'p', 'wwz-help', S.websiteCheck );
		websiteFound.appendChild( note );
		show( websiteFound, true );
	}

	function websiteAsk() {
		var url = websiteUrl.value.trim();
		if ( websiteBusy ) {
			return;
		}
		if ( ! url ) {
			websiteSay( S.websiteMissing, true );
			websiteUrl.focus();
			return;
		}
		websiteBusy = true;
		websiteRead.disabled = true;
		websiteRead.setAttribute( 'aria-busy', 'true' );
		websiteSay( S.websiteReading, false );
		post( 'wpbun_ai_builder_wizard_website', { url: url } ).then( function ( result ) {
			websiteBusy = false;
			websiteRead.disabled = false;
			websiteRead.removeAttribute( 'aria-busy' );
			if ( ! result.ok || ! result.data || ! result.data.found ) {
				websiteSay( ( result.data && result.data.message ) || S.websiteFailed, true );
				return;
			}
			website = result.data;
			// The picture of the page is now the kept screenshot: another way to start takes it away with the website.
			reference = { has: Boolean( website.shot ) };
			websiteUse( result.data.found );
			websiteDesign();
			websiteClone();
			syncDesign();
			websiteSay( S.websiteDone, false );
			save( true );
		} );
	}

	websiteRead.addEventListener( 'click', websiteAsk );
	websiteUrl.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Enter' ) {
			event.preventDefault();
			websiteAsk();
		}
	} );
	syncWebsite();

