/*
 * Typing over texts in the preview of "Edit with AI".
 *
 * Loaded only inside the preview (a page opened with ?wpbun_edit_preview=1 by a signed-in user who may edit it, see
 * class-wpbun-ai-builder-edit-preview.php), and it does nothing unless that page sits in the iframe of the wp-admin
 * screen. The screen switches it on and off and asks it to save:
 *
 *   screen -> preview   { type: 'wpbun-inline:mode', on: true|false }
 *                       { type: 'wpbun-inline:save' }
 *                       { type: 'wpbun-inline:discard' }
 *   preview -> screen   { type: 'wpbun-inline:ready', editable: 12 }
 *   preview -> screen   { type: 'wpbun-inline:ask-ai', ref, slot, label }   "Edit with AI" of the toolbar: put this text in the chat
 *   preview -> screen   { type: 'wpbun-inline:open', href }        Ctrl or Cmd with a click on a link: follow it
 *                       { type: 'wpbun-inline:dirty', count: 2, editing: true }
 *                       { type: 'wpbun-inline:saved', version: 't…', count: 2, changes: [ … ] }
 *                       { type: 'wpbun-inline:error', message: '…' }
 *
 * Messages are only taken from the parent window and only from wp-admin's origin, and only sent to that origin.
 *
 * A text is edited as it is STORED, not as it is drawn: on the first click its drawn HTML is swapped for the block's
 * stored words (the page hands them over in window.wpbunInline.texts), because WordPress curls quotes and may
 * change other things when it draws. What is sent back is that element's HTML; the server keeps text, the formatting
 * the block already had, and bold, italic and links (class-wpbun-ai-builder-edit-inline.php).
 *
 * While a text is edited a small toolbar floats above it: Bold, Italic, Link (Cmd/Ctrl+B, +I, +K). It lives in a
 * shadow root, so the site's styles do not reach it and its styles do not reach the site. Formatting is done on a
 * plain list of the text's characters (read, change, write), not with document.execCommand. A button has no bold or
 * italic: its Link control changes where the button itself leads, sent as `href` next to its label.
 */
( function () {
	'use strict';

	var cfg = window.wpbunInline;
	if ( ! cfg || ! cfg.parent || window.parent === window ) {
		return;
	}

	var on = false;
	var saving = false;
	var active = null;
	// One record per text that was clicked into: element => { el, slot, ref, drawn, stored, was, breaks, dirty, can },
	// and for a button: href (where it leads now), hrefStored, hrefDrawn.
	var records = new Map();
	var note = null;
	var noteTimer = 0;
	var plain = ( function () {
		var probe = document.createElement( 'div' );
		try {
			probe.contentEditable = 'plaintext-only';
		} catch ( e ) {
			return false;
		}
		return probe.contentEditable === 'plaintext-only';
	}() );

	// Sentences of the toolbar. The page may hand over translations in cfg.strings; these are the defaults.
	var words = {
		toolbar: 'Text formatting',
		bold: 'Bold',
		italic: 'Italic',
		link: 'Link',
		button_link: 'Button link',
		address: 'Address',
		apply: 'Apply',
		remove_link: 'Remove link',
		back: 'Back',
		select_first: 'Select the words to link first.',
		bad_address: 'Use an address that starts with https://, /, #, mailto: or tel:.',
		no_address: 'Type an address first.',
		open_link_mac: 'To open this link, hold Cmd and click it.',
		open_link_other: 'To open this link, hold Ctrl and click it.',
		ask_ai: 'Edit with AI',
	};

	function word( key ) {
		return ( cfg.strings && typeof cfg.strings[ key ] === 'string' && cfg.strings[ key ] ) || words[ key ];
	}

	// How a link is followed, said once in a visit: a short line at the foot of the preview, away from the text.
	function tellLink() {
		try {
			if ( window.sessionStorage.getItem( 'wpbun-inline-told-link' ) ) {
				return;
			}
			window.sessionStorage.setItem( 'wpbun-inline-told-link', '1' );
		} catch ( e ) {
			if ( tellLink.told ) {
				return;
			}
		}
		tellLink.told = true;
		say( word( /Mac|iPhone|iPad/.test( navigator.platform || '' ) ? 'open_link_mac' : 'open_link_other' ), null, null );
	}

	function tell( message ) {
		window.parent.postMessage( message, cfg.parent );
	}

