// ---------------------------------------------------------------------- ui/clone-list: which pages to copy

/*
 * Round 11: the pages of the owner's website, grouped by kind, each with a tick. In the wizard's business step it
 * is where the owner chooses (the home page only, the suggested pages, the whole site, or their own ticks). After
 * the build, and on "Clone more pages" in wp-admin, the same list copies the ticked pages that are not on the
 * site yet, a few at a time, and says how each went. No innerHTML: every node is made with createElement.
 */
var uiCloneList = ( function () {
	var KINDS = [ 'home', 'main', 'service', 'region', 'town', 'other' ];

	function node( tag, cls, text ) {
		var made = document.createElement( tag );
		if ( cls ) {
			made.className = cls;
		}
		if ( text ) {
			made.textContent = text;
		}
		return made;
	}

	function fill( text, a, b ) {
		return String( text ).replace( '%1$s', a ).replace( '%2$s', b ).replace( '%s', a );
	}

	/** "about 2 minutes" for a number of pages. */
	function about( L, pages ) {
		var seconds = Math.ceil( pages / L.o.state.at_once ) * L.o.state.seconds;
		return seconds < 90 ? fill( L.S.seconds, Math.max( 10, Math.round( seconds / 10 ) * 10 ) ) : fill( L.S.minutes, Math.round( seconds / 60 ) );
	}

	function paths( L, test ) {
		return L.o.state.pages.filter( test ).map( function ( page ) {
			return page.path;
		} );
	}

	/** The ticked pages that are not on the site yet. */
	function todo( L ) {
		return paths( L, function ( page ) {
			return L.ticked[ page.path ] && ! page.done;
		} );
	}

	function ticked( L ) {
		return paths( L, function ( page ) {
			return L.ticked[ page.path ];
		} );
	}

	/** The ticks, the button and the sentence under the list, from what is ticked and done. */
	function sync( L ) {
		var left = todo( L );
		L.o.state.pages.forEach( function ( page ) {
			var row = L.rows[ page.path ];
			row.tick.checked = Boolean( L.ticked[ page.path ] );
			row.tick.disabled = page.done || page.path === '' || Boolean( L.pool ) || Boolean( L.o.choose && L.o.state.mode !== 'own' );
			if ( page.done && ! row.state.textContent ) {
				row.state.textContent = L.S.done;
				row.item.setAttribute( 'data-state', 'done' );
			}
		} );
		if ( L.o.choose ) {
			var count = ticked( L ).length;
			L.status.textContent = count > 1 ? fill( L.S.chosen, count, about( L, count - 1 ) ) : L.S.chosenHome;
			return;
		}
		L.go.textContent = L.pool ? L.S.stop : fill( left.length === 1 ? L.S.copyOne : L.S.copy, left.length );
		L.go.hidden = ! L.pool && left.length === 0;
		if ( ! L.pool ) {
			L.status.textContent = left.length ? fill( L.S.waiting, left.length, about( L, left.length ) ) : L.S.allDone;
		}
	}

	/** Tell the site what is ticked. */
	function keep( L ) {
		L.o.post( 'wpbun_ai_builder_clone_choose', { mode: L.o.choose ? L.o.state.mode : 'own', paths: ticked( L ) } );
	}

	function choose( L, mode ) {
		L.o.state.mode = mode;
		L.o.state.pages.forEach( function ( page ) {
			L.ticked[ page.path ] = page.path === '' || mode === 'all' || ( mode === 'suggested' && page.suggested ) || ( mode === 'own' && L.ticked[ page.path ] );
		} );
		sync( L );
		keep( L );
	}

	/** The four ways to choose, as radio buttons. */
	function drawModes( L ) {
		var S = L.S;
		var modes = node( 'div', 'wcl-modes' );
		var suggested = paths( L, function ( page ) {
			return page.suggested;
		} ).length;
		var all = L.o.state.pages.length;
		[ [ 'home', S.modeHome, S.modeHomeText ], [ 'suggested', fill( S.modeSuggested, suggested ), S.modeSuggestedText ], [ 'all', fill( S.modeAll, all ), fill( S.modeAllText, about( L, all ) ) ], [ 'own', S.modeOwn, S.modeOwnText ] ].forEach( function ( mode ) {
			var label = node( 'label', 'wcl-mode' );
			var radio = node( 'input' );
			radio.type = 'radio';
			radio.name = 'wcl-mode';
			radio.value = mode[ 0 ];
			radio.checked = L.o.state.mode === mode[ 0 ];
			radio.addEventListener( 'change', function () {
				choose( L, mode[ 0 ] );
			} );
			label.appendChild( radio );
			var words = label.appendChild( node( 'span', 'wcl-mode__words' ) );
			words.appendChild( node( 'span', 'wcl-mode__title', mode[ 1 ] ) );
			words.appendChild( node( 'span', 'wcl-mode__text', mode[ 2 ] ) );
			modes.appendChild( label );
		} );
		return modes;
	}

	function drawRow( L, page ) {
		var item = node( 'li', 'wcl-row' );
		var label = item.appendChild( node( 'label', 'wcl-row__label' ) );
		var tick = label.appendChild( node( 'input' ) );
		tick.type = 'checkbox';
		tick.addEventListener( 'change', function () {
			L.ticked[ page.path ] = tick.checked;
			sync( L );
			keep( L );
		} );
		label.appendChild( node( 'span', 'wcl-row__title', page.title ) );
		label.appendChild( node( 'span', 'wcl-row__path', '/' + page.path ) );
		var state = item.appendChild( node( 'span', 'wcl-row__state' ) );
		L.rows[ page.path ] = { item: item, tick: tick, state: state };
		return item;
	}

	/** The pages by kind; a long group starts folded. */
	function drawList( L ) {
		var list = node( 'div', 'wcl-list' );
		KINDS.forEach( function ( kind ) {
			var pages = L.o.state.pages.filter( function ( page ) {
				return page.kind === kind;
			} );
			if ( ! pages.length ) {
				return;
			}
			var group = list.appendChild( node( 'details', 'wcl-group' ) );
			group.open = pages.length <= 8;
			group.appendChild( node( 'summary', 'wcl-group__title', L.S.kinds[ kind ] + ' (' + pages.length + ')' ) );
			var items = group.appendChild( node( 'ul', 'wcl-group__rows' ) );
			pages.forEach( function ( page ) {
				items.appendChild( drawRow( L, page ) );
			} );
		} );
		return list;
	}

	/** What the pool says about one page. */
	function said( L, path, state, data ) {
		var row = L.rows[ path ];
		var page = L.o.state.pages.filter( function ( one ) {
			return one.path === path;
		} )[ 0 ];
		row.item.setAttribute( 'data-state', state );
		row.state.textContent = state === 'running' ? L.S.running : state === 'done' ? L.S.done : ( data.above ? L.S.failedAbove : data.message || L.S.failed );
		if ( state === 'done' ) {
			page.done = true;
			page.view = data.view || '';
		}
		if ( state !== 'running' ) {
			L.status.textContent = fill( L.S.progress, paths( L, function ( one ) {
				return one.done;
			} ).length, todo( L ).length );
			if ( L.o.onPage ) {
				L.o.onPage( page, state, data );
			}
		}
	}

	/** Copy the ticked pages that are not on the site yet. */
	function start( L ) {
		var left = todo( L );
		if ( L.pool || ! left.length ) {
			return;
		}
		L.pool = uiClonePool.run( {
			paths: left,
			atOnce: L.o.state.at_once,
			done: paths( L, function ( page ) {
				return page.done;
			} ),
			capture: function ( path ) {
				return uiCloneFrame.capture( { path: path, post: L.o.post, frame: L.o.frame, widths: L.o.widths, strings: L.S } );
			},
			write: function ( path ) {
				return L.o.post( 'wpbun_ai_builder_clone_page', { path: path } );
			},
			on: function ( path, state, data ) {
				said( L, path, state, data );
			},
		} );
		L.status.textContent = fill( L.S.progress, L.o.state.pages.length - left.length, left.length );
		sync( L );
		L.pool.finished.then( function ( count ) {
			L.pool = null;
			sync( L );
			L.status.textContent = fill( count.failed ? L.S.finishedSome : L.S.finished, count.done, count.failed + count.left );
			if ( L.o.onFinish ) {
				L.o.onFinish( count );
			}
		} );
	}

	/** The button: copy, or stop after the pages in progress. */
	function pressed( L ) {
		if ( ! L.pool ) {
			start( L );
			return;
		}
		L.pool.stop();
		L.go.disabled = true;
		L.status.textContent = L.S.stopping;
		L.pool.finished.then( function () {
			L.go.disabled = false;
		} );
	}

	/**
	 * Draw the list in a box.
	 *
	 * @param {Element} box Where.
	 * @param {Object}  o   `state` (the site's answer: pages, mode, seconds, at_once), `strings`, `post( action, data )`,
	 *                      `choose` (true in the wizard's business step: no copying, only the choice), and for
	 *                      copying `frame`, `widths`, `onPage`, `onFinish`.
	 * @return {Object} `start()`, `todo()`, `busy()`.
	 */
	function mount( box, o ) {
		var L = { o: o, S: o.strings, rows: {}, pool: null, ticked: {}, status: node( 'p', 'wcl-status' ), go: node( 'button', 'wea-btn wea-btn--primary' ) };
		var foot = node( 'div', 'wcl-foot' );
		L.status.setAttribute( 'role', 'status' );
		L.go.type = 'button';
		L.go.addEventListener( 'click', function () {
			pressed( L );
		} );
		o.state.pages.forEach( function ( page ) {
			L.ticked[ page.path ] = page.chosen || page.done;
		} );
		box.textContent = '';
		box.classList.add( 'wcl' );
		if ( o.choose ) {
			box.appendChild( drawModes( L ) );
		}
		box.appendChild( drawList( L ) );
		foot.appendChild( L.status );
		if ( ! o.choose ) {
			foot.appendChild( L.go );
			foot.appendChild( node( 'p', 'wcl-note', L.S.keepOpen ) );
		}
		box.appendChild( foot );
		sync( L );
		return {
			start: function () {
				start( L );
			},
			todo: function () {
				return todo( L );
			},
			busy: function () {
				return Boolean( L.pool );
			},
		};
	}

	return { mount: mount };
} )();

