<?php
/**
 * Tells DrTalks.com which version of the plugin this site runs.
 *
 * Nothing is sent until the site is connected (DrTalks_Admin_Page::needs_setup()
 * is false). After that: right away, on every plugin, WordPress or PHP version
 * change, once a day with the daily check, and once on deactivation. Each ping
 * carries the site address, the plugin version, the WordPress and PHP versions
 * and the event. Disclosed under External services in readme.txt.
 *
 * Developers can turn it off with:
 *     add_filter( 'drtalks_videos_send_install_ping', '__return_false' );
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Install_Ping {

	const PLUGIN = 'drtalks-videos';
	/** [ 'sig' => string, 'at' => int ] from the last ping. Missing until the first one. */
	const OPTION = 'drtalks_install_ping';
	/** Under a day, so the daily check always sends its heartbeat. */
	const HEARTBEAT_AFTER = 20 * HOUR_IN_SECONDS;

	public static function init(): void {
		// Cheap when nothing changed: one option read and a string compare.
		add_action( 'admin_init', [ __CLASS__, 'maybe_send' ] );
		// The daily check, so sites nobody logs in to still report.
		add_action( DrTalks_Scheduler::HOOK_SYNC_ALL, [ __CLASS__, 'maybe_send' ], 20 );
	}

	public static function maybe_send(): void {
		if ( ! self::enabled() ) {
			return;
		}

		$last = get_option( self::OPTION );
		$sig  = self::signature();

		if ( ! is_array( $last ) || empty( $last['sig'] ) ) {
			$event = 'activate';
		} elseif ( $last['sig'] !== $sig ) {
			$event = 'update';
		} elseif ( time() - (int) ( $last['at'] ?? 0 ) >= self::HEARTBEAT_AFTER ) {
			$event = 'heartbeat';
		} else {
			return;
		}

		self::send( $event );
		update_option( self::OPTION, [ 'sig' => $sig, 'at' => time() ], false );
	}

	/** Called from the deactivation hook. */
	public static function on_deactivation(): void {
		if ( self::enabled() && get_option( self::OPTION ) ) {
			self::send( 'deactivate' );
		}
		// Reactivating starts over with an 'activate' ping.
		delete_option( self::OPTION );
	}

	private static function enabled(): bool {
		if ( DrTalks_Admin_Page::needs_setup() ) {
			return false;
		}
		return (bool) apply_filters( 'drtalks_videos_send_install_ping', true );
	}

	/** Changes whenever something the ping reports changes. */
	private static function signature(): string {
		return implode( '|', [ DRTALKS_VIDEOS_VERSION, get_bloginfo( 'version' ), PHP_VERSION, home_url() ] );
	}

	/** Fire and forget: the site never waits on DrTalks.com for this. */
	private static function send( string $event ): void {
		$response = wp_remote_post( rtrim( DRTALKS_API_URL, '/' ) . '/plugin-installs/ping', [
			'timeout'  => 5,
			'blocking' => false,
			'headers'  => [ 'Content-Type' => 'application/json' ],
			'body'     => wp_json_encode( [
				'plugin'      => self::PLUGIN,
				'version'     => DRTALKS_VIDEOS_VERSION,
				'site_url'    => home_url(),
				'wp_version'  => get_bloginfo( 'version' ),
				'php_version' => PHP_VERSION,
				'event'       => $event,
			] ),
		] );

		if ( is_wp_error( $response ) ) {
			DrTalks_Debug::error( 'Install ping failed', [ 'event' => $event, 'error' => $response->get_error_message() ] );
		}
	}
}
