/**
 * WPBun AI Builder: the two things core blocks cannot do by themselves.
 *
 * A row of cards that scrolls gets previous and next buttons (.wpbun-slider), a carousel gets buttons, dots and
 * keys (.wpbun-carousel), and a stack of panels becomes tabs (.wpbun-tabs). All are plain groups of core blocks: without this script the row still scrolls with the finger
 * and every panel is shown, one under the other.
 */
( function () {
	'use strict';

	var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	function button( label, className ) {
		var el = document.createElement( 'button' );
		el.type = 'button';
		el.className = className;
		el.setAttribute( 'aria-label', label );
		return el;
	}

	document.querySelectorAll( '.wpbun-slider' ).forEach( function ( root ) {
		var row = root.querySelector( '.wpbun-slider__row' );
		if ( ! row || row.children.length < 2 ) {
			return;
		}
		var controls = document.createElement( 'div' );
		controls.className = 'wpbun-slider__controls';
		var prev = button( 'Previous', 'wpbun-slider__button wpbun-slider__button--prev' );
		var next = button( 'Next', 'wpbun-slider__button wpbun-slider__button--next' );
		controls.appendChild( prev );
		controls.appendChild( next );
		row.insertAdjacentElement( 'afterend', controls );

		function step() {
			var gap = parseFloat( window.getComputedStyle( row ).columnGap ) || 0;
			return row.firstElementChild.getBoundingClientRect().width + gap;
		}
		function sync() {
			prev.disabled = row.scrollLeft <= 2;
			next.disabled = row.scrollLeft >= row.scrollWidth - row.clientWidth - 2;
		}
		function move( by ) {
			row.scrollBy( { left: by * step(), behavior: calm.matches ? 'auto' : 'smooth' } );
		}
		prev.addEventListener( 'click', function () {
			move( -1 );
		} );
		next.addEventListener( 'click', function () {
			move( 1 );
		} );
		row.addEventListener( 'scroll', sync, { passive: true } );
		window.addEventListener( 'resize', sync );
		sync();
	} );

	/*
	 * A carousel: `.wpbun-carousel` around a row `.wpbun-carousel-track`. The row already scrolls and snaps by
	 * CSS; this adds previous and next buttons, a dot for every stop, the arrow, Home and End keys on the row, and
	 * names for a screen reader. `.wpbun-carousel-auto` moves on by itself every six seconds: only when the
	 * visitor has not asked for less motion, never while the pointer or the keyboard is on it, and with a button
	 * that pauses it.
	 */
	/** Names for a screen reader: the carousel after its section's heading, each slide by its place. */
	function carouselNames( k ) {
		var section = k.root.closest( '.wpbun-section' );
		var heading = section ? section.querySelector( 'h1, h2, h3' ) : null;
		var name = heading ? heading.textContent.trim() : 'Slides';
		k.root.setAttribute( 'role', 'region' );
		k.root.setAttribute( 'aria-roledescription', 'carousel' );
		k.root.setAttribute( 'aria-label', name );
		k.track.tabIndex = 0;
		k.slides.forEach( function ( slide, i ) {
			if ( slide.tagName !== 'LI' ) {
				slide.setAttribute( 'role', 'group' );
				slide.setAttribute( 'aria-roledescription', 'slide' );
			}
			slide.setAttribute( 'aria-label', ( i + 1 ) + ' of ' + k.slides.length );
		} );
	}

	function carouselControls( k ) {
		k.controls = document.createElement( 'div' );
		k.controls.className = 'wpbun-carousel__controls';
		k.dots = document.createElement( 'div' );
		k.dots.className = 'wpbun-carousel__dots';
		k.prev = button( 'Previous', 'wpbun-carousel__button wpbun-carousel__button--prev' );
		k.next = button( 'Next', 'wpbun-carousel__button wpbun-carousel__button--next' );
		k.controls.appendChild( k.dots );
		k.controls.appendChild( k.prev );
		k.controls.appendChild( k.next );
		k.track.insertAdjacentElement( 'afterend', k.controls );
	}

	function carouselDot( k, index ) {
		var dot = button( 'Go to slide ' + ( index + 1 ), 'wpbun-carousel__dot' );
		dot.addEventListener( 'click', function () {
			carouselGo( k, index );
		} );
		k.dots.appendChild( dot );
	}

	// Where the row can stop: the left edge of each slide, as far as the row scrolls.
	function carouselMeasure( k ) {
		var max = Math.max( 0, k.track.scrollWidth - k.track.clientWidth );
		var first = k.slides[ 0 ].offsetLeft;
		k.stops = [];
		k.slides.forEach( function ( slide ) {
			var left = Math.min( max, slide.offsetLeft - first );
			if ( ! k.stops.length || left > k.stops[ k.stops.length - 1 ] + 2 ) {
				k.stops.push( left );
			}
		} );
		while ( k.dots.children.length > k.stops.length ) {
			k.dots.removeChild( k.dots.lastChild );
		}
		while ( k.dots.children.length < k.stops.length ) {
			carouselDot( k, k.dots.children.length );
		}
		k.controls.hidden = k.stops.length < 2;
		carouselSync( k );
	}

	function carouselSync( k ) {
		var left = k.track.scrollLeft;
		k.at = 0;
		k.stops.forEach( function ( stop, i ) {
			if ( Math.abs( stop - left ) < Math.abs( k.stops[ k.at ] - left ) ) {
				k.at = i;
			}
		} );
		Array.prototype.forEach.call( k.dots.children, function ( dot, i ) {
			dot.setAttribute( 'aria-current', i === k.at ? 'true' : 'false' );
		} );
		k.prev.disabled = k.at <= 0;
		k.next.disabled = k.at >= k.stops.length - 1;
	}

	function carouselGo( k, index ) {
		var to = Math.max( 0, Math.min( k.stops.length - 1, index ) );
		k.track.scrollTo( { left: k.stops[ to ], behavior: calm.matches ? 'auto' : 'smooth' } );
	}

	function carouselEvents( k ) {
		var measure = function () {
			carouselMeasure( k );
		};
		k.prev.addEventListener( 'click', function () {
			carouselGo( k, k.at - 1 );
		} );
		k.next.addEventListener( 'click', function () {
			carouselGo( k, k.at + 1 );
		} );
		k.track.addEventListener( 'keydown', function ( event ) {
			if ( event.target !== k.track ) {
				return;
			}
			var to = { ArrowRight: k.at + 1, ArrowLeft: k.at - 1, Home: 0, End: k.stops.length - 1 }[ event.key ];
			if ( to !== undefined ) {
				event.preventDefault();
				carouselGo( k, to );
			}
		} );
		k.track.addEventListener( 'scroll', function () {
			carouselSync( k );
		}, { passive: true } );
		window.addEventListener( 'resize', measure );
		window.addEventListener( 'load', measure );
	}

	/** Moves on by itself every six seconds, with a button that pauses it; never while the pointer or the keyboard is on it. */
	function carouselAuto( k ) {
		var paused = false;
		var held = false;
		var pause = document.createElement( 'button' );
		pause.type = 'button';
		pause.className = 'wpbun-carousel__pause';
		pause.textContent = 'Pause';
		pause.setAttribute( 'aria-label', 'Pause the slides' );
		k.controls.insertBefore( pause, k.prev );
		pause.addEventListener( 'click', function () {
			paused = ! paused;
			pause.textContent = paused ? 'Play' : 'Pause';
			pause.setAttribute( 'aria-label', paused ? 'Play the slides' : 'Pause the slides' );
		} );
		[ 'mouseenter', 'focusin', 'touchstart' ].forEach( function ( type ) {
			k.root.addEventListener( type, function () {
				held = true;
			}, { passive: true } );
		} );
		[ 'mouseleave', 'focusout' ].forEach( function ( type ) {
			k.root.addEventListener( type, function () {
				held = false;
			} );
		} );
		window.setInterval( function () {
			if ( paused || held || document.hidden || calm.matches || k.stops.length < 2 ) {
				return;
			}
			carouselGo( k, k.at >= k.stops.length - 1 ? 0 : k.at + 1 );
		}, 6000 );
	}

	document.querySelectorAll( '.wpbun-carousel' ).forEach( function ( root ) {
		var track = root.querySelector( '.wpbun-carousel-track' );
		var k = { root: root, track: track, slides: track ? Array.prototype.slice.call( track.children ) : [], stops: [], at: 0 };
		if ( k.slides.length < 2 ) {
			return;
		}
		carouselNames( k );
		carouselControls( k );
		carouselEvents( k );
		carouselMeasure( k );
		root.classList.add( 'is-ready' );
		// wpbun-autoplay is the kit's earlier name for it: sections written with it keep moving on.
		if ( root.classList.contains( 'wpbun-autoplay' ) ) {
			root.classList.add( 'wpbun-carousel-auto' );
		}
		if ( ! root.classList.contains( 'wpbun-carousel-auto' ) || calm.matches ) {
			return;
		}
		carouselAuto( k );
	} );

	document.querySelectorAll( '.wpbun-tabs' ).forEach( function ( root, rootIndex ) {
		var panels = Array.prototype.slice.call( root.querySelectorAll( ':scope > .wpbun-tab' ) );
		if ( panels.length < 2 ) {
			return;
		}
		var list = document.createElement( 'div' );
		list.className = 'wpbun-tabs__list';
		list.setAttribute( 'role', 'tablist' );
		var tabs = [];

		function select( index, focus ) {
			tabs.forEach( function ( tab, i ) {
				tab.setAttribute( 'aria-selected', i === index ? 'true' : 'false' );
				tab.tabIndex = i === index ? 0 : -1;
			} );
			panels.forEach( function ( panel, i ) {
				panel.hidden = i !== index;
			} );
			if ( focus ) {
				tabs[ index ].focus();
			}
		}

		panels.forEach( function ( panel, i ) {
			var label = panel.querySelector( '.wpbun-tab__label' );
			var tab = document.createElement( 'button' );
			tab.type = 'button';
			tab.className = 'wpbun-tabs__tab';
			tab.id = 'wpbun-tabs-' + rootIndex + '-tab-' + i;
			tab.setAttribute( 'role', 'tab' );
			var named = label || panel.querySelector( 'h2, h3, h4, h5, h6' );
			var thumb = panel.querySelector( '.wpbun-tab-thumb' );
			tab.textContent = named && named.textContent.trim() ? named.textContent.trim() : String( i + 1 );
			if ( thumb && thumb.querySelector( 'img' ) ) {
				// A round picture on the tab (custom sections): the picture moves to the tab, its figure is put away.
				tab.insertBefore( thumb.querySelector( 'img' ), tab.firstChild );
				thumb.hidden = true;
				list.classList.add( 'has-pictures' );
			}
			panel.id = panel.id || 'wpbun-tabs-' + rootIndex + '-panel-' + i;
			panel.setAttribute( 'role', 'tabpanel' );
			panel.setAttribute( 'aria-labelledby', tab.id );
			tab.setAttribute( 'aria-controls', panel.id );
			if ( named ) {
				// The tab says it now. Without the script the label or heading stays where it stands.
				named.hidden = true;
			}
			tab.addEventListener( 'click', function () {
				select( i, false );
			} );
			tab.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'ArrowRight' ) {
					select( ( i + 1 ) % panels.length, true );
				}
				if ( event.key === 'ArrowLeft' ) {
					select( ( i - 1 + panels.length ) % panels.length, true );
				}
			} );
			tabs.push( tab );
			list.appendChild( tab );
		} );

		root.insertBefore( list, panels[ 0 ] );
		select( 0, false );
	} );
} )();
