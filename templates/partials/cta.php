<?php
/**
 * A video's button, shown after the description.
 *
 * The text and link come from Appearance (the main button) or from the video
 * itself when it has its own.
 *
 * Override: copy to yourtheme/drtalks-videos/partials/cta.php
 *
 * Available variables:
 *
 * @var array $m Video meta from drtalks_get_video_meta(). $m['cta'] is
 *               { text, url }; this template is only loaded when both are set.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $m['cta']['text'] ) || empty( $m['cta']['url'] ) ) {
	return;
}
?>
<p class="drtalks-cta">
	<a class="drtalks-cta-button" href="<?php echo esc_url( $m['cta']['url'] ); ?>"><?php echo esc_html( $m['cta']['text'] ); ?></a>
</p>
