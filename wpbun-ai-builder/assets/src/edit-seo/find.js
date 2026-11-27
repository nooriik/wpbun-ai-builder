	// ------------------------------------------------------------------ the page picker: chips and a search

	// p: { id, list (the draft's array of ids, changed in place), locked, found, active, timer, chips, results, input }.
	// The rest of the panel is not drawn again while typing; state.names holds the title of each id.

	function findChips( p ) {
		p.chips.textContent = '';
		p.list.forEach( function ( pageId ) {
			var name = state.names[ pageId ] ? state.names[ pageId ].title : 'Page ' + pageId;
			p.chips.appendChild( h( 'li', { class: 'wes-chip' }, [
				h( 'span', { class: 'wes-chip__name', text: name } ),
				p.locked ? null : h( 'button', { type: 'button', class: 'wes-chip__remove', 'aria-label': 'Remove ' + name, text: '×', onclick: function () {
					p.list.splice( p.list.indexOf( pageId ), 1 );
					findChips( p );
					drawFoot();
					p.input.focus();
				} } )
			] ) );
		} );
		p.chips.hidden = ! p.list.length;
	}

	function findClose( p ) {
		p.results.hidden = true;
		p.input.setAttribute( 'aria-expanded', 'false' );
		p.input.removeAttribute( 'aria-activedescendant' );
		p.active = -1;
	}

	function findMark( p, at ) {
		p.active = at;
		Array.prototype.forEach.call( p.results.children, function ( node, n ) {
			node.classList.toggle( 'is-active', n === at );
		} );
		if ( p.results.children[ at ] ) {
			p.input.setAttribute( 'aria-activedescendant', p.results.children[ at ].id );
			p.results.children[ at ].scrollIntoView( { block: 'nearest' } );
		}
	}

	function findAdd( p, page ) {
		state.names[ page.id ] = page;
		if ( p.list.indexOf( page.id ) === -1 ) {
			p.list.push( page.id );
		}
		p.input.value = '';
		findClose( p );
		findChips( p );
		drawFoot();
	}

	function findOption( p, page, at ) {
		return h( 'li', { class: 'wea-picker__option', role: 'option', id: p.id + '-o' + at, 'aria-selected': 'false', onmousedown: function ( event ) {
			event.preventDefault();
			findAdd( p, page );
		}, onmousemove: function () {
			if ( p.active !== at ) {
				findMark( p, at );
			}
		} }, [ h( 'span', { class: 'wea-picker__name', text: page.title } ), h( 'span', { class: 'wes-find__kind', text: page.type } ) ] );
	}

	function findResults( p, text ) {
		p.results.textContent = '';
		p.found = p.found.filter( function ( page ) {
			return p.list.indexOf( page.id ) === -1;
		} );
		if ( ! p.found.length ) {
			p.results.appendChild( h( 'li', { class: 'wea-picker__option wes-find__none', role: 'option', 'aria-disabled': 'true', id: p.id + '-none', text: 'No page or post is called "' + text + '".' } ) );
		}
		p.found.forEach( function ( page, at ) {
			p.results.appendChild( findOption( p, page, at ) );
		} );
		p.results.hidden = false;
		p.input.setAttribute( 'aria-expanded', 'true' );
		p.active = -1;
	}

	function findSearch( p ) {
		var text = p.input.value.trim();
		window.clearTimeout( p.timer );
		if ( ! text ) {
			findClose( p );
			return;
		}
		p.timer = window.setTimeout( function () {
			api( 'GET', '/seo/find?search=' + encodeURIComponent( text ) ).then( function ( data ) {
				if ( p.input.value.trim() === text && document.contains( p.input ) ) {
					p.found = data.pages || [];
					findResults( p, text );
				}
			}, function () {} );
		}, 200 );
	}

	function findKey( p, event ) {
		var down = event.key === 'ArrowDown';
		if ( down || event.key === 'ArrowUp' ) {
			if ( ! p.results.hidden && p.found.length ) {
				event.preventDefault();
				findMark( p, uiPicker.step( p.active < 0 ? ( down ? -1 : 0 ) : p.active, p.found.length, down ) );
			}
		} else if ( event.key === 'Enter' ) {
			event.preventDefault();
			if ( p.active >= 0 && p.found[ p.active ] ) {
				findAdd( p, p.found[ p.active ] );
			}
		} else if ( event.key === 'Escape' && ! p.results.hidden ) {
			event.preventDefault();
			event.stopPropagation();
			findClose( p );
		} else if ( event.key === 'Backspace' && ! p.input.value && p.list.length && ! p.locked ) {
			p.list.pop();
			findChips( p );
			drawFoot();
		}
	}

	/** Pages and posts as chips, and a search that adds one. `list` is the draft's array of ids. */
	function pagePicker( label, list, locked, key ) {
		var id = 'wes-find-' + ( ++pickers );
		var p = { id: id, list: list, locked: locked, found: [], active: -1, timer: 0 };
		p.chips = h( 'ul', { class: 'wes-chips', 'aria-label': label } );
		p.results = h( 'ul', { class: 'wea-picker__list wes-find__list', role: 'listbox', id: id + '-list', 'aria-label': 'Pages found', hidden: true } );
		p.input = h( 'input', { class: 'wea-input', type: 'text', id: id, role: 'combobox', 'aria-autocomplete': 'list', 'aria-expanded': 'false', 'aria-controls': id + '-list', placeholder: 'Search pages and posts', readOnly: locked, autocomplete: 'off', 'data-wes': key + '-search' } );
		p.input.addEventListener( 'input', function () {
			findSearch( p );
		} );
		p.input.addEventListener( 'blur', function () {
			findClose( p );
		} );
		p.input.addEventListener( 'keydown', function ( event ) {
			findKey( p, event );
		} );
		findChips( p );
		return h( 'div', { class: 'wea-field wes-field wes-find' }, [
			h( 'label', { class: 'wea-field__label', for: id, text: label } ),
			p.chips,
			h( 'div', { class: 'wes-find__box' }, [ p.input, p.results ] )
		] );
	}
