/*
 * The "SEO" panel of the block editor's document settings: the SEO title, the meta description, the focus phrase
 * and "Hide this page from search engines". The fields are post meta registered for the REST API
 * (WPBun_AI_Builder_Seo::register_meta), so they are saved with the page by the editor's own Save button and are
 * in its undo. Everything else (the social fields, the check, the site settings) is in Edit with AI.
 *
 * No JSX, no build step: wp.element.createElement on what WordPress ships.
 */
( function ( wp, config ) {
	'use strict';
	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! wp.components || ! config ) {
		return;
	}
	var el = wp.element.createElement;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel ) {
		return;
	}
	var keys = config.keys;

	function count( length, max ) {
		return length === 0 ? 'Left empty, it is made from the page.' : length + ' of ' + max + ' characters.' + ( length > max ? ' Too long: the end is cut off in a search result.' : '' );
	}

	function seoTitle( title, set, locked ) {
		return el( wp.components.TextControl, {
			label: 'SEO title',
			value: title,
			onChange: set( 'title' ),
			disabled: locked,
			help: count( title.length, config.titleMax ),
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true
		} );
	}

	function seoDescription( description, set, locked ) {
		return el( wp.components.TextareaControl, {
			label: 'Meta description',
			value: description,
			onChange: set( 'description' ),
			disabled: locked,
			rows: 3,
			help: count( description.length, config.descMax ),
			__nextHasNoMarginBottom: true
		} );
	}

	function seoFocus( meta, set, locked ) {
		return el( wp.components.TextControl, {
			label: 'Focus phrase',
			value: String( meta[ keys.focus ] || '' ),
			onChange: set( 'focus' ),
			disabled: locked,
			help: 'Only used by the SEO check in Edit with AI. It is not printed on the page.',
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true
		} );
	}

	function seoHide( meta, set, locked ) {
		return el( wp.components.ToggleControl, {
			label: 'Hide this page from search engines',
			checked: !! meta[ keys.noindex ],
			onChange: set( 'noindex' ),
			disabled: locked,
			help: 'Asks search engines not to list the page and takes it out of the sitemap.',
			__nextHasNoMarginBottom: true
		} );
	}

	function SeoPanel() {
		var type = wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );
		var meta = wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );
		var editPost = wp.data.useDispatch( 'core/editor' ).editPost;
		if ( config.types.indexOf( type ) === -1 ) {
			return null;
		}
		var locked = config.otherPlugin !== '';
		var set = function ( field ) {
			return function ( value ) {
				var change = {};
				change[ keys[ field ] ] = value;
				editPost( { meta: change } );
			};
		};
		var title = String( meta[ keys.title ] || '' );
		var description = String( meta[ keys.description ] || '' );

		return el( Panel, { name: 'wpbun-seo', title: 'SEO', className: 'wpbun-seo-panel' },
			locked ? el( 'p', { className: 'wpbun-seo-panel__other' }, config.otherPlugin + ' is active, so these fields are not used. Deactivate ' + config.otherPlugin + ' to use them, or change this page\'s SEO in ' + config.otherPlugin + '.' ) : null,
			seoTitle( title, set, locked ),
			seoDescription( description, set, locked ),
			seoFocus( meta, set, locked ),
			seoHide( meta, set, locked ),
			el( 'p', {}, 'The social image, the check and the site-wide settings are under SEO in Edit with AI.' )
		);
	}

	wp.plugins.registerPlugin( 'wpbun-ai-builder-seo', { render: SeoPanel } );
}( window.wp, window.wpbunAiBuilderSeo ) );
