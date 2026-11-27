<?php
/**
 * The class strings of the plugin's light wp-admin screens, copied from the WPBun app's components
 * (resources/js/Components/UI/Detail/* and Components/Layouts/SidebarNav.jsx), with small helpers that print the
 * pieces the screens repeat. assets/build/admin-tw.css (Tailwind, assets/src/admin-tw/) holds the utilities;
 * assets/src/ui/tw.js holds the same strings for the parts a script draws. Change a string in both places.
 *
 * Behaviour never hangs on these classes: scripts find the pieces by data-* attributes or js-* classes.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The app's class strings and the helpers that print them.
 */
final class WPBun_AI_Builder_Ui {

	/** The card (a small radius, a 1 px line); its head (bold title, fold chevron) and foot span it with a line. */
	const CARD          = 'rounded border border-[#dcdfe5] bg-white p-5 sm:p-6 has-[>[data-wbs-card-head]:last-child]:pb-0 sm:has-[>[data-wbs-card-head]:last-child]:pb-0';
	const CARD_HEAD     = 'flex flex-wrap items-center justify-between gap-3 -mx-5 -mt-5 mb-5 border-b border-[#dcdfe5] px-5 py-4 last:mb-0 last:border-b-0 sm:-mx-6 sm:-mt-6 sm:mb-6 sm:px-6 sm:last:mb-0';
	const CARD_TITLE    = 'text-lg font-semibold leading-6 text-[#141B38]';
	const CARD_SUBTITLE = 'text-sm text-[#6b7280] mt-0.5';
	const CARD_FOOT     = 'hidden has-[>:not(:empty):not([hidden])]:flex flex-wrap items-center justify-end gap-3 mt-5 -mx-5 -mb-5 px-5 py-3 border-t border-[#dcdfe5] bg-[#f9fafb] sm:-mx-6 sm:-mb-6 sm:px-6';
	const CARD_FOLD     = 'group inline-flex h-8 w-8 shrink-0 items-center justify-center rounded text-[#141B38] transition-colors duration-150 ease-out hover:bg-[#f3f4f6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2';

	/** Kept for older callers: the page's title and the line under it (the shell has no line under the title). */
	const PAGE_TITLE    = 'text-lg font-normal leading-6 text-[#141B38]';
	const PAGE_SUBTITLE = 'text-sm text-[#6b7280]';

	/** A section's title above a DataTable (the app's Collaborators page), and the line under it. */
	const SECTION_TITLE = 'mb-1 text-lg font-semibold text-[#141B38]';
	const SECTION_HINT  = 'mb-3 text-sm text-[#6b7280]';

	/** InfoCard's facts: a label on the left, its value on the right. */
	const FACTS      = 'space-y-3';
	const FACT       = 'flex items-start justify-between gap-3';
	const FACT_LABEL = 'shrink-0 text-sm font-semibold text-[#141B38]';
	const FACT_VALUE = 'min-w-0 break-words text-right text-sm text-[#6b7280]';

	/**
	 * The one-page form: the step list (the current step by aria-current, a step done by data-done), a field, a pill
	 * (a radio whose picked state is white with the brand border, as every picked choice), the pill-like Other…
	 * button, and an option of a listbox (the one the arrow keys are on by data-active).
	 */
	const STEP_TAB     = 'group flex shrink-0 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-[#4b5563] transition-colors duration-150 ease-out hover:text-[#141B38] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 aria-[current=step]:bg-gray-100 aria-[current=step]:font-medium aria-[current=step]:text-[#141B38] disabled:cursor-not-allowed disabled:opacity-50';
	const STEP_TAB_NUM = 'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-medium text-[#4b5563] group-data-[done=true]:bg-[#15803D] group-data-[done=true]:text-white group-aria-[current=step]:bg-[#0057A5] group-aria-[current=step]:text-white';
	const FIELD        = 'space-y-1.5';
	const PILL_TEXT    = 'inline-flex h-9 cursor-pointer items-center rounded-full border border-[#e4e4e7] bg-white px-3.5 text-sm text-[#3f3f46] transition-colors duration-150 ease-out hover:border-[#3D8BD9] peer-checked:border-[#0057A5] peer-checked:text-[#141B38] peer-checked:ring-1 peer-checked:ring-[#0057A5] peer-focus-visible:ring-2 peer-focus-visible:ring-[#0057A5] peer-focus-visible:ring-offset-2';
	const PILL_BUTTON  = 'inline-flex h-9 items-center rounded-full border border-dashed border-[#d4d4d8] bg-white px-3.5 text-sm text-[#3f3f46] transition-colors duration-150 ease-out hover:border-[#3D8BD9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 aria-expanded:border-solid aria-expanded:border-[#0057A5]';
	const OPTION       = 'cursor-pointer px-3 py-2 text-sm text-[#141B38] hover:bg-[#f9fafb] data-[active=true]:bg-[#f3f4f6]';

	/** A setting row: the bold label and its line on the left (240 px), the control on the right; stacked on a phone. */
	const ROWS        = 'divide-y divide-[#e5e7eb]';
	const ROW         = 'grid grid-cols-1 gap-x-8 gap-y-3 py-5 first:pt-0 last:pb-0 sm:grid-cols-[240px_minmax(0,1fr)] sm:items-start';
	const ROW_STACK   = 'grid grid-cols-1 gap-x-8 gap-y-3 py-5 first:pt-0 last:pb-0 sm:grid-cols-[240px_minmax(0,1fr)] sm:items-start';
	const ROW_LABEL   = 'text-[15px] font-semibold leading-6 text-[#141B38]';
	const ROW_HINT    = 'mt-1 text-sm text-[#6b7280]';
	const ROW_CONTROL = 'flex min-w-0 flex-wrap items-center gap-2';
	const ROW_VALUE   = 'text-sm text-[#141B38] break-words';
	const MONO        = 'font-mono break-all';
	const LINK        = 'text-[#0057A5] hover:underline focus:outline-none focus-visible:underline';
	const STATUS      = 'mr-auto inline-flex items-center gap-1.5 text-sm empty:hidden';
	const INSET       = 'rounded-lg border border-[#e5e7eb] bg-[#f9fafb] px-4 py-3 text-sm text-[#141B38]';
	const ICON        = 'h-4 w-4 shrink-0';
	const ICON_ALERT  = 'h-5 w-5 shrink-0';
	const CODE        = 'block min-w-0 flex-1 whitespace-pre-wrap break-all rounded-md border border-[#e5e7eb] bg-[#f9fafb] px-3 py-2 font-mono text-sm text-[#141B38]';
	const STEP_NUM    = 'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-medium text-[#4b5563]';

	/** Disclosure on a <details class="group">: the summary (a link with a chevron that turns), the panel under it. */
	const DISCLOSURE       = 'inline-flex cursor-pointer list-none items-center gap-1 rounded-md text-sm text-[#0057A5] hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 [&::-webkit-details-marker]:hidden';
	const DISCLOSURE_PANEL = 'mt-3 space-y-3 rounded-lg border border-[#e5e7eb] bg-white px-4 py-3 text-sm text-[#4b5563]';

	/** Button: base, shape and variants. */
	const BUTTON_BASE    = 'inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded text-sm font-semibold leading-none transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 aria-disabled:cursor-not-allowed aria-disabled:opacity-50';
	const BUTTON_SHAPE   = 'h-10 min-w-[80px] px-4';
	const BUTTON_VARIANT = array(
		'primary'        => 'border border-transparent bg-[#0057A5] text-white hover:bg-[#004A8C] active:bg-[#003F78] focus-visible:ring-[#0057A5]',
		'secondary'      => 'border border-[#c9ccd3] bg-white text-[#141B38] hover:border-[#0057A5] hover:text-[#0057A5] active:bg-[#f3f4f6] focus-visible:ring-[#0057A5]',
		'danger'         => 'border border-transparent bg-[#B91C1C] text-white hover:bg-[#991B1B] active:bg-[#7F1D1D] focus-visible:ring-[#B91C1C]',
		'danger-outline' => 'border border-[#B91C1C] bg-white text-[#B91C1C] hover:bg-[#FEF2F2] focus-visible:ring-[#B91C1C]',
		'ghost'          => 'border border-transparent bg-transparent text-[#141B38] hover:bg-[#f3f4f6] hover:text-[#0057A5] focus-visible:ring-[#0057A5]',
		'link'           => 'text-[#0057A5] hover:underline focus-visible:ring-[#0057A5]',
	);

	/** StatusBadge: h-6 px-2 text-xs, solid tone with white text. */
	const BADGE      = 'inline-flex items-center h-6 px-2 text-xs font-medium leading-none rounded whitespace-nowrap';
	const BADGE_TONE = array(
		'success' => 'bg-[#15803D] text-white',
		'warning' => 'bg-[#B45309] text-white',
		'danger'  => 'bg-[#B91C1C] text-white',
		'info'    => 'bg-[#0057A5] text-white',
		'neutral' => 'bg-[#4B5563] text-white',
	);

	/** Alert (block): frame and tones. */
	const ALERT      = 'flex gap-2 rounded-md p-4 text-sm font-medium items-start';
	const ALERT_TONE = array(
		'warning' => 'bg-[#fffbeb] text-[#92400e]',
		'error'   => 'bg-[#fef2f2] text-[#991b1b]',
		'success' => 'bg-[#f0fdf4] text-[#166534]',
		'info'    => 'bg-[#eff6ff] text-[#1e40af]',
	);

	/** Toggle (size sm). */
	const SWITCH_TRACK = 'relative inline-flex shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 h-5 w-9 bg-gray-200 aria-checked:bg-[#0057A5]';
	const SWITCH_KNOB  = 'pointer-events-none inline-flex transform items-center justify-center rounded-full bg-white shadow-sm ring-0 transition duration-150 ease-out size-4 translate-x-0 group-aria-checked:translate-x-4';

	/** TextInput (field), Select (md), Textarea (field), Checkbox, Radio, FieldLabel (form). */
	const INPUT     = 'block h-10 w-full min-w-0 rounded border border-[#c9ccd3] bg-white px-3 text-sm text-[#141B38] placeholder:text-[#6b7280] transition-shadow focus:border-[#3D8BD9] focus:outline-none focus:ring focus:ring-[#E7F4FF] disabled:cursor-not-allowed disabled:opacity-40 read-only:bg-[#f9fafb] aria-[invalid=true]:!border-[#B91C1C]';
	const SELECT    = 'h-10 min-w-0 cursor-pointer rounded border border-[#c9ccd3] bg-white pl-3.5 text-sm text-[#141B38] transition-shadow focus:border-[#3D8BD9] focus:outline-none focus:ring focus:ring-[#E7F4FF] disabled:cursor-not-allowed disabled:opacity-40';
	const TEXTAREA  = 'block w-full border bg-white px-3 py-2 text-sm text-[#141B38] placeholder:text-[#6b7280] transition-shadow focus:outline-none disabled:cursor-not-allowed disabled:opacity-40 rounded border-[#c9ccd3] focus:border-[#3D8BD9] focus:ring focus:ring-[#E7F4FF]';
	const CHECKBOX  = 'size-4 shrink-0 cursor-pointer rounded border border-[#d1d5db] accent-[#0057A5] text-[#0057A5] shadow-sm transition-shadow focus:outline-none focus:ring-0 focus:ring-offset-0 focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
	const RADIO     = 'size-4 shrink-0 cursor-pointer rounded-full border border-[#d1d5db] accent-[#0057A5] text-[#0057A5] shadow-sm transition-shadow focus:outline-none focus:ring-0 focus:ring-offset-0 focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
	const LABEL     = 'text-sm font-semibold text-[#141B38]';
	const CHECK_ROW = 'inline-flex cursor-pointer items-center gap-2 text-sm text-[#141B38]';
	const FIELD_ERROR = 'mt-1.5 flex w-full items-center gap-1.5 text-sm text-[#991b1b]';

	/** Radio's choice row, picked by data-picked="true"; SegmentedControl, picked by aria-checked or aria-selected. */
	const CHOICE     = 'block rounded border p-4 transition-colors duration-150 ease-out focus-within:ring-2 focus-within:ring-[#0057A5] focus-within:ring-offset-2 border-[#e5e7eb] bg-white hover:border-[#3D8BD9] data-[picked=true]:border-[#0057A5] data-[picked=true]:ring-1 data-[picked=true]:ring-[#0057A5]';
	/** Segmented choices: small square buttons side by side, the picked one filled brand blue with white text. */
	const SEG        = 'inline-flex flex-wrap gap-2';
	const SEG_OPTION = 'inline-flex h-10 min-w-10 items-center justify-center gap-2 whitespace-nowrap rounded border border-[#c9ccd3] bg-white px-3 text-sm font-semibold text-[#141B38] transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 hover:border-[#0057A5] hover:text-[#0057A5] aria-checked:border-[#0057A5] aria-checked:bg-[#0057A5] aria-checked:text-white aria-selected:border-[#0057A5] aria-selected:bg-[#0057A5] aria-selected:text-white';

	/** Modal on a native <dialog>. */
	const DIALOG       = 'm-auto max-h-[95vh] w-[calc(100%-2rem)] flex-col overflow-hidden rounded-md border-0 bg-white p-0 text-[#4b5563] shadow-dialog open:flex backdrop:bg-gray-900/50';
	const DIALOG_HEAD  = 'mx-6 flex flex-shrink-0 items-center justify-between gap-4 border-b border-[#e5e7eb] py-3 sm:py-4';
	const DIALOG_TITLE = 'text-lg font-semibold leading-6 text-[#141B38] focus:outline-none';
	const DIALOG_BODY  = 'min-h-0 flex-grow overflow-y-auto p-4 sm:p-6 space-y-2 text-sm text-[#4b5563]';
	const DIALOG_FOOT  = 'flex flex-shrink-0 flex-wrap items-center justify-end gap-3 border-t border-[#e5e7eb] bg-[#f9fafb] px-4 py-3 sm:px-6';

	/** DataTable and Pagination. */
	const TABLE_FRAME  = 'overflow-x-auto rounded border border-[#dcdfe5] bg-white';
	const TABLE_HEAD   = 'border-b border-[#e4e4e7] bg-[#f9fafb]';
	const TABLE_TH     = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.04em] whitespace-nowrap text-[#5c6170]';
	const TABLE_BODY   = 'bg-white divide-y divide-[#e4e4e7]';
	const TABLE_ROW    = 'transition-colors duration-150 hover:bg-[#f9fafb]';
	const TABLE_CELL   = 'px-4 py-4 align-middle text-sm text-gray-700';
	const TABLE_EMPTY  = 'px-4 py-4 text-center text-sm text-[#6b7280]';
	const TABLE_NAME   = 'text-sm font-semibold text-[#141B38]';
	const TABLE_SUB    = 'text-sm text-gray-500';
	const PAGE_LINK    = 'inline-flex h-8 min-w-8 items-center justify-center rounded border px-2 text-xs font-semibold transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2';
	const PAGE_IDLE    = 'border-[#e5e7eb] bg-white text-[#141B38] hover:bg-[#f9fafb]';
	const PAGE_ACTIVE  = 'border-[#0057A5] bg-[#0057A5] text-white';
	const PAGE_OFF     = 'cursor-not-allowed border-[#e5e7eb] bg-white text-[#9ca3af]';
	const PAGE_SUMMARY = 'text-xs text-[#6b7280] tabular-nums';

	/** ActionMenu on a <details>: the trigger (IconButton secondary), the panel, an item, a danger item. */
	const MENU_TRIGGER     = 'inline-flex shrink-0 cursor-pointer list-none items-center justify-center rounded h-10 w-10 border border-[#c9ccd3] bg-white text-[#141B38] transition-colors duration-150 ease-out hover:bg-[#f9fafb] hover:text-[#27272a] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2 [&::-webkit-details-marker]:hidden';
	const MENU_PANEL       = 'absolute right-0 top-full z-20 mt-1 min-w-[176px] rounded-lg border border-[#e5e7eb] bg-white py-1 shadow-popover focus:outline-none';
	const MENU_ITEM        = 'flex w-full items-center gap-2 px-3.5 py-2 text-left text-sm text-[#3f3f46] hover:bg-[#f9fafb] disabled:cursor-not-allowed disabled:text-gray-400 disabled:hover:bg-transparent';
	const MENU_ITEM_DANGER = 'flex w-full items-center gap-2 px-3.5 py-2 text-left text-sm text-[#B91C1C] hover:bg-[#FEF2F2]';

	/** FilterTabs and TabStrip. */
	/** Filter tabs: square buttons with their count; the picked one filled brand blue with white text. */
	const FILTER_TAB        = 'group box-border inline-flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded border px-3 text-sm font-semibold leading-5 transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2';
	const FILTER_TAB_ACTIVE = 'border-[#0057A5] bg-[#0057A5] text-white';
	const FILTER_TAB_IDLE   = 'border-[#c9ccd3] bg-white text-[#141B38] hover:border-[#0057A5] hover:text-[#0057A5]';
	const FILTER_TAB_STATE  = 'border-[#c9ccd3] bg-white text-[#141B38] hover:border-[#0057A5] hover:text-[#0057A5] aria-pressed:border-[#0057A5] aria-pressed:bg-[#0057A5] aria-pressed:text-white aria-selected:border-[#0057A5] aria-selected:bg-[#0057A5] aria-selected:text-white aria-[current=page]:border-[#0057A5] aria-[current=page]:bg-[#0057A5] aria-[current=page]:text-white';
	const FILTER_COUNT      = 'inline-flex h-5 min-w-5 items-center justify-center rounded-sm bg-[#eef0f3] px-1.5 text-xs font-semibold leading-none tabular-nums text-[#141B38] group-aria-pressed:bg-white/20 group-aria-pressed:text-white group-aria-selected:bg-white/20 group-aria-selected:text-white group-aria-[current=page]:bg-white/20 group-aria-[current=page]:text-white';
	const TAB_STRIP         = 'rounded border border-[#dcdfe5] bg-white mb-4 flex overflow-x-auto p-0 [scrollbar-width:none]';
	const TAB               = 'mx-2 xl:mx-4 px-2 xl:px-3 py-3 whitespace-nowrap text-xs xl:text-sm transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0057A5]';
	const TAB_ACTIVE        = 'text-[#0057A5] border-b-2 border-[#0057A5] font-semibold';
	const TAB_IDLE          = 'text-[#6b7280] hover:text-[#141B38]';

	/** EmptyState, MetricCard, OptionCard (media). */
	const EMPTY        = 'flex flex-col items-center justify-center py-12 text-center';
	const EMPTY_ICON   = 'h-12 w-12 stroke-1 text-[#9ca3af]';
	const EMPTY_TITLE  = 'mb-1 mt-2 text-lg font-semibold leading-6 text-[#141B38]';
	const EMPTY_TEXT   = 'mb-6 max-w-2xl text-center text-sm text-[#4b5563]';
	const METRICS      = 'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 sm:gap-3 lg:gap-4 mb-2 lg:mb-[15px]';
	const METRIC       = 'rounded border border-[#dcdfe5] bg-white p-2 sm:p-2.5 lg:p-3 min-w-0';
	const METRIC_TITLE = 'flex items-start gap-1.5 lg:gap-2 mb-1.5 lg:mb-2 text-[11px] sm:text-xs lg:text-sm leading-tight text-[#6b7280]';
	const METRIC_DOT   = 'h-2.5 w-2.5 lg:h-3 lg:w-3 rounded-sm mt-px shrink-0';
	const METRIC_VALUE = 'text-xs sm:text-sm lg:text-base font-semibold leading-tight tabular-nums break-words text-[#141B38]';
	const METRIC_SUB   = 'text-[10px] sm:text-[11px] lg:text-[12px] leading-4 mt-0.5 lg:mt-1 text-[#6b7280] break-words';
	const GRID         = 'grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3';
	const TILE         = 'group relative flex h-full w-full flex-col overflow-hidden rounded border border-[#dcdfe5] bg-white text-left transition-colors duration-150 ease-out hover:border-[#3D8BD9] focus-within:ring-2 focus-within:ring-[#0057A5] focus-within:ring-offset-2';
	const TILE_MEDIA   = 'relative block aspect-[16/10] w-full shrink-0 overflow-hidden border-b border-[#e5e7eb] bg-[#f9fafb]';
	const TILE_BODY    = 'flex min-w-0 flex-1 flex-col gap-1 p-4';
	const TILE_TITLE   = 'text-base font-semibold leading-6 text-[#141B38]';
	const TILE_TEXT    = 'text-sm leading-5 text-[#6b7280]';

	/** The icons the screens print (24-unit lucide paths, stroked). */
	const ICONS = array(
		'check'    => 'M20 6 9 17l-5-5',
		'alert'    => 'M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
		'x'        => 'M18 6 6 18M6 6l12 12',
		'info'     => 'M12 16v-4M12 8h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
		'plus'     => 'M12 5v14M5 12h14',
		'search'   => 'm21 21-4.3-4.3M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14Z',
		'download' => 'M12 3v12M7 10l5 5 5-5M5 21h14',
		'external' => 'M14 4h6v6M20 4 10 14M18 14v6H4V6h6',
		'inbox'    => 'M22 12h-6l-2 3h-4l-2-3H2M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z',
		'layers'   => 'm12 2 10 5-10 5L2 7l10-5ZM2 17l10 5 10-5M2 12l10 5 10-5',
		'chevron-left'  => 'm15 18-6-6 6-6',
		'chevron-right' => 'm9 18 6-6-6-6',
		'puzzle'   => 'M10 4a2 2 0 1 1 4 0v1h4a1 1 0 0 1 1 1v4h-1a2 2 0 1 0 0 4h1v4a1 1 0 0 1-1 1h-4v-1a2 2 0 1 0-4 0v1H6a1 1 0 0 1-1-1v-4h1a2 2 0 1 0 0-4H5V6a1 1 0 0 1 1-1h4z',
		'arrow-left' => 'M19 12H5M12 19l-7-7 7-7',
		'chevron-down' => 'm6 9 6 6 6-6',
		'help'     => 'M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
		'key'      => 'M15.5 7.5 19 4M21 2l-2 2 3 3-3.5 3.5-3-3M11.4 12.6a5.5 5.5 0 1 1-7.8 7.8 5.5 5.5 0 0 1 7.8-7.8Z',
		'history'  => 'M3 12a9 9 0 1 0 9-9 9.8 9.8 0 0 0-6.7 2.7L3 8M3 3v5h5M12 7v5l4 2',
		'more'     => 'M12 13a1 1 0 1 0 0-2 1 1 0 0 0 0 2ZM12 6a1 1 0 1 0 0-2 1 1 0 0 0 0 2ZM12 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
	);

	/**
	 * A button's classes.
	 *
	 * @param string $variant primary, secondary, danger, danger-outline or link.
	 */
	public static function button_class( string $variant = 'primary' ): string {
		$shape = 'link' === $variant ? '' : ' ' . self::BUTTON_SHAPE;
		// A link drawn as a button reads as the links beside it: the same weight.
		$base = 'link' === $variant ? str_replace( 'font-semibold', 'font-normal', self::BUTTON_BASE ) : self::BUTTON_BASE;

		return $base . $shape . ' ' . ( self::BUTTON_VARIANT[ $variant ] ?? self::BUTTON_VARIANT['primary'] );
	}

	/**
	 * A button, or a link drawn as one when $attrs has an href.
	 *
	 * @param string               $label   Its text.
	 * @param string               $variant See button_class().
	 * @param array<string,string> $attrs   More attributes (data-*, js-* classes in `class`, href, type).
	 */
	public static function button( string $label, string $variant = 'primary', array $attrs = array() ): string {
		$tag            = isset( $attrs['href'] ) ? 'a' : 'button';
		$attrs['class'] = trim( self::button_class( $variant ) . ' ' . ( $attrs['class'] ?? '' ) );
		if ( 'button' === $tag && ! isset( $attrs['type'] ) ) {
			$attrs['type'] = 'button';
		}

		return '<' . $tag . self::attrs( $attrs ) . '>' . esc_html( $label ) . '</' . $tag . '>';
	}

	/**
	 * A badge.
	 *
	 * @param string $label Its text.
	 * @param string $tone  success, warning, danger, info or neutral.
	 */
	public static function badge( string $label, string $tone = 'neutral' ): string {
		$tone = isset( self::BADGE_TONE[ $tone ] ) ? $tone : 'neutral';

		return '<span class="' . esc_attr( self::BADGE . ' ' . self::BADGE_TONE[ $tone ] ) . '" data-badge="' . esc_attr( $tone ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * A switch: a button with role switch; ui/controls.js turns aria-checked round, the classes follow it.
	 *
	 * @param bool                 $on    Whether it is on.
	 * @param array<string,string> $attrs More attributes (data-*, aria-labelledby).
	 */
	public static function toggle( bool $on, array $attrs = array() ): string {
		$attrs = array(
			'type'         => 'button',
			'role'         => 'switch',
			'aria-checked' => $on ? 'true' : 'false',
		) + $attrs;
		$attrs['class'] = trim( 'group ' . self::SWITCH_TRACK . ' ' . ( $attrs['class'] ?? '' ) );

		return '<button' . self::attrs( $attrs ) . '><span aria-hidden="true" class="' . esc_attr( self::SWITCH_KNOB ) . '"></span></button>';
	}

	/**
	 * The screen's shell: the top bar and the tab row (WPBun_AI_Builder_Ui_Shell::html()). There is no line under
	 * the title any more; $subtitle is kept for the callers.
	 *
	 * @param string                         $title      The page's name.
	 * @param string                         $subtitle   Not shown.
	 * @param string                         $right_html The main action, already escaped, or ''.
	 * @param array<int,array<string,mixed>> $tabs       See WPBun_AI_Builder_Ui_Shell::html().
	 * @param array<string,string>           $nav        Attributes of the tab row's <nav>.
	 */
	public static function page_head( string $title, string $subtitle = '', string $right_html = '', array $tabs = array(), array $nav = array() ): string {
		unset( $subtitle );

		return WPBun_AI_Builder_Ui_Shell::html( $title, $right_html, $tabs, $nav );
	}

	/**
	 * The fold button of a card's head: it hides or shows the rest of the card (ui/tw.js listens for it, and sets
	 * aria-expanded once the card has been folded).
	 */
	public static function fold_button(): string {
		return '<button type="button" class="' . esc_attr( self::CARD_FOLD ) . '" data-wbs-fold><span class="sr-only">' . esc_html__( 'Fold or unfold this card', 'wpbun-ai-builder' ) . '</span>'
			. '<span class="transition-transform duration-150 ease-out group-aria-[expanded=false]:-rotate-90">' . self::icon( 'chevron-down', 'h-5 w-5' ) . '</span></button>';
	}

	/**
	 * An icon from ICONS, as an inline SVG.
	 *
	 * @param string $name  Its name in ICONS.
	 * @param string $class Its classes (ICON by default).
	 */
	public static function icon( string $name, string $class = self::ICON ): string {
		return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . esc_attr( self::ICONS[ $name ] ?? '' ) . '"/></svg>';
	}

	/**
	 * An Alert: an icon and the message, in a tone.
	 *
	 * @param string               $tone      warning, error, success or info.
	 * @param string               $body_html The message, already escaped (may hold a link).
	 * @param array<string,string> $attrs     More attributes (data-*).
	 */
	public static function alert( string $tone, string $body_html, array $attrs = array() ): string {
		$glyph          = 'success' === $tone ? 'check' : ( 'info' === $tone ? 'info' : 'alert' );
		$attrs['class'] = trim( self::ALERT . ' ' . ( self::ALERT_TONE[ $tone ] ?? self::ALERT_TONE['info'] ) . ' ' . ( $attrs['class'] ?? '' ) );
		$attrs         += array(
			'role'      => 'error' === $tone ? 'alert' : 'status',
			'data-tone' => $tone,
		);

		return '<div' . self::attrs( $attrs ) . '>' . self::icon( $glyph, self::ICON_ALERT ) . '<div class="min-w-0 flex-1 space-y-1">' . $body_html . '</div></div>';
	}

	/**
	 * A card's head: the title (h2) and the line under it, with something on the right.
	 *
	 * @param string $title      The title.
	 * @param string $subtitle   The line under it, or ''.
	 * @param string $id         The title's id (for aria-labelledby), or ''.
	 * @param string $aside_html Something on the right, already escaped, or ''.
	 */
	public static function card_head( string $title, string $subtitle = '', string $id = '', string $aside_html = '' ): string {
		return '<div class="' . esc_attr( self::CARD_HEAD ) . '" data-wbs-card-head><div class="min-w-0 flex-1 basis-[12rem]"><h2 class="' . esc_attr( self::CARD_TITLE ) . '"' . ( '' === $id ? '' : ' id="' . esc_attr( $id ) . '"' ) . '>' . esc_html( $title ) . '</h2>'
			. ( '' === $subtitle ? '' : '<p class="' . esc_attr( self::CARD_SUBTITLE ) . '">' . esc_html( $subtitle ) . '</p>' ) . '</div>'
			. '<div class="ml-auto flex shrink-0 flex-wrap items-center gap-2">' . $aside_html . self::fold_button() . '</div></div>';
	}

	/**
	 * A row of a card: the label (h3) and its line on the left, the control on the right, or under it when $stack.
	 *
	 * @param string               $label        The label.
	 * @param string               $hint_html    The line under it, already escaped, or ''.
	 * @param string               $control_html The control, already escaped, or ''.
	 * @param bool                 $stack        The control under the text.
	 * @param array<string,string> $ids          `label` and `hint` ids, and `row` attributes under `attrs`.
	 */
	public static function row( string $label, string $hint_html = '', string $control_html = '', bool $stack = false, array $ids = array() ): string {
		$text = '<div class="min-w-0"><h3 class="' . esc_attr( self::ROW_LABEL ) . '"' . ( empty( $ids['label'] ) ? '' : ' id="' . esc_attr( $ids['label'] ) . '"' ) . '>' . esc_html( $label ) . '</h3>'
			. ( '' === $hint_html ? '' : '<p class="' . esc_attr( self::ROW_HINT ) . '"' . ( empty( $ids['hint'] ) ? '' : ' id="' . esc_attr( $ids['hint'] ) . '"' ) . '>' . $hint_html . '</p>' ) . '</div>';
		$side = '' === $control_html ? '' : '<div class="' . esc_attr( $stack ? 'min-w-0' : self::ROW_CONTROL ) . '">' . $control_html . '</div>';
		$attrs          = (array) ( $ids['attrs'] ?? array() );
		$attrs['class'] = $stack ? self::ROW_STACK : self::ROW;

		return '<div' . self::attrs( $attrs ) . '>' . $text . $side . '</div>';
	}

	/**
	 * A Disclosure: a summary that folds open the panel under it.
	 *
	 * @param string $summary    The summary's words.
	 * @param string $panel_html What it opens, already escaped.
	 * @param bool   $open       Open at first.
	 */
	public static function disclosure( string $summary, string $panel_html, bool $open = false ): string {
		return '<details class="group"' . ( $open ? ' open' : '' ) . '><summary class="' . esc_attr( self::DISCLOSURE ) . '">' . esc_html( $summary )
			. '<span class="transition-transform duration-150 ease-out group-open:rotate-180">' . self::icon( 'chevron-down' ) . '</span></summary>'
			. '<div class="' . esc_attr( self::DISCLOSURE_PANEL ) . '">' . $panel_html . '</div></details>';
	}

	/**
	 * An EmptyState: an icon, the title, a line, and an action.
	 *
	 * @param string $icon        A name in ICONS, or ''.
	 * @param string $title       The title.
	 * @param string $text        The line under it, or ''.
	 * @param string $action_html A button, already escaped, or ''.
	 */
	public static function empty_state( string $icon, string $title, string $text = '', string $action_html = '' ): string {
		return '<div class="' . esc_attr( self::EMPTY ) . '">' . ( '' === $icon ? '' : self::icon( $icon, self::EMPTY_ICON ) )
			. '<p class="' . esc_attr( self::EMPTY_TITLE ) . '">' . esc_html( $title ) . '</p>'
			. ( '' === $text ? ( '' === $action_html ? '' : '<div class="mb-5" aria-hidden="true"></div>' ) : '<p class="' . esc_attr( self::EMPTY_TEXT ) . '">' . esc_html( $text ) . '</p>' )
			. $action_html . '</div>';
	}

	/**
	 * Attributes, escaped. A null or false value is left out.
	 *
	 * @param array<string,string|bool|null> $attrs The attributes.
	 */
	public static function attrs( array $attrs ): string {
		$out = '';
		foreach ( $attrs as $name => $value ) {
			if ( null === $value || false === $value ) {
				continue;
			}
			$out .= ' ' . esc_attr( (string) $name ) . ( true === $value ? '' : '="' . esc_attr( (string) $value ) . '"' );
		}

		return $out;
	}
}
