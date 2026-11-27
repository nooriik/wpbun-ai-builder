<?php
/**
 * Drawing the contact form. This class works out what the form shows (the fields, what came back from a form sent
 * without JavaScript, the words marked for the preview, the classes of the design) and hands it as one array to the
 * view, views/form.php, which holds the markup and nothing else.
 *
 * Look: the plugin's stylesheet draws the form from the design's tokens. A design can add its own classes to the
 * parts through design.json `roles` (WPBun_AI_Builder_Contact_Form::ROLES). The plugin never names a design's class.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The contact form, drawn.
 */
final class WPBun_AI_Builder_Form_Renderer {

	/**
	 * The fields in the order they are drawn.
	 */
	const ORDER = array( 'name', 'email', 'phone', 'place', 'topic', 'message', 'consent' );

	/**
	 * The one-line fields: field => type and autocomplete of its input.
	 */
	const INPUTS = array(
		'name'  => array( 'text', 'name' ),
		'email' => array( 'email', 'email' ),
		'phone' => array( 'tel', 'tel' ),
		'place' => array( 'text', 'postal-code' ),
	);

	/**
	 * A view of this folder, drawn with what it is given.
	 *
	 * @param string $name The file in views/, without `.php`.
	 * @param array  $view What the view shows; the file reads nothing else.
	 * @throws Throwable What the view threw, after its output was thrown away.
	 */
	public static function view( string $name, array $view ): string {
		ob_start();
		try {
			require __DIR__ . '/views/' . $name . '.php';
		} catch ( Throwable $e ) {
			ob_end_clean();
			throw $e;
		}

		return (string) ob_get_clean();
	}

	/**
	 * The classes the active design gives a part of the form, as one string ('' when none).
	 *
	 * @param string $part A key of WPBun_AI_Builder_Contact_Form::ROLES.
	 */
	private static function role( string $part ): string {
		$design = WPBun_AI_Builder_Plugin::active_design();

		return null === $design ? '' : implode( ' ', $design->role_classes( WPBun_AI_Builder_Contact_Form::ROLES[ $part ] ) );
	}

	/**
	 * The address the visitor comes back to after sending without JavaScript: the page they are on.
	 */
	private static function back_url(): string {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked by wp_validate_redirect when used.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return home_url( '/' );
		}
		$uri = (string) remove_query_arg( array( WPBun_AI_Builder_Contact_Form_Send::RETURN_ARG, 'wpbun_edit_preview' ), $uri );
		$uri = (string) preg_replace( '/#.*$/', '', $uri );

		return home_url( '/' === substr( $uri, 0, 1 ) ? $uri : '/' );
	}

	/**
	 * Draw the form.
	 *
	 * @param array    $attrs   The block's attributes.
	 * @param string   $content Nothing: the block has no inner content.
	 * @param WP_Block $block   The block.
	 */
	public static function render( $attrs, $content = '', $block = null ): string {
		$attrs    = is_array( $attrs ) ? $attrs : array();
		$settings = WPBun_AI_Builder_Form_Settings::settings( $attrs );
		$topics   = WPBun_AI_Builder_Form_Choices::topics( $settings );
		$fields   = WPBun_AI_Builder_Contact_Form_Check::fields( $settings, count( $topics ) );
		$form     = WPBun_AI_Builder_Form_Locator::post_id( $block ) . '-' . WPBun_AI_Builder_Form_Settings::fingerprint( $attrs );
		$id       = 'wpbun-form-' . ( ++WPBun_AI_Builder_Contact_Form_Memory::now()->drawn );
		$now      = time();
		$token    = WPBun_AI_Builder_Contact_Form_Check::token( WPBun_AI_Builder_Form_Submission::secret(), $form, $now );
		// After a form was sent without JavaScript: what the visitor typed and what was wrong, or the success.
		$back = WPBun_AI_Builder_Form_Rest::returned( $form );
		// In the preview of Edit with WPBun: the words can be typed over (WPBun_AI_Builder_Form_Preview::text()).
		$mark  = WPBun_AI_Builder_Form_Preview::mark( $block );
		$cells = self::placed( self::cells( $id, $settings, $fields, $topics, $back, $mark ), $fields['either'], $id . '-either' );
		$rest  = WPBun_AI_Builder_Contact_Form_Above::rest();
		// The words are marked in the order they always were: the privacy line, the message after sending, the button.
		$note    = WPBun_AI_Builder_Form_Preview::text( $mark, 'privacyNote', $settings['privacyNote'] );
		$success = null === $mark ? '' : WPBun_AI_Builder_Form_Preview::text( $mark, 'successNote', $settings['successNote'] );
		$problem = is_string( $back['problem'] ?? null ) ? $back['problem'] : '';
		$html    = self::view(
			'form',
			array(
				'id'           => $id,
				'class'        => trim( 'wp-block-wpbun-contact-form wpbun-form ' . self::role( 'card' ) . ( isset( $attrs['className'] ) && is_string( $attrs['className'] ) ? ' ' . $attrs['className'] : '' ) ),
				// The switches (which fields show, which are required) for the preview's Form settings panel.
				'switches'     => null === $mark ? null : (string) wp_json_encode( WPBun_AI_Builder_Form_Settings::switches( $settings ) ),
				'action'       => admin_url( 'admin-post.php' ),
				'endpoint'     => rest_url( $rest::ROUTE_NAMESPACE . '/contact-form' ),
				'issued'       => (string) $now,
				'preview'      => null !== $mark,
				'sent'         => ! empty( $back['sent'] ),
				'success'      => $settings['successNote'],
				'success_html' => $success,
				'failed'       => '' !== $problem ? WPBun_AI_Builder_Contact_Form_Check::problem( $problem ) : '',
				'send'         => WPBun_AI_Builder_Contact_Form_Send::ACTION,
				'token'        => $token,
				'back'         => self::back_url() . '#' . $id,
				'honeypot'     => WPBun_AI_Builder_Contact_Form_Check::HONEYPOT,
				'cells'        => $cells,
				'button_class' => trim( 'wpbun-form__button ' . self::role( 'button' ) ),
				'button_html'  => WPBun_AI_Builder_Form_Preview::text( $mark, 'submitLabel', $settings['submitLabel'] ),
				'note_class'   => trim( 'wpbun-form__note ' . self::role( 'note' ) ),
				'note_html'    => $note,
				'privacy'      => function_exists( 'get_privacy_policy_url' ) ? (string) get_privacy_policy_url() : '',
			)
		);
		if ( null !== $mark ) {
			WPBun_AI_Builder_Form_Switches::preview_assets();
		}

		return $html;
	}

	/**
	 * The fields a form shows, each with what its label, its control and its error need.
	 *
	 * @param string     $id       The form's id on the page.
	 * @param array      $settings The form's settings.
	 * @param array      $fields   What WPBun_AI_Builder_Contact_Form_Check::fields() said.
	 * @param string[]   $topics   The topics to pick from.
	 * @param array      $back     What a form sent without JavaScript left: `values`, `errors`.
	 * @param array|null $mark     The block's mark in the preview, or null.
	 * @return array[]
	 */
	private static function cells( string $id, array $settings, array $fields, array $topics, array $back, $mark ): array {
		$values      = is_array( $back['values'] ?? null ) ? $back['values'] : array();
		$errors      = is_array( $back['errors'] ?? null ) ? $back['errors'] : array();
		$field_class = trim( 'wpbun-form__input ' . self::role( 'field' ) );
		$label_class = trim( 'wpbun-form__label ' . self::role( 'label' ) );
		$kinds       = array(
			'message' => array( 'textarea', ' wpbun-form__textarea' ),
			'topic'   => array( 'select', ' wpbun-form__select' ),
			'consent' => array( 'checkbox', ' wpbun-form__check' ),
		);
		$cells       = array();
		foreach ( self::ORDER as $name ) {
			if ( ! $fields[ $name ][0] ) {
				continue;
			}
			$error    = is_string( $errors[ $name ] ?? null ) ? $errors[ $name ] : '';
			$either   = $fields['either'] && in_array( $name, array( 'email', 'phone' ), true );
			$describe = array();
			if ( $either ) {
				$describe[] = $id . '-either';
			}
			if ( '' !== $error ) {
				$describe[] = $id . '-' . $name . '-error';
			}
			$required = $fields[ $name ][1];
			$cells[]  = array(
				'name'             => $name,
				'wide'             => in_array( $name, array( 'topic', 'message', 'consent' ), true ),
				'input_id'         => $id . '-' . $name,
				'error_id'         => $id . '-' . $name . '-error',
				'required'         => $required,
				'required_message' => $required ? WPBun_AI_Builder_Contact_Form_Check::required( $name ) : '',
				'describedby'      => implode( ' ', $describe ),
				'error'            => $error,
				'value'            => is_string( $values[ $name ] ?? null ) ? $values[ $name ] : '',
				'kind'             => $kinds[ $name ][0] ?? 'input',
				'control_class'    => $field_class . ( $kinds[ $name ][1] ?? '' ),
				'limit'            => WPBun_AI_Builder_Contact_Form_Check::LIMITS[ $name ],
				'min'              => WPBun_AI_Builder_Contact_Form_Check::MIN_MESSAGE,
				'type'             => self::INPUTS[ $name ][0] ?? '',
				'autocomplete'     => self::INPUTS[ $name ][1] ?? '',
				'options'          => $topics,
				'placeholder'      => (string) ( $settings[ $name . 'Placeholder' ] ?? '' ),
				'label_class'      => $label_class,
				'label_html'       => WPBun_AI_Builder_Form_Preview::text( $mark, $name . 'Label', $settings[ $name . 'Label' ] ),
				'optional'         => ! $required && ! $either && 'consent' !== $name,
			);
		}

		return $cells;
	}

	/**
	 * The cells with their place in the grid. The half-width fields sit two by two; an odd last one takes the whole
	 * row. The hint that email or phone is enough follows the phone.
	 *
	 * @param array[] $cells   What cells() gave.
	 * @param bool    $either  Whether email or phone is enough.
	 * @param string  $hint_id The id of the hint.
	 * @return array[]
	 */
	private static function placed( array $cells, bool $either, string $hint_id ): array {
		$halves = count( array_filter( $cells, static fn ( array $cell ): bool => ! $cell['wide'] ) );
		$seen   = 0;
		foreach ( $cells as $i => $cell ) {
			$class = 'wpbun-form__field wpbun-form__field--' . $cell['name'];
			if ( ! $cell['wide'] ) {
				++$seen;
				if ( $seen === $halves && 1 === $halves % 2 ) {
					$class .= ' is-wide';
				}
			} else {
				$class .= ' is-wide';
			}
			$cells[ $i ]['class']   = $class;
			$cells[ $i ]['hint_id'] = $either && 'phone' === $cell['name'] ? $hint_id : '';
		}

		return $cells;
	}
}
