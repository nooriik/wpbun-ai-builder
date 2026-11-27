// ---------------------------------------------------------------------- ui/tw: the app's class strings

/*
 * The class strings of the WPBun app's components (Components/UI/Detail/*, Layouts/SidebarNav.jsx), for the parts
 * of the light wp-admin screens a script draws. The same strings, for the parts PHP prints, are in
 * includes/support/class-wpbun-ai-builder-ui.php: change one, change both. The utilities are in
 * assets/build/admin-tw.css. Scripts find the pieces by data-* attributes or js-* classes, never by these.
 */
var uiTw = ( function () {
	var BUTTON_BASE = 'inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded text-sm font-semibold leading-none transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 aria-disabled:cursor-not-allowed aria-disabled:opacity-50';
	var BUTTON_SHAPE = 'h-10 min-w-[80px] px-4';
	var BUTTON_VARIANT = {
		primary: 'border border-transparent bg-[#0057A5] text-white hover:bg-[#004A8C] active:bg-[#003F78] focus-visible:ring-[#0057A5]',
		secondary: 'border border-[#c9ccd3] bg-white text-[#141B38] hover:border-[#0057A5] hover:text-[#0057A5] active:bg-[#f3f4f6] focus-visible:ring-[#0057A5]',
		danger: 'border border-transparent bg-[#B91C1C] text-white hover:bg-[#991B1B] active:bg-[#7F1D1D] focus-visible:ring-[#B91C1C]',
		'danger-outline': 'border border-[#B91C1C] bg-white text-[#B91C1C] hover:bg-[#FEF2F2] focus-visible:ring-[#B91C1C]',
		ghost: 'border border-transparent bg-transparent text-[#141B38] hover:bg-[#f3f4f6] hover:text-[#0057A5] focus-visible:ring-[#0057A5]',
		link: 'text-[#0057A5] hover:underline focus-visible:ring-[#0057A5]',
	};
	var BADGE_TONE = {
		success: 'bg-[#15803D] text-white',
		warning: 'bg-[#B45309] text-white',
		danger: 'bg-[#B91C1C] text-white',
		info: 'bg-[#0057A5] text-white',
		neutral: 'bg-[#4B5563] text-white',
	};
	var ALERT_TONE = {
		warning: 'bg-[#fffbeb] text-[#92400e]',
		error: 'bg-[#fef2f2] text-[#991b1b]',
		success: 'bg-[#f0fdf4] text-[#166534]',
		info: 'bg-[#eff6ff] text-[#1e40af]',
	};

	/** The same paths as WPBun_AI_Builder_Ui::ICONS (the ones scripts draw). */
	var ICONS = {
		check: 'M20 6 9 17l-5-5',
		alert: 'M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
		x: 'M18 6 6 18M6 6l12 12',
		info: 'M12 16v-4M12 8h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
		'chevron-down': 'm6 9 6 6 6-6',
		puzzle: 'M10 4a2 2 0 1 1 4 0v1h4a1 1 0 0 1 1 1v4h-1a2 2 0 1 0 0 4h1v4a1 1 0 0 1-1 1h-4v-1a2 2 0 1 0-4 0v1H6a1 1 0 0 1-1-1v-4h1a2 2 0 1 0 0-4H5V6a1 1 0 0 1 1-1h4z',
	};

	/*
	 * A card's fold button ([data-wbs-fold] in the card's head): hides the rest of the card, or shows again what it
	 * hid (only that: a part a script hid stays hidden).
	 */
	if ( typeof document !== 'undefined' && ! window.wbsFoldReady ) {
		window.wbsFoldReady = true;
		document.addEventListener( 'click', function ( event ) {
			var button = event.target && event.target.closest ? event.target.closest( '[data-wbs-fold]' ) : null;
			if ( ! button ) {
				return;
			}
			var head = button.closest( '[data-wbs-card-head]' );
			var card = head ? head.parentElement : null;
			if ( ! card ) {
				return;
			}
			var open = button.getAttribute( 'aria-expanded' ) !== 'false';
			button.setAttribute( 'aria-expanded', open ? 'false' : 'true' );
			head.classList.toggle( '!mb-0', open );
			head.classList.toggle( '!border-b-0', open );
			card.classList.toggle( '!pb-0', open );
			Array.prototype.forEach.call( card.children, function ( child ) {
				if ( child === head ) {
					return;
				}
				if ( open && ! child.hidden ) {
					child.hidden = true;
					child.setAttribute( 'data-wbs-folded', '' );
				} else if ( ! open && child.hasAttribute( 'data-wbs-folded' ) ) {
					child.hidden = false;
					child.removeAttribute( 'data-wbs-folded' );
				}
			} );
		} );
	}

	/*
	 * A close button of the welcome banner or the strip above the bar (a <form data-wbs-dismiss> that posts to
	 * admin-post.php with its nonce): the part goes at once and the request is sent behind it. Without a script the
	 * form posts and the page comes back without the part.
	 */
	if ( typeof document !== 'undefined' && ! window.wbsDismissReady ) {
		window.wbsDismissReady = true;
		document.addEventListener( 'submit', function ( event ) {
			var form = event.target && event.target.closest ? event.target.closest( 'form[data-wbs-dismiss]' ) : null;
			if ( ! form || ! window.fetch || ! window.FormData ) {
				return;
			}
			event.preventDefault();
			var body = new FormData( form );
			var part = form.closest( '[data-wbs-dismissable]' );
			if ( part ) {
				part.hidden = true;
			}
			// getAttribute: the form's hidden `action` field hides form.action.
			fetch( form.getAttribute( 'action' ), { method: 'POST', body: body, credentials: 'same-origin', headers: { Accept: 'application/json' } } ).catch( function () {} );
		} );
	}

	return {
		CARD: 'rounded border border-[#dcdfe5] bg-white p-5 sm:p-6 has-[>[data-wbs-card-head]:last-child]:pb-0 sm:has-[>[data-wbs-card-head]:last-child]:pb-0',
		CARD_HEAD: 'flex flex-wrap items-center justify-between gap-3 -mx-5 -mt-5 mb-5 border-b border-[#dcdfe5] px-5 py-4 last:mb-0 last:border-b-0 sm:-mx-6 sm:-mt-6 sm:mb-6 sm:px-6 sm:last:mb-0',
		CARD_TITLE: 'text-lg font-semibold leading-6 text-[#141B38]',
		CARD_SUBTITLE: 'text-sm text-[#6b7280] mt-0.5',
		CARD_FOOT: 'hidden has-[>:not(:empty):not([hidden])]:flex flex-wrap items-center justify-end gap-3 mt-5 -mx-5 -mb-5 px-5 py-3 border-t border-[#dcdfe5] bg-[#f9fafb] sm:-mx-6 sm:-mb-6 sm:px-6',
		CARD_FOLD: 'group inline-flex h-8 w-8 shrink-0 items-center justify-center rounded text-[#141B38] transition-colors duration-150 ease-out hover:bg-[#f3f4f6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2',
		ROWS: 'divide-y divide-[#e5e7eb]',
		ROW: 'grid grid-cols-1 gap-x-8 gap-y-3 py-5 first:pt-0 last:pb-0 sm:grid-cols-[240px_minmax(0,1fr)] sm:items-start',
		ROW_STACK: 'grid grid-cols-1 gap-x-8 gap-y-3 py-5 first:pt-0 last:pb-0 sm:grid-cols-[240px_minmax(0,1fr)] sm:items-start',
		ROW_LABEL: 'text-[15px] font-semibold leading-6 text-[#141B38]',
		ROW_HINT: 'mt-1 text-sm text-[#6b7280]',
		ROW_CONTROL: 'flex min-w-0 flex-wrap items-center gap-2',
		ROW_VALUE: 'text-sm text-[#141B38] break-words',
		MONO: 'font-mono break-all',
		LINK: 'text-[#0057A5] hover:underline focus:outline-none focus-visible:underline',
		STATUS: 'mr-auto inline-flex items-center gap-1.5 text-sm empty:hidden',
		STATUS_TONE: { success: 'text-[#166534]', error: 'text-[#991b1b]', info: 'text-[#6b7280]' },
		FIELD_ERROR: 'mt-1.5 flex w-full items-center gap-1.5 text-sm text-[#991b1b]',
		ALERT: 'flex gap-2 rounded-md p-4 text-sm font-medium items-start',
		INSET: 'rounded-lg border border-[#e5e7eb] bg-[#f9fafb] px-4 py-3 text-sm text-[#141B38]',
		SWITCH_TRACK: 'group relative inline-flex shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 h-5 w-9 bg-gray-200 aria-checked:bg-[#0057A5]',
		SWITCH_KNOB: 'pointer-events-none inline-flex transform items-center justify-center rounded-full bg-white shadow-sm ring-0 transition duration-150 ease-out size-4 translate-x-0 group-aria-checked:translate-x-4',
		ICON: 'h-4 w-4 shrink-0',
		ICON_ALERT: 'h-5 w-5 shrink-0',

		/** TextInput (field), Select (md), Textarea (field), Checkbox, Radio, FieldLabel. */
		INPUT: 'block h-10 w-full min-w-0 rounded border border-[#c9ccd3] bg-white px-3 text-sm text-[#141B38] placeholder:text-[#6b7280] transition-shadow focus:border-[#3D8BD9] focus:outline-none focus:ring focus:ring-[#E7F4FF] disabled:cursor-not-allowed disabled:opacity-40 read-only:bg-[#f9fafb] aria-[invalid=true]:!border-[#B91C1C]',
		SELECT: 'h-10 min-w-0 cursor-pointer rounded border border-[#c9ccd3] bg-white pl-3.5 text-sm text-[#141B38] transition-shadow focus:border-[#3D8BD9] focus:outline-none focus:ring focus:ring-[#E7F4FF] disabled:cursor-not-allowed disabled:opacity-40',
		TEXTAREA: 'block w-full border bg-white px-3 py-2 text-sm text-[#141B38] placeholder:text-[#6b7280] transition-shadow focus:outline-none disabled:cursor-not-allowed disabled:opacity-40 rounded border-[#c9ccd3] focus:border-[#3D8BD9] focus:ring focus:ring-[#E7F4FF]',
		CHECKBOX: 'size-4 shrink-0 cursor-pointer rounded border border-[#d1d5db] accent-[#0057A5] text-[#0057A5] shadow-sm transition-shadow focus:outline-none focus:ring-0 focus:ring-offset-0 focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
		RADIO: 'size-4 shrink-0 cursor-pointer rounded-full border border-[#d1d5db] accent-[#0057A5] text-[#0057A5] shadow-sm transition-shadow focus:outline-none focus:ring-0 focus:ring-offset-0 focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
		LABEL: 'text-sm font-semibold text-[#141B38]',
		CHECK_ROW: 'inline-flex cursor-pointer items-center gap-2 text-sm text-[#141B38]',

		/** Radio's choice row (CHOICE_ROW + idle), picked by data-picked="true": white with the brand border (the owner's call: never a blue fill). */
		CHOICE: 'block rounded border p-4 transition-colors duration-150 ease-out focus-within:ring-2 focus-within:ring-[#0057A5] focus-within:ring-offset-2 border-[#e5e7eb] bg-white hover:border-[#3D8BD9] data-[picked=true]:border-[#0057A5] data-[picked=true]:ring-1 data-[picked=true]:ring-[#0057A5]',

		/** SegmentedControl, the picked option by aria-checked (role radio) or aria-selected (role tab). */
		SEG: 'inline-flex flex-wrap gap-2',
		SEG_OPTION: 'inline-flex h-10 min-w-10 items-center justify-center gap-2 whitespace-nowrap rounded border border-[#c9ccd3] bg-white px-3 text-sm font-semibold text-[#141B38] transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 hover:border-[#0057A5] hover:text-[#0057A5] aria-checked:border-[#0057A5] aria-checked:bg-[#0057A5] aria-checked:text-white aria-selected:border-[#0057A5] aria-selected:bg-[#0057A5] aria-selected:text-white',

		/** Modal on a native <dialog>: the panel (open:flex), its header, title, body and foot. */
		DIALOG: 'm-auto max-h-[95vh] w-[calc(100%-2rem)] flex-col overflow-hidden rounded-md border-0 bg-white p-0 text-[#4b5563] shadow-dialog open:flex backdrop:bg-gray-900/50',
		DIALOG_HEAD: 'mx-6 flex flex-shrink-0 items-center justify-between gap-4 border-b border-[#e5e7eb] py-3 sm:py-4',
		DIALOG_TITLE: 'text-lg font-semibold leading-6 text-[#141B38] focus:outline-none',
		DIALOG_BODY: 'min-h-0 flex-grow overflow-y-auto p-4 sm:p-6 space-y-2 text-sm text-[#4b5563]',
		DIALOG_FOOT: 'flex flex-shrink-0 flex-wrap items-center justify-end gap-3 border-t border-[#e5e7eb] bg-[#f9fafb] px-4 py-3 sm:px-6',

		/** FilterTabs, the picked one by aria-pressed (or aria-selected), and TabStrip. */
		FILTER_TAB: 'group box-border inline-flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded border px-3 text-sm font-semibold leading-5 transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 border-[#c9ccd3] bg-white text-[#141B38] hover:border-[#0057A5] hover:text-[#0057A5] aria-pressed:border-[#0057A5] aria-pressed:bg-[#0057A5] aria-pressed:text-white aria-selected:border-[#0057A5] aria-selected:bg-[#0057A5] aria-selected:text-white aria-[current=page]:border-[#0057A5] aria-[current=page]:bg-[#0057A5] aria-[current=page]:text-white',
		FILTER_COUNT: 'inline-flex h-5 min-w-5 items-center justify-center rounded-sm bg-[#eef0f3] px-1.5 text-xs font-semibold leading-none tabular-nums text-[#141B38] group-aria-pressed:bg-white/20 group-aria-pressed:text-white group-aria-selected:bg-white/20 group-aria-selected:text-white group-aria-[current=page]:bg-white/20 group-aria-[current=page]:text-white',

		/** ActionMenu on a <details>: the trigger, the panel, an item, a danger item. */
		MENU_TRIGGER: 'inline-flex shrink-0 cursor-pointer list-none items-center justify-center rounded h-10 w-10 border border-[#c9ccd3] bg-white text-[#141B38] transition-colors duration-150 ease-out hover:bg-[#f9fafb] hover:text-[#27272a] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 [&::-webkit-details-marker]:hidden',
		MENU_PANEL: 'absolute right-0 top-full z-20 mt-1 min-w-[176px] rounded-lg border border-[#e5e7eb] bg-white py-1 shadow-popover focus:outline-none',
		MENU_ITEM: 'flex w-full items-center gap-2 px-3.5 py-2 text-left text-sm text-[#3f3f46] hover:bg-[#f9fafb] disabled:cursor-not-allowed disabled:text-gray-400 disabled:hover:bg-transparent',
		MENU_ITEM_DANGER: 'flex w-full items-center gap-2 px-3.5 py-2 text-left text-sm text-[#B91C1C] hover:bg-[#FEF2F2]',

		/** DataTable. */
		TABLE_FRAME: 'overflow-x-auto rounded border border-[#dcdfe5] bg-white',
		TABLE_HEAD: 'border-b border-[#e4e4e7] bg-[#f9fafb]',
		TABLE_TH: 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.04em] whitespace-nowrap text-[#5c6170]',
		TABLE_BODY: 'bg-white divide-y divide-[#e4e4e7]',
		TABLE_ROW: 'transition-colors duration-150 hover:bg-[#f9fafb]',
		TABLE_CELL: 'px-4 py-4 align-middle text-sm text-gray-700',
		TABLE_EMPTY: 'px-4 py-4 text-center text-sm text-[#6b7280]',
		TABLE_NAME: 'text-sm font-semibold text-[#141B38]',
		TABLE_SUB: 'text-sm text-gray-500',

		/** EmptyState. */
		EMPTY: 'flex flex-col items-center justify-center py-12 text-center',
		EMPTY_ICON: 'h-12 w-12 stroke-1 text-[#9ca3af]',
		EMPTY_TITLE: 'mb-1 mt-2 text-lg font-semibold leading-6 text-[#141B38]',
		EMPTY_TEXT: 'mb-6 max-w-2xl text-center text-sm text-[#4b5563]',

		/** OptionCard (media): a tile with a picture on top. */
		GRID: 'grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3',
		TILE: 'group relative flex h-full w-full flex-col overflow-hidden rounded border border-[#dcdfe5] bg-white text-left transition-colors duration-150 ease-out hover:border-[#3D8BD9] focus-within:ring-2 focus-within:ring-[#0057A5] focus-within:ring-offset-2',
		TILE_MEDIA: 'relative block aspect-[16/10] w-full shrink-0 overflow-hidden border-b border-[#e5e7eb] bg-[#f9fafb]',
		TILE_BODY: 'flex min-w-0 flex-1 flex-col gap-1 p-4',
		TILE_TITLE: 'text-base font-semibold leading-6 text-[#141B38]',
		TILE_TEXT: 'text-sm leading-5 text-[#6b7280]',

		/** A small name tag (the template's page chips): neutral, or warning while something is missing. */
		chip: function ( tone ) {
			return 'inline-flex h-6 items-center rounded px-2 text-xs font-medium ' + ( tone === 'warning' ? 'bg-[#fffbeb] text-[#92400e]' : 'bg-gray-100 text-[#4b5563]' );
		},

		/** An icon of ICONS as an inline SVG (24-unit lucide paths, stroked), as WPBun_AI_Builder_Ui::icon() prints it. */
		icon: function ( name, cls ) {
			var ns = 'http://www.w3.org/2000/svg';
			var node = document.createElementNS( ns, 'svg' );
			[ [ 'class', cls || 'h-4 w-4 shrink-0' ], [ 'viewBox', '0 0 24 24' ], [ 'fill', 'none' ], [ 'stroke', 'currentColor' ], [ 'stroke-width', '2' ], [ 'stroke-linecap', 'round' ], [ 'stroke-linejoin', 'round' ], [ 'aria-hidden', 'true' ], [ 'focusable', 'false' ] ].forEach( function ( pair ) {
				node.setAttribute( pair[ 0 ], pair[ 1 ] );
			} );
			var path = document.createElementNS( ns, 'path' );
			path.setAttribute( 'd', ICONS[ name ] || '' );
			node.appendChild( path );
			return node;
		},

		/** A button's classes: primary, secondary, danger, danger-outline, ghost or link. */
		button: function ( variant ) {
			var shape = variant === 'link' ? '' : ' ' + BUTTON_SHAPE;
			var base = variant === 'link' ? BUTTON_BASE.replace( 'font-semibold', 'font-normal' ) : BUTTON_BASE;
			return base + shape + ' ' + ( BUTTON_VARIANT[ variant ] || BUTTON_VARIANT.primary );
		},

		/**
		 * The fold button of a card's head (WPBun_AI_Builder_Ui::fold_button()): the listener below folds the card.
		 */
		foldButton: function () {
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'group inline-flex h-8 w-8 shrink-0 items-center justify-center rounded text-[#141B38] transition-colors duration-150 ease-out hover:bg-[#f3f4f6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2';
			button.setAttribute( 'data-wbs-fold', '' );
			var label = document.createElement( 'span' );
			label.className = 'sr-only';
			label.textContent = ( window.wp && window.wp.i18n ) ? window.wp.i18n.__( 'Fold or unfold this card', 'wpbun-ai-builder' ) : 'Fold or unfold this card';
			var turn = document.createElement( 'span' );
			turn.className = 'transition-transform duration-150 ease-out group-aria-[expanded=false]:-rotate-90';
			turn.appendChild( this.icon( 'chevron-down', 'h-5 w-5' ) );
			button.appendChild( label );
			button.appendChild( turn );
			return button;
		},

		/** IconButton: secondary or ghost, 40 px square. */
		iconButton: function ( variant ) {
			return BUTTON_BASE + ' h-10 w-10 ' + ( variant === 'ghost' ? BUTTON_VARIANT.ghost : BUTTON_VARIANT.secondary );
		},

		/** A badge's classes: success, warning, danger, info or neutral (an old name falls back to neutral). */
		badge: function ( tone ) {
			var map = { error: 'danger', plain: 'neutral' };
			return 'inline-flex items-center h-6 px-2 text-xs font-medium leading-none rounded whitespace-nowrap ' + ( BADGE_TONE[ map[ tone ] || tone ] || BADGE_TONE.neutral );
		},

		/** An alert's tone classes: warning, error, success or info. */
		alert: function ( tone ) {
			return ALERT_TONE[ tone ] || ALERT_TONE.info;
		},
	};
} )();
