<?php
/**
 * Sending the contact form (round 8, docs/wordpress-builder/round-8-contact-form.md).
 *
 * Two ways in, one handling:
 *   - `POST /wp-json/wpbun-ai-builder/v1/contact-form`: the form's script sends it with fetch and shows the answer
 *     in place (JSON: `ok`, `message`, `errors` field => sentence, `token` when a new one is needed);
 *   - `POST /wp-admin/admin-post.php` with `action=wpbun_contact_form`: the same form without JavaScript. The
 *     visitor is sent back to the page with `?wpbun_form=<id>`, and the form draws the success, or the errors with
 *     what was typed (kept 10 minutes in a transient).
 *
 * A message that passes the checks (WPBun_AI_Builder_Contact_Form_Check) is stored first, as a private post of the
 * type `wpbun_message` (WPBun_AI_Builder_Contact_Messages), then emailed with wp_mail to the site's contact email.
 * When the email fails, the visitor still sees the success (the message is kept) and the owner sees a notice in
 * wp-admin that this site cannot send email yet.
 *
 * Per visitor address: at most RATE messages an hour. The address itself is never stored, only a keyed hash in
 * a transient that expires.
 *
 * This class is the door: it adds the hooks and keeps every method, and hands on to the class that does the work.
 * WPBun_AI_Builder_Form_Rest (the routes, the two ways in and what the page is told), WPBun_AI_Builder_Form_Submission
 * (check, store and send one form), WPBun_AI_Builder_Form_Rate_Limit (the limit per address),
 * WPBun_AI_Builder_Form_Mailer (the email) and WPBun_AI_Builder_Form_Switches (the preview's "Form fields" panel).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact form sending.
 */
final class WPBun_AI_Builder_Contact_Form_Send {

	const ACTION = 'wpbun_contact_form';

	const RETURN_ARG = 'wpbun_form';

	/**
	 * Messages one visitor address may send in an hour.
	 */
	const RATE = 5;

	/**
	 * The owner's choices: `to` (the address messages go to; empty: the site's contact email).
	 */
	const OPTION = WPBun_AI_Builder_Options::FORM;

	/**
	 * The last email that could not be sent: `at` (time), `to`. Gone after the next email that is sent.
	 */
	const OPTION_FAILED = WPBun_AI_Builder_Options::FORM_MAIL;

	/**
	 * The class of a folder above this one that the form works with: the plugin's REST routes, whose namespace the
	 * form's own routes share. The classes of this folder ask WPBun_AI_Builder_Contact_Form_Above for it and do not
	 * name it. The table is empty: the class is handed over when the plugin is loaded.
	 */
	const ABOVE = array();

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		// A form sent without JavaScript goes to admin-post.php, which is wp-admin.
		if ( is_admin() ) {
			add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'post' ) );
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'post' ) );
		}
	}

	/**
	 * The site's secret for form tokens.
	 */
	public static function secret(): string {
		return WPBun_AI_Builder_Form_Submission::secret();
	}

	/**
	 * The REST routes: send, a new token, and the switches of a form saved from the preview.
	 */
	public static function routes(): void {
		WPBun_AI_Builder_Form_Rest::routes();
	}

	/**
	 * A new token for a form whose page was drawn long ago.
	 *
	 * @param WP_REST_Request $request The request.
	 */
	public static function fresh_token( $request ) {
		return WPBun_AI_Builder_Form_Rest::fresh_token( $request );
	}

	/**
	 * The form sent by the script.
	 *
	 * @param WP_REST_Request $request The request.
	 */
	public static function rest( $request ) {
		return WPBun_AI_Builder_Form_Rest::rest( $request );
	}

	/**
	 * The form sent without JavaScript: handle it, keep the answer for the page, go back to the page.
	 */
	public static function post(): void {
		WPBun_AI_Builder_Form_Rest::post();
	}

	/**
	 * What a form sent without JavaScript left for the page it came back to, when it is this form.
	 *
	 * @param string $form The form's id.
	 */
	public static function returned( string $form ): array {
		return WPBun_AI_Builder_Form_Rest::returned( $form );
	}

	/**
	 * Check, store and send one form.
	 *
	 * @param array $raw The posted fields, unslashed.
	 * @return array `ok`, `message`, `errors`, `values`, `problem`, `token` (a new one, or ''), `form`, `stored` (post
	 *               id or 0), `mailed` (bool).
	 */
	public static function handle( array $raw ): array {
		return WPBun_AI_Builder_Form_Submission::handle( $raw );
	}

	/**
	 * Where messages go: the owner's choice on the Messages screen, else the email of the brief, else the email of
	 * the site's details, else the site's admin email.
	 */
	public static function recipient(): string {
		return WPBun_AI_Builder_Form_Mailer::recipient();
	}

	/**
	 * Email one message to the owner.
	 *
	 * @param array $values  The clean values.
	 * @param int   $post_id Where the form was.
	 * @param int   $stored  The stored message, or 0.
	 */
	public static function mail( array $values, int $post_id, int $stored ): bool {
		return WPBun_AI_Builder_Form_Mailer::mail( $values, $post_id, $stored );
	}

	/**
	 * The script and stylesheet of the preview's "Form settings" panel. Only for the preview of Edit with WPBun.
	 */
	public static function preview_assets(): void {
		WPBun_AI_Builder_Form_Switches::preview_assets();
	}

	/**
	 * The preview's "Form fields" panel saves which fields a form shows and requires: one version of the history.
	 *
	 * @param WP_REST_Request $request The request: `post`, `ref` (the block's ref in the preview), `was` (the
	 *                                 switches as they were, JSON), `switches`.
	 */
	public static function save_switches( $request ) {
		return WPBun_AI_Builder_Form_Switches::save( $request );
	}
}
