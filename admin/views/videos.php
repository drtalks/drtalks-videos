<?php
/**
 * Videos screen: connected experts, check status, and every video on the site.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters on an admin screen.
$drtv_tab    = ( isset( $_GET['tab'] ) && sanitize_key( wp_unslash( $_GET['tab'] ) ) === 'hidden' ) ? 'hidden' : 'site';
$drtv_expert = isset( $_GET['expert'] ) ? sanitize_title( wp_unslash( $_GET['expert'] ) ) : '';
$drtv_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$drtv_paged  = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
$drtv_added  = isset( $_GET['connected'] ) ? absint( wp_unslash( $_GET['connected'] ) ) : 0;
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$drtv_experts = DrTalks_Admin_Page::experts();
$drtv_status  = DrTalks_Admin_Page::check_status( $drtv_experts );
$drtv_hidden  = DrTalks_Admin_Page::hidden_videos();
$drtv_all     = DrTalks_Admin_Page::site_videos( $drtv_experts, '', '', 1 );
$drtv_removed = DrTalks_Admin_Page::removed_notice();
$drtv_base    = admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG );
$drtv_archive = get_option( 'drtalks_archive_enabled', true ) ? home_url( '/' . get_option( 'drtalks_archive_slug', 'podcast' ) . '/' ) : '';
?>
<div class="wrap drtv">
	<h1 class="drtv-h1"><?php esc_html_e( 'Videos', 'drtalks-videos' ); ?></h1>

	<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
		<?php require DRTALKS_VIDEOS_DIR . 'admin/views/partial-permalinks.php'; ?>
	<?php endif; ?>

	<?php if ( $drtv_added ) : ?>
		<div class="drtv-card drtv-card--tint drtv-row" role="status">
			<span class="drtv-ok"><?php esc_html_e( 'Connected. Your videos are on their way.', 'drtalks-videos' ); ?></span>
		</div>
	<?php endif; ?>

	<?php if ( $drtv_removed ) : ?>
		<div class="drtv-card drtv-card--tint drtv-row drtv-row--top" role="status" id="drtv-removed-notice">
			<div class="drtv-grow">
				<p class="drtv-strong">
					<?php
					/* translators: %d: number of videos. */
					echo esc_html( sprintf( _n( '%d video was taken down on DrTalks, so we removed it from your site', '%d videos were taken down on DrTalks, so we removed them from your site', count( $drtv_removed ), 'drtalks-videos' ), count( $drtv_removed ) ) );
					?>
				</p>
				<p class="drtv-cap"><?php echo esc_html( implode( ', ', array_slice( $drtv_removed, 0, 10 ) ) ); ?>. <?php esc_html_e( 'If they are published again on DrTalks, they come back on their own.', 'drtalks-videos' ); ?></p>
			</div>
			<button type="button" class="drtv-btn drtv-btn--quiet" data-drtv="dismiss"><?php esc_html_e( 'Dismiss', 'drtalks-videos' ); ?></button>
		</div>
	<?php endif; ?>

	<section class="drtv-card drtv-stack">
		<div class="drtv-row drtv-row--between">
			<div>
				<p class="drtv-eyebrow"><?php esc_html_e( 'Connected experts', 'drtalks-videos' ); ?></p>
				<?php if ( $drtv_experts ) : ?>
					<p class="drtv-cap">
						<?php
						/* translators: 1: experts connected, 2: maximum. */
						echo esc_html( sprintf( __( '%1$d of %2$d spots used', 'drtalks-videos' ), count( $drtv_experts ), max( DRTALKS_VIDEOS_MAX_EXPERTS, count( $drtv_experts ) ) ) );
						?>
					</p>
				<?php endif; ?>
			</div>
			<a class="drtv-btn" href="<?php echo esc_url( add_query_arg( 'view', 'experts', $drtv_base ) ); ?>">
				<?php echo $drtv_experts ? esc_html__( 'Manage experts', 'drtalks-videos' ) : esc_html__( 'Connect your profile', 'drtalks-videos' ); ?>
			</a>
		</div>

		<?php if ( $drtv_experts ) : ?>
			<div class="drtv-experts">
				<?php foreach ( $drtv_experts as $drtv_e ) : ?>
					<div class="drtv-expert">
						<?php DrTalks_Admin_Page::avatar( $drtv_e['name'], $drtv_e['photo_url'] ); ?>
						<div class="drtv-grow">
							<h3 class="drtv-h3"><?php echo esc_html( $drtv_e['name'] ); ?></h3>
							<?php if ( $drtv_e['state'] === 'gone' ) : ?>
								<p class="drtv-err"><?php esc_html_e( 'Profile no longer published on DrTalks', 'drtalks-videos' ); ?></p>
								<p class="drtv-cap"><?php esc_html_e( 'Their videos are off your site. If the profile is published again, they return.', 'drtalks-videos' ); ?></p>
							<?php elseif ( $drtv_e['state'] === 'adding' ) : ?>
								<div class="drtv-bar" aria-hidden="true"><span style="width:<?php echo esc_attr( $drtv_e['total'] ? min( 100, (int) round( 100 * $drtv_e['on_site'] / $drtv_e['total'] ) ) : 5 ); ?>%"></span></div>
								<p class="drtv-cap">
									<?php
									/* translators: 1: videos added so far, 2: total videos. */
									echo esc_html( sprintf( __( 'Adding videos. %1$d of %2$d so far.', 'drtalks-videos' ), $drtv_e['on_site'], $drtv_e['total'] ) );
									?>
								</p>
							<?php else : ?>
								<p class="drtv-cap">
									<?php
									/* translators: %d: number of videos. */
									echo esc_html( sprintf( _n( '%d video on your site', '%d videos on your site', $drtv_e['on_site'], 'drtalks-videos' ), $drtv_e['on_site'] ) );
									?>
								</p>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="drtv-cap"><?php esc_html_e( 'No profile is connected. Connect yours and your videos show up here and on your site.', 'drtalks-videos' ); ?></p>
		<?php endif; ?>

		<div class="drtv-split">
			<div>
				<p class="drtv-eyebrow"><?php esc_html_e( 'Your videos', 'drtalks-videos' ); ?></p>
				<p class="drtv-strong">
					<?php
					/* translators: %d: number of videos. */
					echo esc_html( sprintf( _n( '%d on your site', '%d on your site', $drtv_all['total'], 'drtalks-videos' ), $drtv_all['total'] ) );
					?>
				</p>
				<p class="drtv-status drtv-status--<?php echo esc_attr( $drtv_status['state'] ); ?>" id="drtv-status" role="status">
					<span class="drtv-status-title"><?php echo esc_html( $drtv_status['title'] ); ?></span>
				</p>
				<p class="drtv-cap" id="drtv-status-detail"><?php echo esc_html( $drtv_status['detail'] ); ?></p>
				<button type="button" class="drtv-btn" data-drtv="check-now" <?php disabled( $drtv_status['state'], 'checking' ); ?>>
					<?php echo $drtv_status['state'] === 'checking' ? esc_html__( 'Checking', 'drtalks-videos' ) : esc_html__( 'Check now', 'drtalks-videos' ); ?>
				</button>
			</div>
			<div>
				<p class="drtv-eyebrow"><?php esc_html_e( 'Your video page', 'drtalks-videos' ); ?></p>
				<?php if ( $drtv_archive ) : ?>
					<p class="drtv-strong drtv-break"><?php echo esc_html( $drtv_archive ); ?></p>
					<div class="drtv-actions">
						<a class="drtv-btn drtv-btn--pri" href="<?php echo esc_url( $drtv_archive ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View page', 'drtalks-videos' ); ?></a>
						<button type="button" class="drtv-btn" data-drtv="copy" data-copy="<?php echo esc_attr( $drtv_archive ); ?>"><?php esc_html_e( 'Copy link', 'drtalks-videos' ); ?></button>
					</div>
				<?php else : ?>
					<p class="drtv-strong"><?php esc_html_e( 'Turned off', 'drtalks-videos' ); ?></p>
					<p class="drtv-cap"><?php esc_html_e( 'Place videos on your own pages with the DrTalks Video block or a shortcode.', 'drtalks-videos' ); ?></p>
					<a class="drtv-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG_APPEARANCE ) ); ?>"><?php esc_html_e( 'Turn it on in Appearance', 'drtalks-videos' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="drtv-stack">
		<div class="drtv-row drtv-row--between">
			<div class="drtv-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Filter videos', 'drtalks-videos' ); ?>">
				<a role="tab" aria-selected="<?php echo $drtv_tab === 'site' ? 'true' : 'false'; ?>" class="drtv-btn <?php echo $drtv_tab === 'site' ? 'is-selected' : 'drtv-btn--quiet'; ?>" href="<?php echo esc_url( $drtv_base ); ?>">
					<?php
					/* translators: %d: number of videos. */
					echo esc_html( sprintf( __( 'On your site %d', 'drtalks-videos' ), $drtv_all['total'] ) );
					?>
				</a>
				<a role="tab" aria-selected="<?php echo $drtv_tab === 'hidden' ? 'true' : 'false'; ?>" class="drtv-btn <?php echo $drtv_tab === 'hidden' ? 'is-selected' : 'drtv-btn--quiet'; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'hidden', $drtv_base ) ); ?>">
					<?php
					/* translators: %d: number of videos. */
					echo esc_html( sprintf( __( 'Hidden %d', 'drtalks-videos' ), count( $drtv_hidden ) ) );
					?>
				</a>
			</div>

			<?php if ( $drtv_tab === 'site' ) : ?>
				<form class="drtv-row" id="drtv-list-form" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="<?php echo esc_attr( DrTalks_Admin_Page::SLUG ); ?>">
					<?php if ( count( $drtv_experts ) > 1 ) : ?>
						<label class="screen-reader-text" for="drtv-expert-filter"><?php esc_html_e( 'Show videos from', 'drtalks-videos' ); ?></label>
						<select id="drtv-expert-filter" name="expert" class="drtv-field">
							<option value=""><?php esc_html_e( 'All experts', 'drtalks-videos' ); ?></option>
							<?php foreach ( $drtv_experts as $drtv_e ) : ?>
								<option value="<?php echo esc_attr( $drtv_e['slug'] ); ?>" <?php selected( $drtv_expert, $drtv_e['slug'] ); ?>><?php echo esc_html( $drtv_e['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<label class="screen-reader-text" for="drtv-video-search"><?php esc_html_e( 'Search your videos', 'drtalks-videos' ); ?></label>
					<input id="drtv-video-search" class="drtv-field" type="search" name="s" value="<?php echo esc_attr( $drtv_search ); ?>" placeholder="<?php esc_attr_e( 'Search your videos', 'drtalks-videos' ); ?>">
					<button type="submit" class="drtv-btn"><?php esc_html_e( 'Search', 'drtalks-videos' ); ?></button>
				</form>
			<?php endif; ?>
		</div>

		<?php if ( $drtv_tab === 'hidden' ) : ?>
			<p class="drtv-cap drtv-narrow"><?php esc_html_e( 'These videos are off your site and stay off, even when we check DrTalks for new ones. Bring one back and its page returns at the same address. Until then, old links to a hidden video go to your video page.', 'drtalks-videos' ); ?></p>
			<?php if ( $drtv_hidden ) : ?>
				<div class="drtv-grid">
					<?php foreach ( $drtv_hidden as $drtv_c ) : ?>
						<?php DrTalks_Admin_Page::video_card( $drtv_c, 'hidden' ); ?>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="drtv-card drtv-narrow">
					<p class="drtv-strong"><?php esc_html_e( 'No hidden videos', 'drtalks-videos' ); ?></p>
					<p class="drtv-cap"><?php esc_html_e( 'To keep a video off your site, click Hide under it on the On your site tab.', 'drtalks-videos' ); ?></p>
				</div>
			<?php endif; ?>
		<?php else : ?>
			<div id="drtv-list" class="drtv-stack" aria-live="polite">
				<?php DrTalks_Admin_Page::render_video_list( $drtv_experts, $drtv_expert, $drtv_search, $drtv_paged ); ?>
			</div>

			<div class="drtv-row">
				<p class="drtv-cap drtv-grow"><?php esc_html_e( 'Titles, images, and descriptions come from DrTalks, so change them on your DrTalks profile. Hiding a video takes its page off your site until you bring it back. Removing applies to videos you added one by one. Videos marked Guest are ones where your expert appears on someone else\'s video.', 'drtalks-videos' ); ?></p>
			</div>
		<?php endif; ?>
	</section>

	<section class="drtv-card drtv-card--flat drtv-row">
		<div class="drtv-grow">
			<p class="drtv-strong"><?php esc_html_e( 'Want one video from someone else?', 'drtalks-videos' ); ?></p>
			<p class="drtv-cap"><?php esc_html_e( 'Pick a single video from any DrTalks expert. It shows next to yours.', 'drtalks-videos' ); ?></p>
		</div>
		<button type="button" class="drtv-btn" data-drtv="open-add-video"><?php esc_html_e( 'Add a single video', 'drtalks-videos' ); ?></button>
	</section>
</div>

<div class="drtv drtv-modal" id="drtv-add-video" hidden>
	<div class="drtv-dialog drtv-dialog--wide" role="dialog" aria-modal="true" aria-labelledby="drtv-add-video-title">
		<div>
			<h2 class="drtv-h2" id="drtv-add-video-title"><?php esc_html_e( 'Add A Single Video', 'drtalks-videos' ); ?></h2>
			<p class="drtv-cap"><?php esc_html_e( 'Pick any video on DrTalks. It shows on your video page next to yours.', 'drtalks-videos' ); ?></p>
		</div>
		<label class="screen-reader-text" for="drtv-add-video-search"><?php esc_html_e( 'Search DrTalks videos', 'drtalks-videos' ); ?></label>
		<input id="drtv-add-video-search" class="drtv-field drtv-field--full" type="search" placeholder="<?php esc_attr_e( 'Search by title or expert name', 'drtalks-videos' ); ?>">
		<div id="drtv-add-video-results" class="drtv-results" aria-live="polite"></div>
		<div class="drtv-row drtv-row--between">
			<p class="drtv-cap" id="drtv-add-video-count"></p>
			<button type="button" class="drtv-btn drtv-btn--pri" data-drtv="close-add-video"><?php esc_html_e( 'Done', 'drtalks-videos' ); ?></button>
		</div>
	</div>
</div>

<?php require DRTALKS_VIDEOS_DIR . 'admin/views/partial-confirm.php'; ?>
