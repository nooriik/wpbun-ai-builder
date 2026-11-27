<?php
/**
 * The Overview's "Design and look" card, in the screens' card pattern: the template's cover with its name, the logo
 * as a picture on a checkered tile, the colours as swatches with their names (Brand, Accent) and hex, the fonts of
 * the headings and the text, and one action (Change the look, in Edit with AI). Read here, changed in Edit with AI.
 *
 * Hooks: data-status-look (the card), data-fact="design|logo|colours|fonts", data-current-logo (the logo),
 * data-chip (a swatch: the script paints it, as no style attribute is printed), data-change-look (the action).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The design card of the Overview.
 */
final class WPBun_AI_Builder_Admin_Look {

	/** A part's small bold label, and the checkered tile the logo sits on. */
	const LABEL   = 'mb-2 text-sm font-semibold text-[#141B38]';
	const CHECKER = 'flex h-20 items-center justify-center rounded border border-[#dcdfe5] bg-white bg-[conic-gradient(#f3f4f6_25%,#ffffff_0_50%,#f3f4f6_0_75%,#ffffff_0)] bg-[length:16px_16px] p-3';

	/**
	 * The fonts the site uses: the headings' and the text's family names, from the site's global styles; '' when not
	 * known.
	 *
	 * @return array{heading:string,body:string}
	 */
	public static function fonts(): array {
		if ( ! function_exists( 'wp_get_global_styles' ) || ! function_exists( 'wp_get_global_settings' ) ) {
			return array(
				'heading' => '',
				'body'    => '',
			);
		}
		$names = array();
		foreach ( (array) wp_get_global_settings( array( 'typography', 'fontFamilies' ) ) as $list ) {
			foreach ( (array) $list as $family ) {
				if ( is_array( $family ) && isset( $family['slug'] ) ) {
					// The family itself (the first of its stack): a preset's name is often only its role ("Heading").
					$first                             = self::first( (string) ( $family['fontFamily'] ?? '' ) );
					$names[ (string) $family['slug'] ] = '' !== $first ? $first : (string) ( $family['name'] ?? '' );
				}
			}
		}
		$body    = self::family( wp_get_global_styles( array( 'typography', 'fontFamily' ) ), $names );
		$heading = self::family( wp_get_global_styles( array( 'elements', 'heading', 'typography', 'fontFamily' ) ), $names );

		return array(
			'heading' => '' === $heading ? $body : $heading,
			'body'    => $body,
		);
	}

	/**
	 * A font family's name from a global style value: a preset (var:preset|font-family|slug, or its CSS variable)
	 * by its family, or the first family of a plain stack.
	 *
	 * @param mixed                $value The style's value.
	 * @param array<string,string> $names The presets' names by slug.
	 */
	public static function family( $value, array $names ): string {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return '';
		}
		if ( 1 === preg_match( '/(?:var:preset\|font-family\||--wp--preset--font-family--)([a-z0-9-]+)/i', $value, $match ) ) {
			return $names[ $match[1] ] ?? ucwords( str_replace( '-', ' ', $match[1] ) );
		}
		return self::first( $value );
	}

	/**
	 * The first family of a font stack ("Inter", from `"Inter", sans-serif`), or '' when it is not a plain name.
	 *
	 * @param string $stack The stack.
	 */
	public static function first( string $stack ): string {
		$first = trim( (string) strtok( $stack, ',' ), " \t\"'" );

		return 1 === preg_match( '/^[A-Za-z0-9 -]{1,60}$/', $first ) && 0 !== strpos( $first, 'var' ) ? $first : '';
	}

	/**
	 * The card.
	 *
	 * @param array $view The Overview's view: design_name, design_cover, logo, site_name, shown, own, fonts,
	 *                    theme_ready, answers, look_url.
	 */
	public static function html( array $view ): string {
		$ui    = 'WPBun_AI_Builder_Ui';
		$parts = array( self::design( $view ), self::logo( $view ), self::colours( $view ) );
		if ( '' !== $view['fonts']['body'] ) {
			$parts[] = self::fonts_part( $view['fonts'] );
		}
		$body = '<div class="space-y-5 divide-y divide-[#e5e7eb] [&>*+*]:pt-5">' . implode( '', $parts ) . '</div>';
		if ( ! $view['theme_ready'] ) {
			$body .= $ui::alert( 'warning', esc_html__( 'The Hello WPBun theme is not active, so the design does not show on the site. Activate it under Appearance, Themes.', 'wpbun-ai-builder' ), array( 'class' => 'mt-5' ) );
		}
		if ( '' !== $view['answers'] ) {
			$body .= '<p class="' . esc_attr( $ui::ROW_HINT ) . ' mt-5 border-t border-[#e5e7eb] pt-5" data-status-answers>' . esc_html( $view['answers'] ) . '</p>';
		}
		$foot = '' === $view['look_url'] ? '' : $ui::button( __( 'Change the look', 'wpbun-ai-builder' ), 'primary', array( 'href' => $view['look_url'], 'class' => 'w-full', 'data-change-look' => '' ) );

		return '<section class="' . esc_attr( $ui::CARD ) . '" aria-labelledby="wpbun-ai-look-title" data-status-look>'
			. $ui::card_head( __( 'Design and look', 'wpbun-ai-builder' ), '', 'wpbun-ai-look-title' )
			. $body . '<div class="' . esc_attr( $ui::CARD_FOOT ) . '">' . $foot . '</div></section>';
	}

	/**
	 * The home page, small: a sandboxed frame (no scripts) drawn 1280 px wide and scaled to its box by admin/status.js,
	 * in a fixed 16:10 frame, behind a link to the site. With `$offline`, an "Offline" badge over it. All of it in the
	 * owner's browser: no picture is made anywhere else.
	 *
	 * @param string $home    The home page's address.
	 * @param bool   $offline Whether the site is offline.
	 * @param string $label   The link's accessible name.
	 */
	public static function preview( string $home, bool $offline, string $label ): string {
		$badge = $offline ? '<span class="absolute left-3 top-3 z-10">' . WPBun_AI_Builder_Ui::badge( __( 'Offline', 'wpbun-ai-builder' ), 'neutral' ) . '</span>' : '';

		return '<a class="group relative block aspect-[16/10] w-full overflow-hidden rounded border border-[#dcdfe5] bg-[#f9fafb] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057A5] focus-visible:ring-offset-2" href="' . esc_url( $home ) . '" target="_blank" rel="noopener" data-site-preview>'
			. '<span class="sr-only">' . esc_html( $label ) . '</span>' . $badge
			. '<iframe class="pointer-events-none absolute left-0 top-0 h-[800px] w-[1280px] origin-top-left border-0' . ( $offline ? ' opacity-60' : '' ) . '" src="' . esc_url( WPBun_AI_Builder_Preview_Frame::url( $home ) ) . '" title="" sandbox="allow-same-origin" loading="lazy" tabindex="-1" aria-hidden="true" scrolling="no" data-site-preview-frame></iframe></a>';
	}

	/**
	 * The template: its cover (or, when it has none, the home page small) and its name.
	 *
	 * @param array $view The view.
	 */
	private static function design( array $view ): string {
		$cover = '' === $view['design_cover']
			? self::preview( $view['home_url'], ! $view['live'], __( 'View your website (opens in a new tab)', 'wpbun-ai-builder' ) )
			: '<img class="aspect-[16/10] w-full rounded border border-[#dcdfe5] object-cover object-top" src="' . esc_url( $view['design_cover'] ) . '" alt="" loading="lazy" data-design-cover>';

		return '<div data-fact="design"><p class="' . self::LABEL . '">' . esc_html__( 'Template', 'wpbun-ai-builder' ) . '</p>' . $cover
			. '<p class="mt-2 text-[15px] font-semibold leading-6 text-[#141B38]">' . esc_html( $view['design_name'] ) . '</p></div>';
	}

	/**
	 * The logo, as a picture on a checkered tile; without one, what the header shows instead.
	 *
	 * @param array $view The view.
	 */
	private static function logo( array $view ): string {
		/* translators: %s: the site's name. */
		$alt  = sprintf( __( 'Logo of %s', 'wpbun-ai-builder' ), $view['site_name'] );
		$tile = '' === $view['logo']
			? '<p class="text-sm text-[#6b7280]">' . esc_html__( 'No logo yet. The header shows the site name.', 'wpbun-ai-builder' ) . '</p>'
			: '<div class="' . self::CHECKER . '"><img class="max-h-14 w-auto max-w-full object-contain" src="' . esc_url( $view['logo'] ) . '" alt="' . esc_attr( $alt ) . '" data-current-logo></div>';

		return '<div data-fact="logo"><p class="' . self::LABEL . '">' . esc_html__( 'Logo', 'wpbun-ai-builder' ) . '</p>' . $tile . '</div>';
	}

	/**
	 * The colours: a swatch per colour, with its name and hex, and whose they are.
	 *
	 * @param array $view The view.
	 */
	private static function colours( array $view ): string {
		$names = array( __( 'Brand', 'wpbun-ai-builder' ), __( 'Accent', 'wpbun-ai-builder' ) );
		$chips = '';
		foreach ( array_values( (array) $view['shown'] ) as $index => $colour ) {
			$chips .= '<li class="flex min-w-0 items-center gap-3"><span class="h-10 w-10 shrink-0 rounded border border-black/10" data-chip="' . esc_attr( (string) $colour ) . '" aria-hidden="true"></span>'
				. '<span class="min-w-0"><span class="block text-sm font-semibold text-[#141B38]">' . esc_html( $names[ $index ] ?? '' ) . '</span>'
				. '<code class="block bg-transparent p-0 font-mono text-[13px] uppercase text-[#6b7280]">' . esc_html( (string) $colour ) . '</code></span></li>';
		}
		$whose = $view['own'] ? __( 'Your colours', 'wpbun-ai-builder' ) : __( "The template's colours", 'wpbun-ai-builder' );

		return '<div data-fact="colours"><p class="' . self::LABEL . '">' . esc_html__( 'Colours', 'wpbun-ai-builder' ) . '</p>'
			. ( '' === $chips ? '' : '<ul class="grid grid-cols-2 gap-3">' . $chips . '</ul>' )
			. '<p class="mt-2 text-sm text-[#6b7280]">' . esc_html( $whose ) . '</p></div>';
	}

	/**
	 * The fonts of the headings and the text.
	 *
	 * @param array{heading:string,body:string} $fonts The fonts.
	 */
	private static function fonts_part( array $fonts ): string {
		$rows = array(
			__( 'Headings', 'wpbun-ai-builder' ) => $fonts['heading'],
			__( 'Text', 'wpbun-ai-builder' )     => $fonts['body'],
		);
		$out  = '';
		foreach ( $rows as $label => $name ) {
			$out .= '<div class="flex items-center justify-between gap-3"><dt class="text-sm text-[#6b7280]">' . esc_html( $label ) . '</dt><dd class="text-sm font-semibold text-[#141B38]">' . esc_html( $name ) . '</dd></div>';
		}

		return '<div data-fact="fonts"><p class="' . self::LABEL . '">' . esc_html__( 'Fonts', 'wpbun-ai-builder' ) . '</p><dl class="space-y-1.5">' . $out . '</dl></div>';
	}
}
