// ---------------------------------------------------------------------- ui/capture-node: one element as a node

/*
 * One element of the page as a node of the snapshot: a picture, a drawing, a frame or video, a form, a line, the
 * header's menu, a leaf of words, or a box with its children.
 */
var uiCaptureNode = ( function () {

	/** Whether an element is kept: seen at some width, not fixed to the screen, not a cookie or chat widget. */
	function keep( C, el ) {
		if ( ! uiCaptureRead.seen( C, el ) ) {
			return false;
		}
		var s = C.views[ 0 ][ uiCaptureRead.id( el ) ].s;
		if ( s.position === 'fixed' ) {
			C.dropped.push( 'fixed: ' + uiCaptureTables.text( el.textContent ).trim().slice( 0, 60 ) );
			return false;
		}
		if ( uiCaptureTables.WIDGET.test( uiCaptureTables.str( el.id ) + ' ' + uiCaptureTables.str( el.getAttribute( 'class' ) ) + ' ' + uiCaptureTables.str( el.getAttribute( 'aria-label' ) ) ) ) {
			C.dropped.push( 'widget: ' + ( el.id || uiCaptureTables.str( el.getAttribute( 'class' ) ).slice( 0, 40 ) ) );
			return false;
		}
		return true;
	}

	function picture( C, n, img, natural ) {
		var cs = uiCaptureRead.css( C, img );
		n.k = 'img';
		n.src = uiCaptureStyles.best( C, img );
		n.alt = uiCaptureTables.str( img.alt ).slice( 0, 300 );
		n.fit = [ cs.objectFit, cs.objectPosition ];
		if ( natural ) {
			n.nat = [ img.naturalWidth, img.naturalHeight ];
		}
		return n;
	}

	/** A node that is not a box: a picture, a drawing, a frame, a form, a line. `false` when the tag is none of them. */
	function atom( C, n, el, tag ) {
		if ( tag === 'img' ) {
			return picture( C, n, el, true );
		}
		if ( tag === 'picture' ) {
			var img = el.querySelector( 'img' );
			return img ? picture( C, n, img, false ) : null;
		}
		if ( tag === 'svg' ) {
			n.k = 'svg';
			n.svg = uiCaptureStyles.svgOf( C, el );
			return n.svg ? n : null;
		}
		if ( tag === 'iframe' || tag === 'video' ) {
			n.k = 'embed';
			// A frame the wizard drew the page in never loads a frame inside it: its address waits in an attribute.
			n.src = uiCaptureTables.str( el.getAttribute( 'data-wpc-src' ) || el.src || el.currentSrc ).slice( 0, 600 );
			n.poster = tag === 'video' ? uiCaptureTables.str( el.poster ) : '';
			n.title = uiCaptureTables.str( el.title ).slice( 0, 120 );
			return n;
		}
		if ( tag === 'form' ) {
			n.k = 'form';
			n.form = uiCaptureWords.formOf( el );
			return n;
		}
		if ( tag === 'hr' ) {
			n.k = 'hr';
			return n;
		}
		return tag === 'input' || tag === 'select' || tag === 'textarea' ? null : false;
	}

	/** What a button that opens a panel, and the panel, carry. */
	function folds( n, el ) {
		if ( el.hasAttribute( 'data-wpc-summary' ) ) {
			n.sum = el.getAttribute( 'aria-controls' );
			n.open = el.getAttribute( 'data-wpc-summary' ) === 'open';
		}
		if ( el.hasAttribute( 'data-wpc-panel' ) ) {
			n.panel = el.id;
		}
	}

	/** The children of a box: its elements, and words that stand between them. */
	function children( C, n, el, zone ) {
		var i = uiCaptureRead.id( el );
		for ( var k = 0; k < el.childNodes.length; k++ ) {
			var kid = el.childNodes[ k ];
			if ( kid.nodeType === 3 ) {
				var t = uiCaptureTables.text( kid.nodeValue ).trim();
				if ( t ) {
					var flow = /flex|grid/.test( C.views[ 0 ][ i ].s.display ) ? 'block' : 'inline';
					n.c.push( { k: 'text', t: '#text', runs: [ { t: t } ], s: C.views.map( function ( x, v ) {
						return v === 0 ? { display: flow } : {};
					} ), r: n.r } );
				}
				continue;
			}
			if ( kid.nodeType !== 1 || ! kid.hasAttribute( 'data-wpc' ) ) {
				continue;
			}
			var child = keep( C, kid ) ? node( C, kid, el, false, zone ) : null;
			if ( child ) {
				n.c.push( child );
			}
		}
	}

	/** The start of every node: its number, tag, boxes, styles, pseudo elements and id. */
	function base( C, el, parentEl, root ) {
		var i = uiCaptureRead.id( el );
		var n = { i: i, t: el.tagName.toLowerCase(), r: C.views.map( function ( v ) {
			return v[ i ].r;
		} ), s: uiCaptureStyles.styles( C, el, parentEl, root ) };
		var before = uiCaptureStyles.pseudos( C, el, 'b' ), after = uiCaptureStyles.pseudos( C, el, 'a' );
		if ( before ) {
			n.pb = before;
		}
		if ( after ) {
			n.pa = after;
		}
		if ( el.id && /^[A-Za-z][\w-]{0,60}$/.test( el.id ) ) {
			n.id = el.id;
		}
		// A cell of a table that spans columns or rows.
		if ( ( n.t === 'td' || n.t === 'th' ) && el.colSpan > 1 ) {
			n.span = el.colSpan;
		}
		if ( ( n.t === 'td' || n.t === 'th' ) && el.rowSpan > 1 ) {
			n.rows = el.rowSpan;
		}
		return n;
	}

	/** One element as a node, or null when nothing of it is kept. */
	function node( C, el, parentEl, root, zone ) {
		var n = base( C, el, parentEl, root );
		var tag = n.t;
		var made = atom( C, n, el, tag );
		if ( made !== false ) {
			return made;
		}
		if ( zone === 'header' && ! C.nav && el.children.length ) {
			var nav = uiCaptureWords.navOf( C, el );
			if ( nav ) {
				C.nav = true;
				n.k = 'nav';
				n.items = nav.items;
				n.gap = nav.gap;
				n.link = nav.link;
				return n;
			}
		}
		if ( tag === 'a' ) {
			n.href = uiCaptureStyles.hrefOf( el );
		}
		if ( uiCaptureWords.leaf( C, el ) ) {
			n.k = 'text';
			n.runs = uiCaptureWords.runs( C, el );
			folds( n, el );
			return n.runs.length ? n : null;
		}
		if ( tag === 'button' && ! uiCaptureTables.text( el.textContent ).trim() && ! el.querySelector( 'img' ) ) {
			C.dropped.push( 'button without words' );
			return null;
		}
		n.k = 'box';
		folds( n, el );
		if ( tag === 'details' ) {
			n.details = 1;
		}
		var v0 = C.views[ 0 ][ n.i ];
		if ( v0.sw > v0.cw * 1.3 && v0.cw > 200 && /hidden|auto|scroll|clip/.test( v0.s[ 'overflow-x' ] ) ) {
			n.slider = [ v0.sw, v0.cw ];
		}
		n.c = [];
		children( C, n, el, zone );
		return n.c.length || uiCaptureStyles.hasPaint( C, el ) ? n : null;
	}

	return { node: node, keep: keep };
} )();
