<?php
/**
 * The bunny of the WPBun app (BunnyAvatar.jsx), drawn the same way Edit with AI draws it. Decorative. Drawn by
 * WPBun_AI_Builder_Wizard_Icons::bunny(), which gives it `$view`:
 *
 *   id        the id of its gradient, one per bunny on the page
 *   size      pixels
 *   working   true when a ring turns around it
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<span class="wea-bunny wwz-bunny<?php echo esc_attr( $view['working'] ? ' wea-bunny--working' : '' ); ?> wwz-bunny--<?php echo esc_attr( (string) $view['size'] ); ?>" aria-hidden="true" data-bunny>
			<span class="wea-bunny__disc">
				<svg viewBox="0 0 32 32" focusable="false"><defs><linearGradient id="<?php echo esc_attr( $view['id'] ); ?>" x1="4" y1="2" x2="28" y2="30" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#0057A5"/><stop offset="0.55" stop-color="#7c3aed"/><stop offset="1" stop-color="#ec4899"/></linearGradient></defs>
					<g class="wea-bunny__ear"><rect x="8.6" y="3" width="5.2" height="13" rx="2.6" fill="url(#<?php echo esc_attr( $view['id'] ); ?>)" transform="rotate(-14 11.2 15)"/><rect x="10.3" y="5.6" width="1.8" height="7.4" rx="0.9" fill="#ffffff" opacity="0.55" transform="rotate(-14 11.2 15)"/></g>
					<rect x="18.2" y="3" width="5.2" height="13" rx="2.6" fill="url(#<?php echo esc_attr( $view['id'] ); ?>)" transform="rotate(14 20.8 15)"/><rect x="19.9" y="5.6" width="1.8" height="7.4" rx="0.9" fill="#ffffff" opacity="0.55" transform="rotate(14 20.8 15)"/>
					<circle cx="16" cy="20.5" r="9.5" fill="url(#<?php echo esc_attr( $view['id'] ); ?>)"/>
					<g class="wea-bunny__eyes"><circle cx="12.6" cy="19.2" r="1.5" fill="#ffffff"/><circle cx="19.4" cy="19.2" r="1.5" fill="#ffffff"/></g>
					<circle cx="16" cy="22.3" r="1.1" fill="#f59e0b"/><path d="M13.9 24.6 Q16 26.2 18.1 24.6" fill="none" stroke="#ffffff" stroke-width="1.3" stroke-linecap="round"/>
				</svg>
			</span>
		</span>
		<?php
// The white space before this tag ends the markup, as it always did.
