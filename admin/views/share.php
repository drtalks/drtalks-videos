<?php
/**
 * Before You Start: the first screen of the plugin. One question, Share or
 * Skip, shown on every plugin screen until it is answered. Nothing is sent to
 * DrTalks unless the answer is Share (see DrTalks_Install_Ping).
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$drtv_sent  = [
	__( 'Your site address', 'drtalks-videos' ),
	__( 'The plugin version', 'drtalks-videos' ),
	__( 'Your WordPress and PHP versions', 'drtalks-videos' ),
	__( 'Whether the plugin was just connected, updated or deactivated', 'drtalks-videos' ),
];
$drtv_never = [
	__( 'Your posts, pages or videos', 'drtalks-videos' ),
	__( 'Anything about your visitors', 'drtalks-videos' ),
	__( 'Customer or order details', 'drtalks-videos' ),
];
?>
<div class="wrap drtv">
	<header class="drtv-narrow">
		<p class="drtv-eyebrow"><?php esc_html_e( 'Welcome to DrTalks Videos', 'drtalks-videos' ); ?></p>
		<h1 class="drtv-h1"><?php esc_html_e( 'Before You Start', 'drtalks-videos' ); ?></h1>
		<p class="drtv-lead"><?php esc_html_e( 'One quick question before setup. Choose an option to continue.', 'drtalks-videos' ); ?></p>
	</header>

	<form class="drtv-card drtv-card--nopad drtv-narrow" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( DrTalks_Install_Ping::SHARE_ACTION ); ?>">
		<?php wp_nonce_field( DrTalks_Install_Ping::SHARE_ACTION ); ?>
		<div class="drtv-consent-body">
			<div class="drtv-consent-intro">
				<span class="drtv-consent-icon" aria-hidden="true"></span>
				<div>
					<h2 class="drtv-h2"><?php esc_html_e( 'Help Us Support Your Site', 'drtalks-videos' ); ?></h2>
					<p class="drtv-lead"><?php esc_html_e( 'Can DrTalks Videos share a few details about your site with DrTalks? It tells us which versions are in use, so we can fix problems faster.', 'drtalks-videos' ); ?></p>
				</div>
			</div>
			<div class="drtv-two">
				<div class="drtv-consent-box">
					<p class="drtv-eyebrow"><?php esc_html_e( 'What we get', 'drtalks-videos' ); ?></p>
					<ul class="drtv-consent-list drtv-consent-list--yes">
						<?php foreach ( $drtv_sent as $drtv_item ) : ?>
						<li><?php echo esc_html( $drtv_item ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div class="drtv-consent-box">
					<p class="drtv-eyebrow"><?php esc_html_e( 'What we never get', 'drtalks-videos' ); ?></p>
					<ul class="drtv-consent-list drtv-consent-list--no">
						<?php foreach ( $drtv_never as $drtv_item ) : ?>
						<li><?php echo esc_html( $drtv_item ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
			<p class="drtv-cap">
				<?php esc_html_e( 'Nothing is sent unless you choose Share. You can change this anytime under Appearance.', 'drtalks-videos' ); ?>
				<a href="https://drtalks.com/privacy-policy" target="_blank" rel="noopener"><?php esc_html_e( 'DrTalks privacy policy', 'drtalks-videos' ); ?></a>
			</p>
		</div>
		<div class="drtv-consent-foot">
			<button type="submit" name="share" value="yes" class="drtv-btn drtv-btn--pri"><?php esc_html_e( 'Share and continue', 'drtalks-videos' ); ?></button>
			<button type="submit" name="share" value="no" class="drtv-btn"><?php esc_html_e( 'Skip', 'drtalks-videos' ); ?></button>
			<p class="drtv-cap drtv-consent-next"><?php esc_html_e( 'Either choice takes you to setup. Next: connect your DrTalks profile.', 'drtalks-videos' ); ?></p>
		</div>
	</form>
</div>
