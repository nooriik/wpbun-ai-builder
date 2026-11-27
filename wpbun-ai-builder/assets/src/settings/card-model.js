	/**
	 * Cards to pick one of, as native radio buttons (arrow keys and Tab work as on any radio group): a name, a line
	 * under it, a Default badge, and, under the picked card only, its own controls.
	 *
	 * @param {string} name      The group's data-wbs name (the picked value is in data-value).
	 * @param {string} value     The picked value.
	 * @param {Array}  options   {value, name, note, default?, body?}.
	 * @param {string} labelledBy The id of the group's label.
	 */
	function choices( name, value, options, labelledBy ) {
		var group = h( 'div', { class: 'grid gap-3 ' + ( options.length === 3 ? 'lg:grid-cols-3' : 'md:grid-cols-2' ), role: 'radiogroup', 'aria-labelledby': labelledBy, 'data-wbs': name, 'data-choices': '', 'data-value': value } );
		var show = function ( picked ) {
			group.setAttribute( 'data-value', picked );
			group.querySelectorAll( '[data-choice]' ).forEach( function ( one ) {
				var on = one.getAttribute( 'data-value' ) === picked;
				one.setAttribute( 'data-picked', on ? 'true' : 'false' );
				var body = one.querySelector( '[data-choice-body]' );
				if ( body ) {
					body.hidden = ! on;
				}
			} );
		};
		options.forEach( function ( one ) {
			var id = 'wbs-' + name + '-' + one.value;
			group.appendChild( h( 'div', { class: uiTw.CHOICE, 'data-choice': '', 'data-value': one.value }, [
				h( 'label', { class: 'flex cursor-pointer items-start gap-3', for: id }, [
					h( 'input', {
						type: 'radio',
						class: uiTw.RADIO + ' mt-0.5',
						id: id,
						name: 'wbs-' + name,
						value: one.value,
						checked: one.value === value ? true : null,
						'aria-describedby': id + '-note',
						onchange: function ( event ) {
							show( event.currentTarget.value );
							clearStatus( group );
						},
					} ),
					h( 'span', { class: 'flex min-w-0 flex-col gap-1' }, [
						h( 'span', { class: 'flex min-h-6 flex-wrap items-center gap-2 ' + uiTw.ROW_LABEL }, [ one.name, one.default ? badge( __( 'Default', D ), 'neutral' ) : null ] ),
						h( 'span', { class: uiTw.ROW_HINT, id: id + '-note', text: one.note } ),
					] ),
				] ),
				one.body ? h( 'div', { class: 'mt-3 flex flex-col items-start gap-2 pl-7', 'data-choice-body': '' }, one.body ) : null,
			] ) );
		} );
		show( value );
		return group;
	}

	/** One use of the AI: its label, a line, and the models as cards. */
	function modelRow( id, name, label, hint, value, options ) {
		return row( {
			id: id,
			kind: 'stack',
			label: label,
			hint: hint,
			control: choices( name, value, options, id + '-label' ),
		} );
	}

	/** Settings > AI model (round 9): which Claude model WPBun uses for this site. The id is stored; its tier is sent. */
	function modelCard( flash ) {
		var s = view.settings;
		var m = view.models || { build: [], edit: [] };
		var own = view.ai ? view.ai.state === 'own_key' : Boolean( view.own_key );
		var rows = [
			modelRow( 'wbs-build-model', 'build-model', __( 'Building your pages', D ), __( 'Writes the words of your pages when you build a site.', D ), s.build_model, m.build ),
			modelRow( 'wbs-edit-model', 'edit-model', __( 'Edits', D ), __( 'Answers when you ask Edit with AI for a change.', D ), s.edit_model, m.edit ),
		];
		var foot = [
			status( flash ),
			button( __( 'Save', D ), 'primary', {
				'data-wbs': 'save',
				onclick: function ( event ) {
					var section = event.currentTarget.closest( '[data-card]' );
					act( event.currentTarget, 'model', 'POST', '', { settings: {
						build_model: section.querySelector( '[data-wbs="build-model"]' ).getAttribute( 'data-value' ),
						edit_model: section.querySelector( '[data-wbs="edit-model"]' ).getAttribute( 'data-value' ),
					} } );
				},
			} ),
		];
		var sub = own
			? __( 'A stronger model writes better and costs more. The cost is billed to your own Anthropic account.', D )
			: __( 'A stronger model writes better and costs more. The cost comes off your WPBun credits.', D );
		return card( 'model', __( 'AI model', D ), sub, null, rows, foot );
	}
