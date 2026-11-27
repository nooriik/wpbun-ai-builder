	function fail( text ) {
		ui.error.textContent = text;
		ui.error.hidden = ! text;
		if ( text ) {
			ui.input.setAttribute( 'aria-invalid', 'true' );
		} else {
			ui.input.removeAttribute( 'aria-invalid' );
		}
		place();
	}

	// The words a link would go around stay marked while the address is typed (the caret is in the field then).
	function mark( range ) {
		if ( ! window.CSS || ! CSS.highlights || typeof window.Highlight !== 'function' ) {
			return;
		}
		if ( range ) {
			CSS.highlights.set( 'wpbun-inline-link', new window.Highlight( range ) );
		} else {
			CSS.highlights.delete( 'wpbun-inline-link' );
		}
	}

	function openLink() {
		var record = active;
		if ( ! record || ! ( record.can.link || record.can.button || record.can.piece ) ) {
			return;
		}
		showBar();
		var value = '';
		var target = null;
		if ( record.can.button ) {
			selected();
			value = record.href || '';
		} else if ( record.can.piece ) {
			// The address of this one link.
			selected();
			value = record.host.getAttribute( 'href' ) || '';
		} else {
			target = linkTarget();
			if ( ! target || ( ! target.link && ! target.range ) ) {
				var box = record.el.getBoundingClientRect();
				say( word( 'select_first' ), box.left + 20, box.bottom );
				return;
			}
			value = target.link ? ( target.link.el.getAttribute( 'href' ) || '' ) : '';
			var from = target.range || target.at;
			if ( target.whole ) {
				// The whole link, wherever in it the caret is.
				var first = -1;
				var last = -1;
				target.items.forEach( function ( item, i ) {
					if ( formatIn( item, 'link' ) === target.link ) {
						first = first < 0 ? i : first;
						last = i + 1;
					}
				} );
				from = { start: first, end: last };
			}
			mark( rangeOf( record.el, from.start, from.end ) );
		}
		pending = { target: target };
		ui.tools.hidden = true;
		ui.panel.hidden = false;
		ui.remove.hidden = ! ( target && target.link );
		ui.link.setAttribute( 'aria-expanded', 'true' );
		ui.input.value = value;
		fail( '' );
		place();
		ui.input.focus( { preventScroll: true } );
		ui.input.select();
	}

	function closeLink( toText ) {
		pending = null;
		mark( null );
		ui.panel.hidden = true;
		ui.tools.hidden = false;
		ui.link.setAttribute( 'aria-expanded', 'false' );
		fail( '' );
		if ( toText ) {
			backToText();
			refresh();
		}
		place();
	}

	function applyLink() {
		var record = active;
		if ( ! record || ! pending ) {
			return;
		}
		var href = address( ui.input.value );
		if ( href === null ) {
			fail( word( 'bad_address' ) );
			return;
		}
		if ( record.can.button ) {
			if ( ! href ) {
				fail( word( 'no_address' ) );
				return;
			}
			record.href = href;
			record.el.setAttribute( 'href', href );
			touched( record );
		} else if ( record.can.piece ) {
			if ( ! href ) {
				fail( word( 'no_address' ) );
				return;
			}
			record.host.setAttribute( 'href', href );
			touched( record );
		} else if ( ! href ) {
			// An emptied address takes the link away.
			if ( pending.target.link ) {
				removeLink( pending.target );
			}
		} else {
			setLink( pending.target, href );
		}
		closeLink( true );
	}

	document.addEventListener( 'selectionchange', function () {
		if ( ! active || ! on ) {
			return;
		}
		var selection = window.getSelection();
		if ( ! selection.rangeCount || ! active.el.contains( selection.anchorNode ) ) {
			return;
		}
		if ( ! barOpen && host ) {
			// Escape in the toolbar put it away; selecting other words brings it back.
			var at = selected();
			if ( ! selection.isCollapsed && at && ! ( putAway && putAway.start === at.start && putAway.end === at.end ) ) {
				showBar();
			}
			return;
		}
		refresh();
	} );
	window.addEventListener( 'scroll', placeSoon, true );
	window.addEventListener( 'resize', placeSoon );

	function setMode( value ) {
		on = !! value;
		if ( ! on ) {
			hidePicture();
		}
		document.documentElement.classList.toggle( 'wpbun-inline-on', on );
		if ( ! on ) {
			leave();
			if ( note ) {
				note.style.display = 'none';
			}
		}
	}

