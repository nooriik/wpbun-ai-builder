	// ------------------------------------------------------------------ the screen

	function build() {
		root.textContent = '';

		var header = buildHeader();
		ui.rail = buildRail();
		ui.chat = buildChat();
		ui.side = el( 'div', { class: 'wea-panel', hidden: true } );
		ui.seo = el( 'div', { class: 'wea-panel wea-panel--module', 'data-panel-of': 'seo', hidden: true } );
		var preview = buildPreview();
		ui.body = el( 'div', { class: 'wea-body', 'data-show': 'panel' }, [
			ui.rail,
			( ui.left = el( 'aside', { class: 'wea-left' }, [ el( 'div', { class: 'wea-card' }, [ ui.chat, ui.side, ui.seo ] ) ] ) ),
			buildResizer(),
			el( 'main', { class: 'wea-main' }, [ preview ] ),
		] );
		// Dialogs and menus are added next to the workspace, not inside it, so they keep their full size.
		ui.app = el( 'div', { class: 'wea-app' }, [ header, ui.body ] );
		root.appendChild( ui.app );
		setTheme( dark );

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && selecting && ! root.querySelector( '.wea-overlay' ) ) {
				setSelecting( false );
			}
		} );
		window.addEventListener( 'resize', drawSize );
		window.setInterval( drawStatus, 30000 );

		// Turns the site no longer lists as undoable (taken back from the Overview, or older than the list keeps).
		var known = knownTurns();
		messages = recall().map( function ( message ) {
			if ( message.turn && known[ message.turn ] && known[ message.turn ].undone ) {
				message.undone = true;
			}
			return message;
		} );
		renderHeader();
		renderMessages();
		renderPicks();
		renderComposer();
		renderInline();
		setDevice( device );
		reloadPreview( false );
		loadOutline();
		loadHistory();
		ui.input.focus();
		try {
			if ( window.sessionStorage.getItem( NAV_KEY ) === 'pages' ) {
				// A page chosen in the Pages panel: the panel is open again, on the sections of this page.
				showPanel( 'pages' );
			}
			window.sessionStorage.removeItem( NAV_KEY );
		} catch ( e ) {
			// The chat it is.
		}
	}

	function fail( text ) {
		root.textContent = '';
		root.appendChild(
			el( 'div', { class: 'wea-fail' }, [
				el( 'p', { text: text } ),
				button( __( 'Back to WordPress', D ), { href: config.back }, 'arrowLeft' ),
			] )
		);
	}

	// Always dark: a light choice kept from the old moon button is not read.
	dark = true;
	root.setAttribute( 'data-theme', 'dark' );

	if ( ! config.post ) {
		fail( __( 'There is no page to edit yet. Build your website first under WPBun AI Builder, or open a page from the Pages list and choose Edit with AI.', D ) );
		return;
	}
	wp.apiFetch( { path: NS + '/edit/state?post=' + encodeURIComponent( config.post ) } ).then( function ( answer ) {
		state = answer;
		build();
	} ).catch( function ( error ) {
		fail( ( error && error.message ) || __( 'This page could not be opened. Go back to Pages and try again.', D ) );
	} );
}( window.wp, window.wpbunAiBuilderEdit ) );
