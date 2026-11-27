<?php
/**
 * The contact form block, `wpbun/contact-form` (round 8, docs/wordpress-builder/round-8-contact-form.md).
 *
 * WordPress has no form block, so this is the plugin's one block of its own (docs/wordpress-builder/README.md,
 * section 2, point 4). It is dynamic: the page stores only `<!-- wp:wpbun/contact-form {settings} /-->` and the
 * form is drawn on every view, so the topics, the privacy link and the form token are always current. Without the
 * plugin the block draws nothing; the page's other sections stay.
 *
 * What the owner sets (block attributes, in the editor's sidebar; the words also by typing over them in the
 * preview of Edit with WPBun): the label of each field, the button's words, the message shown after sending, the
 * privacy line, which of email, phone, postcode or town and the topic show, and which of them are required. The
 * topics are the owner's own list, or else the site's services.
 *
 * Look: the plugin's stylesheet (assets/contact-form.css) draws the form from the design's tokens (`--color-ink`,
 * `--space-3`, `--radius-sm`...), with WordPress's presets and plain values behind them, so it fits any design. A
 * design can add its own classes to the parts through design.json `roles`: `form_card`, `form_field`, `form_label`,
 * `form_button`, `form_note`. The plugin never names a design's class.
 *
 * Sending: WPBun_AI_Builder_Contact_Form_Send. The messages: WPBun_AI_Builder_Contact_Messages.
 *
 * This class is the door: it registers the block and keeps every method, and hands on to the class that does the
 * work. WPBun_AI_Builder_Form_Settings (the attributes as the form uses them), WPBun_AI_Builder_Form_Choices (the
 * topics), WPBun_AI_Builder_Form_Locator (the forms of a post and of the site), WPBun_AI_Builder_Form_Renderer (the
 * form drawn, with the markup in views/form.php) and WPBun_AI_Builder_Form_Preview (the words typed over in the
 * preview). What a request remembers (how many forms it drew) is in WPBun_AI_Builder_Contact_Form_Memory.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The contact form block.
 */
final class WPBun_AI_Builder_Contact_Form {

	const NAME = 'wpbun/contact-form';

	/**
	 * The words of the form: attribute => most characters.
	 */
	const TEXTS = array(
		'nameLabel'    => 60,
		'emailLabel'   => 60,
		'phoneLabel'   => 60,
		'placeLabel'   => 60,
		'topicLabel'   => 80,
		'messageLabel' => 60,
		'submitLabel'  => 40,
		'successNote'  => 300,
		'privacyNote'  => 200,
		// The words beside the consent box, when the form shows one.
		'consentLabel' => 200,
	);

	/**
	 * The hints shown inside an empty field (the topic's stands in for "Choose one"): field => most characters. The
	 * attribute is the field and `Placeholder` (`emailPlaceholder`); empty shows none.
	 */
	const PLACEHOLDERS = array(
		'name'    => 80,
		'email'   => 80,
		'phone'   => 80,
		'place'   => 80,
		'topic'   => 80,
		'message' => 160,
	);

	/**
	 * The switches of the form: attribute => default.
	 */
	const SWITCHES = array(
		'showEmail'    => true,
		'showPhone'    => false,
		'showPlace'    => false,
		'showTopic'    => false,
		'requireEmail' => false,
		'requirePhone' => false,
		'requirePlace' => false,
		'requireTopic' => false,
		// A short form (a newsletter box, a call-back request) can leave the message out.
		'showMessage'  => true,
		// A box the visitor ticks to agree to be contacted; required when it shows.
		'showConsent'  => false,
	);

	/**
	 * Design roles: part of the form => role in design.json.
	 */
	const ROLES = array(
		'card'   => 'form_card',
		'field'  => 'form_field',
		'label'  => 'form_label',
		'button' => 'form_button',
		'note'   => 'form_note',
	);

	/**
	 * Add the hooks.
	 */
	public static function boot(): void {
		self::hand();
		add_action( 'init', array( __CLASS__, 'register' ) );
		WPBun_AI_Builder_Contact_Form_Send::boot();
		WPBun_AI_Builder_Contact_Messages::boot();
	}

	/**
	 * Hand the contact form to the folders below that ask for it: a build (whether the site has a form, for its
	 * privacy policy) and "Edit with AI" (the words of a form typed over in the preview). Called when the plugin is
	 * loaded, and again by boot(). Nothing is hooked and nothing is read here.
	 */
	public static function hand(): void {
		WPBun_AI_Builder_Build_Above::hand( 'contact_form', __CLASS__ );
		WPBun_AI_Builder_Edit_Above::hand( 'contact_form', __CLASS__ );
	}

	/**
	 * The words a form uses when the owner set none.
	 */
	public static function defaults(): array {
		return WPBun_AI_Builder_Form_Settings::defaults();
	}

	/**
	 * The block's attributes, for register_block_type.
	 */
	public static function attributes(): array {
		return WPBun_AI_Builder_Form_Settings::attributes();
	}

	/**
	 * Register the block, its stylesheet and its scripts.
	 */
	public static function register(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		$base = WPBun_AI_Builder_Assets::base();
		wp_register_style( 'wpbun-ai-builder-contact-form', $base . '/contact-form.css', array(), WPBUN_AI_BUILDER_VERSION );
		wp_register_script( 'wpbun-ai-builder-contact-form', $base . '/contact-form.js', array(), WPBUN_AI_BUILDER_VERSION, true );
		wp_register_script(
			'wpbun-ai-builder-contact-form-editor',
			$base . '/contact-form-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			WPBUN_AI_BUILDER_VERSION,
			true
		);
		wp_add_inline_script(
			'wpbun-ai-builder-contact-form-editor',
			'window.wpbunContactForm = ' . wp_json_encode(
				array(
					'defaults' => WPBun_AI_Builder_Form_Settings::defaults(),
					'limits'   => self::TEXTS,
					'hints'    => self::PLACEHOLDERS,
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);

		register_block_type(
			self::NAME,
			array(
				'api_version'         => 3,
				'title'               => __( 'Contact form', 'wpbun-ai-builder' ),
				'description'         => __( 'A form visitors send you a message with. Messages are emailed to you and kept under WPBun AI Builder > Submissions.', 'wpbun-ai-builder' ),
				'category'            => 'widgets',
				'icon'                => 'email',
				'keywords'            => array( 'contact', 'form', 'message', 'email' ),
				'attributes'          => WPBun_AI_Builder_Form_Settings::attributes(),
				'supports'            => array(
					'html'     => false,
					'multiple' => true,
					'reusable' => false,
				),
				'uses_context'        => array( 'postId' ),
				'render_callback'     => array( __CLASS__, 'render' ),
				'editor_script'       => 'wpbun-ai-builder-contact-form-editor',
				'style'               => 'wpbun-ai-builder-contact-form',
				'view_script_handles' => array( 'wpbun-ai-builder-contact-form' ),
			)
		);
	}

	/**
	 * The attributes as the form uses them: every text filled (the owner's words or the default), every switch a
	 * boolean, and the topics a clean list.
	 *
	 * @param mixed $attrs The block's attributes.
	 */
	public static function settings( $attrs ): array {
		return WPBun_AI_Builder_Form_Settings::settings( $attrs );
	}

	/**
	 * The fingerprint of a form's settings: a sent form is checked against the settings of the block it came from.
	 *
	 * @param array $attrs The block's attributes.
	 */
	public static function fingerprint( array $attrs ): string {
		return WPBun_AI_Builder_Form_Settings::fingerprint( $attrs );
	}

	/**
	 * The topics a visitor can pick: the owner's list, or else the site's services. Empty when there are none.
	 *
	 * @param array $settings What settings() gave.
	 * @return string[]
	 */
	public static function topics( array $settings ): array {
		return WPBun_AI_Builder_Form_Choices::topics( $settings );
	}

	/**
	 * The site's services: the list the owner typed when the site was built, or the published pages under the
	 * page with the address `services`.
	 *
	 * @return string[]
	 */
	public static function services(): array {
		return WPBun_AI_Builder_Form_Choices::services();
	}

	/**
	 * Find the attributes of a form on a post by the fingerprint of its settings.
	 *
	 * @param int    $post_id     The post.
	 * @param string $fingerprint What fingerprint() gave when the form was drawn.
	 * @return array|null The attributes; null when the post holds no such form.
	 */
	public static function find( int $post_id, string $fingerprint ): ?array {
		return WPBun_AI_Builder_Form_Locator::find( $post_id, $fingerprint );
	}

	/**
	 * Every contact form block in a list of parsed blocks, inner blocks included.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array[]
	 */
	public static function blocks( array $blocks ): array {
		return WPBun_AI_Builder_Form_Locator::blocks( $blocks );
	}

	/**
	 * Whether the site has a contact form: a page, post or template part that holds the block, or a pattern of the
	 * active design that draws it.
	 */
	public static function on_site(): bool {
		return WPBun_AI_Builder_Form_Locator::on_site();
	}

	/**
	 * Draw the form.
	 *
	 * @param array    $attrs   The block's attributes.
	 * @param string   $content Nothing: the block has no inner content.
	 * @param WP_Block $block   The block.
	 */
	public static function render( $attrs, $content = '', $block = null ): string {
		return WPBun_AI_Builder_Form_Renderer::render( $attrs, $content, $block );
	}

	/**
	 * The switches of a form, for the preview's settings panel.
	 *
	 * @param array $settings What settings() gave.
	 */
	public static function switches( array $settings ): array {
		return WPBun_AI_Builder_Form_Settings::switches( $settings );
	}

	/**
	 * A text of a form typed over in the preview (WPBun_AI_Builder_Edit_Inline::save, refs `<block ref>#<attribute>`).
	 *
	 * @param array  $block The parsed block.
	 * @param string $name  The attribute.
	 * @param string $html  What was typed.
	 * @param string $was   The fingerprint of the words that were typed over.
	 * @return array|WP_Error|null `block` (the changed block, or null when nothing changed), `html`, `change`; null
	 *                             when the ref does not name a text of a form, or the words changed meanwhile.
	 */
	public static function inline_edit( array $block, string $name, string $html, string $was ) {
		return WPBun_AI_Builder_Form_Preview::inline_edit( $block, $name, $html, $was );
	}
}
