<?php
/**
 * Single-video body — "video" layout (Video style: two columns).
 *
 * Left: player, title, names line, details row, description, button, expert, guests.
 * Right: transcript and chapters, as tall as the screen allows.
 * Below both: more videos.
 *
 * Override: copy to yourtheme/drtalks-videos/content-single-video.php
 *
 * Available variables:
 *
 * @var int   $post_id
 * @var array $m          Video meta from drtalks_get_video_meta().
 * @var bool  $show_watch Whether the "Watch on DrTalks" link should render.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$drtalks_has_panel = $m['chapters'] || $m['cues'] || $m['transcript'];
?>
<div class="drtalks-single-video drtalks-layout-video">
	<div class="drtalks-yt-outer">

		<?php drtalks_render_back_link(); ?>

		<div class="drtalks-yt-wrap">

			<div class="drtalks-yt-main">

				<?php if ( $m['embed_url'] ) : ?>
					<?php drtalks_render_player( (string) $m['embed_url'], get_the_title( $post_id ) ); ?>
				<?php elseif ( $m['thumbnail'] ) : ?>
				<div class="drtalks-player-outer">
					<img src="<?php echo esc_url( $m['thumbnail'] ); ?>" alt="<?php echo esc_attr( get_the_title( $post_id ) ); ?>" class="drtalks-video-thumbnail-fallback">
				</div>
				<?php endif; ?>

				<h1 class="drtalks-video-title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h1>

				<?php drtalks_render_byline( $m ); ?>

				<?php drtalks_render_meta_row( $m, $show_watch ); ?>

				<?php if ( $m['description'] ) : ?>
				<div class="drtalks-video-description"<?php drtalks_description_attrs(); ?>>
					<?php echo wp_kses( $m['description'], $m['allowed_html'] ); ?>
				</div>
				<?php endif; ?>

				<?php drtalks_render_cta( $m ); ?>

				<?php drtalks_render_expert_bio( $m, true ); ?>

				<?php drtalks_render_guests( $m, true ); ?>

			</div>

			<?php if ( $drtalks_has_panel ) : ?>
			<aside class="drtalks-yt-sidebar" aria-label="<?php esc_attr_e( 'Transcript and chapters', 'drtalks-videos' ); ?>">
				<?php drtalks_render_media_panel( $m['chapters'], $m['cues'], $m['transcript'], $m['allowed_html'] ); ?>
			</aside>
			<?php endif; ?>

		</div>

		<?php drtalks_render_more_videos( $post_id, 4 ); ?>

	</div>
</div>
