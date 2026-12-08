<?php
/**
 * Help screen: plain answers for site owners first, developer docs one click away.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$drtv_faq = [
	[
		__( 'A video page shows "not found"', 'drtalks-videos' ),
		__( 'Your site is using plain links. Open the Videos screen and choose Switch it for me.', 'drtalks-videos' ),
	],
	[
		__( 'My newest video is missing', 'drtalks-videos' ),
		__( 'New videos arrive within a day. To get them right away, open the Videos screen and click Check now.', 'drtalks-videos' ),
	],
	[
		__( 'A video disappeared from my site', 'drtalks-videos' ),
		__( 'It was taken down on DrTalks, so it came off your site too. If it is published again, it returns on its own.', 'drtalks-videos' ),
	],
	[
		__( 'I changed a title on DrTalks and my site still shows the old one', 'drtalks-videos' ),
		__( 'Changes arrive within a day. Click Check now on the Videos screen to bring them in sooner.', 'drtalks-videos' ),
	],
	[
		__( 'The health area, condition or symptom filter isn\'t on my video page', 'drtalks-videos' ),
		__( 'It shows once your videos have health areas, conditions or symptoms on DrTalks. They arrive with the daily check. Click Check now on the Videos screen to bring them in sooner.', 'drtalks-videos' ),
	],
	[
		__( 'My name or photo looks wrong', 'drtalks-videos' ),
		__( 'These come from your DrTalks expert page. Update them there and your site follows within a day.', 'drtalks-videos' ),
	],
	[
		__( 'I removed the plugin by mistake', 'drtalks-videos' ),
		__( 'Install it again. Your videos and choices are still saved.', 'drtalks-videos' ),
	],
];
?>
<div class="wrap drtv drtv--narrow">
	<header>
		<h1 class="drtv-h1"><?php esc_html_e( 'Help', 'drtalks-videos' ); ?></h1>
		<p class="drtv-lead"><?php esc_html_e( 'Short answers first. Developer docs at the bottom.', 'drtalks-videos' ); ?></p>
	</header>

	<section class="drtv-card drtv-stack">
		<h2 class="drtv-h2"><?php esc_html_e( 'Put A Video On Any Page', 'drtalks-videos' ); ?></h2>
		<div class="drtv-two">
			<div class="drtv-tintbox">
				<p class="drtv-eyebrow"><?php esc_html_e( 'In the editor', 'drtalks-videos' ); ?></p>
				<p class="drtv-strong"><?php esc_html_e( 'Add the DrTalks Video block', 'drtalks-videos' ); ?></p>
				<p class="drtv-cap"><?php esc_html_e( 'Click the plus button, search for DrTalks Video, then pick a video.', 'drtalks-videos' ); ?></p>
			</div>
			<div class="drtv-tintbox">
				<p class="drtv-eyebrow"><?php esc_html_e( 'Anywhere else', 'drtalks-videos' ); ?></p>
				<p class="drtv-strong"><?php esc_html_e( 'Paste a shortcode', 'drtalks-videos' ); ?></p>
				<p class="drtv-cap"><?php esc_html_e( 'On the Videos screen, click Shortcode under any video, then paste it where you want it.', 'drtalks-videos' ); ?></p>
			</div>
			<div class="drtv-tintbox">
				<p class="drtv-eyebrow"><?php esc_html_e( 'A few at once', 'drtalks-videos' ); ?></p>
				<p class="drtv-strong"><?php esc_html_e( 'Add the DrTalks Videos Grid block', 'drtalks-videos' ); ?></p>
				<p class="drtv-cap"><?php esc_html_e( 'Shows your newest videos in a grid, like three on your homepage. In a page builder, paste this shortcode instead:', 'drtalks-videos' ); ?> <code>[drtalks_videos]</code></p>
			</div>
		</div>
	</section>

	<section class="drtv-card">
		<h2 class="drtv-h2"><?php esc_html_e( 'Make It Yours', 'drtalks-videos' ); ?></h2>
		<div class="drtv-faq">
			<p class="drtv-strong"><?php esc_html_e( 'Add your own button under every video', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap"><?php esc_html_e( 'In Appearance, fill in Your Main Button with its text and link, like a booking page or your newsletter. It shows after the description on every video.', 'drtalks-videos' ); ?></p>
		</div>
		<div class="drtv-faq">
			<p class="drtv-strong"><?php esc_html_e( 'Give one video a different button, or none', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap"><?php esc_html_e( 'On the Videos screen, click Add a button under that video. Its button stays put when DrTalks updates the video.', 'drtalks-videos' ); ?></p>
		</div>
		<div class="drtv-faq">
			<p class="drtv-strong"><?php esc_html_e( 'Match your site\'s colors', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap"><?php esc_html_e( 'In Appearance, pick an Accent Color. Buttons, links and page numbers use it. Fonts come from your theme.', 'drtalks-videos' ); ?></p>
		</div>
		<div class="drtv-faq">
			<p class="drtv-strong"><?php esc_html_e( 'Keep long descriptions short', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap"><?php esc_html_e( 'In Appearance, turn on Shorten long descriptions. Visitors see the first few lines and a Show more link. Search engines still read the whole description.', 'drtalks-videos' ); ?></p>
		</div>
	</section>

	<section class="drtv-card">
		<h2 class="drtv-h2"><?php esc_html_e( 'Something Not Working', 'drtalks-videos' ); ?></h2>
		<?php foreach ( $drtv_faq as $drtv_item ) : ?>
			<div class="drtv-faq">
				<p class="drtv-strong"><?php echo esc_html( $drtv_item[0] ); ?></p>
				<p class="drtv-cap"><?php echo esc_html( $drtv_item[1] ); ?></p>
			</div>
		<?php endforeach; ?>
		<div class="drtv-faq">
			<p class="drtv-strong"><?php esc_html_e( 'What does the video player load for my visitors?', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap">
				<?php esc_html_e( 'The player comes from DrTalks and loads DrTalks analytics and marketing tools in your visitor\'s browser. If your site has a cookie banner, include embedded DrTalks videos in it.', 'drtalks-videos' ); ?>
				<a href="https://drtalks.com/privacy-policy" target="_blank" rel="noopener"><?php esc_html_e( 'Read the DrTalks privacy policy', 'drtalks-videos' ); ?></a>
			</p>
		</div>
	</section>

	<section class="drtv-card drtv-card--flat drtv-row drtv-row--between">
		<div class="drtv-grow">
			<p class="drtv-strong"><?php esc_html_e( 'For developers', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap"><?php esc_html_e( 'Every shortcode and its options, theme template overrides, custom queries, and filters.', 'drtalks-videos' ); ?></p>
		</div>
		<a class="drtv-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG_DOCS ) ); ?>"><?php esc_html_e( 'Open developer docs', 'drtalks-videos' ); ?></a>
	</section>

	<section class="drtv-card drtv-card--tint">
		<p class="drtv-strong"><?php esc_html_e( 'Still stuck?', 'drtalks-videos' ); ?></p>
		<p class="drtv-cap">
			<?php esc_html_e( 'Email the DrTalks team at', 'drtalks-videos' ); ?>
			<a href="mailto:support@drtalks.com">support@drtalks.com</a>.
			<?php esc_html_e( 'Tell us your site address and what you see.', 'drtalks-videos' ); ?>
		</p>
	</section>

	<section class="drtv-card drtv-card--flat drtv-row drtv-row--between">
		<div class="drtv-grow">
			<p class="drtv-strong"><?php esc_html_e( 'Remove everything', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap"><?php esc_html_e( 'Deletes every DrTalks video from this site, disconnects your experts and clears your settings. Use it to start over, or before you delete the plugin for good. Your videos on DrTalks are not touched.', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap" id="drtv-wipe-status" role="status" hidden></p>
		</div>
		<button type="button" class="drtv-btn" data-drtv="wipe" aria-haspopup="dialog"><?php esc_html_e( 'Remove everything', 'drtalks-videos' ); ?></button>
	</section>
</div>
<?php require DRTALKS_VIDEOS_DIR . 'admin/views/partial-confirm.php'; ?>
