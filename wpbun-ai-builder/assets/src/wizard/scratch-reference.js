	// ------------------------------------------------------------------ Start from scratch (round 8)

	var SCRATCH = 'base';

	/** Pick the clean design, downloading it when this site does not have it yet. Resolves true when it is picked. */
	function useScratch() {
		var pick = function () {
			if ( designInput.value !== SCRATCH ) {
				designInput.value = SCRATCH;
				pagesOff = [];
				previewKey = '';
			}
			setFormError( '' );
			save( true );
			return true;
		};
		if ( template( SCRATCH ) ) {
			return Promise.resolve( pick() );
		}
		return post( 'wpbun_ai_builder_template_install', { slug: SCRATCH } ).then( function ( result ) {
			if ( result.ok && result.data && result.data.template ) {
				templates = templates.filter( function ( one ) {
					return one.slug !== SCRATCH;
				} ).concat( [ result.data.template ] );
				if ( result.data.extras ) {
					cfg.colours = cfg.colours || {};
					cfg.colours[ SCRATCH ] = result.data.extras.colours;
				}
				return pick();
			}
			setFormError( ( result.data && result.data.message ) || S.scratchFailed );
			return false;
		} );
	}

	grid.addEventListener( 'keydown', function ( event ) {
		var picks = all( grid, '.wwz-tpl__pick' );
		var at = picks.indexOf( document.activeElement );
		if ( at === -1 ) {
			return;
		}
		var to = -1;
		if ( event.key === 'ArrowRight' || event.key === 'ArrowDown' ) {
			to = ( at + 1 ) % picks.length;
		} else if ( event.key === 'ArrowLeft' || event.key === 'ArrowUp' ) {
			to = ( at - 1 + picks.length ) % picks.length;
		} else if ( event.key === 'Home' ) {
			to = 0;
		} else if ( event.key === 'End' ) {
			to = picks.length - 1;
		}
		if ( to !== -1 ) {
			event.preventDefault();
			picks.forEach( function ( pick, index ) {
				pick.tabIndex = index === to ? 0 : -1;
			} );
			picks[ to ].focus();
		}
	} );
	// Search and kinds are WPBun's: a pause in typing asks for page 1 of what was typed.
	search.addEventListener( 'input', function () {
		window.clearTimeout( searchTimer );
		searchTimer = window.setTimeout( function () {
			gallery.q = search.value.trim();
			if ( gallery.state === 'ok' || gallery.state === 'loading' ) {
				loadPage( 1, false );
			} else {
				drawGallery();
			}
		}, 300 );
	} );
	search.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Enter' ) {
			event.preventDefault();
		}
	} );
	root.querySelector( '[data-template-clear]' ).addEventListener( 'click', function () {
		search.value = '';
		gallery.q = '';
		gallery.kind = '';
		drawFilters();
		loadPage( 1, false );
		search.focus();
	} );
	offline.querySelector( '[data-template-retry]' ).addEventListener( 'click', function () {
		loadPage( gallery.page, true );
	} );
	pager.querySelector( '[data-template-prev]' ).addEventListener( 'click', function () {
		loadPage( gallery.page - 1, false ).then( function () {
			grid.scrollIntoView( { block: 'start' } );
		} );
	} );
	pager.querySelector( '[data-template-next]' ).addEventListener( 'click', function () {
		loadPage( gallery.page + 1, false ).then( function () {
			grid.scrollIntoView( { block: 'start' } );
		} );
	} );

	// The large preview.
	var dialog = root.querySelector( '[data-preview-dialog]' );
	var dialogFor = null;
	var dialogOpener = null;
	var shotView = dialog.querySelector( '[data-shot-view]' );
	var shotImage = dialog.querySelector( '[data-shot-image]' );

	function setShot( kind ) {
		var one = dialogFor;
		var images = one.images || { card: one.thumbnail || '' };
		var source = images[ kind ] || images.card || '';
		all( dialog, '[data-shot]' ).forEach( function ( button ) {
			var on = button.getAttribute( 'data-shot' ) === kind;
			button.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			button.tabIndex = on ? 0 : -1;
		} );
		shotView.classList.toggle( 'is-phone', kind === 'phone' );
		shotView.scrollTop = 0;
		shotImage.src = source;
		shotImage.alt = fmt( S.shotAlt, one.name );
	}

	/**
	 * The preview of a card: an installed template is described here; another is asked of WPBun (its pages and
	 * pictures), and the dialog is filled in again when the answer comes.
	 */
	function openPreview( row, opener ) {
		var one = template( row.slug ) || row;
		fillPreview( one, opener );
		if ( ! template( row.slug ) && ! row.page_list ) {
			post( 'wpbun_ai_builder_template_detail', { slug: row.slug } ).then( function ( result ) {
				if ( result.ok && result.data && dialogFor === one && ! dialog.hidden ) {
					fillPreview( result.data, opener );
				}
			} );
		}
	}

	function fillPreview( one, opener ) {
		dialogFor = one;
		dialogOpener = opener;
		dialog.querySelector( '[data-preview-title]' ).textContent = one.name;
		dialog.querySelector( '[data-preview-for]' ).textContent = one.best_for ? fmt( S.madeFor, one.best_for.replace( /\.$/, '' ) ) : one.kind;
		dialog.querySelector( '[data-preview-text]' ).textContent = one.description || '';
		dialog.querySelector( '[data-preview-pages-title]' ).textContent = S.pagesTitle + ' (' + one.pages + ')';
		var list = dialog.querySelector( '[data-preview-pages]' );
		list.textContent = '';
		var services = ( one.page_list || [] ).filter( function ( page ) {
			return page.group === 'service';
		} );
		( one.page_list || [] ).forEach( function ( page ) {
			if ( page.group === 'service' ) {
				return;
			}
			var item = el( 'li' );
			item.appendChild( el( 'p', 'wwz-plan__page', page.title ) );
			item.appendChild( el( 'p', 'wwz-plan__sections', page.group === 'own_words' ? S.ownWords : page.sections.join( ', ' ) ) );
			list.appendChild( item );
			if ( page.slug === 'services' && services.length ) {
				var group = el( 'li' );
				group.appendChild( el( 'p', 'wwz-plan__page', fmt( S.servicePages, services.length ) ) );
				group.appendChild( el( 'p', 'wwz-plan__sections', services.map( function ( one2 ) {
					return one2.title;
				} ).join( ', ' ) ) );
				list.appendChild( group );
			}
		} );
		var demo = dialog.querySelector( '[data-preview-demo]' );
		show( demo, Boolean( one.demo ) );
		if ( one.demo ) {
			demo.querySelector( 'a' ).href = one.demo;
		}
		dialog.querySelector( '[data-preview-use]' ).textContent = designInput.value === one.slug ? S.keepTemplate : S.useTemplate;
		var wasOpen = ! dialog.hidden;
		show( dialog, true );
		setShot( 'desktop' );
		if ( ! wasOpen ) {
			dialog.querySelector( '[data-preview-title]' ).focus();
		}
	}

	function closePreview() {
		show( dialog, false );
		if ( dialogOpener && document.body.contains( dialogOpener ) ) {
			dialogOpener.focus();
		}
	}

	all( dialog, '[data-preview-close]' ).forEach( function ( button ) {
		button.addEventListener( 'click', closePreview );
	} );
	dialog.addEventListener( 'click', function ( event ) {
		if ( event.target === dialog ) {
			closePreview();
		}
	} );
	dialog.querySelector( '[data-preview-use]' ).addEventListener( 'click', function () {
		var one = dialogFor;
		show( dialog, false );
		choose( one.slug, true );
	} );
	all( dialog, '[data-shot]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			setShot( button.getAttribute( 'data-shot' ) );
		} );
		button.addEventListener( 'keydown', function ( event ) {
			if ( [ 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown' ].indexOf( event.key ) !== -1 ) {
				event.preventDefault();
				var to = button.getAttribute( 'data-shot' ) === 'desktop' ? 'phone' : 'desktop';
				setShot( to );
				dialog.querySelector( '[data-shot="' + to + '"]' ).focus();
			}
		} );
	} );

	trap( dialog, closePreview );

