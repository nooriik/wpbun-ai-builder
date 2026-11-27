	// ------------------------------------------------------------------ the header

	/** Paints the screen (always dark since the moon button is gone) and mounts the SEO panel in it. */
	function setTheme( on ) {
		dark = on;
		uiTheme.apply( root, 'wpbun-edit-ai', dark ? 'dark' : 'light' );
		if ( seoMounted ) {
			// The module is told the theme when it is mounted.
			mountSeo( false );
			mountSeo( true );
		}
	}

	function openPage( id ) {
		var why = actionBlock();
		if ( why ) {
			// Unsaved text, or the AI at work: the page stays, and the screen says why.
			notice = { text: why, error: true };
			speak( why );
			setStatus( why, 'error' );
			renderSide();
			return;
		}
		try {
			// The same panel is open again on the page that comes.
			window.sessionStorage.setItem( NAV_KEY, panel === 'pages' ? 'pages' : '' );
		} catch ( e ) {
			// Then the next page starts in the chat.
		}
		window.location.href = config.screen + '&post=' + encodeURIComponent( id );
	}

	/** The groups of the page dropdown: pages, blog posts, and what every page shares. */
	function pageGroups( entry ) {
		var all = orderedPages();
		return [
			{ label: __( 'Pages', D ), options: all.filter( function ( page ) {
				return ! isPost( page );
			} ).map( entry ) },
			{ label: __( 'Blog posts', D ), options: all.filter( isPost ).map( entry ) },
			// What every page shares: picking one asks the AI about it, as in the Pages panel.
			{ label: __( 'Header and Footer', D ), options: [ [ 'header', __( 'Header', D ), 'panelTop' ], [ 'footer', __( 'Footer', D ), 'panelBottom' ] ].filter( function ( part ) {
				return parts[ part[ 0 ] ] && parts[ part[ 0 ] ].sections && parts[ part[ 0 ] ].sections[ 0 ];
			} ).map( function ( part ) {
				return { value: part[ 0 ], label: part[ 1 ], icon: part[ 2 ], badge: '', current: false };
			} ) },
		].filter( function ( group ) {
			return group.options.length;
		} );
	}

	/** What the closed page dropdown shows: the open page, and whether it is live. */
	function pageFace( node ) {
		var open = ( state.pages || [] ).filter( function ( page ) {
			return page.id === state.post;
		} )[ 0 ] || {};
		node.title = state.title || '';
		node.appendChild( icon( open.home ? 'home' : ( open.blog || state.type === 'post' ? 'penLine' : 'fileText' ) ) );
		node.appendChild( el( 'span', { class: 'wea-picker__name', text: state.title || '' } ) );
		if ( open.home ) {
			node.appendChild( el( 'span', { class: 'wea-picker__aside', text: __( 'Home page', D ) } ) );
		}
		node.appendChild( badge( state.live ? __( 'Live', D ) : __( 'Draft', D ), state.live ? 'success' : 'neutral' ) );
	}

	function headerPagePicker() {
		var entry = function ( page ) {
			return {
				value: page.id,
				label: page.title,
				icon: page.home ? 'home' : ( page.blog || isPost( page ) ? 'penLine' : 'fileText' ),
				badge: page.status === 'publish' ? '' : __( 'Draft', D ),
				current: page.id === state.post,
			};
		};
		return picker( {
			label: __( 'Page to edit', D ),
			class: 'wea-top__page',
			search: 8,
			searchLabel: __( 'Search pages', D ),
			width: 320,
			groups: function () {
				return pageGroups( entry );
			},
			face: function ( node ) {
				pageFace( node );
			},
			onPick: function ( value ) {
				if ( value === 'header' || value === 'footer' ) {
					pickSection( value, parts[ value ].sections[ 0 ], value === 'header' ? __( 'Header', D ) : __( 'Footer', D ) );
					return;
				}
				openPage( value );
			},
			foot: { label: __( 'Add a page', D ), icon: 'plus', onclick: function () {
				addPage();
			} },
		} );
	}

	/** The preview widths, as one radio group the arrow keys walk. */
	function headerDevices() {
		return el( 'div', { class: 'wea-seg', role: 'radiogroup', 'aria-label': __( 'Preview width', D ) }, DEVICES.map( function ( one, index ) {
			return el( 'button', {
				type: 'button',
				class: 'wea-seg__option',
				role: 'radio',
				'data-device': one.key,
				'aria-checked': one.key === device ? 'true' : 'false',
				'aria-label': one.label,
				title: one.width ? sprintf( /* translators: 1: device, 2: width in pixels. */ __( '%1$s, %2$d px', D ), one.label, one.width ) : one.label,
				tabindex: one.key === device ? '0' : '-1',
				onclick: function () {
					setDevice( one.key );
				},
				onkeydown: function ( event ) {
					var last = DEVICES.length - 1;
					var step = uiControls.arrowStep( event.key );
					var next = null;
					if ( step ) {
						next = ( index + step + DEVICES.length ) % DEVICES.length;
					} else if ( event.key === 'Home' ) {
						next = 0;
					} else if ( event.key === 'End' ) {
						next = last;
					}
					if ( next === null ) {
						return;
					}
					event.preventDefault();
					setDevice( DEVICES[ next ].key );
					ui.devices.children[ next ].focus();
				},
			}, [ icon( one.icon ), el( 'span', { class: 'wea-seg__label', text: one.label } ) ] );
		} ) );
	}

	/** The bar of unsaved text changes: how many, Save and Discard. */
	function headerUnsaved() {
		ui.unsavedCount = el( 'span', { class: 'wea-unsaved__count', role: 'status' } );
		ui.save = button( __( 'Save', D ), {
			variant: 'primary',
			onclick: function () {
				inline.saving = true;
				renderInline();
				postInline( { type: 'wpbun-inline:save' } );
			},
		} );
		ui.discard = button( __( 'Discard', D ), {
			onclick: function () {
				dialog( {
					title: sprintf( /* translators: %d: number of unsaved changes. */ _n( 'Discard %d unsaved change?', 'Discard %d unsaved changes?', inline.dirty, D ), inline.dirty ),
					text: __( 'The text you typed into the page goes back to what is saved.', D ),
					confirm: __( 'Discard', D ),
					tone: 'danger',
					onConfirm: function () {
						postInline( { type: 'wpbun-inline:discard' } );
						return true;
					},
				} );
			},
		} );
		ui.unsaved = el( 'div', { class: 'wea-unsaved', hidden: true }, [ icon( 'alert' ), ui.unsavedCount, ui.save, ui.discard ] );
	}

	function buildHeader() {
		ui.pageSelect = headerPagePicker();
		// The name of the site leads to its pages, as the first step of a breadcrumb does.
		ui.site = el( 'button', {
			type: 'button',
			class: 'wea-top__site',
			onclick: function () {
				showPanel( 'pages' );
				navLevel( 'pages', '[data-focus="page-' + state.post + '"]' );
			},
		} );
		ui.devices = headerDevices();
		ui.editLink = button( __( 'Block editor', D ), { class: 'wea-btn--collapses', href: '#', title: __( 'Open this page in the block editor', D ) }, 'pencil' );
		ui.viewLink = iconButton( 'external', '', { class: 'wea-iconbtn--outline', href: '#', target: '_blank', rel: 'noopener' } );
		headerUnsaved();
		ui.notices = el( 'div', { class: 'wea-notices' } );
		return el( 'header', { class: 'wea-top' }, [
			el( 'div', { class: 'wea-top__bar' }, [
				el( 'a', { class: 'wea-top__logo', href: config.back, title: __( 'Back to WordPress', D ), 'aria-label': __( 'Back to WordPress', D ) }, [ el( 'img', { src: config.icon, alt: '' } ) ] ),
				el( 'span', { class: 'wea-top__sep', 'aria-hidden': 'true', text: '/' } ),
				ui.site,
				el( 'span', { class: 'wea-top__sep', 'aria-hidden': 'true', text: '/' } ),
				el( 'h1', { class: 'wea-sr', text: __( 'Edit with AI', D ) } ),
				el( 'div', { class: 'wea-top__name' }, [ ui.pageSelect ] ),
				el( 'div', { class: 'wea-top__center' }, [ ui.devices ] ),
				el( 'div', { class: 'wea-top__actions' }, [
					ui.editLink,
					ui.viewLink,
					button( __( 'Back to WordPress', D ), { class: 'wea-btn--collapses', href: config.back, title: __( 'Back to WordPress', D ) }, 'arrowLeft' ),
				] ),
			] ),
			ui.unsaved,
			ui.notices,
		] );
	}

	/** Everything of the header and the preview bar that says which page this is. */
	/** Why the AI is off, and what to do: connect the WPBun account (Pro), or add a Claude key (Settings > AI). */
	function connectNotice() {
		var text = __( 'Ask an administrator to set up AI in WPBun AI Builder > Settings > AI. Pages, Sections, History and text editing work without it.', D );
		var action = null;
		if ( state.connect ) {
			text = __( 'Connect your WPBun account to use AI. Pages, Sections, History and text editing work without it.', D );
			action = button( __( 'Connect WPBun account', D ), { variant: 'primary', href: state.connect, 'data-wea': 'connect' } );
		} else if ( state.key_url ) {
			text = __( 'Add your Claude API key to use AI. Pages, Sections, History and text editing work without it.', D );
			action = button( __( 'Add your Claude key', D ), { variant: 'primary', href: state.key_url, 'data-wea': 'add-key' } );
		}
		return el( 'div', { class: 'wea-notice wea-notice--connect', role: 'status', 'data-wea': 'connect-notice' }, [
			icon( 'alert' ),
			el( 'p', { class: 'wea-notice__text', text: text } ),
			action,
		] );
	}

	function renderHeader() {
		document.title = sprintf( /* translators: %s: page title. */ __( 'Edit with AI: %s', D ), state.title );
		ui.site.textContent = state.site_name;
		ui.site.title = __( 'All pages', D );
		ui.editLink.href = state.edit;
		ui.viewLink.href = state.view;
		var viewLabel = state.live ? __( 'Open the page in a new tab', D ) : __( 'Open the draft in a new tab', D );
		ui.viewLink.title = viewLabel;
		ui.viewLink.setAttribute( 'aria-label', viewLabel );
		ui.path.textContent = pathOf();

		ui.pageSelect.redraw();

		ui.notices.textContent = '';
		if ( ! state.connected ) {
			ui.notices.appendChild( connectNotice() );
		}
		drawStatus();
	}

