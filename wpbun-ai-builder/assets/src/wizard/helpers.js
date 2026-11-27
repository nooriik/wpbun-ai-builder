/**
 * The setup wizard (WPBun_AI_Builder_Wizard_Screen draws every step; this script moves between them).
 *
 *   Welcome -> Template -> Business -> Colours -> Pages -> Build -> Done
 *
 * The build is the builder's own: the answers are posted as one form to wpbun_ai_builder_start, which checks them
 * (Admin_Brief::clean) and answers the steps, then each step runs with wpbun_ai_builder_step. Nothing is faked:
 * every line of the progress list is a request that did that work.
 *
 * The answers and the step are kept on the site for this person (wpbun_ai_builder_wizard_save), so "Exit to
 * WordPress" never loses them and the wizard opens where it was left.
 *
 * No innerHTML anywhere: every node is made with createElement and textContent.
 */
( function () {
	'use strict';

	var cfg = window.wpbunAiBuilderWizard;
	var root = document.getElementById( 'wpbun-wizard' );
	if ( ! cfg || ! cfg.strings || ! root ) {
		return;
	}
	var S = cfg.strings;
	var form = root.querySelector( '[data-form]' );
	var main = root.querySelector( '#wwz-main' );
	var live = root.querySelector( '[data-live]' );
	var formError = root.querySelector( '[data-form-error]' );
	var SVG = 'http://www.w3.org/2000/svg';

	// ------------------------------------------------------------------ small helpers

	var fmt = uiFormat.fmt;
	var el = uiDom.builder();
	var all = uiFields.all;
	var show = uiFields.show;
	var picked = uiFields.picked;
	var field = uiFields.field;
	var value = uiFields.value;
	var normaliseHex = uiColour.normaliseHex;
	var contrast = uiColour.contrast;
	var dominantColours = uiColour.dominantColours;
	var initials = uiColour.initials;
	var drawMark = uiColour.drawMark;
	var trap = uiTrap.trap;

	/** A drawn icon: 24 pixel grid, the current colour. */
	function icon( paths, size ) {
		var svg = document.createElementNS( SVG, 'svg' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'width', String( size || 16 ) );
		svg.setAttribute( 'height', String( size || 16 ) );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		svg.setAttribute( 'class', 'wwz-icon' );
		paths.forEach( function ( d ) {
			var path = document.createElementNS( SVG, 'path' );
			path.setAttribute( 'd', d );
			svg.appendChild( path );
		} );
		return svg;
	}
	var ICONS = {
		check: [ 'M5 12.5l4.5 4.5L19 7.5' ],
		cross: [ 'M7 7l10 10M17 7L7 17' ],
		lock: [ 'M7 10.5h10a2 2 0 0 1 2 2V18a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-5.5a2 2 0 0 1 2-2z', 'M8 10.5V8a4 4 0 0 1 8 0v2.5' ],
		eye: [ 'M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z', 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z' ],
		arrow: [ 'M5 12h14M13 6l6 6-6 6' ],
		external: [ 'M14 4h6v6M20 4l-9 9M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4' ],
	};

	function say( sentence ) {
		live.textContent = '';
		window.setTimeout( function () {
			live.textContent = sentence;
		}, 30 );
	}

