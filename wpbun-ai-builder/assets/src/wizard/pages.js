	// ------------------------------------------------------------------ e. Pages

	var pagesOff = Array.isArray( cfg.pagesOff ) ? cfg.pagesOff.slice() : [];

	function locked( page ) {
		return page.front || page.slug === 'contact';
	}

	function pageRow( page ) {
		var row = el( 'li', 'wwz-pagerow' );
		var words = el( 'div', 'wwz-pagerow__words' );
		var title = el( 'span', 'wwz-pagerow__title', page.title );
		title.id = 'wwz-page-' + page.slug.replace( /[^a-z0-9-]/g, '-' );
		words.appendChild( title );
		// What the build makes: the template's sections less those it leaves out (client logos, reviews). A site
		// from scratch has no fixed sections: they are picked for the business (WPBun's AI), or are the plain plan's.
		var made = page.built || page.sections;
		var planned = path === 'scratch' && made.length > 1;
		var text = page.group === 'own_words' ? S.ownWords : planned ? ( scratchAi() ? S.pageByAi : S.pagePlain ) : made.length ? fmt( S.sectionsCount, made.length ) + ': ' + made.join( ', ' ) : '';
		if ( text ) {
			words.appendChild( el( 'span', 'wwz-pagerow__text', text ) );
		}
		row.appendChild( words );
		if ( locked( page ) ) {
			var lock = el( 'span', 'wwz-locked' );
			lock.appendChild( icon( ICONS.lock, 14 ) );
			lock.appendChild( document.createTextNode( S.pageAlways ) );
			row.appendChild( lock );
			return row;
		}
		var on = pagesOff.indexOf( page.slug ) === -1;
		row.classList.toggle( 'is-off', ! on );
		var button = el( 'button', 'wea-switch' );
		button.type = 'button';
		button.setAttribute( 'role', 'switch' );
		button.setAttribute( 'aria-checked', on ? 'true' : 'false' );
		button.setAttribute( 'aria-label', fmt( S.pageSwitch, page.title ) );
		button.setAttribute( 'data-page', page.slug );
		button.appendChild( el( 'span', 'wea-switch__track' ) ).setAttribute( 'aria-hidden', 'true' );
		button.addEventListener( 'click', function () {
			var now = button.getAttribute( 'aria-checked' ) !== 'true';
			button.setAttribute( 'aria-checked', now ? 'true' : 'false' );
			row.classList.toggle( 'is-off', ! now );
			pagesOff = pagesOff.filter( function ( slug ) {
				return slug !== page.slug;
			} );
			if ( ! now ) {
				pagesOff.push( page.slug );
			}
			syncPagesNote();
			save( false );
		} );
		row.appendChild( button );
		return row;
	}

	function drawPages() {
		var box = root.querySelector( '[data-pages]' );
		var one = chosen();
		box.textContent = '';
		if ( ! one ) {
			return;
		}
		var groups = [
			{ key: 'main', title: S.pagesMain, text: '' },
			{ key: 'service', title: S.pagesServices, text: S.pagesServicesText },
			{ key: 'own_words', title: S.pagesOwn, text: S.pagesOwnText },
		];
		var own = ownServices( one );
		groups.forEach( function ( group ) {
			var pages = ( one.page_list || [] ).filter( function ( page ) {
				// From scratch, the Services page is only built when the owner named services.
				return page.group === group.key && ! ( path === 'scratch' && page.slug === 'services' && ! ( own && own.length ) );
			} );
			if ( pages.length === 0 ) {
				return;
			}
			// The template's sample services are another trade's, or WPBun's AI writes them: the owner's own
			// services become the service pages, so the template's list is not shown.
			if ( group.key === 'service' && own !== null ) {
				var said = el( 'div', 'wwz-card' );
				said.appendChild( el( 'h2', 'wwz-card__title', group.title ) );
				said.appendChild( el( 'p', 'wwz-card__text', own.length ? fmt( S.pagesOwnServices, own.join( ', ' ) ) : S.pagesNoServices ) );
				box.appendChild( said );
				return;
			}
			var card = el( 'div', 'wwz-card' );
			var head = el( 'div', 'wwz-group-head' );
			var words = el( 'div' );
			words.appendChild( el( 'h2', 'wwz-card__title', group.title ) );
			if ( group.text ) {
				words.appendChild( el( 'p', 'wwz-card__text', group.text ) );
			}
			head.appendChild( words );
			card.appendChild( head );
			var list = el( 'ul', 'wwz-pagelist' );
			list.setAttribute( 'aria-label', group.title );
			pages.forEach( function ( page ) {
				list.appendChild( pageRow( page ) );
			} );
			card.appendChild( list );
			box.appendChild( card );
		} );
		alsoBuilt( box );
		// From scratch with WPBun's AI: the pages above are the ones every site gets; the plan may add more.
		if ( scratchAi() ) {
			var more = el( 'div', 'wwz-card' );
			more.appendChild( el( 'h2', 'wwz-card__title', S.pagesMaybe ) );
			more.appendChild( el( 'p', 'wwz-card__text', S.pagesMaybeText ) );
			box.appendChild( more );
		}
		syncPagesNote();
		syncCopyNote();
	}

	/** One count with its word: "1 region page", "11 region pages". */
	function pageCount( count, one, many ) {
		return count === 1 ? one : fmt( many, count );
	}

	/**
	 * The pages a site from scratch gets beside the ones with a switch: the region and town pages of a site
	 * started from a website (how many of each, and how many towns are only listed), and the Sitemap page.
	 */
	function alsoBuilt( box ) {
		if ( path !== 'scratch' ) {
			return;
		}
		var rows = [];
		if ( fromWebsite() && website.has && website.regions > 0 ) {
			var left = website.towns - website.built;
			rows.push( [ pageCount( website.regions, S.pagesRegionOne, S.pagesRegions ), S.pagesRegionsText ] );
			if ( website.built > 0 ) {
				rows.push( [ pageCount( website.built, S.pagesTownOne, S.pagesTowns ), left > 0 ? fmt( S.pagesTownsLeft, left ) : S.pagesTownsText ] );
			}
		}
		rows.push( [ S.pagesSitemap, S.pagesSitemapText ] );
		var card = el( 'div', 'wwz-card' );
		card.setAttribute( 'data-pages-also', '' );
		card.appendChild( el( 'h2', 'wwz-card__title', rows.length > 1 ? S.pagesAreas : S.pagesAlso ) );
		var list = el( 'ul', 'wwz-pagelist' );
		rows.forEach( function ( row ) {
			var item = el( 'li', 'wwz-pagerow' );
			var words = el( 'div', 'wwz-pagerow__words' );
			words.appendChild( el( 'span', 'wwz-pagerow__title', row[ 0 ] ) );
			words.appendChild( el( 'span', 'wwz-pagerow__text', row[ 1 ] ) );
			item.appendChild( words );
			list.appendChild( item );
		} );
		card.appendChild( list );
		box.appendChild( card );
	}

	/** Whether this is a site from scratch whose pages WPBun's AI plans. */
	function scratchAi() {
		return path === 'scratch' && cfg.aiReady && ! useSample;
	}

	/**
	 * The owner's services when they, not the template's, make the service pages: null when the template's own
	 * services are kept (the same trade, built without AI). The Services field, else "we do/offer ..." in the
	 * description (the build finds them the same way, WPBun_AI_Builder_Own_Content::services()).
	 */
	function ownServices( one ) {
		var typed = value( form, 'services' ).split( /\s*[,;\n]\s*/ ).filter( Boolean );
		if ( typed.length ) {
			return typed.slice( 0, 8 );
		}
		// A site from scratch has no sample services to keep: its service pages are always the owner's own.
		if ( path !== 'scratch' && sameTrade( one ) && ! ( cfg.aiReady && ! useSample ) ) {
			return null;
		}
		var found = value( form, 'description' ).match( /\bwe (?:do|offer|provide|specialise in|specialize in)\s+([^.!?]+)/i );
		return found ? found[ 1 ].split( /\s*,\s*|\s+and\s+/ ).filter( Boolean ).map( function ( name ) {
			return name.charAt( 0 ).toUpperCase() + name.slice( 1 );
		} ).slice( 0, 8 ) : [];
	}

	/**
	 * Whether the owner is in the trade of the template's sample: the kind or the business name has one of its words
	 * (WPBun_AI_Builder_Own_Content::same_trade() asks the same).
	 */
	function sameTrade( one ) {
		var sample = cfg.sampleTrades ? cfg.sampleTrades[ one.slug ] : null;
		var kind = ( kindText() + ' ' + value( form, 'name' ) ).toLowerCase();
		return ! sample || ( sample.words || [] ).some( function ( word ) {
			return kind.indexOf( String( word ).toLowerCase() ) !== -1;
		} );
	}

	/** The kind of business the owner picked, in their words or the list's. */
	function kindText() {
		var pick = value( form, 'business_pick' );
		if ( pick === 'more' ) {
			return value( form, 'business_type' );
		}
		if ( pick === 'other' ) {
			return value( form, 'business_other' );
		}
		var option = pick === '' ? null : kindSelect.querySelector( 'option[value="kind:' + pick + '"]' );
		return option ? option.textContent.trim() : pick;
	}

	/** Who writes the words, and, without AI, a plain line when the template's sample is about another trade. */
	function syncCopyNote() {
		var note = root.querySelector( '[data-provider-note]' );
		var trade = root.querySelector( '[data-sample-trade-note]' );
		var one = chosen();
		var sample = one && cfg.sampleTrades ? cfg.sampleTrades[ one.slug ] : null;
		var ai = cfg.aiReady && ! useSample;
		note.textContent = path === 'scratch' ? ( ai ? ( fromDesign() && reference.has ? S.copyNoteDesign : S.copyNoteScratchAi ) : S.copyNoteScratch ) : ai ? S.copyNoteAi : S.copyNoteSample;
		var other = Boolean( sample && sample.kind ) && ! sameTrade( one );
		trade.textContent = other ? fmt( S.sampleTradeNote, sample.kind.toLowerCase() ) : '';
		show( trade, other && ! ai );
	}

	/** Says which links lead nowhere when a page is off. */
	function syncPagesNote() {
		var one = chosen();
		var note = root.querySelector( '[data-pages-links]' );
		// From scratch, nothing links to a page that is off: the links are made from the pages built.
		if ( ! one || path === 'scratch' ) {
			show( note, false );
			return;
		}
		var off = ( one.page_list || [] ).filter( function ( page ) {
			return pagesOff.indexOf( page.slug ) !== -1 && page.links_from.length;
		} );
		var from = [];
		off.forEach( function ( page ) {
			page.links_from.forEach( function ( title ) {
				var stillBuilt = ( one.page_list || [] ).some( function ( other ) {
					return other.title === title && pagesOff.indexOf( other.slug ) === -1;
				} );
				if ( stillBuilt && from.indexOf( title ) === -1 ) {
					from.push( title );
				}
			} );
		} );
		var sentence = off.length && from.length ? fmt( S.pagesLinked, off.map( function ( page ) {
			return page.title;
		} ).join( ', ' ), from.join( ', ' ) ) : '';
		note.querySelector( 'span' ).textContent = sentence;
		show( note, Boolean( sentence ) );
	}

