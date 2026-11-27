// ---------------------------------------------------------------------- transfer: the preview and the result

/*
 * What an import would do, drawn from the answer of /transfer/import/inspect (WPBun_AI_Builder_Transfer_Preview),
 * and what it did, from the last answer of /transfer/import/run (WPBun_AI_Builder_Transfer_Result). Everything is
 * written with textContent: nothing of the file is ever read as HTML.
 */
var transferPreview = ( function () {
	var D = 'wpbun-ai-builder';
	var i18n = window.wp && window.wp.i18n ? window.wp.i18n : null;
	var __ = i18n ? i18n.__ : function ( text ) {
		return text;
	};
	var sprintf = i18n ? i18n.sprintf : function ( text ) {
		return text;
	};
	var _n = i18n ? i18n._n : function ( one, many, n ) {
		return n === 1 ? one : many;
	};

	var BOX = 'mt-4 ' + uiTw.INSET + ' bg-white text-[#4b5563]';
	var GROUP = 'mt-4';
	var GROUP_TITLE = 'mb-2 ' + uiTw.ROW_LABEL;
	var LIST = 'list-disc space-y-1 pl-5 text-sm text-[#4b5563] [overflow-wrap:anywhere]';
	var NOTE = 'mt-4 ' + uiTw.ROW_HINT;
	var LEAD = 'text-sm text-[#141B38]';

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			if ( key === 'text' ) {
				node.textContent = attrs[ key ];
			} else {
				node.setAttribute( key, attrs[ key ] );
			}
		} );
		( children || [] ).forEach( function ( child ) {
			if ( child ) {
				node.appendChild( typeof child === 'string' ? document.createTextNode( child ) : child );
			}
		} );
		return node;
	}

	function section( title, lines ) {
		if ( ! lines.length ) {
			return null;
		}
		return el( 'div', { class: GROUP }, [
			el( 'h4', { class: GROUP_TITLE, text: title } ),
			el( 'ul', { class: LIST }, lines.map( function ( line ) {
				return typeof line === 'string' ? el( 'li', { text: line } ) : el( 'li', {}, [ line ] );
			} ) ),
		] );
	}

	function counts( c, types ) {
		// Each kind as "1 page" or "9 pages"; the owner's own content types right after the pages and posts.
		var names = [
			[ 'page', function ( n ) {
				return _n( '%d page', '%d pages', n, D );
			} ],
			[ 'post', function ( n ) {
				return _n( '%d post', '%d posts', n, D );
			} ],
		].concat( ( types || [] ).map( function ( t ) {
			return [ t.slug, function ( n ) {
				return '%d ' + ( n === 1 ? t.singular : t.plural ).toLowerCase();
			} ];
		} ), [
			[ 'wpbun_popup', function ( n ) {
				return _n( '%d popup', '%d popups', n, D );
			} ],
			[ 'wp_navigation', function ( n ) {
				return _n( '%d menu', '%d menus', n, D );
			} ],
			[ 'wp_template_part', function ( n ) {
				return _n( '%d header, footer or other part', '%d header, footer and other parts', n, D );
			} ],
			[ 'wp_template', function ( n ) {
				return _n( '%d template', '%d templates', n, D );
			} ],
			[ 'wp_font_family', function ( n ) {
				return _n( '%d font', '%d fonts', n, D );
			} ],
			[ 'media', function ( n ) {
				return _n( '%d photo or file', '%d photos and files', n, D );
			} ],
			[ 'terms', function ( n ) {
				return _n( '%d category or tag', '%d categories and tags', n, D );
			} ],
		] );
		return names.filter( function ( one ) {
			return c[ one[ 0 ] ];
		} ).map( function ( one ) {
			return sprintf( one[ 1 ]( c[ one[ 0 ] ] ), c[ one[ 0 ] ] );
		} ).join( ', ' );
	}

	function choices() {
		var options = [ [ 'replace', __( 'Replace mine', D ) ], [ 'both', __( 'Keep both', D ) ], [ 'skip', __( 'Keep mine', D ) ] ];
		return el( 'div', { class: uiTw.SEG + ' mt-3 max-w-full overflow-x-auto', role: 'radiogroup', 'aria-label': __( 'Pages with the same address', D ) }, options.map( function ( o, i ) {
			return el( 'button', { type: 'button', class: uiTw.SEG_OPTION, role: 'radio', 'aria-checked': i === 0 ? 'true' : 'false', 'data-wbt': 'same', 'data-value': o[ 0 ], text: o[ 1 ] } );
		} ) );
	}

	function addons( a ) {
		return ( a.missing || [] ).map( function ( m ) {
			return el( 'span', {}, [
				sprintf( __( '%1$s %2$s is not on this site, so its settings are left out. ', D ), m.name, m.version ),
				a.screen ? el( 'a', { class: uiTw.LINK, href: a.screen, text: __( 'Install it on the Add-ons screen', D ) } ) : null,
				__( ', then import again.', D ),
			] );
		} );
	}

	function draw( box, p ) {
		var design = p.design || {};
		box.textContent = '';
		box.hidden = false;
		box.appendChild( el( 'div', { class: BOX }, [
			el( 'p', { class: LEAD, text: sprintf( __( 'From %1$s, exported %2$s. It holds %3$s.', D ), p.source.site, p.source.made.slice( 0, 10 ), counts( p.counts || {}, p.types ) ) } ),
			p.source.photos ? null : el( 'p', { class: 'mt-4 ' + uiTw.ALERT + ' ' + uiTw.alert( 'warning' ), 'data-tone': 'warning', text: __( 'This file has no photos. They are downloaded from the old site during the import, so it must still be online.', D ) } ),
			section( __( 'Replaced on this site', D ), ( p.site || [] ).concat( p.replaced || [] ) ),
			p.same && p.same.length ? el( 'div', { class: GROUP }, [
				el( 'h4', { class: GROUP_TITLE, text: sprintf( __( '%d pages and posts have the same address as one here', D ), p.same.length ) } ),
				el( 'ul', { class: LIST }, p.same.slice( 0, 30 ).map( function ( s ) {
					return el( 'li', {}, [ el( 'a', { class: uiTw.LINK, href: s.url, target: '_blank', rel: 'noopener', text: s.title } ), ' (/' + s.slug + '/)' ] );
				} ) ),
				choices(),
			] ) : null,
			design.slug && ! design.installed ? el( 'p', { class: NOTE, text: sprintf( __( 'The design %1$s %2$s is downloaded from WPBun first.', D ), design.slug, design.version ) } ) : null,
			section( __( 'Add-ons', D ), addons( p.addons || {} ) ),
			section( __( 'Left out', D ), ( p.skipped || [] ).map( function ( s ) {
				return sprintf( __( '%1$s: %2$s', D ), s.title, s.why );
			} ).concat( p.notes || [] ) ),
			el( 'p', { class: NOTE, text: sprintf( __( 'Every page and post will belong to you (%s). No users are made, and no author is matched by name or email.', D ), p.owner ) } ),
			el( 'p', { class: NOTE, text: __( 'Not copied: users, keys, connected AI apps, the version history, form messages, comments, and whether search engines may list the site (that stays as this site has it).', D ) } ),
		] ) );
	}

	function pick( event ) {
		event.currentTarget.parentNode.querySelectorAll( '[data-wbt="same"]' ).forEach( function ( option ) {
			option.setAttribute( 'aria-checked', option === event.currentTarget ? 'true' : 'false' );
		} );
	}

	function result( box, data ) {
		box.textContent = '';
		box.hidden = false;
		box.appendChild( el( 'div', { class: BOX }, [
			el( 'p', { class: LEAD }, [
				sprintf( __( '%1$d added, %2$d replaced, %3$s. ', D ), data.counts.added, data.counts.replaced, sprintf( _n( '%d photo or file', '%d photos and files', data.counts.media, D ), data.counts.media ) ),
				data.counts.kept ? sprintf( _n( '%d page or post of the same address was kept as it was. ', '%d pages and posts of the same address were kept as they were. ', data.counts.kept, D ), data.counts.kept ) : '',
				el( 'a', { class: uiTw.LINK, href: data.home, target: '_blank', rel: 'noopener', text: __( 'View the site', D ) } ),
			] ),
			section( __( 'Pages, posts and entries', D ), ( data.pages || [] ).map( function ( page ) {
				return el( 'span', {}, [
					el( 'a', { class: uiTw.LINK, href: page.url, target: '_blank', rel: 'noopener', text: page.title } ),
					page.status === 'publish' ? '' : ' (' + page.status + ')',
					page.edit ? ' · ' : '',
					page.edit ? el( 'a', { class: uiTw.LINK, href: page.edit, text: __( 'Edit', D ) } ) : null,
				] );
			} ) ),
			section( __( 'Notes', D ), data.problems || [] ),
			el( 'p', { class: 'mt-4' }, [ el( 'button', { type: 'button', class: uiTw.button( 'danger-outline' ), 'data-wbt': 'undo', text: __( 'Undo import', D ) } ) ] ),
		] ) );
	}

	return { draw: draw, pick: pick, result: result };
} )();
