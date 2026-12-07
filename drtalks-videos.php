<?php
/**
 * Plugin Name:  DrTalks Videos
 * Description:  Sync and embed DrTalks expert videos on any WordPress site.
 * Version:      1.2.0
 * Author:       DrTalks
 * Author URI:   https://drtalks.com
 * License:      GPL-2.0-or-later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:  drtalks-videos
 * Requires at least: 6.5
 * Requires PHP: 8.0
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DRTALKS_VIDEOS_VERSION', '1.2.0' );
define( 'DRTALKS_VIDEOS_FILE', __FILE__ );
define( 'DRTALKS_VIDEOS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DRTALKS_VIDEOS_URL', plugin_dir_url( __FILE__ ) );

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
require_once DRTALKS_VIDEOS_DIR . 'includes/class-scheduler.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-ajax.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-metabox.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-block.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-shortcode.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-seo.php';
require_once DRTALKS_VIDEOS_DIR . 'includes/class-divi-compat.php';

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
}

function drtalks_videos_deactivate(): void {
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
add_action( 'init', [ 'DrTalks_Shortcode', 'init' ] );
DrTalks_SEO::init();
add_action( 'admin_menu', [ 'DrTalks_Admin_Page', 'add_menu' ] );
add_action( 'admin_init', [ 'DrTalks_Admin_Page', 'init' ] );
add_action( 'add_meta_boxes', [ 'DrTalks_Metabox', 'register' ] );
add_action( 'init', [ 'DrTalks_Block', 'register' ] );
DrTalks_Ajax::init();
DrTalks_Debug::init_admin();
DrTalks_Scheduler::init();
DrTalks_Divi_Compat::init();

// Ensure the Action Scheduler recurring action is always registered.
add_action( 'init', [ 'DrTalks_Scheduler', 'ensure_recurring_scheduled' ], 20 );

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
