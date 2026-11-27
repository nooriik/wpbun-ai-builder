	// ------------------------------------------------------------------ the Site tab: categories, alt texts, the page picker

	// Each of these is saved by the Site tab's one Save, after the settings (saveSite): the routes are those of
	// includes/seo/class-wpbun-ai-builder-seo-rest-more.php, the same changes as set_term_seo and set_alt_texts.

	var NOINDEX = [
		{ value: '', key: 'default', label: 'Site setting' },
		{ value: 'list', key: 'list', label: 'List' },
		{ value: 'keep', key: 'keep', label: 'Keep out' }
	];

	function noindexValue( stored ) {
		return stored === true ? 'keep' : stored === false ? 'list' : '';
	}

	function noindexStored( value ) {
		return value === 'keep' ? true : value === 'list' ? false : '';
	}

	/** Every category and tag of the Terms route as one list: key, row, kind. */
	function termRows() {
		var terms = state.terms || {};
		var out = [];
		( terms.categories || [] ).forEach( function ( row ) {
			out.push( { key: 'category:' + row.id, taxonomy: 'category', row: row } );
		} );
		( terms.tags || [] ).forEach( function ( row ) {
			out.push( { key: 'post_tag:' + row.id, taxonomy: 'post_tag', row: row } );
		} );
		return out;
	}

	function termFields( row ) {
		return { title: row.title || '', description: row.description || '', noindex: row.noindex };
	}

	function dirtyTerms() {
		return termRows().some( function ( one ) {
			var draft = state.termDrafts && state.termDrafts[ one.key ];
			return !! draft && ! same( draft, termFields( one.row ) );
		} );
	}

	function dirtyAlts() {
		return ( ( state.alts && state.alts.images ) || [] ).some( function ( image ) {
			return state.altDrafts && Object.prototype.hasOwnProperty.call( state.altDrafts, image.id ) && state.altDrafts[ image.id ].trim() !== image.alt;
		} );
	}

	function loadMore() {
		var quiet = function () {
			return null;
		};
		var ids = [].concat( ( state.siteDraft.llms && state.siteDraft.llms.exclude ) || [], ( state.siteDraft.sitemap && state.siteDraft.sitemap.exclude ) || [] );
		return Promise.all( [
			api( 'GET', '/seo/terms' ).catch( quiet ),
			api( 'GET', '/seo/alts' ).catch( quiet ),
			ids.length ? api( 'GET', '/seo/find?ids=' + ids.join( ',' ) ).catch( quiet ) : null
		] ).then( function ( got ) {
			state.terms = got[ 0 ];
			state.alts = got[ 1 ];
			state.names = state.names || {};
			( ( got[ 2 ] && got[ 2 ].pages ) || [] ).forEach( function ( page ) {
				state.names[ page.id ] = page;
			} );
			state.termDrafts = ( kept && kept.termDrafts ) || {};
			state.altDrafts = ( kept && kept.altDrafts ) || {};
			if ( kept ) {
				kept.termDrafts = null;
				kept.altDrafts = null;
			}
		} );
	}

	/** Save what changed of the categories and tags, then of the alt texts: each its own version. */
	function saveMore( versions ) {
		var steps = [];
		termRows().forEach( function ( one ) {
			var draft = state.termDrafts[ one.key ];
			if ( draft && ! same( draft, termFields( one.row ) ) ) {
				steps.push( function () {
					return api( 'POST', '/seo/term', { taxonomy: one.taxonomy, term: one.row.id, fields: draft } );
				} );
			}
		} );
		if ( dirtyAlts() ) {
			var images = state.alts.images.filter( function ( image ) {
				return Object.prototype.hasOwnProperty.call( state.altDrafts, image.id ) && state.altDrafts[ image.id ].trim() !== image.alt;
			} ).map( function ( image ) {
				return { id: image.id, alt: state.altDrafts[ image.id ].trim() };
			} );
			steps.push( function () {
				return api( 'POST', '/seo/alts', { images: images, replace: !! state.altReplace } );
			} );
		}
		return steps.reduce( function ( chain, step ) {
			return chain.then( function () {
				return step().then( function ( data ) {
					if ( data && data.version ) {
						versions.push( data.version );
					}
				} );
			} );
		}, Promise.resolve() ).then( function () {
			return steps.length ? Promise.all( [ api( 'GET', '/seo/terms' ), api( 'GET', '/seo/alts' ) ] ).then( function ( got ) {
				state.terms = got[ 0 ];
				state.alts = got[ 1 ];
				state.termDrafts = {};
				state.altDrafts = {};
			} ) : null;
		} );
	}

	function discardMore() {
		state.termDrafts = {};
		state.altDrafts = {};
		state.altReplace = false;
	}

	function siteTermsCard() {
		var rows = termRows();
		if ( ! state.terms ) {
			return null;
		}
		var locked = ! state.terms.may_save;
		var body = [];
		if ( ! rows.length ) {
			body.push( h( 'p', { class: 'wes-note', text: 'This site has no categories or tags yet. They come with your first blog posts.' } ) );
		} else {
			var at = rows.filter( function ( one ) {
				return one.key === state.termPick;
			} )[ 0 ] || rows[ 0 ];
			state.termPick = at.key;
			var draft = state.termDrafts[ at.key ] || ( state.termDrafts[ at.key ] = termFields( at.row ) );
			var choices = rows.map( function ( one ) {
				var posts = one.row.posts === 1 ? '1 post' : one.row.posts + ' posts';
				return { value: one.key, label: ( one.taxonomy === 'category' ? 'Category: ' : 'Tag: ' ) + one.row.name + ' (' + posts + ')' };
			} );
			var title = h( 'input', { class: 'wea-input', type: 'text', value: draft.title, maxLength: 60, readOnly: locked, placeholder: 'Left empty, the site makes one', 'data-wes': 'term-title', oninput: function ( event ) {
				draft.title = event.target.value;
				drawFoot();
			} } );
			var text = h( 'textarea', { class: 'wea-textarea', rows: 3, maxLength: 155, readOnly: locked, placeholder: 'Left empty, the description of the ' + ( at.taxonomy === 'category' ? 'category' : 'tag' ) + ' is used', 'data-wes': 'term-description', oninput: function ( event ) {
				draft.description = event.target.value;
				drawFoot();
			} } );
			text.value = draft.description;
			body.push(
				field( 'Category or tag', picker( 'Category or tag', choices, at.key, function ( value ) {
					state.termPick = value;
					render();
				}, 'term-pick' ) ),
				field( 'SEO title', title ),
				field( 'Description', text ),
				h( 'div', { class: 'wea-field wes-field' }, [ h( 'span', { class: 'wea-field__label', text: 'In search results' } ), seg( 'In search results', NOINDEX, noindexValue( draft.noindex ), function ( value ) {
					draft.noindex = noindexStored( value );
					drawFoot();
				}, 'term-noindex', locked ) ] ),
				at.row.address ? h( 'p', { class: 'wes-note' }, [ 'Its list of posts: ', h( 'a', { href: at.row.address, target: '_blank', rel: 'noopener', text: at.row.address } ) ] ) : null
			);
		}
		return h( 'section', { class: 'wes-card', 'data-wes': 'terms' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Categories and tags' } ),
			locked ? h( 'p', { class: 'wes-note', text: 'Your WordPress account may not change categories and tags.' } ) : null
		].concat( body ) );
	}

	function altRow( image ) {
		var value = Object.prototype.hasOwnProperty.call( state.altDrafts, image.id ) ? state.altDrafts[ image.id ] : image.alt;
		var id = 'wes-alt-' + image.id;
		return h( 'li', { class: 'wes-alt', 'data-wes-alt': String( image.id ) }, [
			h( 'img', { class: 'wes-alt__thumb', src: image.thumb, alt: '', loading: 'lazy' } ),
			h( 'div', { class: 'wes-alt__words' }, [
				h( 'label', { class: 'wes-alt__name', for: id, text: image.name } ),
				h( 'input', { class: 'wea-input', type: 'text', id: id, value: value, maxLength: 250, placeholder: 'What the picture shows', oninput: function ( event ) {
					state.altDrafts[ image.id ] = event.target.value;
					drawFoot();
				} } )
			] )
		] );
	}

	function siteAltsCard() {
		var alts = state.alts;
		if ( ! alts ) {
			return null;
		}
		var images = alts.images || [];
		var shown = state.altAll ? images : images.slice( 0, 8 );
		return h( 'section', { class: 'wes-card', 'data-wes': 'alts' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Alt texts of pictures' } ),
			h( 'p', { class: 'wes-note', text: ! images.length ? 'The media library has no pictures yet.' : alts.missing === 0 ? 'Every picture has an alt text. Search engines and screen readers read it.' : ( alts.missing === 1 ? '1 picture has' : alts.missing + ' pictures have' ) + ' no alt text. They come first. Say in a few words what each one shows.' } ),
			images.length ? h( 'ul', { class: 'wes-alts' }, shown.map( altRow ) ) : null,
			images.length > shown.length ? h( 'div', {}, h( 'button', { type: 'button', class: 'wea-btn wea-btn--secondary wes-btn--small', 'data-wes': 'alts-all', text: 'Show all ' + images.length, onclick: function () {
				state.altAll = true;
				render();
			} } ) ) : null,
			images.length ? toggle( 'Write over alt texts on pages', 'A picture on a page with its own alt text keeps it unless this is on. An empty one is always filled.', !! state.altReplace, function ( on ) {
				state.altReplace = on;
			}, false, 'alts-replace' ) : null
		] );
	}
