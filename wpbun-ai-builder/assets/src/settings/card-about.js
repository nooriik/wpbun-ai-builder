	/** How the connection to WPBun stands (the About tab here; the Connection tab of WPBun AI Builder Pro too). */
	var CONNECTION_STATE = {
		connected: [ __( 'Connected', D ), 'success' ],
		not_connected: [ __( 'Not connected', D ), 'neutral' ],
		incomplete: [ __( 'Not complete', D ), 'warning' ],
		config: [ __( 'Set in wp-config.php', D ), 'info' ],
	};

	function setStatus( from, tone, message ) {
		var line = from.closest( '[data-card]' ).querySelector( '[data-card-foot] [data-wbs="status"]' );
		if ( line ) {
			redrawStatus( line, { tone: tone, message: message } );
		}
	}

	function redrawStatus( line, one ) {
		line.className = uiTw.STATUS + ' ' + ( uiTw.STATUS_TONE[ one.tone ] || uiTw.STATUS_TONE.info );
		line.textContent = '';
		line.appendChild( icon( one.tone === 'success' ? 'check' : 'alert' ) );
		line.appendChild( document.createTextNode( one.message ) );
	}

	function connectionWords() {
		var c = view.connection;
		var words = ( CONNECTION_STATE[ c.state ] || CONNECTION_STATE.not_connected )[ 0 ];
		return c.state === 'config' ? words + ( c.working ? '' : ' ' + __( '(not complete)', D ) ) : words;
	}

	/** The facts for support, as label and value. Nothing secret, nothing about a person but the site's address. */
	function facts() {
		var a = view.about;
		var list = [
			[ __( 'Plugin', D ), 'WPBun AI Builder ' + a.plugin ],
			[ __( 'Design', D ), a.design || __( 'None yet', D ) ],
			[ __( 'Theme', D ), a.theme ],
			[ __( 'WordPress', D ), a.wordpress + ( a.multisite ? ' ' + __( '(multisite)', D ) : '' ) ],
			[ __( 'PHP', D ), a.php ],
			[ __( 'Connection to WPBun', D ), connectionWords() + ', ' + view.connection.endpoint ],
			[ __( 'WPBun Connector', D ), view.connection.connector ? __( 'Installed', D ) : __( 'Not found', D ) ],
			[ __( 'Edit with AI versions', D ), sprintf( _n( '%d stored', '%d stored', view.history.count, D ), view.history.count ) ],
		];
		if ( a.seo ) {
			list.push( [ __( 'SEO', D ), a.seo ] );
		}
		list.push( [ __( 'Site address', D ), a.site ] );
		return list;
	}

	function aboutCard( flash ) {
		var list = h( 'dl', { class: 'space-y-3', 'data-wbs': 'facts' } );
		facts().forEach( function ( one ) {
			list.appendChild( h( 'div', { class: 'flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-6' }, [
				h( 'dt', { class: 'shrink-0 text-sm font-medium text-[#141B38]', text: one[ 0 ] } ),
				h( 'dd', { class: 'min-w-0 break-words text-sm text-[#6b7280] sm:text-right', text: one[ 1 ] } ),
			] ) );
		} );
		var foot = [
			status( flash ),
			button( __( 'Copy details for support', D ), 'secondary', {
				'data-wbs': 'copy',
				onclick: function ( event ) {
					var from = event.currentTarget;
					var text = facts().map( function ( one ) {
						return one[ 0 ] + ': ' + one[ 1 ];
					} ).join( '\n' ) + '\n';
					copy( text ).then( function () {
						setStatus( from, 'success', __( 'Copied. Paste it into your message to WPBun support.', D ) );
					}, function () {
						setStatus( from, 'error', __( 'Your browser did not allow copying. Select the details above and copy them by hand.', D ) );
					} );
				},
			}, 'copy' ),
		];
		// The welcome banner of Overview and Settings, once this user closed it: a way to see it again.
		if ( view.about.welcome && view.about.welcome.hidden ) {
			foot.splice( 1, 0, h( 'a', { class: uiTw.button( 'link' ), href: view.about.welcome.show_url, 'data-wbs': 'welcome-show', text: __( 'Show the welcome banner again', D ) } ) );
		}
		var about = card( 'about', __( 'About this site', D ), __( 'Versions and state, for WPBun support. No keys and no personal details are included.', D ), null, [ list ], foot );
		if ( config.logo ) {
			about.insertBefore( h( 'img', { class: 'mb-4 h-8 w-auto', src: config.logo, alt: 'WPBun', width: '136', height: '40' } ), about.firstChild );
		}
		return about;
	}

	function copy( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve, reject ) {
			var area = h( 'textarea', { 'aria-hidden': 'true', style: 'position:fixed;top:0;left:-9999px;' } );
			area.value = text;
			document.body.appendChild( area );
			area.select();
			var done = false;
			try {
				done = document.execCommand( 'copy' );
			} catch ( e ) {
				done = false;
			}
			area.remove();
			( done ? resolve : reject )();
		} );
	}

