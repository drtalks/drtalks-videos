<?php
/**
 * Connect Your DrTalks Profile (first run) and Manage Experts.
 * Same picker, two headings. The search results and the picks tray are drawn
 * by app.js from drtalksApp.picks.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$drtv_manage = DrTalks_Admin_Page::videos_view() === 'manage';
$drtv_base   = admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG );
?>
<div class="wrap drtv">
	<header class="drtv-narrow">
		<?php if ( $drtv_manage ) : ?>
			<p class="drtv-cap"><a href="<?php echo esc_url( $drtv_base ); ?>"><?php esc_html_e( 'Back to Videos', 'drtalks-videos' ); ?></a></p>
			<h1 class="drtv-h1"><?php esc_html_e( 'Manage Experts', 'drtalks-videos' ); ?></h1>
			<p class="drtv-lead">
				<?php
				/* translators: %d: maximum number of experts. */
				echo esc_html( sprintf( __( 'Add, remove, or swap the experts whose videos show on your site. You can have up to %d.', 'drtalks-videos' ), DRTALKS_VIDEOS_MAX_EXPERTS ) );
				?>
			</p>
		<?php else : ?>
			<p class="drtv-eyebrow"><?php esc_html_e( 'Welcome to DrTalks Videos', 'drtalks-videos' ); ?></p>
			<h1 class="drtv-h1"><?php esc_html_e( 'Connect Your DrTalks Profile', 'drtalks-videos' ); ?></h1>
			<p class="drtv-lead">
				<?php
				/* translators: %d: maximum number of experts. */
				echo esc_html( sprintf( __( 'Find yourself below and your videos start showing up on your site. Most people add only themselves. You can add up to %d experts.', 'drtalks-videos' ), DRTALKS_VIDEOS_MAX_EXPERTS ) );
				?>
			</p>
		<?php endif; ?>
	</header>

	<section class="drtv-card drtv-card--nopad drtv-narrow">
		<div class="drtv-pad drtv-stack drtv-stack--tight">
			<label class="drtv-strong" for="drtv-expert-search"><?php esc_html_e( 'Search by name', 'drtalks-videos' ); ?></label>
			<input id="drtv-expert-search" class="drtv-field drtv-field--full" type="search" autocomplete="off" placeholder="<?php esc_attr_e( 'Jane Smith', 'drtalks-videos' ); ?>">
			<p class="drtv-cap" id="drtv-expert-hint"><?php esc_html_e( 'Use the name on the DrTalks expert page.', 'drtalks-videos' ); ?></p>
		</div>
		<div id="drtv-expert-results" aria-live="polite"></div>

		<div class="drtv-tray drtv-stack drtv-stack--tight">
			<div class="drtv-row drtv-row--between">
				<h2 class="drtv-h3"><?php esc_html_e( 'Your Picks', 'drtalks-videos' ); ?></h2>
				<p class="drtv-cap" id="drtv-picks-count" role="status"></p>
			</div>
			<div id="drtv-picks" class="drtv-stack drtv-stack--tight"></div>

			<div class="drtv-toggle drtv-toggle--boxed">
				<div>
					<label class="drtv-strong" for="drtv-include-guests"><?php esc_html_e( 'Include guest appearances', 'drtalks-videos' ); ?></label>
					<p class="drtv-cap"><?php esc_html_e( 'Also show videos where your experts appear as a guest on someone else\'s video. Turn this off to show only the videos they host.', 'drtalks-videos' ); ?></p>
				</div>
				<input id="drtv-include-guests" type="checkbox" role="switch" <?php checked( DrTalks_Check::include_guests() ); ?>>
			</div>

			<p class="drtv-err" id="drtv-save-error" role="alert" hidden></p>
			<div class="drtv-row">
				<button type="button" class="drtv-btn drtv-btn--pri" id="drtv-save-experts">
					<?php echo $drtv_manage ? esc_html__( 'Save changes', 'drtalks-videos' ) : esc_html__( 'Connect and continue', 'drtalks-videos' ); ?>
				</button>
				<?php if ( $drtv_manage ) : ?>
					<a class="drtv-btn" href="<?php echo esc_url( $drtv_base ); ?>"><?php esc_html_e( 'Cancel', 'drtalks-videos' ); ?></a>
				<?php else : ?>
					<p class="drtv-cap"><?php esc_html_e( 'You can add or remove experts later.', 'drtalks-videos' ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $drtv_manage ) : ?>
				<p class="drtv-cap"><?php esc_html_e( 'Removing an expert takes their videos off your site, and so does turning off guest appearances. We ask you to confirm first.', 'drtalks-videos' ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
		<?php require DRTALKS_VIDEOS_DIR . 'admin/views/partial-permalinks.php'; ?>
	<?php endif; ?>

	<?php if ( ! $drtv_manage ) : ?>
		<p class="drtv-cap">
			<?php esc_html_e( 'Do not see the right person, or only want a few videos?', 'drtalks-videos' ); ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG_HELP ) ); ?>"><?php esc_html_e( 'Get help', 'drtalks-videos' ); ?></a>
			<?php esc_html_e( 'or', 'drtalks-videos' ); ?>
			<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'drtalks_skip_setup', 1, $drtv_base ), 'drtalks_skip_setup' ) ); ?>"><?php esc_html_e( 'skip and choose videos one by one', 'drtalks-videos' ); ?></a>
		</p>
	<?php endif; ?>
</div>

<?php require DRTALKS_VIDEOS_DIR . 'admin/views/partial-confirm.php'; ?>
