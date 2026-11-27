/*
 * The SEO panel of Edit with AI. Plain JavaScript, no build step, no packages.
 *
 *   window.wpbunEditSeo.mount( container, { post, restBase, nonce, theme, onSaved, onAskAi } )
 *   window.wpbunEditSeo.unmount()
 *   window.wpbunEditSeo.setTheme( 'dark' | 'light' )
 *   window.wpbunEditSeo.dirty()          true while there are changes that are not saved
 *
 *   post      the id of the page or post that is open
 *   restBase  the address of the plugin's REST routes, ".../wp-json/wpbun-ai-builder/v1" (the ?rest_route= form works too)
 *   nonce     the WordPress REST nonce (wp_create_nonce( 'wp_rest' ))
 *   theme     'dark' (default) or 'light'
 *   layout    'tabs' (default: Page, Check and Site at the top) or 'sidebar' (the SEO screen of wp-admin: no tabs; the
 *             screen's own menu opens one section, see frame.js SECTION_TAB and tab-site.js SITE_SECTIONS)
 *   section   with layout 'sidebar': overview, titles, business, pages, terms, pictures or sitemap
 *   onSaved   called after a save with { kind: 'page' | 'site', version, changed }, so the screen can reload the
 *             preview and its History
 *   onAskAi   called with a message for the chat when the person presses "Ask AI to fix"
 *
 * The parts are the screen's own (assets/edit-screen.css, docs round-5-edit-screen.md): .wea-panel__head,
 * .wea-panel__title, .wea-panel__body, .wea-panel__foot, .wea-field, .wea-input, .wea-textarea, .wea-btn, .wea-seg,
 * .wea-switch, .wea-badge, .wea-banner, .wea-picker, .wea-group. There is no browser <select>: a native list cannot
 * be drawn dark. What only this panel has (the search result, the shared card, the check) is in assets/edit-seo.css.
 *
 * Unsaved changes survive an unmount and a mount of the same page (the screen mounts again when the theme changes).
 * The routes: includes/seo/class-wpbun-ai-builder-seo-rest.php.
 */
( function () {
	'use strict';

	var state = null;
	// What was typed and not saved when the panel was taken away: { post, draft, siteDraft, picked, sitePicked, tab }.
	var kept = null;
	var pickers = 0;

	// An element: h( 'p', { class: 'x', text: 'Hi', onclick: fn }, children ). These four are set on the node itself.
	var h = uiDom.builder( [ 'value', 'checked', 'disabled', 'readOnly' ] );

	// The two drawings the controls need: the arrow of a dropdown and the tick on what is chosen.
	function glyph( path ) {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		svg.setAttribute( 'width', '16' );
		svg.setAttribute( 'height', '16' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'stroke', 'currentColor' );
		svg.setAttribute( 'stroke-width', '2' );
		svg.setAttribute( 'stroke-linecap', 'round' );
		svg.setAttribute( 'stroke-linejoin', 'round' );
		svg.setAttribute( 'aria-hidden', 'true' );
		var line = document.createElementNS( ns, 'path' );
		line.setAttribute( 'd', path );
		svg.appendChild( line );
		return svg;
	}

