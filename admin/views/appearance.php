<?php
/**
 * Appearance screen: how videos look to visitors. Saves as you type.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$drtv_enabled = (bool) get_option( 'drtalks_archive_enabled', true );
$drtv_slug    = (string) get_option( 'drtalks_archive_slug', 'podcast' );
$drtv_heading = (string) get_option( 'drtalks_archive_heading', 'Videos Archive' );
$drtv_per_row = max( 1, (int) get_option( 'drtalks_videos_per_row', 4 ) );
$drtv_rows    = max( 1, (int) round( (int) get_option( 'drtalks_videos_per_page', 12 ) / $drtv_per_row ) );
$drtv_order   = get_option( 'drtalks_video_order', 'newest' ) === 'oldest' ? 'oldest' : 'newest';
$drtv_style   = get_option( 'drtalks_video_template_style', 'theme' ) === 'video' ? 'video' : 'theme';
$drtv_watch   = (bool) get_option( 'drtalks_show_watch_button', 1 );
$drtv_url     = home_url( '/' . $drtv_slug . '/' );
?>
<div class="wrap drtv">
	<header class="drtv-row drtv-row--between">
		<div>
			<h1 class="drtv-h1"><?php esc_html_e( 'Appearance', 'drtalks-videos' ); ?></h1>
			<p class="drtv-lead"><?php esc_html_e( 'How your videos look to visitors.', 'drtalks-videos' ); ?></p>
		</div>
		<span class="drtv-ok" id="drtv-save-state" role="status"><?php esc_html_e( 'All changes saved', 'drtalks-videos' ); ?></span>
	</header>

	<div class="drtv-cols" id="drtv-appearance" data-old-slug="<?php echo esc_attr( $drtv_slug ); ?>">
		<div class="drtv-stack">
			<section class="drtv-card drtv-stack">
				<h2 class="drtv-h2"><?php esc_html_e( 'Your Video Page', 'drtalks-videos' ); ?></h2>

				<div class="drtv-toggle">
					<div>
						<label class="drtv-strong" for="drtv-archive-enabled"><?php esc_html_e( 'Show a page with all my videos', 'drtalks-videos' ); ?></label>
						<p class="drtv-cap"><?php esc_html_e( 'One page visitors can browse and search. Turn it off if you only place videos on your own pages. Your videos stay connected either way.', 'drtalks-videos' ); ?></p>
					</div>
					<input id="drtv-archive-enabled" name="archive_enabled" type="checkbox" role="switch" <?php checked( $drtv_enabled ); ?>>
				</div>

				<p class="drtv-cap" id="drtv-archive-off-note" <?php echo $drtv_enabled ? 'hidden' : ''; ?>><?php esc_html_e( 'Your videos are still connected. Place them on any page with the DrTalks Video block or a shortcode. The settings below come back when you turn the page on.', 'drtalks-videos' ); ?></p>

				<fieldset class="drtv-stack drtv-fieldset" id="drtv-archive-fields" <?php disabled( ! $drtv_enabled ); ?>>
					<div class="drtv-fieldrow">
						<label class="drtv-strong" for="drtv-archive-slug"><?php esc_html_e( 'Page address', 'drtalks-videos' ); ?></label>
						<div class="drtv-row drtv-row--tight">
							<span class="drtv-cap"><?php echo esc_html( home_url( '/' ) ); ?></span>
							<input id="drtv-archive-slug" name="archive_slug" class="drtv-field" type="text" value="<?php echo esc_attr( $drtv_slug ); ?>" aria-describedby="drtv-slug-error">
							<span class="drtv-cap">/</span>
						</div>
						<p class="drtv-err" id="drtv-slug-error" role="alert" hidden></p>
						<p class="drtv-cap"><?php esc_html_e( 'Every video link starts with this.', 'drtalks-videos' ); ?></p>
					</div>

					<div class="drtv-fieldrow">
						<label class="drtv-strong" for="drtv-archive-heading"><?php esc_html_e( 'Page heading', 'drtalks-videos' ); ?></label>
						<input id="drtv-archive-heading" name="archive_heading" class="drtv-field drtv-field--full" type="text" value="<?php echo esc_attr( $drtv_heading ); ?>">
						<p class="drtv-cap"><?php esc_html_e( 'Shown at the top of the page.', 'drtalks-videos' ); ?></p>
					</div>

					<div class="drtv-fieldrow">
						<label class="drtv-strong" for="drtv-video-order"><?php esc_html_e( 'Video order', 'drtalks-videos' ); ?></label>
						<select id="drtv-video-order" name="video_order" class="drtv-field">
							<option value="newest" <?php selected( $drtv_order, 'newest' ); ?>><?php esc_html_e( 'Newest first', 'drtalks-videos' ); ?></option>
							<option value="oldest" <?php selected( $drtv_order, 'oldest' ); ?>><?php esc_html_e( 'Oldest first', 'drtalks-videos' ); ?></option>
						</select>
						<p class="drtv-cap"><?php esc_html_e( 'Uses the date each video was published on DrTalks.', 'drtalks-videos' ); ?></p>
					</div>

					<div class="drtv-row drtv-row--top">
						<div class="drtv-fieldrow">
							<label class="drtv-strong" for="drtv-per-row"><?php esc_html_e( 'Videos in a row', 'drtalks-videos' ); ?></label>
							<input id="drtv-per-row" name="per_row" class="drtv-field drtv-field--num" type="number" min="1" max="6" value="<?php echo esc_attr( $drtv_per_row ); ?>">
							<p class="drtv-cap"><?php esc_html_e( 'On desktop. Phones show one.', 'drtalks-videos' ); ?></p>
						</div>
						<div class="drtv-fieldrow">
							<label class="drtv-strong" for="drtv-rows"><?php esc_html_e( 'Rows per page', 'drtalks-videos' ); ?></label>
							<input id="drtv-rows" name="rows" class="drtv-field drtv-field--num" type="number" min="1" max="20" value="<?php echo esc_attr( $drtv_rows ); ?>">
							<p class="drtv-cap" id="drtv-per-page-note"></p>
						</div>
					</div>
				</fieldset>
			</section>

			<section class="drtv-card drtv-stack">
				<div>
					<h2 class="drtv-h2"><?php esc_html_e( 'A Single Video', 'drtalks-videos' ); ?></h2>
					<p class="drtv-cap"><?php esc_html_e( 'What visitors see after they click a video.', 'drtalks-videos' ); ?></p>
				</div>
				<div class="drtv-layouts">
					<label class="drtv-layout">
						<span class="drtv-wire drtv-wire--blog" aria-hidden="true"><i></i><b></b><i></i></span>
						<span class="drtv-row drtv-row--tight"><input type="radio" name="template_style" value="theme" <?php checked( $drtv_style, 'theme' ); ?>><span class="drtv-strong"><?php esc_html_e( 'Blog style', 'drtalks-videos' ); ?></span></span>
						<span class="drtv-cap"><?php esc_html_e( 'One column. Title, player, description, transcript, then you.', 'drtalks-videos' ); ?></span>
					</label>
					<label class="drtv-layout">
						<span class="drtv-wire drtv-wire--video" aria-hidden="true"><b></b><span><i></i><i></i><i></i></span></span>
						<span class="drtv-row drtv-row--tight"><input type="radio" name="template_style" value="video" <?php checked( $drtv_style, 'video' ); ?>><span class="drtv-strong"><?php esc_html_e( 'Video style', 'drtalks-videos' ); ?></span></span>
						<span class="drtv-cap"><?php esc_html_e( 'Two columns. Player on the left, transcript on the right.', 'drtalks-videos' ); ?></span>
					</label>
				</div>
				<div class="drtv-toggle">
					<div>
						<label class="drtv-strong" for="drtv-watch-button"><?php esc_html_e( 'Show a "Watch on DrTalks" button', 'drtalks-videos' ); ?></label>
						<p class="drtv-cap"><?php esc_html_e( 'Links each video back to the original on DrTalks.com.', 'drtalks-videos' ); ?></p>
					</div>
					<input id="drtv-watch-button" name="show_watch_button" type="checkbox" role="switch" <?php checked( $drtv_watch ); ?>>
				</div>
			</section>
		</div>

		<aside class="drtv-stack drtv-stack--tight" aria-label="<?php esc_attr_e( 'Preview', 'drtalks-videos' ); ?>">
			<div class="drtv-row drtv-row--between">
				<div class="drtv-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Preview', 'drtalks-videos' ); ?>">
					<button type="button" role="tab" aria-selected="true" class="drtv-btn is-selected" data-drtv-preview="archive"><?php esc_html_e( 'Video page', 'drtalks-videos' ); ?></button>
					<button type="button" role="tab" aria-selected="false" class="drtv-btn drtv-btn--quiet" data-drtv-preview="single"><?php esc_html_e( 'Single video', 'drtalks-videos' ); ?></button>
				</div>
				<a class="drtv-btn" id="drtv-open-archive" href="<?php echo esc_url( $drtv_url ); ?>" target="_blank" rel="noopener" <?php echo $drtv_enabled ? '' : 'hidden'; ?>><?php esc_html_e( 'Open my video page', 'drtalks-videos' ); ?></a>
			</div>

			<div class="drtv-card drtv-stack" id="drtv-preview-archive" aria-hidden="true">
				<p class="drtv-preview-heading" id="drtv-preview-heading"><?php echo esc_html( $drtv_heading ); ?></p>
				<div class="drtv-preview-search"></div>
				<div class="drtv-preview-grid" id="drtv-preview-grid"></div>
			</div>
			<div class="drtv-card" id="drtv-preview-single" aria-hidden="true" hidden>
				<div class="drtv-single drtv-single--theme"><i class="w55"></i><b><?php esc_html_e( 'Player', 'drtalks-videos' ); ?></b><i></i><i></i><i class="w70"></i><div class="drtv-single-box"><em><?php esc_html_e( 'Transcript', 'drtalks-videos' ); ?></em><i></i><i class="w70"></i></div><div class="drtv-single-author"><u></u><span><i class="w55"></i><i class="w70"></i></span></div></div>
				<div class="drtv-single drtv-single--video" hidden><div><b><?php esc_html_e( 'Player', 'drtalks-videos' ); ?></b><i class="w55"></i><i></i><i class="w70"></i><div class="drtv-single-author"><u></u><span><i class="w55"></i><i class="w70"></i></span></div></div><div class="drtv-single-box"><em><?php esc_html_e( 'Transcript', 'drtalks-videos' ); ?></em><i></i><i></i><i class="w70"></i><i></i><i></i><i class="w55"></i></div></div>
			</div>
			<p class="drtv-cap"><?php esc_html_e( 'Updates as you type. Your theme sets the fonts and colors.', 'drtalks-videos' ); ?></p>
		</aside>
	</div>
</div>

<?php require DRTALKS_VIDEOS_DIR . 'admin/views/partial-confirm.php'; ?>
