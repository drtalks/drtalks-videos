<?php
/**
 * Shown while the site uses Plain permalinks, which video pages can't work with.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="drtv-card drtv-card--warn drtv-row drtv-row--between drtv-narrow" role="status" id="drtv-permalinks">
	<div class="drtv-grow">
		<p class="drtv-strong"><?php esc_html_e( 'One site setting needs a change first', 'drtalks-videos' ); ?></p>
		<p class="drtv-cap"><?php esc_html_e( 'Your site uses plain links, so video pages would not open. We can switch your links to the post name style. Links to your existing pages keep working.', 'drtalks-videos' ); ?></p>
	</div>
	<div class="drtv-actions">
		<button type="button" class="drtv-btn drtv-btn--pri" data-drtv="fix-permalinks"><?php esc_html_e( 'Switch it for me', 'drtalks-videos' ); ?></button>
		<a class="drtv-btn" href="<?php echo esc_url( admin_url( 'options-permalink.php' ) ); ?>"><?php esc_html_e( 'I will do it myself', 'drtalks-videos' ); ?></a>
	</div>
</div>
