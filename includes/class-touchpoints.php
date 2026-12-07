<?php
/**
 * The places the plugin shows up outside its own screens: the redirect after
 * activation, the connect reminder, the Plugins list links and the Divi note.
 *
 * These sit on WordPress screens, so they use WordPress notice styling.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Touchpoints {

	const REDIRECT_TRANSIENT = 'drtalks_activation_redirect';
	/** 'dismissed' once the owner clicks Not now. */
	const CONNECT_OPTION = 'drtalks_connect_notice';
	/** 'pending' from activation until the owner clicks I did this, then 'done'. */
	const DIVI_OPTION = 'drtalks_divi_notice';

	public static function init(): void {
		add_action( 'admin_init', [ __CLASS__, 'handle_dismiss' ] );
		add_action( 'admin_init', [ __CLASS__, 'maybe_redirect_after_activation' ] );
		add_action( 'admin_notices', [ __CLASS__, 'connect_notice' ] );
		add_action( 'admin_notices', [ __CLASS__, 'divi_notice' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( DRTALKS_VIDEOS_FILE ), [ __CLASS__, 'action_links' ] );
	}

	/** Called from the activation hook. */
	public static function on_activation(): void {
		set_transient( self::REDIRECT_TRANSIENT, 1, MINUTE_IN_SECONDS );
		// add_option() never overwrites, so reactivating doesn't bring the note back.
		add_option( self::DIVI_OPTION, 'pending', '', false );
	}

	// --- After activation ----------------------------------------------------

	/**
	 * Send the owner straight to Connect after activating, so they don't have
	 * to hunt for the menu item. Skipped when several plugins were activated
	 * together and when the site is already set up.
	 */
	public static function maybe_redirect_after_activation(): void {
		if ( wp_doing_ajax() || ! get_transient( self::REDIRECT_TRANSIENT ) ) {
			return;
		}
		delete_transient( self::REDIRECT_TRANSIENT );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress sets this flag itself after a bulk activation.
		if ( isset( $_GET['activate-multi'] ) || is_network_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! DrTalks_Admin_Page::needs_setup() ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG ) );
		exit;
	}

	// --- Plugins list --------------------------------------------------------

	public static function action_links( array $links ): array {
		$ours = [
			'settings' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG ) ),
				esc_html__( 'Settings', 'drtalks-videos' )
			),
			'help'     => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG_HELP ) ),
				esc_html__( 'Help', 'drtalks-videos' )
			),
		];
		return array_merge( $ours, $links );
	}

	// --- Notices -------------------------------------------------------------

	/**
	 * Which admin screen this is, for deciding where a notice may appear:
	 * 'plugin' on the plugin's own screens, 'wp' on Dashboard and Plugins,
	 * '' anywhere else. Notices never follow the owner around the whole admin.
	 */
	private static function screen_kind(): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return '';
		}
		if ( strpos( (string) $screen->id, DrTalks_Admin_Page::SLUG ) !== false ) {
			return 'plugin';
		}
		return in_array( $screen->id, [ 'dashboard', 'plugins' ], true ) ? 'wp' : '';
	}

	private static function dismiss_url( string $which ): string {
		return wp_nonce_url( add_query_arg( 'drtalks_dismiss', $which ), 'drtalks_dismiss_' . $which );
	}

	public static function handle_dismiss(): void {
		if ( ! isset( $_GET['drtalks_dismiss'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$which = sanitize_key( wp_unslash( $_GET['drtalks_dismiss'] ) );
		if ( ! in_array( $which, [ 'connect', 'divi' ], true ) ) {
			return;
		}
		check_admin_referer( 'drtalks_dismiss_' . $which );

		if ( $which === 'connect' ) {
			update_option( self::CONNECT_OPTION, 'dismissed', false );
		} else {
			update_option( self::DIVI_OPTION, 'done', false );
		}

		wp_safe_redirect( remove_query_arg( [ 'drtalks_dismiss', '_wpnonce' ] ) );
		exit;
	}

	/** Reminder on Dashboard and Plugins until a profile is connected. */
	public static function connect_notice(): void {
		if ( self::screen_kind() !== 'wp' || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! DrTalks_Admin_Page::needs_setup() || get_option( self::CONNECT_OPTION ) === 'dismissed' ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p>
				<strong><?php esc_html_e( 'DrTalks Videos is almost ready.', 'drtalks-videos' ); ?></strong>
				<?php esc_html_e( 'Connect your DrTalks profile to show your videos on this site.', 'drtalks-videos' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . DrTalks_Admin_Page::SLUG ) ); ?>"><?php esc_html_e( 'Connect profile', 'drtalks-videos' ); ?></a>
				<a class="button-link" style="margin-left:10px" href="<?php echo esc_url( self::dismiss_url( 'connect' ) ); ?>"><?php esc_html_e( 'Not now', 'drtalks-videos' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * One time, on Divi sites: Divi keeps saved style files that were built
	 * before the plugin was active, and video pages look broken until they
	 * are cleared once. See DrTalks_Divi_Compat.
	 */
	public static function divi_notice(): void {
		if ( self::screen_kind() === '' || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! DrTalks_Divi_Compat::is_divi_active() || get_option( self::DIVI_OPTION ) !== 'pending' ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'One more step for Divi.', 'drtalks-videos' ); ?></strong>
				<?php esc_html_e( 'Clear Divi\'s saved styles once so your video pages look right. Go to Divi, Theme Options, Builder, Advanced, Static CSS File Generation, then Clear.', 'drtalks-videos' ); ?>
			</p>
			<p>
				<a class="button" href="<?php echo esc_url( self::dismiss_url( 'divi' ) ); ?>"><?php esc_html_e( 'I did this', 'drtalks-videos' ); ?></a>
			</p>
		</div>
		<?php
	}
}
