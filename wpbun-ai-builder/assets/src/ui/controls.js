// ---------------------------------------------------------------------- ui/controls: a switch and a segmented control

/*
 * The settings screen and the SEO panel each draw a switch (a button with role switch) and a segmented control
 * (a radio group of buttons) with classes of their own, so each draws its own; how they behave is here.
 */
var uiControls = ( function () {
	/** A switch is pressed: aria-checked turns round. Returns whether it is on now. */
	function flip( button ) {
		var on = button.getAttribute( 'aria-checked' ) !== 'true';
		button.setAttribute( 'aria-checked', on ? 'true' : 'false' );
		return on;
	}

	/** Which way an arrow key moves in a radio group: 1 (right, down), -1 (left, up), 0 for any other key. */
	function arrowStep( key ) {
		return key === 'ArrowRight' || key === 'ArrowDown' ? 1 : key === 'ArrowLeft' || key === 'ArrowUp' ? -1 : 0;
	}

	/** One radio of a group is chosen: it alone is checked, and it alone is a stop of the Tab key. */
	function checkOne( buttons, isChosen ) {
		buttons.forEach( function ( button ) {
			var on = isChosen( button );
			button.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			button.tabIndex = on ? 0 : -1;
		} );
	}

	/** The radio an arrow key goes to from the one at `at`, round the ends. */
	function neighbour( buttons, at, step ) {
		return buttons[ ( at + step + buttons.length ) % buttons.length ];
	}

	return { flip: flip, arrowStep: arrowStep, checkOne: checkOne, neighbour: neighbour };
} )();

