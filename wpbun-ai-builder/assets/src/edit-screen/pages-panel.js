	function pagesPanel() {
		var view = nav.level === 'pages' ? pagesLevel() : pageLevel();
		view.addEventListener( 'keydown', navKeys );
		view.setAttribute( 'data-level', nav.level );
		return view;
	}

	/** Level one: the pages of the site, the parts every page shares, and the blog. */
	/** One page in the list of pages: its row, its menu, and under the blog page the ways to the posts. */
	function pageRow( page, blog ) {
		var active = page.id === state.post;
		var item = el( 'li', {}, [
			el( 'div', { class: 'wea-rowwrap' + ( active ? ' is-active' : '' ) }, [
				el( 'a', {
					class: 'wea-row',
					href: config.screen + '&post=' + encodeURIComponent( page.id ),
					'aria-current': active ? 'page' : null,
					'data-focus': 'page-' + page.id,
					onclick: function ( event ) {
						// The page shows in the preview and the panel moves on to its sections.
						event.preventDefault();
						if ( active ) {
							navLevel( 'page' );
						} else {
							openPage( page.id );
						}
					},
				}, [
					icon( page.home ? 'home' : ( page.blog ? 'penLine' : 'fileText' ) ),
					// Two lines, as a section row: the name, then where it is (or "Home page") and how many sections it has.
					el( 'span', { class: 'wea-row__text' }, [
						el( 'span', { class: 'wea-row__label', text: page.title } ),
						el( 'span', { class: 'wea-row__hint' }, [
							page.home ? __( 'Home page', D ) : ( page.path ? '/' + page.path : '' ),
							page.blog ? ' · ' + sprintf( /* translators: %d: number of posts. */ _n( '%d post', '%d posts', blog.posts || 0, D ), blog.posts || 0 ) : null,
							! page.blog && typeof page.sections === 'number' ? el( 'span', { class: 'wea-row__sections', text: ' · ' + sprintf( /* translators: %d: number of sections. */ _n( '%d section', '%d sections', page.sections, D ), page.sections ) } ) : null,
						] ),
					] ),
					page.status === 'publish' ? badge( __( 'Live', D ), 'success' ) : badge( __( 'Draft', D ) ),
					icon( 'chevronRight' ),
				] ),
				el( 'span', { class: 'wea-row__tools' }, [ pageMenu( page ) ] ),
			] ),
		] );
		if ( page.blog ) {
			// The page WordPress fills with the posts: where to manage them, and a way to ask for a new one.
			item.appendChild( el( 'ul', { class: 'wea-subrows' }, [
				el( 'li', {}, [ el( 'a', { class: 'wea-row', href: config.posts, target: '_blank', rel: 'noopener' }, [ __( 'Manage posts in WordPress', D ), icon( 'external', 14 ) ] ) ] ),
				el( 'li', {}, [ el( 'button', {
					type: 'button',
					class: 'wea-row',
					text: __( 'Write a post', D ),
					onclick: function () {
						showPanel( 'chat' );
						ui.input.value = __( 'Write a blog post about ', D );
						grow();
						ui.input.focus();
					},
				} ) ] ),
			] ) );
		}
		return item;
	}

	/** The header and the footer are on every page: picking one asks the AI about it. */
	function sharedPartRows() {
		return [ [ 'header', __( 'Header', D ), 'panelTop' ], [ 'footer', __( 'Footer', D ), 'panelBottom' ] ].map( function ( part ) {
			var first = parts[ part[ 0 ] ] && parts[ part[ 0 ] ].sections ? parts[ part[ 0 ] ].sections[ 0 ] : null;
			return first ? el( 'li', {}, [ el( 'div', { class: 'wea-rowwrap' }, [ el( 'button', {
				type: 'button',
				class: 'wea-row',
				'data-focus': 'part-' + part[ 0 ],
				title: sprintf( /* translators: %s: Header or Footer. */ __( 'Ask the AI about the %s', D ), part[ 1 ].toLowerCase() ),
				onclick: function () {
					pickSection( part[ 0 ], first, part[ 1 ] );
				},
			}, [ icon( part[ 2 ] ), el( 'span', { class: 'wea-row__label', text: part[ 1 ] } ) ] ) ] ) ] ) : null;
		} ).filter( Boolean );
	}

	function blogInset() {
		var why = actionBlock();
		return el( 'div', { class: 'wea-inset' }, [
			el( 'div', { class: 'wea-inset__main' }, [
				el( 'p', { class: 'wea-inset__title', text: __( 'Blog', D ) } ),
				el( 'p', { class: 'wea-inset__text', text: __( 'Adds a Blog page that lists your posts and puts it in the menu.', D ) } ),
			] ),
			button( __( 'Set up the blog', D ), { onclick: setUpBlog, disabled: why !== '', title: why || null, 'data-focus': 'blog-setup' } ),
		] );
	}

	function pagesLevel() {
		var pages = orderedPages().filter( function ( page ) {
			return ! isPost( page );
		} );
		var blog = state.blog || {};
		var rows = pages.map( function ( page ) {
			return pageRow( page, blog );
		} );
		var body = [ pages.length ? el( 'ul', { class: 'wea-rows wea-rows--pages' }, rows ) : emptyState( 'fileText', __( 'No pages yet', D ), __( 'Build your website first under WPBun AI Builder.', D ) ) ];
		var shared = sharedPartRows();
		if ( shared.length ) {
			body.push( el( 'h3', { class: 'wea-group', text: __( 'On every page', D ) } ) );
			body.push( el( 'ul', { class: 'wea-rows wea-rows--parts' }, shared ) );
		}
		if ( ! blog.page && blog.can_setup && pages.length ) {
			body.push( blogInset() );
		}
		return panelFrame(
			__( 'Pages', D ),
			'',
			body,
			[ button( __( 'Add a page', D ), { onclick: addPage, disabled: ! state.connected, title: state.connected ? null : __( 'Connect your WPBun account to add a page with AI.', D ) }, 'plus' ) ]
		);
	}

	/** What a section holds, in a few words: "5 texts · 1 picture". */
	function sectionHint( section ) {
		var texts = ( section.texts || [] ).length;
		var images = ( section.images || [] ).length;
		var out = [];
		if ( texts ) {
			out.push( sprintf( /* translators: %d: number of texts. */ _n( '%d text', '%d texts', texts, D ), texts ) );
		}
		if ( images ) {
			out.push( sprintf( /* translators: %d: number of pictures. */ _n( '%d picture', '%d pictures', images, D ), images ) );
		}
		return out.join( ' · ' );
	}

	/** The section of the page as it is in the preview. */
	function sectionNode( ref ) {
		var doc = frameDoc();
		try {
			return doc ? doc.querySelector( '[data-wpbun-target="page"][data-wpbun-kind="section"][data-wpbun-ref="' + window.CSS.escape( ref ) + '"]' ) : null;
		} catch ( e ) {
			return null;
		}
	}

	/** A click on a section of the list: the preview goes to it and shows which one it is. */
	function showSection( section ) {
		nav.selected = section.ref;
		nav.inView = section.ref;
		var node = sectionNode( section.ref );
		if ( node ) {
			node.scrollIntoView( { block: 'start', behavior: 'smooth' } );
			node.classList.add( 'wpbun-nav-flash' );
			window.setTimeout( function () {
				node.classList.remove( 'wpbun-nav-flash' );
			}, 1600 );
		}
		renderSide();
	}

	/** While the preview scrolls: which section is at the top of what it shows. The list marks that row. */
	function spySections() {
		var doc = frameDoc();
		if ( ! doc || ! doc.defaultView || ! outline || ! outline.sections ) {
			return;
		}
		var line = doc.defaultView.innerHeight * 0.3;
		var found = null;
		outline.sections.forEach( function ( section ) {
			var node = sectionNode( section.ref );
			if ( node && node.getBoundingClientRect().top <= line ) {
				found = section.ref;
			}
		} );
		if ( ! found && outline.sections[ 0 ] ) {
			found = outline.sections[ 0 ].ref;
		}
		if ( found === nav.inView ) {
			return;
		}
		nav.inView = found;
		if ( ui.side && panel === 'pages' && nav.level === 'page' ) {
			Array.prototype.forEach.call( ui.side.querySelectorAll( 'ol.wea-rows > li' ), function ( row ) {
				var on = row.getAttribute( 'data-ref' ) === found;
				row.classList.toggle( 'is-inview', on );
				if ( on ) {
					row.setAttribute( 'aria-current', 'true' );
				} else {
					row.removeAttribute( 'aria-current' );
				}
			} );
		}
	}

	/** Level two: the page open in the preview, and only its sections. */
	/** One section of the open page: its row, the tools that move and remove it, and "Ask AI" when it is chosen. */
	function sectionRow( section, index, count, why ) {
		var tool = function ( iconName, label, off, onclick, focus ) {
			return iconButton( iconName, label, { class: 'wea-iconbtn--small', disabled: off || why !== '', title: off ? label : ( why || label ), onclick: onclick, 'data-focus': focus } );
		};
		var chosen = nav.selected === section.ref;
		var hint = sectionHint( section );
		return el( 'li', { class: 'wea-rowwrap' + ( chosen ? ' is-selected' : '' ) + ( nav.inView === section.ref ? ' is-inview' : '' ), 'data-ref': section.ref, 'aria-current': nav.inView === section.ref ? 'true' : null }, [
			el( 'button', {
				type: 'button',
				class: 'wea-row',
				'data-focus': 'section-' + section.ref,
				'aria-pressed': chosen ? 'true' : 'false',
				title: __( 'Show this section in the preview', D ),
				onclick: function () {
					showSection( section );
				},
			}, [
				el( 'span', { class: 'wea-row__num', text: String( index + 1 ) } ),
				el( 'span', { class: 'wea-row__text' }, [ el( 'span', { class: 'wea-row__label', text: section.name } ), hint ? el( 'span', { class: 'wea-row__hint', text: hint } ) : null ] ),
			] ),
			el( 'span', { class: 'wea-row__tools' }, [
				tool( 'arrowUp', sprintf( /* translators: %s: section name. */ __( 'Move %s up', D ), section.name ), index === 0, function () {
					moveSection( index, -1 );
				}, 'up-' + section.ref ),
				tool( 'arrowDown', sprintf( /* translators: %s: section name. */ __( 'Move %s down', D ), section.name ), index === count - 1, function () {
					moveSection( index, 1 );
				}, 'down-' + section.ref ),
				tool( 'trash', sprintf( /* translators: %s: section name. */ __( 'Remove %s', D ), section.name ), count < 2, function () {
					removeSection( section );
				}, 'remove-' + section.ref ),
			] ),
			chosen ? el( 'div', { class: 'wea-row__more' }, [ button( __( 'Ask AI about this section', D ), {
				'data-focus': 'ask-' + section.ref,
				onclick: function () {
					pickSection( 'page', section );
				},
			}, 'railChat' ) ] ) : null,
		] );
	}

	function pageLevel() {
		var sections = outline && outline.sections ? outline.sections : [];
		var why = actionBlock();
		var body = [];
		var open = ( state.pages || [] ).filter( function ( page ) {
			return page.id === state.post;
		} )[ 0 ];
		if ( ! outline ) {
			body.push( emptyState( 'rows', __( 'The sections could not be read', D ), __( 'Reload this screen and try again.', D ) ) );
		} else if ( sections.length === 0 ) {
			body.push( emptyState( 'rows', __( 'No sections yet', D ), __( 'Add one from your design below, or ask the AI to build this page.', D ) ) );
		} else {
			body.push( el( 'ol', { class: 'wea-rows', 'aria-label': sprintf( /* translators: %s: page title. */ __( 'Sections of %s', D ), state.title ) }, sections.map( function ( section, index ) {
				return sectionRow( section, index, sections.length, why );
			} ) ) );
		}
		return el( 'section', { class: 'wea-panel', 'aria-label': state.title }, [
			el( 'div', { class: 'wea-panel__head wea-panel__head--page' }, [
				iconButton( 'arrowLeft', __( 'Back to the pages', D ), {
					class: 'wea-iconbtn--small',
					'data-focus': 'nav-back',
					onclick: function () {
						navLevel( 'pages', '[data-focus="page-' + state.post + '"]' );
					},
				} ),
				el( 'h2', { class: 'wea-panel__title', tabindex: '-1', title: state.title, text: state.title } ),
				state.live ? null : badge( __( 'Draft', D ) ),
				open ? pageMenu( open, true ) : null,
			] ),
			notice ? el( 'div', { class: 'wea-panel__notice' }, [ noticeBox() ] ) : null,
			el( 'div', { class: 'wea-panel__body' }, body ),
			outline ? el( 'div', { class: 'wea-panel__foot' }, [ button( __( 'Add a section', D ), { onclick: addSection, disabled: why !== '', title: why || null }, 'plus' ) ] ) : null,
		] );
	}

	function setUpBlog() {
		dialog( {
			title: __( 'Set up the blog?', D ),
			text: __( 'This makes a Blog page that lists your posts and adds it to the menu. You can take it back from History.', D ),
			confirm: __( 'Set up the blog', D ),
			onConfirm: function () {
				return act( [ { do: 'setup_blog' } ] );
			},
		} );
	}

	function addPage() {
		var name = el( 'input', { class: 'wea-input', type: 'text', id: 'wea-new-page-name', maxlength: '80', placeholder: __( 'Our story', D ), 'data-autofocus': true } );
		var notes = el( 'textarea', { class: 'wea-textarea', id: 'wea-new-page-notes', rows: '3', maxlength: '500', placeholder: __( 'A short story about the business and a photo of the team.', D ) } );
		var inMenu = true;
		var menu = el( 'button', {
			type: 'button',
			class: 'wea-switch',
			role: 'switch',
			'aria-checked': 'true',
			'aria-labelledby': 'wea-new-page-menu',
			onclick: function () {
				inMenu = ! inMenu;
				menu.setAttribute( 'aria-checked', inMenu ? 'true' : 'false' );
			},
		}, [ el( 'span', { class: 'wea-switch__track', 'aria-hidden': 'true' } ) ] );
		dialog( {
			title: __( 'Add a page', D ),
			text: __( 'The AI builds it as a draft and you can open it here when it is done.', D ),
			confirm: __( 'Add page', D ),
			body: el( 'div', { class: 'wea-form' }, [
				el( 'label', { class: 'wea-field', for: 'wea-new-page-name' }, [ el( 'span', { class: 'wea-field__label', text: __( 'Page name', D ) } ), name ] ),
				el( 'label', { class: 'wea-field', for: 'wea-new-page-notes' }, [ el( 'span', { class: 'wea-field__label', text: __( 'What should be on it?', D ) } ), notes ] ),
				el( 'div', { class: 'wea-setting' }, [
					el( 'div', { class: 'wea-setting__main' }, [
						el( 'p', { class: 'wea-setting__title', id: 'wea-new-page-menu', text: __( 'Show in the menu', D ) } ),
						el( 'p', { class: 'wea-setting__text', text: __( 'Visitors find the page in the main menu.', D ) } ),
					] ),
					menu,
				] ),
			] ),
			onConfirm: function ( fail ) {
				var title = name.value.trim();
				if ( title === '' ) {
					fail( __( 'Give the page a name.', D ) );
					name.focus();
					return false;
				}
				var why = sendBlock();
				if ( why ) {
					fail( why );
					return false;
				}
				var text = sprintf( /* translators: %s: page name. */ __( 'Add a new page called "%s".', D ), title );
				if ( notes.value.trim() !== '' ) {
					text += ' ' + sprintf( /* translators: %s: what the customer wants on the page. */ __( 'On it: %s', D ), notes.value.trim() );
				}
				text += ' ' + ( inMenu ? __( 'Add it to the menu.', D ) : __( 'Do not add it to the menu.', D ) );
				window.setTimeout( function () {
					showPanel( 'chat' );
					send( text );
				}, 0 );
				return true;
			},
		} );
	}

