	function caretAt( x, y ) {
		var range = null;
		if ( document.caretRangeFromPoint ) {
			range = document.caretRangeFromPoint( x, y );
		} else if ( document.caretPositionFromPoint ) {
			var position = document.caretPositionFromPoint( x, y );
			if ( position ) {
				range = document.createRange();
				range.setStart( position.offsetNode, position.offset );
				range.collapse( true );
			}
		}
		return range;
	}

	function leave() {
		if ( ! active ) {
			return;
		}
		var record = active;
		active = null;
		var edited = record.host || record.el;
		edited.removeAttribute( 'contenteditable' );
		edited.removeAttribute( 'spellcheck' );
		edited.classList.remove( 'wpbun-inline-editing' );
		if ( edited !== record.el && ! edited.classList.length ) {
			edited.removeAttribute( 'class' );
		}
		hideBar();
		if ( document.activeElement === edited ) {
			edited.blur();
		}
		report();
	}

	/*
	 * The line goes around the words, not around the row they stand in. A paragraph is as wide as its column; made
	 * as wide as its words (width: fit-content) the outline fits. Only where nothing moves: the words are measured
	 * before and after, and the element is left alone when they would shift or wrap another way.
	 */
	function fit( el ) {
		if ( ! el || el.hasAttribute( 'data-wpbun-fit' ) ) {
			return;
		}
		el.setAttribute( 'data-wpbun-fit', '0' );
		var style = window.getComputedStyle( el );
		var parent = el.parentElement ? window.getComputedStyle( el.parentElement ).display : '';
		if ( ! /^(block|list-item)$/.test( style.display ) || ! /^(block|flow-root|list-item)$/.test( parent ) || style.cssFloat !== 'none' || ! /^(static|relative)$/.test( style.position ) ) {
			return;
		}
		if ( style.backgroundImage !== 'none' || ! /^(transparent|rgba\(0, 0, 0, 0\))$/.test( style.backgroundColor ) || parseFloat( style.borderLeftWidth ) || parseFloat( style.borderRightWidth ) || parseFloat( style.borderTopWidth ) || parseFloat( style.borderBottomWidth ) ) {
			return;
		}
		var range = document.createRange();
		range.selectNodeContents( el );
		var words = range.getBoundingClientRect();
		var box = el.getBoundingClientRect();
		if ( ! words.width || box.width - words.width < 24 ) {
			return;
		}
		var names = [ 'wpbun-inline-fit' ];
		if ( /center/.test( style.textAlign ) ) {
			names.push( 'wpbun-inline-fit-center' );
		} else if ( /right|end/.test( style.textAlign ) && style.direction !== 'rtl' ) {
			names.push( 'wpbun-inline-fit-end' );
		}
		names.forEach( function ( name ) {
			el.classList.add( name );
		} );
		var after = range.getBoundingClientRect();
		var next = el.getBoundingClientRect();
		var moved = Math.abs( after.left - words.left ) > 1 || Math.abs( after.top - words.top ) > 1 || Math.abs( after.width - words.width ) > 1 || Math.abs( after.height - words.height ) > 1 || Math.abs( next.height - box.height ) > 1;
		if ( moved ) {
			names.forEach( function ( name ) {
				el.classList.remove( name );
			} );
			return;
		}
		el.setAttribute( 'data-wpbun-fit', '1' );
	}

	window.addEventListener( 'mouseover', function ( event ) {
		if ( on && event.target.closest ) {
			fit( event.target.closest( '[data-wpbun-inline]' ) );
		}
	}, true );

	/** What is kept of a text while it is edited: where it is stored, what was drawn, and what may be done to it. */
	function newRecord( found ) {
		var text = stored( found.marked );
		var record = {
			el: found.el,
			marked: found.marked,
			slot: found.marked.getAttribute( 'data-wpbun-target' ),
			ref: found.marked.getAttribute( 'data-wpbun-ref' ),
			drawn: found.el.innerHTML,
			stored: text.html,
			was: text.was,
			breaks: !! text.breaks,
			swapped: false,
			dirty: false,
			can: formatsOf( found.marked ),
		};
		if ( record.can.button ) {
			record.hrefDrawn = found.el.getAttribute( 'href' );
			record.hrefStored = record.hrefDrawn || '';
			record.href = record.hrefStored;
		}
		records.set( found.el, record );
		return record;
	}

	/** From here on the element shows the stored words, so what is typed over is what is saved. */
	function swapIn( record ) {
			record.el.innerHTML = record.stored;
		record.stored = htmlOf( record );
		record.swapped = true;
		if ( record.el.hasAttribute( 'data-wpbun-pieces' ) ) {
			if ( onlyLinks( record.el ) ) {
				markPieces( record.el );
				record.stored = htmlOf( record );
			} else {
				record.el.removeAttribute( 'data-wpbun-pieces' );
			}
		}
	}

	/** The caret goes where the click was, or to the end of the text. */
	function caretInto( edited, x, y ) {
		var range = typeof x === 'number' ? caretAt( x, y ) : null;
		if ( ! range || ! edited.contains( range.startContainer ) ) {
			range = document.createRange();
			range.selectNodeContents( edited );
			range.collapse( false );
		}
		var selection = window.getSelection();
		selection.removeAllRanges();
		selection.addRange( range );
	}

	function enter( found, x, y ) {
		if ( active && active.el === found.el && ( ! found.piece || active.host === found.piece ) ) {
			// A click in the text that is being edited: the toolbar comes back if Escape put it away.
			showBar();
			return;
		}
		leave();
		var record = records.get( found.el );
		if ( ! record ) {
			record = newRecord( found );
		}
		var pieceAt = found.piece ? found.piece.getAttribute( 'data-wpbun-piece' ) : null;
		if ( ! record.swapped ) {
			swapIn( record );
		}
		// One link of a text made of links: that link is what is typed in, outlined and given the toolbar.
		record.host = null;
		if ( pieceAt !== null && record.el.hasAttribute( 'data-wpbun-pieces' ) ) {
			record.host = record.el.querySelector( 'a[data-wpbun-piece="' + pieceAt + '"]' );
		}
		record.can = record.host ? { piece: true } : formatsOf( record.marked );
		var edited = record.host || record.el;
		if ( ! record.host ) {
			fit( record.el );
		}
		active = record;
		edited.setAttribute( 'contenteditable', plain ? 'plaintext-only' : 'true' );
		edited.setAttribute( 'spellcheck', 'true' );
		edited.classList.add( 'wpbun-inline-editing' );
		edited.focus( { preventScroll: true } );
		caretInto( edited, x, y );
		showBar();
		report();
	}

	function revert( record ) {
		if ( active === record ) {
			leave();
		}
		record.el.innerHTML = record.drawn;
		if ( record.can.button ) {
			if ( record.hrefDrawn === null ) {
				record.el.removeAttribute( 'href' );
			} else {
				record.el.setAttribute( 'href', record.hrefDrawn );
			}
		}
		record.el.classList.remove( 'wpbun-inline-dirty' );
		records.delete( record.el );
	}

	function touched( record ) {
		record.dirty = htmlOf( record ) !== record.stored || ( !! record.can.button && record.href !== record.hrefStored );
		record.el.classList.toggle( 'wpbun-inline-dirty', record.dirty );
		report();
	}

