// ---------------------------------------------------------------------- ui/clone-frame: one page, captured here

/*
 * Round 11, the site clone in the owner's own browser. One page of the owner's website is drawn in a hidden frame
 * and measured at three widths; the result (a snapshot: boxes, styles, words, pictures) is posted to this site,
 * which turns it into blocks. Nothing is sent anywhere else.
 *
 * The frame's document comes from this site (the page, fetched and prepared in PHP: no script, no event attribute,
 * its stylesheets inlined) and is served with a policy that runs no script and sends no form. The frame itself is
 * sandboxed: `allow-same-origin` only, so that this script can read its elements; nothing inside it can run.
 */
var uiCloneFrame = ( function () {
	function wait( ms ) {
		return new Promise( function ( done ) {
			window.setTimeout( done, ms );
		} );
	}

	/** Until the frame's pictures are in and its fonts are ready, or `most` milliseconds are over. */
	function settled( doc, most ) {
		var until = Date.now() + most;
		var fonts = doc.fonts && doc.fonts.ready ? doc.fonts.ready : Promise.resolve();
		var pictures = new Promise( function ( done ) {
			( function look() {
				var open = Array.prototype.some.call( doc.images, function ( img ) {
					return ! img.complete;
				} );
				if ( ! open || Date.now() >= until ) {
					done();
				} else {
					window.setTimeout( look, 80 );
				}
			}() );
		} );
		return Promise.race( [ Promise.all( [ fonts, pictures ] ), wait( most ) ] );
	}

	function frameOf( src, size ) {
		var frame = document.createElement( 'iframe' );
		frame.setAttribute( 'sandbox', 'allow-same-origin' );
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'tabindex', '-1' );
		frame.setAttribute( 'referrerpolicy', 'no-referrer' );
		frame.setAttribute( 'data-wpbun-clone-frame', '' );
		frame.style.cssText = 'position:fixed;left:-20000px;top:0;border:0;visibility:hidden;pointer-events:none;width:' + size[ 0 ] + 'px;height:' + size[ 1 ] + 'px';
		frame.src = src;
		return frame;
	}

	/**
	 * Draw the prepared page and resolve with its frame once it has loaded. A page whose pictures are slow is not
	 * waited for longer than `enough` milliseconds once its document is there; reject after `most` milliseconds.
	 */
	function drawn( src, size, enough, most ) {
		return new Promise( function ( done, fail ) {
			var frame = frameOf( src, size );
			var early = window.setInterval( function () {
				var doc = frame.contentDocument;
				if ( Date.now() - from >= enough && doc && doc.body && doc.readyState !== 'loading' && doc.URL !== 'about:blank' ) {
					over();
					done( frame );
				}
			}, 250 );
			var timer = window.setTimeout( function () {
				over();
				frame.remove();
				fail( new Error( 'timeout' ) );
			}, most );
			var from = Date.now();
			var over = function () {
				window.clearInterval( early );
				window.clearTimeout( timer );
			};
			frame.addEventListener( 'load', function () {
				over();
				done( frame );
			} );
			document.body.appendChild( frame );
		} );
	}

	/** Measure the page in the frame at every width. Resolves with the snapshot. */
	function measure( frame, url, widths, time ) {
		var doc = frame.contentDocument;
		var session = uiCaptureBuild.session( frame.contentWindow, doc, url );
		var from = Date.now();
		var names = [ 'wide', 'tablet', 'phone' ];
		var chain = settled( doc, 2500 ).then( function () {
			time.load = ( Date.now() - from ) / 1000;
			from = Date.now();
			session.prepare();
			return wait( 60 );
		} ).then( function () {
			session.tag();
		} );
		widths.forEach( function ( size, view ) {
			chain = chain.then( function () {
				if ( view === 0 ) {
					return null;
				}
				frame.style.width = size[ 0 ] + 'px';
				frame.style.height = size[ 1 ] + 'px';
				// A narrower page may ask for other pictures (srcset, a background per width).
				return wait( 60 ).then( function () {
					return settled( doc, 1500 );
				} );
			} ).then( function () {
				session.read( view );
				time[ names[ view ] ] = ( Date.now() - from ) / 1000;
				from = Date.now();
			} );
		} );
		return chain.then( function () {
			return session.build();
		} );
	}

	/** Ask the site to fetch the files of a captured page: `o.shares` requests at a time, each until its share is done. */
	function files( o, count ) {
		var shares = Math.max( 1, Math.min( o.shares || 2, count || 0 ) );
		var share = function ( part, turns ) {
			return o.post( 'wpbun_ai_builder_clone_files', { path: o.path, part: part, of: shares } ).then( function ( answer ) {
				return answer.ok && answer.data.left > 0 && turns < 20 ? share( part, turns + 1 ) : null;
			} );
		};
		var all = [];
		for ( var part = 0; count > 0 && part < shares; part++ ) {
			all.push( share( part, 0 ) );
		}
		return Promise.all( all );
	}

	/**
	 * Capture one page.
	 *
	 * @param {Object} o `path`, `post( action, data )` (resolves { ok, data }), `frame` (the address of the frame's
	 *                   document, without its ticket), `widths`, `shares` (requests that fetch files side by side), `strings` (`unsupported`, `failed`).
	 * @return {Promise} { ok, data }: `data.time` on success, `data.message` on failure.
	 */
	function capture( o ) {
		if ( ! uiCaptureBuild.supported() ) {
			return Promise.resolve( { ok: false, data: { message: o.strings.unsupported, code: 'browser' } } );
		}
		var started = Date.now();
		var time = {};
		var kept = null;
		var frame = null;
		var bad = function ( answer ) {
			if ( frame ) {
				frame.remove();
			}
			return answer && answer.data ? answer : { ok: false, data: { message: o.strings.failed, code: 'capture', can_skip: true } };
		};
		return o.post( 'wpbun_ai_builder_clone_open', { path: o.path } ).then( function ( opened ) {
			if ( ! opened.ok ) {
				throw opened;
			}
			kept = opened.data;
			time.fetch = ( Date.now() - started ) / 1000;
			started = Date.now();
			return drawn( o.frame + '&t=' + encodeURIComponent( kept.ticket ), o.widths[ 0 ], 8000, 30000 );
		} ).then( function ( made ) {
			frame = made;
			if ( ! frame.contentDocument || ! frame.contentDocument.body ) {
				throw null;
			}
			return measure( frame, kept.url, o.widths, time );
		} ).then( function ( snapshot ) {
			time.capture = ( Date.now() - started ) / 1000;
			frame.remove();
			frame = null;
			return o.post( 'wpbun_ai_builder_clone_snapshot', { path: o.path, ticket: kept.ticket, snapshot: JSON.stringify( snapshot ), time_fetch: time.fetch, time_load: time.load, time_wide: time.wide, time_tablet: time.tablet, time_phone: time.phone, time_capture: time.capture } );
		} ).then( function ( answer ) {
			if ( ! answer.ok ) {
				throw answer;
			}
			answer.data.time = time;
			// The page's pictures and fonts, fetched by the site in a few requests side by side.
			return files( o, answer.data.files ).then( function () {
				return answer;
			} );
		} ).catch( bad );
	}

	return { capture: capture };
} )();

