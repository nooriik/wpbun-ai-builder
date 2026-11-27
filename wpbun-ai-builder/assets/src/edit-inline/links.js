	// An address as it may be stored, '' for none, null for one that is not allowed. The server checks the same
	// (WPBun_AI_Builder_Edit_Inline::address); here a bare domain or e-mail address is completed first.
	function address( value ) {
		var v = String( value || '' ).trim();
		if ( ! v ) {
			return '';
		}
		if ( v.length > 2000 || /[\s"<>\\`\u0000-\u001f\u007f]/.test( v ) ) {
			return null;
		}
		if ( /^[^@\/:?#]+@[^@\/:?#]+\.[^@\/:?#]+$/.test( v ) ) {
			v = 'mailto:' + v;
		} else if ( /^[a-z0-9-]+(\.[a-z0-9-]+)+(:\d+)?([\/?#].*)?$/i.test( v ) ) {
			v = 'https://' + v;
		}
		if ( /^[#?]/.test( v ) || /^\/(?!\/)/.test( v ) || /^https?:\/\/[^\/?#@:]+(:\d+)?([\/?#]|$)/i.test( v ) || /^mailto:[^@?]+@[^@?]+(\?.*)?$/i.test( v ) || /^tel:\+?[0-9().\-]+$/i.test( v ) ) {
			return v;
		}
		return null;
	}

	// What the Link control would change right now: the link the caret or selection is in, and the stretch a new
	// link would go around.
	function linkTarget() {
		var at = selected();
		if ( ! at ) {
			return null;
		}
		var items = read( active.el );
		var link = null;
		var range = at;
		if ( at.start === at.end ) {
			var before = at.start > 0 ? formatIn( items[ at.start - 1 ], 'link' ) : null;
			var after = at.start < items.length ? formatIn( items[ at.start ], 'link' ) : null;
			link = before && after && before !== after ? before : ( before || after );
			range = link ? null : wordAt( items, at.start );
		} else {
			for ( var i = at.start; i < at.end && ! link; i++ ) {
				link = formatIn( items[ i ], 'link' );
			}
		}
		// A selection that lies inside one link changes that whole link.
		var inside = !! link && ( ! range || allHave( items, range, 'link' ) );
		for ( var j = range ? range.start : 0; inside && range && j < range.end; j++ ) {
			inside = formatIn( items[ j ], 'link' ) === link || typeof items[ j ].ch !== 'string';
		}
		return { at: at, items: items, link: link, range: range, whole: inside };
	}

	function setLink( target, href ) {
		var record = active;
		var items = target.items;
		var made = { kind: 'link', el: document.createElement( 'a' ) };
		made.el.setAttribute( 'href', href );
		if ( target.link ) {
			// A link that is repointed keeps how it opens.
			[ 'target', 'rel' ].forEach( function ( name ) {
				if ( target.link.el.hasAttribute( name ) ) {
					made.el.setAttribute( name, target.link.el.getAttribute( name ) );
				}
			} );
		}
		items.forEach( function ( item, i ) {
			var has = formatIn( item, 'link' );
			if ( target.whole ) {
				if ( has === target.link ) {
					item.f = item.f.map( function ( f ) {
						return f === has ? made : f;
					} );
				}
			} else if ( i >= target.range.start && i < target.range.end ) {
				// A link never sits inside another one; the new one goes around everything else of its stretch.
				item.f = [ made ].concat( item.f.filter( function ( f ) {
					return f.kind !== 'link';
				} ) );
			}
		} );
		write( record.el, items );
		touched( record );
	}

	function removeLink( target ) {
		var record = active;
		var gone = [];
		target.items.forEach( function ( item, i ) {
			var has = formatIn( item, 'link' );
			if ( has && ( has === target.link || ( target.range && i >= target.range.start && i < target.range.end ) ) && gone.indexOf( has ) === -1 ) {
				gone.push( has );
			}
		} );
		target.items.forEach( function ( item ) {
			item.f = item.f.filter( function ( f ) {
				return gone.indexOf( f ) === -1;
			} );
		} );
		write( record.el, target.items );
		touched( record );
	}

