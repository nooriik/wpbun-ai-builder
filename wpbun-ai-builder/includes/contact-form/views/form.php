<?php
/**
 * The markup of the contact form. Drawn by WPBun_AI_Builder_Form_Renderer::view(), which gives it `$view`:
 *
 *   id, class                  of the block's wrapper
 *   switches                   the form's switches as JSON for the preview's panel, or null outside the preview
 *   action, endpoint, issued   where the form is sent without and with JavaScript, and when its token was issued
 *   preview                    true in the preview of Edit with WPBun
 *   sent, success              whether the form was just sent, and the words shown then
 *   success_html               in the preview: those words, marked so they can be typed over (HTML, escaped)
 *   failed                     the sentence for a form that could not be sent, or ''
 *   send, token, back          the hidden fields: the action, the form token, where to come back to
 *   honeypot                   the name of the field people never see
 *   cells                      the fields: name, class, input_id, error_id, label_class, label_html (HTML, escaped),
 *                              optional, required, required_message, describedby, error, value, kind (`input`,
 *                              `select`, `textarea`, `checkbox`), control_class, type, autocomplete, limit, min,
 *                              options, placeholder ('' for none; the topic's stands in for "Choose one"),
 *                              hint_id (the hint that follows the field, or '')
 *   button_class, button_html  the button, its words marked for the preview (HTML, escaped)
 *   note_class, note_html      the privacy line (HTML, escaped)
 *   privacy                    the address of the privacy policy, or ''
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The form is one line with no white space
 * between its tags, as it always was, so every piece is echoed.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

echo '<div class="' . esc_attr( $view['class'] ) . '" id="' . esc_attr( $view['id'] ) . '">';
echo '<form class="wpbun-form__form' . ( $view['sent'] ? ' is-sent' : '' ) . '"';
if ( null !== $view['switches'] ) {
	echo ' data-wpbun-form-settings="' . esc_attr( $view['switches'] ) . '"';
}
echo ' method="post" action="' . esc_url( $view['action'] ) . '" data-wpbun-form data-endpoint="' . esc_url( $view['endpoint'] ) . '" data-issued="' . esc_attr( $view['issued'] ) . '" data-offline="' . esc_attr__( 'Your message was not sent. Check your connection, then send it again.', 'wpbun-ai-builder' ) . '">';

if ( $view['preview'] ) {
	// The message shown after sending, shown in the preview so it can be typed over.
	echo '<p class="wpbun-form__status wpbun-form__status--ok wpbun-form__status--preview"><span class="wpbun-form__preview-tag">' . esc_html__( 'Shown after sending:', 'wpbun-ai-builder' ) . '</span> ' . $view['success_html'] . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when it was marked.
} else {
	echo '<p class="wpbun-form__status wpbun-form__status--ok" data-wpbun-form-sent role="status" tabindex="-1"' . ( $view['sent'] ? '' : ' hidden' ) . '>' . esc_html( $view['success'] ) . '</p>';
}
echo '<p class="wpbun-form__status wpbun-form__status--error" data-wpbun-form-failed role="alert"' . ( '' === $view['failed'] ? ' hidden' : '' ) . '>' . esc_html( $view['failed'] ) . '</p>';

echo '<input type="hidden" name="action" value="' . esc_attr( $view['send'] ) . '">';
echo '<input type="hidden" name="_wpbun_form" value="' . esc_attr( $view['token'] ) . '">';
echo '<input type="hidden" name="_wpbun_back" value="' . esc_attr( $view['back'] ) . '">';
echo '<input type="hidden" name="_elapsed" value="" data-wpbun-elapsed>';
echo '<div class="wpbun-form__trap" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'wpbun-ai-builder' ) . '<input type="text" name="' . esc_attr( $view['honeypot'] ) . '" value="" tabindex="-1" autocomplete="off"></label></div>';

echo '<div class="wpbun-form__grid">';
foreach ( $view['cells'] as $cell ) {
	$common = ' id="' . esc_attr( $cell['input_id'] ) . '" name="' . esc_attr( $cell['name'] ) . '"'
		. ( $cell['required'] ? ' required aria-required="true" data-required-message="' . esc_attr( $cell['required_message'] ) . '"' : '' )
		. ( '' !== $cell['describedby'] ? ' aria-describedby="' . esc_attr( $cell['describedby'] ) . '"' : '' )
		. ( '' !== $cell['error'] ? ' aria-invalid="true"' : '' )
		. ' data-error="' . esc_attr( $cell['error_id'] ) . '"';

	$hint   = '' !== $cell['placeholder'] ? ' placeholder="' . esc_attr( $cell['placeholder'] ) . '"' : '';

	echo '<div class="' . esc_attr( $cell['class'] ) . '">';
	if ( 'checkbox' === $cell['kind'] ) {
		// The consent box: the box first, its words beside it, the label around both.
		echo '<label class="wpbun-form__consent ' . esc_attr( $cell['label_class'] ) . '"><input' . $common . ' type="checkbox" value="1"' . ( 'yes' === $cell['value'] ? ' checked' : '' ) . ' class="' . esc_attr( $cell['control_class'] ) . '"> <span>' . $cell['label_html'] . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $common is escaped above; the label when it was marked.
		echo '<p class="wpbun-form__error" id="' . esc_attr( $cell['error_id'] ) . '"' . ( '' === $cell['error'] ? ' hidden' : '' ) . '>' . esc_html( $cell['error'] ) . '</p>';
		echo '</div>';
		continue;
	}
	echo '<label for="' . esc_attr( $cell['input_id'] ) . '" class="' . esc_attr( $cell['label_class'] ) . '">' . $cell['label_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when it was marked.
	if ( $cell['optional'] ) {
		echo ' <span class="wpbun-form__optional">' . esc_html__( '(optional)', 'wpbun-ai-builder' ) . '</span>';
	}
	echo '</label>';
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $common is escaped above.
	if ( 'textarea' === $cell['kind'] ) {
		echo '<textarea' . $common . $hint . ' rows="6" minlength="' . (int) $cell['min'] . '" maxlength="' . (int) $cell['limit'] . '" class="' . esc_attr( $cell['control_class'] ) . '">' . esc_textarea( $cell['value'] ) . '</textarea>';
	} elseif ( 'select' === $cell['kind'] ) {
		echo '<select' . $common . ' class="' . esc_attr( $cell['control_class'] ) . '">';
		echo '<option value="">' . ( '' !== $cell['placeholder'] ? esc_html( $cell['placeholder'] ) : esc_html__( 'Choose one', 'wpbun-ai-builder' ) ) . '</option>';
		foreach ( $cell['options'] as $option ) {
			echo '<option value="' . esc_attr( $option ) . '"' . selected( $cell['value'], $option, false ) . '>' . esc_html( $option ) . '</option>';
		}
		echo '</select>';
	} else {
		echo '<input' . $common . $hint . ' type="' . esc_attr( $cell['type'] ) . '" autocomplete="' . esc_attr( $cell['autocomplete'] ) . '" maxlength="' . (int) $cell['limit'] . '" value="' . esc_attr( $cell['value'] ) . '" class="' . esc_attr( $cell['control_class'] ) . '">';
	}
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<p class="wpbun-form__error" id="' . esc_attr( $cell['error_id'] ) . '"' . ( '' === $cell['error'] ? ' hidden' : '' ) . '>' . esc_html( $cell['error'] ) . '</p>';
	echo '</div>';
	if ( '' !== $cell['hint_id'] ) {
		echo '<p class="wpbun-form__hint is-wide" id="' . esc_attr( $cell['hint_id'] ) . '">' . esc_html__( 'Email or phone: one is enough.', 'wpbun-ai-builder' ) . '</p>';
	}
}
echo '</div>';

echo '<div class="wpbun-form__foot">';
echo '<button type="submit" class="' . esc_attr( $view['button_class'] ) . '">' . $view['button_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when it was marked.
echo '<svg class="wpbun-form__arrow" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
echo '</button>';
echo '<p class="' . esc_attr( $view['note_class'] ) . '">' . $view['note_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when it was marked.
if ( '' !== $view['privacy'] ) {
	/* translators: %s: link to the privacy policy, with the words "Privacy Policy". */
	echo ' ' . sprintf( esc_html__( 'See our %s.', 'wpbun-ai-builder' ), '<a href="' . esc_url( $view['privacy'] ) . '">' . esc_html__( 'Privacy Policy', 'wpbun-ai-builder' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in place.
}
echo '</p>';
echo '</div>';
echo '</form></div>';
