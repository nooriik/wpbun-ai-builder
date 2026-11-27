/*
 * "Edit with AI": the workspace of WPBun's own AI Builder, for a WordPress site. A header (site, page switcher,
 * preview width, Edit text, the ways out), a rail of panels (Chat, Pages, Sections, Posts, History), the chat on the
 * left and the live preview of the site on the right, with a divider that drags.
 *
 * The look and the behaviour follow resources/js/Components/Builder of the WPBun app (the chat bubbles, the bunny,
 * the working line, the step rows, the checkpoint line, the composer, the pick chips, the preview card and its
 * status line). What is different, and what is left out, is in docs/wordpress-builder/round-5-edit-screen.md.
 *
 * Who this script talks to, always this site, never WPBun:
 *   /wpbun-ai-builder/v1/edit/state, /edit/chat, /edit/undo     the chat (one message is one turn)
 *   /wpbun-ai-builder/v1/v2/instructions                        protocol 2, for what needs no AI: reading the
 *                                                               sections, moving, removing and adding one, the blog
 *   /wpbun-ai-builder/v1/edit/history, /edit/history/restore    the versions
 * and to the preview iframe, by window.postMessage, for typing into a text on the page ("wpbun-inline:*").
 *
 * Plain JavaScript on the globals WordPress gives (wp.apiFetch, wp.blocks, wp.blockLibrary, wp.i18n, wp.a11y).
 * No build step.
 */
( function ( wp, config ) {
	'use strict';

	var root = document.getElementById( 'wpbun-edit-ai' );
	if ( ! root || ! wp || ! wp.apiFetch || ! config ) {
		return;
	}
	var __ = wp.i18n && wp.i18n.__ ? wp.i18n.__ : function ( text ) {
		return text;
	};
	var _n = wp.i18n && wp.i18n._n ? wp.i18n._n : function ( one, many, count ) {
		return count === 1 ? one : many;
	};
	var sprintf = wp.i18n && wp.i18n.sprintf ? wp.i18n.sprintf : function ( text ) {
		return text;
	};
	var speak = wp.a11y && wp.a11y.speak ? wp.a11y.speak : function () {};
	var D = 'wpbun-ai-builder';
	var NS = '/wpbun-ai-builder/v1';
	var AI_NAME = __( 'WPBun AI', D );
	var MAX_PICKS = 5;
	var CHAT_MIN = 280;
	var CHAT_MAX = 640;
	var CHAT_DEFAULT = 360;
	var CHAT_KEY = 'wpbun-edit-ai-chat-width';
	var THEME_KEY = 'wpbun-edit-ai-theme';
	// The workspace is drawn at 95%, as the app's is: a little denser than the rest of wp-admin. Dialogs stay full size.
	var UI_SCALE = 0.95;
	var DEVICES = [
		{ key: 'desktop', label: __( 'Desktop', D ), width: 0, icon: 'monitor' },
		{ key: 'tablet', label: __( 'Tablet', D ), width: 820, icon: 'tablet' },
		{ key: 'phone', label: __( 'Phone', D ), width: 390, icon: 'phone' },
	];
	var PANELS = [
		{ key: 'chat', label: __( 'Chat', D ), icon: 'railChat' },
		{ key: 'preview', label: __( 'Preview', D ), icon: 'railPreview', narrow: true },
		{ key: 'pages', label: __( 'Pages', D ), icon: 'railPages' },
		{ key: 'seo', label: __( 'SEO', D ), icon: 'railSeo', module: 'wpbunEditSeo' },
		{ key: 'history', label: __( 'History', D ), icon: 'railHistory' },
	];
	var ORIGIN = ( function () {
		try {
			return new URL( config.home ).origin;
		} catch ( e ) {
			return window.location.origin;
		}
	}() );

	var state = null; // What /edit/state answered for the open page.
	var outline = null; // The sections of the open page (read_page).
	var parts = { header: null, footer: null }; // The outlines of the header and the footer, when this user may change them.
	var site = null; // What read_site answered (the section library, the posts), read when a panel first needs it.
	var history = { loaded: false, available: true, base: NS + '/edit/history', versions: [], elsewhere: [], error: '', open: {} };
	var messages = []; // { role, text, time, picks?, changes?, turn?, undone?, error?, links?, seconds?, retry?, open? }
	var picks = [];
	var busy = false; // The AI is working on a message.
	var acting = false; // A direct action (move, remove, add, restore) is on its way.
	var selecting = false;
	var panel = 'chat';
	var device = 'desktop';
	var inline = { ready: false, on: true, dirty: 0, saving: false };
	var notice = null; // The line on top of a side panel after a direct action: { text, turn?, error? }.
	var updatedAt = 0;
	var dark = true; // The dark editor is the default; the choice is remembered in this browser.
	var ui = {};

