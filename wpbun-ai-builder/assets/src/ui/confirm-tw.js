// ---------------------------------------------------------------------- ui/confirm-tw: the app's confirm Modal

/*
 * A yes or no question in the WPBun app's Modal, on a native <dialog> (uiTw strings; needs ui/tw.js, ui/dialog.js
 * and ui/dialog-native.js in the bundle). One dialog per page, made on first use inside `host` so the screen's
 * Tailwind (scoped to .wbs) reaches it. Escape and Cancel say no; Cancel has the focus first, as in the app.
 * Hooks: [data-confirm], #wbs-dialog-title, #wbs-dialog-text, [data-wbs="dialog-yes"], [data-wbs="dialog-no"].
 */
var uiConfirmTw = ( function () {
	var dialog = null;

	function part( tag, className, attrs, children ) {
		var node = document.createElement( tag );
		node.className = className;
		Object.keys( attrs ).forEach( function ( key ) {
			node.setAttribute( key, attrs[ key ] );
		} );
		( children || [] ).forEach( function ( child ) {
			node.appendChild( child );
		} );
		return node;
	}

	function make( host, cancel ) {
		var no = part( 'button', uiTw.button( 'secondary' ), { type: 'button', 'data-wbs': 'dialog-no' } );
		no.textContent = cancel;
		var node = part( 'dialog', uiTw.DIALOG + ' max-w-md', { 'aria-labelledby': 'wbs-dialog-title', 'aria-describedby': 'wbs-dialog-text', 'data-confirm': '', 'data-wbs': 'dialog' }, [
			part( 'div', uiTw.DIALOG_HEAD, {}, [ part( 'h2', uiTw.DIALOG_TITLE, { id: 'wbs-dialog-title', tabindex: '-1' } ) ] ),
			part( 'div', uiTw.DIALOG_BODY, {}, [ part( 'p', '', { id: 'wbs-dialog-text' } ) ] ),
			part( 'div', uiTw.DIALOG_FOOT, {}, [ no, part( 'button', uiTw.button( 'danger' ), { type: 'button', 'data-wbs': 'dialog-yes' } ) ] ),
		] );
		host.appendChild( node );
		return node;
	}

	/**
	 * Ask. Resolves true for yes.
	 *
	 * @param {Element} host The screen's .wbs wrapper.
	 * @param {{title: string, text: string, yes: string, no: string, tone: ?string}} opts tone 'primary' for a yes that
	 *        destroys nothing (blue), red otherwise.
	 */
	function ask( host, opts ) {
		if ( ! dialog || ! document.body.contains( dialog ) ) {
			dialog = make( host, opts.no );
		}
		var yes = dialog.querySelector( '[data-wbs="dialog-yes"]' );
		var no = dialog.querySelector( '[data-wbs="dialog-no"]' );
		yes.className = uiTw.button( opts.tone === 'primary' ? 'primary' : 'danger' );
		return uiDialog.ask( {
			title: dialog.querySelector( '#wbs-dialog-title' ),
			text: dialog.querySelector( '#wbs-dialog-text' ),
			yes: yes,
			no: no,
			focus: no,
		}, { title: opts.title, text: opts.text, yes: opts.yes, no: opts.no }, uiDialogNative.shell( dialog, true ) );
	}

	return { ask: ask };
} )();
