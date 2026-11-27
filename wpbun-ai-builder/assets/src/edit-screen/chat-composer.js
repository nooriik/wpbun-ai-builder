	function renderPicks() {
		ui.picks.textContent = '';
		picks.forEach( function ( pick ) {
			ui.picks.appendChild( chip( pick, true ) );
		} );
		ui.picks.hidden = picks.length === 0;
		ui.input.placeholder = picks.length ? __( 'What should change here?', D ) : __( 'Ask for a change…', D );
	}

	/** Why a message cannot be sent right now, for the customer to read; empty when it can. */
	function sendBlock() {
		if ( ! state.connected ) {
			return state.connect || ! state.key_url ? __( 'Connect your WPBun account to use AI.', D ) : __( 'Add your Claude API key to use AI.', D );
		}
		if ( inline.dirty > 0 ) {
			return sprintf(
				/* translators: %d: number of unsaved changes. */
				_n( 'You have %d unsaved text change. Save or discard it first: the AI works on the saved page.', 'You have %d unsaved text changes. Save or discard them first: the AI works on the saved page.', inline.dirty, D ),
				inline.dirty
			);
		}
		return acting ? __( 'One change is being saved. Send your message when it is done.', D ) : '';
	}

	function grow() {
		ui.input.style.height = 'auto';
		ui.input.style.height = Math.min( ui.input.scrollHeight, 160 ) + 'px';
		renderComposer();
	}

	function renderComposer() {
		if ( ! ui.send ) {
			return;
		}
		var why = sendBlock();
		var empty = ui.input.value.trim() === '';
		ui.input.disabled = busy;
		ui.send.disabled = busy || empty || why !== '';
		ui.send.title = busy ? __( 'The AI is working. Wait for its reply.', D ) : ( why || ( empty ? __( 'Type a message first', D ) : __( 'Send', D ) ) );
		ui.why.hidden = why === '';
		ui.whyText.textContent = why;
	}

	var workingTimer = null;

	function setBusy( on ) {
		busy = on;
		ui.dot.hidden = ! on;
		window.clearInterval( workingTimer );
		if ( on ) {
			var started = Date.now();
			var tick = function () {
				var seconds = Math.floor( ( Date.now() - started ) / 1000 );
				var line = seconds < 8 ? __( 'Thinking about your request', D ) : ( seconds < 20 ? __( 'Planning the changes', D ) : __( 'Writing the changes', D ) );
				if ( ui.workingLine.textContent !== line ) {
					ui.workingLine.textContent = line;
				}
				ui.workingTime.textContent = Math.floor( seconds / 60 ) + ':' + ( '0' + ( seconds % 60 ) ).slice( -2 );
			};
			tick();
			workingTimer = window.setInterval( tick, 1000 );
			speak( __( 'The AI is working on your request.', D ) );
		}
		renderComposer();
		renderMessages();
		renderSide();
	}

	/** Parse a changed page with the editor's own code: how many blocks would the editor call invalid? */
	function invalidBlocks( content ) {
		if ( ! wp.blocks || ! wp.blocks.parse ) {
			return 0;
		}
		if ( wp.blockLibrary && wp.blockLibrary.registerCoreBlocks && ! wp.blocks.getBlockType( 'core/paragraph' ) ) {
			wp.blockLibrary.registerCoreBlocks();
		}
		var bad = 0;
		var walk = function ( blocks ) {
			blocks.forEach( function ( block ) {
				if ( block.isValid === false ) {
					bad++;
				}
				walk( block.innerBlocks || [] );
			} );
		};
		try {
			walk( wp.blocks.parse( content ) );
		} catch ( e ) {
			return 1;
		}
		return bad;
	}

	/** What the chat shows for an answer of POST /edit/chat: the reply and its changes, or why it did not work. */
	function chatAnswer( answer, failed, started ) {
		if ( ! answer || ! answer.ok ) {
			var out = failed( ( answer && answer.message ) || config.errors.unreachable, answer && answer.status === 'refused' );
			// Round 7: the site's own Claude key was refused; the switch to WPBun credits is the customer's choice.
			if ( answer && answer.offer === 'use_credits' ) {
				out.offer = 'use_credits';
			}
			// No Claude key on a site without a WPBun account: a link to Settings > AI.
			if ( answer && answer.key_url ) {
				out.keyUrl = answer.key_url;
			}
			return out;
		}
		var broken = ( answer.check || [] ).reduce( function ( sum, item ) {
			return sum + invalidBlocks( item.content );
		}, 0 );
		if ( broken > 0 && answer.turn ) {
			// Never leave a block the editor cannot open: take the whole turn back.
			return wp.apiFetch( { path: NS + '/edit/undo', method: 'POST', data: { turn: answer.turn } } ).then( function () {
				return failed( config.errors.invalid_blocks, false );
			} );
		}
		if ( answer.state ) {
			state = answer.state;
		}
		return {
			role: 'assistant',
			text: answer.reply,
			time: Date.now(),
			changes: answer.changes || [],
			turn: answer.turn || null,
			links: answer.links || [],
			seconds: ( Date.now() - started ) / 1000,
		};
	}

	function chatDone( message ) {
		messages.push( message );
		remember();
		setBusy( false );
		speak( message.text );
		if ( message.turn ) {
			renderHeader();
			afterChange( '' );
		}
		if ( panel === 'chat' ) {
			ui.input.focus();
		}
	}

	function send( given ) {
		var text = ( typeof given === 'string' ? given : ui.input.value ).trim();
		if ( busy || text === '' || ! state ) {
			return;
		}
		var why = sendBlock();
		if ( why ) {
			speak( why );
			renderComposer();
			return;
		}
		var sentPicks = picks.slice();
		var past = messages.filter( function ( message ) {
			return ! message.error && message.role !== 'note';
		} ).slice( -8 ).map( function ( message ) {
			return { role: message.role === 'user' ? 'user' : 'assistant', text: message.text + ( message.undone ? ' ' + '(The customer undid this change.)' : '' ) };
		} );
		messages.push( { role: 'user', text: text, time: Date.now(), picks: sentPicks } );
		ui.input.value = '';
		picks = [];
		renderPicks();
		grow();
		setSelecting( false );
		setBusy( true );
		var started = Date.now();
		var failed = function ( sentence, refused ) {
			return { role: 'assistant', text: sentence, time: Date.now(), error: ! refused, retry: refused ? null : { text: text, picks: sentPicks } };
		};

		wp.apiFetch( {
			path: NS + '/edit/chat',
			method: 'POST',
			data: {
				post: state.post,
				message: text,
				history: past,
				picked: sentPicks.map( function ( pick ) {
					return { target: pick.target, ref: pick.ref, section: pick.section, kind: pick.kind, label: pick.label };
				} ),
			},
		} ).then( function ( answer ) {
			return chatAnswer( answer, failed, started );
		} ).catch( function ( error ) {
			return failed( errorText( error, config.errors.unreachable ), false );
		} ).then( function ( message ) {
			chatDone( message );
		} );
	}

	/** Take the newest chat turn back (only offered on a site whose plugin has no History yet). */
	function undo( message ) {
		if ( busy || acting ) {
			return;
		}
		acting = true;
		renderMessages();
		wp.apiFetch( { path: NS + '/edit/undo', method: 'POST', data: { turn: message.turn } } ).then( function () {
			acting = false;
			message.undone = true;
			remember();
			renderMessages();
			speak( __( 'The change was undone. Your page is as it was before that message.', D ) );
			afterChange( __( 'Change undone', D ) );
		} ).catch( function ( error ) {
			acting = false;
			messages.push( { role: 'assistant', text: errorText( error, __( 'The change was not undone. Try again.', D ) ), time: Date.now(), error: true } );
			renderMessages();
		} );
	}

	function buildChat() {
		ui.items = el( 'div', { class: 'wea-log__items' } );
		ui.log = el( 'div', { class: 'wea-log', role: 'log', 'aria-live': 'polite', 'aria-relevant': 'additions', 'aria-label': __( 'Conversation', D ), tabindex: '0' }, [ ui.items ] );
		ui.workingLine = el( 'span', { class: 'wea-shimmer wea-working__line', role: 'status', 'aria-live': 'polite' } );
		ui.workingTime = el( 'span', { class: 'wea-work__time', 'aria-label': __( 'Time so far', D ) } );
		ui.working = el( 'div', { class: 'wea-msg wea-msg--ai wea-working' }, [
			aiHead( 0, true ),
			el( 'div', { class: 'wea-work' }, [
				el( 'div', { class: 'wea-work__activity' }, [ ui.workingLine, ui.workingTime ] ),
				el( 'div', { class: 'wea-skeleton', 'aria-hidden': 'true' }, [ el( 'span' ), el( 'span' ), el( 'span' ) ] ),
			] ),
		] );
		ui.picks = el( 'ul', { class: 'wea-chips', hidden: true, 'aria-label': __( 'Parts of the page this message is about', D ) } );
		ui.input = el( 'textarea', {
			class: 'wea-composer__input',
			rows: '1',
			'aria-label': __( 'Message to the AI', D ),
			'aria-describedby': 'wea-composer-hint',
			placeholder: __( 'Ask for a change…', D ),
			maxlength: '4000',
			oninput: grow,
			onkeydown: function ( event ) {
				if ( event.key === 'Enter' && ! event.shiftKey && ! event.isComposing ) {
					event.preventDefault();
					send();
				}
			},
		} );
		ui.send = el( 'button', { type: 'submit', class: 'wea-composer__send', 'aria-label': __( 'Send', D ), disabled: true }, [ icon( 'arrowUp' ) ] );
		ui.whyText = el( 'span' );
		ui.why = el( 'p', { class: 'wea-banner wea-banner--warning wea-composer__why', role: 'status', hidden: true }, [ icon( 'alert' ), ui.whyText ] );
		var composer = el( 'form', {
			class: 'wea-composer',
			onsubmit: function ( event ) {
				event.preventDefault();
				send();
			},
		}, [ ui.picks, ui.input, el( 'div', { class: 'wea-composer__row' }, [ ui.send ] ) ] );
		return el( 'section', { class: 'wea-panel', 'aria-label': __( 'Chat with the AI', D ) }, [
			el( 'div', { class: 'wea-chat__tab' }, [
				el( 'h2', { text: __( 'Chat', D ) } ),
				iconButton( 'clock', __( 'History of changes', D ), {
					class: 'wea-iconbtn--small',
					onclick: function () {
						showPanel( 'history' );
					},
				} ),
			] ),
			ui.log,
			el( 'div', { class: 'wea-chat__foot' }, [
				ui.why,
				composer,
				el( 'p', { class: 'wea-sr', id: 'wea-composer-hint', text: __( 'Enter sends. Shift and Enter starts a new line.', D ) } ),
			] ),
		] );
	}

