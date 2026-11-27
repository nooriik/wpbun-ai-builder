	// ------------------------------------------------------------------ The design of the website (round 10)

	// What WPBun captured of the owner's website: a picture of the top of the home page when it took one, and the
	// look read from the page's code. It is a guide for layout and look; a switch lets the owner take the plain look.

	/** Whether the new website follows the look of the owner's website. */
	function websiteLook() {
		return fromWebsite() && Boolean( website.has && website.design ) && ! website.plain;
	}

	function websiteSwatch( colour, name ) {
		var dot = el( 'span', 'wwz-website__swatch' );
		dot.style.backgroundColor = colour;
		dot.title = name + ' ' + colour;
		dot.setAttribute( 'role', 'img' );
		dot.setAttribute( 'aria-label', name + ' ' + colour );
		return dot;
	}

	/** One line of the look: a label in bold and what was read. */
	function websiteLookLine( node, label, text ) {
		node.textContent = '';
		node.appendChild( el( 'strong', '', label + ' ' ) );
		node.appendChild( document.createTextNode( text ) );
	}

	/** Show the captured design, or hide the block when none was read. */
	function websiteDesign() {
		var box = root.querySelector( '[data-website-design]' );
		var design = website.has ? website.design : null;
		show( box, Boolean( design ) );
		if ( ! design ) {
			return;
		}
		var shot = box.querySelector( '[data-website-shot]' );
		if ( website.thumb ) {
			shot.src = website.thumb;
		}
		show( shot, Boolean( website.thumb ) );
		var swatches = box.querySelector( '[data-website-swatches]' );
		swatches.textContent = '';
		swatches.appendChild( el( 'strong', '', S.websiteColours + ' ' ) );
		[ design.colours.page, design.colours.text, design.colours.primary, design.colours.secondary ].forEach( function ( colour, at ) {
			if ( /^#[0-9a-f]{6}$/.test( colour || '' ) ) {
				swatches.appendChild( websiteSwatch( colour, [ S.websiteSwatchPage, S.websiteSwatchText, S.websiteSwatchMain, S.websiteSwatchSecond ][ at ] ) );
			}
		} );
		var shape = { pill: S.websitePill, square: S.websiteSquareBtn, rounded: S.websiteRounded }[ design.button.shape ];
		var corners = design.radius > 0 ? fmt( S.websiteRadius, design.radius ) : design.radius === 0 ? S.websiteSquare : '';
		websiteLookLine( box.querySelector( '[data-website-shape]' ), S.websiteCorners, [ corners, shape, design.dark ? S.websiteDark : '' ].filter( Boolean ).join( ', ' ) );
		var names = [ design.fonts.heading, design.fonts.body ].filter( function ( name, at, list ) {
			return name && list.indexOf( name ) === at;
		} );
		websiteLookLine( box.querySelector( '[data-website-fonts]' ), S.websiteFonts, names.length ? fmt( S.websiteFontsText, names.join( ', ' ) ) : S.websiteFontsNone );
		var toggle = box.querySelector( '[data-website-look]' );
		toggle.setAttribute( 'aria-checked', website.plain ? 'false' : 'true' );
		box.querySelector( '[data-website-look-note]' ).textContent = website.plain ? S.websiteLookOff : S.websiteLookOn + ( website.thumb ? '' : ' ' + S.websiteNoShot );
	}

	root.querySelector( '[data-website-look]' ).addEventListener( 'click', function () {
		if ( ! website.has || websiteBusy ) {
			return;
		}
		website.plain = ! website.plain;
		websiteDesign();
		syncDesign();
		post( 'wpbun_ai_builder_wizard_website', { look: website.plain ? 'plain' : 'site' } ).then( function ( result ) {
			if ( result.ok && result.data && result.data.has ) {
				website = result.data;
				websiteDesign();
				syncDesign();
				save( true );
			}
		} );
	} );
