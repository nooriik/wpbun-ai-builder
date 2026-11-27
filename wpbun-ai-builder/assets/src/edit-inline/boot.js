	function ready() {
		var count = 0;
		Array.prototype.forEach.call( document.querySelectorAll( '[data-wpbun-edit]' ), function ( marked ) {
			var el = stored( marked ) ? holder( marked ) : null;
			if ( el ) {
				el.setAttribute( 'data-wpbun-inline', '1' );
				if ( marked.getAttribute( 'data-wpbun-edit' ) !== 'link' && onlyLinks( el ) ) {
					el.setAttribute( 'data-wpbun-pieces', '1' );
					markPieces( el );
				}
				count++;
			}
		} );
		tell( { type: 'wpbun-inline:ready', editable: count } );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
}() );
