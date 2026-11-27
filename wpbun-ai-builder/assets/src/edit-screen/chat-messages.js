	// ------------------------------------------------------------------ the chat

	/** Which icon a change gets, from the sentence the plugin wrote for it. */
	function stepIcon( change ) {
		if ( /^Section added|^Page made|^Post/.test( change ) ) {
			return 'filePlus';
		}
		if ( /^Section removed|removed/.test( change ) ) {
			return 'trash';
		}
		if ( /^Section moved/.test( change ) ) {
			return 'move';
		}
		if ( /^Picture|^Image|^Logo/.test( change ) ) {
			return 'image';
		}
		return /^Menu/.test( change ) ? 'menu' : 'pencil';
	}

	function chip( pick, removable ) {
		var label = pick.kind === 'section' ? sprintf( /* translators: %s: section name. */ __( '%s section', D ), pick.label ) : pick.label + ( pick.text ? ' "' + pick.text + '"' : '' );
		if ( pick.kind === 'section' && pick.target !== 'page' ) {
			label = pick.label;
		}
		var children = [ icon( 'pick', 14 ), el( 'span', { class: 'wea-chip__label', title: label, text: label } ) ];
		if ( removable ) {
			children.push( el( 'button', {
				type: 'button',
				class: 'wea-chip__remove',
				'aria-label': sprintf( /* translators: %s: what was picked. */ __( 'Remove %s', D ), label ),
				title: __( 'Remove', D ),
				onclick: function () {
					picks = picks.filter( function ( other ) {
						return other !== pick;
					} );
					renderPicks();
					ui.input.focus();
				},
			}, [ icon( 'close', 12 ) ] ) );
		}
		return el( 'li', { class: 'wea-chip' + ( removable ? ' wea-chip--removable' : '' ) }, children );
	}

	function aiHead( time, working ) {
		return el( 'div', { class: 'wea-ai__head' }, [ bunny( 24, working ), el( 'span', { class: 'wea-ai__name', text: AI_NAME } ), time ? el( 'span', { class: 'wea-meta', text: clock( time ) } ) : null ] );
	}

	function checkpoint( children, label ) {
		return el( 'div', { class: 'wea-checkpoint', role: 'separator', 'aria-label': label }, [ el( 'span', { class: 'wea-checkpoint__chip' }, children ) ] );
	}

	/** What the chat shows before the first message: the AI's name and three things to ask. */
	function startCard() {
		return el( 'div', { class: 'wea-start' }, [
			el( 'div', { class: 'wea-ai__head' }, [ bunny( 32, false ), el( 'span', { class: 'wea-ai__name', text: AI_NAME } ) ] ),
			el( 'div', { class: 'wea-suggestions', role: 'group', 'aria-label': __( 'Suggestions', D ) }, [
				__( 'Make the headline shorter', D ),
				__( 'Add a questions section', D ),
				__( 'Change the phone number', D ),
			].map( function ( text ) {
				return button( text, {
					onclick: function () {
						ui.input.value = text;
						grow();
						ui.input.focus();
					},
				} );
			} ) ),
		] );
	}

	function userMessage( message ) {
		return el( 'div', { class: 'wea-msg wea-msg--user' }, [
			el( 'div', { class: 'wea-bubble' }, [
				message.picks && message.picks.length ? el( 'ul', { class: 'wea-chips', 'aria-label': __( 'Parts of the page this message is about', D ) }, message.picks.map( function ( pick ) {
					return chip( pick, false );
				} ) ) : null,
				el( 'span', { text: message.text } ),
			] ),
			el( 'p', { class: 'wea-meta', text: sprintf( /* translators: %s: time of day. */ __( 'You · %s', D ), clock( message.time ) ) } ),
		] );
	}

	/** The changes of an answer, one step each, under a line that opens and closes them. */
	function messageWork( message, changes, isLast, count ) {
		var open = message.open === undefined ? isLast : message.open;
		var steps = el( 'ul', { class: 'wea-steps', hidden: ! open }, changes.map( function ( change ) {
			return el( 'li', { class: 'wea-step' + ( message.undone ? ' is-undone' : '' ) }, [
				el( 'span', { class: 'wea-step__kind' }, [ icon( stepIcon( change ) ) ] ),
				el( 'span', { class: 'wea-step__label', text: change } ),
				el( 'span', { class: 'wea-step__state' }, message.undone ? [ el( 'span', { text: __( 'Undone', D ) } ) ] : [ icon( 'checkCircle' ), el( 'span', { class: 'wea-sr', text: __( 'Done', D ) } ) ] ),
			] );
		} ) );
		return el( 'div', { class: 'wea-work' }, [
			el( 'button', {
				type: 'button',
				class: 'wea-disclosure',
				'aria-expanded': open ? 'true' : 'false',
				onclick: function () {
					message.open = steps.hidden;
					renderMessages();
				},
			}, [ icon( 'chevronRight' ), el( 'span', { text: message.undone ? count + ' · ' + __( 'Undone', D ) : count + ' · ' + changes[ changes.length - 1 ] } ) ] ),
			steps,
		] );
	}

	/** The links and buttons under an answer: pages to open, Copy, and after an error the ways on. */
	function messageActions( message, index ) {
		var actions = [];
		( message.links || [] ).forEach( function ( link ) {
			actions.push( el( 'a', {
				class: 'wea-link',
				href: config.screen + '&post=' + encodeURIComponent( link.post ),
			}, [ icon( 'fileText', 14 ), sprintf( /* translators: %s: page or post title. */ __( 'Open "%s" here', D ), link.title ) ] ) );
		} );
		if ( ! message.error && message.text && navigator.clipboard ) {
			actions.push( linkButton( __( 'Copy', D ), 'copy', function ( event ) {
				var node = event.currentTarget;
				navigator.clipboard.writeText( message.text ).then( function () {
					node.lastChild.textContent = __( 'Copied', D );
				} ).catch( function () {} );
			} ) );
		}
		if ( message.error && message.keyUrl ) {
			actions.push( el( 'a', { class: 'wea-link', href: message.keyUrl, 'data-wea': 'add-key' }, [ icon( 'external', 14 ), __( 'Open Settings > AI', D ) ] ) );
		}
		if ( message.error && message.offer === 'use_credits' && index === messages.length - 1 ) {
			actions.push( linkButton( __( 'Use WPBun credits instead', D ), 'restore', function ( event ) {
				var node = event.currentTarget;
				node.disabled = true;
				wp.apiFetch( { path: NS + '/settings/ai-key/remove', method: 'POST', data: {} } ).then( function ( done ) {
					message.offer = '';
					messages.push( { role: 'assistant', text: ( done && done.message ) || __( 'Your key was removed from WPBun. This site’s AI uses WPBun credits again.', D ), time: Date.now() } );
					remember();
					renderMessages();
				} ).catch( function ( error ) {
					node.disabled = false;
					speak( errorText( error, config.errors.unreachable ) );
				} );
			}, { disabled: busy, 'data-offer': 'use_credits' } ) );
		}
		if ( message.error && message.retry && index === messages.length - 1 ) {
			actions.push( linkButton( __( 'Try again', D ), 'restore', function () {
				picks = message.retry.picks || [];
				renderPicks();
				send( message.retry.text );
			}, { disabled: busy } ) );
		}
		return actions;
	}

	/** The line under a turn that changed something: when it was saved, and the way back. */
	function savedLine( message, known, newest ) {
		// A turn's id is the id of its version.
		var version = history.versions.filter( function ( one ) {
			return one.id === message.turn;
		} )[ 0 ];
		var line = [ el( 'strong', { text: message.undone ? __( 'Undone', D ) : __( 'Saved', D ) } ), el( 'span', { text: '· ' + clock( message.time ) } ) ];
		if ( ! message.undone && version && version.current ) {
			line.push( el( 'span', { text: '· ' + __( 'Current', D ) } ) );
			if ( known[ message.turn ] ) {
				line.push( linkButton( __( 'Undo', D ), 'undo', function () {
					undo( message );
				}, { disabled: busy || acting, class: 'wea-link wea-undo' } ) );
			}
		} else if ( ! message.undone && version && version.can_restore !== false ) {
			line.push( linkButton( __( 'Restore', D ), 'restore', function () {
				restore( version );
			}, { disabled: busy || acting } ) );
		} else if ( ! message.undone && history.loaded && history.available ) {
			line.push( linkButton( __( 'History', D ), 'clock', function () {
				showPanel( 'history' );
			} ) );
		} else if ( ! message.undone && history.loaded && message.turn === newest && known[ message.turn ] ) {
			// A site whose plugin has no History yet: the newest change can still be taken back.
			line.push( linkButton( __( 'Undo', D ), 'undo', function () {
				undo( message );
			}, { disabled: busy || acting, class: 'wea-link wea-undo' } ) );
		}
		return line;
	}

	/** One answer of the AI: its changes, its words, its actions, and the saved line under it. */
	function aiMessage( list, message, index, lastAi, known, newest ) {
		var changes = message.changes || [];
		var body = [ aiHead( message.time, false ) ];
		var count = sprintf( /* translators: %d: number of changes. */ _n( '%d change', '%d changes', changes.length, D ), changes.length );
		if ( changes.length ) {
			body.push( messageWork( message, changes, index === lastAi, count ) );
		}
		if ( message.error ) {
			body.push( el( 'p', { class: 'wea-ai__text wea-ai__text--error', role: 'alert', text: message.text } ) );
		} else {
			body.push( el( 'p', { class: 'wea-ai__text', text: message.text } ) );
		}
		if ( changes.length && ! message.undone ) {
			body.push( el( 'div', {}, [ el( 'span', { class: 'wea-summary' }, [
				el( 'span', {}, [ icon( 'pencil', 14 ), count ] ),
				message.seconds ? el( 'span', {}, [ icon( 'clock', 14 ), sprintf( /* translators: %d: seconds. */ __( '%d s', D ), Math.max( 1, Math.round( message.seconds ) ) ) ] ) : null,
			] ) ] ) );
		}
		var actions = messageActions( message, index );
		if ( actions.length ) {
			body.push( el( 'div', { class: 'wea-ai__actions' }, actions ) );
		}
		list.appendChild( el( 'div', { class: 'wea-msg wea-msg--ai' }, body ) );

		// The line under a turn that changed something: when it was saved, and the way back.
		if ( message.turn ) {
			var line = savedLine( message, known, newest );
			list.appendChild( checkpoint( line, __( 'Version saved', D ) ) );
		}
	}

	function renderMessages() {
		if ( ! ui.items ) {
			return;
		}
		var list = ui.items;
		var known = knownTurns();
		var newest = newestTurn();
		var lastAi = -1;
		messages.forEach( function ( message, index ) {
			if ( message.role === 'assistant' ) {
				lastAi = index;
			}
		} );
		list.textContent = '';

		if ( messages.length === 0 && ! busy ) {
			list.appendChild( startCard() );
		}

		messages.forEach( function ( message, index ) {
			if ( message.role === 'note' ) {
				list.appendChild( checkpoint( [ icon( 'restore', 12 ), el( 'span', { class: 'wea-checkpoint__label', text: message.text } ) ], message.text ) );
				return;
			}
			if ( message.role === 'user' ) {
				list.appendChild( userMessage( message ) );
				return;
			}

			aiMessage( list, message, index, lastAi, known, newest );
		} );

		if ( busy ) {
			list.appendChild( ui.working );
		}
		ui.log.scrollTop = ui.log.scrollHeight;
	}

