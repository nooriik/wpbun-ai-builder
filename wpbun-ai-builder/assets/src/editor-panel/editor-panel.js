/*
 * The "WPBun AI" sidebar of the block editor: a light companion to the "Edit with AI" screen.
 *
 * It shows which section of a built page is selected (the name the builder put in the block's `metadata`) and a
 * button that opens "Edit with AI" for this page: the chat beside a live preview of the site
 * (assets/edit-screen.js). The same button sits in the editor's top bar. Unsaved changes are saved first, because
 * the AI works on the saved page.
 *
 * Plain JavaScript on the globals WordPress gives the editor (wp.plugins, wp.editor / wp.editPost, wp.element,
 * wp.data, wp.components). No JSX and no build step.
 */
( function ( wp ) {
	'use strict';

	// A paragraph, heading or list without a class of its own was added by hand: the blocks a design writes always
	// carry the design's classes. It is marked `wpbun-plain`, so blocks-adapter.css (A2b) gives it room above, as on
	// the site. Only the editor's wrapper gets the class; nothing is saved.
	if ( wp && wp.hooks && wp.compose && wp.element ) {
		wp.hooks.addFilter(
			'editor.BlockListBlock',
			'wpbun-ai-builder/plain-block',
			wp.compose.createHigherOrderComponent( function ( BlockListBlock ) {
				return function ( props ) {
					var plain = [ 'core/paragraph', 'core/heading', 'core/list' ].indexOf( props.name ) !== -1 && ! ( props.attributes && props.attributes.className );
					if ( ! plain ) {
						return wp.element.createElement( BlockListBlock, props );
					}
					var merged = {};
					Object.keys( props ).forEach( function ( key ) {
						merged[ key ] = props[ key ];
					} );
					merged.className = ( props.className ? props.className + ' ' : '' ) + 'wpbun-plain';
					return wp.element.createElement( BlockListBlock, merged );
				};
			}, 'withWpbunPlain' )
		);
	}

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! wp.components ) {
		return;
	}
	// PluginSidebar lives in wp.editor since WordPress 6.6; wp.editPost has it on older ones.
	var host = wp.editor && wp.editor.PluginSidebar ? wp.editor : wp.editPost;
	if ( ! host || ! host.PluginSidebar ) {
		return;
	}

	var createElement = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useSelect = wp.data.useSelect;
	var PanelBody = wp.components.PanelBody;
	var Button = wp.components.Button;
	var __ = wp.i18n && wp.i18n.__ ? wp.i18n.__ : function ( text ) {
		return text;
	};
	var NAME = 'wpbun-ai-builder-panel';

	// The WPBun mark (assets/wpbun-icon-white.svg), drawn in the colour of the text around it.
	var MARK = [
		'M199.074 117.283C193.955 122.383 190.777 129.46 190.777 137.295V185.157C189.705 189.37 187.487 191.846 184.05 192.493C181.315 193.01 178.525 191.883 176.474 189.979L120.242 137.793V185.157C119.171 189.37 116.953 191.846 113.516 192.493C110.781 193.01 107.991 191.883 105.939 189.979L49.7081 137.793V84.8524L105.847 140.048C110.856 144.631 116.528 144.243 120.242 136.759V84.8524L176.382 140.048C181.39 144.631 187.062 144.243 190.777 136.778V136.759C190.481 121.367 177.953 108.986 162.486 108.986C170.302 108.986 177.379 105.807 182.498 100.688C187.617 95.5698 190.777 88.4924 190.777 80.6764C190.777 88.4924 193.955 95.5698 199.074 100.688C204.193 105.807 211.27 108.986 219.086 108.986C211.27 108.986 204.193 112.146 199.074 117.283ZM129.888 16.1098C67.152 16.1098 16.1133 67.1498 16.1133 129.885C16.1133 192.622 67.152 243.66 129.888 243.66C192.625 243.66 243.663 192.622 243.663 129.885C243.663 67.1498 192.625 16.1098 129.888 16.1098Z',
		'M129.889 249.204C64.1041 249.204 10.5703 195.671 10.5703 129.885C10.5703 64.1001 64.1041 10.5668 129.889 10.5668C195.675 10.5668 249.208 64.1001 249.208 129.885C249.208 195.671 195.675 249.204 129.889 249.204ZM129.889 -0.00387449C58.1536 -0.00387449 0 58.1495 0 129.885C0 201.62 58.1536 259.773 129.889 259.773C201.624 259.773 259.777 201.62 259.777 129.885C259.777 58.1495 201.624 -0.00387449 129.889 -0.00387449Z',
	];

	function Mark( props ) {
		return createElement(
			'svg',
			{ className: 'wpbun-mark', width: props.size || 18, height: props.size || 18, viewBox: '0 0 260 260', fill: 'none', 'aria-hidden': 'true', focusable: 'false' },
			MARK.map( function ( d, i ) {
				return createElement( 'path', { key: i, d: d, fill: 'currentColor' } );
			} )
		);
	}

	// The button is WPBun's own blue (#0057a5, the app's primary button), in the top bar and in the sidebar, whatever
	// colour scheme the person chose for wp-admin. Drawn once into the page; nothing else is styled.
	( function () {
		if ( document.getElementById( 'wpbun-edit-with-ai-style' ) ) {
			return;
		}
		var css = '.wpbun-edit-with-ai-slot{display:flex;align-items:center}'
			+ '.components-button.wpbun-edit-with-ai-button{display:inline-flex;align-items:center;gap:8px;height:32px;padding:0 12px;border-radius:8px;'
			+ 'background:#0057a5;color:#fff;font-weight:500;box-shadow:none;outline:none;white-space:nowrap}'
			+ '.components-button.wpbun-edit-with-ai-button.is-wide{height:40px;width:100%;justify-content:center}'
			+ '.components-button.wpbun-edit-with-ai-button:hover:not(:disabled):not([aria-disabled="true"]){background:#004a8c;color:#fff}'
			+ '.components-button.wpbun-edit-with-ai-button:active:not(:disabled):not([aria-disabled="true"]){background:#003f78;color:#fff}'
			+ '.components-button.wpbun-edit-with-ai-button:focus-visible{box-shadow:0 0 0 2px #fff,0 0 0 4px #0057a5}'
			+ '.components-button.wpbun-edit-with-ai-button:disabled,.components-button.wpbun-edit-with-ai-button[aria-disabled="true"]{background:#0057a5;color:#fff;opacity:.6}'
			+ '.wpbun-edit-with-ai-button .wpbun-mark{flex:none}'
			+ '@media (max-width:782px){.wpbun-edit-with-ai-slot .wpbun-edit-with-ai-label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}'
			+ '.wpbun-edit-with-ai-slot .components-button.wpbun-edit-with-ai-button{padding:0 8px}}';
		var style = document.createElement( 'style' );
		style.id = 'wpbun-edit-with-ai-style';
		style.textContent = css;
		document.head.appendChild( style );
	}() );

	/** The builder's key of a block (`home.hero`, `home.hero.title`), or ''. */
	function keyOf( block ) {
		var metadata = block && block.attributes ? block.attributes.metadata : null;
		return metadata && typeof metadata.wpbun === 'string' ? metadata.wpbun : '';
	}

	/**
	 * What the panel shows about the selection, as one line of text so the editor only draws the panel again when
	 * it changes: "1" or "" (something is selected), the section's name, the section's key, the selected block's
	 * key. The section is the outermost block, from the selected one upwards, that carries a builder key.
	 */
	function describeSelection( select ) {
		var store = select( 'core/block-editor' );
		var selected = store.getSelectedBlock();
		if ( ! selected ) {
			return [ '', '', '', '' ].join( '\n' );
		}
		var chain = store.getBlockParents( selected.clientId ).map( function ( clientId ) {
			return store.getBlock( clientId );
		} );
		chain.push( selected );
		var section = null;
		var i;
		for ( i = 0; i < chain.length; i++ ) {
			if ( chain[ i ] && keyOf( chain[ i ] ) !== '' ) {
				section = chain[ i ];
				break;
			}
		}
		var sectionKey = keyOf( section );
		var metadata = section && section.attributes ? section.attributes.metadata : null;
		var name = metadata && typeof metadata.name === 'string' && metadata.name !== '' ? metadata.name : sectionKey;
		return [ '1', name, sectionKey, keyOf( selected ) ].join( '\n' ).replace( /\r/g, '' );
	}

	function Panel() {
		var found = useSelect( function ( select ) {
			return describeSelection( select );
		}, [] ).split( '\n' );
		var hasSelection = found[ 0 ] === '1';
		var name = found[ 1 ] || '';
		var sectionKey = found[ 2 ] || '';
		var selectedKey = found[ 3 ] || '';
		var section = sectionKey !== '';

		var about;
		if ( section ) {
			about = createElement(
				Fragment,
				null,
				createElement( 'p', null, createElement( 'strong', null, name ) ),
				createElement( 'p', { className: 'description' }, __( 'Section key:', 'wpbun-ai-builder' ), ' ', createElement( 'code', null, sectionKey ) ),
				selectedKey !== '' && selectedKey !== sectionKey
					? createElement( 'p', { className: 'description' }, __( 'Selected text:', 'wpbun-ai-builder' ), ' ', createElement( 'code', null, selectedKey ) )
					: null
			);
		} else if ( hasSelection ) {
			about = createElement( 'p', null, __( 'This block is not part of a section the builder made. Select a section of a built page to see it here.', 'wpbun-ai-builder' ) );
		} else {
			about = createElement( 'p', null, __( 'Select a section of the page to see it here.', 'wpbun-ai-builder' ) );
		}

		return createElement(
			Fragment,
			null,
			createElement( PanelBody, { title: __( 'Selected section', 'wpbun-ai-builder' ), initialOpen: true }, about ),
			createElement(
				PanelBody,
				{ title: __( 'Ask the AI', 'wpbun-ai-builder' ), initialOpen: true },
				createElement( 'p', null, __( 'Tell the AI what to change and watch it happen in a live preview of your site. Each change can be undone.', 'wpbun-ai-builder' ) ),
				createElement( OpenButton, { variant: 'primary' } )
			)
		);
	}

	/** Where "Edit with AI" is for the post being edited, or '' when this post cannot be edited that way. */
	function screenFor( postId, postType ) {
		var data = window.wpbunAiBuilderEditor;
		if ( ! data || ! data.screen || ! postId || ! Array.isArray( data.types ) || data.types.indexOf( postType ) === -1 ) {
			return '';
		}
		return data.screen + '&post=' + encodeURIComponent( postId );
	}

	/** The "Edit with AI" button: saves what is unsaved, then opens the screen. */
	function OpenButton( props ) {
		var post = useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			return editor ? [ editor.getCurrentPostId(), editor.getCurrentPostType(), editor.isEditedPostDirty() ? '1' : '', editor.isSavingPost() ? '1' : '' ].join( '\n' ) : '';
		}, [] ).split( '\n' );
		var url = screenFor( post[ 0 ], post[ 1 ] );
		if ( url === '' ) {
			return props.variant === 'primary'
				? createElement( 'p', { className: 'description' }, __( 'Edit with AI works on pages and posts. Open one from the Pages list.', 'wpbun-ai-builder' ) )
				: null;
		}
		return createElement(
			Button,
			{
				className: 'wpbun-edit-with-ai-button' + ( props.variant === 'primary' ? ' is-wide' : '' ),
				isBusy: post[ 3 ] === '1',
				disabled: post[ 3 ] === '1',
				onClick: function () {
					var go = function () {
						window.location.href = url;
					};
					if ( post[ 2 ] === '1' ) {
						// The AI reads the saved page: save first. If saving fails the editor says why, and we stay.
						wp.data.dispatch( 'core/editor' ).savePost().then( function () {
							if ( ! wp.data.select( 'core/editor' ).didPostSaveRequestFail() ) {
								go();
							}
						} );
					} else {
						go();
					}
				},
			},
			createElement( Mark, { size: props.variant === 'primary' ? 20 : 18 } ),
			createElement( 'span', { className: 'wpbun-edit-with-ai-label' }, __( 'Edit with AI', 'wpbun-ai-builder' ) )
		);
	}

	/**
	 * The same button in the editor's top bar, left of Save. WordPress has no slot for a button there, so it is
	 * drawn into the bar's own element; when a WordPress version names that element differently, the button is in
	 * the sidebar only.
	 */
	function HeaderButton() {
		var found = wp.element.useState( null );
		var place = found[ 0 ];
		var setPlace = found[ 1 ];
		wp.element.useEffect( function () {
			var look = function () {
				var bar = document.querySelector( '.editor-header__settings, .edit-post-header__settings' );
				if ( ! bar ) {
					return;
				}
				var slot = bar.querySelector( '.wpbun-edit-with-ai-slot' );
				if ( ! slot ) {
					slot = document.createElement( 'div' );
					slot.className = 'wpbun-edit-with-ai-slot';
					bar.insertBefore( slot, bar.firstChild );
				}
				setPlace( slot );
			};
			look();
			// The bar is drawn again when the editor changes mode; look again a few times a second, cheaply.
			var timer = window.setInterval( look, 1500 );
			return function () {
				window.clearInterval( timer );
			};
		}, [] );
		return place && place.isConnected ? wp.element.createPortal( createElement( OpenButton, { variant: 'secondary' } ), place ) : null;
	}

	wp.plugins.registerPlugin( NAME, {
		icon: createElement( Mark, { size: 20 } ),
		render: function () {
			return createElement(
				Fragment,
				null,
				createElement( HeaderButton, null ),
				createElement(
					host.PluginSidebar,
					{ name: NAME, title: __( 'WPBun AI', 'wpbun-ai-builder' ), icon: createElement( Mark, { size: 20 } ) },
					createElement( Panel, null )
				)
			);
		},
	} );
}( window.wp ) );
