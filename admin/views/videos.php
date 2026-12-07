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
						<button type="button" class="drtv-btn" data-drtv="open-grid-shortcode" aria-haspopup="dialog"><?php esc_html_e( 'Grid shortcode', 'drtalks-videos' ); ?></button>
					</div>
				<?php else : ?>
					<p class="drtv-strong"><?php esc_html_e( 'Turned off', 'drtalks-videos' ); ?></p>
					<p class="drtv-cap"><?php esc_html_e( 'Place videos on your own pages with the DrTalks Video block or a shortcode.', 'drtalks-videos' ); ?></p>
					<a class="drtv-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG_APPEARANCE ) ); ?>"><?php esc_html_e( 'Turn it on in Appearance', 'drtalks-videos' ); ?></a>
					<button type="button" class="drtv-btn" data-drtv="open-grid-shortcode" aria-haspopup="dialog"><?php esc_html_e( 'Grid shortcode', 'drtalks-videos' ); ?></button>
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

<div class="drtv drtv-modal" id="drtv-video-button" hidden>
	<form class="drtv-dialog" role="dialog" aria-modal="true" aria-labelledby="drtv-video-button-title" novalidate>
		<div>
			<h2 class="drtv-h2" id="drtv-video-button-title"><?php esc_html_e( 'Button For This Video', 'drtalks-videos' ); ?></h2>
			<p class="drtv-cap"><?php esc_html_e( 'Shown right after the description on this video\'s page.', 'drtalks-videos' ); ?></p>
		</div>
		<p class="drtv-strong drtv-rule" id="drtv-video-button-video"></p>

		<div class="drtv-stack drtv-stack--tight" role="radiogroup" aria-label="<?php esc_attr_e( 'Which button to show', 'drtalks-videos' ); ?>">
			<label class="drtv-choice">
				<input type="radio" name="drtv_button_mode" value="main">
				<span>
					<span class="drtv-strong"><?php esc_html_e( 'Use my main button', 'drtalks-videos' ); ?></span>
					<span class="drtv-cap">
						<?php
						$drtv_main_button = (string) get_option( 'drtalks_cta_text', '' );
						if ( $drtv_main_button !== '' && (string) get_option( 'drtalks_cta_url', '' ) !== '' ) {
							/* translators: %s: the main button's text. */
							echo esc_html( sprintf( __( '"%s", set in Appearance. Every video starts here.', 'drtalks-videos' ), $drtv_main_button ) );
						} else {
							esc_html_e( 'You haven\'t set one in Appearance yet, so no button shows. Every video starts here.', 'drtalks-videos' );
						}
						?>
					</span>
				</span>
			</label>
			<div class="drtv-choice">
				<label>
					<input type="radio" name="drtv_button_mode" value="own">
					<span>
						<span class="drtv-strong"><?php esc_html_e( 'Give this video its own button', 'drtalks-videos' ); ?></span>
						<span class="drtv-cap"><?php esc_html_e( 'Replaces your main button on this video only.', 'drtalks-videos' ); ?></span>
					</span>
				</label>
				<div class="drtv-two" id="drtv-video-button-fields">
					<div class="drtv-fieldrow">
						<label class="drtv-strong" for="drtv-video-button-text"><?php esc_html_e( 'Button text', 'drtalks-videos' ); ?></label>
						<input id="drtv-video-button-text" class="drtv-field drtv-field--full" type="text" maxlength="60" placeholder="<?php esc_attr_e( 'Book a call', 'drtalks-videos' ); ?>">
					</div>
					<div class="drtv-fieldrow">
						<label class="drtv-strong" for="drtv-video-button-url"><?php esc_html_e( 'Button link', 'drtalks-videos' ); ?></label>
						<input id="drtv-video-button-url" class="drtv-field drtv-field--full" type="url" placeholder="https://">
					</div>
				</div>
			</div>
			<label class="drtv-choice">
				<input type="radio" name="drtv_button_mode" value="none">
				<span>
					<span class="drtv-strong"><?php esc_html_e( 'No button on this video', 'drtalks-videos' ); ?></span>
					<span class="drtv-cap"><?php esc_html_e( 'Hides the button here even if you have a main one.', 'drtalks-videos' ); ?></span>
				</span>
			</label>
		</div>

		<p class="drtv-err" id="drtv-video-button-error" role="alert" hidden></p>
		<p class="drtv-cap"><?php esc_html_e( 'This stays put when DrTalks updates the video.', 'drtalks-videos' ); ?></p>
		<div class="drtv-row drtv-row--end">
			<button type="button" class="drtv-btn drtv-btn--quiet" data-drtv="close-video-button"><?php esc_html_e( 'Cancel', 'drtalks-videos' ); ?></button>
			<button type="submit" class="drtv-btn drtv-btn--pri" id="drtv-video-button-save"><?php esc_html_e( 'Save', 'drtalks-videos' ); ?></button>
		</div>
	</form>
</div>

<?php
// Shortcode builders. The switches and fields mirror what the shortcodes accept
// (DrTalks_Shortcode::render() and ::render_grid()); admin/js/app.js writes the
// shortcode from them, leaving out anything still at its default.
$drtv_parts = [
	'video'       => __( 'Player', 'drtalks-videos' ),
	'title'       => __( 'Title', 'drtalks-videos' ),
	'description' => __( 'Description', 'drtalks-videos' ),
	'button'      => __( 'Your button', 'drtalks-videos' ),
	'transcript'  => __( 'Transcript', 'drtalks-videos' ),
	'author'      => __( 'Expert', 'drtalks-videos' ),
	'guests'      => __( 'Guests', 'drtalks-videos' ),
];
// Shortcode attribute for each group of the "about" filter.
$drtv_about_atts = [
	'area'      => 'health_area',
	'condition' => 'condition',
	'symptom'   => 'symptom',
];
$drtv_about      = DrTalks_Post_Type::archive_about_options();
?>
<div class="drtv drtv-modal" id="drtv-video-shortcode" hidden>
	<div class="drtv-dialog" role="dialog" aria-modal="true" aria-labelledby="drtv-video-shortcode-title">
		<div>
			<h2 class="drtv-h2" id="drtv-video-shortcode-title"><?php esc_html_e( 'Shortcode For This Video', 'drtalks-videos' ); ?></h2>
			<p class="drtv-cap"><?php esc_html_e( 'Copy it, then paste it into any page or post.', 'drtalks-videos' ); ?></p>
		</div>
		<p class="drtv-strong drtv-rule" id="drtv-video-shortcode-video"></p>

		<div class="drtv-copyrow">
			<label class="screen-reader-text" for="drtv-video-shortcode-output"><?php esc_html_e( 'Shortcode', 'drtalks-videos' ); ?></label>
			<input id="drtv-video-shortcode-output" class="drtv-field drtv-field--full drtv-code" type="text" readonly>
			<button type="button" class="drtv-btn drtv-btn--pri" data-drtv="copy" data-copy=""><?php esc_html_e( 'Copy', 'drtalks-videos' ); ?></button>
		</div>

		<fieldset class="drtv-fieldset">
			<legend class="drtv-strong"><?php esc_html_e( 'What To Show', 'drtalks-videos' ); ?></legend>
			<p class="drtv-cap"><?php esc_html_e( 'Everything shows unless you turn it off. A part the video doesn\'t have is skipped on its own.', 'drtalks-videos' ); ?></p>
			<div class="drtv-switches">
				<?php foreach ( $drtv_parts as $drtv_att => $drtv_label ) : ?>
					<label class="drtv-switchrow" for="drtv-vs-<?php echo esc_attr( $drtv_att ); ?>">
						<span><?php echo esc_html( $drtv_label ); ?></span>
						<input id="drtv-vs-<?php echo esc_attr( $drtv_att ); ?>" type="checkbox" role="switch" data-att="<?php echo esc_attr( $drtv_att ); ?>" checked>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<div class="drtv-row drtv-row--end">
			<button type="button" class="drtv-btn drtv-btn--quiet" data-drtv="close-shortcode"><?php esc_html_e( 'Done', 'drtalks-videos' ); ?></button>
		</div>
	</div>
</div>

<div class="drtv drtv-modal" id="drtv-grid-shortcode" hidden>
	<div class="drtv-dialog" role="dialog" aria-modal="true" aria-labelledby="drtv-grid-shortcode-title">
		<div>
			<h2 class="drtv-h2" id="drtv-grid-shortcode-title"><?php esc_html_e( 'Videos Grid Shortcode', 'drtalks-videos' ); ?></h2>
			<p class="drtv-cap"><?php esc_html_e( 'Shows a few of your videos on any page, like the latest three on your homepage. Copy it, then paste it where you want the grid.', 'drtalks-videos' ); ?></p>
		</div>

		<div class="drtv-copyrow">
			<label class="screen-reader-text" for="drtv-grid-shortcode-output"><?php esc_html_e( 'Shortcode', 'drtalks-videos' ); ?></label>
			<input id="drtv-grid-shortcode-output" class="drtv-field drtv-field--full drtv-code" type="text" readonly>
			<button type="button" class="drtv-btn drtv-btn--pri" data-drtv="copy" data-copy=""><?php esc_html_e( 'Copy', 'drtalks-videos' ); ?></button>
		</div>

		<div class="drtv-two">
			<div class="drtv-fieldrow">
				<label class="drtv-strong" for="drtv-gs-count"><?php esc_html_e( 'How many videos', 'drtalks-videos' ); ?></label>
				<input id="drtv-gs-count" class="drtv-field drtv-field--num" type="number" min="1" max="24" value="3">
			</div>
			<div class="drtv-fieldrow">
				<label class="drtv-strong" for="drtv-gs-columns"><?php esc_html_e( 'In a row', 'drtalks-videos' ); ?></label>
				<input id="drtv-gs-columns" class="drtv-field drtv-field--num" type="number" min="1" max="6" value="3">
				<span class="drtv-cap"><?php esc_html_e( 'Phones show one.', 'drtalks-videos' ); ?></span>
			</div>
		</div>

		<?php if ( $drtv_experts ) : ?>
		<div class="drtv-fieldrow">
			<label class="drtv-strong" for="drtv-gs-expert"><?php esc_html_e( 'Videos from', 'drtalks-videos' ); ?></label>
			<select id="drtv-gs-expert" class="drtv-field drtv-field--full">
				<option value=""><?php esc_html_e( 'All my videos', 'drtalks-videos' ); ?></option>
				<?php foreach ( $drtv_experts as $drtv_e ) : ?>
					<option value="<?php echo esc_attr( $drtv_e['slug'] ); ?>"><?php echo esc_html( $drtv_e['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php endif; ?>

		<?php if ( $drtv_about ) : ?>
		<div class="drtv-fieldrow">
			<label class="drtv-strong" for="drtv-gs-about"><?php esc_html_e( 'Health area, condition or symptom', 'drtalks-videos' ); ?></label>
			<select id="drtv-gs-about" class="drtv-field drtv-field--full">
				<option value=""><?php esc_html_e( 'Any', 'drtalks-videos' ); ?></option>
				<?php foreach ( $drtv_about as $drtv_group ) : ?>
					<?php
					if ( ! isset( $drtv_about_atts[ $drtv_group['group'] ] ) ) {
						continue;
					}
					?>
					<optgroup label="<?php echo esc_attr( $drtv_group['label'] ); ?>">
						<?php foreach ( $drtv_group['terms'] as $drtv_term ) : ?>
							<?php $drtv_term_slug = (string) substr( strstr( (string) $drtv_term['value'], '.' ), 1 ); ?>
							<option value="<?php echo esc_attr( $drtv_term_slug ); ?>" data-att="<?php echo esc_attr( $drtv_about_atts[ $drtv_group['group'] ] ); ?>"><?php echo esc_html( $drtv_term['name'] ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
		</div>
		<?php endif; ?>

		<div class="drtv-fieldrow">
			<label class="drtv-strong" for="drtv-gs-order"><?php esc_html_e( 'Order', 'drtalks-videos' ); ?></label>
			<select id="drtv-gs-order" class="drtv-field drtv-field--full">
				<option value=""><?php esc_html_e( 'Same as your video page', 'drtalks-videos' ); ?></option>
				<option value="newest"><?php esc_html_e( 'Newest first', 'drtalks-videos' ); ?></option>
				<option value="oldest"><?php esc_html_e( 'Oldest first', 'drtalks-videos' ); ?></option>
			</select>
		</div>

		<div class="drtv-fieldrow">
			<label class="drtv-strong" for="drtv-gs-heading"><?php esc_html_e( 'Heading above the grid', 'drtalks-videos' ); ?></label>
			<input id="drtv-gs-heading" class="drtv-field drtv-field--full" type="text" maxlength="80" placeholder="<?php esc_attr_e( 'Latest videos', 'drtalks-videos' ); ?>">
			<span class="drtv-cap"><?php esc_html_e( 'Leave it empty for no heading.', 'drtalks-videos' ); ?></span>
		</div>

		<?php if ( $drtv_archive ) : ?>
		<label class="drtv-switchrow drtv-switchrow--wide" for="drtv-gs-link">
			<span>
				<span class="drtv-strong"><?php esc_html_e( 'Show an "All videos" link', 'drtalks-videos' ); ?></span>
				<span class="drtv-cap"><?php esc_html_e( 'Goes to your video page.', 'drtalks-videos' ); ?></span>
			</span>
			<input id="drtv-gs-link" type="checkbox" role="switch" checked>
		</label>
		<?php else : ?>
		<p class="drtv-cap"><?php esc_html_e( 'Your video page is turned off, so each video in the grid opens on DrTalks.com.', 'drtalks-videos' ); ?></p>
		<?php endif; ?>

		<div class="drtv-row drtv-row--end">
			<button type="button" class="drtv-btn drtv-btn--quiet" data-drtv="close-shortcode"><?php esc_html_e( 'Done', 'drtalks-videos' ); ?></button>
		</div>
	</div>
</div>

<?php require DRTALKS_VIDEOS_DIR . 'admin/views/partial-confirm.php'; ?>
