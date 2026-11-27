	// ------------------------------------------------------------------ the screen's controls

	function field( label, control, extra ) {
		return h( 'label', { class: 'wea-field wes-field' }, [
			h( 'span', { class: 'wes-field__top' }, [ h( 'span', { class: 'wea-field__label', text: label } ), extra || null ] ),
			control
		] );
	}

	// A setting row with its switch (the screen's .wea-switch, a button with role switch).
	function toggle( name, hint, checked, onchange, disabled, key ) {
		var id = 'wes-switch-' + ( ++pickers );
		var button = h( 'button', { type: 'button', class: 'wea-switch', role: 'switch', 'aria-checked': checked ? 'true' : 'false', 'aria-labelledby': id, 'aria-describedby': id + '-text', 'data-wes': key || null, disabled: !! disabled, onclick: function () {
			onchange( uiControls.flip( button ) );
		} }, h( 'span', { class: 'wea-switch__track', 'aria-hidden': 'true' } ) );
		return h( 'div', { class: 'wes-setting' }, [
			h( 'div', { class: 'wes-setting__words' }, [ h( 'span', { class: 'wes-setting__title', id: id, text: name } ), h( 'span', { class: 'wes-setting__text', id: id + '-text', text: hint } ) ] ),
			button
		] );
	}

	// A segmented control: a few short choices side by side (the screen's .wea-seg, a radio group).
	function seg( label, choices, current, onpick, key, disabled ) {
		var buttons = [];
		var pick = function ( value ) {
			uiControls.checkOne( buttons, function ( button ) {
				return button.getAttribute( 'data-value' ) === value;
			} );
			onpick( value );
		};
		choices.forEach( function ( choice, at ) {
			var button = h( 'button', { type: 'button', class: 'wea-seg__option', role: 'radio', 'data-value': choice.value, 'data-wes': key ? key + '-' + choice.key : null, 'aria-checked': choice.value === current ? 'true' : 'false', 'aria-label': choice.name || null, disabled: !! disabled, text: choice.label, onclick: function () {
				pick( choice.value );
			}, onkeydown: function ( event ) {
				var step = uiControls.arrowStep( event.key );
				if ( step ) {
					event.preventDefault();
					var next = uiControls.neighbour( buttons, at, step );
					next.focus();
					pick( next.getAttribute( 'data-value' ) );
				}
			} } );
			button.tabIndex = choice.value === current ? 0 : -1;
			buttons.push( button );
		} );
		if ( buttons.length && ! buttons.some( function ( b ) {
			return b.tabIndex === 0;
		} ) ) {
			buttons[ 0 ].tabIndex = 0;
		}
		return h( 'div', { class: 'wea-seg', role: 'radiogroup', 'aria-label': label }, buttons );
	}

	// A dropdown of the screen's own kind (.wea-picker): a button, and a list under it.
	var menu = null;

	function closeMenu( back ) {
		if ( ! menu ) {
			return;
		}
		var was = menu;
		menu = null;
		was.node.remove();
		uiPicker.forget( was );
		was.trigger.setAttribute( 'aria-expanded', 'false' );
		if ( back && document.contains( was.trigger ) ) {
			was.trigger.focus();
		}
	}

	function picker( label, choices, current, onpick, key, disabled ) {
		var p = { id: 'wes-picker-' + ( ++pickers ), label: label, choices: choices, current: current, onpick: onpick };
		var name = choices.filter( function ( choice ) {
			return choice.value === current;
		} )[ 0 ];
		p.face = h( 'span', { class: 'wea-picker__name', text: name ? name.label : '' } );
		p.trigger = h( 'button', { type: 'button', class: 'wea-picker wea-picker--field', 'aria-haspopup': 'listbox', 'aria-expanded': 'false', 'aria-label': label, 'data-wes': key, 'data-value': current, disabled: !! disabled }, [ p.face, glyph( 'm6 9 6 6 6-6' ) ] );
		p.trigger.addEventListener( 'click', function () {
			if ( menu && menu.trigger === p.trigger ) {
				closeMenu( true );
			} else {
				pickerShow( p );
			}
		} );
		// Unlike the other dropdowns, an arrow key on the button opens the list again even when it is open.
		p.trigger.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
				event.preventDefault();
				pickerShow( p );
			}
		} );
		return p.trigger;
	}

	/** The keys go to one row of the open list. Every choice is a row, so there is always one. */
	function pickerMark( p, at ) {
		p.active = at;
		p.options.forEach( function ( node, n ) {
			node.classList.toggle( 'is-active', n === at );
		} );
		p.list.setAttribute( 'aria-activedescendant', p.options[ at ].id );
		p.options[ at ].scrollIntoView( { block: 'nearest' } );
	}

	function pickerChoose( p, at ) {
		var value = p.choices[ at ].value;
		closeMenu( true );
		p.trigger.setAttribute( 'data-value', value );
		p.face.textContent = p.choices[ at ].label;
		p.current = value;
		p.onpick( value );
	}

	function pickerOption( p, choice, at ) {
		return h( 'div', { class: 'wea-picker__option', role: 'option', id: p.id + '-o' + at, 'data-value': choice.value, 'aria-selected': choice.value === p.current ? 'true' : 'false', onmousemove: function () {
			if ( p.active !== at ) {
				pickerMark( p, at );
			}
		}, onclick: function () {
			pickerChoose( p, at );
		} }, [ h( 'span', { class: 'wea-picker__name', text: choice.label } ), h( 'span', { class: 'wea-picker__check', 'aria-hidden': 'true' }, glyph( 'M20 6 9 17l-5-5' ) ) ] );
	}

	function pickerKey( p, event ) {
		if ( event.key === 'Escape' || event.key === 'Tab' ) {
			event.preventDefault();
			event.stopPropagation();
			closeMenu( true );
		} else if ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
			event.preventDefault();
			pickerMark( p, uiPicker.step( p.active, p.options.length, event.key === 'ArrowDown' ) );
		} else if ( event.key === 'Home' || event.key === 'End' ) {
			event.preventDefault();
			pickerMark( p, event.key === 'Home' ? 0 : p.options.length - 1 );
		} else if ( event.key === 'Enter' || event.key === ' ' ) {
			event.preventDefault();
			pickerChoose( p, p.active );
		}
	}

	/**
	 * Where the open list goes: as wide as the button, under it, or over it where there is more room. Not the
	 * placing of the other dropdowns (uiPicker.place): this one never grows wider than its button and is 320 high
	 * at most, as the panel is narrow.
	 */
	function pickerPlace( p, node ) {
		var box = p.trigger.getBoundingClientRect();
		var room = window.innerHeight - box.bottom - 8;
		var high = Math.min( 320, Math.max( room, box.top - 8 ) );
		node.style.left = Math.round( box.left ) + 'px';
		node.style.width = Math.round( box.width ) + 'px';
		node.style.maxHeight = Math.round( high ) + 'px';
		if ( room >= Math.min( 320, p.list.scrollHeight + 10 ) || room >= box.top ) {
			node.style.top = Math.round( box.bottom + 4 ) + 'px';
		} else {
			node.style.bottom = Math.round( window.innerHeight - box.top + 4 ) + 'px';
		}
	}

	function pickerShow( p ) {
		closeMenu();
		p.active = 0;
		p.options = [];
		p.list = h( 'div', { class: 'wea-picker__list', role: 'listbox', id: p.id + '-list', tabindex: '-1', 'aria-label': p.label } );
		p.choices.forEach( function ( choice, at ) {
			if ( choice.value === p.current ) {
				p.active = at;
			}
			var node = pickerOption( p, choice, at );
			p.options.push( node );
			p.list.appendChild( node );
		} );
		var node = h( 'div', { class: 'wea-picker__panel wes-picker__panel' }, p.list );
		p.list.addEventListener( 'keydown', function ( event ) {
			pickerKey( p, event );
		} );
		// Inside the screen's root, so the panel takes its theme; fixed, so no scrolling box cuts it off.
		( p.trigger.closest( '.wpbun-edit-ai' ) || document.body ).appendChild( node );
		pickerPlace( p, node );
		menu = uiPicker.panel( node, p.trigger, function () {
			closeMenu();
		} );
		uiPicker.listen( menu );
		p.trigger.setAttribute( 'aria-expanded', 'true' );
		p.list.focus();
		pickerMark( p, p.active );
	}

	function banner( kind, text, key ) {
		return h( 'p', { class: 'wea-banner' + ( kind ? ' wea-banner--' + kind : ' wes-banner--plain' ), 'data-wes': key || null, role: kind === 'error' ? 'alert' : kind === 'success' ? 'status' : null }, Array.isArray( text ) ? h( 'span', {}, text ) : h( 'span', { text: text } ) );
	}

	function countState( length, min, max ) {
		return length === 0 ? '' : length > max ? 'over' : length < min ? 'short' : 'good';
	}

