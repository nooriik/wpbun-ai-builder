	// ------------------------------------------------------------------ the Check tab

	var STATUS = { good: 'Good', improve: 'Improve', problem: 'Problem' };

	function item( one ) {
		var buttons = [];
		if ( one.fix && state.check.other_plugin === '' ) {
			buttons.push( h( 'button', { type: 'button', class: 'wea-btn wea-btn--secondary wes-btn--small', 'data-wes': 'fix-' + one.id, text: one.fix.label || 'Fix', disabled: state.busy, onclick: function () {
				savePage( one.fix.fields, 'fix' );
			} } ) );
		}
		if ( one.ask && state.onAskAi ) {
			buttons.push( h( 'button', { type: 'button', class: 'wea-btn wea-btn--ghost wes-btn--small', 'data-wes': 'ask-' + one.id, text: 'Ask AI to fix', onclick: function () {
				state.onAskAi( one.ask );
			} } ) );
		}
		return h( 'li', { class: 'wes-item', 'data-wes-item': one.id, 'data-status': one.status }, [
			h( 'span', { class: 'wea-badge wes-badge', 'data-status': one.status, text: STATUS[ one.status ] } ),
			h( 'div', { class: 'wes-item__main' }, [
				h( 'p', { class: 'wes-item__text', text: one.message } ),
				one.status !== 'good' && buttons.length ? h( 'div', { class: 'wes-row' }, buttons ) : null
			] )
		] );
	}

	function checkTab() {
		var check = state.check;
		var out = [
			check.other_plugin ? banner( 'warning', check.other_plugin + ' is active. This check reads what WPBun would print, not what ' + check.other_plugin + ' prints. Deactivate ' + check.other_plugin + ' to use WPBun\'s SEO.', 'other-plugin' ) : null,
			h( 'section', { class: 'wes-card' }, [
				h( 'div', { class: 'wes-score', 'data-wes': 'score' }, [
					h( 'span', { class: 'wes-score__number', text: check.score + ' of 100' } ),
					h( 'span', { class: 'wes-note', text: check.counts.problem + ( check.counts.problem === 1 ? ' problem, ' : ' problems, ' ) + check.counts.improve + ' to improve, ' + check.counts.good + ' fine.' } )
				] ),
				h( 'p', { class: 'wes-note', text: 'A checklist of what search engines read on a page. A high score does not promise a place in the results.' } )
			] )
		];
		check.groups.forEach( function ( group ) {
			var shown = group.items.filter( function ( one ) {
				return one.status !== 'good' || state.showGood;
			} );
			if ( shown.length ) {
				out.push( h( 'section', { class: 'wes-card' }, [ h( 'h3', { class: 'wea-group wes-group', text: group.name } ), h( 'ul', {}, shown.map( item ) ) ] ) );
			}
		} );
		if ( check.counts.good > 0 ) {
			out.push( h( 'div', {}, h( 'button', { type: 'button', class: 'wea-btn wea-btn--secondary', 'data-wes': 'show-good', text: state.showGood ? 'Hide what is fine' : 'Show the ' + check.counts.good + ' that are fine', onclick: function () {
				state.showGood = ! state.showGood;
				render();
			} } ) ) );
		}
		return out;
	}

