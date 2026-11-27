// ---------------------------------------------------------------------- ui/theme: the dark or the light screen

var uiTheme = ( function () {
	/** Draws a screen dark or light: data-theme on its root, and `<bodyClass>-dark` or `-light` on the body. */
	function apply( root, bodyClass, theme ) {
		root.setAttribute( 'data-theme', theme );
		document.body.classList.toggle( bodyClass + '-dark', theme === 'dark' );
		document.body.classList.toggle( bodyClass + '-light', theme === 'light' );
	}

	/** The theme this browser kept under a key, or `fallback` (also where nothing may be kept). */
	function stored( key, fallback ) {
		try {
			var kept = window.localStorage.getItem( key );
			return kept === 'dark' || kept === 'light' ? kept : fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	function store( key, theme ) {
		try {
			window.localStorage.setItem( key, theme );
		} catch ( e ) {
			// Nothing may be kept: the choice lasts for this visit.
		}
	}

	return { apply: apply, stored: stored, store: store };
} )();

