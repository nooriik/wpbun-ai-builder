// ---------------------------------------------------------------------- ui/capture-read: boxes and styles of a page

/*
 * The first half of the capture: get the page still (animations stopped, accordions open), number its elements,
 * and read every element's box and computed styles at the width in use. One capture is one object `C`: the window
 * and the document it reads, and what it has read so far, so several pages can be captured side by side.
 */
var uiCaptureRead = ( function () {

	/** A new capture of a window and its document. `url`: the page's address, when the window's own is not it. */
	function start( win, doc, url ) {
		return { win: win, doc: doc, url: url || '', views: [], dropped: [], heights: [], els: [], nav: false, ground: '', pen: null };
	}

	function css( C, el, which ) {
		return C.win.getComputedStyle( el, which );
	}

	function id( el ) {
		return Number( el.getAttribute( 'data-wpc' ) );
	}

	/** Stop what moves, open what is folded, mark the buttons that open a panel. Answers how many panels. */
	function prepare( C ) {
		var doc = C.doc;
		var style = doc.createElement( 'style' );
		style.textContent = '*,*::before,*::after{animation:none!important;transition:none!important;scroll-behavior:auto!important;caret-color:transparent!important}';
		doc.head.appendChild( style );
		doc.querySelectorAll( 'details' ).forEach( function ( d ) {
			d.open = true;
			d.setAttribute( 'data-wpc-details', '1' );
		} );
		var opened = 0;
		doc.querySelectorAll( 'button[aria-expanded][aria-controls], [role="button"][aria-expanded][aria-controls]' ).forEach( function ( b ) {
			var panel = ! b.closest( 'header,nav,[role="banner"],[role="navigation"]' ) && doc.getElementById( b.getAttribute( 'aria-controls' ) );
			if ( ! panel || opened >= 60 || panel.contains( b ) ) {
				return;
			}
			b.setAttribute( 'data-wpc-summary', b.getAttribute( 'aria-expanded' ) === 'true' ? 'open' : 'shut' );
			panel.setAttribute( 'data-wpc-panel', '1' );
			opened++;
		} );
		style.textContent += '[data-wpc-panel],[data-wpc-panel]>*{display:block!important;height:auto!important;max-height:none!important;min-height:0!important;opacity:1!important;visibility:visible!important;overflow:visible!important;grid-template-rows:1fr!important;transform:none!important}';
		return opened;
	}

	/** Number every element once. Answers how many. */
	function tag( C ) {
		var n = 0;
		C.els = [];
		var walk = function ( el ) {
			if ( uiCaptureTables.SKIP[ el.tagName ] || n >= 6000 ) {
				return;
			}
			el.setAttribute( 'data-wpc', String( n ) );
			C.els[ n++ ] = el;
			if ( el.tagName.toLowerCase() === 'svg' || el.tagName === 'IFRAME' || el.tagName === 'VIDEO' || el.tagName === 'PICTURE' ) {
				return;
			}
			for ( var k = 0; k < el.children.length; k++ ) {
				walk( el.children[ k ] );
			}
		};
		walk( C.doc.body );
		return n;
	}

	/** What a `::before` or `::after` draws, when it draws something with literal content. */
	function pseudo( C, el, which ) {
		var cs = css( C, el, which );
		var content = cs.content;
		if ( ! content || content === 'none' || content === 'normal' || cs.display === 'none' ) {
			return null;
		}
		var literal = /^"([^"\\]{0,80})"$/.exec( content );
		if ( ! literal ) {
			return null;
		}
		var out = { content: literal[ 1 ] };
		var inset = uiCaptureTables.SIDES.every( function ( s ) {
			return cs[ s ] === '0px';
		} );
		uiCaptureTables.PSEUDO.concat( inset ? [] : [ 'width', 'height' ] ).forEach( function ( p ) {
			out[ p ] = cs.getPropertyValue( p );
		} );
		uiCaptureTables.SIDES.forEach( function ( s ) {
			if ( cs.getPropertyValue( 'border-' + s + '-style' ) !== 'none' && parseFloat( cs.getPropertyValue( 'border-' + s + '-width' ) ) > 0 ) {
				out[ 'border-' + s ] = cs.getPropertyValue( 'border-' + s + '-width' ) + ' ' + cs.getPropertyValue( 'border-' + s + '-style' ) + ' ' + cs.getPropertyValue( 'border-' + s + '-color' );
			}
		} );
		var lined = Object.keys( out ).some( function ( k ) {
			return k.indexOf( 'border-' ) === 0 && k.indexOf( 'radius' ) < 0;
		} );
		if ( ! literal[ 1 ] && out[ 'background-color' ] === 'rgba(0, 0, 0, 0)' && out[ 'background-image' ] === 'none' && ! lined && out[ 'box-shadow' ] === 'none' ) {
			return null;
		}
		return out;
	}

	/** The styles of one element as the browser has them now: lengths as written, the rest as resolved. */
	function styleOf( el, cs ) {
		var map = el.computedStyleMap();
		var s = {};
		uiCaptureTables.PROPS.forEach( function ( p ) {
			// Lengths as they were written (percent, auto, calc), everything else as the browser resolved it.
			var v = uiCaptureTables.COMPUTED[ p ] ? map.get( p ) : cs.getPropertyValue( p );
			s[ p ] = v === null || v === undefined ? '' : String( v );
		} );
		if ( s[ '-webkit-line-clamp' ] !== 'none' && s[ '-webkit-line-clamp' ] !== '' ) {
			s.display = '-webkit-box';
		}
		uiCaptureTables.SIDES.forEach( function ( side ) {
			var w = cs.getPropertyValue( 'border-' + side + '-width' ), st = cs.getPropertyValue( 'border-' + side + '-style' );
			s[ 'border-' + side ] = st !== 'none' && st !== 'hidden' && parseFloat( w ) > 0 ? w + ' ' + st + ' ' + cs.getPropertyValue( 'border-' + side + '-color' ) : '';
		} );
		return s;
	}

	/** Read every numbered element at the width in use. Answers how many were read. */
	function read( C, view ) {
		var sx = C.win.scrollX, sy = C.win.scrollY;
		var out = ( C.views[ view ] = [] );
		C.els.forEach( function ( el, i ) {
			var cs = css( C, el );
			var r = el.getBoundingClientRect();
			var hidden = el.getClientRects().length === 0 || cs.visibility === 'hidden' || cs.visibility === 'collapse' || parseFloat( cs.opacity ) === 0
				|| ( ( r.width <= 1.5 || r.height <= 1.5 ) && ( cs.overflow !== 'visible' || cs.clip !== 'auto' || cs.clipPath !== 'none' ) && cs.position === 'absolute' );
			if ( i === 0 ) {
				C.heights[ view ] = C.doc.documentElement.scrollHeight;
			}
			out[ i ] = {
				s: styleOf( el, cs ),
				r: [ Math.round( r.left + sx ), Math.round( r.top + sy ), Math.round( r.width ), Math.round( r.height ) ],
				h: hidden,
				b: pseudo( C, el, '::before' ),
				a: pseudo( C, el, '::after' ),
				sw: el.scrollWidth,
				cw: el.clientWidth,
			};
		} );
		return out.length;
	}

	/** Whether an element showed at any width that was read. */
	function seen( C, el ) {
		return C.views.some( function ( v ) {
			return v[ id( el ) ] && ! v[ id( el ) ].h;
		} );
	}

	return { start: start, css: css, id: id, prepare: prepare, tag: tag, read: read, seen: seen };
} )();
