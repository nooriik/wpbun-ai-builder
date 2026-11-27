// ---------------------------------------------------------------------- ui/capture-words: words, forms and menus

/*
 * The leaves of a snapshot: a run of words with its bold, italic, colour, size and links; the fields of a form;
 * the menu of a header.
 */
var uiCaptureWords = ( function () {

	/** Whether an inline piece is a box of its own (a chip, a padded link): it then cannot be part of a line of words. */
	function boxed( C, el ) {
		var s = C.views[ 0 ][ uiCaptureRead.id( el ) ].s;
		return s[ 'background-color' ] !== 'rgba(0, 0, 0, 0)' || s[ 'background-image' ] !== 'none' || uiCaptureTables.SIDES.some( function ( x ) {
			return s[ 'border-' + x ] || s[ 'padding-' + x ] !== '0px' || s[ 'margin-' + x ] !== '0px';
		} );
	}

	/** Whether a child element may stand in a line of words. */
	function inlineKid( C, kid ) {
		var v = C.views[ 0 ][ uiCaptureRead.id( kid ) ].s;
		var d = v.display || '';
		if ( d !== 'inline' && d !== 'contents' && boxed( C, kid ) ) {
			return false;
		}
		var flows = d.indexOf( 'inline' ) === 0 || d === 'contents' || ( d === 'block' && kid.tagName === 'SPAN' && ! kid.children.length );
		return !! uiCaptureTables.INLINE[ kid.tagName ] && flows && v.position !== 'absolute';
	}

	/** A leaf: only words, inline formatting and small icons inside. */
	function leaf( C, el ) {
		var st = { words: false, ok: true, items: 0, plain: 0 };
		var display = C.views[ 0 ][ uiCaptureRead.id( el ) ].s.display || '';
		var walk = function ( node, depth ) {
			for ( var k = 0; k < node.childNodes.length && st.ok; k++ ) {
				var kid = node.childNodes[ k ];
				if ( kid.nodeType === 3 ) {
					if ( kid.nodeValue.trim() ) {
						st.words = true;
						if ( depth === 0 ) {
							st.items++;
							st.plain++;
						}
					}
					continue;
				}
				if ( kid.nodeType !== 1 || uiCaptureTables.SKIP[ kid.tagName ] ) {
					continue;
				}
				if ( ! kid.hasAttribute( 'data-wpc' ) ) {
					st.ok = false;
					return;
				}
				if ( ! uiCaptureRead.seen( C, kid ) || kid.tagName === 'BR' ) {
					continue;
				}
				if ( uiCaptureStyles.isAtom( C, kid ) ) {
					st.items += depth === 0 ? 1 : 0;
					continue;
				}
				if ( ! inlineKid( C, kid ) ) {
					st.ok = false;
					return;
				}
				if ( depth === 0 ) {
					st.items++;
					st.plain++;
				}
				walk( kid, depth + 1 );
			}
		};
		walk( el, 0 );
		if ( st.ok && st.words && /flex|grid/.test( display ) && st.plain > 1 ) {
			return false;
		}
		return st.ok && st.words;
	}

	/** How an inline element changes the words inside it, against the block's own look. */
	function format( C, kid, tag, fmt, base ) {
		var cs = uiCaptureRead.css( C, kid );
		var next = Object.assign( {}, fmt );
		if ( tag === 'a' && uiCaptureStyles.hrefOf( kid ) ) {
			next.href = uiCaptureStyles.hrefOf( kid );
		}
		if ( parseInt( cs.fontWeight, 10 ) >= 600 && parseInt( base.fontWeight, 10 ) < 600 ) {
			next.b = 1;
		}
		if ( cs.fontStyle === 'italic' && base.fontStyle !== 'italic' ) {
			next.i = 1;
		}
		if ( cs.color !== base.color ) {
			next.c = cs.color;
		}
		if ( cs.fontSize !== base.fontSize && parseFloat( cs.fontSize ) >= 6 ) {
			next.z = Math.round( parseFloat( cs.fontSize ) * 10 ) / 10;
		}
		if ( cs.textDecorationLine.indexOf( 'underline' ) >= 0 && base.textDecorationLine.indexOf( 'underline' ) < 0 ) {
			next.u = 1;
		}
		return { next: next, block: cs.display === 'block' };
	}

	/** One child of a run of words, added to `out`. */
	function piece( C, kid, fmt, base, out, walk ) {
		if ( kid.nodeType === 3 ) {
			var t = uiCaptureTables.text( kid.nodeValue );
			if ( t ) {
				out.push( Object.assign( { t: t }, fmt ) );
			}
			return;
		}
		if ( kid.nodeType !== 1 || uiCaptureTables.SKIP[ kid.tagName ] || ! kid.hasAttribute( 'data-wpc' ) || ! uiCaptureRead.seen( C, kid ) ) {
			return;
		}
		var tag = kid.tagName.toLowerCase();
		var box = C.views[ 0 ][ uiCaptureRead.id( kid ) ].r;
		if ( tag === 'br' ) {
			out.push( { br: 1 } );
		} else if ( tag === 'svg' ) {
			var x = uiCaptureStyles.svgOf( C, kid );
			if ( x ) {
				out.push( { svg: x, w: box[ 2 ], h: box[ 3 ] } );
			}
		} else if ( tag === 'img' ) {
			out.push( { img: uiCaptureStyles.best( C, kid ), alt: uiCaptureTables.str( kid.alt ).slice( 0, 200 ), w: box[ 2 ], h: box[ 3 ] } );
		} else {
			var f = format( C, kid, tag, fmt, base );
			if ( f.block && out.length && ! out[ out.length - 1 ].br ) {
				out.push( { br: 1 } );
			}
			walk( kid, f.next );
			if ( f.block ) {
				out.push( { br: 1 } );
			}
		}
	}

	/** The words of a leaf in pieces. */
	function runs( C, el ) {
		var out = [];
		var base = uiCaptureRead.css( C, el );
		var walk = function ( node, fmt ) {
			for ( var k = 0; k < node.childNodes.length; k++ ) {
				if ( out.length >= 400 ) {
					return;
				}
				piece( C, node.childNodes[ k ], fmt, base, out, walk );
			}
		};
		walk( el, {} );
		for ( var k = 2; k < out.length; k++ ) {
			if ( out[ k ].t && out[ k - 1 ].br && out[ k - 2 ].t === out[ k ].t ) {
				out.splice( k - 1, 2 );
				k--;
			}
		}
		while ( out.length && out[ out.length - 1 ].br ) {
			out.pop();
		}
		if ( out.length && out[ 0 ].t ) {
			out[ 0 ].t = out[ 0 ].t.replace( /^\s+/, '' );
		}
		if ( out.length && out[ out.length - 1 ].t ) {
			out[ out.length - 1 ].t = out[ out.length - 1 ].t.replace( /\s+$/, '' );
		}
		return out;
	}

	/** The fields of a form and the words on its button. */
	function formOf( el ) {
		var fields = [];
		el.querySelectorAll( 'input,select,textarea' ).forEach( function ( f ) {
			var type = ( f.getAttribute( 'type' ) || f.tagName ).toLowerCase();
			if ( fields.length >= 20 || [ 'hidden', 'submit', 'button', 'image', 'reset', 'password', 'file' ].indexOf( type ) >= 0 ) {
				return;
			}
			var label = ( f.labels && f.labels[ 0 ] ? f.labels[ 0 ].textContent : '' ) || f.getAttribute( 'aria-label' ) || f.getAttribute( 'placeholder' ) || f.getAttribute( 'name' ) || '';
			var options = f.tagName === 'SELECT' ? Array.from( f.options ).slice( 0, 30 ).map( function ( o ) {
				return uiCaptureTables.text( o.textContent ).trim().slice( 0, 80 );
			} ) : [];
			fields.push( { type: type, label: uiCaptureTables.text( label ).trim().slice( 0, 80 ), required: !! f.required, options: options } );
		} );
		var submit = el.querySelector( 'button[type="submit"],input[type="submit"],button:not([type])' );
		return { fields: fields, submit: submit ? uiCaptureTables.text( submit.textContent || submit.value ).trim().slice( 0, 60 ) : '' };
	}

	/** A menu entry: its words once (a menu may print them twice, for a hover effect) and where it leads. */
	function navLink( a ) {
		var t = uiCaptureTables.text( a.textContent ).trim();
		var half = t.slice( 0, t.length / 2 );
		var once = t.length % 2 === 0 && half + half === t ? half : t;
		return { label: once.slice( 0, 80 ), href: a.tagName === 'A' ? uiCaptureStyles.hrefOf( a ) : '' };
	}

	/** The entries of a menu, and the first of its links. */
	function navItems( tops ) {
		var items = [];
		var firstLink = null;
		tops.forEach( function ( top ) {
			var first = top.matches( 'a' ) ? top : top.querySelector( 'a,button' );
			var label = first ? uiCaptureTables.text( first.textContent ).trim() : '';
			if ( ! first || ! label || label.length > 32 || items.length >= 14 ) {
				return;
			}
			var item = navLink( first );
			var kids = Array.from( top.querySelectorAll( 'a' ) ).filter( function ( a ) {
				return a !== first && uiCaptureStyles.hrefOf( a ) && uiCaptureTables.text( a.textContent ).trim();
			} ).slice( 0, 40 ).map( navLink );
			if ( kids.length ) {
				item.children = kids;
			}
			if ( item.href || kids.length ) {
				items.push( item );
				firstLink = firstLink || first;
			}
		} );
		return { items: items, first: firstLink };
	}

	/** The menu of a header: a box whose children are, nearly all, short links (each alone or with its dropdown). */
	function navOf( C, el ) {
		var list = el.children.length === 1 && el.children[ 0 ].tagName === 'UL' ? el.children[ 0 ] : el;
		var tops = Array.from( list.children ).filter( function ( k ) {
			return k.hasAttribute( 'data-wpc' ) && C.views[ 0 ][ uiCaptureRead.id( k ) ] && ! C.views[ 0 ][ uiCaptureRead.id( k ) ].h;
		} );
		if ( tops.length < 3 || el.querySelector( 'img,form,input' ) ) {
			return null;
		}
		var found = navItems( tops );
		if ( found.items.length < 3 || found.items.length < tops.length * 0.75 ) {
			return null;
		}
		var cs = uiCaptureRead.css( C, found.first ), boxes = tops.map( function ( t ) {
			return C.views[ 0 ][ uiCaptureRead.id( t ) ].r;
		} );
		var gaps = boxes.slice( 1 ).map( function ( b, k ) {
			return b[ 0 ] - boxes[ k ][ 0 ] - boxes[ k ][ 2 ];
		} ).sort( function ( x, y ) {
			return x - y;
		} );
		var pad = parseFloat( cs.paddingLeft ) + parseFloat( cs.paddingRight );
		return {
			items: found.items,
			gap: Math.max( 0, Math.min( 80, Math.round( ( gaps[ Math.floor( gaps.length / 2 ) ] || 0 ) + pad ) ) ),
			link: { color: cs.color, 'font-size': cs.fontSize, 'font-weight': cs.fontWeight, 'letter-spacing': cs.letterSpacing, 'text-transform': cs.textTransform },
		};
	}

	return { leaf: leaf, runs: runs, formOf: formOf, navOf: navOf };
} )();
