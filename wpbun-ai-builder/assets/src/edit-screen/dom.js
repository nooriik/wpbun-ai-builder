	// ------------------------------------------------------------------ small helpers

	// An element: el( 'p', { class: 'x', text: 'Hi', onclick: fn }, [ children ] ).
	var el = uiDom.builder();

	/** A circle as a path. */
	function ring( cx, cy, r ) {
		return 'M' + ( cx - r ) + ' ' + cy + 'a' + r + ' ' + r + ' 0 1 0 ' + ( 2 * r ) + ' 0a' + r + ' ' + r + ' 0 1 0 ' + ( -2 * r ) + ' 0z';
	}

	/** A dot of an ellipsis. */
	function dot( cx, cy ) {
		return ring( cx, cy, 1 );
	}

	/** A rectangle with round corners as a path. */
	function box( x, y, w, h, r ) {
		return 'M' + ( x + r ) + ' ' + y + 'h' + ( w - 2 * r ) + 'a' + r + ' ' + r + ' 0 0 1 ' + r + ' ' + r + 'v' + ( h - 2 * r ) + 'a' + r + ' ' + r + ' 0 0 1 ' + ( -r ) + ' ' + r +
			'h' + ( 2 * r - w ) + 'a' + r + ' ' + r + ' 0 0 1 ' + ( -r ) + ' ' + ( -r ) + 'v' + ( 2 * r - h ) + 'a' + r + ' ' + r + ' 0 0 1 ' + r + ' ' + ( -r ) + 'z';
	}

	// The shapes of the lucide icons the WPBun app uses, drawn here so nothing is loaded from elsewhere.
	var BOX = 'M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z';
	var RING = 'M12 2a10 10 0 1 0 0 20a10 10 0 1 0 0-20z';
	var SHEET = 'M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z';
	var ICONS = {
		sparkles: [ 'M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z', 'M20 3v4', 'M22 5h-4', 'M4 17v2', 'M5 18H3' ],
		fileText: [ SHEET, 'M14 2v4a2 2 0 0 0 2 2h4', 'M10 9H8', 'M16 13H8', 'M16 17H8' ],
		filePlus: [ SHEET, 'M14 2v4a2 2 0 0 0 2 2h4', 'M9 15h6', 'M12 18v-6' ],
		rows: [ BOX, 'M21 9H3', 'M21 15H3' ],
		penLine: [ 'M12 20h9', 'M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z' ],
		pencil: [ 'M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z', 'm15 5 4 4' ],
		clock: [ RING, 'M12 6v6l4 2' ],
		monitor: [ 'M4 3h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z', 'M8 21h8', 'M12 17v4' ],
		tablet: [ 'M6 2h12a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z', 'M12 18h.01' ],
		phone: [ 'M7 2h10a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z', 'M12 18h.01' ],
		external: [ 'M15 3h6v6', 'M10 14 21 3', 'M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6' ],
		pick: [ 'M14 4.1 12 6', 'm5.1 8-2.9-.8', 'm6 12-1.9 2', 'M7.2 2.2 8 5.1', 'M9.037 9.69a.498.498 0 0 1 .653-.653l11 4.5a.5.5 0 0 1-.074.949l-4.349 1.041a1 1 0 0 0-.74.739l-1.04 4.35a.5.5 0 0 1-.95.074z' ],
		reload: [ 'M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8', 'M21 3v5h-5', 'M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16', 'M8 16H3v5' ],
		close: [ 'M18 6 6 18', 'm6 6 12 12' ],
		check: [ 'M20 6 9 17l-5-5' ],
		checkCircle: [ RING, 'm9 12 2 2 4-4' ],
		alert: [ 'm21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3', 'M12 9v4', 'M12 17h.01' ],
		chevronRight: [ 'm9 18 6-6-6-6' ],
		chevronDown: [ 'm6 9 6 6 6-6' ],
		chevronUp: [ 'm18 15-6-6-6 6' ],
		arrowUp: [ 'm5 12 7-7 7 7', 'M12 19V5' ],
		arrowDown: [ 'M12 5v14', 'm19 12-7 7-7-7' ],
		arrowLeft: [ 'm12 19-7-7 7-7', 'M19 12H5' ],
		move: [ 'm21 16-4 4-4-4', 'M17 20V4', 'm3 8 4-4 4 4', 'M7 4v16' ],
		trash: [ 'M3 6h18', 'M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6', 'M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2', 'M10 11v6', 'M14 11v6' ],
		plus: [ 'M5 12h14', 'M12 5v14' ],
		restore: [ 'M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8', 'M3 3v5h5' ],
		undo: [ 'M9 14 4 9l5-5', 'M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11' ],
		copy: [ 'M10 8h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H10a2 2 0 0 1-2-2V10a2 2 0 0 1 2-2z', 'M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2' ],
		loader: [ 'M21 12a9 9 0 1 1-6.219-8.56' ],
		panelRight: [ BOX, 'M15 3v18' ],
		panelTop: [ BOX, 'M3 9h18' ],
		panelBottom: [ BOX, 'M3 15h18' ],
		user: [ 'M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2', 'M12 3a4 4 0 1 0 0 8a4 4 0 1 0 0-8z' ],
		type: [ 'M4 7V4h16v3', 'M9 20h6', 'M12 4v16' ],
		image: [ BOX, 'M9 7a2 2 0 1 0 0 4a2 2 0 1 0 0-4z', 'm21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21' ],
		menu: [ 'M4 12h16', 'M4 6h16', 'M4 18h16' ],
		more: [ dot( 12, 5 ), dot( 12, 12 ), dot( 12, 19 ) ],
		home: [ 'M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8', 'M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z' ],
		globe: [ RING, 'M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20', 'M2 12h20' ],
		eyeOff: [ 'M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49', 'M14.084 14.158a3 3 0 0 1-4.242-4.242', 'M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143', 'm2 2 20 20' ],
		diff: [ 'M12 3v14', 'M5 10h14', 'M5 21h14' ],
		xCircle: [ RING, 'm15 9-6 6', 'm9 9 6 6' ],
	};

	/*
	 * The icons of the rail: original drawings for this screen, not taken from an icon set. One 24 pixel grid, one
	 * stroke of 1.75 with round ends, the same optical size, drawn in the current colour, made to read at 20 pixels.
	 *   Chat      a speech bubble with two lines of a message
	 *   Preview   a browser window
	 *   Pages     a sheet in front of a second one
	 *   History   a line through three moments, each with its entry
	 *   SEO       a search result (its title and one line) under a magnifying glass
	 */
	var RAIL_STROKE = '1.75';
	var RAIL = {
		railChat: [ 'M6 4.5h12a2.5 2.5 0 0 1 2.5 2.5v7a2.5 2.5 0 0 1-2.5 2.5h-6.2L7.5 20v-3.5H6A2.5 2.5 0 0 1 3.5 14V7A2.5 2.5 0 0 1 6 4.5z', 'M8 9h8', 'M8 12.5h5' ],
		railPreview: [ box( 3.5, 4.5, 17, 15, 2.5 ), 'M3.5 9h17', 'M6.5 6.75h.01', 'M9 6.75h.01' ],
		railPages: [ box( 8, 7.5, 12.5, 13, 2.5 ), 'M16 4.5H6.5A2.5 2.5 0 0 0 4 7v10.5', 'M11.5 12.5h5.5', 'M11.5 16h3.5' ],
		railSeo: [ ring( 10.5, 10.5, 6.25 ), 'M15 15l5 5', 'M8 9.25h5', 'M8 12h3' ],
		railHistory: [ ring( 6, 6, 1.75 ), ring( 6, 12, 1.75 ), ring( 6, 18, 1.75 ), 'M6 7.75v2.5', 'M6 13.75v2.5', 'M11 6h8.5', 'M11 12h6', 'M11 18h8.5' ],
	};

	function icon( name, size ) {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		var px = String( size || 16 );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'width', px );
		svg.setAttribute( 'height', px );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'stroke', 'currentColor' );
		svg.setAttribute( 'stroke-width', RAIL[ name ] ? RAIL_STROKE : ( size >= 40 ? '1' : '2' ) );
		svg.setAttribute( 'stroke-linecap', 'round' );
		svg.setAttribute( 'stroke-linejoin', 'round' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		if ( name === 'loader' ) {
			svg.setAttribute( 'class', 'wea-spin' );
		}
		( ICONS[ name ] || RAIL[ name ] || [] ).forEach( function ( d ) {
			var path = document.createElementNS( ns, 'path' );
			path.setAttribute( 'd', d );
			svg.appendChild( path );
		} );
		return svg;
	}

	var bunnies = 0;

	/** The AI's avatar: the bunny of the WPBun app. While the AI works a ring turns around it and it blinks. */
	function bunny( size, working ) {
		var id = 'wea-bunny-' + ( ++bunnies );
		var wrap = el( 'span', { class: 'wea-bunny' + ( working ? ' wea-bunny--working' : '' ), 'aria-hidden': 'true', style: 'width:' + size + 'px;height:' + size + 'px' } );
		var disc = el( 'span', { class: 'wea-bunny__disc' } );
		var fill = 'url(#' + id + ')';
		// Static markup with no outside input: the same drawing as BunnyAvatar.jsx.
		disc.innerHTML = '<svg viewBox="0 0 32 32" focusable="false"><defs><linearGradient id="' + id + '" x1="4" y1="2" x2="28" y2="30" gradientUnits="userSpaceOnUse">' +
			'<stop offset="0" stop-color="#0057A5"/><stop offset="0.55" stop-color="#7c3aed"/><stop offset="1" stop-color="#ec4899"/></linearGradient></defs>' +
			'<g class="wea-bunny__ear"><rect x="8.6" y="3" width="5.2" height="13" rx="2.6" fill="' + fill + '" transform="rotate(-14 11.2 15)"/>' +
			'<rect x="10.3" y="5.6" width="1.8" height="7.4" rx="0.9" fill="#ffffff" opacity="0.55" transform="rotate(-14 11.2 15)"/></g>' +
			'<rect x="18.2" y="3" width="5.2" height="13" rx="2.6" fill="' + fill + '" transform="rotate(14 20.8 15)"/>' +
			'<rect x="19.9" y="5.6" width="1.8" height="7.4" rx="0.9" fill="#ffffff" opacity="0.55" transform="rotate(14 20.8 15)"/>' +
			'<circle cx="16" cy="20.5" r="9.5" fill="' + fill + '"/>' +
			'<g class="wea-bunny__eyes"><circle cx="12.6" cy="19.2" r="1.5" fill="#ffffff"/><circle cx="19.4" cy="19.2" r="1.5" fill="#ffffff"/></g>' +
			'<circle cx="16" cy="22.3" r="1.1" fill="#f59e0b"/>' +
			'<path d="M13.9 24.6 Q16 26.2 18.1 24.6" fill="none" stroke="#ffffff" stroke-width="1.3" stroke-linecap="round"/></svg>';
		wrap.appendChild( disc );
		return wrap;
	}

	function button( label, attrs, iconName ) {
		var given = attrs || {};
		var out = { type: 'button' };
		Object.keys( given ).forEach( function ( name ) {
			out[ name ] = given[ name ];
		} );
		out.class = 'wea-btn wea-btn--' + ( given.variant || 'secondary' ) + ( iconName ? ' wea-btn--icon' : '' ) + ( given.class ? ' ' + given.class : '' );
		delete out.variant;
		if ( given.href ) {
			delete out.type;
		}
		return el( given.href ? 'a' : 'button', out, [ iconName ? icon( iconName ) : null, el( 'span', { class: 'wea-btn__label', text: label } ) ] );
	}

	function iconButton( iconName, label, attrs ) {
		var given = attrs || {};
		var out = { type: 'button', 'aria-label': label, title: label };
		Object.keys( given ).forEach( function ( name ) {
			out[ name ] = given[ name ];
		} );
		out.class = 'wea-iconbtn' + ( given.class ? ' ' + given.class : '' );
		if ( given.href ) {
			delete out.type;
		}
		return el( given.href ? 'a' : 'button', out, [ icon( iconName ) ] );
	}

	function linkButton( label, iconName, onclick, attrs ) {
		var out = { type: 'button', class: 'wea-link', onclick: onclick };
		Object.keys( attrs || {} ).forEach( function ( name ) {
			out[ name ] = attrs[ name ];
		} );
		return el( 'button', out, [ iconName ? icon( iconName, 14 ) : null, label ] );
	}

	function badge( text, tone ) {
		return el( 'span', { class: 'wea-badge wea-badge--' + ( tone || 'neutral' ), text: text } );
	}

