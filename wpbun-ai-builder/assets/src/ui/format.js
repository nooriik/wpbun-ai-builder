// ---------------------------------------------------------------------- ui/format: sentences

var uiFormat = ( function () {
	/** A sentence with its %s, %d, %1$s places filled, in order or by number. */
	function fmt( text ) {
		var values = Array.prototype.slice.call( arguments, 1 );
		var next = 0;
		return String( text ).replace( /%(?:(\d+)\$)?[sd]/g, function ( match, position ) {
			var index = position ? parseInt( position, 10 ) - 1 : next++;
			return index < values.length ? String( values[ index ] ) : match;
		} );
	}

	return { fmt: fmt };
} )();

