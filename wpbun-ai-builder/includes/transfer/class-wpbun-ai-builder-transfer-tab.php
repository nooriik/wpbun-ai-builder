<?php
/**
 * The tab "Import and export" of the Settings screen (?page=wpbun-ai-builder-settings&tab=transfer): Export, Import
 * with its preview and choices, and "Reset settings" at the bottom. The Settings screen prints the tab's panel and
 * calls the action `wpbun_ai_builder_settings_tab_transfer` inside it; the cards use the app's class strings
 * (WPBun_AI_Builder_Ui), and assets/transfer.js drives them through WPBun_AI_Builder_Transfer_Rest.
 *
 * Stable hooks for tests: every control has data-wbt="<name>", every card is section#wbt-<id>.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The tab.
 */
final class WPBun_AI_Builder_Transfer_Tab {

	/**
	 * Whether the screen is the Settings screen on this tab.
	 */
	private static function on_tab(): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read to decide what to load, nothing else.
		return isset( $_GET['page'], $_GET['tab'] ) && 'wpbun-ai-builder-settings' === $_GET['page'] && 'transfer' === $_GET['tab'];
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * The script of the tab, on the tab only (its look is the Settings screen's admin-tw.css).
	 *
	 * @param string $hook The screen.
	 */
	public static function assets( $hook ): void {
		unset( $hook );
		if ( ! self::on_tab() || ! WPBun_AI_Builder_Transfer::allowed() ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		wp_enqueue_script( 'wpbun-ai-builder-transfer', $base . '/transfer.js', array( 'wp-i18n' ), WPBun_AI_Builder_Assets::version( 'transfer.js' ), true );
		wp_set_script_translations( 'wpbun-ai-builder-transfer', 'wpbun-ai-builder' );
		wp_add_inline_script(
			'wpbun-ai-builder-transfer',
			'window.wpbunAiBuilderTransfer = ' . wp_json_encode(
				array(
					'rest'     => esc_url_raw( rest_url( WPBun_AI_Builder_Transfer_Rest::NS . '/transfer' ) ),
					'settings' => esc_url_raw( rest_url( WPBun_AI_Builder_Transfer_Rest::NS . '/settings' ) ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'chunk'    => WPBun_AI_Builder_Transfer::CHUNK,
					'max'      => WPBun_AI_Builder_Transfer::MAX_ZIP,
					'reset'    => self::reset_text(),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * Print the tab's cards.
	 */
	public static function render(): void {
		if ( ! WPBun_AI_Builder_Transfer::allowed() ) {
			return;
		}
		echo '<div class="space-y-5" data-wbt-root>';
		if ( ! WPBun_AI_Builder_Transfer::ready() ) {
			$alert_html = WPBun_AI_Builder_Ui::alert( 'error', '<p>' . esc_html__( 'This server’s PHP cannot read or write zip files (the zip extension is off), so the site cannot be exported or imported here. Ask your host to switch it on.', 'wpbun-ai-builder' ) . '</p>' );
			echo $alert_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		}
		self::export_card();
		self::import_card();
		self::reset_card();
		echo '</div>';
	}

	/**
	 * A card's opening tag and head.
	 *
	 * @param string $id    The card.
	 * @param string $title Its title.
	 * @param string $sub   The line under it.
	 */
	private static function open_card( string $id, string $title, string $sub ): void {
		$head_html = WPBun_AI_Builder_Ui::card_head( $title, $sub, 'wbt-' . $id . '-title' );
		echo '<section class="' . esc_attr( WPBun_AI_Builder_Ui::CARD ) . '" id="wbt-' . esc_attr( $id ) . '" data-card="' . esc_attr( $id ) . '" aria-labelledby="wbt-' . esc_attr( $id ) . '-title">';
		echo $head_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
	}

	/**
	 * A card's foot: the line that says how it went, then the buttons.
	 *
	 * @param string $status      The status line's data-wbt name.
	 * @param string $button_html The buttons, already escaped, or ''.
	 */
	private static function close_card( string $status, string $button_html = '' ): void {
		echo '<div class="' . esc_attr( WPBun_AI_Builder_Ui::CARD_FOOT ) . '" data-card-foot><span class="' . esc_attr( WPBun_AI_Builder_Ui::STATUS ) . '" role="status" aria-live="polite" data-wbt="' . esc_attr( $status ) . '"></span>';
		echo $button_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui.
		echo '</div></section>';
	}

	/**
	 * A row of this tab: the label on the left (240px column), and on the right everything else, the control first and
	 * its line under it, so the right column fills the card's width (WPBun_AI_Builder_Ui::row() keeps its line under
	 * the label).
	 *
	 * @param string               $label      The label.
	 * @param string               $right_html The right column, already escaped.
	 * @param array<string,mixed> $ids         `label`: the label's id; `attrs`: the row's attributes; `pad`: true
	 *                                          when the right column starts with a 40px control (the label lines up).
	 */
	private static function row( string $label, string $right_html, array $ids = array() ): string {
		$attrs          = (array) ( $ids['attrs'] ?? array() );
		$attrs['class'] = WPBun_AI_Builder_Ui::ROW;

		return '<div' . WPBun_AI_Builder_Ui::attrs( $attrs ) . '><h3 class="' . esc_attr( WPBun_AI_Builder_Ui::ROW_LABEL . ( empty( $ids['pad'] ) ? '' : ' sm:pt-2' ) ) . '"' . ( empty( $ids['label'] ) ? '' : ' id="' . esc_attr( $ids['label'] ) . '"' ) . '>' . esc_html( $label ) . '</h3>'
			. '<div class="min-w-0 space-y-3">' . $right_html . '</div></div>';
	}

	/**
	 * A line of text on the right of a row: the hint, or the line beside a danger button.
	 *
	 * @param string $text  The words.
	 * @param array  $attrs More attributes.
	 */
	private static function line( string $text, array $attrs = array() ): string {
		$attrs['class'] = 'text-sm text-[#6b7280]' . ( isset( $attrs['class'] ) ? ' ' . $attrs['class'] : '' );

		return '<p' . WPBun_AI_Builder_Ui::attrs( $attrs ) . '>' . esc_html( $text ) . '</p>';
	}

	/**
	 * A line of words and a button at its right end (under each other on a phone).
	 *
	 * @param string $text        The words.
	 * @param string $button_html The button, already escaped.
	 * @param array  $attrs       The words' attributes.
	 */
	private static function line_and_button( string $text, string $button_html, array $attrs = array() ): string {
		return '<div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-6">' . self::line( $text, $attrs + array( 'class' => 'min-w-0 break-words' ) ) . $button_html . '</div>';
	}

	/**
	 * Chips under a small heading, for the list of what is in the file.
	 *
	 * @param string   $title The heading.
	 * @param string[] $items The chips.
	 * @param string   $name  data-wbt of the list.
	 */
	private static function chips( string $title, array $items, string $name ): string {
		$out = '<div><p class="' . esc_attr( WPBun_AI_Builder_Ui::LABEL ) . ' mb-2">' . esc_html( $title ) . '</p><ul class="flex flex-wrap gap-2" data-wbt="' . esc_attr( $name ) . '">';
		foreach ( $items as $item ) {
			$out .= '<li class="inline-flex h-7 items-center rounded border border-[#e5e7eb] bg-[#f9fafb] px-2.5 text-sm text-[#141B38]">' . esc_html( $item ) . '</li>';
		}

		return $out . '</ul></div>';
	}

	/**
	 * What is in the export and what never is, as chips, for the fold "What’s in the file".
	 */
	private static function in_the_file(): string {
		return self::chips(
			__( 'Included', 'wpbun-ai-builder' ),
			array(
				__( 'Pages and posts', 'wpbun-ai-builder' ),
				__( 'Header and footer', 'wpbun-ai-builder' ),
				__( 'Menus', 'wpbun-ai-builder' ),
				__( 'Look and fonts', 'wpbun-ai-builder' ),
				__( 'Logo and icon', 'wpbun-ai-builder' ),
				__( 'Popups', 'wpbun-ai-builder' ),
				__( 'Forms', 'wpbun-ai-builder' ),
				__( 'SEO', 'wpbun-ai-builder' ),
				__( 'Settings', 'wpbun-ai-builder' ),
				__( 'Add-on settings', 'wpbun-ai-builder' ),
			),
			'included'
		)
			. self::chips(
				__( 'Never included', 'wpbun-ai-builder' ),
				array(
					__( 'Users and passwords', 'wpbun-ai-builder' ),
					__( 'API keys', 'wpbun-ai-builder' ),
					__( 'Connected AI apps', 'wpbun-ai-builder' ),
					__( 'History', 'wpbun-ai-builder' ),
					__( 'Form messages', 'wpbun-ai-builder' ),
					__( 'Comments', 'wpbun-ai-builder' ),
				),
				'never'
			)
			. '<p>' . esc_html__( 'Whether search engines may list the site is not in the file. Each site keeps its own.', 'wpbun-ai-builder' ) . '</p>';
	}

	/**
	 * Export: the photos choice, then the file with its button, and what is in it folded away.
	 */
	private static function export_card(): void {
		self::open_card( 'export', __( 'Export this site', 'wpbun-ai-builder' ), '' );
		$with     = __( 'The photos go in the file. The import does not need this site online.', 'wpbun-ai-builder' );
		$without  = __( 'Smaller file. The new site copies the photos from this site, so keep this site online until the import is done.', 'wpbun-ai-builder' );
		$seg_html = '<div class="' . esc_attr( WPBun_AI_Builder_Ui::SEG ) . '" role="radiogroup" aria-labelledby="wbt-photos-label" aria-describedby="wbt-photos-hint">'
			. '<button type="button" class="' . esc_attr( WPBun_AI_Builder_Ui::SEG_OPTION ) . '" role="radio" aria-checked="true" data-wbt="photos" data-value="1">' . esc_html__( 'With photos', 'wpbun-ai-builder' ) . '</button>'
			. '<button type="button" class="' . esc_attr( WPBun_AI_Builder_Ui::SEG_OPTION ) . '" role="radio" aria-checked="false" data-wbt="photos" data-value="0">' . esc_html__( 'Without photos', 'wpbun-ai-builder' ) . '</button></div>'
			. self::line(
				$with,
				array(
					'id'           => 'wbt-photos-hint',
					'data-wbt'     => 'photos-hint',
					'data-with'    => $with,
					'data-without' => $without,
				)
			);
		$file_html = self::line( __( 'One .zip of this website, to bring it to another WordPress site with this plugin.', 'wpbun-ai-builder' ) )
			. '<div class="flex flex-wrap items-center gap-x-3 gap-y-2">' . WPBun_AI_Builder_Ui::button( __( 'Export', 'wpbun-ai-builder' ), 'primary', array( 'data-wbt' => 'export' ) )
			. self::line( __( 'Drafts and private pages are included. Keep the file somewhere safe.', 'wpbun-ai-builder' ), array( 'class' => 'min-w-0' ) ) . '</div>'
			. WPBun_AI_Builder_Ui::disclosure( __( 'What’s in the file', 'wpbun-ai-builder' ), self::in_the_file() );
		$rows_html = '<div class="' . esc_attr( WPBun_AI_Builder_Ui::ROWS ) . '">'
			. self::row(
				__( 'Photos', 'wpbun-ai-builder' ),
				$seg_html,
				array(
					'label' => 'wbt-photos-label',
					'pad'   => true,
				)
			)
			. self::row( __( 'File', 'wpbun-ai-builder' ), $file_html )
			. '</div><div data-wbt="export-progress" hidden></div>';
		echo $rows_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui and above.
		self::close_card( 'export-status' );
	}

	/**
	 * Import: the file, and Undo for the last import.
	 */
	private static function import_card(): void {
		$last = WPBun_AI_Builder_Transfer_Undo::last();
		self::open_card( 'import', __( 'Import a site', 'wpbun-ai-builder' ), __( 'You see what changes before anything does.', 'wpbun-ai-builder' ) );
		$file_html  = '<div class="flex flex-wrap items-center gap-x-3 gap-y-2"><input type="file" class="sr-only" accept=".zip,application/zip" tabindex="-1" aria-hidden="true" data-wbt="file">'
			. WPBun_AI_Builder_Ui::button( __( 'Choose file', 'wpbun-ai-builder' ), 'secondary', array( 'data-wbt' => 'choose' ) )
			. self::line(
				__( 'The .zip from “Export this site”, up to 512 MB.', 'wpbun-ai-builder' ),
				array(
					'class'    => 'min-w-0 break-words',
					'data-wbt' => 'file-name',
				)
			) . '</div>';
		$rows_html  = '<div class="' . esc_attr( WPBun_AI_Builder_Ui::ROWS ) . '">'
			. self::row(
				__( 'Site file', 'wpbun-ai-builder' ),
				$file_html,
				array( 'pad' => true )
			);
		if ( null !== $last ) {
			/* translators: 1: the old site's address, 2: a date. */
			$undo_line  = sprintf( __( 'The last import came from %1$s on %2$s.', 'wpbun-ai-builder' ), $last['from'], wp_date( (string) get_option( 'date_format', 'j M Y' ), $last['at'] ) );
			$rows_html .= self::row(
				__( 'Undo import', 'wpbun-ai-builder' ),
				self::line_and_button( $undo_line, WPBun_AI_Builder_Ui::button( __( 'Undo import', 'wpbun-ai-builder' ), 'danger-outline', array( 'data-wbt' => 'undo' ) ) ),
				array(
					'pad'   => true,
					'attrs' => array( 'data-wbt' => 'undo-row' ),
				)
			);
		}
		$rows_html .= '</div><div data-wbt="import-progress" hidden></div><div data-wbt="preview" hidden></div><div data-wbt="result" hidden></div>';
		echo $rows_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui and above.
		self::close_card(
			'import-status',
			WPBun_AI_Builder_Ui::button(
				__( 'Import', 'wpbun-ai-builder' ),
				'primary',
				array(
					'data-wbt' => 'import',
					'hidden'   => true,
				)
			)
		);
	}

	/**
	 * What "Reset settings" puts back, read from the settings' defaults, as the Settings screen names them. Two
	 * settings of one card (the two AI models) are named once.
	 *
	 * @return string[]
	 */
	public static function reset_names(): array {
		$names = array(
			'toolbar_link' => __( 'Edit with AI in the toolbar', 'wpbun-ai-builder' ),
			'edit_types'   => __( 'what Edit with AI opens', 'wpbun-ai-builder' ),
			'build_model'  => __( 'the AI model', 'wpbun-ai-builder' ),
			'edit_model'   => __( 'the AI model', 'wpbun-ai-builder' ),
			'mcp_enabled'  => __( 'MCP (switched off)', 'wpbun-ai-builder' ),
		);
		$out = array();
		foreach ( array_keys( WPBun_AI_Builder_Settings::defaults() ) as $key ) {
			// A setting added later without a name here is still reset; tests/transfer.php asks for its name.
			$out[] = $names[ $key ] ?? str_replace( '_', ' ', (string) $key );
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * What the confirm dialog of "Reset settings" says: every setting it puts back, then what stays.
	 */
	public static function reset_text(): string {
		/* translators: %s: the settings reset, such as "Edit with AI in the toolbar, the AI model". */
		return sprintf( __( 'These go back to their defaults: %s. Your pages, photos, WPBun connection and history stay.', 'wpbun-ai-builder' ), implode( ', ', self::reset_names() ) );
	}

	/**
	 * Reset settings, at the bottom: a card with one row; the list of what it resets is in its confirm dialog.
	 */
	private static function reset_card(): void {
		$rows_html = '<div class="' . esc_attr( WPBun_AI_Builder_Ui::ROWS ) . '">'
			. self::row(
				__( 'Reset settings', 'wpbun-ai-builder' ),
				self::line_and_button(
					__( 'Puts this plugin’s settings back to their defaults. Your pages, photos, WPBun connection and history stay.', 'wpbun-ai-builder' ),
					WPBun_AI_Builder_Ui::button( __( 'Reset settings', 'wpbun-ai-builder' ), 'danger-outline', array( 'data-wbt' => 'reset' ) )
				),
				array(
					'label' => 'wbt-reset-title',
					'pad'   => true,
				)
			)
			. '</div>';
		echo '<section class="' . esc_attr( WPBun_AI_Builder_Ui::CARD ) . '" id="wbt-reset" data-card="reset" aria-labelledby="wbt-reset-title">';
		echo $rows_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in WPBun_AI_Builder_Ui and above.
		self::close_card( 'reset-status' );
	}
}
