	// ------------------------------------------------------------------ the preview

	var PREVIEW_CSS = [
		'html.wpbun-selecting, html.wpbun-selecting * { cursor: crosshair !important; }',
		'.wpbun-pick-section { outline: 1px dashed #3D8BD9 !important; outline-offset: -1px; }',
		'.wpbun-nav-flash { outline: 2px solid #3D8BD9 !important; outline-offset: -2px; }',
		// One line, in the blue the text editor of the preview uses too (assets/edit-inline.css): no second ring.
		'.wpbun-pick-item { outline: 2px solid #3D8BD9 !important; outline-offset: 2px; border-radius: 4px; }',
		'#wpbun-pick-tag { position: fixed; z-index: 2147483647; pointer-events: none; background: #0057A5; color: #fff; font: 500 12px/1 -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; padding: 4px 8px; border-radius: 4px; white-space: nowrap; }',
	].join( '\n' );

	function frameDoc() {
		try {
			return ui.frame.contentDocument;
		} catch ( e ) {
			return null;
		}
	}

	function clearMarks( doc ) {
		Array.prototype.forEach.call( doc.querySelectorAll( '.wpbun-pick-section, .wpbun-pick-item' ), function ( node ) {
			node.classList.remove( 'wpbun-pick-section', 'wpbun-pick-item' );
		} );
		var tag = doc.getElementById( 'wpbun-pick-tag' );
		if ( tag ) {
			tag.style.display = 'none';
		}
	}

	function pickFrom( node, wholeSection ) {
		var item = node && node.closest ? node.closest( '[data-wpbun-ref]' ) : null;
		if ( ! item ) {
			return null;
		}
		if ( wholeSection && item.getAttribute( 'data-wpbun-kind' ) !== 'section' ) {
			var section = item.parentElement ? item.parentElement.closest( '[data-wpbun-kind="section"]' ) : null;
			item = section || item;
		}
		return item;
	}

	function describe( item ) {
		var words = ( item.getAttribute( 'data-wpbun-kind' ) === 'picture' ? ( item.querySelector( 'img' ) || {} ).alt || '' : item.textContent || '' ).replace( /\s+/g, ' ' ).trim();
		var target = item.getAttribute( 'data-wpbun-target' );
		var kind = item.getAttribute( 'data-wpbun-kind' );
		var label = item.getAttribute( 'data-wpbun-label' );
		if ( kind === 'section' && target !== 'page' ) {
			label = target === 'header' ? __( 'Header', D ) : __( 'Footer', D );
		}
		return {
			target: target,
			ref: item.getAttribute( 'data-wpbun-ref' ),
			section: item.getAttribute( 'data-wpbun-section' ),
			kind: kind,
			label: label,
			text: kind === 'section' ? '' : ( words.length > 32 ? words.slice( 0, 30 ) + '…' : words ),
		};
	}

	/** While picking, the part under the pointer is outlined and named. */
	function frameMove( doc, tag, event ) {
		if ( ! selecting ) {
			return;
		}
		clearMarks( doc );
		var item = pickFrom( event.target, event.shiftKey );
		if ( ! item ) {
			return;
		}
		var section = item.closest( '[data-wpbun-kind="section"]' );
		if ( section && section !== item ) {
			section.classList.add( 'wpbun-pick-section' );
		}
		item.classList.add( 'wpbun-pick-item' );
		var box = item.getBoundingClientRect();
		tag.textContent = item.getAttribute( 'data-wpbun-label' ) + ' · ' + __( 'Edit with AI', D );
		tag.style.display = 'block';
		tag.style.left = Math.max( 4, box.left ) + 'px';
		tag.style.top = Math.max( 4, box.top - 26 ) + 'px';
	}

	/** A click in the preview: picks a part while picking; otherwise a link opens its page here. */
	function frameClick( tag, event ) {
		var link = event.target.closest ? event.target.closest( 'a[href]' ) : null;
		if ( selecting ) {
			event.preventDefault();
			event.stopPropagation();
			var item = pickFrom( event.target, event.shiftKey );
			if ( item ) {
				addPick( describe( item ) );
				tag.textContent = __( 'Added', D );
			}
			return;
		}
		if ( link ) {
			// The preview stays on the page being edited. A link to another page of the site opens that page here.
			event.preventDefault();
			// A page without a text to type into: its links lead to the other pages, here.
			followLink( link.href, true );
		}
	}

	/** The Pages panel marks the section the preview is showing. */
	function frameSpy( doc ) {
		var spying = 0;
		doc.defaultView.addEventListener( 'scroll', function () {
			if ( ! spying ) {
				spying = doc.defaultView.requestAnimationFrame( function () {
					spying = 0;
					spySections();
				} );
			}
		}, { passive: true } );
		nav.inView = null;
		spySections();
	}

	function wireFrame() {
		var doc = frameDoc();
		if ( ! doc || ! doc.documentElement || ! doc.body || doc.documentElement.getAttribute( 'data-wpbun-wired' ) ) {
			return;
		}
		doc.documentElement.setAttribute( 'data-wpbun-wired', '1' );
		var style = doc.createElement( 'style' );
		style.textContent = PREVIEW_CSS;
		doc.head.appendChild( style );
		var tag = doc.createElement( 'div' );
		tag.id = 'wpbun-pick-tag';
		tag.style.display = 'none';
		doc.body.appendChild( tag );
		doc.documentElement.classList.toggle( 'wpbun-selecting', selecting );

		doc.addEventListener( 'mousemove', function ( event ) {
			frameMove( doc, tag, event );
		}, true );

		doc.addEventListener( 'click', function ( event ) {
			frameClick( tag, event );
		}, true );

		// A press in the preview is a press outside an open menu or dropdown of the screen.
		doc.addEventListener( 'mousedown', function () {
			if ( openMenu ) {
				openMenu.close( false );
			}
		}, true );

		frameSpy( doc );

		doc.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
		}, true );

		doc.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && selecting ) {
				setSelecting( false );
				ui.select.focus();
			}
		} );
	}

	function pageByLink( href ) {
		var trim = function ( path ) {
			return String( path ).replace( /^\/+|\/+$/g, '' );
		};
		var url;
		var base;
		try {
			base = new URL( config.home );
			url = new URL( href, config.home );
		} catch ( e ) {
			return null;
		}
		if ( url.origin !== base.origin ) {
			return null;
		}
		// A draft has no address of its own yet (?page_id=12): it is found by its number, or by the path it will have.
		var id = url.searchParams.get( 'page_id' ) || url.searchParams.get( 'p' );
		var path = trim( url.pathname );
		var under = trim( base.pathname );
		var inner = under && path.indexOf( under ) === 0 ? trim( path.slice( under.length ) ) : path;
		var found = null;
		( state.pages || [] ).forEach( function ( page ) {
			if ( found ) {
				return;
			}
			if ( id ) {
				found = String( page.id ) === id ? page : null;
				return;
			}
			var own = null;
			try {
				own = new URL( page.link );
			} catch ( e ) {
				own = null;
			}
			if ( own && ! own.searchParams.get( 'page_id' ) && ! own.searchParams.get( 'p' ) ) {
				found = trim( own.pathname ) === path || ( page.path && page.path === inner ) ? page : null;
			} else if ( page.path ) {
				found = page.path === inner ? page : null;
			}
		} );
		return found;
	}

	/** Follow a link of the preview: a page of this site opens in the screen, anything else in a new tab. */
	function followLink( href, onlyHere ) {
		if ( ! /^https?:\/\//i.test( href ) ) {
			return;
		}
		var to = pageByLink( href );
		if ( to ) {
			if ( to.id !== state.post ) {
				openPage( to.id );
			}
		} else if ( ! onlyHere ) {
			window.open( href, '_blank', 'noopener' );
		}
	}

	function addPick( pick ) {
		var twice = picks.some( function ( other ) {
			return other.ref === pick.ref && other.target === pick.target;
		} );
		if ( twice ) {
			return;
		}
		if ( picks.length >= MAX_PICKS ) {
			speak( sprintf( /* translators: %d: the most parts one message can be about. */ __( 'One message can be about %d parts at most.', D ), MAX_PICKS ) );
			return;
		}
		picks.push( pick );
		renderPicks();
		speak( sprintf( /* translators: %s: what was picked. */ __( 'Picked: %s', D ), pick.label ) );
	}

	function setSelecting( on ) {
		selecting = on;
		ui.select.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		ui.select.classList.toggle( 'is-on', on );
		ui.hint.hidden = ! on;
		var doc = frameDoc();
		if ( doc && doc.documentElement ) {
			doc.documentElement.classList.toggle( 'wpbun-selecting', on );
			if ( ! on ) {
				clearMarks( doc );
			}
		}
		ui.select.title = on ? __( 'Stop selecting. Typing into the texts of the page works again.', D ) : __( 'Point a part of the page out to the AI', D );
		// Picking and typing into a text do not go together: typing rests while Select is on.
		postInline( { type: 'wpbun-inline:mode', on: ! on } );
	}

	var statusTone = '';
	var statusText = '';

