	// ---- Sections

	function pickSection( target, section, label ) {
		addPick( { target: target, ref: section.ref, section: section.ref, kind: 'section', label: label || section.name, text: '' } );
		var doc = frameDoc();
		var node = null;
		try {
			node = doc ? doc.querySelector( '[data-wpbun-target="' + target + '"][data-wpbun-kind="section"][data-wpbun-ref="' + window.CSS.escape( section.ref ) + '"]' ) : null;
		} catch ( e ) {
			node = null;
		}
		if ( node ) {
			node.scrollIntoView( { block: 'start', behavior: 'smooth' } );
			node.classList.add( 'wpbun-pick-item' );
			window.setTimeout( function () {
				node.classList.remove( 'wpbun-pick-item' );
			}, 1600 );
		}
		showPanel( 'chat' );
	}

	/** Carry one direct change out, then show it: the list, the preview, the versions, and a line with Undo. */
	function act( instructions, done ) {
		if ( actionBlock() ) {
			return Promise.resolve( { error: actionBlock() } );
		}
		acting = true;
		notice = null;
		renderSide();
		setStatus( __( 'Saving…', D ), 'busy' );
		return change( instructions ).then( function ( answer ) {
			var text = ( answer.changes && answer.changes[ 0 ] ) || __( 'Nothing needed to change.', D );
			notice = { text: text, turn: answer.turn || null };
			speak( text );
			// The rows stay off until the panel shows the page as it is now: a click on an old row would be refused.
			var free = function () {
				acting = false;
				renderSide();
				return {};
			};
			return Promise.resolve( done ? done( answer ) : null ).then( function () {
				return afterChange( text );
			} ).then( free, free );
		} ).catch( function ( error ) {
			var text = errorText( error, __( 'That was not saved. Reload this screen and try again.', D ) );
			acting = false;
			notice = { text: text, error: true };
			speak( text );
			setStatus( __( 'Nothing was changed', D ), 'error' );
			// The page may have changed somewhere else: show it as it is now.
			return loadOutline().then( function () {
				return { error: text };
			} );
		} );
	}

	function moveSection( index, by ) {
		var sections = outline.sections;
		var section = sections[ index ];
		var instruction = { do: 'move_section', post: state.post, key: section.ref, expect: outline.fingerprint };
		if ( by < 0 ) {
			instruction.before = sections[ index - 1 ].ref;
		} else {
			instruction.after = sections[ index + 1 ].ref;
		}
		act( [ instruction ] );
	}

	function removeSection( section ) {
		dialog( {
			title: sprintf( /* translators: %s: section name. */ __( 'Remove the %s section?', D ), section.name ),
			text: state.live
				? __( 'It comes off your live page at once. You can put it back from History.', D )
				: __( 'It comes off this page. You can put it back from History.', D ),
			confirm: __( 'Remove section', D ),
			tone: 'danger',
			onConfirm: function () {
				return act( [ { do: 'remove_section', post: state.post, key: section.ref, expect: outline.fingerprint } ] );
			},
		} );
	}

	/** A key for a new section that no section of the page has: "home.faq", then "home.faq-2". */
	function newKey( pattern ) {
		var taken = {};
		var prefix = '';
		( outline.sections || [] ).forEach( function ( section ) {
			taken[ section.ref ] = true;
			taken[ section.key ] = true;
			if ( prefix === '' && /^[a-z][a-zA-Z0-9-]*\./.test( section.key || '' ) ) {
				prefix = section.key.split( '.' )[ 0 ];
			}
		} );
		prefix = prefix || 'page';
		var name = String( pattern ).replace( /[^a-zA-Z0-9-]/g, '-' ).replace( /^-+/, '' ) || 'section';
		var key = prefix + '.' + name;
		var n = 1;
		while ( taken[ key ] ) {
			key = prefix + '.' + name + '-' + ( ++n );
		}
		return key;
	}

	/** The "Where" dropdown of Add a section: at the end of the page, or after one of its sections. */
	function addSectionWhere( a ) {
		var places = [ { value: '', label: __( 'At the end of the page', D ) } ].concat( ( outline.sections || [] ).map( function ( section ) {
			return { value: section.ref, label: sprintf( /* translators: %s: section name. */ __( 'After %s', D ), section.name ) };
		} ) );
		return picker( {
			label: __( 'Where', D ),
			id: 'wea-library-where',
			class: 'wea-picker--field',
			search: 0,
			width: 320,
			groups: function () {
				return [ { label: '', options: places.map( function ( place ) {
					return { value: place.value, label: place.label, current: place.value === a.after };
				} ) } ];
			},
			face: function ( node ) {
				node.appendChild( el( 'span', { class: 'wea-picker__name', text: places.filter( function ( place ) {
					return place.value === a.after;
				} )[ 0 ].label } ) );
			},
			onPick: function ( value ) {
				a.after = value;
			},
		} );
	}

	/** The sections of the design that the search finds, as a radio group. */
	function addSectionDraw( a ) {
		var words = a.search.value.trim().toLowerCase();
		var found = ( site && site.patterns ? site.patterns : [] ).filter( function ( pattern ) {
			return words === '' || ( pattern.title + ' ' + pattern.name ).toLowerCase().indexOf( words ) !== -1;
		} );
		a.list.textContent = '';
		if ( ! site ) {
			return;
		}
		if ( found.length === 0 ) {
			a.list.appendChild( el( 'p', { class: 'wea-library__none', text: site.patterns && site.patterns.length ? __( 'No section has that name. Try another word.', D ) : __( 'This site has no design from the AI builder yet, so there are no sections to add.', D ) } ) );
			return;
		}
		found.forEach( function ( pattern ) {
			a.list.appendChild( el( 'button', {
				type: 'button',
				class: 'wea-library__option',
				role: 'radio',
				'aria-checked': a.chosen === pattern ? 'true' : 'false',
				'data-pattern': pattern.name,
				onclick: function () {
					a.chosen = pattern;
					addSectionDraw( a );
					var again = a.list.querySelector( '[aria-checked="true"]' );
					if ( again ) {
						again.focus();
					}
				},
			}, [ el( 'span', { text: pattern.title } ), icon( 'check' ) ] ) );
		} );
	}

	function addSection() {
		var a = { chosen: null, after: '' };
		a.list = el( 'div', { class: 'wea-library', role: 'radiogroup', 'aria-label': __( 'Sections of your design', D ) }, [ el( 'p', { class: 'wea-library__none', text: __( 'Reading the sections of your design…', D ) } ) ] );
		a.search = el( 'input', { class: 'wea-input', type: 'search', id: 'wea-library-search', placeholder: __( 'Search, for example "questions"', D ), 'data-autofocus': true } );
		var where = addSectionWhere( a );
		var draw = function () {
			addSectionDraw( a );
		};
		a.search.addEventListener( 'input', draw );
		var box = dialog( {
			title: __( 'Add a section', D ),
			confirm: __( 'Add section', D ),
			wide: true,
			body: el( 'div', {}, [
				el( 'label', { class: 'wea-field', for: 'wea-library-search' }, [ el( 'span', { class: 'wea-field__label', text: __( 'Section', D ) } ), a.search ] ),
				a.list,
				el( 'div', { class: 'wea-field' }, [ el( 'span', { class: 'wea-field__label', 'aria-hidden': 'true', text: __( 'Where', D ) } ), where ] ),
			] ),
			onConfirm: function ( fail ) {
				if ( ! a.chosen ) {
					fail( __( 'Pick a section first.', D ) );
					return false;
				}
				var instruction = { do: 'add_section', post: state.post, pattern: a.chosen.name, content: a.chosen.sample || {}, key: newKey( a.chosen.name ), expect: outline.fingerprint };
				if ( a.after !== '' ) {
					instruction.after = a.after;
				}
				return act( [ instruction ], checkBlocks );
			},
		} );
		( site ? Promise.resolve() : loadSite() ).then( draw ).catch( function ( error ) {
			a.list.textContent = '';
			a.list.appendChild( el( 'p', { class: 'wea-library__none', text: errorText( error, __( 'The sections of your design could not be read. Close this and try again.', D ) ) } ) );
			box.confirm.disabled = true;
		} );
	}

	/** After a section was added: the page must still open in the editor. If a block is not valid, take the turn back. */
	function checkBlocks( answer ) {
		var base = state.type === 'page' ? 'pages' : ( state.type === 'post' ? 'posts' : '' );
		if ( ! base || ! answer.turn ) {
			return null;
		}
		return wp.apiFetch( { path: '/wp/v2/' + base + '/' + state.post + '?context=edit&_fields=content' } ).then( function ( post ) {
			if ( invalidBlocks( ( post && post.content && post.content.raw ) || '' ) === 0 ) {
				return null;
			}
			return wp.apiFetch( { path: NS + '/edit/undo', method: 'POST', data: { turn: answer.turn } } ).then( function () {
				notice = { text: __( 'That section would have left a block the editor cannot open, so it was taken back. Your page is as it was.', D ), error: true };
			} );
		} ).catch( function () {
			return null;
		} );
	}

	function undoTurn( turn ) {
		if ( actionBlock() ) {
			return;
		}
		acting = true;
		renderSide();
		wp.apiFetch( { path: NS + '/edit/undo', method: 'POST', data: { turn: turn } } ).then( function () {
			acting = false;
			notice = { text: __( 'Undone. Your page is as it was before.', D ) };
			speak( notice.text );
			messages.forEach( function ( message ) {
				if ( message.turn === turn ) {
					message.undone = true;
				}
			} );
			remember();
			renderMessages();
			return afterChange( __( 'Change undone', D ) );
		} ).catch( function ( error ) {
			acting = false;
			notice = { text: errorText( error, __( 'The change was not undone. Try again.', D ) ), error: true };
			renderSide();
		} );
	}

