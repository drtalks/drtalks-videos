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
$drtv_style   = get_option( 'drtalks_video_template_style', 'video' ) === 'theme' ? 'theme' : 'video';
$drtv_watch   = (bool) get_option( 'drtalks_show_watch_button', 1 );
$drtv_byline  = drtalks_show_byline();
$drtv_accent  = drtalks_accent_color();
$drtv_short   = get_option( 'drtalks_description_mode', 'full' ) === 'short';
$drtv_cta_txt = (string) get_option( 'drtalks_cta_text', '' );
$drtv_cta_url = (string) get_option( 'drtalks_cta_url', '' );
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
						<span class="drtv-wire drtv-wire--video" aria-hidden="true"><b></b><span><i></i><i></i><i></i></span></span>
						<span class="drtv-row drtv-row--tight"><input type="radio" name="template_style" value="video" <?php checked( $drtv_style, 'video' ); ?>><span class="drtv-strong"><?php esc_html_e( 'Video style', 'drtalks-videos' ); ?></span></span>
						<span class="drtv-cap"><?php esc_html_e( 'Two columns. Player on the left, transcript on the right.', 'drtalks-videos' ); ?></span>
					</label>
					<label class="drtv-layout">
						<span class="drtv-wire drtv-wire--blog" aria-hidden="true"><i></i><b></b><i></i></span>
						<span class="drtv-row drtv-row--tight"><input type="radio" name="template_style" value="theme" <?php checked( $drtv_style, 'theme' ); ?>><span class="drtv-strong"><?php esc_html_e( 'Blog style', 'drtalks-videos' ); ?></span></span>
						<span class="drtv-cap"><?php esc_html_e( 'One column. Title, player, description, transcript, then you.', 'drtalks-videos' ); ?></span>
					</label>
				</div>
				<div class="drtv-toggle">
					<div>
						<label class="drtv-strong" for="drtv-byline"><?php esc_html_e( 'Show who\'s in the video under the title', 'drtalks-videos' ); ?></label>
						<p class="drtv-cap"><?php esc_html_e( 'Your name and any guests. Clicking a name jumps to that person\'s bio further down the page.', 'drtalks-videos' ); ?></p>
					</div>
					<input id="drtv-byline" name="show_byline" type="checkbox" role="switch" <?php checked( $drtv_byline ); ?>>
				</div>

				<div class="drtv-toggle">
					<div>
						<label class="drtv-strong" for="drtv-watch-button"><?php esc_html_e( 'Show a "Watch on DrTalks" link', 'drtalks-videos' ); ?></label>
						<p class="drtv-cap"><?php esc_html_e( 'Links each video back to the original on DrTalks.com.', 'drtalks-videos' ); ?></p>
					</div>
					<input id="drtv-watch-button" name="show_watch_button" type="checkbox" role="switch" <?php checked( $drtv_watch ); ?>>
				</div>

				<div class="drtv-toggle">
					<div>
						<label class="drtv-strong" for="drtv-description-short"><?php esc_html_e( 'Shorten long descriptions', 'drtalks-videos' ); ?></label>
						<p class="drtv-cap"><?php esc_html_e( 'Shows the first few lines with a "Show more" link that opens the rest. The full description stays on the page, so search engines still read all of it.', 'drtalks-videos' ); ?></p>
					</div>
					<input id="drtv-description-short" name="description_short" type="checkbox" role="switch" <?php checked( $drtv_short ); ?>>
				</div>

				<div class="drtv-stack drtv-stack--tight drtv-divide">
					<div>
						<h3 class="drtv-h3"><?php esc_html_e( 'Your Main Button', 'drtalks-videos' ); ?></h3>
						<p class="drtv-cap"><?php esc_html_e( 'Shown after the description on every video. Send visitors to your booking page, newsletter or shop. Leave it empty to hide it. You can give a single video its own button on the Videos screen.', 'drtalks-videos' ); ?></p>
					</div>
					<div class="drtv-two">
						<div class="drtv-fieldrow">
							<label class="drtv-strong" for="drtv-cta-text"><?php esc_html_e( 'Button text', 'drtalks-videos' ); ?></label>
							<input id="drtv-cta-text" name="cta_text" class="drtv-field drtv-field--full" type="text" maxlength="60" value="<?php echo esc_attr( $drtv_cta_txt ); ?>" placeholder="<?php esc_attr_e( 'Book a call', 'drtalks-videos' ); ?>">
						</div>
						<div class="drtv-fieldrow">
							<label class="drtv-strong" for="drtv-cta-url"><?php esc_html_e( 'Button link', 'drtalks-videos' ); ?></label>
							<input id="drtv-cta-url" name="cta_url" class="drtv-field drtv-field--full" type="url" value="<?php echo esc_attr( $drtv_cta_url ); ?>" placeholder="https://">
						</div>
					</div>
					<p class="drtv-cap" id="drtv-cta-note" hidden><?php esc_html_e( 'The button shows once it has both text and a link.', 'drtalks-videos' ); ?></p>
				</div>
			</section>

			<section class="drtv-card drtv-stack drtv-stack--tight">
				<div>
					<h2 class="drtv-h2"><?php esc_html_e( 'Accent Color', 'drtalks-videos' ); ?></h2>
					<p class="drtv-cap"><?php esc_html_e( 'Used for buttons, links and the page number you\'re on.', 'drtalks-videos' ); ?></p>
				</div>
				<div class="drtv-row">
					<label class="screen-reader-text" for="drtv-accent-picker"><?php esc_html_e( 'Pick a color', 'drtalks-videos' ); ?></label>
					<input id="drtv-accent-picker" class="drtv-color" type="color" value="<?php echo esc_attr( $drtv_accent ); ?>">
					<label class="screen-reader-text" for="drtv-accent-hex"><?php esc_html_e( 'Color code', 'drtalks-videos' ); ?></label>
					<input id="drtv-accent-hex" name="accent_color" class="drtv-field drtv-field--hex" type="text" maxlength="7" spellcheck="false" autocomplete="off" value="<?php echo esc_attr( strtoupper( $drtv_accent ) ); ?>" aria-describedby="drtv-accent-error">
					<button type="button" class="drtv-btn" id="drtv-accent-reset" <?php disabled( strtolower( $drtv_accent ), DRTALKS_VIDEOS_DEFAULT_ACCENT ); ?>><?php esc_html_e( 'Use the default', 'drtalks-videos' ); ?></button>
				</div>
				<p class="drtv-err" id="drtv-accent-error" role="alert" hidden><?php esc_html_e( 'Enter a color code like #104B54.', 'drtalks-videos' ); ?></p>
				<p class="drtv-cap"><?php esc_html_e( 'Starts as DrTalks teal. Button text switches between white and black so it stays readable.', 'drtalks-videos' ); ?></p>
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

			<?php
			// A sketch of the visitor's pages. Grey bars stand for text; the
			// accent color, button text and switches below update it live.
			?>
			<div class="drtv-card drtv-pv" id="drtv-preview-archive" aria-hidden="true">
				<p class="drtv-preview-heading" id="drtv-preview-heading"><?php echo esc_html( $drtv_heading ); ?></p>
				<div class="drtv-pv-tools"><span class="drtv-pv-box drtv-pv-box--grow"></span><span class="drtv-pv-box"></span><span class="drtv-pv-box"></span></div>
				<div class="drtv-preview-grid" id="drtv-preview-grid"></div>
				<div class="drtv-pv-pages"><span class="is-current">1</span><span>2</span><span>3</span></div>
			</div>

			<div class="drtv-card drtv-pv" id="drtv-preview-single" aria-hidden="true" hidden>
				<div class="drtv-pv-single" id="drtv-pv-single">
					<span class="drtv-pv-back"><?php esc_html_e( 'All videos', 'drtalks-videos' ); ?></span>
					<div class="drtv-pv-cols">
						<div class="drtv-pv-main">
							<i class="drtv-pv-title drtv-pv-blog-only"></i>
							<div class="drtv-pv-byline drtv-pv-blog-only"><u></u><i class="w40"></i></div>
							<b class="drtv-pv-player"><?php esc_html_e( 'Player', 'drtalks-videos' ); ?></b>
							<i class="drtv-pv-title drtv-pv-video-only"></i>
							<div class="drtv-pv-byline drtv-pv-video-only"><u></u><i class="w40"></i></div>
							<div class="drtv-pv-meta"><i class="w40"></i><span class="drtv-pv-watch" id="drtv-pv-watch"><?php esc_html_e( 'Watch on DrTalks', 'drtalks-videos' ); ?></span></div>
							<div class="drtv-pv-desc" id="drtv-pv-desc"><i></i><i></i><i class="w85"></i><i></i><i class="w55"></i></div>
							<span class="drtv-pv-more" id="drtv-pv-more"><?php esc_html_e( 'Show more', 'drtalks-videos' ); ?></span>
							<span class="drtv-pv-cta" id="drtv-pv-cta"></span>
							<div class="drtv-pv-transcript drtv-pv-blog-only"><span class="drtv-pv-tab"><?php esc_html_e( 'Transcript', 'drtalks-videos' ); ?></span><i></i><i class="w70"></i></div>
							<div class="drtv-pv-author"><u></u><span><i class="w55"></i><i class="w70"></i></span></div>
						</div>
						<div class="drtv-pv-transcript drtv-pv-transcript--side drtv-pv-video-only"><span class="drtv-pv-tab"><?php esc_html_e( 'Transcript', 'drtalks-videos' ); ?></span><i></i><i></i><i class="w70"></i><i></i><i class="w85"></i><i></i><i class="w55"></i></div>
					</div>
					<div class="drtv-pv-morevideos">
						<span class="drtv-pv-label"><?php esc_html_e( 'More videos', 'drtalks-videos' ); ?></span>
						<div><b></b><b></b><b></b></div>
					</div>
				</div>
			</div>
			<p class="drtv-cap"><?php esc_html_e( 'Updates as you type. Your theme sets the fonts.', 'drtalks-videos' ); ?></p>
		</aside>
	</div>

	<form class="drtv-card drtv-stack drtv-stack--tight" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( DrTalks_Install_Ping::SHARE_ACTION ); ?>">
		<input type="hidden" name="back" value="<?php echo esc_attr( DrTalks_Admin_Page::SLUG_APPEARANCE ); ?>">
		<?php wp_nonce_field( DrTalks_Install_Ping::SHARE_ACTION ); ?>
		<h2 class="drtv-h2"><?php esc_html_e( 'Sharing', 'drtalks-videos' ); ?></h2>
		<div class="drtv-toggle">
			<div>
				<label class="drtv-strong" for="drtv-share-versions"><?php esc_html_e( 'Share plugin and site version with DrTalks', 'drtalks-videos' ); ?></label>
				<p class="drtv-cap">
					<?php esc_html_e( 'Sends your site address and your plugin, WordPress and PHP versions, so we know which versions are in use. No content, visitor or customer data.', 'drtalks-videos' ); ?>
					<a href="https://drtalks.com/privacy-policy" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy policy', 'drtalks-videos' ); ?></a>
				</p>
			</div>
			<input id="drtv-share-versions" type="checkbox" role="switch" name="share" value="yes" <?php checked( DrTalks_Install_Ping::sharing() ); ?>>
		</div>
		<div><button type="submit" class="drtv-btn"><?php esc_html_e( 'Save sharing choice', 'drtalks-videos' ); ?></button></div>
	</form>
</div>

<?php require DRTALKS_VIDEOS_DIR . 'admin/views/partial-confirm.php'; ?>
