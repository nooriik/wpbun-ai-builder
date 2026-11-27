	// ------------------------------------------------------------------ start

	( function start() {
		var kept = cfg.step;
		var slug = designInput.value || '';
		if ( ! slug ) {
			var state = cfg.fields || {};
			slug = state.design || '';
		}
		designInput.value = template( slug ) ? slug : '';
		drawFilters();
		syncLanguage();
		syncCount();
		syncMark();
		syncBrand();
		// "Use this template" on the Templates screen: the gallery, with that template picked.
		if ( cfg.pick ) {
			setStart( 'template' );
			path = 'template';
			kept = 'template';
		}
		var list = order();
		var at = list.indexOf( kept );
		// A kept step past the template needs a template; without one the wizard opens the gallery.
		if ( at > list.indexOf( 'template' ) && ! chosen() ) {
			kept = 'template';
		}
		furthest = Math.max( 0, counted().indexOf( kept ) );
		if ( kept === 'done' && cfg.built && cfg.result ) {
			furthest = counted().length - 1;
			showDone( cfg.result, ! cfg.result.home, 0 );
		} else {
			go( kept || 'welcome', false );
		}
		if ( cfg.pick && current === 'template' ) {
			choose( cfg.pick, false );
		}
		loadPage( 1, false );
	}() );
}() );
