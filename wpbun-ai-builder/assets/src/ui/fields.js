// ---------------------------------------------------------------------- ui/fields: finding elements and reading fields

var uiFields = ( function () {
	function all( root, selector ) {
		return Array.prototype.slice.call( root.querySelectorAll( selector ) );
	}

	function show( node, visible ) {
		if ( node ) {
			node.hidden = ! visible;
		}
	}

	/** The checked radio of a group inside a root, or ''. */
	function picked( root, name ) {
		var input = root.querySelector( 'input[name="' + name + '"]:checked' );
		return input ? input.value : '';
	}

	function field( root, name ) {
		return root.querySelector( '[name="' + name + '"]' );
	}

	function value( root, name ) {
		var input = field( root, name );
		return input ? String( input.value ).trim() : '';
	}

	return { all: all, show: show, picked: picked, field: field, value: value };
} )();

