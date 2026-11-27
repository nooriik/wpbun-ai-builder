// ---------------------------------------------------------------------- ui/picker: what the dropdowns share

/*
 * The three dropdowns (the editor's picker, the wizard's dropdown over a select, the SEO panel's picker) draw
 * different lists, so each draws its own; what is the same lives here. A list is a state object with
 * `shown` ([ { node } ], the rows in order), `active` (the index the keys are on) and `keys` (the element that has
 * the focus while the list is open: the search field, or the list).
 */
var uiPicker = ( function () {
	/** Puts the keys on a row: the class for the eye, aria-activedescendant for screen readers, and into view. */
	function mark( state, index, scroll ) {
		state.active = index;
		state.shown.forEach( function ( item, at ) {
			item.node.classList.toggle( 'is-active', at === index );
		} );
		if ( state.shown[ index ] ) {
			state.keys.setAttribute( 'aria-activedescendant', state.shown[ index ].node.id );
			if ( scroll !== false ) {
				state.shown[ index ].node.scrollIntoView( { block: 'nearest' } );
			}
		} else {
			state.keys.removeAttribute( 'aria-activedescendant' );
		}
	}

	/** The row an arrow key goes to: the next or the one before, round the ends. */
	function step( active, count, down ) {
		return ( active + ( down ? 1 : count - 1 ) ) % count;
	}

	/** A row joins the list: the mouse over it moves the keys there, a click picks it. */
	function addRow( state, item, pick ) {
		var index = state.shown.length;
		item.node.addEventListener( 'mousemove', function () {
			if ( state.active !== index ) {
				mark( state, index, false );
			}
		} );
		item.node.addEventListener( 'click', function () {
			pick( item );
		} );
		state.shown.push( item );
	}

	/** An open panel: its node, and what closes it without giving the focus back (a click outside, a resize). */
	function panel( node, trigger, close ) {
		return {
			node: node,
			trigger: trigger,
			outside: function ( event ) {
				if ( ! node.contains( event.target ) && ! trigger.contains( event.target ) ) {
					close();
				}
			},
			away: function () {
				close();
			},
		};
	}

	function listen( open ) {
		document.addEventListener( 'mousedown', open.outside, true );
		window.addEventListener( 'resize', open.away );
	}

	function forget( open ) {
		document.removeEventListener( 'mousedown', open.outside, true );
		window.removeEventListener( 'resize', open.away );
	}

	/** Under the button (or over it, where there is more room), as wide as it at least, never past an edge. */
	function place( node, trigger, minWidth, maxHeight ) {
		var box = trigger.getBoundingClientRect();
		var width = Math.min( Math.max( box.width, minWidth ), window.innerWidth - 16 );
		node.style.width = width + 'px';
		node.style.left = Math.max( 8, Math.min( box.left, window.innerWidth - width - 8 ) ) + 'px';
		var below = window.innerHeight - box.bottom - 12;
		var above = box.top - 12;
		if ( below >= 220 || below >= above ) {
			node.style.top = ( box.bottom + 4 ) + 'px';
			node.style.maxHeight = Math.max( 120, Math.min( maxHeight, below ) ) + 'px';
		} else {
			node.style.bottom = ( window.innerHeight - box.top + 4 ) + 'px';
			node.style.maxHeight = Math.max( 120, Math.min( maxHeight, above ) ) + 'px';
		}
	}

	/** The button: a click opens or closes; an arrow key opens. */
	function wireTrigger( trigger, isOpen, open, close ) {
		trigger.addEventListener( 'click', function () {
			if ( isOpen() ) {
				close();
			} else {
				open();
			}
		} );
		trigger.addEventListener( 'keydown', function ( event ) {
			if ( ! isOpen() && ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) ) {
				event.preventDefault();
				open();
			}
		} );
	}

	return { mark: mark, step: step, addRow: addRow, panel: panel, listen: listen, forget: forget, place: place, wireTrigger: wireTrigger };
} )();

