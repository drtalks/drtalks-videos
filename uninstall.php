<?php
/**
 * Uninstall handler for DrTalks Videos.
 *
 * Intentionally empty: deleting the plugin keeps its video posts and settings
 * in the database, so reinstalling the plugin picks them up again.
 *
 * This file exists so WordPress runs it instead of the uninstall callback that
 * versions before 1.2.0 registered with register_uninstall_hook(). That
 * callback no longer exists, and calling it would cause a fatal error when the
 * plugin is deleted. When this file is present, WordPress also removes that
 * stale callback from the uninstall_plugins option.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
