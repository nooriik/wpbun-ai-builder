/*
 * The plugin's own behaviours for custom sections (assets/src/kit/behave.css says which). A class on a group block
 * switches one on; this script finds the blocks and drives them. Nothing here reads markup as code: it only moves
 * elements that are on the page, adds buttons of its own and sets classes. Without this script each block shows
 * its plain layout.
 */
( function () {
	'use strict';

	var words = window.wpbunKit || {};
	var calm = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function word( key, fallback ) {
		return 'string' === typeof words[ key ] && words[ key ] ? words[ key ] : fallback;
	}

	function make( tag, className, text ) {
		var el = document.createElement( tag );
		if ( className ) {
			el.className = className;
		}
		if ( text ) {
			el.textContent = text;
		}
		return el;
	}

	function button( className, label, text ) {
		var el = make( 'button', className, text );
		el.type = 'button';
		el.setAttribute( 'aria-label', label );
		return el;
	}

	function each( selector, run ) {
		Array.prototype.forEach.call( document.querySelectorAll( selector ), function ( el ) {
			if ( ! el.classList.contains( 'is-on' ) ) {
				run( el );
			}
		} );
	}

	// ---------------------------------------------------------------- before and after

	function caption( figure, fallback ) {
		var text = figure.querySelector( 'figcaption' );
		return text && text.textContent.trim() ? text.textContent.trim() : fallback;
	}

	function compare( box ) {
		var figures = Array.prototype.filter.call( box.children, function ( el ) {
			return 'FIGURE' === el.tagName && el.querySelector( 'img' );
		} );
		if ( 2 !== figures.length ) {
			return;
		}
		var range = make( 'input', 'wpbun-compare-range' );
		range.type = 'range';
		range.min = '0';
		range.max = '100';
		range.value = '50';
		range.setAttribute( 'aria-label', word( 'compare', 'Show more of the picture before or after' ) );
		range.addEventListener( 'input', function () {
			box.style.setProperty( '--wpbun-at', range.value + '%' );
		} );
		box.appendChild( make( 'span', 'wpbun-compare-label is-before', caption( figures[ 0 ], word( 'before', 'Before' ) ) ) );
		box.appendChild( make( 'span', 'wpbun-compare-label is-after', caption( figures[ 1 ], word( 'after', 'After' ) ) ) );
		box.appendChild( range );
		box.appendChild( make( 'span', 'wpbun-compare-line' ) );
		box.classList.add( 'is-on' );
	}

	// ---------------------------------------------------------------- sticky bar

	function closed() {
		try {
			return '1' === window.sessionStorage.getItem( 'wpbunStickyClosed' );
		} catch ( e ) {
			return false;
		}
	}

	function sticky( bar ) {
		if ( closed() ) {
			bar.classList.add( 'is-on', 'is-closed' );
			return;
		}
		var close = button( 'wpbun-sticky-close', word( 'close', 'Close' ), '×' );
		close.addEventListener( 'click', function () {
			bar.classList.add( 'is-closed' );
			try {
				window.sessionStorage.setItem( 'wpbunStickyClosed', '1' );
			} catch ( e ) {
				// A browser that keeps nothing: the bar is closed for this page only.
			}
		} );
		bar.appendChild( close );
		bar.classList.add( 'is-on' );
		var show = function () {
			bar.classList.toggle( 'is-up', window.scrollY > Math.max( 400, window.innerHeight * 0.8 ) );
		};
		window.addEventListener( 'scroll', show, { passive: true } );
		show();
	}

	function start() {
		each( '.wpbun-compare', compare );
		each( '.wpbun-sticky-bar', sticky );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
