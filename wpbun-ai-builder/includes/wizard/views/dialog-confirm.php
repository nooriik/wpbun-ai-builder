<?php
/**
 * The question before a build on a site that is already in use, and before building over a page edited by hand.
 * Drawn by WPBun_AI_Builder_Wizard_Steps::confirm_dialog(), which gives it an empty `$view`.
 *
 *   (nothing)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<div class="wea-overlay wwz-overlay" data-confirm-dialog hidden>
			<div class="wea-modal wea-modal--wide" role="alertdialog" aria-modal="true" aria-labelledby="wwz-confirm-title" aria-describedby="wwz-confirm-text">
				<div class="wea-modal__head"><h2 class="wea-modal__title" id="wwz-confirm-title" tabindex="-1" data-confirm-title></h2></div>
				<div class="wea-modal__body">
					<ul class="wwz-confirm__list" data-confirm-list></ul>
					<p class="wea-modal__text" id="wwz-confirm-text" data-confirm-text></p>
				</div>
				<div class="wea-modal__foot">
					<button type="button" class="wea-btn wea-btn--secondary" data-confirm-no></button>
					<span class="wwz-foot__space"></span>
					<button type="button" class="wea-btn wea-btn--secondary" data-confirm-other hidden></button>
					<button type="button" class="wea-btn wea-btn--primary" data-confirm-yes></button>
				</div>
			</div>
		</div>
		<?php
// The white space before this tag ends the markup, as it always did.
