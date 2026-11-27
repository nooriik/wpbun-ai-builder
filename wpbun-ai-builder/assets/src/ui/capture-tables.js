// ---------------------------------------------------------------------- ui/capture-tables: what the capture reads

/*
 * Round 11, the site clone (docs/wordpress-builder/round-11-clone.md). The capture measures a page with plain DOM
 * and CSSOM calls and builds the snapshot the converter takes. It runs on a window and a document it is handed:
 * the page itself (a tool that injects the script) or a frame the wizard drew the page in, where no script of the
 * page runs. These are its lists: the properties read, their initial values, and the tags left out.
 */
var uiCaptureTables = ( function () {
	var INHERITED = [ 'color', 'font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'letter-spacing', 'text-transform', 'text-align', 'white-space', 'text-shadow', 'list-style-type', 'word-break' ];
	var INITIAL = {
		position: 'static', top: 'auto', right: 'auto', bottom: 'auto', left: 'auto', 'z-index': 'auto', float: 'none',
		'flex-direction': 'row', 'flex-wrap': 'nowrap', 'justify-content': 'normal', 'align-items': 'normal', 'align-content': 'normal',
		'align-self': 'auto', 'justify-self': 'auto', 'justify-items': 'normal', 'flex-grow': '0', 'flex-shrink': '1', 'flex-basis': 'auto', order: '0',
		'row-gap': 'normal', 'column-gap': 'normal', 'grid-template-columns': 'none', 'grid-template-rows': 'none', 'grid-auto-flow': 'row',
		'grid-auto-columns': 'auto', 'grid-auto-rows': 'auto', 'grid-column-start': 'auto', 'grid-column-end': 'auto', 'grid-row-start': 'auto', 'grid-row-end': 'auto',
		width: 'auto', 'min-width': 'auto', 'max-width': 'none', height: 'auto', 'min-height': 'auto', 'max-height': 'none', 'aspect-ratio': 'auto',
		'padding-top': '0px', 'padding-right': '0px', 'padding-bottom': '0px', 'padding-left': '0px',
		'margin-top': '0px', 'margin-right': '0px', 'margin-bottom': '0px', 'margin-left': '0px',
		'overflow-x': 'visible', 'overflow-y': 'visible', 'box-sizing': 'border-box', 'object-fit': 'fill', 'object-position': '50% 50%', 'vertical-align': 'baseline',
		'background-color': 'rgba(0, 0, 0, 0)', 'background-image': 'none', 'background-size': 'auto', 'background-position-x': '0%', 'background-position-y': '0%', 'background-repeat': 'repeat',
		'border-top-left-radius': '0px', 'border-top-right-radius': '0px', 'border-bottom-right-radius': '0px', 'border-bottom-left-radius': '0px',
		'box-shadow': 'none', opacity: '1', transform: 'none', translate: 'none', rotate: 'none', scale: 'none', filter: 'none', 'backdrop-filter': 'none',
		'text-decoration-line': 'none', 'text-overflow': 'clip', '-webkit-line-clamp': 'none', '-webkit-box-orient': 'horizontal',
	};
	var COMPUTED = {};
	[ 'width', 'min-width', 'max-width', 'height', 'min-height', 'max-height', 'top', 'right', 'bottom', 'left', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
		'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'flex-basis', 'grid-template-columns', 'grid-template-rows', 'grid-auto-columns', 'grid-auto-rows',
		'transform', 'translate', 'line-height', 'background-size', 'background-position-x', 'background-position-y' ].forEach( function ( p ) {
		COMPUTED[ p ] = 1;
	} );

	return {
		INHERITED: INHERITED,
		INITIAL: INITIAL,
		COMPUTED: COMPUTED,
		FLEX: [ 'flex-direction', 'flex-wrap' ],
		GRID: [ 'grid-template-columns', 'grid-template-rows', 'grid-auto-flow', 'grid-auto-columns', 'grid-auto-rows', 'justify-items' ],
		BOTH: [ 'justify-content', 'align-items', 'align-content', 'row-gap', 'column-gap' ],
		ITEM: [ 'align-self', 'justify-self', 'flex-grow', 'flex-shrink', 'flex-basis', 'order', 'grid-column-start', 'grid-column-end', 'grid-row-start', 'grid-row-end' ],
		PLACED: [ 'top', 'right', 'bottom', 'left', 'z-index' ],
		SIDES: [ 'top', 'right', 'bottom', 'left' ],
		PROPS: [ 'display' ].concat( Object.keys( INITIAL ), INHERITED ),
		PSEUDO: [ 'display', 'position', 'top', 'right', 'bottom', 'left', 'z-index', 'background-color', 'background-image', 'background-size', 'background-repeat', 'opacity', 'transform',
			'border-top-left-radius', 'border-top-right-radius', 'border-bottom-right-radius', 'border-bottom-left-radius', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
			'color', 'font-size', 'font-weight', 'box-shadow', 'pointer-events', 'flex-grow' ],
		SKIP: { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, TEMPLATE: 1, LINK: 1, META: 1, HEAD: 1, TITLE: 1, BASE: 1, OBJECT: 1, EMBED: 1, CANVAS: 1, DIALOG: 1, AUDIO: 1, MAP: 1, AREA: 1, SLOT: 1, DATALIST: 1 },
		INLINE: { A: 1, SPAN: 1, STRONG: 1, B: 1, EM: 1, I: 1, U: 1, SMALL: 1, BR: 1, SUP: 1, SUB: 1, MARK: 1, ABBR: 1, TIME: 1, CODE: 1, S: 1, FONT: 1, WBR: 1, LABEL: 1, CITE: 1, Q: 1, BDI: 1, DEL: 1, INS: 1 },
		WIDGET: /cookie|consent|gdpr|chat-widget|chatbot|intercom|crisp|tawk|drift|hubspot-messages|livechat|zendesk|grecaptcha|recaptcha|onetrust|popup|modal-backdrop|toast/i,
		WRAPPED: [ 'HEADER', 'FOOTER', 'NAV', 'SECTION', 'ARTICLE', 'FORM', 'UL', 'OL' ],
		str: function ( v ) {
			return typeof v === 'string' ? v : '';
		},
		text: function ( s ) {
			return ( typeof s === 'string' ? s : '' ).replace( /\s+/g, ' ' );
		},
	};
} )();
