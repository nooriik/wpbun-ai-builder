// ---------------------------------------------------------------------- ui/trap: the focus kept inside

var uiTrap = ( function () {
	/** Tab stays inside an open dialog; Escape closes it. */
	function trap( box, onEscape ) {
		box.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				event.preventDefault();
				onEscape();
				return;
			}
			if ( event.key !== 'Tab' ) {
				return;
			}
			var stops = Array.prototype.slice.call( box.querySelectorAll( 'button:not([disabled]), a[href], input, [tabindex="0"]' ) ).filter( function ( node ) {
				return node.offsetParent !== null && ! node.closest( '[hidden]' );
			} );
			if ( stops.length === 0 ) {
				return;
			}
			var first = stops[ 0 ];
			var last = stops[ stops.length - 1 ];
			if ( event.shiftKey && ( document.activeElement === first || ! box.contains( document.activeElement ) || document.activeElement.tagName === 'H2' ) ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		} );
	}

	return { trap: trap };
} )();

