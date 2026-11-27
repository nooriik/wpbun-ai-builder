	// ------------------------------------------------------------------ the Language and Country dropdowns

	var pickers = 0;

	/**
	 * A native select shown as the editor's dropdown (assets/edit-screen.js, picker(): the same classes, so the same
	 * look in light and dark): a button that opens a list with a search field. Click, Enter, Space or an arrow
	 * opens it; typing searches; the arrows, Home and End move; Enter picks; Esc closes and gives the focus back;
	 * Tab closes. The select stays in the form (hidden), so saving and the build read it as before.
	 *
	 * Option groups of the select are shown with their names; an option's data-words are searched as well as its
	 * name. With extra.own, a search that matches no name exactly offers "Use “…”", which keeps the typed words.
	 *
	 * @param {HTMLSelectElement} select      The select.
	 * @param {string}            searchLabel The search field's name.
	 * @param {Object}            [extra]     { own: function ( typed ) returning the option that holds the words }.
	 */
	function dropdown( select, searchLabel, extra ) {
		if ( ! select ) {
			return;
		}
		var d = { select: select, searchLabel: searchLabel, extra: extra, panel: null };
		d.id = 'wwz-picker-' + ( ++pickers );
		d.label = form.querySelector( 'label[for="' + select.id + '"]' );
		d.trigger = el( 'button', 'wea-picker wea-picker--field wwz-picker' );
		d.trigger.type = 'button';
		d.trigger.id = select.id + '-picker';
		d.trigger.setAttribute( 'aria-haspopup', 'listbox' );
		d.trigger.setAttribute( 'aria-expanded', 'false' );
		if ( d.label ) {
			d.label.id = d.label.id || select.id + '-label';
			d.label.setAttribute( 'for', d.trigger.id );
			d.trigger.setAttribute( 'aria-labelledby', d.label.id + ' ' + d.trigger.id );
		}
		if ( select.getAttribute( 'aria-describedby' ) ) {
			d.trigger.setAttribute( 'aria-describedby', select.getAttribute( 'aria-describedby' ) );
		}
		select.hidden = true;
		select.setAttribute( 'aria-hidden', 'true' );
		select.tabIndex = -1;
		select.parentNode.insertBefore( d.trigger, select );

		uiPicker.wireTrigger( d.trigger, function () {
			return Boolean( d.panel );
		}, function () {
			dropdownOpen( d );
		}, function () {
			dropdownClose( d );
		} );
		// A value set from a kept answer, or by the script, shows on the button.
		select.addEventListener( 'change', function () {
			dropdownFace( d );
		} );
		dropdownFace( d );
	}

	function dropdownFace( d ) {
		var option = d.select.options[ d.select.selectedIndex ];
		d.trigger.textContent = '';
		d.trigger.appendChild( el( 'span', 'wea-picker__name', option ? option.textContent : '' ) );
		d.trigger.appendChild( icon( [ 'M6 9l6 6 6-6' ], 16 ) );
	}

	function dropdownClose( d, back ) {
		if ( ! d.panel ) {
			return;
		}
		d.panel.node.remove();
		uiPicker.forget( d.panel );
		d.panel = null;
		d.trigger.setAttribute( 'aria-expanded', 'false' );
		d.trigger.removeAttribute( 'aria-controls' );
		if ( back !== false ) {
			d.trigger.focus();
		}
	}

	/** The options of the select that can be chosen, in its groups: [ { label, options } ]. */
	function dropdownGroups( select ) {
		var groups = [];
		Array.prototype.forEach.call( select.children, function ( child ) {
			if ( child.tagName === 'OPTGROUP' ) {
				groups.push( { label: child.label, options: all( child, 'option' ).filter( function ( option ) {
					return ! option.disabled;
				} ) } );
			} else if ( child.tagName === 'OPTION' && ! child.disabled ) {
				if ( ! groups.length || groups[ groups.length - 1 ].label ) {
					groups.push( { label: '', options: [] } );
				}
				groups[ groups.length - 1 ].options.push( child );
			}
		} );
		return groups;
	}

	/** The list and its search field, in the panel. Sets d.list, d.search and d.keys. */
	function dropdownPanel( d ) {
		d.list = el( 'div', 'wea-picker__list' );
		d.list.id = d.id + '-list';
		d.list.setAttribute( 'role', 'listbox' );
		d.list.setAttribute( 'aria-label', d.label ? d.label.textContent.trim() : d.searchLabel );
		d.search = el( 'input', 'wea-input wea-picker__search' );
		d.search.type = 'text';
		d.search.setAttribute( 'role', 'combobox' );
		d.search.setAttribute( 'aria-expanded', 'true' );
		d.search.setAttribute( 'aria-controls', d.list.id );
		d.search.setAttribute( 'aria-autocomplete', 'list' );
		d.search.setAttribute( 'aria-label', d.searchLabel );
		d.search.placeholder = d.searchLabel;
		d.search.autocomplete = 'off';
		d.search.spellcheck = false;
		if ( d.select.getAttribute( 'data-max' ) ) {
			d.search.maxLength = parseInt( d.select.getAttribute( 'data-max' ), 10 );
		}
		d.keys = d.search;
		var top = el( 'div', 'wea-picker__top' );
		top.appendChild( d.search );
		var node = el( 'div', 'wea-picker__panel wwz-picker__panel' );
		node.appendChild( top );
		node.appendChild( d.list );
		return node;
	}

	function dropdownKey( d, event ) {
		var key = event.key;
		if ( key === 'Escape' ) {
			event.preventDefault();
			event.stopPropagation();
			dropdownClose( d );
		} else if ( key === 'Tab' ) {
			event.preventDefault();
			dropdownClose( d );
		} else if ( key === 'ArrowDown' || key === 'ArrowUp' ) {
			event.preventDefault();
			if ( d.shown.length ) {
				uiPicker.mark( d, uiPicker.step( d.active, d.shown.length, key === 'ArrowDown' ) );
			}
		} else if ( ( key === 'Home' || key === 'End' ) && event.ctrlKey && d.shown.length ) {
			event.preventDefault();
			uiPicker.mark( d, key === 'Home' ? 0 : d.shown.length - 1 );
		} else if ( key === 'Enter' ) {
			event.preventDefault();
			if ( d.shown[ d.active ] ) {
				dropdownPick( d, d.shown[ d.active ] );
			}
		}
	}

	function dropdownOpen( d ) {
		d.groups = dropdownGroups( d.select );
		var node = dropdownPanel( d );
		d.shown = [];
		d.active = -1;
		node.addEventListener( 'keydown', function ( event ) {
			dropdownKey( d, event );
		} );
		d.search.addEventListener( 'input', function () {
			dropdownDraw( d );
		} );
		d.panel = uiPicker.panel( node, d.trigger, function () {
			dropdownClose( d, false );
		} );
		root.appendChild( node );
		dropdownDraw( d );
		uiPicker.place( node, d.trigger, 240, 360 );
		d.trigger.setAttribute( 'aria-expanded', 'true' );
		d.trigger.setAttribute( 'aria-controls', d.list.id );
		uiPicker.listen( d.panel );
		d.search.focus();
		if ( d.shown[ d.active ] ) {
			d.shown[ d.active ].node.scrollIntoView( { block: 'nearest' } );
		}
	}

	function dropdownPick( d, item ) {
		dropdownClose( d );
		var option = item.own ? d.extra.own( item.own ) : item.option;
		if ( item.own || d.select.value !== option.value ) {
			d.select.value = option.value;
			d.select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		dropdownFace( d );
	}

	function dropdownAddRow( d, box, text, option, own ) {
		var row = el( 'div', 'wea-picker__option' );
		row.id = d.id + '-o' + d.shown.length;
		row.setAttribute( 'role', 'option' );
		row.setAttribute( 'aria-selected', option && option.value === d.select.value ? 'true' : 'false' );
		row.appendChild( el( 'span', 'wea-picker__name', text ) );
		var check = el( 'span', 'wea-picker__check' );
		check.setAttribute( 'aria-hidden', 'true' );
		check.appendChild( icon( ICONS.check, 16 ) );
		row.appendChild( check );
		uiPicker.addRow( d, { node: row, option: option, own: own || '' }, function ( item ) {
			dropdownPick( d, item );
		} );
		box.appendChild( row );
	}

	/**
	 * The options of one group that the typed words find, the best first: names that start with the words, then
	 * words that start a name, then the rest. `found.exact` turns true when a name is exactly what was typed.
	 */
	function dropdownMatches( group, query, found ) {
		var words = query === '' ? [] : query.split( ' ' );
		var rows = [];
		group.options.forEach( function ( option, index ) {
			var text = option.textContent.trim();
			var names = fold( option.getAttribute( 'data-words' ) || text );
			var rank = 0;
			if ( query !== '' ) {
				if ( ! words.every( function ( word ) {
					return names.indexOf( word ) !== -1;
				} ) && option.value.toLowerCase() !== query ) {
					return;
				}
				rank = names.indexOf( query ) === 0 ? 0 : words.every( function ( word ) {
					return ( ' ' + names ).indexOf( ' ' + word ) !== -1;
				} ) ? 1 : 2;
				found.exact = found.exact || names.split( ' / ' ).indexOf( query ) !== -1;
			}
			rows.push( { option: option, text: text, rank: rank, index: index } );
		} );
		return rows.sort( function ( a, b ) {
			return a.rank - b.rank || a.index - b.index;
		} );
	}

	/** Where the rows of a group go: the list, or a box with the group's name. */
	function dropdownGroupBox( d, group, g ) {
		if ( ! group.label ) {
			return d.list;
		}
		var box = el( 'div', 'wea-picker__group' );
		box.setAttribute( 'role', 'group' );
		var name = el( 'p', 'wea-picker__label', group.label );
		name.id = d.id + '-g' + g;
		box.setAttribute( 'aria-labelledby', name.id );
		box.appendChild( name );
		d.list.appendChild( box );
		return box;
	}

	function dropdownDraw( d ) {
		var typed = d.search.value.replace( /\s+/g, ' ' ).trim();
		var query = fold( typed );
		var found = { exact: false };
		d.list.textContent = '';
		d.shown = [];
		d.groups.forEach( function ( group, g ) {
			var rows = dropdownMatches( group, query, found );
			if ( ! rows.length ) {
				return;
			}
			var box = dropdownGroupBox( d, group, g );
			rows.forEach( function ( row ) {
				dropdownAddRow( d, box, row.text, row.option );
			} );
		} );
		if ( d.extra && d.extra.own && typed !== '' && ! found.exact ) {
			dropdownAddRow( d, d.list, fmt( S.businessUse, typed ), null, typed );
		}
		if ( ! d.shown.length ) {
			d.list.appendChild( el( 'p', 'wea-picker__none', S.nothingFound ) );
		}
		var current = -1;
		d.shown.forEach( function ( item, at ) {
			if ( item.option && item.option.value === d.select.value ) {
				current = at;
			}
		} );
		uiPicker.mark( d, query === '' && current !== -1 ? current : ( d.shown.length ? 0 : -1 ) );
	}

	dropdown( kindSelect, S.searchKinds, { own: ownKind } );
	dropdown( field( form, 'language' ), S.searchLanguages );
	dropdown( form.querySelector( '[data-countries]' ), S.searchCountries );
