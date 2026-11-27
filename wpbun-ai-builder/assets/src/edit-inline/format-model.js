	// ------------------------------------------------------------------ formatting: read, change, write

	// What can be added to a text, by the kind of block it is: nothing but the address of a button itself, bold and
	// italic in the question of a details block, and links too in a heading, a paragraph and a list item.
	function formatsOf( marked ) {
		var how = marked.getAttribute( 'data-wpbun-edit' );
		if ( how === 'link' ) {
			return { button: true };
		}
		if ( how === 'plain' ) {
			// Round 8: a word of the contact form (a label, its button) is plain text.
			return {};
		}
		return how === 'summary' ? { bold: true, italic: true } : { bold: true, italic: true, link: true };
	}

	// One format is one element around some characters. Plain bold and plain italic are each one and the same
	// format wherever they stand, so two pieces that touch are written as one element.
	var BOLD = { kind: 'bold', el: document.createElement( 'strong' ) };
	var ITALIC = { kind: 'italic', el: document.createElement( 'em' ) };

	function formatOf( node ) {
		var tag = node.tagName;
		var kind = tag === 'STRONG' || tag === 'B' ? 'bold' : ( tag === 'EM' || tag === 'I' ? 'italic' : ( tag === 'A' ? 'link' : '' ) );
		if ( kind === 'bold' && ! node.attributes.length ) {
			return BOLD;
		}
		if ( kind === 'italic' && ! node.attributes.length ) {
			return ITALIC;
		}
		// Anything else (a link, a styled span of the design) stays the element it is.
		return { kind: kind, el: node.cloneNode( false ) };
	}

	// A line break, a picture, an empty element: one thing that is kept whole.
	function whole( node ) {
		return node.tagName === 'BR' || ( ! node.textContent && ! node.querySelector( 'br' ) );
	}

	// The text as a list: one entry per character (or per whole thing), each with the formats around it, outermost
	// first.
	function read( root ) {
		var items = [];
		( function walk( parent, formats ) {
			Array.prototype.forEach.call( parent.childNodes, function ( child ) {
				if ( child.nodeType === 3 ) {
					for ( var i = 0; i < child.data.length; i++ ) {
						items.push( { ch: child.data.charAt( i ), f: formats } );
					}
				} else if ( child.nodeType === 1 ) {
					if ( whole( child ) ) {
						items.push( { node: child.cloneNode( true ), f: formats } );
					} else {
						walk( child, formats.concat( formatOf( child ) ) );
					}
				}
			} );
		}( root, [] ) );
		return items;
	}

	function write( root, items ) {
		var fragment = document.createDocumentFragment();
		var open = [];
		var parent = fragment;
		var buffer = '';
		var flush = function () {
			if ( buffer ) {
				parent.appendChild( document.createTextNode( buffer ) );
				buffer = '';
			}
		};
		items.forEach( function ( item ) {
			var same = 0;
			while ( same < open.length && same < item.f.length && open[ same ].f === item.f[ same ] ) {
				same++;
			}
			if ( same < open.length || same < item.f.length ) {
				flush();
				open.length = same;
				parent = same ? open[ same - 1 ].node : fragment;
				for ( var i = same; i < item.f.length; i++ ) {
					var node = item.f[ i ].el.cloneNode( false );
					parent.appendChild( node );
					open.push( { f: item.f[ i ], node: node } );
					parent = node;
				}
			}
			if ( item.node ) {
				flush();
				parent.appendChild( item.node );
			} else {
				buffer += item.ch;
			}
		} );
		flush();
		root.textContent = '';
		root.appendChild( fragment );
	}

	// Where a place of the document is in that list.
	function indexOf( root, node, offset ) {
		var count = 0;
		var found = -1;
		( function walk( parent ) {
			var children = parent.childNodes;
			for ( var i = 0; i < children.length && found < 0; i++ ) {
				if ( parent === node && i === offset ) {
					found = count;
					return;
				}
				var child = children[ i ];
				if ( child.nodeType === 3 ) {
					if ( child === node ) {
						found = count + Math.min( offset, child.data.length );
						return;
					}
					count += child.data.length;
				} else if ( child.nodeType === 1 ) {
					if ( whole( child ) ) {
						if ( child === node || child.contains( node ) ) {
							found = count;
							return;
						}
						count++;
					} else {
						walk( child );
					}
				}
			}
			if ( found < 0 && parent === node ) {
				found = count;
			}
		}( root ) );
		return found < 0 ? count : found;
	}

	// And back: the place of the document for an index. At the seam of two elements `next` picks the later one.
	function pointAt( root, index, next ) {
		var count = 0;
		var hit = null;
		( function walk( parent ) {
			var children = parent.childNodes;
			for ( var i = 0; i < children.length && ! hit; i++ ) {
				var child = children[ i ];
				if ( child.nodeType === 3 ) {
					var length = child.data.length;
					if ( index >= count && ( index < count + length || ( index === count + length && ! next ) ) ) {
						hit = { node: child, offset: index - count };
						return;
					}
					count += length;
				} else if ( child.nodeType === 1 ) {
					if ( whole( child ) ) {
						if ( index === count ) {
							hit = { node: parent, offset: i };
							return;
						}
						count++;
					} else {
						walk( child );
					}
				}
			}
		}( root ) );
		return hit || { node: root, offset: root.childNodes.length };
	}

	var lastSelection = null;

