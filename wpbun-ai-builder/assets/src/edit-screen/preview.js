	function setStatus( text, tone ) {
		statusTone = tone || '';
		statusText = text;
		drawStatus();
	}

	function drawStatus() {
		if ( ! ui.status ) {
			return;
		}
		var text = statusText;
		var tone = statusTone;
		if ( text === '' ) {
			if ( updatedAt ) {
				text = sprintf( /* translators: %s: "just now", "2 min ago". */ __( 'Updated %s', D ), ago( updatedAt ) );
				tone = 'ok';
			} else {
				text = state.live ? __( 'Showing your live page', D ) : __( 'Showing your draft. Visitors cannot see it yet.', D );
			}
		}
		ui.status.textContent = '';
		ui.status.className = 'wea-status' + ( tone ? ' is-' + tone : '' );
		ui.status.appendChild( icon( tone === 'busy' ? 'loader' : ( tone === 'error' ? 'alert' : ( tone === 'ok' ? 'checkCircle' : ( state.live ? 'checkCircle' : 'pencil' ) ) ) ) );
		ui.status.appendChild( el( 'span', { text: text } ) );
	}

	function reloadPreview( keepScroll ) {
		var scroll = 0;
		try {
			scroll = keepScroll && ui.frame.contentWindow ? ui.frame.contentWindow.scrollY : 0;
		} catch ( e ) {
			scroll = 0;
		}
		inline.ready = false;
		inline.dirty = 0;
		renderInline();
		ui.loading.hidden = false;
		ui.frame.onload = function () {
			ui.loading.hidden = true;
			wireFrame();
			try {
				ui.frame.contentWindow.scrollTo( 0, scroll );
			} catch ( e ) {
				// Nothing to restore.
			}
			if ( keepScroll ) {
				ui.stage.classList.add( 'is-fresh' );
				window.setTimeout( function () {
					ui.stage.classList.remove( 'is-fresh' );
				}, 1600 );
			}
			if ( statusTone === 'busy' ) {
				setStatus( '', '' );
			}
		};
		// A changing number so the browser never shows a kept copy of the page.
		ui.frame.src = state.preview + ( state.preview.indexOf( '?' ) === -1 ? '?' : '&' ) + 'wpbun_t=' + Date.now();
	}

	function setDevice( key ) {
		device = key;
		var chosen = DEVICES.filter( function ( one ) {
			return one.key === key;
		} )[ 0 ];
		// Two more pixels for the lines left and right of the sheet, so the page itself gets the full width.
		ui.sheet.style.maxWidth = chosen.width ? ( chosen.width + 2 ) + 'px' : '';
		ui.stage.classList.toggle( 'is-narrow', chosen.width > 0 );
		Array.prototype.forEach.call( ui.devices.children, function ( option ) {
			var on = option.getAttribute( 'data-device' ) === key;
			option.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			option.setAttribute( 'tabindex', on ? '0' : '-1' );
		} );
		window.setTimeout( drawSize, 260 );
	}

	function drawSize() {
		if ( ui.size && ui.frame ) {
			ui.size.textContent = ui.frame.clientWidth + ' × ' + ui.frame.clientHeight;
		}
	}

	function buildPreview() {
		ui.select = button( __( 'Select', D ), {
			variant: 'ghost',
			'aria-pressed': 'false',
			title: __( 'Pick a part of the page to change it with AI', D ),
			onclick: function () {
				setSelecting( ! selecting );
			},
		}, 'pick' );
		var reload = button( __( 'Reload', D ), {
			variant: 'ghost',
			title: __( 'Reload the preview', D ),
			onclick: function () {
				if ( inline.dirty > 0 ) {
					dialog( {
						title: __( 'Reload and lose your unsaved text changes?', D ),
						text: __( 'The text you typed into the page is not saved yet. Reloading the preview drops it.', D ),
						confirm: __( 'Reload', D ),
						tone: 'danger',
						onConfirm: function () {
							reloadPreview( true );
							return true;
						},
					} );
					return;
				}
				reloadPreview( true );
			},
		}, 'reload' );
		ui.path = el( 'span', { class: 'wea-preview__path' } );
		ui.hint = el( 'p', { class: 'wea-preview__hint', role: 'status', hidden: true, text: __( 'Click a heading, text, button or picture to ask the AI about it. Shift-click picks the whole section. Typing into texts is paused. Press Esc to stop.', D ) } );
		ui.frame = el( 'iframe', { class: 'wea-preview__frame', title: __( 'Preview of your page', D ) } );
		ui.loading = el( 'div', { class: 'wea-preview__loading', role: 'status' }, [ icon( 'loader', 20 ), el( 'span', { text: __( 'Loading the preview…', D ) } ) ] );
		ui.sheet = el( 'div', { class: 'wea-preview__sheet' }, [ ui.frame, ui.loading ] );
		ui.stage = el( 'div', { class: 'wea-preview__stage' }, [ ui.sheet ] );
		ui.status = el( 'p', { class: 'wea-status', role: 'status' } );
		ui.size = el( 'span', { class: 'wea-preview__size', title: __( 'Width and height of the preview, in pixels', D ) } );
		return el( 'section', { class: 'wea-card wea-preview', 'aria-label': __( 'Preview', D ) }, [
			el( 'div', { class: 'wea-preview__bar' }, [
				el( 'div', { class: 'wea-preview__where' }, [ ui.path ] ),
				el( 'div', { class: 'wea-preview__tools' }, [ ui.select, reload ] ),
			] ),
			ui.hint,
			ui.stage,
			el( 'div', { class: 'wea-preview__status' }, [ ui.status, ui.size ] ),
		] );
	}

