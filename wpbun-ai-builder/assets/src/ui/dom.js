// ---------------------------------------------------------------------- ui/dom: elements

var uiDom = ( function () {
	/** One attribute of builder(): what is not a class, a text, a listener or a property is set as an attribute. */
	function setOne( node, name, value, properties ) {
		if ( value === null || value === undefined || value === false ) {
			return;
		}
		if ( name === 'class' ) {
			node.className = value;
		} else if ( name === 'text' ) {
			node.textContent = value;
		} else if ( name.indexOf( 'on' ) === 0 && typeof value === 'function' ) {
			node.addEventListener( name.slice( 2 ), value );
		} else if ( properties.indexOf( name ) !== -1 ) {
			node[ name ] = value;
		} else {
			node.setAttribute( name, value === true ? '' : value );
		}
	}

	function addChild( node, child ) {
		if ( child === null || child === undefined || child === false || child === '' ) {
			return;
		}
		node.appendChild( typeof child === 'object' ? child : document.createTextNode( String( child ) ) );
	}

	/**
	 * The one element builder, in the two ways the screens call it:
	 *
	 *   el( 'p', { class: 'x', text: 'Hi', onclick: fn, 'data-id': 3 }, [ children ] )
	 *   el( 'p', 'x', 'Hi' )            a class name and a text
	 *
	 * `properties` names what a screen sets on the node itself and not as an attribute (`value`, `checked`): the
	 * screens differ in that, and what they draw must not.
	 */
	function builder( properties ) {
		var own = properties || [];
		return function ( tag, attrs, children ) {
			var node = document.createElement( tag );
			if ( typeof attrs === 'string' ) {
				attrs = { class: attrs || null };
			}
			Object.keys( attrs || {} ).forEach( function ( name ) {
				setOne( node, name, attrs[ name ], own );
			} );
			( Array.isArray( children ) ? children : [ children ] ).forEach( function ( child ) {
				addChild( node, child );
			} );
			return node;
		};
	}

	return { builder: builder };
} )();

