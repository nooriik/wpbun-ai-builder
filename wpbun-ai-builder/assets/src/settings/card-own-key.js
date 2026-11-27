	/**
	 * Settings > AI without a WPBun account (view.ai is null, view.own_key is set): the owner's own Claude key, kept
	 * on this site, encrypted. Before the first save the card says what is sent to WPBun; saving is the owner's yes.
	 * The screen only ever has the key's last four characters.
	 */

	/** True while a saved key is being replaced. */
	var ownReplacing = false;

	/** What a route of the card answered: its view of the card, and the line for the foot. */
	function ownKeyDone( data ) {
		if ( data.own_key ) {
			view.own_key = data.own_key;
		}
		var tone = data.tone || 'success';
		return { status: { tone: tone === 'success' ? 'success' : 'error', message: data.message || __( 'Saved.', D ) } };
	}

	function ownKeyCard( flash ) {
		var k = view.own_key || { saved: false, hint: '', date: '', can_store: true, consent: '', privacy_url: '' };
		var rows = [];
		if ( ! k.can_store ) {
			rows.push( alertBox( 'warning', __( 'This server cannot encrypt a key, so none can be saved. Ask your host to turn on the PHP sodium extension.', D ), 'own-key-sodium' ) );
		}
		rows.push( row( {
			id: 'wbs-own-key',
			name: 'own-key',
			kind: 'stack',
			label: __( 'Claude API key', D ),
			hint: __( 'AI work is billed to your own Anthropic account.', D ),
			control: k.saved ? ownKeySaved( k ) : ownKeyForm( k ),
		} ) );
		var state = k.saved ? [ __( 'Key saved', D ), 'success' ] : [ __( 'No key', D ), 'neutral' ];
		var foot = [ status( flash ), k.saved ? ownKeyTest() : null ];
		return card( 'ai', __( 'AI', D ), __( 'Edit with AI and the setup wizard use your own Claude key.', D ), h( 'span', { 'data-wbs': 'ai-state' }, [ badge( state[ 0 ], state[ 1 ] ) ] ), rows, foot );
	}

	/** What is sent to WPBun, with the privacy link: shown under the field, before the key is saved. */
	function ownKeyConsent( k ) {
		return h( 'p', { class: 'text-sm text-[#6b7280]', id: 'wbs-own-key-consent', 'data-wbs': 'own-key-consent' }, [
			k.consent + ' ',
			h( 'a', { class: uiTw.LINK, href: k.privacy_url, target: '_blank', rel: 'noopener', text: __( 'WPBun privacy policy', D ) } ),
		] );
	}

	/** The key field with Save. The field is never filled in again. */
	function ownKeyForm( k ) {
		var input = h( 'input', {
			class: uiTw.INPUT + ' font-mono',
			type: 'password',
			id: 'wbs-own-key-input',
			'data-wbs': 'own-key-input',
			'data-field': 'own_key',
			autocomplete: 'off',
			spellcheck: 'false',
			maxlength: '320',
			placeholder: 'sk-ant-…',
			'aria-describedby': 'wbs-own-key-consent',
			disabled: k.can_store ? null : true,
			oninput: clearOn,
		} );
		var save = button( __( 'Save key', D ), 'primary', {
			'data-wbs': 'own-key-save',
			disabled: k.can_store ? null : true,
			onclick: function ( event ) {
				var section = event.currentTarget.closest( '[data-card]' );
				var typed = input.value.trim();
				// The key leaves the field at once: it is never drawn again, whatever the answer.
				input.value = '';
				if ( ! AI_KEY_SHAPE.test( typed ) ) {
					markFields( section, { own_key: typed === '' ? __( 'Paste your Claude API key first.', D ) : __( 'That is not a Claude API key. It starts with sk-ant-. Copy it again from console.anthropic.com.', D ) } );
					return;
				}
				act( event.currentTarget, 'ai', 'POST', '/own-key', { key: typed }, function ( data ) {
					ownReplacing = false;
					return ownKeyDone( data );
				} );
			},
		} );
		return h( 'div', { class: 'flex w-full max-w-xl flex-col gap-2', 'data-wbs': 'own-key-form' }, [
			h( 'label', { class: uiTw.LABEL, for: 'wbs-own-key-input', text: __( 'Anthropic (Claude) API key', D ) } ),
			h( 'div', { class: 'flex flex-col gap-2 sm:flex-row sm:items-start' }, [ h( 'div', { class: 'min-w-0 flex-1' }, [ input ] ), save ] ),
			ownKeyConsent( k ),
			h( 'a', { class: uiTw.LINK + ' text-sm', href: 'https://console.anthropic.com/settings/keys', target: '_blank', rel: 'noopener', 'data-wbs': 'own-key-console', text: __( 'Get a key at console.anthropic.com', D ) } ),
		] );
	}

	/** A saved key: its last four characters, Replace and Remove. */
	function ownKeySaved( k ) {
		var form = ownKeyForm( k );
		form.hidden = ! ownReplacing;
		form.id = 'wbs-own-key-form';
		var replace = button( __( 'Replace', D ), 'secondary', {
			'data-wbs': 'own-key-replace',
			'aria-expanded': ownReplacing ? 'true' : 'false',
			'aria-controls': 'wbs-own-key-form',
			onclick: function ( event ) {
				ownReplacing = form.hidden;
				form.hidden = ! ownReplacing;
				event.currentTarget.setAttribute( 'aria-expanded', ownReplacing ? 'true' : 'false' );
			},
		} );
		var remove = button( __( 'Remove', D ), 'danger-outline', {
			'data-wbs': 'own-key-remove',
			onclick: function ( event ) {
				var from = event.currentTarget;
				confirmFirst( {
					title: __( 'Remove your Claude key?', D ),
					text: __( 'The key is deleted from this site. AI stays off until you add a key again. Your pages are not changed.', D ),
					yes: __( 'Remove key', D ),
				} ).then( function ( yes ) {
					if ( yes ) {
						act( from, 'ai', 'POST', '/own-key/remove', {}, ownKeyDone );
					}
				} );
			},
		} );
		return [
			h( 'div', { class: 'flex flex-wrap items-center gap-2' }, [
				h( 'span', { class: 'inline-flex h-10 items-center gap-1.5 rounded border border-[#bbf7d0] bg-[#f0fdf4] px-2.5 text-sm text-[#166534]', 'data-wbs': 'own-key-chip' }, [
					icon( 'check' ),
					__( 'Saved', D ) + ' ',
					h( 'span', { class: 'font-mono', 'data-wbs': 'own-key-hint', text: '…' + String( k.hint || '' ).slice( -4 ) } ),
				] ),
				replace,
				remove,
			] ),
			k.date ? h( 'p', { class: uiTw.ROW_HINT, text: sprintf( /* translators: %s: date. */ __( 'Saved on %s.', D ), k.date ) } ) : null,
			form,
		];
	}

	/** Test: one signed request to WPBun that runs no AI, and what came of it. */
	function ownKeyTest() {
		return button( __( 'Test', D ), 'secondary', {
			'data-wbs': 'own-key-test',
			onclick: function ( event ) {
				act( event.currentTarget, 'ai', 'POST', '/own-key/test', {}, ownKeyDone );
			},
		} );
	}
