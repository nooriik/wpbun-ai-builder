	// ------------------------------------------------------------------ steps

	var COUNTED = [ 'template', 'business', 'brand', 'pages', 'build' ];
	var NAMES = {};
	all( root, '[data-steps] [data-for]' ).forEach( function ( item ) {
		NAMES[ item.getAttribute( 'data-for' ) ] = item.querySelector( '.wwz-steps__label' ).textContent;
	} );
	// Round 8: `scratch` is "Start from scratch" (the base design, its pages planned for the business).
	var path = cfg.path === 'scratch' ? 'scratch' : cfg.path === 'ai' && cfg.aiReady ? 'ai' : 'template';
	var current = '';
	var furthest = 0;
	var building = false;

	function order() {
		if ( path === 'scratch' ) {
			return [ 'welcome', 'business', 'brand', 'pages', 'build', 'done' ];
		}
		return path === 'ai' ? [ 'welcome', 'business', 'template', 'brand', 'pages', 'build', 'done' ] : [ 'welcome', 'template', 'business', 'brand', 'pages', 'build', 'done' ];
	}

	function counted() {
		return order().filter( function ( step ) {
			return COUNTED.indexOf( step ) !== -1;
		} );
	}

	function section( step ) {
		return root.querySelector( 'section[data-step="' + step + '"]' );
	}

	/** The step list in the top bar, in the order of the path. */
	function drawSteps() {
		var nav = root.querySelector( '[data-steps]' );
		var list = nav.querySelector( 'ol' );
		var steps = counted();
		var at = steps.indexOf( current );
		// A step this path skips (the template, when starting from scratch) is not in the list.
		all( list, '[data-for]' ).forEach( function ( item ) {
			show( item, steps.indexOf( item.getAttribute( 'data-for' ) ) !== -1 );
		} );
		steps.forEach( function ( step, index ) {
			var item = list.querySelector( '[data-for="' + step + '"]' );
			list.appendChild( item );
			item.querySelector( '.wwz-steps__digit' ).textContent = String( index + 1 );
			var done = at === -1 ? current === 'done' : index < at;
			item.classList.toggle( 'is-done', done );
			item.classList.toggle( 'is-now', index === at );
			var button = item.querySelector( 'button' );
			// A step that was reached before can be opened again, never during or after the build.
			button.disabled = building || current === 'done' || step === 'build' || index > furthest || index === at;
			if ( index === at ) {
				button.setAttribute( 'aria-current', 'step' );
			} else {
				button.removeAttribute( 'aria-current' );
			}
			item.querySelector( '[data-step-state]' ).textContent = index === at ? ', ' + S.stepNow : done ? ', ' + S.stepDone : '';
		} );
		var small = nav.querySelector( '[data-steps-small]' );
		// The step count is said once, in the top bar (on a phone, as this small line); not again over the title.
		small.textContent = at === -1 ? '' : fmt( S.stepOf, at + 1, steps.length, NAMES[ current ] || '' );
		show( nav.querySelector( 'ol' ), current !== 'welcome' );
		nav.style.visibility = current === 'welcome' ? 'hidden' : '';
		var share = current === 'done' ? 1 : at === -1 ? 0 : at / steps.length;
		root.querySelector( '[data-bar]' ).style.width = Math.round( share * 100 ) + '%';
	}

	function go( step, focus ) {
		if ( order().indexOf( step ) === -1 ) {
			step = 'welcome';
		}
		current = step;
		root.setAttribute( 'data-step', step );
		order().forEach( function ( name ) {
			show( section( name ), name === step );
		} );
		var at = counted().indexOf( step );
		if ( at > furthest ) {
			furthest = at;
		}
		setFormError( '' );
		if ( step === 'template' ) {
			drawGallery();
		} else if ( step === 'business' ) {
			// Round 10: the card of "Start from a website" shows on that path only.
			syncWebsite();
		} else if ( step === 'brand' ) {
			all( root, '[data-scratch-only]' ).forEach( function ( node ) {
				show( node, path === 'scratch' );
			} );
			syncDesign();
			// A site started from scratch has no template: its colours are called the suggested ones.
			all( root, '[data-design-colours]' ).forEach( function ( node ) {
				if ( ! node.hasAttribute( 'data-template-colours' ) ) {
					node.setAttribute( 'data-template-colours', node.textContent );
				}
				node.textContent = path === 'scratch' ? node.getAttribute( 'data-design-colours' ) : node.getAttribute( 'data-template-colours' );
			} );
			syncBrand();
			loadPreview( true );
		} else if ( step === 'pages' ) {
			drawPages();
		}
		drawSteps();
		main.scrollTop = 0;
		if ( focus ) {
			var heading = section( step ).querySelector( 'h1' );
			if ( heading ) {
				heading.focus();
			}
		}
		if ( step !== 'build' ) {
			save( true );
		}
	}

	function next() {
		var list = order();
		var at = list.indexOf( current );
		if ( ! validate( current ) ) {
			focusFirstError( section( current ) );
			return;
		}
		if ( current === 'pages' ) {
			startBuild( false );
			return;
		}
		go( list[ Math.min( list.length - 1, at + 1 ) ], true );
	}

	function back() {
		var list = order();
		go( list[ Math.max( 0, list.indexOf( current ) - 1 ) ], true );
	}

