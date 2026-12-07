<?php
/**
 * Archive template for drtalks_video CPT — classic themes only.
 * Block themes use archive-drtalks_video.html, which places the same content
 * through the drtalks-videos/archive block.
 *
 * The page itself (heading, search, filters, grid, page links) lives in
 * content-archive.php, so both theme types draw the same markup.
 *
 * Override: copy to yourtheme/drtalks-videos/archive-drtalks_video.php
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wp_query;

// Built before get_header() so the stylesheet and script are enqueued in time.
$drtalks_archive_html = drtalks_render_archive( $wp_query );

get_header();

echo $drtalks_archive_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content-archive.php and the card template escape every value.

get_footer();
