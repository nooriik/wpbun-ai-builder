	// ------------------------------------------------------------------ a dialog

	/**
	 * One dialog at a time. `options`: title, text, body (a node), confirm (label), tone ("primary" | "danger"),
	 * wide, onConfirm (may return a promise; a rejection or `{ error }` keeps the dialog open with that sentence).
	 */
	function dialog( options ) {
		var m = { options: options, opener: document.activeElement, working: false };
		m.error = el( 'p', { class: 'wea-field__error', role: 'alert', hidden: true } );
		// Without something to confirm it is a dialog to read, with one Close button (the app's Modal does the same).
		m.reading = ! options.onConfirm;
		m.confirm = m.reading ? null : button( options.confirm, { variant: options.tone || 'primary' } );
		m.cancel = button( m.reading ? __( 'Close', D ) : __( 'Cancel', D ), {} );
		m.close = function () {
			dialogClose( m );
		};
		m.onKey = function ( event ) {
			dialogKey( m, event );
		};
		m.box = dialogBox( m );
		m.overlay = el( 'div', { class: 'wea-overlay' }, [ m.box ] );
		m.cancel.addEventListener( 'click', m.close );
		m.overlay.addEventListener( 'mousedown', function ( event ) {
			if ( event.target === m.overlay ) {
				m.close();
			}
		} );
		( m.confirm || m.cancel ).addEventListener( 'click', function () {
			dialogConfirm( m );
		} );
		document.addEventListener( 'keydown', m.onKey, true );
		root.appendChild( m.overlay );
		var start = m.box.querySelector( '[data-autofocus]' ) || m.confirm || m.cancel;
		start.focus();
		return { close: m.close, confirm: m.confirm };
	}

	function dialogBox( m ) {
		var options = m.options;
		var titleId = 'wea-dialog-title';
		return el( 'div', { class: 'wea-modal' + ( options.wide ? ' wea-modal--wide' : '' ), role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': titleId }, [
			el( 'div', { class: 'wea-modal__head' }, [
				el( 'h3', { class: 'wea-modal__title', id: titleId, text: options.title } ),
				iconButton( 'close', __( 'Close', D ), { onclick: function () {
					m.close();
				} } ),
			] ),
			el( 'div', { class: 'wea-modal__body' }, [
				options.text ? el( 'p', { class: 'wea-modal__text', text: options.text } ) : null,
				options.body ? el( 'div', { class: 'wea-modal__content' }, [ options.body ] ) : null,
				m.error,
			] ),
			el( 'div', { class: 'wea-modal__foot' }, [ m.cancel, m.confirm ] ),
		] );
	}

	function dialogClose( m ) {
		if ( m.working ) {
			return;
		}
		m.overlay.remove();
		document.removeEventListener( 'keydown', m.onKey, true );
		if ( m.opener && m.opener.focus && document.contains( m.opener ) ) {
			m.opener.focus();
		}
	}

	function dialogFail( m, text ) {
		m.error.textContent = text;
		m.error.hidden = false;
	}

	/**
	 * Escape closes; Tab stays inside. Not the trap of ui/dialog (the wizard's): this one also takes the focus back
	 * when it is outside the dialog, counts selects and text areas as stops, and leaves a heading alone.
	 */
	function dialogKey( m, event ) {
		if ( event.key === 'Escape' ) {
			event.stopPropagation();
			m.close();
			return;
		}
		if ( event.key !== 'Tab' ) {
			return;
		}
		var stops = Array.prototype.filter.call( m.box.querySelectorAll( 'button, [href], input, select, textarea' ), function ( node ) {
			return ! node.disabled && node.offsetParent !== null;
		} );
		var first = stops[ 0 ];
		var last = stops[ stops.length - 1 ];
		if ( ! m.box.contains( document.activeElement ) ) {
			event.preventDefault();
			first.focus();
		} else if ( event.shiftKey && document.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	/** The confirm button: runs onConfirm, waits for what it promises, and closes unless that says `{ error }`. */
	function dialogConfirm( m ) {
		if ( m.working || m.reading ) {
			return;
		}
		m.error.hidden = true;
		var result;
		try {
			result = m.options.onConfirm( function ( text ) {
				dialogFail( m, text );
			} );
		} catch ( e ) {
			result = false;
		}
		if ( result === false ) {
			return;
		}
		m.working = true;
		m.confirm.disabled = true;
		m.confirm.setAttribute( 'aria-busy', 'true' );
		m.cancel.disabled = true;
		Promise.resolve( result ).then( function ( answer ) {
			m.working = false;
			m.confirm.disabled = false;
			m.confirm.removeAttribute( 'aria-busy' );
			m.cancel.disabled = false;
			if ( answer && answer.error ) {
				dialogFail( m, answer.error );
				return;
			}
			m.close();
		} );
	}
