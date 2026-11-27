	// ---- Pages

	var openMenu = null; // The one popup menu that is open: { close }.

	/**
	 * The "more" button of a row and its popup menu (the app's ActionMenu). `items`: { label, icon, onclick | href,
	 * danger }. The menu is drawn on top of everything, right-aligned under the button.
	 */
	function actionMenu( label, items, focusKey ) {
		var a = { label: label, items: items, open: null };
		a.trigger = iconButton( 'more', label, { class: 'wea-iconbtn--small', 'aria-haspopup': 'menu', 'aria-expanded': 'false', 'data-focus': focusKey } );
		a.close = function ( back ) {
			actionMenuClose( a, back );
		};
		a.keys = function ( event ) {
			actionMenuKey( a, event );
		};
		a.trigger.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			event.stopPropagation();
			if ( openMenu ) {
				var mine = openMenu.trigger === a.trigger;
				openMenu.close();
				if ( mine ) {
					return;
				}
			}
			actionMenuOpen( a );
		} );
		return a.trigger;
	}

	function actionMenuItem( a, item ) {
		var attrs = { class: 'wea-menu__item' + ( item.danger ? ' wea-menu__item--danger' : '' ), role: 'menuitem', tabindex: '-1' };
		if ( item.href ) {
			attrs.href = item.href;
			if ( ! item.same ) {
				attrs.target = '_blank';
				attrs.rel = 'noopener';
			}
		} else {
			attrs.type = 'button';
		}
		var node = el( item.href ? 'a' : 'button', attrs, [ icon( item.icon ), item.label ] );
		node.addEventListener( 'click', function () {
			a.close( false );
			if ( item.onclick ) {
				item.onclick();
			}
		} );
		return node;
	}

	function actionMenuClose( a, back ) {
		a.menu.remove();
		a.trigger.setAttribute( 'aria-expanded', 'false' );
		uiPicker.forget( a.open );
		document.removeEventListener( 'keydown', a.keys, true );
		openMenu = null;
		if ( back !== false && document.contains( a.trigger ) ) {
			a.trigger.focus();
		}
	}

	function actionMenuKey( a, e ) {
		var list = Array.prototype.slice.call( a.menu.children );
		var at = list.indexOf( document.activeElement );
		if ( e.key === 'Escape' || e.key === 'Tab' ) {
			e.stopPropagation();
			if ( e.key === 'Escape' ) {
				e.preventDefault();
			}
			a.close();
		} else if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Home' || e.key === 'End' ) {
			e.preventDefault();
			var next = e.key === 'Home' ? 0 : ( e.key === 'End' ? list.length - 1 : uiPicker.step( at, list.length, e.key === 'ArrowDown' ) );
			list[ next ].focus();
		}
	}

	/** The menu is drawn on top of everything, right-aligned under the button, or over it near the bottom. */
	function actionMenuOpen( a ) {
		a.menu = el( 'div', { class: 'wea-menu', role: 'menu', 'aria-label': a.label }, a.items.map( function ( item ) {
			return actionMenuItem( a, item );
		} ) );
		a.open = uiPicker.panel( a.menu, a.trigger, function () {
			a.close( false );
		} );
		root.appendChild( a.menu );
		var box = a.trigger.getBoundingClientRect();
		var size = a.menu.getBoundingClientRect();
		var top = box.bottom + 4;
		if ( top + size.height > window.innerHeight - 8 ) {
			top = Math.max( 8, box.top - size.height - 4 );
		}
		a.menu.style.top = top + 'px';
		a.menu.style.left = Math.max( 8, Math.min( box.right - size.width, window.innerWidth - size.width - 8 ) ) + 'px';
		a.trigger.setAttribute( 'aria-expanded', 'true' );
		uiPicker.listen( a.open );
		document.addEventListener( 'keydown', a.keys, true );
		openMenu = { close: a.close, trigger: a.trigger };
		a.menu.firstChild.focus();
	}

	/** One change to a page made by hand (POST /edit/page): rename, publish, draft, home, trash. */
	function pageAction( what, page, title ) {
		if ( actionBlock() ) {
			return Promise.resolve( { error: actionBlock() } );
		}
		acting = true;
		renderSide();
		return wp.apiFetch( { path: NS + '/edit/page', method: 'POST', data: { post: page.id, do: what, title: title, open: state.post } } ).then( function ( answer ) {
			acting = false;
			if ( what === 'trash' && page.id === state.post ) {
				// The open page is gone: go to the home page, or the first page there is.
				var left = ( state.pages || [] ).filter( function ( other ) {
					return other.id !== page.id && ! isPost( other );
				} );
				var home = left.filter( function ( other ) {
					return other.home;
				} )[ 0 ] || left[ 0 ];
				window.location.href = home ? config.screen + '&post=' + encodeURIComponent( home.id ) : config.back;
				return {};
			}
			if ( answer.state ) {
				state = answer.state;
			}
			if ( Array.isArray( answer.versions ) ) {
				history.versions = answer.versions;
				history.elsewhere = Array.isArray( answer.edited_elsewhere ) ? answer.edited_elsewhere : [];
				history.loaded = true;
			}
			notice = { text: answer.change, turn: answer.turn || null };
			speak( answer.change );
			renderHeader();
			renderMessages();
			renderSide();
			if ( page.id === state.post || what === 'home' ) {
				updatedAt = Date.now();
				reloadPreview( true );
				setStatus( answer.change, 'ok' );
			}
			return {};
		} ).catch( function ( error ) {
			acting = false;
			renderSide();
			return { error: errorText( error, __( 'That was not saved. Reload this screen and try again.', D ) ) };
		} );
	}

	function renamePage( page ) {
		var name = el( 'input', { class: 'wea-input', type: 'text', id: 'wea-rename-page', maxlength: '200', value: page.title, 'data-autofocus': true } );
		dialog( {
			title: __( 'Rename this page', D ),
			confirm: __( 'Rename', D ),
			body: el( 'label', { class: 'wea-field', for: 'wea-rename-page' }, [ el( 'span', { class: 'wea-field__label', text: __( 'Page name', D ) } ), name ] ),
			onConfirm: function ( fail ) {
				if ( name.value.trim() === '' ) {
					fail( __( 'Give the page a name.', D ) );
					name.focus();
					return false;
				}
				return pageAction( 'rename', page, name.value.trim() );
			},
		} );
		name.select();
	}

	/** Asks before one change to a page, then makes it. `words`: title, text, confirm, and tone for a dangerous one. */
	function askPageAction( what, page, words ) {
		dialog( {
			title: words.title,
			text: words.text,
			confirm: words.confirm,
			tone: words.tone,
			onConfirm: function () {
				return pageAction( what, page );
			},
		} );
	}

	function pageMenu( page, editor ) {
		var live = page.status === 'publish';
		var can = page.can || {};
		var items = [ { label: __( 'Open in a new tab', D ), icon: 'external', href: page.link } ];
		if ( editor && can.edit && state.edit ) {
			items.push( { label: __( 'Open in the block editor', D ), icon: 'pencil', href: state.edit, same: true } );
		}
		if ( can.edit ) {
			items.push( { label: __( 'Rename', D ), icon: 'type', onclick: function () {
				renamePage( page );
			} } );
		}
		if ( state.may && state.may.home && ! page.home && ! page.blog && live ) {
			items.push( { label: __( 'Set as home page', D ), icon: 'home', onclick: function () {
				askPageAction( 'home', page, {
					title: sprintf( /* translators: %s: page name. */ __( 'Make "%s" the home page?', D ), page.title ),
					text: __( 'Visitors who open your address see this page first.', D ),
					confirm: __( 'Set as home page', D ),
				} );
			} } );
		}
		if ( can.publish && ! live ) {
			items.push( { label: __( 'Publish', D ), icon: 'globe', onclick: function () {
				askPageAction( 'publish', page, {
					title: sprintf( /* translators: %s: page name. */ __( 'Publish "%s"?', D ), page.title ),
					text: __( 'Visitors can see the page as soon as it is published.', D ),
					confirm: __( 'Publish', D ),
				} );
			} } );
		}
		if ( can.publish && live && ! page.home && ! page.blog ) {
			items.push( { label: __( 'Move to draft', D ), icon: 'eyeOff', onclick: function () {
				askPageAction( 'draft', page, {
					title: sprintf( /* translators: %s: page name. */ __( 'Move "%s" to draft?', D ), page.title ),
					text: __( 'Visitors can no longer see the page. You can publish it again here.', D ),
					confirm: __( 'Move to draft', D ),
				} );
			} } );
		}
		if ( can.trash && ! page.home && ! page.blog ) {
			items.push( { label: __( 'Move to trash', D ), icon: 'trash', danger: true, onclick: function () {
				askPageAction( 'trash', page, {
					title: sprintf( /* translators: %s: page name. */ __( 'Move "%s" to the trash?', D ), page.title ),
					text: live
						? __( 'The page comes off your site at once. You can put it back from the trash under Pages in WordPress.', D )
						: __( 'You can put it back from the trash under Pages in WordPress.', D ),
					confirm: __( 'Move to trash', D ),
					tone: 'danger',
				} );
			} } );
		}
		return actionMenu( sprintf( /* translators: %s: page name. */ __( 'Actions for %s', D ), page.title ), items, 'menu-' + page.id );
	}

	/*
	 * The navigator of the Pages panel: one list at a time. "pages" is the list of the site's pages; "page" is the
	 * page open in the preview with its sections, and what the panel shows first. `selected` is the section the
	 * customer clicked, `inView` the one the preview is showing (followed while the preview scrolls).
	 */
	var nav = { level: 'page', selected: null, inView: null };
	var NAV_KEY = 'wpbun-edit-ai-panel';

	function navLevel( level, focus ) {
		nav.level = level;
		notice = null;
		renderSide();
		speak( level === 'pages' ? __( 'Pages', D ) : sprintf( /* translators: %s: page title. */ __( 'Sections of %s', D ), state.title ) );
		var to = ui.side.querySelector( focus ) || ui.side.querySelector( '.wea-panel__title' );
		if ( to ) {
			to.focus();
		}
	}

	/** Arrows move through the rows of the list; at a page, Backspace or Alt and Left go back to the pages. */
	function navKeys( event ) {
		var typing = /^(INPUT|TEXTAREA|SELECT)$/.test( event.target.tagName );
		if ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
			if ( typing || ! event.target.classList.contains( 'wea-row' ) ) {
				return;
			}
			var rows = Array.prototype.slice.call( ui.side.querySelectorAll( '.wea-panel__body .wea-row' ) );
			var at = rows.indexOf( event.target );
			var next = rows[ at + ( event.key === 'ArrowDown' ? 1 : -1 ) ];
			if ( next ) {
				event.preventDefault();
				next.focus();
			}
		} else if ( nav.level === 'page' && ! typing && ( event.key === 'Backspace' || ( event.key === 'ArrowLeft' && event.altKey ) ) ) {
			event.preventDefault();
			navLevel( 'pages', '[data-focus="page-' + state.post + '"]' );
		}
	}

	/** The pages as every list shows them: the home page first, then the order set in WordPress. */
	function orderedPages() {
		var set = ( state.pages || [] ).some( function ( page ) {
			return page.home;
		} );
		// No home page chosen in WordPress yet: the page the builder made as the home page (/home) leads.
		var leads = function ( page ) {
			return page.home || ( ! set && page.path === 'home' ) ? 1 : 0;
		};
		return ( state.pages || [] ).map( function ( page, at ) {
			return { page: page, at: at };
		} ).sort( function ( a, b ) {
			var first = leads( b.page ) - leads( a.page );
			return first || ( ( a.page.order || 0 ) - ( b.page.order || 0 ) ) || ( a.at - b.at );
		} ).map( function ( one ) {
			return one.page;
		} );
	}

