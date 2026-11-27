	// ------------------------------------------------------------------ the frame

	var TABS = [ [ 'page', 'Page' ], [ 'check', 'Check' ], [ 'site', 'Site' ] ];

	// The SEO screen of wp-admin mounts the panel with layout 'sidebar': its own menu (links the server prints)
	// opens one section at a time, and the panel shows only that section's cards. A section reads and saves the
	// data of one tab: Overview the check (with the whole site's score), Pages the page, the rest the site.
	var SECTION_TAB = { overview: 'check', pages: 'page' };

	function sectionTab( section ) {
		return SECTION_TAB[ section ] || 'site';
	}

	function sidebar() {
		return state.layout === 'sidebar';
	}

	/** Whether the data the open tab (or section) shows is there. */
	function tabReady() {
		var site = !! ( state.site && state.summary );
		if ( state.tab === 'page' ) {
			return !! state.page;
		}
		return state.tab === 'check' ? !! state.check && ( ! sidebar() || site ) : site;
	}

	/** The cards of the open tab; in a section, only the section's. */
	function tabCards() {
		if ( state.tab === 'page' ) {
			return pageTab();
		}
		if ( state.tab === 'check' ) {
			return sidebar() ? [ siteSummaryCard( state.site, state.summary ) ].concat( checkTab() ) : checkTab();
		}
		return siteTab( sidebar() ? state.section : '' );
	}

	/** One of the three tabs at the top of the panel. */
	function tabButton( name, label, at ) {
		return h( 'button', { type: 'button', class: 'wea-seg__option', role: 'tab', id: 'wes-tab-' + name, 'aria-controls': 'wes-tabpanel', 'aria-selected': state.tab === name ? 'true' : 'false', tabindex: state.tab === name ? '0' : '-1', 'data-wes': 'tab-' + name, text: label, onclick: function () {
			if ( state.tab !== name ) {
				open( name );
			}
		}, onkeydown: function ( event ) {
			var step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
			if ( step ) {
				event.preventDefault();
				var next = TABS[ ( at + step + TABS.length ) % TABS.length ][ 0 ];
				open( next );
				var button = state.root.querySelector( '[data-wes="tab-' + next + '"]' );
				if ( button ) {
					button.focus();
				}
			}
		} } );
	}

	/** What the open tab shows: its cards, or that it is loading, or the way to try again. */
	function panelBody( ready ) {
		var body = [];
		if ( state.error ) {
			body.push( banner( 'error', state.error, 'error' ) );
		}
		if ( state.notice ) {
			body.push( banner( 'success', state.notice, 'notice' ) );
		}
		if ( ready ) {
			body = body.concat( tabCards() );
		} else if ( ! state.error ) {
			body.push( h( 'p', { class: 'wes-note wes-loading', role: 'status', text: 'Loading…' } ) );
		} else {
			body.push( h( 'div', {}, h( 'button', { type: 'button', class: 'wea-btn wea-btn--secondary', text: 'Try again', onclick: function () {
				open( state.tab );
			} } ) ) );
		}
		return body;
	}

	/** Discard and Save, and the line that says whether there is something to save. */
	function panelButtons( refs ) {
		refs.footState = h( 'span', { class: 'wes-foot__state', 'data-wes': 'state', 'aria-live': 'polite' } );
		refs.discard = h( 'button', { type: 'button', class: 'wea-btn wea-btn--secondary', 'data-wes': 'discard', text: 'Discard', onclick: function () {
			if ( state.tab === 'site' ) {
				state.siteDraft = copy( state.site.settings );
				state.sitePicked = state.site.social_image;
				discardMore();
			} else {
				state.draft = copy( state.page.fields );
				state.picked = state.page.social_image;
				state.preview = state.page.preview;
			}
			state.notice = '';
			state.error = '';
			render();
		} } );
		refs.save = h( 'button', { type: 'button', class: 'wea-btn wea-btn--primary', 'data-wes': 'save', text: 'Save', onclick: function () {
			if ( state.tab === 'site' ) {
				saveSite();
			} else {
				savePage( state.draft, 'save' );
			}
		} } );
	}

	function render() {
		if ( ! state ) {
			return;
		}
		closeMenu();
		var scroll = state.refs && state.refs.body ? state.refs.body.scrollTop : 0;
		var focused = document.activeElement && state.root.contains( document.activeElement ) ? document.activeElement.getAttribute( 'data-wes' ) : null;
		var refs = state.refs = {};
		var root = state.root;
		var ready = tabReady();
		var body = panelBody( ready );
		refs.body = h( 'div', { class: 'wea-panel__body wes-body', role: 'tabpanel', id: 'wes-tabpanel', 'aria-labelledby': 'wes-tab-' + state.tab }, body );
		var foot = null;
		if ( ready && state.tab !== 'check' ) {
			panelButtons( refs );
			foot = h( 'div', { class: 'wea-panel__foot wes-foot' }, [ refs.footState, refs.discard, refs.save ] );
		}
		root.textContent = '';
		if ( sidebar() ) {
			// The screen's menu is the tablist here; the body is a plain region.
			refs.body.removeAttribute( 'role' );
			refs.body.removeAttribute( 'aria-labelledby' );
		} else {
			root.appendChild( h( 'div', { class: 'wea-panel__head wes-head' }, [
				h( 'h2', { class: 'wea-panel__title', tabindex: '-1', text: 'SEO' } ),
				h( 'div', { class: 'wea-seg wes-tabs', role: 'tablist', 'aria-label': 'SEO' }, TABS.map( function ( one, at ) {
					return tabButton( one[ 0 ], one[ 1 ], at );
				} ) )
			] ) );
		}
		root.appendChild( refs.body );
		if ( foot ) {
			root.appendChild( foot );
		}
		if ( ready && state.tab === 'page' ) {
			drawPreview();
			drawCounters();
		}
		drawFoot();
		refs.body.scrollTop = scroll;
		if ( focused ) {
			var again = root.querySelector( '[data-wes="' + focused + '"]' );
			if ( again ) {
				again.focus();
			}
		}
	}

	function beforeUnload( event ) {
		if ( window.wpbunEditSeo.dirty() ) {
			event.preventDefault();
			event.returnValue = '';
		}
	}

	window.wpbunEditSeo = {
		mount: function ( container, options ) {
			this.unmount();
			options = options || {};
			var root = document.createElement( 'div' );
			root.className = 'wpbun-edit-seo';
			root.setAttribute( 'data-theme', options.theme === 'light' ? 'light' : 'dark' );
			container.appendChild( root );
			var post = parseInt( options.post, 10 ) || 0;
			if ( kept && kept.post !== post ) {
				kept = null;
			}
			state = {
				root: root,
				container: container,
				post: post,
				restBase: String( options.restBase || '' ),
				nonce: String( options.nonce || '' ),
				onSaved: typeof options.onSaved === 'function' ? options.onSaved : null,
				onAskAi: typeof options.onAskAi === 'function' ? options.onAskAi : null,
				layout: options.layout === 'sidebar' ? 'sidebar' : 'tabs',
				section: String( options.section || 'overview' ),
				tab: 'page',
				device: 'desktop',
				ticket: 0,
				timer: 0,
				busy: false,
				error: '',
				notice: '',
				refs: {}
			};
			window.addEventListener( 'beforeunload', beforeUnload );
			if ( state.layout === 'sidebar' ) {
				root.setAttribute( 'data-layout', 'sidebar' );
				open( sectionTab( state.section ) );
			} else {
				open( kept && kept.tab ? kept.tab : 'page' );
			}
		},
		unmount: function () {
			if ( ! state ) {
				return;
			}
			closeMenu();
			// Unsaved work is kept for the next mount of the same page (a change of theme mounts again).
			kept = dirtyPage() || dirtySite() ? {
				post: state.post,
				tab: state.tab,
				draft: dirtyPage() ? state.draft : null,
				picked: state.picked,
				siteDraft: dirtySettings() ? state.siteDraft : null,
				sitePicked: state.sitePicked,
				termDrafts: state.site && dirtyTerms() ? state.termDrafts : null,
				altDrafts: state.site && dirtyAlts() ? state.altDrafts : null
			} : null;
			window.clearTimeout( state.timer );
			window.removeEventListener( 'beforeunload', beforeUnload );
			if ( state.root.parentNode ) {
				state.root.parentNode.removeChild( state.root );
			}
			state = null;
		},
		setTheme: function ( theme ) {
			if ( state ) {
				state.root.setAttribute( 'data-theme', theme === 'light' ? 'light' : 'dark' );
			}
		},
		dirty: function () {
			return dirtyPage() || dirtySite() || !! ( kept && ( kept.draft || kept.siteDraft || kept.termDrafts || kept.altDrafts ) );
		}
	};
}() );
