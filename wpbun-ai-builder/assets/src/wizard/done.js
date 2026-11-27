	// ------------------------------------------------------------------ g. Done

	/** The sentences under "your website is ready": the privacy policy, pages still to write, steps skipped, the logo. */
	function doneNotes( live1, skipped ) {
		var one = chosen();
		var toWrite = one ? ( one.page_list || [] ).filter( function ( page ) {
			return page.group === 'own_words' && pagesOff.indexOf( page.slug ) === -1;
		} ).map( function ( page ) {
			return page.title;
		} ) : [];
		var more = [];
		// Round 7: the privacy policy is written from the owner's facts and goes live with the other pages.
		var privacy = one && live1 && ( one.page_list || [] ).some( function ( page ) {
			return page.slug === 'privacy' && page.group !== 'own_words' && pagesOff.indexOf( page.slug ) === -1;
		} );
		if ( privacy && S.donePrivacy ) {
			more.push( S.donePrivacy );
		}
		if ( toWrite.length ) {
			more.push( fmt( toWrite.length === 1 ? S.doneToWriteOne : S.doneToWrite, toWrite.join( ', ' ) ) );
		}
		if ( skipped > 0 ) {
			more.push( fmt( S.doneSkipped, skipped ) );
		}
		if ( logoFallback ) {
			// The one line that says why the initials logo was used (audit 1).
			more.push( logoFallback );
		}
		return more;
	}

	/** "What next": the links under the finished website. */
	function doneNextSteps( view, result ) {
		var nextList = view.querySelector( '[data-done-next]' );
		nextList.textContent = '';
		var links = [];
		if ( cfg.seo && result.ai ) {
			links.push( { href: result.ai, title: S.nextSeo, text: S.nextSeoText } );
		}
		links.push( { href: cfg.urls.newPost, title: S.nextBlog, text: S.nextBlogText } );
		links.push( { href: cfg.urls.pages, title: S.nextPages, text: S.nextPagesText } );
		links.push( { href: cfg.urls.overview, title: S.nextOverview, text: S.nextOverviewText } );
		links.forEach( function ( link ) {
			var item = el( 'li' );
			var anchor = el( 'a' );
			anchor.href = link.href;
			var words = el( 'span', 'wwz-next-steps__words' );
			words.appendChild( el( 'span', 'wwz-next-steps__title', link.title ) );
			words.appendChild( el( 'span', 'wwz-next-steps__text', link.text ) );
			anchor.appendChild( words );
			anchor.appendChild( icon( ICONS.arrow, 16 ) );
			item.appendChild( anchor );
			nextList.appendChild( item );
		} );
	}

	/** The small picture of the site: its own page, as a visitor sees it, without the toolbar of the signed-in owner. */
	function doneFrame( view, address ) {
		var shot = view.querySelector( '[data-done-frame]' );
		shot.src = address;
		shot.onload = function () {
			try {
				var doc = shot.contentDocument;
				var style = doc.createElement( 'style' );
				style.textContent = '#wpadminbar{display:none!important}html{margin-top:0!important}';
				doc.head.appendChild( style );
			} catch ( e ) {
				// Another address: shown as it is.
			}
			scaleFrames();
		};
	}

	function showDone( result, drafts, skipped ) {
		var view = section( 'done' );
		var live1 = Boolean( result.home ) && ! drafts;
		view.querySelector( '[data-done-text]' ).textContent = live1 ? S.doneLive : S.doneDrafts;
		var more = doneNotes( live1, skipped );
		var moreNode = view.querySelector( '[data-done-more]' );
		moreNode.textContent = more.join( ' ' );
		show( moreNode, more.length > 0 );
		var address = live1 ? result.home : result.front || cfg.urls.home;
		view.querySelector( '[data-done-view]' ).href = address;
		view.querySelector( '[data-done-address]' ).textContent = address.replace( /^https?:\/\//, '' );
		view.querySelector( '[data-done-edit]' ).href = result.ai || cfg.urls.editAi;
		doneNextSteps( view, result );
		doneFrame( view, address );
		cloneRest( view );
		cfg.built = true;
		go( 'done', current === 'build' );
		scaleFrames();
	}

