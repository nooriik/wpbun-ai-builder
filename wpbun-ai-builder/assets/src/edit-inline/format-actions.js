	// The selection inside the text being edited, as two indexes. While the toolbar has the focus the browser may
	// have dropped it, so the last one seen is kept.
	function selected() {
		if ( ! active ) {
			return null;
		}
		var selection = window.getSelection();
		if ( selection && selection.rangeCount ) {
			var range = selection.getRangeAt( 0 );
			if ( active.el.contains( range.startContainer ) && active.el.contains( range.endContainer ) ) {
				var a = indexOf( active.el, range.startContainer, range.startOffset );
				var b = indexOf( active.el, range.endContainer, range.endOffset );
				lastSelection = { el: active.el, start: Math.min( a, b ), end: Math.max( a, b ) };
			}
		}
		return lastSelection && lastSelection.el === active.el ? { start: lastSelection.start, end: lastSelection.end } : null;
	}

	function rangeOf( el, start, end ) {
		var range = document.createRange();
		var a = pointAt( el, start, start !== end );
		var b = pointAt( el, end, false );
		range.setStart( a.node, a.offset );
		range.setEnd( b.node, b.offset );
		return range;
	}

	function select( start, end ) {
		var selection = window.getSelection();
		selection.removeAllRanges();
		selection.addRange( rangeOf( active.el, start, end ) );
		lastSelection = { el: active.el, start: start, end: end };
	}

	// With nothing selected a format goes on the word the caret is in.
	function wordAt( items, at ) {
		var inWord = function ( i ) {
			return !! items[ i ] && typeof items[ i ].ch === 'string' && ! /[\s.,;:!?()\[\]{}"“”«»]/.test( items[ i ].ch );
		};
		var start = at;
		var end = at;
		while ( start > 0 && inWord( start - 1 ) ) {
			start--;
		}
		while ( end < items.length && inWord( end ) ) {
			end++;
		}
		return start === end ? null : { start: start, end: end };
	}

	function formatIn( item, kind ) {
		for ( var i = 0; i < item.f.length; i++ ) {
			if ( item.f[ i ].kind === kind ) {
				return item.f[ i ];
			}
		}
		return null;
	}

	// Whether every character of a stretch has a format.
	function allHave( items, range, kind ) {
		var seen = 0;
		for ( var i = range.start; i < range.end; i++ ) {
			if ( typeof items[ i ].ch !== 'string' ) {
				continue;
			}
			if ( ! formatIn( items[ i ], kind ) ) {
				return false;
			}
			seen++;
		}
		return seen > 0;
	}

	// Bold or italic, on or off, for what is selected (or the word the caret is in).
	function format( kind ) {
		var record = active;
		var at = record && record.can[ kind ] ? selected() : null;
		if ( ! at ) {
			return;
		}
		var items = read( record.el );
		var range = at.start === at.end ? wordAt( items, at.start ) : at;
		if ( ! range ) {
			return;
		}
		var off = allHave( items, range, kind );
		var add = kind === 'bold' ? BOLD : ITALIC;
		for ( var i = range.start; i < range.end; i++ ) {
			var item = items[ i ];
			if ( off ) {
				item.f = item.f.filter( function ( f ) {
					return f.kind !== kind;
				} );
			} else if ( ! formatIn( item, kind ) ) {
				item.f = item.f.concat( add );
			}
		}
		// Putting the selection back takes the focus into the text; a button that was worked with the keyboard keeps it.
		var from = focused();
		write( record.el, items );
		select( at.start, at.end );
		if ( from ) {
			from.focus( { preventScroll: true } );
		}
		touched( record );
		refresh();
		place();
	}

