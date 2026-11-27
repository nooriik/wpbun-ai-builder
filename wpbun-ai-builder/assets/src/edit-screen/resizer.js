	// ------------------------------------------------------------------ the divider between the chat and the preview

	function chatWidth( value ) {
		var width = Math.min( CHAT_MAX, Math.max( CHAT_MIN, Math.round( value ) ) );
		root.style.setProperty( '--wea-chat-w', width + 'px' );
		ui.resizer.setAttribute( 'aria-valuenow', String( width ) );
		return width;
	}

	/** Keeps the chat's width for this browser and draws it. */
	function resizerSave( r ) {
		try {
			window.localStorage.setItem( CHAT_KEY, String( r.width ) );
		} catch ( e ) {
			// The width is just not remembered.
		}
		drawSize();
	}

	function resizerEnd( r, event ) {
		if ( ! r.dragging ) {
			return;
		}
		r.dragging = false;
		if ( ui.resizer.releasePointerCapture ) {
			try {
				ui.resizer.releasePointerCapture( event.pointerId );
			} catch ( e ) {
				// The pointer was let go elsewhere.
			}
		}
		ui.resizer.classList.remove( 'is-dragging' );
		ui.body.classList.remove( 'is-resizing' );
		resizerSave( r );
	}

	/** The arrow keys move the edge (far with Shift), Home and End go to the ends, Enter to the first width. */
	function resizerKey( r, event ) {
		var step = event.shiftKey ? 64 : 16;
		var next = null;
		if ( event.key === 'ArrowLeft' ) {
			next = r.width - step;
		} else if ( event.key === 'ArrowRight' ) {
			next = r.width + step;
		} else if ( event.key === 'Home' ) {
			next = CHAT_MIN;
		} else if ( event.key === 'End' ) {
			next = CHAT_MAX;
		} else if ( event.key === 'Enter' ) {
			next = CHAT_DEFAULT;
		}
		if ( next === null ) {
			return;
		}
		event.preventDefault();
		r.width = chatWidth( next );
		resizerSave( r );
	}

	function buildResizer() {
		var r = { dragging: false, width: CHAT_DEFAULT };
		var fromPointer = function ( event ) {
			// The pointer is in screen pixels and the workspace is drawn at UI_SCALE.
			r.width = chatWidth( ( event.clientX - ui.left.getBoundingClientRect().left ) / UI_SCALE );
		};
		var end = function ( event ) {
			resizerEnd( r, event );
		};
		ui.resizer = el( 'div', {
			class: 'wea-resizer',
			role: 'separator',
			'aria-orientation': 'vertical',
			'aria-label': __( 'Resize chat', D ),
			'aria-valuemin': String( CHAT_MIN ),
			'aria-valuemax': String( CHAT_MAX ),
			tabindex: '0',
			onpointerdown: function ( event ) {
				r.dragging = true;
				if ( ui.resizer.setPointerCapture ) {
					ui.resizer.setPointerCapture( event.pointerId );
				}
				ui.resizer.classList.add( 'is-dragging' );
				ui.body.classList.add( 'is-resizing' );
				event.preventDefault();
			},
			onpointermove: function ( event ) {
				if ( r.dragging ) {
					fromPointer( event );
				}
			},
			onpointerup: end,
			onpointercancel: end,
			onkeydown: function ( event ) {
				resizerKey( r, event );
			},
		} );
		try {
			var stored = Number( window.localStorage.getItem( CHAT_KEY ) );
			if ( stored ) {
				r.width = chatWidth( stored );
			} else {
				ui.resizer.setAttribute( 'aria-valuenow', String( CHAT_DEFAULT ) );
			}
		} catch ( e ) {
			ui.resizer.setAttribute( 'aria-valuenow', String( CHAT_DEFAULT ) );
		}
		return ui.resizer;
	}

