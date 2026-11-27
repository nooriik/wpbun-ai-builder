/**
 * The contact form block in the block editor (round 8, docs/wordpress-builder/round-8-contact-form.md).
 *
 * The block is drawn by the site (a dynamic block), so the editor shows the same form the visitors get. Its words
 * and fields are set in the sidebar: Fields (which show, which are required), Words (each label, the button, the
 * message after sending, the privacy line) and Topics (the list visitors pick from). Nothing is saved into the page
 * but the settings: save() is null.
 *
 * Plain JavaScript on WordPress's own packages, no build step.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element || ! wp.blockEditor || ! wp.components ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;
	var data = window.wpbunContactForm || { defaults: {}, limits: {} };
	var D = 'wpbun-ai-builder';

	var WORDS = [
		[ 'nameLabel', __( 'Name label', D ) ],
		[ 'emailLabel', __( 'Email label', D ) ],
		[ 'phoneLabel', __( 'Phone label', D ) ],
		[ 'placeLabel', __( 'Postcode or town label', D ) ],
		[ 'topicLabel', __( 'Topic label', D ) ],
		[ 'messageLabel', __( 'Message label', D ) ],
		[ 'submitLabel', __( 'Button', D ) ],
		[ 'successNote', __( 'Message after sending', D ) ],
		[ 'privacyNote', __( 'Privacy line (a link to your Privacy Policy follows it)', D ) ],
		[ 'consentLabel', __( 'Words beside the consent box', D ) ],
	];

	var HINTS = [
		[ 'name', __( 'Name', D ) ],
		[ 'email', __( 'Email', D ) ],
		[ 'phone', __( 'Phone', D ) ],
		[ 'place', __( 'Postcode or town', D ) ],
		[ 'topic', __( 'Topic list (instead of "Choose one")', D ) ],
		[ 'message', __( 'Message', D ) ],
	];

	/** The switches of the Fields panel: which fields the form asks for, and which of them must be filled in. */
	function fieldToggles( a, set ) {
		var toggle = function ( name, label, help, disabled ) {
			return el( ToggleControl, {
				key: name,
				label: label,
				help: help,
				checked: !! a[ name ],
				disabled: !! disabled,
				onChange: set( name ),
				__nextHasNoMarginBottom: true,
			} );
		};
		var both = a.showEmail && a.showPhone;
		return [
			el( 'p', { key: 'always' }, __( 'Name is always asked for.', D ) ),
			toggle( 'showMessage', __( 'Message', D ), __( 'Off for a short form, such as a newsletter box.', D ) ),
			toggle( 'showEmail', __( 'Email', D ), null, a.showEmail && ! a.showPhone ),
			both ? toggle( 'requireEmail', __( 'Email is required', D ), __( 'Off: email or phone, one is enough.', D ) ) : null,
			toggle( 'showPhone', __( 'Phone', D ), null, a.showPhone && ! a.showEmail ),
			both ? toggle( 'requirePhone', __( 'Phone is required', D ) ) : null,
			toggle( 'showPlace', __( 'Postcode or town', D ) ),
			a.showPlace ? toggle( 'requirePlace', __( 'Postcode or town is required', D ) ) : null,
			toggle( 'showTopic', __( 'What they need help with', D ), __( 'A list to pick from: your services, or the topics below.', D ) ),
			a.showTopic ? toggle( 'requireTopic', __( 'Picking one is required', D ) ) : null,
			toggle( 'showConsent', __( 'Consent box', D ), __( 'A box the visitor must tick to agree to be contacted.', D ) ),
		];
	}

	/** One text field for each sentence of the form. */
	function wordControls( a, set ) {
		return WORDS.map( function ( pair ) {
			var name = pair[ 0 ];
			var long = name === 'successNote' || name === 'privacyNote';
			return el( long ? TextareaControl : TextControl, {
				key: name,
				label: pair[ 1 ],
				value: a[ name ] || '',
				placeholder: data.defaults[ name ] || '',
				maxLength: data.limits[ name ] || 200,
				rows: long ? 3 : undefined,
				onChange: set( name ),
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: long ? undefined : true,
			} );
		} );
	}

	/** The hint shown inside each empty field, and where this form's messages go. */
	function hintControls( a, set ) {
		var list = HINTS.map( function ( pair ) {
			var name = pair[ 0 ] + 'Placeholder';
			return el( TextControl, {
				key: name,
				label: pair[ 1 ],
				value: a[ name ] || '',
				maxLength: ( data.hints || {} )[ pair[ 0 ] ] || 80,
				onChange: set( name ),
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
			} );
		} );
		return list.concat( [
			el( TextControl, {
				key: 'recipient',
				type: 'email',
				label: __( 'Send this form\'s messages to', D ),
				help: __( 'Leave empty to use the address on the Submissions screen.', D ),
				value: a.recipient || '',
				onChange: set( 'recipient' ),
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
			} ),
		] );
	}

	function edit( props ) {
		var a = props.attributes;
		var set = function ( name ) {
			return function ( value ) {
				var change = {};
				change[ name ] = value;
				props.setAttributes( change );
			};
		};
		var fields = fieldToggles( a, set );
		var words = wordControls( a, set );
		var preview = ServerSideRender
			? el( ServerSideRender, { block: 'wpbun/contact-form', attributes: a, skipBlockSupportAttributes: true } )
			: el( 'p', null, __( 'Contact form', D ) );

		return el(
			'div',
			useBlockProps ? useBlockProps() : {},
			el(
				InspectorControls,
				null,
				el( PanelBody, { title: __( 'Fields', D ), initialOpen: true }, fields ),
				el( PanelBody, { title: __( 'Words', D ), initialOpen: false }, words ),
				el( PanelBody, { title: __( 'Hints and recipient', D ), initialOpen: false }, hintControls( a, set ) ),
				el(
					PanelBody,
					{ title: __( 'Topics', D ), initialOpen: false },
					el( TextareaControl, {
						label: __( 'Topics to pick from, one per line', D ),
						help: __( 'Leave empty to use your services. "Something else" is always added last.', D ),
						value: a.topics || '',
						rows: 5,
						onChange: set( 'topics' ),
						__nextHasNoMarginBottom: true,
					} )
				)
			),
			preview
		);
	}

	wp.blocks.registerBlockType( 'wpbun/contact-form', {
		apiVersion: 3,
		edit: edit,
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
