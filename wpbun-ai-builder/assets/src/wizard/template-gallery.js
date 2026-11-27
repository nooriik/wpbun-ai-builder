	// ------------------------------------------------------------------ b. Template

	// The templates installed on this site, described in full (pages, pictures). A template of WPBun's repository is
	// added here once it is downloaded (docs/wordpress-builder/template-repository.md).
	var templates = cfg.templates || [];
	// One page of WPBun's list, as the gallery shows it.
	var gallery = { page: 1, kind: '', q: '', state: 'loading', rows: [], meta: { page: 1, last_page: 1, total: 0, kinds: [] }, asked: 0 };
	var busy = '';
	var designInput = form.querySelector( '[data-design]' );
	var grid = root.querySelector( '[data-template-grid]' );
	var search = root.querySelector( '[data-template-search]' );
	var pager = root.querySelector( '[data-template-pager]' );
	var offline = root.querySelector( '[data-template-offline]' );
	var searchTimer = 0;

	function template( slug ) {
		return templates.filter( function ( one ) {
			return one.slug === slug;
		} )[ 0 ] || null;
	}

	function chosen() {
		return template( designInput.value );
	}

	function fold( text ) {
		var folded = String( text || '' ).toLowerCase();
		if ( folded.normalize ) {
			folded = folded.normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
		}
		return folded;
	}

	/** The installed templates as cards, for when WPBun cannot be reached; searched here. */
	function localRows() {
		var words = fold( search.value ).split( /\s+/ ).filter( Boolean );
		return templates.filter( function ( one ) {
			// A design that is never a card (the clean design of "Start from scratch").
			if ( one.listed === false ) {
				return false;
			}
			var hay = fold( [ one.name, one.kind, one.best_for, one.description ].join( ' ' ) );
			return words.every( function ( word ) {
				return hay.indexOf( word ) !== -1;
			} );
		} ).map( function ( one ) {
			return { slug: one.slug, name: one.name, kind: one.kind, best_for: one.best_for, description: one.description, pages: one.pages, thumbnail: one.images ? one.images.card : '', installed: one.version || '1' };
		} );
	}

	/** What the grid shows: WPBun's page, or the installed templates when WPBun cannot be reached. */
	function shownTemplates() {
		return gallery.state === 'ok' ? gallery.rows : ( gallery.state === 'loading' ? [] : localRows() );
	}

	/**
	 * Ask WPBun for one page of its list (kind, search). `fresh` is "Try again". Without a list of more designs
	 * (cfg.remote false: only the designs on this site) nothing is asked: the designs on this site are shown.
	 */
	function loadPage( page, fresh ) {
		var asked = ++gallery.asked;
		gallery.page = Math.max( 1, page );
		if ( ! cfg.remote ) {
			gallery.state = 'local';
			drawFilters();
			drawGallery();
			return Promise.resolve();
		}
		if ( gallery.state !== 'ok' ) {
			gallery.state = 'loading';
		}
		drawGallery();
		return post( 'wpbun_ai_builder_templates', { page: gallery.page, kind: gallery.kind, q: gallery.q, fresh: fresh ? 1 : '' } ).then( function ( result ) {
			if ( asked !== gallery.asked ) {
				return;
			}
			var data = result.ok && result.data && Array.isArray( result.data.templates ) ? result.data : null;
			gallery.state = data && data.state === 'ok' ? 'ok' : 'failed';
			gallery.rows = data && data.state === 'ok' ? data.templates : [];
			// WPBun answered that its template library is off: its own sentence, not "cannot be reached".
			gallery.message = data && data.code === 'unavailable' && data.message ? data.message : '';
			gallery.meta = data && data.meta ? data.meta : { page: 1, last_page: 1, total: 0, kinds: [] };
			drawFilters();
			drawGallery();
		} );
	}

	function drawFilters() {
		var box = root.querySelector( '[data-template-filters]' );
		var kinds = gallery.state === 'ok' ? ( gallery.meta.kinds || [] ) : [];
		box.textContent = '';
		// A filter with one kind filters nothing: shown from two kinds on, as the builder's template picker does.
		show( box, kinds.length > 1 || gallery.kind !== '' );
		[ { slug: '', name: S.all } ].concat( kinds ).forEach( function ( kind ) {
			var button = el( 'button', 'wwz-filter', kind.name );
			button.type = 'button';
			button.setAttribute( 'aria-pressed', gallery.kind === kind.slug ? 'true' : 'false' );
			button.addEventListener( 'click', function () {
				gallery.kind = kind.slug;
				drawFilters();
				loadPage( 1, false );
			} );
			box.appendChild( button );
		} );
	}

	/** One card of the gallery: the button that picks the template, and the eye button that opens its preview. */
	function templateCard( one, isPicked, focusable ) {
		var card = el( 'div', 'wwz-tpl' + ( isPicked ? ' is-picked' : '' ) + ( one.slug === busy ? ' is-busy' : '' ) );
		card.setAttribute( 'data-template', one.slug );
		var pick = el( 'button', 'wwz-tpl__pick' );
		pick.type = 'button';
		pick.setAttribute( 'role', 'radio' );
		pick.setAttribute( 'aria-checked', isPicked ? 'true' : 'false' );
		pick.tabIndex = focusable ? 0 : -1;
		var image = el( 'span', 'wwz-tpl__image' );
		if ( one.thumbnail ) {
			var img = el( 'img' );
			img.src = one.thumbnail;
			img.alt = '';
			img.loading = 'lazy';
			img.width = 640;
			img.height = 400;
			image.appendChild( img );
		}
		pick.appendChild( image );
		var body = el( 'span', 'wwz-tpl__body' );
		var top = el( 'span', 'wwz-tpl__top' );
		top.appendChild( el( 'span', 'wwz-tpl__name', one.name ) );
		var check = el( 'span', 'wwz-tpl__check' );
		check.appendChild( icon( ICONS.check, 12 ) );
		check.appendChild( document.createTextNode( S.selected ) );
		top.appendChild( check );
		body.appendChild( top );
		// The card: picture, name and one short line (the kind). The pages, "Made for" and the description are in
		// the template's preview, behind the eye button.
		var line = one.slug === busy ? fmt( S.downloading, one.name ) : one.kind;
		if ( line ) {
			body.appendChild( el( 'span', 'wwz-tpl__meta', line ) );
		}
		pick.appendChild( body );
		pick.addEventListener( 'click', function () {
			choose( one.slug, true );
		} );
		card.appendChild( pick );

		var more = el( 'button', 'wea-btn wea-btn--secondary wea-btn--icon wwz-tpl__more' );
		more.type = 'button';
		more.appendChild( icon( ICONS.eye, 16 ) );
		more.appendChild( el( 'span', '', S.preview ) );
		more.setAttribute( 'aria-label', S.preview + ': ' + one.name );
		more.addEventListener( 'click', function () {
			openPreview( one, more );
		} );
		card.appendChild( more );
		return card;
	}

	function drawGallery() {
		var list = shownTemplates();
		var slug = designInput.value;
		// The arrow keys start at the picked card, or at the first when none of the shown is picked.
		var pickedShown = list.some( function ( t ) {
			return t.slug === slug;
		} );
		grid.textContent = '';
		grid.setAttribute( 'aria-busy', gallery.state === 'loading' ? 'true' : 'false' );
		list.forEach( function ( one, index ) {
			grid.appendChild( templateCard( one, one.slug === slug, slug && pickedShown ? one.slug === slug : index === 0 ) );
		} );

		// WPBun cannot be reached: one line and "Try again"; the installed templates stay usable.
		show( offline, gallery.state === 'failed' );
		offline.querySelector( '[data-template-offline-text]' ).textContent = gallery.message || ( templates.length > 0 ? S.offline : S.offlineNone );

		var empty = root.querySelector( '[data-template-empty]' );
		var searched = search.value.trim() !== '' || gallery.kind !== '';
		show( empty, gallery.state !== 'loading' && list.length === 0 && ( gallery.state === 'ok' || templates.length > 0 ) );
		root.querySelector( '[data-template-empty-title]' ).textContent = searched ? fmt( S.noMatch, search.value.trim() ) : S.noTemplates;
		show( root.querySelector( '[data-template-clear]' ), searched );

		var last = gallery.state === 'ok' ? Math.max( 1, gallery.meta.last_page || 1 ) : 1;
		show( pager, last > 1 );
		pager.querySelector( '[data-template-page]' ).textContent = fmt( S.pageOf, gallery.page, last );
		pager.querySelector( '[data-template-prev]' ).disabled = gallery.page <= 1;
		pager.querySelector( '[data-template-next]' ).disabled = gallery.page >= last;

		root.querySelector( '[data-template-count]' ).textContent = gallery.state === 'loading' ? S.loadingTemplates : ( list.length === 1 ? S.oneTemplateShown : fmt( S.templatesShown, list.length ) );
	}

	/** Mark the picked card. */
	function markPicked( slug ) {
		all( grid, '.wwz-tpl' ).forEach( function ( card ) {
			var on = card.getAttribute( 'data-template' ) === slug;
			card.classList.toggle( 'is-picked', on );
			var pick = card.querySelector( '.wwz-tpl__pick' );
			pick.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			pick.tabIndex = on ? 0 : -1;
		} );
	}

	/**
	 * A template was picked: downloaded first when this site does not have it, then kept, and with `move` the wizard
	 * goes on (a click on a card, as in the builder). A failed download says why in one line under the gallery.
	 */
	function choose( slug, move ) {
		if ( busy ) {
			return;
		}
		if ( ! template( slug ) ) {
			busy = slug;
			setError( 'design', '' );
			drawGallery();
			post( 'wpbun_ai_builder_template_install', { slug: slug } ).then( function ( result ) {
				busy = '';
				if ( result.ok && result.data && result.data.template ) {
					templates = templates.filter( function ( one ) {
						return one.slug !== slug;
					} ).concat( [ result.data.template ] );
					// The colours and the sample's trade of the design just downloaded, for the next steps.
					if ( result.data.extras ) {
						cfg.colours = cfg.colours || {};
						cfg.colours[ slug ] = result.data.extras.colours;
						if ( result.data.extras.sample_trade ) {
							cfg.sampleTrades = cfg.sampleTrades || {};
							cfg.sampleTrades[ slug ] = result.data.extras.sample_trade;
						}
					}
					gallery.rows.forEach( function ( row ) {
						if ( row.slug === slug ) {
							row.installed = result.data.version;
						}
					} );
					drawGallery();
					choose( slug, move );
					return;
				}
				drawGallery();
				setError( 'design', ( result.data && result.data.message ) || S.badAnswer );
			} );
			return;
		}
		var changed = designInput.value !== slug;
		designInput.value = slug;
		setError( 'design', '' );
		if ( changed ) {
			// The pages of another template are other pages.
			pagesOff = [];
			previewKey = '';
		}
		markPicked( slug );
		syncMark();
		save( false );
		if ( move && current === 'template' ) {
			next();
		}
	}

