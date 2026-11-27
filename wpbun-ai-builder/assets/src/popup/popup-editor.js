/**
 * A popup in the block editor: the "Popup" panel in the sidebar holds its settings (the meta field _wpbun_popup,
 * the JSON WPBun_AI_Builder_Popup_Settings reads), the canvas shows the body as a visitor sees it (the classes
 * .wpbun-popup-editing and --{kind}, --{size}, --flush that popup-editor.css draws), and Preview opens the site with
 * the popup open (?wpbun_popup_preview=ID). Saving is WordPress's own Save; the plugin records it as one version of
 * the history (WPBun_AI_Builder_Popups_Editor).
 *
 * Plain JavaScript on WordPress's own packages, no build step.
 */
( function ( wp, cfg ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! wp.components || ! cfg ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var C = wp.components;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	var D = 'wpbun-ai-builder';
	var META = cfg.meta;

	/** The settings as stored, over the defaults. */
	function read( meta ) {
		var stored = {};
		try {
			stored = JSON.parse( ( meta && meta[ META ] ) || '{}' ) || {};
		} catch ( e ) {
			stored = {};
		}
		return Object.assign( {}, cfg.defaults, stored );
	}

	/** The canvas: the classes popup-editor.css draws, on the editor's wrapper, inside the frame when there is one. */
	function paint( s ) {
		var docs = [ document ];
		var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
		if ( frame && frame.contentDocument ) {
			docs.push( frame.contentDocument );
		}
		docs.forEach( function ( doc ) {
			var wrap = doc.querySelector( '.editor-styles-wrapper' );
			if ( ! wrap ) {
				return;
			}
			wrap.className = wrap.className.replace( /\s?wpbun-popup-editing[\w-]*/g, '' );
			wrap.classList.add( 'wpbun-popup-editing', 'wpbun-popup-editing--' + s.kind, 'wpbun-popup-editing--' + s.size );
			if ( s.padding === 'none' ) {
				wrap.classList.add( 'wpbun-popup-editing--flush' );
			}
		} );
	}

	function choice( s, set, name, label, options, help ) {
		return el( C.SelectControl, {
			key: name,
			label: label,
			help: help,
			value: s[ name ],
			options: options.map( function ( o ) {
				return { value: o[ 0 ], label: o[ 1 ] };
			} ),
			onChange: function ( v ) {
				set( name, v );
			},
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	function number( s, set, name, label, max, help ) {
		return el( C.TextControl, {
			key: name,
			type: 'number',
			min: 0,
			max: max,
			label: label,
			help: help,
			value: String( s[ name ] ),
			onChange: function ( v ) {
				set( name, Math.max( 0, Math.min( max, parseInt( v, 10 ) || 0 ) ) );
			},
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	function flag( s, set, name, label, help ) {
		return el( C.ToggleControl, {
			key: name,
			label: label,
			help: help,
			checked: !! s[ name ],
			onChange: function ( v ) {
				set( name, v );
			},
			__nextHasNoMarginBottom: true,
		} );
	}

	function text( s, set, name, label, help, type ) {
		return el( C.TextControl, {
			key: name,
			type: type || 'text',
			label: label,
			help: help,
			value: s[ name ] || '',
			onChange: function ( v ) {
				set( name, v );
			},
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	/** The look: kind, size, corner, padding, backdrop, close button. */
	function look( s, set ) {
		return [
			choice( s, set, 'kind', __( 'Kind', D ), cfg.kinds ),
			s.kind === 'modal' || s.kind === 'corner' ? choice( s, set, 'size', __( 'Width', D ), [ [ 'small', __( 'Small', D ) ], [ 'medium', __( 'Medium', D ) ], [ 'large', __( 'Large', D ) ] ] ) : null,
			s.kind === 'corner' ? choice( s, set, 'corner', __( 'Corner', D ), [ [ 'right', __( 'Lower right', D ) ], [ 'left', __( 'Lower left', D ) ] ] ) : null,
			choice( s, set, 'padding', __( 'Space inside', D ), [ [ 'normal', __( 'Normal', D ) ], [ 'none', __( 'None: a picture reaches the edges', D ) ] ] ),
			s.kind === 'modal' || s.kind === 'full' ? text( s, set, 'backdrop', __( 'Colour behind it', D ), __( 'Like #111827, or none. Empty: dark grey.', D ) ) : null,
			choice( s, set, 'close', __( 'Close button', D ), [ [ 'icon', __( 'An ×', D ) ], [ 'text', __( 'The word Close', D ) ] ] ),
		];
	}

	/** How it opens and how often. */
	function opening( s, set, slug ) {
		return [
			el( 'p', { key: 'link' }, cfg.link.replace( '%s', '#popup-' + ( slug || '' ) ) ),
			number( s, set, 'delay', __( 'Open after seconds', D ), 600, __( '0: not by time.', D ) ),
			number( s, set, 'scroll', __( 'Open at per cent scrolled', D ), 100, __( '0: not by scrolling.', D ) ),
			flag( s, set, 'exit', __( 'Open when the visitor leaves', D ), __( 'On a computer, when the pointer leaves the window.', D ) ),
			flag( s, set, 'load', __( 'Open as soon as the page is there', D ) ),
			choice( s, set, 'frequency', __( 'How often it opens by itself', D ), [ [ 'every', __( 'Every page view', D ) ], [ 'visit', __( 'Once a visit', D ) ], [ 'days', __( 'Once every few days', D ) ] ] ),
			s.frequency === 'days' ? number( s, set, 'days', __( 'Days', D ), 365 ) : null,
			flag( s, set, 'stop_sent', __( 'Never again once its form was sent', D ) ),
			flag( s, set, 'phone', __( 'Open by itself on phones', D ), __( 'Off: on a phone only a link opens it.', D ) ),
		];
	}

	/** Where and when it shows. */
	function where( s, set ) {
		return [
			choice( s, set, 'show', __( 'Show on', D ), [ [ 'all', __( 'Every page', D ) ], [ 'only', __( 'Only the pages below', D ) ], [ 'except', __( 'Every page but those below', D ) ] ] ),
			s.show === 'all' ? null : el( C.TextControl, {
				key: 'pages',
				label: __( 'Page ids, comma separated', D ),
				value: ( s.pages || [] ).join( ', ' ),
				onChange: function ( v ) {
					set( 'pages', v.split( /[\s,]+/ ).map( function ( n ) {
						return parseInt( n, 10 );
					} ).filter( function ( n ) {
						return n > 0;
					} ) );
				},
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
			} ),
			s.show === 'all' ? null : el( 'fieldset', { key: 'kinds', className: 'wpbun-popup-kinds' }, el( 'legend', null, __( 'Kinds of page', D ) ), cfg.pageKinds.map( function ( k ) {
				return el( C.CheckboxControl, {
					key: k[ 0 ],
					label: k[ 1 ],
					checked: ( s.kinds || [] ).indexOf( k[ 0 ] ) > -1,
					onChange: function ( on ) {
						var list = ( s.kinds || [] ).filter( function ( x ) {
							return x !== k[ 0 ];
						} );
						set( 'kinds', on ? list.concat( [ k[ 0 ] ] ) : list );
					},
					__nextHasNoMarginBottom: true,
				} );
			} ) ),
			text( s, set, 'start', __( 'First day', D ), null, 'date' ),
			text( s, set, 'end', __( 'Last day', D ), null, 'date' ),
		];
	}

	function PopupPanel() {
		var data = wp.data.useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			return { type: editor.getCurrentPostType(), id: editor.getCurrentPostId(), slug: editor.getEditedPostAttribute( 'slug' ), meta: editor.getEditedPostAttribute( 'meta' ) };
		}, [] );
		var edit = wp.data.useDispatch( 'core/editor' ).editPost;
		var s = read( data.meta );
		wp.element.useEffect( function () {
			if ( data.type === cfg.type ) {
				paint( s );
				var again = window.setInterval( function () {
					paint( s );
				}, 1500 );
				return function () {
					window.clearInterval( again );
				};
			}
		} );
		if ( data.type !== cfg.type ) {
			return null;
		}
		var set = function ( name, value ) {
			var next = Object.assign( {}, s );
			next[ name ] = value;
			var meta = {};
			meta[ META ] = JSON.stringify( next );
			edit( { meta: meta } );
		};
		return el(
			Panel,
			{ name: 'wpbun-popup', title: __( 'Popup', D ), className: 'wpbun-popup-panel' },
			el( C.ExternalLink, { href: cfg.preview + data.id }, __( 'Preview on the website', D ) ),
			el( 'p', { className: 'wpbun-popup-panel__note' }, __( 'The preview shows the popup as last saved.', D ) ),
			el( 'h3', null, __( 'Look', D ) ),
			look( s, set ),
			el( 'h3', null, __( 'Opening', D ) ),
			opening( s, set, data.slug ),
			el( 'h3', null, __( 'Where', D ) ),
			where( s, set )
		);
	}

	if ( Panel ) {
		wp.plugins.registerPlugin( 'wpbun-popup', { render: PopupPanel } );
	}
}( window.wp, window.wpbunPopupEditor ) );
