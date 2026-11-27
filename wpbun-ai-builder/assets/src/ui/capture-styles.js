// ---------------------------------------------------------------------- ui/capture-styles: what has to be written

/*
 * From what was read at each width to what a stylesheet has to say: the first width in full (what differs from the
 * initial value, or from the parent for an inherited property), every next width only what changed. And the small
 * things a node carries: the address of a picture, a drawing with its colours resolved, where a link leads.
 */
var uiCaptureStyles = ( function () {

	function relevant( p, s, parent ) {
		var d = s.display || '';
		if ( uiCaptureTables.FLEX.indexOf( p ) >= 0 ) {
			return d.indexOf( 'flex' ) >= 0;
		}
		if ( uiCaptureTables.GRID.indexOf( p ) >= 0 ) {
			return d.indexOf( 'grid' ) >= 0;
		}
		if ( uiCaptureTables.BOTH.indexOf( p ) >= 0 ) {
			return d.indexOf( 'flex' ) >= 0 || d.indexOf( 'grid' ) >= 0;
		}
		if ( uiCaptureTables.ITEM.indexOf( p ) >= 0 ) {
			return !! parent && /flex|grid/.test( parent.display || '' );
		}
		if ( uiCaptureTables.PLACED.indexOf( p ) >= 0 ) {
			return s.position !== 'static';
		}
		return p !== 'object-fit' && p !== 'object-position';
	}

	/** One width of one element: what to write, given what was written at the widths before (`cur`). */
	function stylesAt( me, ps, cur, root, v, props ) {
		var s = me.s;
		var out = {};
		props.forEach( function ( p ) {
			var want = s[ p ];
			if ( p === 'display' ) {
				want = me.h ? 'none' : want;
			} else if ( ! relevant( p, s, ps ) ) {
				want = uiCaptureTables.INITIAL[ p ] !== undefined ? uiCaptureTables.INITIAL[ p ] : want;
			}
			var inherited = uiCaptureTables.INHERITED.indexOf( p ) >= 0;
			var border = p.indexOf( 'border-' ) === 0 && p.indexOf( 'radius' ) < 0;
			var base = p === 'display' ? null : inherited ? ( root && v === 0 ? null : ps ? ps[ p ] : null ) : border ? '' : uiCaptureTables.INITIAL[ p ];
			var have = cur[ p ] !== undefined ? cur[ p ] : base;
			if ( want !== have && ! ( inherited && root && v > 0 && cur[ p ] === want ) ) {
				out[ p ] = want === '' ? ( p.indexOf( 'border-' ) === 0 ? '0px none' : 'initial' ) : want;
				cur[ p ] = want;
			}
		} );
		return out;
	}

	/** The styles of one element, one map per width. */
	function styles( C, el, parentEl, root ) {
		var i = uiCaptureRead.id( el ), pi = parentEl ? uiCaptureRead.id( parentEl ) : -1;
		var cur = {};
		var props = uiCaptureTables.PROPS.concat( uiCaptureTables.SIDES.map( function ( x ) {
			return 'border-' + x;
		} ) );
		return C.views.map( function ( view, v ) {
			return stylesAt( view[ i ], pi >= 0 && view[ pi ] ? view[ pi ].s : null, cur, root, v, props );
		} );
	}

	/** The same for a `::before` (`key` b) or `::after` (a); null when the widest width has none. */
	function pseudos( C, el, key ) {
		var list = C.views.map( function ( view ) {
			return view[ uiCaptureRead.id( el ) ][ key ];
		} );
		if ( ! list[ 0 ] ) {
			return null;
		}
		var prev = {};
		return list.map( function ( p ) {
			var out = {};
			if ( ! p ) {
				if ( prev.display !== 'none' ) {
					out.display = 'none';
				}
				prev = Object.assign( {}, prev, out );
				return out;
			}
			Object.keys( p ).forEach( function ( k ) {
				if ( p[ k ] !== prev[ k ] ) {
					out[ k ] = p[ k ];
				}
			} );
			prev = Object.assign( {}, prev, p );
			return out;
		} );
	}

	/** The address of the source a picture is showing. */
	function best( C, img ) {
		try {
			return new URL( img.currentSrc || img.src || '', C.doc.baseURI ).href;
		} catch ( e ) {
			return '';
		}
	}

	/** A small picture or drawing that stands in a line of words. */
	function isAtom( C, el ) {
		var tag = el.tagName.toLowerCase();
		if ( tag !== 'svg' && tag !== 'img' ) {
			return false;
		}
		var r = C.views[ 0 ][ uiCaptureRead.id( el ) ].r;
		return r[ 3 ] <= 56 && r[ 2 ] <= 160;
	}

	/** A colour as `#rrggbb` and, when it is see-through, its alpha. */
	function hex( C, colour ) {
		if ( ! colour || colour === 'none' ) {
			return [ colour, null ];
		}
		C.pen = C.pen || document.createElement( 'canvas' ).getContext( '2d' );
		C.pen.fillStyle = '#000';
		C.pen.fillStyle = colour;
		var v = C.pen.fillStyle;
		if ( v[ 0 ] === '#' ) {
			return [ v, null ];
		}
		var m = /^rgba\((\d+), (\d+), (\d+), ([\d.]+)\)$/.exec( v );
		return m ? [ '#' + [ m[ 1 ], m[ 2 ], m[ 3 ] ].map( function ( x ) {
			return Number( x ).toString( 16 ).padStart( 2, '0' );
		} ).join( '' ), m[ 4 ] ] : [ '#000000', null ];
	}

	/** Write the colours an inline drawing has on the page into a copy of it. */
	function paint( C, from, to, top, color ) {
		var cs = uiCaptureRead.css( C, from );
		[ 'fill', 'stroke' ].forEach( function ( p ) {
			var v = cs.getPropertyValue( p );
			if ( ! v || ! to.setAttribute || /^url/.test( v ) ) {
				return;
			}
			var found = hex( C, v === 'currentcolor' ? color : v );
			to.setAttribute( p, found[ 0 ] );
			if ( found[ 1 ] !== null ) {
				to.setAttribute( p + '-opacity', found[ 1 ] );
			}
		} );
		var sw = cs.getPropertyValue( 'stroke-width' );
		if ( sw && to.setAttribute && from !== top ) {
			to.setAttribute( 'stroke-width', sw );
		}
		for ( var k = 0; k < from.children.length && k < to.children.length; k++ ) {
			paint( C, from.children[ k ], to.children[ k ], top, color );
		}
	}

	/** An inline drawing as text, with its colours and its size on the page; '' when it is too large. */
	function svgOf( C, el ) {
		try {
			var r = el.getBoundingClientRect();
			var copy = el.cloneNode( true );
			paint( C, el, copy, el, uiCaptureRead.css( C, el ).color );
			copy.setAttribute( 'xmlns', 'http://www.w3.org/2000/svg' );
			copy.setAttribute( 'width', String( Math.max( 1, Math.round( r.width ) ) ) );
			copy.setAttribute( 'height', String( Math.max( 1, Math.round( r.height ) ) ) );
			copy.removeAttribute( 'class' );
			copy.removeAttribute( 'style' );
			copy.removeAttribute( 'data-wpc' );
			var xml = new XMLSerializer().serializeToString( copy );
			return xml.length <= 30000 ? xml : '';
		} catch ( e ) {
			return '';
		}
	}

	/** Where a link leads: a web, mail or phone address, or a place on the page. */
	function hrefOf( a ) {
		try {
			return a.href && /^(https?:|mailto:|tel:)/i.test( a.href ) ? a.href : ( a.getAttribute( 'href' ) || '' ).indexOf( '#' ) === 0 ? a.getAttribute( 'href' ) : '';
		} catch ( e ) {
			return '';
		}
	}

	/** Whether an element paints something of its own. */
	function hasPaint( C, el ) {
		var v = C.views[ 0 ][ uiCaptureRead.id( el ) ];
		var painted = v.b || v.a || v.s[ 'background-image' ] !== 'none' || v.s[ 'background-color' ] !== 'rgba(0, 0, 0, 0)' || uiCaptureTables.SIDES.some( function ( s ) {
			return v.s[ 'border-' + s ];
		} );
		return !! painted && v.r[ 2 ] > 0 && v.r[ 3 ] > 0;
	}

	return { styles: styles, pseudos: pseudos, best: best, isAtom: isAtom, svgOf: svgOf, hrefOf: hrefOf, hasPaint: hasPaint };
} )();
