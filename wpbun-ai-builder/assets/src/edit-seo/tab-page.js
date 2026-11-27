	// ------------------------------------------------------------------ the Page tab

	function drawPreview() {
		var refs = state.refs;
		var preview = state.preview;
		if ( ! refs || ! refs.result || ! preview ) {
			return;
		}
		var device = state.device;
		refs.result.setAttribute( 'data-device', device );
		refs.resultTitle.textContent = preview.title_shown[ device ] || 'This page has no title yet';
		refs.resultText.textContent = ( preview.date ? preview.date + ' — ' : '' ) + ( preview.description_shown[ device ] || 'This page has no description and no text to make one from.' );
		refs.resultUrl.textContent = preview.host + ( preview.crumbs.length ? ' › ' + preview.crumbs.join( ' › ' ) : '' );
		refs.resultName.textContent = preview.site_name || preview.host;
		refs.hidden.hidden = ! preview.noindex;
		refs.hidden.firstChild.textContent = preview.noindex_source === 'placeholder'
			? 'This page still holds placeholder text, so search engines are asked not to list it. Replace the text and it is shown again.'
			: 'Search engines are asked not to list this page, so this result will not appear.';
		refs.shareTitle.textContent = preview.social.title;
		refs.shareText.textContent = preview.social.description;
		refs.shareHost.textContent = preview.social.host;
		refs.shareImage.textContent = '';
		refs.shareImage.setAttribute( 'data-has', preview.social.image ? 'true' : 'false' );
		if ( preview.social.image ) {
			refs.shareImage.appendChild( h( 'img', { src: preview.social.image.url, alt: '' } ) );
		} else {
			// The SEO screen of wp-admin has no Site tab: the default picture is in its Titles and social section.
			refs.shareImage.textContent = state.layout === 'sidebar'
				? 'No picture. Choose one below, or set a default one under Titles and social.'
				: 'No picture. Choose one below, or a default one on the Site tab.';
		}
		refs.shareSource.textContent = ! preview.social.image ? '' : {
			field: 'The picture you chose for this page.',
			featured: 'The featured image of this page.',
			content: 'The first picture on the page.',
			site: 'The default social image of the site.',
			logo: 'The logo of the site. A photo works better.'
		}[ preview.social.image_source ] || '';
	}

	function drawCounters() {
		var refs = state.refs;
		if ( ! refs || ! refs.titleCount || ! state.page ) {
			return;
		}
		var limits = state.page.preview.limits;
		var title = state.draft.title;
		var description = state.draft.description;
		var shownTitle = state.preview ? state.preview.title : '';
		refs.titleCount.textContent = title ? title.length + ' of ' + limits.title : 'Automatic: ' + shownTitle.length + ' of ' + limits.title;
		refs.titleCount.setAttribute( 'data-state', countState( ( title || shownTitle ).length, 20, limits.title ) );
		refs.descCount.textContent = description ? description.length + ' of ' + limits.description : 'Automatic';
		refs.descCount.setAttribute( 'data-state', countState( description.length, limits.description_min, limits.description ) );
		drawFoot();
	}

	function drawFoot() {
		var refs = state.refs;
		if ( ! refs || ! refs.footState ) {
			return;
		}
		var dirty = state.tab === 'site' ? dirtySite() : dirtyPage();
		refs.footState.textContent = state.busy ? 'Working…' : dirty ? 'You have changes that are not saved.' : 'Everything is saved.';
		refs.footState.setAttribute( 'data-dirty', dirty ? 'true' : 'false' );
		refs.save.disabled = ! dirty || state.busy || refs.locked;
		refs.discard.disabled = ! dirty || state.busy;
	}

	function changed() {
		drawCounters();
		// What the fields come to is worked out by WordPress, the same code that prints the tags.
		window.clearTimeout( state.timer );
		var ticket = ++state.ticket;
		state.timer = window.setTimeout( function () {
			if ( ! state ) {
				return;
			}
			api( 'POST', '/seo/preview', { post: state.post, fields: state.draft } ).then( function ( preview ) {
				if ( state && ticket === state.ticket && state.tab === 'page' ) {
					state.preview = preview;
					drawPreview();
					drawCounters();
				}
			}, function () {} );
		}, 250 );
	}

	/** A text field of the Page tab, bound to one key of the draft. */
	function pageText( key, tag, attrs ) {
		var draft = state.draft;
		attrs = attrs || {};
		attrs.class = tag === 'textarea' ? 'wea-textarea' : 'wea-input';
		attrs.value = draft[ key ];
		attrs.readOnly = state.refs.locked;
		attrs[ 'data-wes' ] = key;
		attrs.oninput = function ( event ) {
			draft[ key ] = event.target.value;
			changed();
		};
		if ( tag !== 'textarea' ) {
			attrs.type = attrs.type || 'text';
		}
		return h( tag, attrs );
	}

	/** The parts of the Page tab that are drawn again as the fields change. */
	function pageRefs( page ) {
		var refs = state.refs;
		refs.titleCount = h( 'span', { class: 'wes-count', 'data-wes': 'title-count' } );
		refs.descCount = h( 'span', { class: 'wes-count', 'data-wes': 'description-count' } );
		refs.resultTitle = h( 'div', { class: 'wes-result__title', 'data-wes': 'result-title' } );
		refs.resultText = h( 'div', { class: 'wes-result__text', 'data-wes': 'result-text' } );
		refs.resultUrl = h( 'div', { class: 'wes-result__url' } );
		refs.resultName = h( 'div', { class: 'wes-result__name' } );
		refs.hidden = banner( 'warning', '' );
		refs.hidden.hidden = true;
		refs.result = h( 'div', { class: 'wes-result', 'data-wes': 'result' }, [
			h( 'div', { class: 'wes-result__site' }, [
				h( 'div', { class: 'wes-result__icon' }, page.preview.icon ? h( 'img', { src: page.preview.icon, alt: '' } ) : null ),
				h( 'div', { class: 'wes-result__names' }, [ refs.resultName, refs.resultUrl ] )
			] ),
			refs.resultTitle,
			refs.resultText
		] );
		refs.shareImage = h( 'div', { class: 'wes-share__image' } );
		refs.shareHost = h( 'div', { class: 'wes-share__host' } );
		refs.shareTitle = h( 'div', { class: 'wes-share__title' } );
		refs.shareText = h( 'div', { class: 'wes-share__text' } );
		refs.shareSource = h( 'p', { class: 'wes-note' } );
	}

	function pageResultCard() {
		var refs = state.refs;
		return h( 'section', { class: 'wes-card' }, [
			h( 'div', { class: 'wes-card__head' }, [
				h( 'h3', { class: 'wes-card__title', text: 'In a search result' } ),
				seg( 'Show the result as on', [ { value: 'desktop', key: 'desktop', label: 'Computer' }, { value: 'phone', key: 'phone', label: 'Phone' } ], state.device, function ( value ) {
					state.device = value;
					drawPreview();
				}, 'device' )
			] ),
			refs.result,
			refs.hidden,
			h( 'p', { class: 'wes-note', text: 'An estimate. Search engines may shorten the text or pick other words from the page.' } )
		] );
	}

	function pageWordsCard( page ) {
		var refs = state.refs;
		var text = pageText;
		return h( 'section', { class: 'wes-card' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Title and description' } ),
			field( 'SEO title', text( 'title', 'input', { placeholder: page.suggest.title || 'Left empty, the page title and the site name are used' } ), refs.titleCount ),
			field( 'Meta description', text( 'description', 'textarea', { rows: 3, placeholder: 'Left empty, the start of the page is used. One or two sentences that say what a visitor finds here.' } ), refs.descCount ),
			field( 'Focus phrase', text( 'focus', 'input', { placeholder: 'For example: emergency electrician Harlow Bay' } ) ),
			h( 'p', { class: 'wes-note', text: state.layout === 'sidebar' ? 'Only the SEO check reads the focus phrase. It is not printed on the page.' : 'Only the Check tab reads the focus phrase. It is not printed on the page.' } )
		] );
	}

	function pageEnginesCard( page ) {
		var draft = state.draft;
		var locked = state.refs.locked;
		var text = pageText;
		var kinds = Object.keys( page.schemas ).map( function ( key ) {
			return { value: key, label: page.schemas[ key ] };
		} );

		return h( 'section', { class: 'wes-card' }, [
			h( 'h3', { class: 'wes-card__title', text: 'Search engines' } ),
			toggle( 'Hide this page from search engines', 'Asks search engines not to list it and takes it out of the sitemap.', draft.noindex, function ( on ) {
				draft.noindex = on;
				changed();
			}, locked, 'noindex' ),
			toggle( 'Do not follow the links on this page', 'Rarely needed. Leave it off unless you know why.', draft.nofollow, function ( on ) {
				draft.nofollow = on;
				changed();
			}, locked, 'nofollow' ),
			field( 'What this page is', picker( 'What this page is', kinds, draft.schema, function ( value ) {
				draft.schema = value;
				changed();
			}, 'schema', locked ) ),
			field( 'Canonical address', text( 'canonical', 'input', { type: 'url', placeholder: 'Left empty, the page\'s own address is used' } ) ),
			h( 'p', { class: 'wes-note', text: 'Fill in a canonical address only when this page is a copy of another one.' } )
		] );
	}

	function pageShareCard() {
		var refs = state.refs;
		var draft = state.draft;
		var locked = refs.locked;
		var text = pageText;
		return h( 'section', { class: 'wes-card' }, [
			h( 'h3', { class: 'wes-card__title', text: 'When the page is shared' } ),
			h( 'div', { class: 'wes-share', 'data-wes': 'share' }, [ refs.shareImage, h( 'div', { class: 'wes-share__words' }, [ refs.shareHost, refs.shareTitle, refs.shareText ] ) ] ),
			refs.shareSource,
			imageField( 'Social image', state.picked, 'Best at 1200 by 630 pixels or larger.', function ( image ) {
				state.picked = image;
				draft.social_image = image ? image.id : 0;
				render();
				changed();
			}, locked ),
			mediaList(),
			field( 'Social title', text( 'social_title', 'input', { placeholder: 'Left empty, the SEO title is used' } ) ),
			field( 'Social description', text( 'social_description', 'textarea', { rows: 2, placeholder: 'Left empty, the meta description is used' } ) )
		] );
	}

	function pageTab() {
		var page = state.page;
		var locked = page.other_plugin !== '';
		state.refs.locked = locked;
		pageRefs( page );
		return [
			locked ? banner( 'warning', page.other_plugin + ' is active. The SEO fields below are not used while it is on. Deactivate ' + page.other_plugin + ' to use them, or change this page\'s SEO in ' + page.other_plugin + '.', 'other-plugin' ) : null,
			page.discouraged ? banner( 'warning', 'The whole site asks search engines not to list it. Untick "Discourage search engines" under Settings, Reading in WordPress when the site is ready.' ) : null,
			pageResultCard(),
			pageWordsCard( page ),
			pageEnginesCard( page ),
			pageShareCard()
		];
	}
