	// ---- a dropdown of the screen's own (no native select: its list cannot be styled for the dark editor)

	var pickers = 0;

	/**
	 * A button that opens a list to choose from, built like the app's menus (ActionMenu) with the behaviour of a
	 * listbox: click, Enter, Space or an arrow opens it, the arrows, Home and End move, typing jumps to a name (or
	 * searches, when the list has a search field), Enter picks, Esc closes and gives the focus back.
	 *
	 * options.label        the name of the control
	 * options.groups()     [ { label, options: [ { value, label, icon, badge, current } ] } ], read each time it opens
	 * options.face( btn )  fills the button with what is chosen now
	 * options.onPick( v )  called with the value picked
	 * options.search       from how many entries the list has a search field (0: never)
	 * options.foot         { label, icon, onclick }: one action under the list
	 */
	function picker( options ) {
		var p = { options: options, id: 'wea-picker-' + ( ++pickers ), panel: null };
		p.trigger = el( 'button', {
			type: 'button',
			class: 'wea-picker' + ( options.class ? ' ' + options.class : '' ),
			id: options.id || null,
			'aria-haspopup': 'listbox',
			'aria-expanded': 'false',
			'aria-label': options.label,
		} );
		p.redraw = function () {
			p.trigger.textContent = '';
			options.face( p.trigger );
			p.trigger.appendChild( icon( 'chevronDown' ) );
		};
		uiPicker.wireTrigger( p.trigger, function () {
			return Boolean( p.panel );
		}, function () {
			pickerOpen( p );
		}, function () {
			pickerClose( p );
		} );
		p.trigger.redraw = p.redraw;
		p.redraw();
		return p.trigger;
	}

	function pickerClose( p, back ) {
		if ( ! p.panel ) {
			return;
		}
		p.panel.node.remove();
		uiPicker.forget( p.panel );
		p.panel = null;
		p.trigger.setAttribute( 'aria-expanded', 'false' );
		if ( openMenu && openMenu.trigger === p.trigger ) {
			openMenu = null;
		}
		if ( back !== false && document.contains( p.trigger ) ) {
			p.trigger.focus();
		}
	}

	function pickerPick( p, item ) {
		pickerClose( p );
		if ( ! item.option.current ) {
			p.options.onPick( item.option.value );
		}
		p.redraw();
	}

	/** One row of the list: icon, name, badge and the tick of what is chosen. */
	function pickerRow( p, option ) {
		var node = el( 'div', {
			class: 'wea-picker__option',
			role: 'option',
			id: p.id + '-o' + p.shown.length,
			'aria-selected': option.current ? 'true' : 'false',
			title: option.label,
		}, [
			option.icon ? icon( option.icon ) : null,
			el( 'span', { class: 'wea-picker__name', text: option.label } ),
			option.badge ? badge( option.badge, option.tone ) : null,
			el( 'span', { class: 'wea-picker__check', 'aria-hidden': 'true' }, [ icon( 'check' ) ] ),
		] );
		uiPicker.addRow( p, { node: node, option: option }, function ( item ) {
			pickerPick( p, item );
		} );
		return node;
	}

	function pickerDraw( p ) {
		var words = p.field ? p.field.value.trim().toLowerCase() : '';
		p.list.textContent = '';
		p.shown = [];
		p.groups.forEach( function ( group, g ) {
			var found = group.options.filter( function ( option ) {
				return words === '' || option.label.toLowerCase().indexOf( words ) !== -1;
			} );
			if ( ! found.length ) {
				return;
			}
			var box = el( 'div', { class: 'wea-picker__group', role: 'group', 'aria-labelledby': group.label ? p.id + '-g' + g : null } );
			if ( group.label ) {
				box.appendChild( el( 'p', { class: 'wea-picker__label', id: p.id + '-g' + g, text: group.label } ) );
			}
			found.forEach( function ( option ) {
				box.appendChild( pickerRow( p, option ) );
			} );
			p.list.appendChild( box );
		} );
		if ( ! p.shown.length ) {
			p.list.appendChild( el( 'p', { class: 'wea-picker__none', text: __( 'Nothing found.', D ) } ) );
		}
		var current = -1;
		p.shown.forEach( function ( item, at ) {
			if ( item.option.current ) {
				current = at;
			}
		} );
		uiPicker.mark( p, words === '' && current !== -1 ? current : ( p.shown.length ? 0 : -1 ) );
	}

	/** Tab leaves the list: to the action under it, or out of the dropdown. */
	function pickerTab( p, event, onFoot ) {
		event.preventDefault();
		if ( p.foot && ! onFoot && ! event.shiftKey ) {
			p.foot.focus();
		} else if ( onFoot && event.shiftKey ) {
			p.keys.focus();
		} else {
			pickerClose( p );
		}
	}

	/** Typing jumps to the first name that starts with what was typed. */
	function pickerType( p, key ) {
		var now = Date.now();
		p.typed = ( now - p.typedAt > 600 ? '' : p.typed ) + key.toLowerCase();
		p.typedAt = now;
		for ( var i = 0; i < p.shown.length; i++ ) {
			if ( p.shown[ i ].option.label.toLowerCase().indexOf( p.typed ) === 0 ) {
				uiPicker.mark( p, i );
				break;
			}
		}
	}

	function pickerKey( p, event ) {
		var key = event.key;
		var onFoot = p.foot && document.activeElement === p.foot;
		if ( key === 'Escape' ) {
			event.preventDefault();
			event.stopPropagation();
			pickerClose( p );
		} else if ( key === 'Tab' ) {
			pickerTab( p, event, onFoot );
		} else if ( onFoot ) {
			if ( key === 'ArrowUp' ) {
				event.preventDefault();
				p.keys.focus();
			}
		} else if ( key === 'ArrowDown' || key === 'ArrowUp' ) {
			event.preventDefault();
			if ( key === 'ArrowDown' && p.active === p.shown.length - 1 && p.foot ) {
				p.foot.focus();
			} else if ( p.shown.length ) {
				uiPicker.mark( p, uiPicker.step( p.active, p.shown.length, key === 'ArrowDown' ) );
			}
		} else if ( key === 'Home' || key === 'End' ) {
			if ( ! p.field && p.shown.length ) {
				event.preventDefault();
				uiPicker.mark( p, key === 'Home' ? 0 : p.shown.length - 1 );
			}
		} else if ( key === 'Enter' || ( key === ' ' && ! p.field ) ) {
			event.preventDefault();
			if ( p.shown[ p.active ] ) {
				pickerPick( p, p.shown[ p.active ] );
			}
		} else if ( ! p.field && key.length === 1 && ! event.ctrlKey && ! event.metaKey && ! event.altKey ) {
			pickerType( p, key );
		}
	}

	/** The list, its search field (from options.search entries on) and the action under it. Sets p.list, p.field, p.keys, p.foot. */
	function pickerPanel( p ) {
		var options = p.options;
		var total = p.groups.reduce( function ( sum, group ) {
			return sum + group.options.length;
		}, 0 );
		var searching = options.search > 0 && total > options.search;
		p.list = el( 'div', { class: 'wea-picker__list', role: 'listbox', id: p.id + '-list', 'aria-label': options.label, tabindex: searching ? null : '-1' } );
		p.field = searching ? el( 'input', {
			class: 'wea-input wea-picker__search',
			type: 'text',
			role: 'combobox',
			'aria-expanded': 'true',
			'aria-controls': p.id + '-list',
			'aria-autocomplete': 'list',
			'aria-label': options.searchLabel || __( 'Search', D ),
			placeholder: options.searchLabel || __( 'Search', D ),
			autocomplete: 'off',
			spellcheck: 'false',
		} ) : null;
		p.keys = p.field || p.list;
		p.foot = options.foot ? el( 'button', { type: 'button', class: 'wea-picker__foot' }, [ icon( options.foot.icon ), options.foot.label ] ) : null;
		if ( p.foot ) {
			p.foot.addEventListener( 'click', function () {
				pickerClose( p, false );
				options.foot.onclick();
			} );
		}
		return el( 'div', { class: 'wea-picker__panel' }, [ p.field ? el( 'div', { class: 'wea-picker__top' }, [ p.field ] ) : null, p.list, p.foot ] );
	}

	function pickerOpen( p ) {
		if ( openMenu ) {
			openMenu.close( false );
		}
		p.groups = p.options.groups();
		p.shown = [];
		p.active = -1;
		p.typed = '';
		p.typedAt = 0;
		var node = pickerPanel( p );
		node.addEventListener( 'keydown', function ( event ) {
			pickerKey( p, event );
		} );
		if ( p.field ) {
			p.field.addEventListener( 'input', function () {
				pickerDraw( p );
			} );
		}
		p.panel = uiPicker.panel( node, p.trigger, function () {
			pickerClose( p, false );
		} );
		root.appendChild( node );
		pickerDraw( p );
		uiPicker.place( node, p.trigger, p.options.width || 280, 440 );
		p.trigger.setAttribute( 'aria-expanded', 'true' );
		p.trigger.setAttribute( 'aria-controls', p.id + '-list' );
		uiPicker.listen( p.panel );
		openMenu = { close: function ( back ) {
			pickerClose( p, back );
		}, trigger: p.trigger };
		p.keys.focus();
		if ( p.shown[ p.active ] ) {
			p.shown[ p.active ].node.scrollIntoView( { block: 'nearest' } );
		}
	}
