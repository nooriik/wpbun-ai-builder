	// ---- History

	/** "Today", "Yesterday", "18 November". */
	function dayName( time ) {
		var date = new Date( time );
		var today = new Date();
		var before = new Date( today.getFullYear(), today.getMonth(), today.getDate() - 1 );
		if ( date.toDateString() === today.toDateString() ) {
			return __( 'Today', D );
		}
		if ( date.toDateString() === before.toDateString() ) {
			return __( 'Yesterday', D );
		}
		try {
			return date.toLocaleDateString( [], { day: 'numeric', month: 'long' } );
		} catch ( e ) {
			return date.toDateString();
		}
	}

	/** Who made a version and how, for the tile and the grey line of its row. */
	function versionKind( version ) {
		var kinds = {
			// The AI's mark is the Chat icon of the rail, as in the text toolbar of the preview.
			turn: { icon: 'railChat', word: __( 'Asked the AI', D ) },
			inline: { icon: 'type', word: __( 'Text typed on the page', D ) },
			direct: { icon: 'user', word: __( 'Changed by hand', D ) },
			restore: { icon: 'restore', word: __( 'Went back to a version', D ) },
			undo: { icon: 'undo', word: __( 'Undid a change', D ) },
			outside: { icon: 'external', word: __( 'Edited in WordPress', D ) },
		};
		var found = kinds[ version.kind ] || ( version.by === 'ai' ? kinds.turn : kinds.direct );
		if ( found === kinds.turn && version.by !== 'ai' ) {
			// A turn the customer started from a panel, not from the chat.
			found = kinds.direct;
		}
		return { icon: found.icon, word: found.word, who: version.by === 'ai' ? __( 'AI', D ) : ( version.user || __( 'You', D ) ) };
	}

	/** The versions as one list a day, newest day first. */
	function versionDays() {
			var days = [];
		history.versions.forEach( function ( version ) {
			var name = dayName( version.at * 1000 );
			if ( ! days.length || days[ days.length - 1 ].name !== name ) {
				days.push( { name: name, versions: [] } );
			}
			days[ days.length - 1 ].versions.push( version );
		} );
		return days;
	}

	/** The buttons of a version: undo for the newest change, restore for an older one, and "what changed". */
	function versionActions( version, known, why, when, changes ) {
		var opened = !! history.open[ version.id ];
		var listId = 'wea-changes-' + version.id;
		var actions = [];
		if ( version.current && known[ version.id ] && ! known[ version.id ].undone ) {
			// There is no version before the first change, so the newest change has its own way back.
			actions.push( iconButton( 'undo', __( 'Undo this change', D ), {
				class: 'wea-iconbtn--small wea-undo',
				disabled: why !== '',
				title: why || __( 'Undo this change', D ),
				'data-focus': 'undo-' + version.id,
				onclick: function () {
					undoTurn( version.id );
				},
			} ) );
		}
		if ( ! version.current ) {
			var blocked = why || ( version.can_restore === false ? __( 'Your WordPress account is not allowed to restore this version.', D ) : '' );
			// The panel is narrow, so Restore is the app's button without its word; the word is its name and tip.
			actions.push( iconButton( 'restore', sprintf( /* translators: %s: time of day. */ __( 'Restore the version from %s', D ), when ), {
				class: 'wea-iconbtn--small',
				disabled: blocked !== '',
				title: blocked || __( 'Restore', D ),
				'data-focus': 'restore-' + version.id,
				onclick: function () {
					restore( version );
				},
			} ) );
		}
		if ( changes.length ) {
			// The changes of a version open under its row (the app's StepRow disclosure), one sentence each.
			actions.push( iconButton( opened ? 'chevronUp' : 'chevronDown', __( 'What changed', D ), {
				class: 'wea-iconbtn--small',
				'data-focus': 'changes-' + version.id,
				'aria-expanded': opened ? 'true' : 'false',
				'aria-controls': listId,
				onclick: function () {
					history.open[ version.id ] = ! opened;
					renderSide();
					var again = ui.side.querySelector( '[data-focus="changes-' + version.id + '"]' );
					if ( again ) {
						again.focus();
					}
				},
			} ) );
		}
		return actions;
	}

	/** One version: who made it, what it says, when, and its buttons; its changes open under it. */
	function versionRow( version, known, why ) {
		var kind = versionKind( version );
		var changes = Array.isArray( version.changes ) ? version.changes : [];
		var when = clock( version.at * 1000 );
		var opened = !! history.open[ version.id ];
		var listId = 'wea-changes-' + version.id;
		var actions = versionActions( version, known, why, when, changes );
		return el( 'li', { class: 'wea-version' + ( version.current ? ' is-current' : '' ), 'data-version': String( version.id ), 'data-kind': version.kind || '' }, [
			el( 'div', { class: 'wea-version__line' }, [
				el( 'span', { class: 'wea-version__who', title: kind.word, 'aria-hidden': 'true' }, [ icon( kind.icon ) ] ),
				el( 'div', { class: 'wea-version__main' }, [
					el( 'p', { class: 'wea-version__summary', title: version.summary || '', text: version.summary || __( 'Change', D ) } ),
					el( 'p', { class: 'wea-version__meta' }, [ el( 'span', { text: when + ' · ' + kind.who + ( changes.length > 1 ? ' · ' + sprintf( /* translators: %d: number of changes. */ _n( '%d change', '%d changes', changes.length, D ), changes.length ) : '' ) } ), version.current ? badge( __( 'Current', D ), 'success' ) : null ] ),
				] ),
				actions.length ? el( 'div', { class: 'wea-version__actions' }, actions ) : null,
			] ),
			changes.length && opened ? el( 'ul', { class: 'wea-changes wea-version__changes', id: listId, 'aria-label': __( 'What changed', D ) }, changes.map( function ( change ) {
				return el( 'li', { text: change } );
			} ) ) : null,
		] );
	}

	function historyPanel() {
		var title = __( 'History', D );
		var body = [];
		var known = knownTurns();
		var why = actionBlock();
		if ( notice ) {
			body.push( noticeBox() );
		}
		if ( ! history.loaded ) {
			body.push( el( 'div', { class: 'wea-cardbox' }, [ el( 'div', { class: 'wea-loading', role: 'status' }, [ icon( 'loader', 24 ), el( 'p', { text: __( 'Reading the versions…', D ) } ) ] ) ] ) );
		} else if ( history.error ) {
			body.push( el( 'div', { class: 'wea-cardbox' }, [ emptyState( 'alert', __( 'The versions could not be read', D ), history.error, button( __( 'Try again', D ), {
				onclick: function () {
					history.loaded = false;
					renderSide();
					loadHistory();
				},
			}, 'reload' ) ) ] ) );
		} else if ( history.versions.length === 0 ) {
			body.push( el( 'div', { class: 'wea-cardbox' }, [ emptyState( 'restore', __( 'No versions yet', D ), __( 'The first version appears after the first change to this page.', D ) ) ] ) );
		} else {
			if ( history.elsewhere.length ) {
				body.push( el( 'div', { class: 'wea-banner wea-banner--warning', role: 'status' }, [
					icon( 'alert' ),
					el( 'span', { class: 'wea-banner__text', text: sprintf( /* translators: %s: what was changed, for example "Home, the header". */ __( 'Changed in WordPress since the newest version: %s. Going back to a version keeps that state as a version of its own.', D ), history.elsewhere.join( ', ' ) ) } ),
				] ) );
			}
			var days = versionDays();
			days.forEach( function ( day ) {
				body.push( el( 'h3', { class: 'wea-day', text: day.name } ) );
				body.push( el( 'ol', { class: 'wea-cardbox wea-versions', 'aria-label': day.name }, day.versions.map( function ( version ) {
					return versionRow( version, known, why );
				} ) ) );
			} );
		}
		// A plain panel head, as Pages has: the title only.
		return el( 'section', { class: 'wea-panel wea-panel--history', 'aria-label': title }, [
			el( 'div', { class: 'wea-panel__head' }, [ el( 'h2', { class: 'wea-panel__title', tabindex: '-1', text: title } ) ] ),
			el( 'div', { class: 'wea-panel__body' }, body ),
		] );
	}

	function restore( version ) {
		var when = dayAndClock( version.at * 1000 );
		// Inside a sentence: "today, 2:41 pm".
		when = when.charAt( 0 ).toLowerCase() + when.slice( 1 );
		dialog( {
			title: __( 'Go back to this version?', D ),
			text: sprintf(
				/* translators: 1: day and time, 2: what the version changed. */
				state.live
					? __( 'Your live page returns to how it was %1$s: %2$s.', D )
					: __( 'Your page returns to how it was %1$s: %2$s.', D ),
				when,
				version.summary || __( 'Change', D )
			),
			body: el( 'p', { text: __( 'Later changes are not lost. They stay in History, so you can come back to them.', D ) } ),
			confirm: __( 'Go back', D ),
			onConfirm: function () {
				if ( actionBlock() ) {
					return { error: actionBlock() };
				}
				acting = true;
				return wp.apiFetch( { path: history.base + '/restore', method: 'POST', data: { id: version.id, post: state.post } } ).then( function ( answer ) {
					acting = false;
					if ( answer && Array.isArray( answer.versions ) ) {
						history.versions = answer.versions;
						history.elsewhere = Array.isArray( answer.edited_elsewhere ) ? answer.edited_elsewhere : [];
					}
					var text = sprintf( /* translators: %s: day and time. */ __( 'Went back to the version from %s.', D ), when );
					messages.push( { role: 'note', text: text, time: Date.now() } );
					remember();
					renderMessages();
					notice = { text: answer && typeof answer.notice === 'string' && answer.notice !== '' ? text + ' ' + answer.notice : text };
					speak( notice.text );
					afterChange( __( 'Version restored', D ) );
					return {};
				} ).catch( function ( error ) {
					acting = false;
					return { error: errorText( error, __( 'Nothing was restored. Try again.', D ) ) };
				} );
			},
		} );
	}

