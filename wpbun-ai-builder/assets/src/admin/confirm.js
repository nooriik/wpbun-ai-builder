	// ------------------------------------------------------------------ the confirmation dialog

	/**
	 * Asks a yes or no question in the page's dialog. Resolves true for yes; false for no, Escape or a click on
	 * the backdrop; 'other' for the second choice, when `options.other` names one. The focus goes back to where
	 * it was.
	 */
	function ask( options ) {
		var dialog = document.getElementById( 'wpbun-ai-dialog' );
		if ( ! dialog ) {
			return Promise.resolve( false );
		}
		var parts = {
			title: dialog.querySelector( '[data-dialog-title]' ),
			list: dialog.querySelector( '[data-dialog-list]' ),
			text: dialog.querySelector( '[data-dialog-text]' ),
			yes: dialog.querySelector( '[data-dialog-yes]' ),
			no: dialog.querySelector( '[data-dialog-no]' ),
			other: dialog.querySelector( '[data-dialog-other]' ),
		};
		return uiDialog.ask( parts, options, uiDialogNative.shell( dialog ) );
	}

	/**
	 * "Publish my website" and "Unpublish my website". Asks the site what would happen, shows that as the
	 * question, and only then does it. Resolves the last answer: `ok` with `data.reload` when something changed,
	 * `ok` with a message when there was nothing to do, not `ok` with the reason; null when the customer said no.
	 */
	function publishSite( to ) {
		return post( 'wpbun_ai_builder_publish', { to: to } ).then( function ( result ) {
			if ( ! result.ok || ! result.data.needs_confirm ) {
				return result;
			}
			var offline = to === 'draft';
			return ask( {
				title: offline ? S.unpublishTitle : S.publishTitle,
				items: result.data.items || [],
				text: offline ? S.unpublishText : S.publishText,
				yes: offline ? S.unpublishYes : S.publishYes,
				no: offline ? S.unpublishNo : S.publishNo,
			} ).then( function ( yes ) {
				return yes === true ? post( 'wpbun_ai_builder_publish', { to: to, confirmed: '1' } ) : null;
			} );
		} );
	}

