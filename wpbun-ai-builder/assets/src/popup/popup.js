/*
 * Popups (includes/popups/): an element with the class wpbun-popup, hidden until this script opens it. A modal or
 * a full-screen popup is a dialog: the page behind it is dimmed and does not scroll, focus moves into it and stays
 * there until it closes, then goes back to what opened it. A box in a corner and a bar are dialogs too, but leave
 * the page usable. Esc, the close button and a click on the backdrop close it.
 *
 * It opens from a link or button to #popup-<name>, and by itself as its data-wpbun-popup says: on load, after so
 * many seconds, after scrolling so far, or when the pointer leaves the window on a computer. At most one popup
 * opens by itself on load per page. How often it opens by itself is remembered in this browser only
 * (sessionStorage for once a visit, localStorage for once every few days and for "the form was sent"): no cookie,
 * nothing sent. The numbers sent to the site are a popup id and one word (shown, closed, sent).
 *
 * Nothing here reads markup as code: it moves the popup to the end of the body, adds a close button and a backdrop
 * of its own and sets attributes and classes.
 */
( function () {
	'use strict';

	var words = window.wpbunPopup || {};
	var calm = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var phone = window.matchMedia && window.matchMedia( '(max-width: 600px)' );
	var pointer = window.matchMedia && window.matchMedia( '(pointer: fine)' );
	var current = null;
	var opener = null;
	var loaded = false;
	var waiting = [];
	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

	function settings( el ) {
		if ( ! el.wpbunPopup ) {
			try {
				el.wpbunPopup = JSON.parse( el.getAttribute( 'data-wpbun-popup' ) || '{}' ) || {};
			} catch ( e ) {
				el.wpbunPopup = {};
			}
		}
		return el.wpbunPopup;
	}

	function storage( lasting ) {
		try {
			return lasting ? window.localStorage : window.sessionStorage;
		} catch ( e ) {
			return null;
		}
	}

	function read( lasting, key ) {
		var store = storage( lasting );
		try {
			return store ? store.getItem( key ) : null;
		} catch ( e ) {
			return null;
		}
	}

	function write( lasting, key, value ) {
		var store = storage( lasting );
		try {
			if ( store ) {
				store.setItem( key, value );
			}
		} catch ( e ) {}
	}

	function key( el ) {
		return 'wpbun-popup:' + el.id;
	}

	// Whether the popup may open by itself now, as often as it says.
	function due( el ) {
		var s = settings( el );
		var at;
		if ( s.stopSent && read( true, key( el ) + ':sent' ) ) {
			return false;
		}
		if ( 'every' === s.frequency ) {
			return true;
		}
		if ( 'days' === s.frequency ) {
			at = parseInt( read( true, key( el ) ), 10 );
			return ! at || Date.now() - at > ( s.days || 1 ) * 86400000;
		}
		return ! read( false, key( el ) );
	}

	function remember( el ) {
		write( false, key( el ), '1' );
		write( true, key( el ), String( Date.now() ) );
	}

	function count( el, event ) {
		var id = settings( el ).id;
		if ( ! id || ! words.numbers || ! navigator.sendBeacon ) {
			return;
		}
		try {
			navigator.sendBeacon( words.numbers, new URLSearchParams( { id: String( id ), event: event } ) );
		} catch ( e ) {}
	}

	function isModal( el ) {
		return el.classList.contains( 'wpbun-popup--modal' ) || el.classList.contains( 'wpbun-popup--full' ) || ! /wpbun-popup--(corner|top|bottom)/.test( el.className );
	}

	function visible( list ) {
		return Array.prototype.filter.call( list, function ( node ) {
			return node.getClientRects().length > 0;
		} );
	}

	// Once per popup: a dialog with a name, a close button and, for a modal, a backdrop.
	function prepare( el ) {
		var s = settings( el );
		var heading;
		var close;
		if ( el.wpbunReady ) {
			return;
		}
		el.wpbunReady = true;
		document.body.appendChild( el );
		el.setAttribute( 'role', 'dialog' );
		el.setAttribute( 'tabindex', '-1' );
		if ( isModal( el ) ) {
			el.setAttribute( 'aria-modal', 'true' );
			el.wpbunBackdrop = document.createElement( 'div' );
			el.wpbunBackdrop.className = 'wpbun-popup-backdrop';
			el.wpbunBackdrop.hidden = true;
			if ( 'none' === s.backdrop ) {
				el.wpbunBackdrop.style.background = 'transparent';
			} else if ( /^#[0-9a-f]{6}$/i.test( s.backdrop || '' ) ) {
				el.wpbunBackdrop.style.background = s.backdrop + 'b3';
			}
			el.wpbunBackdrop.addEventListener( 'click', function () {
				hide( el );
			} );
			el.parentNode.insertBefore( el.wpbunBackdrop, el );
		}
		heading = el.querySelector( 'h1, h2, h3, h4, h5, h6' );
		if ( heading ) {
			heading.id = heading.id || el.id + '-title';
			el.setAttribute( 'aria-labelledby', heading.id );
		} else {
			el.setAttribute( 'aria-label', s.label || words.popup || 'Popup' );
		}
		close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'wpbun-popup__close' + ( 'text' === s.close ? ' is-text' : '' );
		close.setAttribute( 'aria-label', words.close || 'Close' );
		if ( 'text' === s.close ) {
			close.textContent = words.close || 'Close';
		} else {
			close.innerHTML = '<span aria-hidden="true">×</span>';
		}
		close.addEventListener( 'click', function () {
			hide( el );
		} );
		el.insertBefore( close, el.firstChild );
		el.addEventListener( 'wpbun-form-sent', function ( event ) {
			write( true, key( el ) + ':sent', '1' );
			count( el, 'sent' );
			done( el, event.target );
		} );
	}

	/** After a form in the popup is sent: the thanks with a Close button under it, instead of the fields. */
	function done( el, form ) {
		var thanks = form && form.querySelector ? form.querySelector( '[data-wpbun-form-sent]' ) : null;
		var button;
		if ( ! thanks || el.querySelector( '.wpbun-popup__done' ) ) {
			return;
		}
		button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'wpbun-popup__done wpbun-form__button';
		button.textContent = words.close || 'Close';
		button.addEventListener( 'click', function () {
			hide( el );
		} );
		thanks.insertAdjacentElement( 'afterend', button );
	}

	function show( el, from ) {
		var first;
		if ( current === el ) {
			return;
		}
		if ( current ) {
			hide( current, true );
		}
		prepare( el );
		current = el;
		opener = from || document.activeElement;
		el.hidden = false;
		if ( el.wpbunBackdrop ) {
			el.wpbunBackdrop.hidden = false;
			document.documentElement.classList.add( 'wpbun-popup-locked' );
		}
		el.classList.add( 'is-open' );
		if ( calm && ! calm.matches ) {
			el.classList.add( 'is-entering' );
			window.setTimeout( function () {
				el.classList.remove( 'is-entering' );
			}, 250 );
		}
		remember( el );
		count( el, 'shown' );
		// A dialog that blocks the page takes the focus; a corner box or a bar only when a click opened it.
		if ( isModal( el ) || from ) {
			first = visible( el.querySelectorAll( 'input:not([type="hidden"]):not([tabindex="-1"]), select, textarea, .wpbun-popup__done' ) )[ 0 ];
			take( el, first );
			// The page can take the focus back after the click (a script still busy, the header's menu, a window that
			// was not in front): take it again a few times while it is outside the popup.
			window.requestAnimationFrame( function () {
				take( el, first, true );
			} );
			[ 60, 250, 600 ].forEach( function ( wait ) {
				window.setTimeout( function () {
					take( el, first, true );
				}, wait );
			} );
		}
	}

	// Focus the first field, or the dialog itself (tabindex -1) when the field cannot take it.
	function take( el, first, again ) {
		if ( current !== el || ( again && el.contains( document.activeElement ) ) ) {
			return;
		}
		if ( first ) {
			first.focus( { preventScroll: true } );
		}
		if ( ! el.contains( document.activeElement ) ) {
			el.focus( { preventScroll: true } );
		}
	}

	function hide( el, quiet ) {
		var next;
		if ( current !== el ) {
			return;
		}
		current = null;
		el.classList.remove( 'is-open' );
		el.hidden = true;
		if ( el.wpbunBackdrop ) {
			el.wpbunBackdrop.hidden = true;
			document.documentElement.classList.remove( 'wpbun-popup-locked' );
		}
		count( el, 'closed' );
		if ( ! quiet && opener && opener.focus && document.contains( opener ) ) {
			opener.focus( { preventScroll: true } );
		}
		opener = null;
		next = waiting.shift();
		if ( next && due( next ) ) {
			window.setTimeout( function () {
				if ( ! current ) {
					show( next );
				}
			}, 600 );
		}
	}

	// Tab and Shift+Tab go round inside a modal.
	function trap( event ) {
		var list;
		var first;
		var last;
		if ( ! current || ! isModal( current ) ) {
			return;
		}
		list = visible( current.querySelectorAll( FOCUSABLE ) );
		if ( ! list.length ) {
			event.preventDefault();
			current.focus();
			return;
		}
		first = list[ 0 ];
		last = list[ list.length - 1 ];
		if ( event.shiftKey && ( document.activeElement === first || document.activeElement === current ) ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		} else if ( ! current.contains( document.activeElement ) ) {
			event.preventDefault();
			first.focus();
		}
	}

	function named( hash ) {
		var el;
		if ( ! /^#popup-[a-z0-9-]+$/.test( hash || '' ) ) {
			return null;
		}
		el = document.getElementById( hash.slice( 1 ) );
		return el && el.classList.contains( 'wpbun-popup' ) ? el : null;
	}

	// The ways a popup opens by itself.
	function arm( el ) {
		var s = settings( el );
		var scrolled;
		var left;
		if ( ! due( el ) || ( false === s.phone && phone && phone.matches ) ) {
			return;
		}
		function auto() {
			if ( current && current !== el ) {
				// Another popup is open: this one waits until that one closes.
				if ( waiting.indexOf( el ) < 0 ) {
					waiting.push( el );
				}
			} else if ( ! current && due( el ) ) {
				show( el );
			}
		}
		if ( s.load && ! loaded ) {
			loaded = true;
			auto();
		}
		if ( s.delay > 0 ) {
			window.setTimeout( auto, s.delay * 1000 );
		}
		if ( s.scroll > 0 ) {
			scrolled = function () {
				var room = document.documentElement.scrollHeight - window.innerHeight;
				if ( room <= 0 || ( window.scrollY / room ) * 100 >= s.scroll ) {
					window.removeEventListener( 'scroll', scrolled );
					auto();
				}
			};
			window.addEventListener( 'scroll', scrolled, { passive: true } );
		}
		if ( s.exit && pointer && pointer.matches ) {
			left = function ( event ) {
				if ( ! event.relatedTarget && event.clientY <= 0 ) {
					document.removeEventListener( 'mouseout', left );
					auto();
				}
			};
			document.addEventListener( 'mouseout', left );
		}
	}

	function start() {
		var popups = document.querySelectorAll( '.wpbun-popup[data-wpbun-popup]' );
		var fromHash;
		if ( ! popups.length ) {
			return;
		}
		document.addEventListener( 'click', function ( event ) {
			var link = event.target.closest ? event.target.closest( 'a[href*="#popup-"], button[data-popup]' ) : null;
			var el;
			if ( ! link ) {
				return;
			}
			el = named( link.hasAttribute( 'data-popup' ) ? '#popup-' + link.getAttribute( 'data-popup' ) : link.hash );
			if ( el ) {
				event.preventDefault();
				show( el, link );
			}
		} );
		document.addEventListener( 'keydown', function ( event ) {
			if ( ! current ) {
				return;
			}
			if ( 'Escape' === event.key ) {
				event.preventDefault();
				hide( current );
			} else if ( 'Tab' === event.key ) {
				trap( event );
			}
		} );
		Array.prototype.forEach.call( popups, function ( el ) {
			el.setAttribute( 'hidden', '' );
			prepare( el );
		} );
		fromHash = named( window.location.hash );
		if ( fromHash ) {
			loaded = true;
			show( fromHash );
		}
		Array.prototype.forEach.call( popups, arm );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
