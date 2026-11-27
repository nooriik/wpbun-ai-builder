/**
 * Volt on the front end: the three scripts of the Astro design (ServiceSlider.astro, TabsPanel.astro,
 * ReviewCards.astro), for the same markup written as core blocks.
 *
 * What differs from the Astro scripts: a block cannot carry a data attribute or hold a button, so the parts are
 * found by class, and the controls (arrows, progress line, the "open this card" button) are made here, with the
 * classes of the Astro markup. Tailwind reads this file for those classes (`@source './view.js'` in tailwind.css).
 * A section the script has taken over is marked `wpbun-live`; until then, and in the editor where this file is not
 * loaded, every card and every tab is shown.
 */
( function () {
	'use strict';

	var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var arrows = { left: 'M19 12H5m6-6-6 6 6 6', right: 'M5 12h14m-6-6 6 6-6 6' };

	function el( tag, className, attrs ) {
		var node = document.createElement( tag );
		node.className = className;
		Object.keys( attrs || {} ).forEach( function ( name ) {
			node.setAttribute( name, attrs[ name ] );
		} );
		return node;
	}

	// A round arrow button, as `<button class="round-btn"><Icon name="arrow-left" /></button>` in Astro.
	function roundButton( side, label, accent ) {
		var button = el( 'button', accent ? 'round-btn is-accent' : 'round-btn', { type: 'button', 'aria-label': label } );
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		var path = document.createElementNS( ns, 'path' );
		[ [ 'width', 18 ], [ 'height', 18 ], [ 'viewBox', '0 0 24 24' ], [ 'fill', 'none' ], [ 'stroke', 'currentColor' ], [ 'stroke-width', 1.8 ], [ 'stroke-linecap', 'round' ], [ 'stroke-linejoin', 'round' ], [ 'aria-hidden', 'true' ] ].forEach( function ( pair ) {
			svg.setAttribute( pair[ 0 ], pair[ 1 ] );
		} );
		path.setAttribute( 'd', arrows[ side ] );
		svg.appendChild( path );
		button.appendChild( svg );
		return button;
	}

	// ServiceSlider.astro: opens a card, moves the row to it and fills the progress line.
	document.querySelectorAll( '.svc' ).forEach( function ( root ) {
		var row = root.querySelector( '.svc-row' );
		var cards = row ? Array.prototype.slice.call( row.children ) : [];
		if ( cards.length < 2 ) {
			return;
		}

		var controls = el( 'div', 'wrap mt-[var(--space-4)] flex items-center gap-[var(--space-4)]' );
		var progress = el( 'div', 'relative h-px flex-1 bg-ink/15', { role: 'progressbar', 'aria-label': 'Services shown', 'aria-valuemin': '1', 'aria-valuemax': String( cards.length ), 'aria-valuenow': '1' } );
		var bar = el( 'span', 'absolute left-0 top-1/2 h-[3px] -translate-y-1/2 rounded-pill bg-ink transition-[width] duration-300' );
		var buttons = el( 'div', 'flex gap-2' );
		var prev = roundButton( 'left', 'Previous service', false );
		var next = roundButton( 'right', 'Next service', true );
		progress.appendChild( bar );
		buttons.appendChild( prev );
		buttons.appendChild( next );
		controls.appendChild( progress );
		controls.appendChild( buttons );
		row.insertAdjacentElement( 'afterend', controls );

		var wide = window.matchMedia( '(min-width: 768px)' );
		var active = 0;
		var step = 0;

		// The distance from one card to the next: the width of a closed card plus the gap.
		function measure() {
			var closed = cards.filter( function ( card, i ) {
				return i !== active;
			} )[ 0 ] || cards[ 0 ];
			step = closed.getBoundingClientRect().width + ( parseFloat( window.getComputedStyle( row ).columnGap ) || 0 );
		}

		function show( index, move ) {
			active = Math.max( 0, Math.min( cards.length - 1, index ) );
			cards.forEach( function ( card, i ) {
				card.toggleAttribute( 'data-active', i === active );
			} );
			bar.style.width = ( ( active + 1 ) / cards.length ) * 100 + '%';
			progress.setAttribute( 'aria-valuenow', String( active + 1 ) );
			prev.disabled = active === 0;
			next.disabled = active === cards.length - 1;
			if ( move ) {
				row.scrollTo( { left: active * step, behavior: calm.matches ? 'auto' : 'smooth' } );
			}
		}

		cards.forEach( function ( card, i ) {
			var title = card.querySelector( '.svc-title' );
			var open = el( 'button', 'svc-open absolute inset-0', { type: 'button', 'aria-label': 'Show ' + ( title ? title.textContent.trim() : 'service ' + ( i + 1 ) ) } );
			var body = card.querySelector( '.svc-body' );
			card.insertBefore( open, body );
			open.addEventListener( 'click', function () {
				show( i, true );
			} );
		} );

		root.classList.add( 'wpbun-live' );
		show( 0, false );
		measure();
		prev.addEventListener( 'click', function () {
			show( active - 1, true );
		} );
		next.addEventListener( 'click', function () {
			show( active + 1, true );
		} );

		// On a phone the finger moves the row; the progress line follows it.
		var timer;
		row.addEventListener(
			'scroll',
			function () {
				if ( wide.matches ) {
					return;
				}
				clearTimeout( timer );
				timer = setTimeout( function () {
					show( Math.round( row.scrollLeft / step ), false );
				}, 80 );
			},
			{ passive: true }
		);

		window.addEventListener( 'resize', function () {
			measure();
			row.scrollTo( { left: active * step } );
		} );
	} );

	// TabsPanel.astro: shows the words and the photo of the chosen tab. Arrow keys move between tabs.
	document.querySelectorAll( '.wpbun-volt-tabs' ).forEach( function ( root, rootIndex ) {
		var list = root.querySelector( '.wpbun-volt-tab-list' );
		var box = root.querySelector( '.wpbun-volt-tab-photos' );
		var tabs = list ? Array.prototype.slice.call( list.querySelectorAll( '.tab-btn' ) ) : [];
		var panels = Array.prototype.slice.call( root.querySelectorAll( '.wpbun-volt-tab-panel' ) );
		var photos = box ? Array.prototype.slice.call( box.children ) : [];
		if ( tabs.length < 2 || tabs.length !== panels.length ) {
			return;
		}

		function select( index, focus ) {
			tabs.forEach( function ( tab, i ) {
				tab.setAttribute( 'aria-selected', i === index ? 'true' : 'false' );
				tab.tabIndex = i === index ? 0 : -1;
			} );
			panels.forEach( function ( panel, i ) {
				panel.hidden = i !== index;
			} );
			photos.forEach( function ( photo, i ) {
				photo.hidden = i !== index;
			} );
			if ( focus ) {
				tabs[ index ].focus();
			}
		}

		list.setAttribute( 'role', 'tablist' );
		tabs.forEach( function ( tab, i ) {
			var id = 'wpbun-tabs-' + rootIndex + '-';
			tab.id = id + 'tab-' + i;
			tab.setAttribute( 'role', 'tab' );
			tab.setAttribute( 'aria-controls', id + 'panel-' + i );
			panels[ i ].id = id + 'panel-' + i;
			panels[ i ].setAttribute( 'role', 'tabpanel' );
			panels[ i ].setAttribute( 'aria-labelledby', tab.id );
			tab.addEventListener( 'click', function () {
				select( i, false );
			} );
			tab.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'Enter' || event.key === ' ' ) {
					event.preventDefault();
					select( i, false );
				}
				if ( event.key === 'ArrowRight' ) {
					select( ( i + 1 ) % tabs.length, true );
				}
				if ( event.key === 'ArrowLeft' ) {
					select( ( i - 1 + tabs.length ) % tabs.length, true );
				}
			} );
		} );
		if ( box ) {
			box.classList.add( 'wpbun-live' );
		}
		select( 0, false );
	} );

	// ReviewCards.astro: the arrows move the row by one card.
	document.querySelectorAll( '.wpbun-volt-reviews' ).forEach( function ( root ) {
		var row = root.querySelector( '.rev-row' );
		if ( ! row || ! row.firstElementChild ) {
			return;
		}
		var controls = el( 'div', 'mt-[var(--space-4)] flex justify-center gap-2' );
		var prev = roundButton( 'left', 'Previous reviews', false );
		var next = roundButton( 'right', 'More reviews', true );
		controls.appendChild( prev );
		controls.appendChild( next );
		row.insertAdjacentElement( 'afterend', controls );

		function step() {
			return row.firstElementChild.getBoundingClientRect().width + ( parseFloat( window.getComputedStyle( row ).columnGap ) || 0 );
		}
		function sync() {
			prev.disabled = row.scrollLeft <= 2;
			next.disabled = row.scrollLeft >= row.scrollWidth - row.clientWidth - 2;
		}
		prev.addEventListener( 'click', function () {
			row.scrollBy( { left: -step(), behavior: calm.matches ? 'auto' : 'smooth' } );
		} );
		next.addEventListener( 'click', function () {
			row.scrollBy( { left: step(), behavior: calm.matches ? 'auto' : 'smooth' } );
		} );
		row.addEventListener( 'scroll', sync, { passive: true } );
		window.addEventListener( 'resize', sync );
		sync();
	} );

	// Header.astro's phone menu. WordPress's navigation block opens and closes it; tailwind.css makes it Astro's card
	// under the bar. Two things of Header.astro's script are added here: under 640px the phone pill and the main
	// button, which leave the bar there, are at the foot of the open menu (a copy, made once, so WordPress counts
	// them among the menu's links for the keyboard); and a tap on a link closes the menu, also a link to a part of
	// the same page.
	document.querySelectorAll( '.wpbun-volt-header' ).forEach( function ( header ) {
		var content = header.querySelector( '.wpbun-volt-nav .wp-block-navigation__responsive-container-content' );
		var close = header.querySelector( '.wpbun-volt-nav .wp-block-navigation__responsive-container-close' );
		if ( ! content || ! close ) {
			return;
		}
		var extra = el( 'div', 'wpbun-volt-menu-extra' );
		[ '.wpbun-volt-actions .wpbun-volt-phone', '.wpbun-volt-actions .wp-block-buttons' ].forEach( function ( selector ) {
			var part = header.querySelector( selector );
			if ( part ) {
				var copy = part.cloneNode( true );
				copy.classList.remove( 'hidden', 'sm:flex', 'sm:block' );
				// The copy is not the text the owner edits: Edit with AI and inline editing mark the original
				// (data-wpbun-*), and a second, hidden element with the same key came first in the page and took
				// the click. The copy keeps the look and the link, not the marks.
				[ copy ].concat( Array.prototype.slice.call( copy.querySelectorAll( '*' ) ) ).forEach( function ( node ) {
					Array.prototype.slice.call( node.attributes ).forEach( function ( attr ) {
						if ( 0 === attr.name.indexOf( 'data-wpbun-' ) || 'contenteditable' === attr.name ) {
							node.removeAttribute( attr.name );
						}
					} );
				} );
				extra.appendChild( copy );
			}
		} );
		if ( extra.firstChild ) {
			content.appendChild( extra );
		}
		content.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( 'a' ) && content.closest( '.is-menu-open' ) ) {
				close.click();
			}
		} );
		// The card is part of the page, as in Astro: the page still scrolls while it is open (WordPress locks the
		// page under its full-screen sheet), and once it closes the focus goes back to the menu button, which was
		// hidden while the close button stood in its place.
		var sheet = content.closest( '.wp-block-navigation__responsive-container' );
		var opener = header.querySelector( '.wpbun-volt-nav .wp-block-navigation__responsive-container-open' );
		var wasOpen = false;
		new window.MutationObserver( function () {
			var isOpen = sheet.classList.contains( 'is-menu-open' );
			if ( isOpen ) {
				window.setTimeout( function () {
					document.documentElement.classList.remove( 'has-modal-open' );
				}, 0 );
			} else if ( wasOpen && opener && ( document.activeElement === document.body || sheet.contains( document.activeElement ) ) ) {
				opener.focus();
			}
			wasOpen = isOpen;
		} ).observe( sheet, { attributes: true, attributeFilter: [ 'class' ] } );
	} );
} )();
