<?php
/**
 * Plugin Name:  DrTalks Videos
 * Description:  Sync and embed DrTalks expert videos on any WordPress site.
 * Version:      1.3.3
 * Author:       DrTalks
 * Author URI:   https://drtalks.com
 * License:      GPL-2.0-or-later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:  drtalks-videos
 * Requires at least: 6.9
 * Requires PHP: 8.0
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DRTALKS_VIDEOS_VERSION', '1.3.3' );
define( 'DRTALKS_VIDEOS_FILE', __FILE__ );
define( 'DRTALKS_VIDEOS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DRTALKS_VIDEOS_URL', plugin_dir_url( __FILE__ ) );

// Most sites connect one expert. The cap keeps the load on DrTalks.com down.
// Sites that connected more under an older version keep the ones they have.
define( 'DRTALKS_VIDEOS_MAX_EXPERTS', 3 );
// Bumped when stored data or schedules need a one-time upgrade (see drtalks_videos_maybe_upgrade()).
define( 'DRTALKS_VIDEOS_DB_VERSION', 4 );

if ( ! defined( 'DRTALKS_API_URL' ) ) {
	define( 'DRTALKS_API_URL', 'https://account.drtalks.com/wp-json/drtalks/v1' );
}

// Action Scheduler — must load before anything that calls as_* functions.
// The library auto-picks the newest version across all plugins that bundle it.
require_once DRTALKS_VIDEOS_DIR . 'libraries/action-scheduler/action-scheduler.php';

// Debug logger must load first — other classes reference DrTalks_Debug::log().
require_once DRTALKS_VIDEOS_DIR . 'includes/class-debug.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/functions.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/vtt-parser.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/template-functions.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-post-type.php';
require_once DRTALKS_VIDEOS_DIR . 'admin/class-admin-page.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-api-client.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-sync.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-check.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-scheduler.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-ajax.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-admin-api.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-metabox.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-block.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-shortcode.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-seo.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-divi-compat.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-touchpoints.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-rest.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-install-ping.php';

register_activation_hook( __FILE__, 'drtalks_videos_activate' );
register_deactivation_hook( __FILE__, 'drtalks_videos_deactivate' );
// No uninstall cleanup by design: video posts and settings stay in the database
// so reinstalling the plugin picks them up again. uninstall.php is a guard only.

function drtalks_videos_activate(): void {
	DrTalks_Post_Type::register();
	flush_rewrite_rules( false );
	if ( class_exists( 'DrTalks_Scheduler' ) ) {
		DrTalks_Scheduler::ensure_recurring_scheduled();
	}
	DrTalks_Touchpoints::on_activation();
}

function drtalks_videos_deactivate(): void {
	DrTalks_Install_Ping::on_deactivation();
	if ( class_exists( 'DrTalks_Scheduler' ) ) {
		DrTalks_Scheduler::unschedule_recurring();
	}
	flush_rewrite_rules( false );
}

// Boot all classes.
add_action( 'init', [ 'DrTalks_Post_Type', 'register' ] );
add_action( 'init', [ 'DrTalks_Post_Type', 'init_templates' ] );
// Priority 99: must run after themes that also hook pre_get_posts to force an
// archive posts_per_page (e.g. Divi's et_custom_posts_per_page at priority 10),
// otherwise the plugin's drtalks_videos_per_page setting gets overridden.
add_action( 'pre_get_posts', [ 'DrTalks_Post_Type', 'filter_archive_query' ], 99 );
// Search on the video page also looks in descriptions and transcripts.
add_filter( 'posts_search', [ 'DrTalks_Post_Type', 'deep_search' ], 10, 2 );
add_action( 'template_redirect', [ 'DrTalks_Post_Type', 'redirect_hidden' ] );
add_action( 'init', [ 'DrTalks_Shortcode', 'init' ] );
DrTalks_SEO::init();
add_action( 'admin_menu', [ 'DrTalks_Admin_Page', 'add_menu' ] );
add_action( 'admin_init', [ 'DrTalks_Admin_Page', 'init' ] );
add_action( 'add_meta_boxes', [ 'DrTalks_Metabox', 'register' ] );
add_action( 'init', [ 'DrTalks_Block', 'register' ] );
DrTalks_Ajax::init();
DrTalks_Admin_Api::init();
DrTalks_Debug::init_admin();
DrTalks_Scheduler::init();
DrTalks_Divi_Compat::init();
DrTalks_Touchpoints::init();
DrTalks_Rest::init();
DrTalks_Install_Ping::init();

// Ensure the Action Scheduler recurring action is always registered.
add_action( 'init', [ 'DrTalks_Scheduler', 'ensure_recurring_scheduled' ], 20 );

/**
 * One-time upgrade for sites that already run the plugin.
 *
 * DB version 2: the check is fixed at daily (it used to follow the
 * drtalks_sync_schedule option), and the first check after the upgrade
 * re-downloads every video once, so existing videos get their DrTalks.com
 * publish date, id, current title and anything that changed since they synced.
 *
 * DB version 3: the same one-time re-download, so existing videos get their
 * health areas, conditions and symptoms for the filter on the video page.
 * Also: Video style became the default single-video layout. A site already
 * running the plugin that never picked a layout keeps Blog style, so its
 * pages don't change on update.
 *
 * DB version 4: the debug log moved from wp-content to a protected folder in
 * uploads. The old file is removed. Nothing is re-downloaded for this step.
 */
function drtalks_videos_maybe_upgrade(): void {
	$from = (int) get_option( 'drtalks_videos_db_version', 1 );
	if ( $from >= DRTALKS_VIDEOS_DB_VERSION ) {
		return;
	}

	if ( $from < 3 ) {
		// A new install has nothing connected yet and takes the new default.
		$existing_site = get_option( 'drtalks_setup_done' )
			|| json_decode( (string) get_option( 'drtalks_expert_slugs', '[]' ), true )
			|| json_decode( (string) get_option( 'drtalks_selected_videos', '[]' ), true );
		if ( $existing_site && get_option( 'drtalks_video_template_style', null ) === null ) {
			update_option( 'drtalks_video_template_style', 'theme' );
		}

		update_option( DrTalks_Check::FORCE_OPTION, 1, false );
		DrTalks_Scheduler::reschedule_recurring();
	}

	DrTalks_Debug::delete_legacy_logs();

	update_option( 'drtalks_videos_db_version', DRTALKS_VIDEOS_DB_VERSION, false );
}
// Priority 25: after Action Scheduler has loaded and the recurring action exists.
add_action( 'init', 'drtalks_videos_maybe_upgrade', 25 );

add_action( 'admin_notices', function () {
	$error = get_transient( 'drtalks_sync_error' );
	if ( $error ) {
		printf(
			'<div class="notice notice-warning is-dismissible"><p><strong>DrTalks sync failed:</strong> %s <a href="%s">Retry Now</a></p></div>',
			esc_html( $error ),
			esc_url( wp_nonce_url( admin_url( 'admin.php?page=drtalks-videos&drtalks_retry=1' ), 'drtalks_retry_sync' ) )
		);
	}
} );
