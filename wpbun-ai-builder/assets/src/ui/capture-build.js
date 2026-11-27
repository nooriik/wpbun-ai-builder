// ---------------------------------------------------------------------- ui/capture-build: the snapshot of a page

/*
 * The second half of the capture: open the page from its body into its parts in order (header, sections, footer),
 * turn each into a tree of nodes, and add what the page says about itself and its fonts. `session()` is the
 * capture as the four calls its users make, in this order: prepare(), tag(), read(view) once per width, build().
 * Everything it answers is checked again in PHP before anything is made of it: the page is hostile.
 */
var uiCaptureBuild = ( function () {

	function plain( C, el ) {
		var s = C.views[ 0 ][ uiCaptureRead.id( el ) ].s;
		return s[ 'background-color' ] === 'rgba(0, 0, 0, 0)' && s[ 'background-image' ] === 'none' && s[ 'max-width' ] === 'none' && ! /flex|grid/.test( s.display ) || el.tagName === 'MAIN' || el.tagName === 'BODY';
	}

	/** Whether a child of the page only holds the page (a wrapper that is opened), and whether it spans all of it. */
	function wrapper( C, kid, depth ) {
		var vh = 900;
		var r = C.views[ 0 ][ uiCaptureRead.id( kid ) ].r, fixed = C.views[ 0 ][ uiCaptureRead.id( kid ) ].s.position === 'fixed';
		var visible = Array.from( kid.children ).filter( function ( k ) {
			return k.hasAttribute( 'data-wpc' ) && uiCaptureRead.seen( C, k ) && C.views[ 0 ][ uiCaptureRead.id( k ) ].s.position !== 'fixed' && C.views[ 0 ][ uiCaptureRead.id( k ) ].s.position !== 'absolute';
		} );
		var whole = r[ 3 ] > C.heights[ 0 ] * 0.85 && kid.tagName === 'DIV';
		var is = depth < 6 && uiCaptureTables.WRAPPED.indexOf( kid.tagName ) < 0 && ! fixed && ( plain( C, kid ) || whole )
			&& ( r[ 3 ] > vh * 1.6 || kid.tagName === 'MAIN' ) && visible.length >= 1 && visible.every( function ( k ) {
			return C.views[ 0 ][ uiCaptureRead.id( k ) ].r[ 2 ] > r[ 2 ] * 0.7 || C.views[ 0 ][ uiCaptureRead.id( k ) ].r[ 2 ] === 0;
		} );
		return { is: is, whole: whole };
	}

	/** Open the page from the body: wrappers that only hold the page are opened, what is left are its parts in order. */
	function parts( C ) {
		var out = [];
		var open = function ( el, depth ) {
			for ( var k = 0; k < el.children.length; k++ ) {
				var kid = el.children[ k ];
				if ( ! kid.hasAttribute( 'data-wpc' ) || ! uiCaptureRead.seen( C, kid ) ) {
					continue;
				}
				var w = wrapper( C, kid, depth );
				if ( w.is ) {
					if ( w.whole && ! C.ground ) {
						C.ground = C.views[ 0 ][ uiCaptureRead.id( kid ) ].s[ 'background-color' ];
					}
					open( kid, depth + 1 );
				} else {
					out.push( kid );
				}
			}
		};
		open( C.doc.body, 0 );
		return out;
	}

	/** The font faces the page's stylesheets declare, and the stylesheets that could not be read. */
	function fonts( C ) {
		var faces = [], sheets = [];
		var scan = function ( list, depth, sheet ) {
			for ( var k = 0; k < list.length; k++ ) {
				var rule = list[ k ];
				if ( faces.length >= 120 ) {
					return;
				}
				if ( rule.type === 5 ) {
					faces.push( face( C, rule, sheet ) );
				} else if ( rule.cssRules && depth < 3 ) {
					scan( rule.cssRules, depth + 1, sheet );
				}
			}
		};
		for ( var k = 0; k < C.doc.styleSheets.length; k++ ) {
			var sheet = C.doc.styleSheets[ k ];
			var rules = null;
			try {
				rules = sheet.cssRules;
			} catch ( e ) {
				if ( sheet.href ) {
					sheets.push( sheet.href );
				}
				continue;
			}
			if ( rules ) {
				scan( rules, 0, sheet );
			}
		}
		return { faces: faces, sheets: sheets.slice( 0, 10 ) };
	}

	function face( C, rule, sheet ) {
		var src = [];
		var re = /url\(\s*["']?([^"')]+)["']?\s*\)\s*(?:format\(\s*["']?([\w-]+)["']?\s*\))?/g;
		var from = rule.style.getPropertyValue( 'src' );
		var m;
		while ( ( m = re.exec( from ) ) ) {
			try {
				// A stylesheet the wizard put into the page says where it came from in an attribute.
				var home = sheet.href || ( sheet.ownerNode && sheet.ownerNode.getAttribute && sheet.ownerNode.getAttribute( 'data-wpc-href' ) ) || C.doc.baseURI;
				src.push( [ new URL( m[ 1 ], home ).href, m[ 2 ] || '' ] );
			} catch ( e ) {
				/* skipped */
			}
		}
		return {
			family: rule.style.getPropertyValue( 'font-family' ).replace( /^["']|["']$/g, '' ),
			weight: rule.style.getPropertyValue( 'font-weight' ),
			style: rule.style.getPropertyValue( 'font-style' ),
			range: rule.style.getPropertyValue( 'unicode-range' ),
			stretch: rule.style.getPropertyValue( 'font-stretch' ),
			src: src,
		};
	}

	/** Which of the page's parts is the header and which the footer: their places in the list, or -1. */
	function zones( C, all ) {
		var top = function ( el ) {
			return C.views[ 0 ][ uiCaptureRead.id( el ) ].r;
		};
		var h = all.findIndex( function ( el ) {
			return el.tagName === 'HEADER' || ( el.tagName === 'NAV' && top( el )[ 1 ] < 200 ) || el.getAttribute( 'role' ) === 'banner' || ( !! el.querySelector( 'nav' ) && top( el )[ 1 ] < 200 && top( el )[ 3 ] < 300 );
		} );
		if ( h > 3 ) {
			h = -1;
		}
		var f = -1;
		all.forEach( function ( el, k ) {
			if ( el.tagName === 'FOOTER' || el.getAttribute( 'role' ) === 'contentinfo' ) {
				f = k;
			}
		} );
		if ( f >= 0 && f < all.length - 3 ) {
			f = -1;
		}
		return { h: h, f: f };
	}

	/** What the page says about itself. */
	function about( C ) {
		var doc = C.doc;
		var meta = function ( name ) {
			var m = doc.querySelector( 'meta[name="' + name + '"],meta[property="' + name + '"]' );
			return m ? uiCaptureTables.str( m.getAttribute( 'content' ) ).slice( 0, 400 ) : '';
		};
		var icon = doc.querySelector( 'link[rel~="icon"][type="image/png"],link[rel="apple-touch-icon"],link[rel~="icon"]' );
		var body = C.views[ 0 ][ 0 ].s;
		return {
			url: C.url || C.win.location.href,
			title: uiCaptureTables.str( doc.title ).slice( 0, 200 ),
			description: meta( 'description' ),
			h1: uiCaptureTables.text( ( doc.querySelector( 'h1' ) || {} ).textContent || '' ).trim().slice( 0, 200 ),
			icon: icon ? uiCaptureTables.str( icon.href ) : '',
			lang: uiCaptureTables.str( doc.documentElement.lang ).slice( 0, 12 ),
			background: body[ 'background-color' ] !== 'rgba(0, 0, 0, 0)' ? body[ 'background-color' ] : ( C.ground || uiCaptureRead.css( C, doc.documentElement ).backgroundColor ),
			heights: C.heights.slice(),
			widths: C.views.map( function ( v ) {
				return v[ 0 ].r[ 2 ];
			} ),
		};
	}

	/** The snapshot: header, sections and footer as trees of nodes, the page, its fonts, what was left out. */
	function build( C ) {
		var all = parts( C );
		var z = zones( C, all );
		var snap = { header: [], sections: [], footer: [], fixedHeader: false };
		all.forEach( function ( el, k ) {
			var zone = z.h >= 0 && k <= z.h ? 'header' : z.f >= 0 && k >= z.f ? 'footer' : 'main';
			var v = C.views[ 0 ][ uiCaptureRead.id( el ) ], pos = v.s.position;
			if ( pos === 'fixed' && ! ( zone === 'header' && v.r[ 1 ] < 120 ) ) {
				C.dropped.push( 'fixed: ' + uiCaptureTables.text( el.textContent ).trim().slice( 0, 60 ) );
				return;
			}
			if ( zone !== 'header' && ! uiCaptureNode.keep( C, el ) ) {
				return;
			}
			var n = uiCaptureNode.node( C, el, null, true, zone );
			if ( ! n ) {
				return;
			}
			if ( zone === 'header' && ( pos === 'fixed' || pos === 'absolute' ) ) {
				snap.fixedHeader = true;
			}
			snap[ zone === 'main' ? 'sections' : zone ].push( n );
		} );
		snap.page = about( C );
		snap.fonts = fonts( C );
		snap.dropped = C.dropped.slice( 0, 60 );
		return snap;
	}

	/** A capture of a window and its document, as the four calls in their order. */
	function session( win, doc, url ) {
		var C = uiCaptureRead.start( win, doc, url );
		return {
			prepare: function () {
				return uiCaptureRead.prepare( C );
			},
			tag: function () {
				return uiCaptureRead.tag( C );
			},
			read: function ( view ) {
				return uiCaptureRead.read( C, view );
			},
			build: function () {
				return build( C );
			},
		};
	}

	/** Whether this browser has what the capture reads styles with. */
	function supported() {
		return typeof Element !== 'undefined' && typeof Element.prototype.computedStyleMap === 'function';
	}

	return { session: session, supported: supported };
} )();
