/*
 * WPBun AI Builder > Settings: draws the cards from window.wpbunAiBuilderSettings.view and saves each card on its
 * own through the routes of WPBun_AI_Builder_Settings_Rest (REST nonce in X-WP-Nonce). Plain JavaScript on
 * wp.i18n; no build step. What each setting does: docs/wordpress-builder/round-5-settings.md.
 *
 * Stable hooks for tests: every control has data-wbs="<name>", every card is section#wbs-<id> with data-card.
 */
( function () {
	'use strict';

	var config = window.wpbunAiBuilderSettings;
	var cards = document.querySelector( '[data-wbs-cards]' );
	if ( ! config || ! cards || ! window.wp || ! window.wp.i18n ) {
		return;
	}
	var D = 'wpbun-ai-builder';
	var __ = window.wp.i18n.__;
	var _n = window.wp.i18n._n;
	var sprintf = window.wp.i18n.sprintf;
	var view = config.view;

	// ------------------------------------------------------------------ small helpers

	/** An element: h( 'p', { class: 'x', text: 'Hi' }, [ children ] ). on* attributes are listeners; `value` is set on the node. */
	var h = uiDom.builder( [ 'value' ] );

	var ICONS = {
		check: 'M20 6 9 17l-5-5',
		alert: 'M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
		x: 'M18 6 6 18M6 6l12 12',
		info: 'M12 16v-4M12 8h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
		copy: 'M8 8h12v12H8zM16 8V4H4v12h4',
		download: 'M12 3v12M7 10l5 5 5-5M5 21h14',
		upload: 'M12 21V9M7 14l5-5 5 5M5 3h14',
		plug: 'M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0V8ZM12 18v4',
		external: 'M14 4h6v6M20 4 10 14M18 14v6H4V6h6',
		chevron: 'm6 9 6 6 6-6',
	};

	function icon( name, size ) {
		var svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		svg.setAttribute( 'class', size === 'alert' ? uiTw.ICON_ALERT : uiTw.ICON );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'stroke', 'currentColor' );
		svg.setAttribute( 'stroke-width', '2' );
		svg.setAttribute( 'stroke-linecap', 'round' );
		svg.setAttribute( 'stroke-linejoin', 'round' );
		svg.setAttribute( 'aria-hidden', 'true' );
		var path = document.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
		path.setAttribute( 'd', ICONS[ name ] );
		svg.appendChild( path );
		return svg;
	}

	function button( label, variant, attrs, iconName ) {
		var more = attrs && attrs.class ? ' ' + attrs.class : '';
		var all = Object.assign( { type: 'button' }, attrs || {}, { class: uiTw.button( variant ) + more } );
		return h( all.href ? 'a' : 'button', all, [ iconName ? icon( iconName ) : null, label ] );
	}

	function badge( label, tone ) {
		return h( 'span', { class: uiTw.badge( tone ), text: label } );
	}

	function alertBox( tone, message, name ) {
		var glyph = tone === 'success' ? 'check' : tone === 'info' ? 'info' : 'alert';
		return h( 'div', { class: uiTw.ALERT + ' ' + uiTw.alert( tone ), role: tone === 'error' ? 'alert' : 'status', 'data-tone': tone, 'data-wbs': name || 'alert' }, [ icon( glyph, 'alert' ), h( 'p', { class: 'min-w-0 flex-1', text: message } ) ] );
	}

	/** A row: the label and one line on the left, the control on the right. */
	function row( opts ) {
		var labelId = opts.id ? opts.id + '-label' : null;
		var label = h( opts.for ? 'label' : 'h3', { class: uiTw.ROW_LABEL + ' flex flex-wrap items-center gap-2', id: labelId, for: opts.for || null }, [ opts.label ].concat( opts.after || [] ) );
		var text = h( 'div', { class: 'min-w-0' }, [
			label,
			opts.hint ? h( 'p', { class: uiTw.ROW_HINT, id: opts.id ? opts.id + '-hint' : null, text: opts.hint } ) : null,
		] );
		var stack = opts.kind === 'stack';
		return h( 'div', { class: stack ? uiTw.ROW_STACK : uiTw.ROW, 'data-row': opts.name || null }, [
			text,
			opts.control ? h( 'div', { class: stack ? 'min-w-0' : uiTw.ROW_CONTROL }, [].concat( opts.control ) ) : null,
		] );
	}

	function card( id, title, sub, aside, body, foot ) {
		return h( 'section', { class: uiTw.CARD, id: 'wbs-' + id, 'data-card': id, 'aria-labelledby': 'wbs-' + id + '-title' }, [
			h( 'div', { class: uiTw.CARD_HEAD, 'data-wbs-card-head': '' }, [
				h( 'div', { class: 'min-w-0 flex-1 basis-[12rem]' }, [
					h( 'h2', { class: uiTw.CARD_TITLE, id: 'wbs-' + id + '-title', text: title } ),
					sub ? h( 'p', { class: uiTw.CARD_SUBTITLE, text: sub } ) : null,
				] ),
				h( 'div', { class: 'ml-auto flex shrink-0 flex-wrap items-center gap-2' }, [ aside || null, uiTw.foldButton() ] ),
			] ),
			h( 'div', { class: uiTw.ROWS }, body ),
			foot ? h( 'div', { class: uiTw.CARD_FOOT, 'data-card-foot': '' }, foot ) : null,
		] );
	}

	/** The line on the left of a card's foot that says how the last save went. */
	function status( flash ) {
		var node = h( 'span', { class: uiTw.STATUS, role: 'status', 'aria-live': 'polite', 'data-wbs': 'status' } );
		if ( flash && flash.status ) {
			node.className = uiTw.STATUS + ' ' + ( uiTw.STATUS_TONE[ flash.status.tone ] || uiTw.STATUS_TONE.info );
			node.appendChild( icon( flash.status.tone === 'success' ? 'check' : 'alert' ) );
			node.appendChild( document.createTextNode( flash.status.message ) );
		}
		return node;
	}

	function toggle( name, on, labelledBy, describedBy ) {
		return h( 'button', {
			type: 'button',
			class: uiTw.SWITCH_TRACK,
			role: 'switch',
			'aria-checked': on ? 'true' : 'false',
			'aria-labelledby': labelledBy,
			'aria-describedby': describedBy,
			'data-wbs': name,
			onclick: function ( event ) {
				uiControls.flip( event.currentTarget );
				clearStatus( event.currentTarget );
			},
		}, [ h( 'span', { class: uiTw.SWITCH_KNOB, 'aria-hidden': 'true' } ) ] );
	}

	function isOn( scope, name ) {
		var node = scope.querySelector( '[data-wbs="' + name + '"]' );
		return !! node && node.getAttribute( 'aria-checked' ) === 'true';
	}

	function clearStatus( from ) {
		var section = from.closest( '[data-card]' );
		var line = section ? section.querySelector( '[data-card-foot] [data-wbs="status"]' ) : null;
		if ( line ) {
			line.className = uiTw.STATUS;
			line.textContent = '';
		}
	}

	/** A field was typed in again: its mark and the card's last line go. */
	function clearOn( event ) {
		var field = event.currentTarget;
		if ( field.getAttribute( 'aria-invalid' ) === 'true' ) {
			field.removeAttribute( 'aria-invalid' );
			var note = field.parentNode.querySelector( '.js-field-error' );
			if ( note ) {
				note.remove();
			}
		}
		clearStatus( field );
	}

	/** Mark fields as wrong ( { site_id: 'message' } ), or clear every mark of a card. */
	function markFields( section, fields ) {
		section.querySelectorAll( '[aria-invalid="true"]' ).forEach( function ( node ) {
			node.removeAttribute( 'aria-invalid' );
		} );
		section.querySelectorAll( '.js-field-error' ).forEach( function ( node ) {
			node.remove();
		} );
		var first = null;
		Object.keys( fields || {} ).forEach( function ( name ) {
			var field = section.querySelector( '[data-field="' + name + '"]' );
			if ( ! field ) {
				return;
			}
			var id = 'wbs-error-' + name;
			field.setAttribute( 'aria-invalid', 'true' );
			field.setAttribute( 'aria-describedby', id );
			field.parentNode.appendChild( h( 'p', { class: 'js-field-error ' + uiTw.FIELD_ERROR, id: id }, [ icon( 'alert' ), fields[ name ] ] ) );
			first = first || field;
		} );
		if ( first ) {
			first.focus();
		}
	}

