<?php
/**
 * Every name the plugin stores something under: its options, its transients, the user meta, and the post types
 * that are its own records. One list, so nothing the plugin stores is forgotten (the upgrade, the transfer, the
 * transients uninstall.php removes). Deleting the plugin keeps the rest.
 *
 * A class that keeps an option still names it with a constant of its own (WPBun_AI_Builder_Settings::OPTION);
 * wordpress/tests/audit-1.php checks that each of those names is on this list. The pages, the menu, the header and
 * footer, the global styles and the media are the site's content and are not here; the names of the post meta the
 * builder puts on them are (META_*), so they are kept in one place, and nothing removes them.
 *
 * No WordPress function is called, so the class loads in a plain PHP test and in uninstall.php.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The names of what the plugin stores.
 */
final class WPBun_AI_Builder_Options {

	// Options.
	const DESIGN        = 'wpbun_ai_builder_design';
	const BRAND         = 'wpbun_ai_builder_brand';
	const LOOK          = 'wpbun_ai_builder_look';
	const SITE          = 'wpbun_ai_builder_site';
	const LOG           = 'wpbun_ai_builder_log';
	const PARTS         = 'wpbun_ai_builder_parts';
	const PART_OPTIONS  = 'wpbun_ai_builder_part_options';
	const BRIEF         = 'wpbun_ai_builder_brief';
	const TURNS         = 'wpbun_ai_builder_turns';
	const HISTORY_PINS  = 'wpbun_ai_builder_history_pins';
	const CONNECTION    = 'wpbun_ai_builder_connection';
	const AI_KEY        = 'wpbun_ai_builder_ai_key';
	// The free plugin's AI without a WPBun account: the owner's Claude key, encrypted on this site, and the site id
	// and key WPBun gave when the owner saved it (WPBun_AI_Builder_Own_Key, WPBun_AI_Builder_Free_Site).
	const OWN_KEY       = 'wpbun_ai_builder_own_key';
	const FREE_SITE     = 'wpbun_ai_builder_free_site';
	const AI_LOGOS      = 'wpbun_ai_builder_ai_logos';
	const SEO           = 'wpbun_ai_builder_seo';
	const SEO_REDIRECTS = 'wpbun_ai_builder_seo_redirects';
	const SEO_RULES     = 'wpbun_ai_builder_seo_rules';
	const SEO_HITS      = 'wpbun_ai_builder_seo_hits';
	const SEO_404       = 'wpbun_ai_builder_seo_404';
	const DYNAMIC       = 'wpbun_ai_builder_dynamic';
	const TYPES         = 'wpbun_ai_builder_types';
	const TYPES_RULES   = 'wpbun_ai_builder_types_rules';
	const SETUP         = 'wpbun_ai_builder_setup';
	const CATALOGUE_URL = 'wpbun_ai_builder_catalogue_url';
	const AI_COPY       = 'wpbun_ai_builder_ai_copy';
	const REFERENCE     = 'wpbun_ai_builder_reference';
	const WEBSITE       = 'wpbun_ai_builder_website';
	// Round 11, the site clone: where its files are, its fonts and the styles of its header and footer.
	const SITE_CLONE    = 'wpbun_ai_builder_clone';
	const TEMPLATES     = 'wpbun_ai_builder_templates';
	const FORM          = 'wpbun_ai_builder_form';
	const FORM_MAIL     = 'wpbun_ai_builder_form_mail';
	const SETTINGS      = 'wpbun_ai_builder_settings';
	// Round 12, Connect Claude (MCP): the apps that registered, the approved connections, the hashes of their
	// tokens, and the list of what they did. None is read by an ordinary request.
	const MCP_CLIENTS     = 'wpbun_ai_builder_mcp_clients';
	const MCP_CONNECTIONS = 'wpbun_ai_builder_mcp_connections';
	const MCP_TOKENS      = 'wpbun_ai_builder_mcp_tokens';
	const MCP_LOG         = 'wpbun_ai_builder_mcp_log';
	// The number of the last step of WPBun_AI_Builder_Upgrade this site has been through.
	const SCHEMA        = 'wpbun_ai_builder_schema';

	// Options of the add-ons (includes/addons/): what was installed, the catalogue, the pages, the sync flag, the copy.
	const ADDONS          = 'wpbun_ai_builder_addons';
	const ADDON_CATALOGUE = 'wpbun_ai_builder_addon_catalogue';
	const ADDON_PAGES     = 'wpbun_ai_builder_addon_pages';
	const ADDONS_SYNC     = 'wpbun_ai_builder_addons_sync';
	const ADDON_COPY      = 'wpbun_ai_builder_addon_copy';

	// Site transfer (includes/transfer/): what the last import changed, so "Undo import" can put it back.
	const TRANSFER_UNDO = 'wpbun_ai_builder_transfer_undo';

	// Transients.
	const TEMPLATE_UPDATES     = 'wpbun_ai_builder_template_updates';
	const TEMPLATE_RESTORE     = 'wpbun_ai_builder_template_restore';
	const TEMPLATE_RESTORE_WHY = 'wpbun_ai_builder_template_restore_why';
	const SETUP_REDIRECT       = 'wpbun_ai_builder_setup_redirect';
	const ADDON_FAILED         = 'wpbun_ai_builder_addon_catalogue_failed';

	// User meta.
	const USER_WIZARD = 'wpbun_ai_builder_wizard';
	const USER_NOTICE = 'wpbun_ai_builder_setup_notice';
	const USER_THEME  = 'wpbun_edit_ai_theme';
	// The "Get Free WPBun Pro" notice on the Plugins screen after activation: `show`, or `dismissed` for good.
	const USER_PRO_NOTICE = 'wpbun_ai_builder_pro_notice';

	// Post meta the builder puts on the pages and media it made (WPBun_AI_Builder_Plugin::META_* says what each
	// holds). They belong to the site's content and stay with it.
	const META_PAGE        = '_wpbun_ai_builder';
	const META_HASH        = '_wpbun_ai_builder_hash';
	const META_SENT        = '_wpbun_ai_builder_sent';
	const META_PLACEHOLDER = '_wpbun_ai_builder_placeholder';
	const META_MARK        = '_wpbun_ai_builder_mark';
	const META_PHOTO       = '_wpbun_ai_builder_photo';

	// Post meta of the SEO tools on a page, a post or an entry: the ten fields (WPBun_AI_Builder_Seo_Fields::FIELDS
	// says what each holds), the place an area page is about, and what the builder filled in by itself
	// (WPBun_AI_Builder_Seo_Suggest). They stay with the page.
	const META_SEO_TITLE          = '_wpbun_seo_title';
	const META_SEO_DESCRIPTION    = '_wpbun_seo_description';
	const META_SEO_CANONICAL      = '_wpbun_seo_canonical';
	const META_SEO_NOINDEX        = '_wpbun_seo_noindex';
	const META_SEO_NOFOLLOW       = '_wpbun_seo_nofollow';
	const META_SEO_OG_TITLE       = '_wpbun_seo_og_title';
	const META_SEO_OG_DESCRIPTION = '_wpbun_seo_og_description';
	const META_SEO_OG_IMAGE       = '_wpbun_seo_og_image';
	const META_SEO_FOCUS          = '_wpbun_seo_focus';
	const META_SEO_SCHEMA         = '_wpbun_seo_schema';
	const META_SEO_AREA           = '_wpbun_seo_area';
	const META_SEO_FILLED         = '_wpbun_seo_filled';
	const META_SEO_AUTO           = '_wpbun_seo_auto';

	// Post types that hold the plugin's own records, never the site's content.
	const POSTS_VERSION = 'wpbun_ai_version';
	const POSTS_MESSAGE = 'wpbun_message';

	// Popups (round 12): the site's content, kept like pages, never removed by the uninstaller. A popup is a post of
	// this type; its settings (kind, triggers, where it shows) are one meta field, its numbers another.
	const POSTS_POPUP        = 'wpbun_popup';
	const META_POPUP         = '_wpbun_popup';
	const META_POPUP_NUMBERS = '_wpbun_popup_numbers';

	/**
	 * Everything the plugin stores, in the order it is removed. Each row is a kind and a name:
	 *
	 *   option     an option
	 *   transient  a transient
	 *   user_meta  a meta key of every user
	 *   posts      every post of a type of the plugin's own; a third value lists the statuses, without it: any
	 *   types      the content types the owner defined: removed only when none of them has an entry left
	 *
	 * The settings come last: they hold the switch that allows the removal.
	 *
	 * @return array[]
	 */
	public static function stored(): array {
		return array_merge( self::stored_site(), self::stored_setup(), self::stored_form_and_addons() );
	}

	/**
	 * The site as the builder and Edit with AI keep it.
	 *
	 * @return array[]
	 */
	private static function stored_site(): array {
		return array(
			array( 'option', self::DESIGN ),
			array( 'option', self::BRAND ),
			// Round 9: the look of a site started from a design. Its colours stay in the global styles, with the site.
			array( 'option', self::LOOK ),
			array( 'option', self::SITE ),
			array( 'option', self::LOG ),
			array( 'option', self::PARTS ),
			// The header and footer options (logo width, footer logo, sticky header, top bar).
			array( 'option', self::PART_OPTIONS ),
			array( 'option', self::BRIEF ),
			array( 'option', self::TURNS ),
			array( 'option', self::HISTORY_PINS ),
			// The version history of Edit with AI: its own records only. The pages' WordPress revisions stay.
			array( 'posts', self::POSTS_VERSION ),
			array( 'option', self::CONNECTION ),
			// The state of the owner's own Claude key (only a masked hint; the key itself is at WPBun).
			array( 'option', self::AI_KEY ),
			// Without a WPBun account: the owner's Claude key (encrypted) and this site's registration at WPBun.
			array( 'option', self::OWN_KEY ),
			array( 'option', self::FREE_SITE ),
			// The logos WPBun designed in the setup wizard (round 7), kept so a step back does not pay again.
			array( 'option', self::AI_LOGOS ),
			// SEO: the site-wide settings and the list of old addresses. The fields of each page stay with the page.
			array( 'option', self::SEO ),
			array( 'option', self::SEO_REDIRECTS ),
			// The owner's own redirects, how often each was used, and the addresses not found (no visitor data).
			array( 'option', self::SEO_RULES ),
			array( 'option', self::SEO_HITS ),
			array( 'option', self::SEO_404 ),
			// Round 5: the blog's and search's choices, and the content types (kept while any entry exists).
			array( 'option', self::DYNAMIC ),
			array( 'option', self::TYPES_RULES ),
			array( 'types', self::TYPES ),
		);
	}

	/**
	 * The setup wizard and the templates.
	 *
	 * @return array[]
	 */
	private static function stored_setup(): array {
		return array(
			// Round 5, the setup wizard: whether it opened after activation, the catalogue address and the kept
			// list, and each person's answers and hidden notice.
			array( 'option', self::SETUP ),
			array( 'option', self::CATALOGUE_URL ),
			// Audit 1: the copy WPBun wrote for the setup, the list of installed templates and their update and
			// restore notes. The catalogue pages are transients that expire by themselves (wpbun_ai_builder_tpl_*);
			// the design files under uploads/wpbun-designs stay, as the photos do.
			array( 'option', self::AI_COPY ),
			array( 'option', self::REFERENCE ),
			array( 'option', self::WEBSITE ),
			// Round 11: what the site keeps of a clone. The pages and the pictures stay, as with every build.
			array( 'option', self::SITE_CLONE ),
			array( 'transient', 'wpbun_ai_builder_clone_page' ),
			array( 'option', self::TEMPLATES ),
			// Round 12, Connect Claude: registered apps, connections, token hashes and the list of tool calls. The
			// sign-in codes and the counters are transients that expire within the hour.
			array( 'option', self::MCP_CLIENTS ),
			array( 'option', self::MCP_CONNECTIONS ),
			array( 'option', self::MCP_TOKENS ),
			array( 'option', self::MCP_LOG ),
			array( 'transient', self::TEMPLATE_UPDATES ),
			array( 'transient', self::TEMPLATE_RESTORE ),
			array( 'transient', self::TEMPLATE_RESTORE_WHY ),
			array( 'transient', self::SETUP_REDIRECT ),
			array( 'user_meta', self::USER_WIZARD ),
			array( 'user_meta', self::USER_NOTICE ),
			// Edit with AI: the theme each person chose for the screen, nothing else of the users.
			array( 'user_meta', self::USER_THEME ),
			// Whether this person closed the "Get Free WPBun Pro" notice of the Plugins screen.
			array( 'user_meta', self::USER_PRO_NOTICE ),
			// Which steps of WPBun_AI_Builder_Upgrade this site has been through.
			array( 'option', self::SCHEMA ),
		);
	}

	/**
	 * The contact form, the add-ons, and the settings.
	 *
	 * @return array[]
	 */
	private static function stored_form_and_addons(): array {
		return array(
			// Round 8, the contact form: the messages it kept (personal data of visitors), where they are emailed,
			// the note of a failed email. The limit per visitor address and the answers for forms sent without
			// JavaScript are transients that expire within an hour.
			array( 'posts', self::POSTS_MESSAGE, array( 'private', 'publish', 'draft', 'pending', 'future', 'trash' ) ),
			array( 'option', self::FORM ),
			array( 'option', self::FORM_MAIL ),
			// Add-ons: which ones this plugin installed, WPBun's list as last read, the pages it gave the site (the
			// pages themselves stay) and the texts of the add-ons' slots. Each add-on removes its own settings.
			array( 'option', self::ADDONS ),
			array( 'option', self::ADDON_CATALOGUE ),
			array( 'option', self::ADDON_PAGES ),
			array( 'option', self::ADDONS_SYNC ),
			array( 'option', self::ADDON_COPY ),
			array( 'transient', self::ADDON_FAILED ),
			// Site transfer: the record of the last import, for "Undo import" (the job files under
			// uploads/wpbun-transfer are removed by the plugin itself within a day).
			array( 'option', self::TRANSFER_UNDO ),
			// The Settings screen's own preferences, the switch that allows the removal among them: last.
			array( 'option', self::SETTINGS ),
		);
	}

	/**
	 * The options WordPress loads with every request (autoload on): the small ones a page view reads. A page of the
	 * site reads the design, the look, the site's facts, the SEO and blog settings and the content types; a signed-in
	 * one the preferences too. Kept out of autoload, each costs a query of its own on every request.
	 *
	 * @return string[]
	 */
	public static function autoloaded(): array {
		return array( self::SCHEMA, self::DESIGN, self::BRAND, self::LOOK, self::SITE, self::PART_OPTIONS, self::SEO, self::DYNAMIC, self::TYPES, self::TYPES_RULES, self::TEMPLATES, self::SETTINGS, self::SITE_CLONE );
	}

	/**
	 * The options kept out of autoload: large, or read by one screen or one request only (the undo log, the turns
	 * and pins of the history, the brief, the copy and logos WPBun made, the old addresses, the connection).
	 * An option on neither list is left the way it was stored.
	 *
	 * @return string[]
	 */
	public static function not_autoloaded(): array {
		return array( self::LOG, self::PARTS, self::BRIEF, self::TURNS, self::HISTORY_PINS, self::CONNECTION, self::AI_KEY, self::OWN_KEY, self::FREE_SITE, self::AI_LOGOS, self::SEO_REDIRECTS, self::SEO_RULES, self::SEO_HITS, self::SEO_404, self::AI_COPY, self::REFERENCE, self::WEBSITE, self::ADDON_CATALOGUE, self::MCP_CLIENTS, self::MCP_CONNECTIONS, self::MCP_TOKENS, self::MCP_LOG, self::TRANSFER_UNDO );
	}

	/**
	 * The names of one kind.
	 *
	 * @param string $kind `option`, `transient`, `user_meta`, `posts` or `types`.
	 * @return string[]
	 */
	public static function names( string $kind ): array {
		$out = array();
		foreach ( self::stored() as $row ) {
			if ( $kind === $row[0] ) {
				$out[] = $row[1];
			}
		}

		return $out;
	}
}
