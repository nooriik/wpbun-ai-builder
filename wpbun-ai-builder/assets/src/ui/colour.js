// ---------------------------------------------------------------------- ui/colour: the sums of brandLogic.js

var uiColour = ( function () {
	/** `#1a2b3c` from `#1A2B3C`, `1a2b3c` or `#abc`; null for anything else. */
	function normaliseHex( text ) {
		var match = /^\s*#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})\s*$/.exec( String( text || '' ) );
		if ( ! match ) {
			return null;
		}
		var hex = match[ 1 ].toLowerCase();
		if ( hex.length === 3 ) {
			hex = hex.replace( /./g, function ( c ) {
				return c + c;
			} );
		}
		return '#' + hex;
	}

	/** Relative luminance as WCAG 2 defines it, 0 to 1. */
	function luminance( hex ) {
		var clean = normaliseHex( hex ) || '#000000';
		function channel( at ) {
			var v = parseInt( clean.slice( at, at + 2 ), 16 ) / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * channel( 1 ) + 0.7152 * channel( 3 ) + 0.0722 * channel( 5 );
	}

	/** The WCAG contrast ratio of two colours, 1 to 21. */
	function contrast( a, b ) {
		var la = luminance( a );
		var lb = luminance( b );
		return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
	}

	/** White or near-black, whichever reads better on this background. */
	function readableOn( background ) {
		return contrast( '#ffffff', background ) >= contrast( '#050505', background ) ? '#ffffff' : '#050505';
	}

	function toHex( r, g, b ) {
		function two( n ) {
			var s = Math.max( 0, Math.min( 255, Math.round( n ) ) ).toString( 16 );
			return s.length === 1 ? '0' + s : s;
		}
		return '#' + two( r ) + two( g ) + two( b );
	}

	/** The pixels of a picture drawn small, or { error }. A picture from another address may be drawn but not read. */
	function readPixels( image ) {
		var size = 96;
		var scale = Math.min( 1, size / Math.max( image.naturalWidth || 1, image.naturalHeight || 1 ) );
		var width = Math.max( 1, Math.round( ( image.naturalWidth || 1 ) * scale ) );
		var height = Math.max( 1, Math.round( ( image.naturalHeight || 1 ) * scale ) );
		var canvas = document.createElement( 'canvas' );
		canvas.width = width;
		canvas.height = height;
		var context = canvas.getContext( '2d' );
		if ( ! context ) {
			return { error: 'failed' };
		}
		try {
			context.drawImage( image, 0, 0, width, height );
			return { pixels: context.getImageData( 0, 0, width, height ).data };
		} catch ( e ) {
			return { error: 'blocked' };
		}
	}

	/** The pixels counted in buckets of similar colour. See-through, near-white and near-black ones are left out. */
	function countColours( pixels ) {
		var buckets = {};
		var i, r, g, b, max, min, key, bucket;
		for ( i = 0; i < pixels.length; i += 4 ) {
			if ( pixels[ i + 3 ] < 128 ) {
				continue;
			}
			r = pixels[ i ];
			g = pixels[ i + 1 ];
			b = pixels[ i + 2 ];
			max = Math.max( r, g, b );
			min = Math.min( r, g, b );
			if ( min > 232 || max < 32 ) {
				continue;
			}
			key = ( ( r >> 4 ) << 8 ) | ( ( g >> 4 ) << 4 ) | ( b >> 4 );
			bucket = buckets[ key ] || ( buckets[ key ] = { n: 0, r: 0, g: 0, b: 0 } );
			bucket.n++;
			bucket.r += r;
			bucket.g += g;
			bucket.b += b;
		}
		return buckets;
	}

	/** The buckets as colours, the strongest first: a strong colour counts for more than a grey. */
	function rankColours( buckets ) {
		return Object.keys( buckets ).map( function ( name ) {
			var one = buckets[ name ];
			var colour = { r: one.r / one.n, g: one.g / one.n, b: one.b / one.n, n: one.n };
			var top = Math.max( colour.r, colour.g, colour.b );
			var low = Math.min( colour.r, colour.g, colour.b );
			colour.score = one.n * ( 0.25 + ( top === 0 ? 0 : ( top - low ) / top ) );
			return colour;
		} ).sort( function ( a, c ) {
			return c.score - a.score;
		} );
	}

	/**
	 * The main colours of a picture, read on a canvas in the browser.
	 *
	 * @return {{primary: string, accent: string}|{error: string}}
	 */
	function dominantColours( image ) {
		var read = readPixels( image );
		if ( read.error ) {
			return read;
		}
		var list = rankColours( countColours( read.pixels ) );
		if ( list.length === 0 ) {
			return { error: 'none' };
		}
		var first = list[ 0 ];
		var second = null;
		for ( var i = 1; i < list.length; i++ ) {
			var distance = Math.sqrt( Math.pow( list[ i ].r - first.r, 2 ) + Math.pow( list[ i ].g - first.g, 2 ) + Math.pow( list[ i ].b - first.b, 2 ) );
			// A second colour has to look different and cover more than a few stray pixels.
			if ( distance > 90 && list[ i ].n >= first.n * 0.08 ) {
				second = list[ i ];
				break;
			}
		}
		return {
			primary: toHex( first.r, first.g, first.b ),
			accent: second ? toHex( second.r, second.g, second.b ) : '',
		};
	}

	/** One or two capital letters of a name, the way the builder picks them (brandLogic.js `initials`). */
	function initials( name ) {
		var words = String( name || '' ).split( /[^\p{L}\p{N}]+/u ).filter( Boolean );
		var skip = [ 'the', 'a', 'an', 'and', 'of', 'for', 'at', 'in', 'de', 'la', 'le', 'el', 'und', 'et', 'y' ];
		var kept = words.filter( function ( word ) {
			return skip.indexOf( word.toLowerCase() ) === -1;
		} );
		var list = kept.length > 0 ? kept : words;
		if ( list.length === 0 ) {
			return 'W';
		}
		return ( Array.from( list[ 0 ] )[ 0 ] + ( list[ 1 ] ? Array.from( list[ 1 ] )[ 0 ] : '' ) ).toUpperCase();
	}

	/** Draws the initials mark: a filled shape in the colour with the letters in white or near-black. */
	function drawMark( canvas, letters, colour, shape ) {
		var context = canvas.getContext ? canvas.getContext( '2d' ) : null;
		if ( ! context ) {
			return false;
		}
		var size = canvas.width;
		var radius = size * 0.22;
		context.clearRect( 0, 0, size, size );
		context.fillStyle = colour;
		context.beginPath();
		if ( shape === 'circle' ) {
			context.arc( size / 2, size / 2, size / 2, 0, Math.PI * 2 );
		} else {
			context.moveTo( radius, 0 );
			context.arcTo( size, 0, size, size, radius );
			context.arcTo( size, size, 0, size, radius );
			context.arcTo( 0, size, 0, 0, radius );
			context.arcTo( 0, 0, size, 0, radius );
		}
		context.closePath();
		context.fill();
		context.fillStyle = readableOn( colour );
		context.font = '700 ' + Math.round( size * ( letters.length > 1 ? 0.42 : 0.54 ) ) + 'px system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
		context.textAlign = 'center';
		context.textBaseline = 'middle';
		context.fillText( letters, size / 2, size * 0.53 );
		return true;
	}

	return {
		normaliseHex: normaliseHex,
		luminance: luminance,
		contrast: contrast,
		readableOn: readableOn,
		toHex: toHex,
		dominantColours: dominantColours,
		initials: initials,
		drawMark: drawMark,
	};
} )();

