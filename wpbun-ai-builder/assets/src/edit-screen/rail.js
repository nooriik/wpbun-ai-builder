	// ------------------------------------------------------------------ the rail and the panels

	function showPanel( name ) {
		if ( name === 'preview' ) {
			ui.body.setAttribute( 'data-show', 'preview' );
		} else {
			ui.body.setAttribute( 'data-show', 'panel' );
			panel = name;
			if ( name !== 'chat' ) {
				notice = null;
			}
		}
		Array.prototype.forEach.call( ui.rail.querySelectorAll( '.wea-rail__btn' ), function ( item ) {
			var key = item.getAttribute( 'data-panel' );
			var on = name === 'preview' ? key === 'preview' : key === panel;
			if ( on ) {
				item.setAttribute( 'aria-current', 'page' );
			} else {
				item.removeAttribute( 'aria-current' );
			}
		} );
		ui.chat.hidden = panel !== 'chat';
		ui.side.hidden = panel === 'chat' || panel === 'seo';
		ui.seo.hidden = panel !== 'seo';
		mountSeo( panel === 'seo' );
		if ( name === 'history' ) {
			// Asked again each time it is opened: the page may have been changed in WordPress in the meantime.
			loadHistory().then( function () {
				if ( panel === 'history' ) {
					renderSide();
				}
			} );
		}
		if ( openMenu ) {
			openMenu.close( false );
		}
		renderSide();
		if ( name === 'chat' ) {
			ui.input.focus();
		} else if ( name !== 'preview' ) {
			var title = ( name === 'seo' ? ui.seo : ui.side ).querySelector( '.wea-panel__title' );
			if ( title ) {
				title.focus();
			}
		}
	}

	var seoMounted = false;

	/**
	 * The SEO panel is a module of its own (assets/edit-seo.js, window.wpbunEditSeo). The screen gives it a place,
	 * the page and the theme, and takes it away when another panel opens. A page switch loads the screen anew.
	 */
	function mountSeo( on ) {
		var module = window.wpbunEditSeo;
		if ( ! module || on === seoMounted ) {
			return;
		}
		seoMounted = on;
		try {
			if ( ! on ) {
				module.unmount();
				ui.seo.textContent = '';
				return;
			}
			module.mount( ui.seo, {
				post: state.post,
				restBase: config.rest,
				nonce: config.nonce,
				theme: dark ? 'dark' : 'light',
				onSaved: function () {
					loadHistory();
					afterChange( __( 'SEO saved', D ) );
				},
				onAskAi: function ( message ) {
					showPanel( 'chat' );
					ui.input.value = String( message || '' );
					grow();
					renderComposer();
					ui.input.focus();
				},
			} );
		} catch ( e ) {
			seoMounted = false;
			ui.seo.textContent = '';
			ui.seo.appendChild( emptyState( 'alert', __( 'The SEO panel did not open', D ), __( 'Reload this screen and try again.', D ) ) );
		}
	}

	function buildRail() {
		ui.dot = el( 'span', { class: 'wea-rail__dot', hidden: true, 'aria-hidden': 'true' } );
		return el( 'nav', { class: 'wea-rail', 'aria-label': __( 'Workspace', D ) }, PANELS.filter( function ( item ) {
			// A panel that comes from a module is only there when the module is.
			return ! item.module || ( window[ item.module ] && typeof window[ item.module ].mount === 'function' );
		} ).map( function ( item ) {
			return el( 'span', { class: 'wea-rail__item' + ( item.narrow ? ' wea-rail__item--narrow' : '' ) }, [
				el( 'button', {
					type: 'button',
					class: 'wea-rail__btn',
					'data-panel': item.key,
					'aria-label': item.label,
					'aria-current': item.key === 'chat' ? 'page' : null,
					onclick: function () {
						showPanel( item.key );
					},
				}, [ icon( item.icon, 20 ) ] ),
				el( 'span', { class: 'wea-rail__tip', role: 'tooltip', text: item.label } ),
				item.key === 'chat' ? ui.dot : null,
			] );
		} ) );
	}

	/** The line a panel shows after a change made by hand (the app's inline Alert): what was done, and Undo. */
	function noticeBox() {
		return el( 'div', { class: 'wea-banner wea-banner--' + ( notice.error ? 'error' : 'success' ), role: notice.error ? 'alert' : 'status' }, [
			icon( notice.error ? 'xCircle' : 'checkCircle' ),
			el( 'span', { class: 'wea-banner__text', text: notice.text } ),
			notice.turn ? button( __( 'Undo', D ), {
				disabled: acting || busy,
				onclick: function () {
					undoTurn( notice.turn );
				},
			} ) : null,
		] );
	}

	function panelFrame( title, sub, body, foot ) {
		return el( 'section', { class: 'wea-panel', 'aria-label': title }, [
			el( 'div', { class: 'wea-panel__head' }, [
				el( 'h2', { class: 'wea-panel__title', tabindex: '-1', text: title } ),
				sub ? el( 'p', { class: 'wea-panel__sub', text: sub } ) : null,
			] ),
			notice ? el( 'div', { class: 'wea-panel__notice' }, [ noticeBox() ] ) : null,
			el( 'div', { class: 'wea-panel__body' }, body ),
			foot ? el( 'div', { class: 'wea-panel__foot' }, foot ) : null,
		] );
	}

	function emptyState( iconName, title, text, action ) {
		return el( 'div', { class: 'wea-empty' }, [ icon( iconName, 48 ), el( 'p', { class: 'wea-empty__title', text: title } ), el( 'p', { class: 'wea-empty__text', text: text } ), action || null ] );
	}

	function renderSide() {
		if ( ! ui.side || panel === 'chat' || panel === 'seo' ) {
			return;
		}
		var keep = ui.side.querySelector( '.wea-panel__body' );
		var scroll = keep ? keep.scrollTop : 0;
		var focused = document.activeElement && ui.side.contains( document.activeElement ) ? document.activeElement.getAttribute( 'data-focus' ) : null;
		var view = panel === 'pages' ? pagesPanel() : historyPanel();
		ui.side.textContent = '';
		ui.side.appendChild( view );
		var body = ui.side.querySelector( '.wea-panel__body' );
		if ( body ) {
			body.scrollTop = scroll;
		}
		if ( focused ) {
			var again = ui.side.querySelector( '[data-focus="' + focused + '"]' );
			if ( again && ! again.disabled ) {
				again.focus();
			}
		}
	}

	/** Why a direct action cannot run right now; empty when it can. */
	function actionBlock() {
		if ( inline.dirty > 0 ) {
			return __( 'Save or discard your unsaved text changes first.', D );
		}
		if ( busy ) {
			return __( 'The AI is working. Wait for its reply.', D );
		}
		return acting ? __( 'One change is being saved.', D ) : '';
	}

