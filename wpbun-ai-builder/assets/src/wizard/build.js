	// ------------------------------------------------------------------ f. Build

	var busy = false;
	// True once the owner chose "Build with the sample text" after WPBun could not write the pages.
	var useSample = false;
	var lastConfirmed = false;

	function startBuild( confirmed ) {
		if ( busy ) {
			return;
		}
		lastConfirmed = confirmed;
		var steps = [ 'template', 'business', 'brand' ];
		for ( var i = 0; i < steps.length; i++ ) {
			if ( ! validate( steps[ i ] ) ) {
				go( steps[ i ], false );
				setFormError( S.invalid );
				focusFirstError( section( steps[ i ] ) );
				return;
			}
		}
		busy = true;
		var buildButton = section( 'pages' ).querySelector( '[data-build]' );
		buildButton.setAttribute( 'aria-busy', 'true' );
		buildButton.disabled = true;
		prepareMark().then( function ( ok ) {
			if ( ! ok ) {
				return { ok: false, data: { errors: { logo: root.querySelector( '[data-error-for="logo"]' ).textContent || S.markFailed } } };
			}
			var body = new FormData( form );
			body.delete( 'pages_off[]' );
			pagesOff.forEach( function ( slug ) {
				body.append( 'pages_off[]', slug );
			} );
			if ( confirmed ) {
				body.set( 'confirmed', '1' );
			}
			if ( confirmed === 'drafts' ) {
				body.set( 'as_drafts', '1' );
			}
			// On a site connected to WPBun, WPBun's AI writes the words (the build's first step).
			body.set( 'copy', cfg.aiReady && ! useSample ? 'ai' : 'sample' );
			return post( 'wpbun_ai_builder_start', body, true );
		} ).then( function ( result ) {
			busy = false;
			buildButton.removeAttribute( 'aria-busy' );
			buildButton.disabled = false;
			buildStarted( result, confirmed );
		} );
	}

	/** What the site answered to the start of a build: problems, a question first, or the steps to run. */
	function buildStarted( result, confirmed ) {
		if ( ! result.ok ) {
			if ( result.data.errors ) {
				showServerErrors( result.data.errors );
			} else {
				setFormError( result.data.message );
				formError.setAttribute( 'tabindex', '-1' );
				formError.focus();
			}
			return;
		}
		if ( result.data.needs_confirm ) {
			ask( { title: S.confirmTitle, items: result.data.reasons || [], text: S.confirmText, yes: S.confirmYes, other: S.confirmDrafts, no: S.confirmNo } ).then( function ( answer ) {
				if ( answer ) {
					startBuild( answer === 'other' ? 'drafts' : true );
				}
			} );
			return;
		}
		runBuild( result.data.steps || [], confirmed === 'drafts' );
	}

	function runBuild( steps, drafts ) {
		var run = { steps: steps, drafts: drafts };
		var view = section( 'build' );
		run.list = view.querySelector( '[data-build-list]' );
		run.title = view.querySelector( '[data-build-title]' );
		run.bar = view.querySelector( '[data-build-bar]' );
		run.fill = view.querySelector( '[data-build-fill]' );
		run.count = view.querySelector( '[data-build-count]' );
		run.failed = view.querySelector( '[data-build-failed]' );
		run.time = view.querySelector( '[data-build-time]' );
		run.started = Date.now();
		run.done = 0;
		run.skipped = 0;
		run.result = { home: '', front: '', ai: '' };
		run.timer = window.setInterval( function () {
			buildTick( run );
		}, 1000 );
		var one = chosen();

		building = true;
		view.querySelector( '[data-build-design]' ).textContent = one ? one.name : '';
		run.list.textContent = '';
		show( run.failed, false );
		go( 'build', true );
		window.addEventListener( 'beforeunload', warnOnLeave );
		buildTick( run );

		run.steps = run.steps.slice();
		run.items = run.steps.map( function ( step ) {
			return buildAddItem( run, step );
		} );
		buildProgress( run );

		buildRun( run, 0, false );
	}

	function warnOnLeave( event ) {
		if ( building ) {
			event.preventDefault();
			event.returnValue = S.leaveWarning;
		}
	}

	function buildTick( run ) {
		var seconds = Math.floor( ( Date.now() - run.started ) / 1000 );
		run.time.textContent = Math.floor( seconds / 60 ) + ':' + String( seconds % 60 ).padStart( 2, '0' );
	}

	function buildAddItem( run, step ) {
		var item = el( 'li', 'wwz-bstep' );
		item.setAttribute( 'data-state', 'waiting' );
		var row = el( 'div', 'wwz-bstep__row' );
		row.appendChild( el( 'span', 'wwz-bstep__mark' ) ).setAttribute( 'aria-hidden', 'true' );
		row.appendChild( el( 'span', 'wwz-bstep__label', step.label ) );
		row.appendChild( el( 'span', 'wwz-bstep__state', S.stateWaiting ) );
		item.appendChild( row );
		run.list.appendChild( item );
		return item;
	}

	function buildProgress( run ) {
		var share = run.steps.length ? run.done / run.steps.length : 1;
		run.fill.style.width = Math.round( share * 100 ) + '%';
		run.bar.setAttribute( 'aria-valuemax', String( run.steps.length ) );
		run.bar.setAttribute( 'aria-valuenow', String( run.done ) );
		run.bar.setAttribute( 'aria-valuetext', fmt( S.stepsDone, run.done, run.steps.length ) );
		run.count.textContent = fmt( S.stepsDone, run.done, run.steps.length );
	}

	function buildSetState( run, index, state ) {
		var item = run.items[ index ];
		var mark1 = item.querySelector( '.wwz-bstep__mark' );
		item.setAttribute( 'data-state', state );
		mark1.textContent = '';
		if ( state === 'done' ) {
			mark1.appendChild( icon( ICONS.check, 12 ) );
		} else if ( state === 'failed' ) {
			mark1.appendChild( icon( ICONS.cross, 12 ) );
		}
		var words = { done: S.stateDone, running: S.stateRunning, failed: S.stateFailed, waiting: S.stateWaiting, skipped: S.stateSkipped };
		item.querySelector( '.wwz-bstep__state' ).textContent = words[ state ] || '';
		if ( state === 'running' ) {
			item.setAttribute( 'aria-current', 'step' );
		} else {
			item.removeAttribute( 'aria-current' );
		}
		var fail = item.querySelector( '.wwz-bstep__fail' );
		if ( fail ) {
			item.removeChild( fail );
		}
	}

	/** The build is over or starts again: the clock stops and leaving the page is fine. */
	function buildStop( run ) {
		building = false;
		window.clearInterval( run.timer );
		window.removeEventListener( 'beforeunload', warnOnLeave );
	}

	function buildFinish( run ) {
		buildStop( run );
		showDone( run.result, run.drafts, run.skipped );
	}

	function buildRun( run, index, replace ) {
		if ( index >= run.steps.length ) {
			buildFinish( run );
			return;
		}
		run.title.textContent = S.building;
		show( run.failed, false );
		buildSetState( run, index, 'running' );
		say( fmt( S.buildingNow, run.steps[ index ].label ) );
		var body = { step: run.steps[ index ].id };
		if ( replace ) {
			body.replace = '1';
		}
		// Round 11: a cloned page is first read in this browser; the step then converts and writes it on the site.
		var ready = body.step.indexOf( 'clone:/' ) === 0 && body.step !== 'clone:/-finish' && ! run.again ? cloneCapture( run.steps[ index ] ) : Promise.resolve( { ok: true } );
		ready.then( function ( captured ) {
			return captured.ok ? post( 'wpbun_ai_builder_step', body, true ) : captured;
		} ).then( function ( answer ) {
			if ( answer.ok && answer.data && answer.data.again && ( run.again = ( run.again || 0 ) + 1 ) < 80 ) {
				// Round 11: a cloned page with many pictures is built over several requests.
				buildRun( run, index, false );
				return;
			}
			run.again = 0;
			if ( answer.ok ) {
				buildStepDone( run, index, answer.data );
				buildRun( run, index + 1, false );
			} else {
				buildStepFailed( run, index, answer.data );
			}
		} );
	}

	function buildStepDone( run, index, data ) {
		buildSetState( run, index, 'done' );
		run.done++;
		// The copy step answers with the rest of the build, planned from the words WPBun wrote.
		if ( run.steps[ index ].id === 'copy' && Array.isArray( data.steps ) ) {
			data.steps.forEach( function ( more ) {
				if ( more.id !== 'copy' ) {
					run.steps.push( more );
					run.items.push( buildAddItem( run, more ) );
				}
			} );
		}
		buildProgress( run );
		if ( data.front ) {
			run.result.front = data.view || '';
			run.result.ai = data.ai || '';
		}
		if ( data.home ) {
			run.result.home = data.home;
		}
	}

	/** A button under a failed step. */
	function buildFailButton( actions, label, primaryButton, onClick ) {
		var button = el( 'button', primaryButton ? 'wea-btn wea-btn--primary' : 'wea-btn wea-btn--secondary', label );
		button.type = 'button';
		button.addEventListener( 'click', onClick );
		actions.appendChild( button );
		return button;
	}

	/** The same answers sent again from the Pages step: for a logo to ask for once more, or to build with the sample text. */
	function buildAgain( run ) {
		buildStop( run );
		go( 'pages', false );
		startBuild( lastConfirmed );
	}

	/** A failed step: what failed, in the app's words; everything done so far stays; this step again. */
	function buildStepFailed( run, index, data ) {
		buildSetState( run, index, 'failed' );
		run.title.textContent = S.buildStopped;
		run.failed.querySelector( '[data-build-failed-text]' ).textContent = fmt( S.stepFailed, run.steps[ index ].label ) + '. ' + S.buildStoppedText;
		show( run.failed, true );
		var box = el( 'div', 'wwz-bstep__fail' );
		box.appendChild( el( 'p', '', data.message ) );
		var actions = el( 'div', 'wwz-bstep__actions' );
		var retry = buildFailButton( actions, S.stepRetry, true, function () {
			if ( logoFallback && run.done === 0 ) {
				// Nothing is built yet and the logo fell back to the initials: start again, so WPBun is asked
				// for the logo once more before the build (audit 1). Same answers, same steps.
				buildAgain( run );
				return;
			}
			buildRun( run, index, false );
		} );
		if ( data.can_replace ) {
			buildFailButton( actions, S.stepReplace, false, function () {
				ask( { title: S.replaceTitle, text: fmt( S.replaceText, run.steps[ index ].label ), yes: S.replaceYes, no: S.replaceNo } ).then( function ( yes ) {
					if ( yes ) {
						buildRun( run, index, true );
					}
				} );
			} );
		}
		if ( data.can_sample ) {
			// WPBun could not write the words: build the same website with the sample text instead.
			buildFailButton( actions, S.copySample, false, function () {
				useSample = true;
				buildAgain( run );
			} );
		}
		if ( data.can_skip ) {
			buildFailButton( actions, S.stepSkip, false, function () {
				run.skipped++;
				buildSetState( run, index, 'skipped' );
				run.done++;
				buildProgress( run );
				buildRun( run, index + 1, false );
			} );
		}
		box.appendChild( actions );
		run.items[ index ].appendChild( box );
		say( S.buildStopped + '. ' + data.message );
		retry.focus();
	}
