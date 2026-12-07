<?php
/**
 * "More videos" row under a single video.
 *
 * Override: copy to yourtheme/drtalks-videos/partials/more-videos.php
 *
 * Available variables:
 *
 * @var int[]  $post_ids    Videos to show, in order.
 * @var string $archive_url Address of the video page ('' when it is turned off).
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $post_ids ) ) {
	return;
}
?>
<section class="drtalks-more-videos" aria-labelledby="drtalks-more-videos-heading">
	<div class="drtalks-more-header">
		<h2 class="drtalks-more-heading" id="drtalks-more-videos-heading"><?php esc_html_e( 'More videos', 'drtalks-videos' ); ?></h2>
		<?php if ( $archive_url ) : ?>
		<a class="drtalks-more-all" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'All videos', 'drtalks-videos' ); ?></a>
		<?php endif; ?>
	</div>
	<div class="drtalks-video-grid drtalks-video-grid--auto">
		<?php foreach ( $post_ids as $drtalks_more_id ) : ?>
			<?php echo drtalks_render_archive_card( (int) $drtalks_more_id, 'h3' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content-archive-card.php escapes every value. ?>
		<?php endforeach; ?>
	</div>
</section>
