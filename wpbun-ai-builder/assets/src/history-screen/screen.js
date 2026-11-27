/*
 * WPBun AI Builder > History: a row's Undo asks first in the app's confirm Modal (ui/confirm-tw), then takes the
 * change back: a version through POST /edit/undo { turn }, a step of the website builder through admin-ajax
 * wpbun_ai_builder_undo { entry }. On success the page is loaded again, so the list shows the undo; on a failure the
 * line above the table says so. The words come from data-* on the screen's root (PHP).
 */
var wbhRoot = document.querySelector( '[data-history-root]' );
if ( wbhRoot ) {
	var wbhBusy = false;
	var wbhLine = wbhRoot.querySelector( '[data-history-line]' );

	var wbhFail = function ( sentence ) {
		wbhLine.querySelector( '[data-history-line-text]' ).textContent = sentence || wbhRoot.getAttribute( 'data-failed' );
		wbhLine.hidden = false;
		wbhLine.focus();
	};

	var wbhSend = function ( button ) {
		if ( button.getAttribute( 'data-source' ) === 'log' ) {
			var form = new window.FormData();
			form.append( 'action', 'wpbun_ai_builder_undo' );
			form.append( 'nonce', wbhRoot.getAttribute( 'data-ajax-nonce' ) );
			form.append( 'entry', button.getAttribute( 'data-history-undo' ) );
			return window.fetch( wbhRoot.getAttribute( 'data-ajax' ), { method: 'POST', credentials: 'same-origin', body: form } )
				.then( function ( answer ) {
					return answer.json();
				} )
				.then( function ( data ) {
					return { ok: !! ( data && data.success ), message: data && data.data && data.data.message };
				} );
		}
		return uiRest.rest( {
			url: wbhRoot.getAttribute( 'data-rest' ),
			method: 'POST',
			nonce: wbhRoot.getAttribute( 'data-nonce' ),
			body: { turn: button.getAttribute( 'data-history-undo' ) },
		} ).then( function ( answer ) {
			return { ok: answer.ok && !! ( answer.data && answer.data.ok ), message: answer.data && answer.data.message };
		} );
	};

	wbhRoot.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-history-undo]' ) : null;
		if ( ! button || wbhBusy ) {
			return;
		}
		uiConfirmTw.ask( wbhRoot, {
			title: wbhRoot.getAttribute( 'data-ask-title' ),
			text: wbhRoot.getAttribute( 'data-ask-text' ).replace( '%s', button.getAttribute( 'data-what' ) || '' ),
			yes: wbhRoot.getAttribute( 'data-ask-yes' ),
			no: wbhRoot.getAttribute( 'data-ask-no' ),
			tone: 'primary',
		} ).then( function ( yes ) {
			if ( ! yes ) {
				return;
			}
			wbhBusy = true;
			wbhLine.hidden = true;
			button.setAttribute( 'aria-busy', 'true' );
			button.disabled = true;
			wbhSend( button ).then( function ( done ) {
				if ( done.ok ) {
					window.location.reload();
					return;
				}
				wbhBusy = false;
				button.removeAttribute( 'aria-busy' );
				button.disabled = false;
				wbhFail( done.message );
			}, function () {
				wbhBusy = false;
				button.removeAttribute( 'aria-busy' );
				button.disabled = false;
				wbhFail( '' );
			} );
		} );
	} );
}
