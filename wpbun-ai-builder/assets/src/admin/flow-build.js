	// -------------------------------------------------------------- the build

	function startBuild( confirmed ) {
		if ( busy ) {
			return;
		}
		setFormError( '' );
		if ( ! validateBefore( 'review' ) ) {
			return;
		}
		setBusy( true );
		brand.prepare().then( function ( ok ) {
			if ( ! ok ) {
				setBusy( false );
				go( 'brand', false );
				focusFirstError( section( 'brand' ) );
				return null;
			}
			var body = new FormData( form );
			if ( confirmed ) {
				body.set( 'confirmed', '1' );
			}
			if ( confirmed === 'drafts' ) {
				body.set( 'as_drafts', '1' );
			}
			return post( 'wpbun_ai_builder_start', body );
		} ).then( function ( result ) {
			if ( ! result ) {
				return;
			}
			setBusy( false );
			if ( ! result.ok ) {
				setFormError( result.data.message );
				if ( result.data.errors ) {
					showServerErrors( result.data.errors );
				} else {
					formError.setAttribute( 'tabindex', '-1' );
					formError.focus();
				}
				return;
			}
			if ( result.data.needs_confirm ) {
				ask( {
					title: S.confirmTitle,
					items: result.data.reasons || [],
					text: S.confirmText,
					yes: S.confirmYes,
					other: S.confirmDrafts,
					no: S.confirmNo,
				} ).then( function ( answer ) {
					if ( answer ) {
						startBuild( answer === 'other' ? 'drafts' : true );
					}
				} );
				return;
			}
			runBuild( result.data.steps || [] );
		} );
	}

	/**
	 * A step of the build, drawn with the app's class strings: the ring (turning while it runs, green with a tick
	 * when done, red with a cross when it failed, grey when skipped), its name, its sentence and its links.
	 */
	var PROGRESS = {
		item: 'group flex items-start gap-3 py-3 first:pt-0 last:pb-0',
		icon: 'mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#d1d5db] text-white group-data-[state=running]:animate-spin group-data-[state=running]:border-[#0057A5] group-data-[state=running]:border-t-transparent group-data-[state=done]:border-[#15803D] group-data-[state=done]:bg-[#15803D] group-data-[state=failed]:border-[#B91C1C] group-data-[state=failed]:bg-[#B91C1C] group-data-[state=skipped]:border-[#9ca3af] group-data-[state=skipped]:bg-[#9ca3af]',
		done: 'hidden h-3 w-3 group-data-[state=done]:block',
		failed: 'hidden h-3 w-3 group-data-[state=failed]:block',
		label: 'block text-sm font-medium text-[#141B38] group-data-[state=waiting]:text-[#6b7280]',
		state: 'block text-sm text-[#6b7280] group-data-[state=failed]:text-[#991b1b]',
		actions: 'mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 empty:hidden',
	};

	function runBuild( steps ) {
		var run = { steps: steps };
		var view = root.querySelector( '[data-build-view]' );
		var list = view.querySelector( '[data-progress]' );
		run.title = view.querySelector( '[data-build-title]' );
		run.text = view.querySelector( '[data-build-text]' );
		run.live = view.querySelector( '[data-build-live]' );
		run.links = view.querySelector( '[data-build-links]' );
		run.waitingText = run.text.textContent;
		run.skipped = 0;
		run.homeView = '';
		run.siteHome = '';
		run.running = true;
		run.warnOnLeave = function ( event ) {
			if ( run.running ) {
				event.preventDefault();
				event.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', run.warnOnLeave );

		show( form, false );
		show( nav, false );
		show( formError, false );
		show( view, true );
		list.textContent = '';
		show( run.links, false );

		run.items = run.steps.map( function ( step ) {
			var item = el( 'li', PROGRESS.item );
			item.setAttribute( 'data-state', 'waiting' );
			var icon = item.appendChild( el( 'span', PROGRESS.icon ) );
			icon.setAttribute( 'aria-hidden', 'true' );
			icon.appendChild( uiTw.icon( 'check', PROGRESS.done ) );
			icon.appendChild( uiTw.icon( 'x', PROGRESS.failed ) );
			var words = item.appendChild( el( 'span', 'min-w-0 flex-1' ) );
			words.appendChild( el( 'span', PROGRESS.label, step.label ) );
			words.appendChild( el( 'span', PROGRESS.state, S.stepWaiting ) ).setAttribute( 'data-progress-state', '' );
			words.appendChild( el( 'span', PROGRESS.actions ) ).setAttribute( 'data-progress-actions', '' );
			list.appendChild( item );
			return item;
		} );

		view.querySelector( 'h2' ).focus();
		buildRun( run, 0, false );
	}

	function buildSetState( run, index, state, sentence ) {
		var item = run.items[ index ];
		item.setAttribute( 'data-state', state );
		item.querySelector( '[data-progress-state]' ).textContent = sentence;
		item.querySelector( '[data-progress-actions]' ).textContent = '';
		if ( state === 'running' ) {
			item.setAttribute( 'aria-current', 'step' );
		} else {
			item.removeAttribute( 'aria-current' );
		}
	}

	function buildAction( run, index, label, primaryButton, onClick ) {
		var button = el( 'button', uiTw.button( primaryButton ? 'primary' : 'secondary' ), label );
		button.type = 'button';
		button.addEventListener( 'click', onClick );
		run.items[ index ].querySelector( '[data-progress-actions]' ).appendChild( button );
		return button;
	}

	function buildLink( parent, href, label, className ) {
		var anchor = el( 'a', className || uiTw.LINK, label );
		anchor.href = href;
		parent.appendChild( anchor );
		return anchor;
	}

	function buildFinish( run ) {
		run.running = false;
		window.removeEventListener( 'beforeunload', run.warnOnLeave );
		run.title.textContent = S.buildDone;
		var chosen = design();
		var toWrite = chosen && chosen.toWrite && chosen.toWrite.length ? ' ' + fmt( S.buildToWrite, chosen.toWrite.join( ', ' ) ) : '';
		run.text.textContent = ( run.siteHome ? S.buildDoneLive : S.buildDoneText ) + toWrite + ( run.skipped > 0 ? ' ' + fmt( S.buildSkipped, run.skipped ) : '' );
		run.live.textContent = S.buildDone;
		run.links.textContent = '';
		if ( run.siteHome ) {
			buildLink( run.links, run.siteHome, S.linkSite, uiTw.button( 'primary' ) );
		} else {
			// Built as drafts: the way to put it online is offered here too.
			var publish = el( 'button', uiTw.button( 'primary' ), S.publishButton );
			publish.type = 'button';
			publish.addEventListener( 'click', function () {
				publish.setAttribute( 'aria-busy', 'true' );
				publishSite( 'publish' ).then( function ( result ) {
					publish.removeAttribute( 'aria-busy' );
					if ( result && result.ok ) {
						window.location.assign( cfg.urls.overview );
					} else if ( result ) {
						run.text.textContent = result.data.message;
						run.title.focus();
					}
				} );
			} );
			run.links.appendChild( publish );
			if ( run.homeView ) {
				buildLink( run.links, run.homeView, S.linkPreview, uiTw.button( 'secondary' ) );
			}
		}
		buildLink( run.links, cfg.urls.pages, S.linkPages, uiTw.button( 'secondary' ) );
		buildLink( run.links, cfg.urls.overview, S.linkOverview, uiTw.button( 'secondary' ) );
		// The main action last, on the right, as in the app's card foot.
		run.links.appendChild( run.links.firstChild );
		show( run.links, true );
		run.title.focus();
	}

	function buildRun( run, index, replace ) {
		if ( index >= run.steps.length ) {
			buildFinish( run );
			return;
		}
		run.title.textContent = S.building;
		run.text.textContent = run.waitingText;
		buildSetState( run, index, 'running', S.stepRunning );
		run.live.textContent = fmt( S.stepCount, index + 1, run.steps.length ) + ': ' + run.steps[ index ].label;

		var body = { step: run.steps[ index ].id };
		if ( replace ) {
			body.replace = '1';
		}
		post( 'wpbun_ai_builder_step', body ).then( function ( result ) {
			if ( result.ok && result.data && result.data.again && ( run.again = ( run.again || 0 ) + 1 ) < 80 ) {
				// Round 11: a cloned page with many pictures is built over several requests.
				buildRun( run, index, false );
				return;
			}
			run.again = 0;
			if ( result.ok ) {
				buildStepDone( run, index, result.data );
				buildRun( run, index + 1, false );
			} else {
				buildStepFailed( run, index, result.data );
			}
		} );
	}

	/** A step that worked: its sentence and the links to what it made. */
	function buildStepDone( run, index, data ) {
		var label = run.steps[ index ].label;
		buildSetState( run, index, 'done', data.message || '' );
		var actions = run.items[ index ].querySelector( '[data-progress-actions]' );
		if ( data.edit ) {
			buildLink( actions, data.edit, S.linkEdit ).setAttribute( 'aria-label', S.linkEdit + ': ' + label );
		}
		if ( data.ai ) {
			buildLink( actions, data.ai, S.linkEditAi ).setAttribute( 'aria-label', S.linkEditAi + ': ' + label );
		}
		if ( data.view ) {
			buildLink( actions, data.view, S.linkView ).setAttribute( 'aria-label', S.linkView + ': ' + label );
			if ( data.front ) {
				run.homeView = data.view;
			}
		}
		if ( data.home ) {
			run.siteHome = data.home;
		}
	}

	/** A failed step: say what failed, keep everything done so far, and offer this step again. */
	function buildStepFailed( run, index, data ) {
		buildSetState( run, index, 'failed', data.message );
		run.text.textContent = S.buildStopped;
		run.live.textContent = S.buildStopped + ' ' + run.steps[ index ].label + ': ' + data.message;
		var retry = buildAction( run, index, S.stepRetry, true, function () {
			buildRun( run, index, false );
		} );
		if ( data.can_replace ) {
			buildAction( run, index, S.stepReplace, false, function () {
				ask( {
					title: S.replaceTitle,
					text: fmt( S.replaceText, run.steps[ index ].label ),
					yes: S.replaceYes,
					no: S.replaceNo,
				} ).then( function ( yes ) {
					if ( yes ) {
						buildRun( run, index, true );
					}
				} );
			} );
		}
		if ( data.can_skip ) {
			buildAction( run, index, S.stepSkip, false, function () {
				run.skipped++;
				buildSetState( run, index, 'skipped', S.stepSkipped );
				buildRun( run, index + 1, false );
			} );
		}
		retry.focus();
	}
