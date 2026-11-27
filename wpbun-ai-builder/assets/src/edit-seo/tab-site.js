	// ------------------------------------------------------------------ the Site tab

	/** A text field of the Site tab, bound to one key of an object of the draft; a list is typed with commas. */
	function siteInput( object, key, attrs ) {
		attrs = attrs || {};
		attrs.class = 'wea-input';
		attrs.type = 'text';
		attrs.value = Array.isArray( object[ key ] ) ? object[ key ].join( ', ' ) : object[ key ];
		attrs.readOnly = state.refs.locked;
		attrs[ 'data-wes' ] = 'site-' + key;
		attrs.oninput = function ( event ) {
			object[ key ] = Array.isArray( object[ key ] ) ? event.target.value.split( ',' ).map( function ( part ) {
				return part.trim();
			} ).filter( Boolean ) : event.target.value;
			drawFoot();
		};
		return h( 'input', attrs );
	}

	/** What the site already says for a field of the business, as the field's placeholder. */
	function siteHint( key, fallback ) {
		var from = state.site.business || {};
		var value = from[ key ];
		value = Array.isArray( value ) ? value.join( ', ' ) : value;
		return value && typeof value === 'string' ? 'From the site: ' + value : fallback;
	}

	/** What is wrong between pages: the same title or description twice, pages alike, pages nothing links to. */
	function siteBetween( summary ) {
		var between = [];
		summary.duplicates.titles.forEach( function ( names ) {
			between.push( 'The same title is on: ' + names.join( ', ' ) + '. Give each page its own.' );
		} );
		summary.duplicates.descriptions.forEach( function ( names ) {
			between.push( 'The same description is on: ' + names.join( ', ' ) + '. Write one for each page.' );
		} );
		summary.duplicates.content.forEach( function ( pair ) {
			between.push( pair.pages.join( ' and ' ) + ' say almost the same (' + pair.percent + '% alike). Rewrite one of them.' );
		} );
		if ( summary.orphans.length ) {
			between.push( 'No page and no menu links to: ' + summary.orphans.join( ', ' ) + '. Link to them or add them to the menu.' );
		}
		return between;
	}

	function siteSummaryCard( site, summary ) {
		var rows = summary.pages.map( function ( row ) {
			return h( 'tr', { 'data-wes-page': String( row.id ) }, [
				h( 'td', {}, [ h( 'a', { href: row.edit, text: row.title } ), h( 'div', { class: 'wes-pages__first', text: row.status === 'publish' ? row.path : row.path + ' (not live)' } ) ] ),
				h( 'td', { class: 'wes-pages__score' }, h( 'span', { class: 'wea-badge wes-badge', 'data-status': row.problems > 0 ? 'problem' : row.improve > 0 ? 'improve' : 'good', text: String( row.score ) } ) ),
				h( 'td', { class: 'wes-pages__first', text: row.first || 'Nothing to do.' } )
			] );
		} );
		var between = siteBetween( summary );
		return h( 'section', { class: 'wes-card', 'data-wes': 'summary' }, [
			h( 'h3', { class: 'wes-card__title', text: 'The whole site' } ),
			h( 'div', { class: 'wes-score' }, [
				h( 'span', { class: 'wes-score__number', text: summary.totals.score + ' of 100' } ),
				h( 'span', { class: 'wes-note', text: summary.totals.pages + ' pages and posts, ' + summary.totals.with_problems + ' with a problem. The page where a fix gains most comes first.' } )
			] ),
			between.length ? h( 'ul', {}, between.map( function ( line ) {
				return h( 'li', { class: 'wes-item' }, [ h( 'span', { class: 'wea-badge wes-badge', 'data-status': 'problem', text: 'Problem' } ), h( 'p', { class: 'wes-item__text', text: line } ) ] );
			} ) ) : null,
			h( 'div', { class: 'wes-table' }, h( 'table', { class: 'wes-pages' }, [
				h( 'thead', {}, h( 'tr', {}, [ h( 'th', { text: 'Page' } ), h( 'th', { text: 'Score' } ), h( 'th', { text: 'First thing to do' } ) ] ) ),
				h( 'tbody', {}, rows )
			] ) ),
			site.sitemap ? h( 'p', { class: 'wes-note' }, [ 'Sitemap: ', h( 'a', { href: site.sitemap, target: '_blank', rel: 'noopener', text: site.sitemap } ) ] ) : null,
			summary.redirects > 0 ? h( 'p', { class: 'wes-note', text: summary.redirects + ( summary.redirects === 1 ? ' old address is' : ' old addresses are' ) + ' sent on to the page\'s new address.' } ) : null
		] );
	}

	function siteTitlesCard( site, draft, locked ) {
		var input = siteInput;
		var separators = ( site.separators || [] ).map( function ( sep, at ) {
			return { value: sep, key: String( at ), label: sep, name: 'Separator ' + sep };
		} );

		return h( 'section', { class: 'wes-card' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Titles' } ),
			locked ? h( 'p', { class: 'wes-note', text: 'Only an administrator of this site can change these settings.' } ) : null,
			field( 'Title of a page without its own SEO title', input( draft, 'title_pattern' ) ),
			field( 'Title of the home page', input( draft, 'home_pattern' ) ),
			h( 'p', { class: 'wes-note', text: '%title% is the page title, %site% the site name, %tagline% the tagline, %sep% the separator.' } ),
			h( 'div', { class: 'wea-field wes-field' }, [ h( 'span', { class: 'wea-field__label', text: 'Separator' } ), seg( 'Separator', separators, draft.separator, function ( value ) {
				draft.separator = value;
				drawFoot();
			}, 'separator', locked ) ] )
		] );
	}

	function siteImageCard( draft, locked ) {
		return h( 'section', { class: 'wes-card' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Default social image' } ),
			imageField( 'Shown when a page without a picture is shared', state.sitePicked, 'Best at 1200 by 630 pixels or larger.', function ( image ) {
				state.sitePicked = image;
				draft.social_image = image ? image.id : 0;
				render();
			}, locked ),
			mediaList()
		] );
	}

	function siteBusinessCard( site, draft, locked ) {
		var input = siteInput;
		var hint = siteHint;
		var types = ( site.business_types || [] ).map( function ( type ) {
			return { value: type, label: type === '' ? 'Not set' : type };
		} );
		return h( 'section', { class: 'wes-card' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Your business' } ),
			h( 'div', { class: 'wes-grid' }, [
				field( 'Kind of business', picker( 'Kind of business', types, draft.business.type, function ( value ) {
					draft.business.type = value;
					drawFoot();
				}, 'site-type', locked ) ),
				field( 'Name', input( draft.business, 'name', { placeholder: hint( 'name', '' ) } ) ),
				field( 'Phone', input( draft.business, 'phone', { placeholder: hint( 'phone', '' ) } ) ),
				field( 'Email', input( draft.business, 'email', { placeholder: hint( 'email', '' ) } ) ),
				field( 'Street and number', input( draft.business, 'street', { placeholder: hint( 'street', '' ) } ) ),
				field( 'Town or city', input( draft.business, 'locality', { placeholder: hint( 'locality', '' ) } ) ),
				field( 'Region or state', input( draft.business, 'region' ) ),
				field( 'Postcode', input( draft.business, 'postal_code' ) ),
				field( 'Country (two letters)', input( draft.business, 'country', { placeholder: 'GB' } ) ),
				field( 'Price range', input( draft.business, 'price_range', { placeholder: '$$' } ) )
			] ),
			field( 'Opening hours', input( draft.business, 'hours', { placeholder: 'Monday to Friday 08:00 to 17:00' } ) ),
			field( 'Areas you serve, separated by commas', input( draft.business, 'areas', { placeholder: hint( 'areas', '' ) } ) ),
			field( 'Your profiles elsewhere, separated by commas', input( draft.business, 'profiles', { placeholder: 'https://www.facebook.com/yourbusiness' } ) ),
			h( 'p', { class: 'wes-note', text: 'Search engines read these from every page. Fill in only what is true. An empty field uses what the site already says, or is left out.' } )
		] );
	}

	function siteVerifyCard( draft ) {
		var input = siteInput;
		return h( 'section', { class: 'wes-card' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Verification codes' } ),
			h( 'div', { class: 'wes-grid' }, [ field( 'Google', input( draft.verify, 'google' ) ), field( 'Bing', input( draft.verify, 'bing' ) ) ] ),
			h( 'p', { class: 'wes-note', text: 'The code from Google Search Console or Bing Webmaster Tools. A pasted meta tag works too. It is printed on the home page.' } )
		] );
	}

	// Round 10: /llms.txt, the list of this site's pages for AI assistants (WPBun_AI_Builder_Seo_Llms), and
	// /llms-full.txt with the words of every page (WPBun_AI_Builder_Seo_Llms_Full).
	function siteLlmsCard( site, draft, locked ) {
		var llms = draft.llms && typeof draft.llms === 'object' ? draft.llms : { on: draft.llms !== false, full: true, intro: '', exclude: [] };
		draft.llms = llms;
		var intro = h( 'textarea', {
			class: 'wea-textarea',
			rows: 3,
			readOnly: locked,
			maxLength: 500,
			placeholder: 'Left empty, the files start with your tagline. A few plain sentences about the business.',
			'data-wes': 'site-llms-intro',
			oninput: function ( event ) {
				llms.intro = event.target.value;
				drawFoot();
			}
		} );
		intro.value = llms.intro || '';
		return h( 'section', { class: 'wes-card', 'data-wes': 'llms' }, [
			h( 'h3', { class: 'wes-card__title', text: 'AI assistants' } ),
			toggle( 'Serve llms.txt', 'A plain list of your pages, services, areas and contact details for AI assistants. It follows your pages by itself.', llms.on !== false, function ( on ) {
				llms.on = on;
				drawFoot();
			}, locked, 'site-llms' ),
			toggle( 'Serve llms-full.txt', 'The words of every page in one file, so an assistant can answer from them.', llms.full !== false, function ( on ) {
				llms.full = on;
				drawFoot();
			}, locked, 'site-llms-full' ),
			field( 'About the business', intro ),
			pagePicker( 'Pages left out', llms.exclude = llms.exclude || [], locked, 'site-llms-exclude' ),
			site.llms_url ? h( 'p', { class: 'wes-note' }, [ 'Address: ', h( 'a', { href: site.llms_url, target: '_blank', rel: 'noopener', text: site.llms_url } ), '. A file named llms.txt in your site\'s folder, or another plugin that serves one, is used instead of this one. Pages left out of the sitemap stay here unless you list them.' ] ) : null
		] );
	}

	// The cards of the Site tab by name, in the tab's order; a section of the SEO screen shows some of them.
	var SITE_SECTIONS = {
		titles: [ 'titles', 'image' ],
		business: [ 'business', 'verify' ],
		terms: [ 'terms' ],
		pictures: [ 'alts' ],
		sitemap: [ 'sitemap', 'llms' ]
	};

	/** The sitemap's address and the redirects, on their own (the SEO screen's Sitemap and AI section). */
	function siteSitemapCard( site, summary ) {
		return h( 'section', { class: 'wes-card', 'data-wes': 'sitemap' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Sitemap' } ),
			site.sitemap ? h( 'p', { class: 'wes-note' }, [ 'Search engines find every page that is not hidden at ', h( 'a', { href: site.sitemap, target: '_blank', rel: 'noopener', text: site.sitemap } ), '. It follows your pages by itself.' ] ) : h( 'p', { class: 'wes-note', text: 'WordPress makes no sitemap on this site.' } ),
			summary.redirects > 0 ? h( 'p', { class: 'wes-note', text: summary.redirects + ( summary.redirects === 1 ? ' old address is' : ' old addresses are' ) + ' sent on to the page\'s new address.' } ) : null
		] );
	}

	function siteCard( name, site, draft, locked ) {
		switch ( name ) {
			case 'summary': return siteSummaryCard( site, state.summary );
			case 'titles': return siteTitlesCard( site, draft, locked );
			case 'image': return siteImageCard( draft, locked );
			case 'business': return siteBusinessCard( site, draft, locked );
			case 'verify': return siteVerifyCard( draft );
			case 'sitemap': return siteSitemapCard( site, state.summary );
			case 'llms': return siteLlmsCard( site, draft, locked );
			case 'terms': return siteTermsCard();
			default: return siteAltsCard();
		}
	}

	/** The Site tab, or one section of it (a key of SITE_SECTIONS). */
	function siteTab( section ) {
		var site = state.site;
		var draft = state.siteDraft;
		var locked = ! site.may_save;
		state.refs.locked = locked;
		var names = SITE_SECTIONS[ section ] || [ 'summary', 'titles', 'image', 'business', 'verify', 'llms', 'terms', 'alts' ];
		return [
			site.other_plugin ? banner( 'warning', site.other_plugin + ' is active. WPBun\'s SEO settings below are not used while it is on. Deactivate ' + site.other_plugin + ' to use them.', 'other-plugin' ) : null,
			site.discouraged ? banner( 'warning', [ 'The whole site asks search engines not to list it. Change it in WordPress: ', h( 'a', { href: site.reading_url, text: 'Settings, Reading' } ), '.' ] ) : null
		].concat( names.map( function ( name ) {
			return siteCard( name, site, draft, locked );
		} ) );
	}
