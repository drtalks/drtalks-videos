<?php
/**
 * Uninstall cleanup for DrTalks Videos.
 *
 * Runs when the plugin is deleted from Plugins → Installed Plugins. WordPress
 * loads this file in place of the plugin, so only core functions are available.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete all drtalks_video CPT posts and their meta.
$drtalks_post_ids = get_posts(
	[
		'post_type'      => 'drtalks_video',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	]
);
foreach ( $drtalks_post_ids as $drtalks_post_id ) {
	wp_delete_post( $drtalks_post_id, true );
}

// Delete all transcript transients. Core has no API for deleting transients by
// prefix, so this is a one-off direct query at uninstall time (nothing to cache).
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk delete by prefix at uninstall; no core API exists.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_drtalks_transcript_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_drtalks_transcript_' ) . '%'
	)
);

// Delete plugin options.
delete_option( 'drtalks_archive_slug' );
delete_option( 'drtalks_archive_heading' );
delete_option( 'drtalks_show_watch_button' );
delete_option( 'drtalks_archive_enabled' );
delete_option( 'drtalks_selected_videos' );
delete_option( 'drtalks_expert_slugs' );
delete_option( 'drtalks_experts_meta' );
delete_option( 'drtalks_hidden_videos' );
delete_option( 'drtalks_sync_schedule' );
delete_option( 'drtalks_video_template_style' );
// Legacy option from pre-rework single-expert design.
delete_option( 'drtalks_expert_slug' );
