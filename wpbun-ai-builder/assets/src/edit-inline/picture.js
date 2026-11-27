	function hidePicture() {
		if ( shot ) {
			shot.host.remove();
			shot = null;
		}
	}

	function placePicture() {
		if ( ! shot ) {
			return;
		}
		var box = shot.el.getBoundingClientRect();
		var wide = document.documentElement.clientWidth || window.innerWidth;
		var top = box.top + 8;
		top = Math.max( 8, Math.min( top, window.innerHeight - 48 ) );
		var left = Math.max( 8, Math.min( box.left + 8, wide - 48 ) );
		shot.host.style.setProperty( 'left', Math.round( left ) + 'px', 'important' );
		shot.host.style.setProperty( 'top', Math.round( top ) + 'px', 'important' );
		shot.host.style.setProperty( 'visibility', box.bottom < 0 || box.top > window.innerHeight ? 'hidden' : 'visible', 'important' );
	}

	function showPicture( marked ) {
		hidePicture();
		var box = document.createElement( 'div' );
		box.id = 'wpbun-inline-picture';
		[ [ 'all', 'initial' ], [ 'position', 'fixed' ], [ 'z-index', '2147483646' ], [ 'left', '0' ], [ 'top', '0' ] ].forEach( function ( pair ) {
			box.style.setProperty( pair[ 0 ], pair[ 1 ], 'important' );
		} );
		var root = box.attachShadow( { mode: 'open' } );
		var style = document.createElement( 'style' );
		style.textContent = BAR_CSS;
		root.appendChild( style );
		var strip = document.createElement( 'div' );
		strip.className = 'bar';
		strip.setAttribute( 'role', 'toolbar' );
		strip.setAttribute( 'aria-label', word( 'toolbar' ) );
		var row = document.createElement( 'div' );
		row.className = 'row tools';
		var ask = button( 'ai', word( 'ask_ai' ), word( 'ask_ai' ), 'icon' );
		ask.classList.add( 'ai' );
		row.appendChild( ask );
		strip.appendChild( row );
		root.appendChild( strip );
		[ 'mousedown', 'mouseup', 'pointerdown', 'pointerup' ].forEach( function ( name ) {
			strip.addEventListener( name, function ( event ) {
				event.stopPropagation();
			} );
		} );
		strip.addEventListener( 'click', function ( event ) {
			event.stopPropagation();
			var asked = { type: 'wpbun-inline:ask-ai', ref: marked.getAttribute( 'data-wpbun-ref' ), slot: marked.getAttribute( 'data-wpbun-target' ), label: marked.getAttribute( 'data-wpbun-label' ) || '' };
			hidePicture();
			tell( asked );
		} );
		strip.addEventListener( 'keydown', function ( event ) {
			event.stopPropagation();
			if ( event.key === 'Escape' ) {
				hidePicture();
			}
		} );
		document.documentElement.appendChild( box );
		shot = { host: box, el: marked };
		placePicture();
	}

	window.addEventListener( 'scroll', placePicture, true );
	window.addEventListener( 'resize', placePicture );

