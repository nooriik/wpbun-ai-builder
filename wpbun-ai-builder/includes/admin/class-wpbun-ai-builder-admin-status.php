<?php
/**
 * The overview of "WPBun AI Builder" once a site has a build: the design in use, the pages that were built (edit,
 * view, build again), the logo and colours (change them), and the recent changes (undo one).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The overview screen.
 */
final class WPBun_AI_Builder_Admin_Status {

	/**
	 * What a page's status is called.
	 *
	 * @param string $status The post status.
	 */
	private static function status_name( string $status ): string {
		$names = array(
			'publish' => __( 'Published', 'wpbun-ai-builder' ),
			'draft'   => __( 'Draft', 'wpbun-ai-builder' ),
			'pending' => __( 'Waiting for review', 'wpbun-ai-builder' ),
			'private' => __( 'Private', 'wpbun-ai-builder' ),
			'future'  => __( 'Scheduled', 'wpbun-ai-builder' ),
		);

		return $names[ $status ] ?? $status;
	}

	/**
	 * The title of the page a change was about, or ''.
	 *
	 * @param array $entry An entry of the undo log.
	 */
	private static function change_detail( array $entry ): string {
		if ( 'publish_site' === ( $entry['do'] ?? '' ) ) {
			return '';
		}
		if ( 'edit_with_ai' === ( $entry['do'] ?? '' ) ) {
			// What the turn changed, in the first words of its own list.
			foreach ( WPBun_AI_Builder_Edit_Turns::listing() as $turn ) {
				if ( $turn['id'] === (string) ( $entry['undo']['turn'] ?? '' ) ) {
					$first = trim( (string) ( $turn['changes'][0] ?? '' ) );

					return wp_html_excerpt( $first, 70, '…' );
				}
			}

			return '';
		}
		$page_id = (int) ( $entry['undo']['page'] ?? 0 );
		if ( 'create_page' !== ( $entry['do'] ?? '' ) || $page_id < 1 ) {
			return '';
		}
		$page = get_post( $page_id );

		return $page instanceof WP_Post ? (string) $page->post_title : '';
	}

	/**
	 * The screen.
	 */
	public static function render(): void {
		$design  = WPBun_AI_Builder_Plugin::active_design();
		$pages   = WPBun_AI_Builder_Admin_Plan::built_pages();
		$brief   = WPBun_AI_Builder_Admin_Brief::stored();
		$logo_id = (int) get_option( 'site_logo', 0 );
		$colours = self::colours( $design );
		$notice  = WPBun_AI_Builder_Admin_Notice::take();
		$view    = array(
			'site_name'         => (string) get_bloginfo( 'name' ),
			'design_slug'       => null === $design ? '' : $design->slug(),
			'design_name'       => null === $design ? __( 'None', 'wpbun-ai-builder' ) : $design->name(),
			'icon_url'          => WPBun_AI_Builder_Assets::url( 'wpbun-icon-white.svg' ),
			// Build again opens the setup (its address works with or without the menu item).
			'build_url'         => WPBun_AI_Builder_Wizard::url(),
			'notice'            => is_array( $notice ) && isset( $notice['text'] ) ? (string) $notice['text'] : null,
			'plain_links'       => '' === (string) get_option( 'permalink_structure', '' ),
			'permalinks_url'    => admin_url( 'options-permalink.php' ),
			'home_url'          => home_url( '/' ),
			'theme_ready'       => WPBun_AI_Builder_Plugin::theme_ready(),
			'logo'              => $logo_id > 0 && wp_attachment_is_image( $logo_id ) ? (string) wp_get_attachment_url( $logo_id ) : '',
			'design_cover'      => null === $design ? '' : WPBun_AI_Builder_Design_Preview::url( $design ),
			'fonts'             => WPBun_AI_Builder_Admin_Look::fonts(),
			'shown'             => $colours['shown'],
			'own'               => $colours['own'],
			'pages'             => self::pages( $pages ),
			'sample'            => 'sample' === WPBun_AI_Builder_Admin_Plan::provider()->id(),
			'look_url'          => self::look_url(),
			'changes'           => self::changes(),
			'answers'           => self::answers( $brief ),
			'dialog_html'       => WPBun_AI_Builder_Admin_Views::dialog(),
		);

		echo WPBun_AI_Builder_Admin_Views::view( 'status', $view + self::online( $pages ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the view.
	}

	/**
	 * The colours of the site: whether they are the owner's own (`own`) and the ones shown (`shown`).
	 *
	 * @param WPBun_AI_Builder_Design|null $design The design in use.
	 */
	private static function colours( $design ): array {
		$stored  = get_option( WPBun_AI_Builder_Options::BRAND, null );
		$colours = null === $design ? array() : WPBun_AI_Builder_Admin_Plan::design_colours( $design );
		$own     = is_array( $stored ) && is_string( $stored['primary'] ?? null ) && '' !== $stored['primary'];
		// A reset to the design's colours stores the design's own two: that is "the design's colours" again.
		if ( $own && ( $colours['primary'] ?? '' ) === $stored['primary'] && ( $colours['accent'] ?? '' ) === (string) ( $stored['accent'] ?? ( $colours['accent'] ?? '' ) ) ) {
			$own = false;
		}
		$shown = $own ? array_filter( array( (string) $stored['primary'], (string) ( $stored['accent'] ?? '' ) ) ) : array_filter( $colours );

		return array(
			'own'   => $own,
			'shown' => $shown,
		);
	}

	/**
	 * Edit with AI on the home page, where the logo and the colours are changed; '' without it.
	 */
	private static function look_url(): string {
		if ( ! class_exists( 'WPBun_AI_Builder_Edit_Screen' ) ) {
			return '';
		}
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;

		return $front > 0 ? WPBun_AI_Builder_Edit_Screen::url( $front ) : add_query_arg( 'page', WPBun_AI_Builder_Edit_Screen::PAGE, admin_url( 'admin.php' ) );
	}

	/**
	 * Whether the website is online: `live`, the pages `online` of those `meant` to be, the titles the owner still has
	 * to `write`, and the sentence that says it (`state`).
	 *
	 * @param array $pages The built pages.
	 */
	private static function online( array $pages ): array {
		// Online or not: counted over the pages that are meant to go live (not the ones the owner still has to write).
		$meant  = array_values(
			array_filter(
				$pages,
				static function ( array $page ): bool {
					return ! $page['own_words'];
				}
			)
		);
		$online = count( array_keys( array_column( $meant, 'status' ), 'publish', true ) );
		$live   = WPBun_AI_Builder_Admin_Plan::is_live();
		$write  = array_column(
			array_filter(
				$pages,
				static function ( array $page ): bool {
					return $page['own_words'];
				}
			),
			'title'
		);
		$home   = (string) preg_replace( '#^https?://#', '', untrailingslashit( home_url( '/' ) ) );
		if ( $live && $online === count( $meant ) ) {
			/* translators: %s: the address of the site. */
			$state = sprintf( __( 'Your website is online at %s.', 'wpbun-ai-builder' ), $home );
		} elseif ( 0 === $online ) {
			$state = __( 'Your website is not online yet. The pages are drafts, so only you can see them.', 'wpbun-ai-builder' );
		} elseif ( $live ) {
			/* translators: 1: number of pages online, 2: number of pages. */
			$state = sprintf( __( '%1$s of %2$s pages are online. The others are not published.', 'wpbun-ai-builder' ), number_format_i18n( $online ), number_format_i18n( count( $meant ) ) );
		} else {
			/* translators: 1: number of pages online, 2: number of pages. */
			$state = sprintf( __( '%1$s of %2$s pages are published, but the home page is not the first page visitors see. Publish my website sets it.', 'wpbun-ai-builder' ), number_format_i18n( $online ), number_format_i18n( count( $meant ) ) );
		}

		return array(
			'live'   => $live,
			'online' => $online,
			'meant'  => count( $meant ),
			'write'  => $write,
			'state'  => $state,
		);
	}

	/**
	 * The built pages as the table shows them: each with the name of its status and, for a page this person may edit,
	 * the address of Edit with AI.
	 *
	 * @param array $pages The built pages.
	 */
	private static function pages( array $pages ): array {
		foreach ( $pages as $index => $page ) {
			$pages[ $index ]['status_name'] = self::status_name( $page['status'] );
			$pages[ $index ]['ai']          = '' !== $page['edit'] && current_user_can( 'edit_post', $page['id'] ) ? WPBun_AI_Builder_Edit_Screen::url( (int) $page['id'] ) : '';
		}

		return $pages;
	}

	/**
	 * The recent changes as the table shows them: what was done, when, whether it was undone, and its id.
	 */
	private static function changes(): array {
		$format  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$changes = array();
		foreach ( WPBun_AI_Builder_Handler::entries() as $entry ) {
			$what      = WPBun_AI_Builder_History_Labels::change_name( (string) ( $entry['do'] ?? '' ) );
			$detail    = self::change_detail( $entry );
			$changes[] = array(
				'what'   => '' === $detail ? $what : $what . ': ' . $detail,
				'when'   => (string) wp_date( $format, (int) ( $entry['at'] ?? 0 ) ),
				'undone' => ! empty( $entry['undone'] ),
				'id'     => (string) ( $entry['id'] ?? '' ),
			);
		}

		return $changes;
	}

	/**
	 * The sentence on whose answers the site was built from, or '' when no answers are kept.
	 *
	 * @param array $brief The stored brief.
	 */
	private static function answers( array $brief ): string {
		if ( array() === $brief || empty( $brief['name'] ) ) {
			return '';
		}

		/* translators: 1: business name, 2: kind of business. */
		return sprintf( __( 'Built from your answers for %1$s (%2$s).', 'wpbun-ai-builder' ), (string) $brief['name'], (string) ( $brief['business']['label'] ?? __( 'kind of business not given', 'wpbun-ai-builder' ) ) );
	}
	/**
	 * A page row's actions: Edit, Edit with AI, View (or Preview) and Build again as links on a wide screen, and
	 * the same in the app's ActionMenu on a narrow one, where four links would wrap.
	 *
	 * @param array $page A row of pages(): id, title, status, edit, ai, view.
	 */
	public static function page_actions( array $page ): string {
		$title = '<span class="sr-only"> ' . esc_html( $page['title'] ) . '</span>';
		$items = array();
		if ( '' !== $page['edit'] ) {
			$items[] = array( $page['edit'], __( 'Edit', 'wpbun-ai-builder' ), '' );
		}
		if ( '' !== $page['ai'] ) {
			$items[] = array( $page['ai'], __( 'Edit with AI', 'wpbun-ai-builder' ), ' data-edit-ai' );
		}
		if ( '' !== $page['view'] ) {
			$items[] = array( $page['view'], 'publish' === $page['status'] ? __( 'View', 'wpbun-ai-builder' ) : __( 'Preview', 'wpbun-ai-builder' ), '' );
		}
		$rebuild = ' data-rebuild="' . esc_attr( (string) $page['id'] ) . '" data-title="' . esc_attr( $page['title'] ) . '">' . esc_html__( 'Build again', 'wpbun-ai-builder' ) . $title . '</button>';
		$wide    = '';
		$menu    = '';
		foreach ( $items as $item ) {
			$wide .= '<a class="' . esc_attr( WPBun_AI_Builder_Ui::LINK ) . '" href="' . esc_url( $item[0] ) . '"' . $item[2] . '>' . esc_html( $item[1] ) . $title . '</a>';
			$menu .= '<a class="' . esc_attr( WPBun_AI_Builder_Ui::MENU_ITEM ) . '" href="' . esc_url( $item[0] ) . '">' . esc_html( $item[1] ) . $title . '</a>';
		}
		$wide .= '<button type="button" class="' . esc_attr( WPBun_AI_Builder_Ui::button_class( 'link' ) ) . '"' . $rebuild;
		$menu .= '<button type="button" class="' . esc_attr( WPBun_AI_Builder_Ui::MENU_ITEM ) . '"' . $rebuild;

		return '<div class="hidden items-center justify-end gap-x-4 whitespace-nowrap lg:flex">' . $wide . '</div>'
			. '<details class="relative flex justify-end lg:hidden" data-page-menu><summary class="' . esc_attr( WPBun_AI_Builder_Ui::MENU_TRIGGER ) . '" title="' . esc_attr__( 'More', 'wpbun-ai-builder' ) . '">' . WPBun_AI_Builder_Ui::icon( 'more' )
			. '<span class="sr-only">' . esc_html( sprintf( /* translators: %s: page title. */ __( 'Actions for %s', 'wpbun-ai-builder' ), $page['title'] ) ) . '</span></summary><div class="' . esc_attr( WPBun_AI_Builder_Ui::MENU_PANEL ) . '">' . $menu . '</div></details>';
	}
}
