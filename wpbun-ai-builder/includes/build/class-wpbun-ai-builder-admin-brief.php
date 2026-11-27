<?php
/**
 * What the customer typed on the "Build with AI" screen: the business, the contact details, the design, the logo
 * and the colours. Checked here with the same rules as WPBun's own Create step (resources/js/Components/Builder/
 * briefLogic.js and brandLogic.js), so the two flows accept and refuse the same things.
 *
 * The lists (kinds of business, languages, countries, social networks, length limits) are not written here: they
 * are read from assets/data/admin-brief-data.json, which wordpress/tools/sync-brief-data.php writes from the app's
 * source.
 *
 * This class is the door: every method hands on to the class that does the work. WPBun_AI_Builder_Brief_Data reads
 * the lists, _Brief_Cleaner checks what was posted (_Brief_Business the kind of business, _Brief_Brand the logo and
 * colours, _Brief_Social the links, _Brief_Validators the single rules), and _Brief_Store keeps the checked brief.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The brief of the wp-admin flow.
 */
final class WPBun_AI_Builder_Admin_Brief {

	/**
	 * Where the last checked brief is kept, so each build step can be made from it on the server. The browser
	 * never sends an instruction, only the name of the step to run.
	 */
	const OPTION = WPBun_AI_Builder_Options::BRIEF;

	/**
	 * A link that is none of the known networks.
	 */
	const OTHER_NETWORK = WPBun_AI_Builder_Brief_Social::OTHER_NETWORK;

	/**
	 * The lists of assets/admin-brief-data.json.
	 */
	public static function data(): array {
		return WPBun_AI_Builder_Brief_Data::data();
	}

	/**
	 * One limit of the lists (name_max, other_max, description_max, social_max).
	 *
	 * @param string $name The limit.
	 */
	public static function limit( string $name ): int {
		return WPBun_AI_Builder_Brief_Data::limit( $name );
	}

	/**
	 * A row of a list by one of its fields, or null.
	 *
	 * @param string $list  kinds, types, languages or networks.
	 * @param string $field The field to match.
	 * @param string $value The value looked for.
	 * @return array|null
	 */
	public static function find( string $list, string $field, string $value ) {
		return WPBun_AI_Builder_Brief_Data::find( $list, $field, $value );
	}

	/**
	 * The languages for the select: the default one first, the rest A to Z by their English name.
	 *
	 * @return array[] Each: code, label.
	 */
	public static function language_options(): array {
		return WPBun_AI_Builder_Brief_Data::language_options();
	}

	/**
	 * The kinds of business for the search behind the last pill ("Other…"), each one once.
	 *
	 * The long list of types repeats some of the pills in other words ("Gym" next to the pill "Gym or fitness
	 * studio", "Bakery" next to "Café or bakery"). Such a type is left out here, and its label becomes a search word
	 * of the pill that stands in for it, so typing "bakery" still finds the pill. What is left is sorted A to Z.
	 * The JSON itself is the app's list and is not changed.
	 *
	 * @return array[] Each: label, type (a type of the long list, or ''), kind (a pill's key, or ''), also (other
	 *                 labels this row answers to). The types come first, A to Z; then the pills, in their order.
	 */
	public static function business_options(): array {
		return WPBun_AI_Builder_Brief_Data::business_options();
	}

	/**
	 * The pill that stands in for a type of the long list, or '' when the type is a kind of its own.
	 *
	 * A pill stands in when the two labels share a name ("Café or coffee shop" and "Café or bakery"; "Bakery" and
	 * "Café or bakery"), or when the type is the pill's own type and one name holds the other ("Medical clinic"
	 * and "Clinic or health practice"). "Online business" is the type of the pill "Directory or listings" but
	 * shares no name with it, so it stays in the list.
	 *
	 * @param array $type A row of `types`.
	 */
	public static function business_stand_in( array $type ): string {
		return WPBun_AI_Builder_Brief_Data::business_stand_in( $type );
	}

	/**
	 * The stored brief, or an empty array when nothing was built from this screen yet.
	 */
	public static function stored(): array {
		return WPBun_AI_Builder_Brief_Store::stored();
	}

	/**
	 * Keep a checked brief.
	 *
	 * @param array $brief What clean() returned as `brief`.
	 */
	public static function store( array $brief ): void {
		WPBun_AI_Builder_Brief_Store::store( $brief );
	}

	/**
	 * Check the whole form.
	 *
	 * @param array $raw The posted fields, already unslashed. Nothing in it is trusted.
	 * @return array `brief` (clean values) and `errors` (field name => one plain sentence). No errors = usable.
	 */
	public static function clean( array $raw ): array {
		return WPBun_AI_Builder_Brief_Cleaner::clean( $raw );
	}

	/**
	 * The services the owner typed: separated by commas or lines, each once, at most eight of at most 60 characters.
	 *
	 * @param mixed $raw    What was posted.
	 * @param array $errors Errors so far; added to.
	 * @return string[]
	 */
	public static function clean_services( $raw, array &$errors ): array {
		return WPBun_AI_Builder_Brief_Cleaner::clean_services( $raw, $errors );
	}

	/**
	 * The pages to leave out of the build: slugs of the design's plan, without the home page and the contact page,
	 * which every website keeps.
	 *
	 * @param mixed  $raw    What was posted (a list of slugs).
	 * @param string $design The picked design.
	 * @return string[]
	 */
	public static function clean_pages_off( $raw, string $design ): array {
		return WPBun_AI_Builder_Brief_Cleaner::clean_pages_off( $raw, $design );
	}

	/**
	 * Whether a page is always built: the contact page (the home page is always built too, as the front page).
	 *
	 * @param string $slug The page's address.
	 */
	public static function page_locked( string $slug ): bool {
		return WPBun_AI_Builder_Brief_Cleaner::page_locked( $slug );
	}

	/**
	 * The logo and the colours. Also used on its own when they are changed after the build.
	 *
	 * @param array $raw    The posted fields.
	 * @param array $errors Errors so far; added to.
	 * @return array logo_mode (none, upload, generated), logo_id, colour_mode (design, own), primary, accent.
	 */
	public static function clean_brand( array $raw, array &$errors ): array {
		return WPBun_AI_Builder_Brief_Brand::clean_brand( $raw, $errors );
	}

	/**
	 * The logo and colours the site has right now, in clean_brand()'s shape. The flow and the overview start from
	 * this, not from the stored answers, so a change that was undone (or made in the Site Editor, or by WPBun) is
	 * what the fields show and what a second build keeps. Before the first build there is nothing on the site to
	 * read, so the stored answers stand.
	 *
	 * @param array $brief The stored brief.
	 * @return array logo_mode, logo_id, mark (the signature of a logo made from the initials, or ''), colour_mode,
	 *               primary, accent.
	 */
	public static function current_brand( array $brief ): array {
		return WPBun_AI_Builder_Brief_Brand::current_brand( $brief );
	}

	/**
	 * What a logo made from the initials was drawn from (`KS|#1a6fe0|square`), or '' for any other picture.
	 *
	 * @param int $attachment_id A picture of the media library.
	 */
	public static function mark_of( int $attachment_id ): string {
		return WPBun_AI_Builder_Brief_Brand::mark_of( $attachment_id );
	}

	/**
	 * A mark's signature when it has the right shape (initials, colour, shape), else null.
	 *
	 * @param string $value What was sent or stored.
	 * @return string|null
	 */
	public static function mark_signature( string $value ) {
		return WPBun_AI_Builder_Brief_Brand::mark_signature( $value );
	}

	/**
	 * `#1a2b3c` from `#1A2B3C`, `1a2b3c` or `#abc`; null for anything else.
	 *
	 * @param string $value What was typed.
	 * @return string|null
	 */
	public static function hex( string $value ) {
		return WPBun_AI_Builder_Brief_Validators::hex( $value );
	}

	/**
	 * Why an email address cannot be used, or null. Empty is fine.
	 *
	 * @param string $email The address.
	 * @return string|null
	 */
	public static function email_error( string $email ) {
		return WPBun_AI_Builder_Brief_Validators::email_error( $email );
	}

	/**
	 * Why a phone number cannot be used, or null. It is kept as typed: only its characters and length are checked
	 * (5 to 15 digits, an extension allowed).
	 *
	 * @param string $phone The number.
	 * @return string|null
	 */
	public static function phone_error( string $phone ) {
		return WPBun_AI_Builder_Brief_Validators::phone_error( $phone );
	}

	/**
	 * The network an address belongs to: a key of the networks list, `website` for any other address, '' for none.
	 *
	 * @param string $url The address.
	 */
	public static function detect_network( string $url ): string {
		return WPBun_AI_Builder_Brief_Social::detect_network( $url );
	}

	/**
	 * What the customer typed for one profile, made into a full address: "instagram.com/joes" gets https:// in
	 * front; with a network picked, a bare name ("joes" or "@joes") becomes that network's address; anything else
	 * stays as typed, for link_error() to explain.
	 *
	 * @param string $value   What was typed.
	 * @param string $network The picked network, or ''.
	 */
	public static function complete_link( string $value, string $network = '' ): string {
		return WPBun_AI_Builder_Brief_Social::complete_link( $value, $network );
	}

	/**
	 * Why an address cannot be used, or null. An empty one is fine: the row is left out.
	 *
	 * @param string $url The completed address.
	 * @return string|null
	 */
	public static function link_error( string $url ) {
		return WPBun_AI_Builder_Brief_Social::link_error( $url );
	}
}
