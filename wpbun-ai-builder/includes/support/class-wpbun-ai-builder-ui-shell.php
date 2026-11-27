<?php
/**
 * The shell of the plugin's light wp-admin screens, in the owner's AIOSEO-like pattern (the layout only): a white
 * top bar flush with the content area, with the WPBun wordmark, " / the page" as a breadcrumb and a round help
 * button, sticky under the admin bar; under it a tab row in the centred container, the screen's main action at its
 * right end. assets/src/admin-tw/base.css takes WordPress's gutter off a screen with the bar, centres what follows
 * it. The wordmark is assets/images/wpbun.svg (the WPBun app's own), printed inline.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The top bar and the tab row. The tab row (AIOSEO's measurements, not its code): a 2 px #e8e8eb line under the
 * whole container, 52 px tall; each tab 18 px each side with no gap between, 14 px semibold navy, the current one
 * brand blue with a 2 px bar its own width lying on the line; the first tab flush with the container's left edge.
 */
final class WPBun_AI_Builder_Ui_Shell {

	/**
	 * The top bar (the WPBun wordmark, " / the page", the help button), sticky under the admin
	 * bar and flush with the content area's edges; under it the tab row in the centred container, the screen's main
	 * action at its right end. Base rules in admin-tw.css take WordPress's gutter off a screen that has the bar and
	 * centre what follows it.
	 */
	const BAR         = 'sticky top-[32px] z-[30] border-b border-[#dcdfe5] bg-white max-[782px]:top-[46px] max-[600px]:top-0';
	const BAR_INNER   = 'mx-auto flex h-16 w-full max-w-[1280px] items-center gap-3 px-5';
	const BAR_LOGO    = 'block h-6 w-[82px] shrink-0';
	const BAR_CRUMB   = 'flex min-w-0 flex-1 items-center gap-2 text-lg leading-6 text-[#141B38]';
	const BAR_HELP    = 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#dcdfe5] bg-white text-[#141B38] transition-colors duration-150 ease-out hover:border-[#0057A5] hover:text-[#0057A5] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2';
	const TABS_ROW    = 'mb-5 flex flex-wrap items-center justify-between gap-x-6 border-b-2 border-[#e8e8eb]';
	const TABS_NAV    = '-mb-[2px] flex min-w-0 max-w-full flex-1 overflow-x-auto [scrollbar-width:none]';
	const TOP_TAB     = 'inline-flex h-[52px] shrink-0 items-center whitespace-nowrap border-b-2 px-[18px] text-[14px] font-semibold leading-5 transition-colors duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0057A5]';
	const TOP_TAB_ON  = 'border-[#0057A5] text-[#0057A5]';
	const TOP_TAB_OFF = 'border-transparent text-[#141B38] hover:text-[#0057A5]';
	const TABS_SIDE   = 'flex flex-wrap items-center gap-2 py-[5px]';
	const HELP_URL    = 'https://wpbun.com/docs/';

	/**
	 * The top bar and the tab row. A screen without tabs of its own has no tab row: its main action is in the bar.
	 *
	 * @param string                         $title      The page's name (the h1, after the wordmark).
	 * @param string                         $right_html The main action, already escaped, or ''.
	 * @param array<int,array<string,mixed>> $tabs       Each: `label`, `url`, `current` (bool), `attrs` (on the link).
	 * @param array<string,string>           $nav        Attributes of the tab row's <nav> (aria-label, data-*).
	 */
	public static function html( string $title, string $right_html = '', array $tabs = array(), array $nav = array() ): string {
		$logo = self::logo();
		$help = '<a class="' . esc_attr( self::BAR_HELP ) . '" href="' . esc_url( self::HELP_URL ) . '" target="_blank" rel="noopener" data-wbs-help>' . WPBun_AI_Builder_Ui::icon( 'help', 'h-5 w-5' )
			. '<span class="sr-only">' . esc_html__( 'Help (opens in a new tab)', 'wpbun-ai-builder' ) . '</span></a>';
		// One tab only (the screen's own name): no tab row; the main action sits in the bar, before the help button.
		$alone = array() === $tabs;
		$side  = $alone && '' !== $right_html ? '<div class="flex shrink-0 flex-wrap items-center gap-2" data-wbs-bar-actions>' . $right_html . '</div>' : '';
		// On a phone with an action in the bar, the page's name keeps the room: the wordmark and the slash step aside.
		$small = '' === $side ? '' : ' max-[480px]:hidden';
		// Above the bar, the strip another module adds to the plugin's screens (a WPBun account's), '' when none.
		$strip = (string) apply_filters( 'wpbun_ai_builder_shell_strip', '' );
		$bar   = $strip . '<div class="' . esc_attr( self::BAR ) . '" data-wbs-bar><div class="' . esc_attr( self::BAR_INNER ) . '"><span class="shrink-0' . $small . '">' . $logo . '</span>'
			. '<div class="' . esc_attr( self::BAR_CRUMB ) . '"><span aria-hidden="true" class="text-[#9ca3af]' . $small . '">/</span><h1 class="' . esc_attr( WPBun_AI_Builder_Ui::PAGE_TITLE ) . ' truncate">' . esc_html( $title ) . '</h1></div>'
			. $side . $help . '</div></div>';
		if ( $alone ) {
			return $bar;
		}
		$links = '';
		foreach ( $tabs as $tab ) {
			$on    = ! empty( $tab['current'] );
			$attrs = (array) ( $tab['attrs'] ?? array() );
			$attrs = array(
				'class'        => self::TOP_TAB . ' ' . ( $on ? self::TOP_TAB_ON : self::TOP_TAB_OFF ),
				'href'         => '' === (string) ( $tab['url'] ?? '' ) ? null : (string) $tab['url'],
				'aria-current' => $on ? 'page' : null,
			) + $attrs;
			$tag    = null === $attrs['href'] ? 'span' : 'a';
			$links .= '<li class="flex shrink-0"><' . $tag . WPBun_AI_Builder_Ui::attrs( $attrs ) . '>' . esc_html( (string) $tab['label'] ) . '</' . $tag . '></li>';
		}
		$nav  += array( 'aria-label' => $title );
		$row   = '<div class="' . esc_attr( self::TABS_ROW ) . '" data-wbs-tabs><nav class="' . esc_attr( self::TABS_NAV ) . '"' . WPBun_AI_Builder_Ui::attrs( $nav ) . '><ul class="flex">' . $links . '</ul></nav>'
			. ( '' === $right_html ? '' : '<div class="' . esc_attr( self::TABS_SIDE ) . '">' . $right_html . '</div>' ) . '</div>';

		return $bar . $row;
	}

	/**
	 * The WPBun wordmark, inline (the plugin's own file, so no picture is loaded from anywhere): its size and an
	 * accessible name added, nothing else changed.
	 */
	public static function logo(): string {
		static $svg = null;
		if ( null === $svg ) {
			$file = WPBUN_AI_BUILDER_DIR . '/assets/images/wpbun.svg';
			$raw  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The plugin's own file.
			$svg  = 0 === strpos( ltrim( $raw ), '<svg ' ) && false === stripos( $raw, '<script' )
				? (string) preg_replace( '/^\s*<svg width="\d+" height="\d+" /', '<svg class="' . esc_attr( self::BAR_LOGO ) . '" role="img" aria-label="WPBun" focusable="false" data-wbs-logo ', $raw, 1 )
				: '<span class="text-lg font-semibold text-[#141B38]" data-wbs-logo>WPBun</span>';
		}

		return $svg;
	}
}
