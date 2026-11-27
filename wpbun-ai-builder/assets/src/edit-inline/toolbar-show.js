	function buttons() {
		return Array.prototype.filter.call( ( ui.panel.hidden ? ui.tools : ui.panel ).querySelectorAll( 'button, input' ), function ( node ) {
			return ! node.hidden;
		} );
	}

	function focused() {
		return host && host.shadowRoot.activeElement;
	}

	function act( what ) {
		if ( ! active ) {
			return;
		}
		if ( what === 'ai' ) {
			// The screen puts this text in its chat, as a click with Select does. What was typed stays, unsaved.
			var marked = active.el.closest( '[data-wpbun-ref]' ) || active.el;
			var asked = { type: 'wpbun-inline:ask-ai', ref: active.ref, slot: active.slot, label: marked.getAttribute( 'data-wpbun-label' ) || '' };
			leave();
			tell( asked );
		} else if ( what === 'bold' || what === 'italic' ) {
			format( what );
		} else if ( what === 'link' ) {
			openLink();
		} else if ( what === 'apply' ) {
			applyLink();
		} else if ( what === 'unlink' ) {
			if ( pending && pending.target ) {
				removeLink( pending.target );
			}
			closeLink( true );
		} else if ( what === 'back' ) {
			closeLink( true );
		}
	}

	function barKey( event ) {
		// Nothing typed in the toolbar is the page's business.
		event.stopPropagation();
		var list = buttons();
		var at = list.indexOf( focused() );
		var inPanel = ! ui.panel.hidden;
		if ( event.key === 'Escape' ) {
			event.preventDefault();
			if ( inPanel ) {
				closeLink( true );
			} else {
				// Out of the way until the next click or selection in the text.
				hideBar();
				backToText();
				putAway = selected();
			}
			return;
		}
		if ( event.key === 'Tab' ) {
			event.preventDefault();
			if ( inPanel ) {
				list[ ( at + ( event.shiftKey ? list.length - 1 : 1 ) ) % list.length ].focus();
			} else {
				backToText();
			}
			return;
		}
		if ( inPanel ) {
			if ( event.key === 'Enter' && event.target === ui.input ) {
				event.preventDefault();
				applyLink();
			}
			return;
		}
		var to = -1;
		if ( event.key === 'ArrowRight' || event.key === 'ArrowDown' ) {
			to = ( at + 1 ) % list.length;
		} else if ( event.key === 'ArrowLeft' || event.key === 'ArrowUp' ) {
			to = ( at + list.length - 1 ) % list.length;
		} else if ( event.key === 'Home' ) {
			to = 0;
		} else if ( event.key === 'End' ) {
			to = list.length - 1;
		} else if ( ( event.metaKey || event.ctrlKey ) && ! event.altKey && [ 'b', 'i', 'k' ].indexOf( String( event.key ).toLowerCase() ) !== -1 ) {
			event.preventDefault();
			act( { b: 'bold', i: 'italic', k: 'link' }[ String( event.key ).toLowerCase() ] );
			return;
		}
		if ( to >= 0 ) {
			event.preventDefault();
			rove( list[ to ] );
			list[ to ].focus();
		}
	}

	// One button of the toolbar is in the Tab order at a time; the arrow keys move between them.
	function rove( current ) {
		Array.prototype.forEach.call( ui.tools.querySelectorAll( 'button' ), function ( node ) {
			node.tabIndex = node === current ? 0 : -1;
		} );
	}

	function backToText() {
		if ( ! active ) {
			return;
		}
		var at = selected();
		( active.host || active.el ).focus( { preventScroll: true } );
		if ( at ) {
			select( at.start, at.end );
		}
	}

	function focusBar() {
		if ( ! active ) {
			return false;
		}
		selected();
		showBar();
		var list = buttons();
		var current = list.filter( function ( node ) {
			return node.tabIndex === 0;
		} )[ 0 ] || list[ 0 ];
		if ( ! current ) {
			return false;
		}
		rove( current );
		current.focus( { preventScroll: true } );
		return true;
	}

	function showBar() {
		if ( ! active ) {
			return;
		}
		if ( ! host ) {
			build();
		}
		var can = active.can;
		ui.bold.hidden = ! can.bold;
		ui.italic.hidden = ! can.italic;
		ui.sep.hidden = ! ( can.bold || can.italic ) || ! ( can.link || can.button );
		ui.link.hidden = ! ( can.link || can.button || can.piece );
		ui.sepAi.hidden = ! ( can.bold || can.italic || can.link || can.button || can.piece );
		var name = word( can.button ? 'button_link' : 'link' );
		ui.link.setAttribute( 'aria-label', name );
		ui.link.title = name + ' (' + ( mac ? 'Cmd+' : 'Ctrl+' ) + 'K)';
		if ( ! barOpen ) {
			rove( buttons()[ 0 ] );
		}
		barOpen = true;
		putAway = null;
		host.style.setProperty( 'display', 'block', 'important' );
		refresh();
		place();
	}

	function hideBar() {
		if ( ! host ) {
			return;
		}
		if ( ! ui.panel.hidden ) {
			closeLink( false );
		}
		barOpen = false;
		host.style.setProperty( 'display', 'none', 'important' );
	}

	// Above the text; below it when there is no room above; always inside what the preview shows.
	function place() {
		if ( ! barOpen || ! active ) {
			return;
		}
		var box = ( active.host || active.el ).getBoundingClientRect();
		var width = bar.offsetWidth;
		var height = bar.offsetHeight;
		var wide = document.documentElement.clientWidth || window.innerWidth;
		var high = window.innerHeight;
		var edge = 8;
		// The outline is 2px wide, 2px away from the text; the toolbar stands 6px off it.
		var gap = 10;
		var top = box.top - gap - height;
		var side = 'above';
		if ( top < edge ) {
			if ( box.bottom + gap + height <= high - edge ) {
				top = box.bottom + gap;
				side = 'below';
			} else {
				// A text taller than the preview: over it, at the top.
				top = edge;
				side = 'over';
			}
		}
		top = Math.max( edge, Math.min( top, high - height - edge ) );
		var left = Math.max( edge, Math.min( box.left - 4, wide - width - edge ) );
		host.style.setProperty( 'left', Math.round( left ) + 'px', 'important' );
		host.style.setProperty( 'top', Math.round( top ) + 'px', 'important' );
		host.style.setProperty( 'visibility', box.bottom < 0 || box.top > high ? 'hidden' : 'visible', 'important' );
		host.setAttribute( 'data-side', side );
	}

	function placeSoon() {
		if ( ! barOpen || placing ) {
			return;
		}
		placing = window.requestAnimationFrame( function () {
			placing = 0;
			place();
		} );
	}

	// The pressed state of Bold, Italic and Link follows the caret.
	function refresh() {
		if ( ! barOpen || ! active || active.can.button || active.can.piece ) {
			if ( host && active && ( active.can.button || active.can.piece ) ) {
				ui.link.setAttribute( 'aria-pressed', 'false' );
			}
			return;
		}
		var at = selected();
		var state = { bold: false, italic: false, link: false };
		if ( at && at.start === at.end ) {
			var selection = window.getSelection();
			var node = selection.rangeCount && active.el.contains( selection.anchorNode ) ? selection.anchorNode : pointAt( active.el, at.start, false ).node;
			for ( ; node && node !== active.el; node = node.parentNode ) {
				if ( node.nodeType === 1 ) {
					var kind = formatOf( node ).kind;
					if ( kind ) {
						state[ kind ] = true;
					}
				}
			}
		} else if ( at ) {
			var items = read( active.el );
			[ 'bold', 'italic', 'link' ].forEach( function ( kind ) {
				state[ kind ] = allHave( items, at, kind );
			} );
		}
		ui.bold.setAttribute( 'aria-pressed', String( state.bold ) );
		ui.italic.setAttribute( 'aria-pressed', String( state.italic ) );
		ui.link.setAttribute( 'aria-pressed', String( state.link ) );
	}

