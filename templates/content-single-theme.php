<?php
/**
 * Single-video body — "theme" layout (Blog style: one column).
 *
 * Order: back link, title, player, details row, description, button,
 * transcript and chapters, expert, guests, more videos.
 *
 * Override: copy to yourtheme/drtalks-videos/content-single-theme.php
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
?>
<div class="drtalks-single-video drtalks-layout-theme">

	<div class="drtalks-video-content">

		<?php drtalks_render_back_link(); ?>

		<h1 class="drtalks-video-title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h1>

		<?php drtalks_render_byline( $m ); ?>

		<?php if ( $m['embed_url'] ) : ?>
			<?php drtalks_render_player( (string) $m['embed_url'], get_the_title( $post_id ) ); ?>
		<?php elseif ( $m['thumbnail'] ) : ?>
		<img src="<?php echo esc_url( $m['thumbnail'] ); ?>" alt="<?php echo esc_attr( get_the_title( $post_id ) ); ?>" class="drtalks-video-thumbnail-fallback">
		<?php endif; ?>

		<?php drtalks_render_meta_row( $m, $show_watch ); ?>

		<?php if ( $m['description'] ) : ?>
		<div class="drtalks-video-description"<?php drtalks_description_attrs(); ?>>
			<?php echo wp_kses( $m['description'], $m['allowed_html'] ); ?>
		</div>
		<?php endif; ?>

		<?php drtalks_render_cta( $m ); ?>

		<?php drtalks_render_media_panel( $m['chapters'], $m['cues'], $m['transcript'], $m['allowed_html'] ); ?>

		<?php drtalks_render_expert_bio( $m, true ); ?>

		<?php drtalks_render_guests( $m, true ); ?>

		<?php drtalks_render_more_videos( $post_id, 3 ); ?>

	</div>

</div>
