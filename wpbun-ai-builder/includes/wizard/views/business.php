<?php
/**
 * The business: name, kind, language, description; how people get in touch; the logo. Three cards, a file each:
 * business-details.php, business-contact.php, business-logo.php, which read the same `$view`. Drawn by WPBun_AI_Builder_Wizard_Steps::
 * business(), which gives it `$view`:
 *
 *   head_html, foot_html   the heading and the foot (HTML)
 *   and what the three cards read (listed in each file)
 *
 * Markup only: it reads nothing but `$view` and escapes what it prints. The white space is the page's, as it
 * always was.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;
?>
		<section class="wwz-step" data-step="business" aria-labelledby="wwz-h-business" hidden>
			<?php echo $view['head_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>

<?php require __DIR__ . '/business-website.php'; ?>

<?php require __DIR__ . '/business-details.php'; ?>

<?php require __DIR__ . '/business-contact.php'; ?>

<?php require __DIR__ . '/business-logo.php'; ?>

			<?php echo $view['foot_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it was made. ?>
		</section>
		<?php
// The white space before this tag ends the markup, as it always did.
