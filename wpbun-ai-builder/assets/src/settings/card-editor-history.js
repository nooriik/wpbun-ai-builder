	/** The ticks of "Opens in Edit with AI": every public post type of the site, with its own label. */
	function typeChecks( types ) {
		return h( 'div', { class: 'grid gap-3 sm:grid-cols-2 lg:grid-cols-3', role: 'group', 'aria-labelledby': 'wbs-types-label', 'aria-describedby': 'wbs-types-hint', 'data-wbs': 'edit-types', 'data-field': 'edit_types' }, types.map( function ( type ) {
			return h( 'label', { class: uiTw.CHECK_ROW }, [
				h( 'input', { type: 'checkbox', class: uiTw.CHECKBOX, value: type.name, checked: type.on ? true : null, 'data-type': type.name, onchange: clearOn } ),
				h( 'span', { text: type.label } ),
			] );
		} ) );
	}

	function editorCard( flash ) {
		var s = view.settings;
		var added = view.editor.added || [];
		var rows = [
			row( { id: 'wbs-toolbar', kind: 'inline', label: __( 'Edit with AI in the toolbar', D ), hint: __( 'A link at the top of every page of your site, for people who may edit that page.', D ), control: toggle( 'toolbar-link', s.toolbar_link, 'wbs-toolbar-label', 'wbs-toolbar-hint' ) } ),
			row( {
				id: 'wbs-types',
				kind: 'stack',
				label: __( 'Opens in Edit with AI', D ),
				hint: added.length
					? sprintf( __( 'Content types WPBun added are always included: %s.', D ), added.join( ', ' ) )
					: __( 'Content types you add with WPBun are always included.', D ),
				control: typeChecks( view.editor.types || [] ),
			} ),
			historyRow(),
		];
		var foot = [
			status( flash ),
			button( __( 'Save', D ), 'primary', {
				'data-wbs': 'save',
				onclick: function ( event ) {
					var section = event.currentTarget.closest( '[data-card]' );
					var ticked = Array.prototype.slice.call( section.querySelectorAll( '[data-wbs="edit-types"] input:checked' ) ).map( function ( input ) {
						return input.value;
					} );
					act( event.currentTarget, 'editor', 'POST', '', { settings: {
						toolbar_link: isOn( section, 'toolbar-link' ),
						edit_types: ticked,
					} } );
				},
			} ),
		];
		return card( 'editor', __( 'Editor', D ), __( 'Where people find Edit with AI and what it opens.', D ), null, rows, foot );
	}

	/** "Clear history": the versions Edit with AI keeps. Their number is fixed; the pages’ WordPress revisions stay. */
	function historyRow() {
		var count = view.history.count;
		var clear = button( __( 'Clear history', D ), 'danger-outline', {
			'data-wbs': 'clear-history',
			disabled: count > 0 ? null : true,
			onclick: function ( event ) {
				var from = event.currentTarget;
				confirmFirst( {
					title: __( 'Clear the version history?', D ),
					text: sprintf( _n( 'The %d version of Edit with AI is deleted, so it can no longer be restored from History. Your pages and their WordPress revisions stay.', 'All %d versions of Edit with AI are deleted, so they can no longer be restored from History. Your pages and their WordPress revisions stay.', count, D ), count ),
					yes: __( 'Clear history', D ),
				} ).then( function ( yes ) {
					if ( yes ) {
						act( from, 'editor', 'POST', '/history/clear', {} );
					}
				} );
			},
		} );
		return row( {
			id: 'wbs-history',
			label: __( 'Clear history', D ),
			hint: count > 0
				? sprintf( _n( 'Deletes the %d version Edit with AI keeps. Your pages and their WordPress revisions stay.', 'Deletes the %d versions Edit with AI keeps. Your pages and their WordPress revisions stay.', count, D ), count )
				: __( 'There are no versions yet.', D ),
			control: clear,
		} );
	}
