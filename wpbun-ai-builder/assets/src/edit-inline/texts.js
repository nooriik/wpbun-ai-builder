	// The element that holds the words of a marked block: the block's own tag, the link of a button, the summary
	// of a question.
	function holder( marked ) {
		var how = marked.getAttribute( 'data-wpbun-edit' );
		if ( how === 'link' ) {
			return marked.querySelector( '.wp-block-button__link' ) || marked.querySelector( 'a, button' );
		}
		if ( how === 'summary' ) {
			return marked.querySelector( 'summary' );
		}
		return marked;
	}

	function stored( marked ) {
		var slot = cfg.texts[ marked.getAttribute( 'data-wpbun-target' ) ] || {};
		var text = slot[ marked.getAttribute( 'data-wpbun-ref' ) ];
		return text && typeof text.html === 'string' ? text : null;
	}

	// The editable text a click landed in, or null.
	function textAt( node ) {
		var marked = node && node.closest ? node.closest( '[data-wpbun-edit]' ) : null;
		if ( ! marked || ! stored( marked ) ) {
			return null;
		}
		var el = holder( marked );
		if ( ! el || ! el.contains( node ) ) {
			return null;
		}
		// A text that is only links (a row of footer links, "Privacy · Terms"): each link is typed over on its own.
		var piece = el.hasAttribute( 'data-wpbun-pieces' ) && node.closest ? node.closest( 'a[data-wpbun-piece]' ) : null;
		return { marked: marked, el: el, piece: piece && el.contains( piece ) ? piece : null };
	}

	/*
	 * Whether a text is made only of links: two or more, and nothing between them but spaces and separators
	 * (· | • / , – —). Such a text is still saved as one block; only where the caret and the outline go changes.
	 */
	function onlyLinks( el ) {
		var links = el.querySelectorAll( 'a[href]' );
		if ( links.length < 2 || el.querySelector( 'a a, br' ) ) {
			return false;
		}
		var rest = el.cloneNode( true );
		Array.prototype.forEach.call( rest.querySelectorAll( 'a' ), function ( a ) {
			a.remove();
		} );
		return /^[\s\u00a0·|•\/,\-–—]*$/.test( rest.textContent );
	}

	// The words of a text as they are saved: without the marks this script puts on one link while it is edited.
	function htmlOf( record ) {
		if ( ! record.el.hasAttribute( 'data-wpbun-pieces' ) ) {
			return record.el.innerHTML;
		}
		var copy = record.el.cloneNode( true );
		Array.prototype.forEach.call( copy.querySelectorAll( '[data-wpbun-piece]' ), function ( a ) {
			a.removeAttribute( 'data-wpbun-piece' );
			a.removeAttribute( 'contenteditable' );
			a.removeAttribute( 'spellcheck' );
			a.classList.remove( 'wpbun-inline-editing' );
			if ( ! a.classList.length ) {
				a.removeAttribute( 'class' );
			}
		} );
		return copy.innerHTML;
	}

	function markPieces( el ) {
		Array.prototype.forEach.call( el.querySelectorAll( 'a[href]' ), function ( a, i ) {
			a.setAttribute( 'data-wpbun-piece', String( i ) );
		} );
	}

	function dirtyCount() {
		var count = 0;
		records.forEach( function ( record ) {
			count += record.dirty ? 1 : 0;
		} );
		return count;
	}

	function report() {
		tell( { type: 'wpbun-inline:dirty', count: dirtyCount(), editing: active !== null } );
	}

	function say( text, x, y ) {
		if ( ! note ) {
			note = document.createElement( 'div' );
			note.id = 'wpbun-inline-note';
			note.setAttribute( 'role', 'status' );
			document.body.appendChild( note );
		}
		note.textContent = text;
		note.style.display = 'block';
		var width = Math.min( 300, window.innerWidth - 16 );
		note.style.maxWidth = width + 'px';
		if ( x === null ) {
			// A line that belongs to no place on the page: at the foot of the preview, in the middle.
			note.style.left = Math.max( 8, Math.round( ( window.innerWidth - note.offsetWidth ) / 2 ) ) + 'px';
			note.style.top = Math.max( 8, window.innerHeight - note.offsetHeight - 16 ) + 'px';
		} else {
			note.style.left = Math.max( 8, Math.min( x - 20, window.innerWidth - width - 8 ) ) + 'px';
			note.style.top = Math.max( 8, y + 14 ) + 'px';
		}
		window.clearTimeout( noteTimer );
		noteTimer = window.setTimeout( function () {
			note.style.display = 'none';
		}, 4000 );
	}

