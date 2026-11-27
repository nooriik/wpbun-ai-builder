/*
 * The "WPBun AI Builder" screen in wp-admin: the five steps of the flow, the build that runs one request at a
 * time, and the buttons of the overview (logo and colours, build a page again, undo).
 *
 * Plain JavaScript, no build step and no library. Every sentence comes from PHP (window.wpbunAiBuilderAdmin.strings)
 * and is put on the page as text, never as HTML. The checks here are the same as the server's
 * (class-wpbun-ai-builder-admin-brief.php), so a problem shows on the step where it was typed; the server checks
 * everything again. The browser never sends an instruction: it names a step, a page or an undo entry.
 */
( function () {
	'use strict';

	var cfg = window.wpbunAiBuilderAdmin;
	if ( ! cfg || ! cfg.strings ) {
		return;
	}
	var S = cfg.strings;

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
	var readableOn = uiColour.readableOn;
	var dominantColours = uiColour.dominantColours;
	var initials = uiColour.initials;
	var drawMark = uiColour.drawMark;
