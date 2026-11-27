	// ------------------------------------------------------------------ keeping the answers

	var FIELDS = [ 'start', 'fonts', 'name', 'business_pick', 'business_type', 'business_other', 'language', 'description', 'services', 'notes', 'email', 'phone', 'street', 'city', 'postcode', 'country', 'hours', 'area', 'logo_mode', 'logo_id', 'mark_shape', 'logo_style', 'colour_mode', 'primary', 'accent', 'design' ];
	var saveTimer = 0;

	function answers() {
		var out = {};
		FIELDS.forEach( function ( name ) {
			var input = field( form, name );
			if ( ! input ) {
				return;
			}
			out[ name ] = input.type === 'radio' ? picked( form, name ) : String( input.value );
		} );
		return out;
	}

	function save( now ) {
		window.clearTimeout( saveTimer );
		var send = function () {
			var state = { step: current, path: path, fields: answers(), pages_off: pagesOff };
			post( 'wpbun_ai_builder_wizard_save', { state: JSON.stringify( state ) } );
		};
		if ( now ) {
			send();
		} else {
			saveTimer = window.setTimeout( send, 700 );
		}
	}

