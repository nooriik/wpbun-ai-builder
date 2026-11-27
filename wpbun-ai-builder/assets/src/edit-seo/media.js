	function pickImage( done ) {
		if ( window.wp && window.wp.media ) {
			var frame = window.wp.media( { title: 'Choose a picture', library: { type: 'image' }, multiple: false, button: { text: 'Use this picture' } } );
			frame.on( 'select', function () {
				var got = frame.state().get( 'selection' ).first().toJSON();
				done( { id: got.id, url: got.url, width: got.width || 0, height: got.height || 0, alt: got.alt || '' } );
			} );
			frame.open();
			return;
		}
		state.busy = true;
		render();
		api( 'GET', '/seo/media' ).then( function ( data ) {
			state.busy = false;
			state.media = { images: data.images, done: done };
			render();
		}, fail );
	}

	function mediaList() {
		if ( ! state.media ) {
			return null;
		}
		var media = state.media;
		return h( 'div', { class: 'wes-card', 'data-wes': 'media' }, [
			h( 'div', { class: 'wes-card__head' }, [
				h( 'h3', { class: 'wes-card__title', text: 'Choose a picture' } ),
				h( 'button', { type: 'button', class: 'wea-btn wea-btn--secondary wes-btn--small', text: 'Close', onclick: function () {
					state.media = null;
					render();
				} } )
			] ),
			media.images.length === 0 ? h( 'p', { class: 'wes-note', text: 'The media library has no pictures yet. Upload one under Media in WordPress, then come back.' } ) : h( 'div', { class: 'wes-media' }, media.images.map( function ( image ) {
				return h( 'button', { type: 'button', class: 'wes-media__item', title: image.name + ' (' + image.width + ' by ' + image.height + ')', onclick: function () {
					state.media = null;
					media.done( image );
				} }, h( 'img', { src: image.thumb, alt: image.alt || image.name, loading: 'lazy' } ) );
			} ) )
		] );
	}

	function imageField( label, picked, hint, onpick, disabled ) {
		return h( 'div', { class: 'wea-field wes-field' }, [
			h( 'span', { class: 'wea-field__label', text: label } ),
			h( 'div', { class: 'wes-row' }, [
				h( 'button', { type: 'button', class: 'wea-btn wea-btn--secondary', 'data-wes': 'pick-image', disabled: !! disabled, text: picked ? 'Change picture' : 'Choose picture', onclick: function () {
					pickImage( onpick );
				} } ),
				picked ? h( 'button', { type: 'button', class: 'wea-btn wea-btn--ghost', disabled: !! disabled, text: 'Remove', onclick: function () {
					onpick( null );
				} } ) : null,
				picked ? h( 'span', { class: 'wes-note', text: picked.width + ' by ' + picked.height + ' pixels' } ) : null
			] ),
			hint ? h( 'p', { class: 'wes-note', text: hint } ) : null
		] );
	}

