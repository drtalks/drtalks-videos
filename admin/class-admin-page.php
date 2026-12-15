<?php
/**
 * Top-level admin page: registers the menu, enqueues assets, and passes
 * initial state to JavaScript via wp_localize_script.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Admin_Page {

	const SLUG            = 'drtalks-videos';
	const SLUG_APPEARANCE = 'drtalks-videos-appearance';
	const SLUG_HELP       = 'drtalks-videos-help';
	const SLUG_DOCS       = 'drtalks-videos-docs';

	/** Videos per page on the Videos screen. */
	const PAGE_SIZE = 12;

	public static function add_menu(): void {
		add_menu_page(
			'DrTalks Videos',
			'DrTalks Videos',
			'manage_options',
			self::SLUG,
			[ __CLASS__, 'render_videos' ],
			'dashicons-video-alt3'
		);

		// The first submenu replaces the auto-generated one, so the menu opens on Videos.
		add_submenu_page( self::SLUG, __( 'Videos', 'drtalks-videos' ), __( 'Videos', 'drtalks-videos' ), 'manage_options', self::SLUG, [ __CLASS__, 'render_videos' ] );
		add_submenu_page( self::SLUG, __( 'Appearance', 'drtalks-videos' ), __( 'Appearance', 'drtalks-videos' ), 'manage_options', self::SLUG_APPEARANCE, [ __CLASS__, 'render_appearance' ] );
		add_submenu_page( self::SLUG, __( 'Help', 'drtalks-videos' ), __( 'Help', 'drtalks-videos' ), 'manage_options', self::SLUG_HELP, [ __CLASS__, 'render_help' ] );

		// Developer docs: linked from Help, hidden from the menu (see hide_docs_menu()).
		add_submenu_page( self::SLUG, __( 'Developer docs', 'drtalks-videos' ), __( 'Developer docs', 'drtalks-videos' ), 'manage_options', self::SLUG_DOCS, [ __CLASS__, 'render_docs_page' ] );
	}

	/**
	 * Removing the submenu entry after the menu is built keeps the page
	 * reachable by URL without listing it.
	 */
	public static function hide_docs_menu(): void {
		remove_submenu_page( self::SLUG, self::SLUG_DOCS );
	}

	public static function render_docs_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		require DRTALKS_VIDEOS_DIR . 'admin/views/docs-page.php';
	}

	public static function init(): void {
		// Handle retry request from admin notice link.
		if ( isset( $_GET['drtalks_retry'] ) && current_user_can( 'manage_options' ) ) {
			check_admin_referer( 'drtalks_retry_sync' );
			delete_transient( 'drtalks_sync_error' );
			DrTalks_Scheduler::queue_check_all();
		}

		// "Skip and choose videos one by one" on the connect screen.
		if ( isset( $_GET['drtalks_skip_setup'] ) && current_user_can( 'manage_options' ) ) {
			check_admin_referer( 'drtalks_skip_setup' );
			update_option( 'drtalks_setup_done', 1, false );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
			exit;
		}

		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_scripts' ] );
		add_action( 'admin_head', [ __CLASS__, 'hide_docs_menu' ] );
	}

	// --- Which screen --------------------------------------------------------

	private static function current_page(): string {
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing.
	}

	/**
	 * The Videos menu item shows one of three screens:
	 *  'connect' on a new install, until a profile is connected or setup is skipped,
	 *  'manage'  when the owner opens Manage experts,
	 *  'videos'  otherwise.
	 */
	public static function videos_view(): string {
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing.
		if ( $view === 'experts' ) {
			return 'manage';
		}
		if ( self::needs_setup() ) {
			return 'connect';
		}
		return 'videos';
	}

	/** True on a new install: nothing connected, nothing added, setup not skipped. */
	public static function needs_setup(): bool {
		return ! self::expert_slugs() && ! self::selected_slugs() && ! get_option( 'drtalks_setup_done' );
	}

	public static function enqueue_scripts( string $hook ): void {
		$page = self::current_page();

		// Docs page gets its own minimal stylesheet, no JS, no localize data.
		if ( $page === self::SLUG_DOCS ) {
			wp_enqueue_style( 'drtalks-admin-docs', DRTALKS_VIDEOS_URL . 'admin/css/docs-page.css', [], DRTALKS_VIDEOS_VERSION );
			return;
		}
		if ( ! in_array( $page, [ self::SLUG, self::SLUG_APPEARANCE, self::SLUG_HELP ], true ) ) {
			return;
		}

		// Until the share question is answered, every screen shows only that
		// question: styles, no app script.
		if ( ! DrTalks_Install_Ping::answered() ) {
			wp_enqueue_style( 'drtalks-admin-app', DRTALKS_VIDEOS_URL . 'admin/css/app.css', [], DRTALKS_VIDEOS_VERSION );
			return;
		}

		wp_enqueue_style( 'drtalks-admin-app', DRTALKS_VIDEOS_URL . 'admin/css/app.css', [], DRTALKS_VIDEOS_VERSION );
		wp_enqueue_script( 'drtalks-admin-app', DRTALKS_VIDEOS_URL . 'admin/js/app.js', [], DRTALKS_VIDEOS_VERSION, true );

		$screen = $page === self::SLUG ? self::videos_view() : ( $page === self::SLUG_APPEARANCE ? 'appearance' : 'help' );
		$status = DrTalks_Scheduler::get_global_sync_status();

		$data = [
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'drtalks_admin_nonce' ),
			'screen'     => $screen,
			'maxExperts' => DRTALKS_VIDEOS_MAX_EXPERTS,
			'running'    => ( $status['state'] ?? '' ) === 'running',
			'videosUrl'  => admin_url( 'admin.php?page=' . self::SLUG ),
			'i18n'       => [
				'add'              => __( 'Add', 'drtalks-videos' ),
				'added'            => __( 'Added', 'drtalks-videos' ),
				'remove'           => __( 'Remove', 'drtalks-videos' ),
				'onSite'           => __( 'Already on your site', 'drtalks-videos' ),
				'copied'           => __( 'Copied', 'drtalks-videos' ),
				'saving'           => __( 'Saving', 'drtalks-videos' ),
				'saved'            => __( 'All changes saved', 'drtalks-videos' ),
				'working'          => __( 'Working', 'drtalks-videos' ),
				'searching'        => __( 'Searching', 'drtalks-videos' ),
				'error'            => __( 'Something went wrong. Try again.', 'drtalks-videos' ),
				'unreachable'      => __( 'Could not reach DrTalks. Nothing is wrong with your site. Wait a minute and search again.', 'drtalks-videos' ),
				/* translators: %s: search term. */
				'noExperts'        => __( 'No experts match "%s". Check the spelling, or search by last name only. A profile has to be published on DrTalks to show here.', 'drtalks-videos' ),
				/* translators: %s: search term. */
				'noVideos'         => __( 'No videos match "%s".', 'drtalks-videos' ),
				/* translators: %d: number of videos. */
				'videoCount'       => __( '%d videos on DrTalks', 'drtalks-videos' ),
				'noVideoCount'     => __( 'No videos on DrTalks yet', 'drtalks-videos' ),
				'onDrTalks'        => __( 'On DrTalks', 'drtalks-videos' ),
				/* translators: %d: number of videos. */
				'onYourSite'       => __( '%d videos on your site', 'drtalks-videos' ),
				'willBeAdded'      => __( 'Videos will be added to your site', 'drtalks-videos' ),
				/* translators: 1: picks used, 2: maximum. */
				'picks'            => __( '%1$d of %2$d added', 'drtalks-videos' ),
				'openSpot'         => __( 'Open spot', 'drtalks-videos' ),
				/* translators: %d: maximum number of experts. */
				'full'             => __( 'All %d spots are used. Remove an expert below to add a different one.', 'drtalks-videos' ),
				/* translators: %s: expert name. */
				'removeTitle'      => __( 'Remove %s?', 'drtalks-videos' ),
				/* translators: %d: number of videos. */
				'removeBody'       => __( 'Their %d videos come off your site, along with those video pages. Videos you added one by one stay.', 'drtalks-videos' ),
				'removeYes'        => __( 'Remove expert', 'drtalks-videos' ),
				'removeNo'         => __( 'Keep expert', 'drtalks-videos' ),
				'guestsTitle'      => __( 'Turn off guest appearances?', 'drtalks-videos' ),
				'guestsBody'       => __( 'Videos where your experts appear as a guest come off your site. Turn this back on any time and they return.', 'drtalks-videos' ),
				'guestsYes'        => __( 'Turn off', 'drtalks-videos' ),
				'cancel'           => __( 'Cancel', 'drtalks-videos' ),
				/* translators: %s: new address. */
				'slugTitle'        => __( 'Change the address to /%s/?', 'drtalks-videos' ),
				/* translators: %d: number of videos. */
				'slugBody'         => __( 'This changes the link to your video page and to all %d videos. Links people have already shared or saved will stop working.', 'drtalks-videos' ),
				'slugYes'          => __( 'Change address', 'drtalks-videos' ),
				/* translators: %s: current address. */
				'slugNo'           => __( 'Keep /%s/', 'drtalks-videos' ),
				'removeVideoTitle' => __( 'Remove this video?', 'drtalks-videos' ),
				'removeVideoBody'  => __( 'Its page comes off your site. You can add it again later.', 'drtalks-videos' ),
				'removeVideoYes'   => __( 'Remove video', 'drtalks-videos' ),
				/* translators: %d: number of videos. */
				'perPage'          => __( '%d videos per page.', 'drtalks-videos' ),
				'defaultHeading'   => __( 'Videos Archive', 'drtalks-videos' ),
				'buttonNeedsBoth'  => __( 'Enter the button text and a link that starts with https://.', 'drtalks-videos' ),
				'wipeTitle'        => __( 'Remove everything?', 'drtalks-videos' ),
				/* translators: %d: number of videos. */
				'wipeBody'         => __( 'This deletes all %d videos and their pages from your site, disconnects your experts and clears every setting. Blocks and shortcodes you placed will show nothing. This can\'t be undone.', 'drtalks-videos' ),
				'wipeBodyNone'     => __( 'This disconnects your experts and clears every setting. This can\'t be undone.', 'drtalks-videos' ),
				'wipeYes'          => __( 'Remove everything', 'drtalks-videos' ),
				'wipeNo'           => __( 'Keep everything', 'drtalks-videos' ),
				/* translators: %d: number of videos still to remove. */
				'wipeProgress'     => __( 'Removing videos. %d left.', 'drtalks-videos' ),
				'wipeFinishing'    => __( 'Finishing up.', 'drtalks-videos' ),
				'wipeFailed'       => __( 'This stopped before it finished. Your settings are cleared, but some videos may still be in your database. Click Remove everything again to finish.', 'drtalks-videos' ),
			],
		];

		if ( $screen === 'connect' || $screen === 'manage' ) {
			$picks = [];
			foreach ( self::experts() as $e ) {
				$picks[] = [
					'slug'      => $e['slug'],
					'name'      => $e['name'],
					'photo'     => $e['photo_url'],
					'count'     => $e['on_site'],
					'connected' => true,
				];
			}
			$data['picks']         = $picks;
			$data['includeGuests'] = DrTalks_Check::include_guests();
		}
		if ( $screen === 'videos' ) {
			$data['onSite'] = DrTalks_Post_Type::get_allowed_video_slugs();
		}
		if ( $screen === 'appearance' ) {
			$data['defaultAccent'] = DRTALKS_VIDEOS_DEFAULT_ACCENT;
		}
		if ( $screen === 'help' ) {
			$data['videoCount'] = DrTalks_Admin_Api::video_post_count();
		}

		wp_localize_script( 'drtalks-admin-app', 'drtalksApp', $data );
	}

	// --- Renderers -----------------------------------------------------------

	public static function render_videos(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! DrTalks_Install_Ping::answered() ) {
			require DRTALKS_VIDEOS_DIR . 'admin/views/share.php';
			return;
		}
		$view = self::videos_view();
		require DRTALKS_VIDEOS_DIR . 'admin/views/' . ( $view === 'videos' ? 'videos.php' : 'connect.php' );
	}

	public static function render_appearance(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! DrTalks_Install_Ping::answered() ) {
			require DRTALKS_VIDEOS_DIR . 'admin/views/share.php';
			return;
		}
		require DRTALKS_VIDEOS_DIR . 'admin/views/appearance.php';
	}

	public static function render_help(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! DrTalks_Install_Ping::answered() ) {
			require DRTALKS_VIDEOS_DIR . 'admin/views/share.php';
			return;
		}
		require DRTALKS_VIDEOS_DIR . 'admin/views/help.php';
	}

	// --- Data for the views --------------------------------------------------

	/** @return string[] */
	public static function expert_slugs(): array {
		$slugs = json_decode( get_option( 'drtalks_expert_slugs', '[]' ), true );
		return is_array( $slugs ) ? array_values( array_filter( array_map( 'sanitize_title', $slugs ) ) ) : [];
	}

	/** @return string[] */
	public static function selected_slugs(): array {
		$slugs = json_decode( get_option( 'drtalks_selected_videos', '[]' ), true );
		return is_array( $slugs ) ? array_values( array_filter( array_map( 'strval', $slugs ) ) ) : [];
	}

	/**
	 * Connected experts, each with what the Videos screen needs to draw its row.
	 *
	 * @return array[] { slug, name, photo_url, on_site, total, state: connected|adding|gone, guest_slugs, video_slugs, last_check }
	 */
	public static function experts(): array {
		$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $meta_all ) ) {
			$meta_all = [];
		}
		$check_state = json_decode( get_option( DrTalks_Check::STATE_OPTION, '{}' ), true );
		$hidden      = DrTalks_Check::hidden_slugs();

		$out = [];
		foreach ( drtalks_get_expert_data() as $e ) {
			$slug   = (string) $e['slug'];
			$meta   = is_array( $meta_all[ $slug ] ?? null ) ? $meta_all[ $slug ] : [];
			$status = get_transient( 'drtalks_sync_status_' . $slug );
			$adding = ( is_array( $status ) && in_array( $status['status'] ?? '', [ 'running', 'partial' ], true ) )
				|| ( is_array( $check_state ) && isset( $check_state[ $slug ] ) );

			$video_slugs = is_array( $meta['video_slugs'] ?? null ) ? $meta['video_slugs'] : [];
			$out[]       = [
				'slug'        => $slug,
				'name'        => (string) $e['name'],
				'photo_url'   => (string) $e['photo_url'],
				'on_site'     => (int) $e['synced_count'],
				'total'       => max( (int) $e['video_count'], (int) $e['synced_count'] ),
				'state'       => ! empty( $meta['gone'] ) ? 'gone' : ( $adding ? 'adding' : 'connected' ),
				'video_slugs' => array_values( array_diff( $video_slugs, array_keys( $hidden ) ) ),
				'guest_slugs' => is_array( $meta['guest_slugs'] ?? null ) ? $meta['guest_slugs'] : [],
				'last_check'  => is_array( $meta['last_check'] ?? null ) ? $meta['last_check'] : [],
			];
		}
		return $out;
	}

	/**
	 * The one status line on the Videos screen.
	 *
	 * @return array { state: ok|checking|changes|error|idle, title, detail }
	 */
	public static function check_status( array $experts ): array {
		$global = DrTalks_Scheduler::get_global_sync_status();
		if ( ( $global['state'] ?? '' ) === 'running' ) {
			return [
				'state'  => 'checking',
				'title'  => __( 'Checking DrTalks now', 'drtalks-videos' ),
				'detail' => __( 'You can leave this page. It keeps going.', 'drtalks-videos' ),
			];
		}

		$last    = 0;
		$last_ok = 0;
		$added   = 0;
		$updated = 0;
		$removed = 0;
		$failed  = false;
		foreach ( $experts as $e ) {
			$c = $e['last_check'];
			if ( empty( $c['time'] ) ) {
				continue;
			}
			$last = max( $last, (int) $c['time'] );
			if ( ! empty( $c['complete'] ) ) {
				$last_ok = max( $last_ok, (int) $c['time'] );
			} else {
				$failed = true;
			}
			$added   += (int) ( $c['added'] ?? 0 );
			$updated += (int) ( $c['updated'] ?? 0 );
			$removed += (int) ( $c['removed'] ?? 0 );
		}
		if ( ! $last ) {
			$last    = (int) ( $global['last'] ?? 0 );
			$last_ok = $last;
		}

		if ( $failed ) {
			return [
				'state'  => 'error',
				'title'  => __( 'Could not reach DrTalks', 'drtalks-videos' ),
				'detail' => $last_ok
					/* translators: %s: time since the last successful check, e.g. "2 hours". */
					? sprintf( __( 'Your videos are untouched. Last successful check was %s ago. We will try again tomorrow.', 'drtalks-videos' ), human_time_diff( $last_ok ) )
					: __( 'Your videos are untouched. We will try again tomorrow.', 'drtalks-videos' ),
			];
		}
		if ( ! $last ) {
			return [
				'state'  => 'idle',
				'title'  => __( 'Not checked yet', 'drtalks-videos' ),
				'detail' => __( 'We check DrTalks once a day for new, changed, and removed videos.', 'drtalks-videos' ),
			];
		}

		/* translators: %s: time since the last check, e.g. "2 hours". */
		$when = sprintf( __( 'Last checked %s ago.', 'drtalks-videos' ), human_time_diff( $last ) );
		if ( ( $added || $updated || $removed ) && ( time() - $last ) < HOUR_IN_SECONDS ) {
			return [
				'state'  => 'changes',
				/* translators: 1: new videos, 2: updated videos, 3: removed videos. */
				'title'  => sprintf( __( '%1$d new, %2$d updated, %3$d removed', 'drtalks-videos' ), $added, $updated, $removed ),
				'detail' => $when,
			];
		}
		return [
			'state'  => 'ok',
			'title'  => __( 'Up to date', 'drtalks-videos' ),
			'detail' => $when . ' ' . __( 'We check DrTalks once a day for new, changed, and removed videos.', 'drtalks-videos' ),
		];
	}

	/**
	 * Videos for the "On your site" tab.
	 *
	 * @return array { cards: array[], total: int }
	 */
	public static function site_videos( array $experts, string $expert_filter, string $search, int $limit, int $paged = 1 ): array {
		$allowed = DrTalks_Post_Type::get_allowed_video_slugs();
		$guests  = [];
		foreach ( $experts as $e ) {
			foreach ( $e['guest_slugs'] as $slug ) {
				$guests[ $slug ] = true;
			}
			if ( $expert_filter !== '' && $e['slug'] === $expert_filter ) {
				$allowed = array_values( array_intersect( $allowed, $e['video_slugs'] ) );
			}
		}
		if ( empty( $allowed ) ) {
			return [ 'cards' => [], 'total' => 0 ];
		}

		$args = [
			'post_type'      => 'drtalks_video',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'paged'          => max( 1, $paged ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => [
				[ 'key' => '_drtalks_video_slug', 'value' => $allowed, 'compare' => 'IN' ],
			],
		];
		if ( $search !== '' ) {
			$args['s'] = $search;
		}
		$query    = new WP_Query( $args );
		$selected = array_flip( self::selected_slugs() );
		$public   = (bool) get_option( 'drtalks_archive_enabled', true );

		$cards = [];
		foreach ( $query->posts as $post ) {
			$slug    = (string) get_post_meta( $post->ID, '_drtalks_video_slug', true );
			$cards[] = [
				'slug'      => $slug,
				'title'     => get_the_title( $post->ID ),
				'thumb'     => (string) get_post_meta( $post->ID, '_drtalks_thumbnail', true ),
				'duration'  => (int) get_post_meta( $post->ID, '_drtalks_duration', true ),
				'expert'    => (string) get_post_meta( $post->ID, '_drtalks_expert_name', true ),
				'date'      => get_the_date( '', $post ),
				'url'       => $public ? (string) get_permalink( $post->ID ) : '',
				'is_single' => isset( $selected[ $slug ] ),
				'is_guest'  => isset( $guests[ $slug ] ),
				'button'    => self::video_button_state( (int) $post->ID ),
			];
		}
		return [ 'cards' => $cards, 'total' => (int) $query->found_posts ];
	}

	/**
	 * The video grid and its pagination for the "On your site" tab. Printed on
	 * page load and returned by the drtalks_list_videos AJAX call, so both
	 * paths produce the same markup.
	 */
	public static function render_video_list( array $experts, string $expert_filter, string $search, int $paged ): void {
		$base   = admin_url( 'admin.php?page=' . self::SLUG );
		$list   = self::site_videos( $experts, $expert_filter, $search, self::PAGE_SIZE, $paged );
		$pages  = (int) ceil( $list['total'] / self::PAGE_SIZE );
		$adding = false;
		foreach ( $experts as $e ) {
			if ( $e['state'] === 'adding' ) {
				$adding = true;
			}
		}
		// Past the last page (videos were removed since the link was made): show the last page.
		if ( $paged > 1 && ! $list['cards'] && $pages >= 1 ) {
			$paged = $pages;
			$list  = self::site_videos( $experts, $expert_filter, $search, self::PAGE_SIZE, $paged );
		}

		if ( $list['cards'] || ( $adding && $search === '' ) ) {
			echo '<div class="drtv-grid">';
			foreach ( $list['cards'] as $card ) {
				self::video_card( $card, 'site' );
			}
			if ( $adding && $search === '' && $paged === 1 ) {
				for ( $i = 0; $i < 4; $i++ ) {
					echo '<div class="drtv-vcard drtv-skeleton" aria-hidden="true"><div class="drtv-thumb"></div><span></span><span></span></div>';
				}
			}
			echo '</div>';
		} elseif ( $search !== '' || $expert_filter !== '' ) {
			printf(
				'<div class="drtv-card drtv-narrow"><p class="drtv-strong">%s</p><p class="drtv-cap"><a href="%s" data-drtv-list-reset>%s</a></p></div>',
				esc_html__( 'No videos match', 'drtalks-videos' ),
				esc_url( $base ),
				esc_html__( 'Show all videos', 'drtalks-videos' )
			);
		} else {
			printf(
				'<div class="drtv-card drtv-narrow"><p class="drtv-strong">%s</p><p class="drtv-cap">%s</p></div>',
				esc_html__( 'No videos on your site yet', 'drtalks-videos' ),
				esc_html__( 'Connect your DrTalks profile, or add a single video below.', 'drtalks-videos' )
			);
		}

		if ( $pages < 2 ) {
			return;
		}

		$link = static function ( int $page, string $label, string $class = '', string $aria = '' ) use ( $base, $expert_filter, $search ): string {
			$url = add_query_arg( array_filter( [ 'expert' => $expert_filter, 's' => $search, 'paged' => $page > 1 ? $page : null ] ), $base );
			return sprintf(
				'<a class="drtv-btn drtv-btn--sm %s" href="%s" data-drtv-page="%d"%s>%s</a>',
				esc_attr( $class ),
				esc_url( $url ),
				$page,
				$aria !== '' ? ' aria-label="' . esc_attr( $aria ) . '"' : '',
				esc_html( $label )
			);
		};

		// First, last, and two either side of the current page; gaps become an ellipsis.
		$show = [];
		for ( $p = 1; $p <= $pages; $p++ ) {
			if ( $p === 1 || $p === $pages || abs( $p - $paged ) <= 2 ) {
				$show[] = $p;
			}
		}

		echo '<nav class="drtv-pages" aria-label="' . esc_attr__( 'Video pages', 'drtalks-videos' ) . '">';
		if ( $paged > 1 ) {
			echo $link( $paged - 1, __( 'Previous', 'drtalks-videos' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $link.
		}
		$prev = 0;
		foreach ( $show as $p ) {
			if ( $prev && $p > $prev + 1 ) {
				echo '<span class="drtv-cap" aria-hidden="true">&hellip;</span>';
			}
			if ( $p === $paged ) {
				printf( '<span class="drtv-btn drtv-btn--sm is-selected" aria-current="page">%d</span>', (int) $p );
			} else {
				/* translators: %d: page number. */
				echo $link( $p, (string) $p, '', sprintf( __( 'Page %d', 'drtalks-videos' ), $p ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $link.
			}
			$prev = $p;
		}
		if ( $paged < $pages ) {
			echo $link( $paged + 1, __( 'Next', 'drtalks-videos' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $link.
		}
		printf(
			'<span class="drtv-cap drtv-pages-count">%s</span>',
			/* translators: 1: first video shown, 2: last video shown, 3: total videos. */
			esc_html( sprintf( __( '%1$d to %2$d of %3$d', 'drtalks-videos' ), ( $paged - 1 ) * self::PAGE_SIZE + 1, min( $paged * self::PAGE_SIZE, $list['total'] ), $list['total'] ) )
		);
		echo '</nav>';
	}

	/**
	 * A video's button setting, for its card and the "Button for this video" dialog.
	 *
	 * @return array { mode: main|own|none, text, url, label } `text` and `url`
	 *               are the video's own; `label` is what the card says.
	 */
	public static function video_button_state( int $post_id ): array {
		$mode = (string) get_post_meta( $post_id, '_drtalks_cta_mode', true );
		$mode = in_array( $mode, [ 'own', 'none' ], true ) ? $mode : 'main';
		$text = (string) get_post_meta( $post_id, '_drtalks_cta_text', true );
		$url  = (string) get_post_meta( $post_id, '_drtalks_cta_url', true );

		if ( $mode === 'none' ) {
			$label = __( 'No button', 'drtalks-videos' );
		} elseif ( $mode === 'own' && $text !== '' ) {
			/* translators: %s: the button's text. */
			$label = sprintf( __( 'Button: %s', 'drtalks-videos' ), $text );
		} else {
			$label = __( 'Add a button', 'drtalks-videos' );
		}
		return [ 'mode' => $mode, 'text' => $text, 'url' => $url, 'label' => $label ];
	}

	/**
	 * Hidden videos, for the Hidden tab.
	 *
	 * @return array[]
	 */
	public static function hidden_videos(): array {
		$raw = json_decode( get_option( 'drtalks_hidden_videos', '[]' ), true );
		$out = [];
		foreach ( is_array( $raw ) ? $raw : [] as $item ) {
			if ( ! is_array( $item ) || empty( $item['slug'] ) ) {
				continue;
			}
			$out[] = [
				'slug'  => (string) $item['slug'],
				'title' => (string) ( $item['title'] ?? $item['slug'] ),
				'thumb' => (string) ( $item['thumbnail_url'] ?? '' ),
			];
		}
		return $out;
	}

	/**
	 * Videos removed on DrTalks.com since the notice was last dismissed.
	 *
	 * @return string[] Titles.
	 */
	public static function removed_notice(): array {
		$raw = json_decode( get_option( DrTalks_Check::NOTICE_OPTION, '[]' ), true );
		$out = [];
		foreach ( is_array( $raw ) ? $raw : [] as $item ) {
			if ( is_array( $item ) && ! empty( $item['title'] ) ) {
				$out[] = (string) $item['title'];
			}
		}
		return $out;
	}

	/**
	 * Initials for the avatar fallback, e.g. "Jane Smith, ND" gives "JS".
	 */
	public static function initials( string $name ): string {
		$name  = trim( (string) preg_replace( '/,.*$/', '', $name ) );
		$parts = preg_split( '/\s+/', $name ) ?: [];
		$first = $parts ? substr( (string) reset( $parts ), 0, 1 ) : '';
		$last  = count( $parts ) > 1 ? substr( (string) end( $parts ), 0, 1 ) : '';
		return strtoupper( $first . $last );
	}

	/**
	 * Avatar: the expert's photo, or their initials when there is none.
	 */
	public static function avatar( string $name, string $photo, int $size = 48 ): void {
		if ( $photo !== '' ) {
			printf( '<img class="drtv-avatar" src="%s" alt="" width="%d" height="%d">', esc_url( $photo ), (int) $size, (int) $size );
			return;
		}
		printf( '<span class="drtv-avatar" aria-hidden="true" style="width:%1$dpx;height:%1$dpx">%2$s</span>', (int) $size, esc_html( self::initials( $name ) ) );
	}

	/**
	 * One video card on the Videos screen.
	 *
	 * @param array  $c    Card data from site_videos() or hidden_videos().
	 * @param string $mode 'site' or 'hidden'.
	 */
	public static function video_card( array $c, string $mode ): void {
		$duration = ! empty( $c['duration'] ) && function_exists( 'drtalks_format_duration' ) ? drtalks_format_duration( (int) $c['duration'] ) : '';
		$line     = [];
		if ( ! empty( $c['is_guest'] ) ) {
			$line[] = __( 'Guest', 'drtalks-videos' );
		}
		if ( ! empty( $c['expert'] ) ) {
			$line[] = $c['expert'];
		}
		if ( ! empty( $c['is_single'] ) ) {
			$line[] = __( 'Added by you', 'drtalks-videos' );
		} elseif ( ! empty( $c['date'] ) ) {
			$line[] = $c['date'];
		}
		?>
		<div class="drtv-vcard" data-slug="<?php echo esc_attr( $c['slug'] ); ?>">
			<div class="drtv-thumb">
				<?php if ( ! empty( $c['thumb'] ) ) : ?>
					<img src="<?php echo esc_url( $c['thumb'] ); ?>" alt="" loading="lazy">
				<?php endif; ?>
				<?php if ( $duration ) : ?>
					<span class="drtv-duration"><?php echo esc_html( $duration ); ?></span>
				<?php endif; ?>
				<?php if ( $mode !== 'hidden' && ! empty( $c['url'] ) ) : ?>
					<a class="drtv-eye" href="<?php echo esc_url( $c['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php /* translators: %s: video title. */ echo esc_attr( sprintf( __( 'View "%s" on your site', 'drtalks-videos' ), $c['title'] ) ); ?>" title="<?php esc_attr_e( 'View on your site', 'drtalks-videos' ); ?>">
						<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
					</a>
				<?php endif; ?>
			</div>
			<div>
				<h3 class="drtv-vtitle"><?php echo esc_html( $c['title'] ); ?></h3>
				<?php if ( $line ) : ?>
					<p class="drtv-cap"><?php echo esc_html( implode( ' · ', $line ) ); ?></p>
				<?php endif; ?>
				<?php if ( $mode !== 'hidden' && ! empty( $c['button'] ) ) : ?>
					<button type="button" class="drtv-linkbtn<?php echo $c['button']['mode'] === 'main' ? '' : ' is-set'; ?>" data-drtv="open-video-button" data-title="<?php echo esc_attr( $c['title'] ); ?>" data-mode="<?php echo esc_attr( $c['button']['mode'] ); ?>" data-text="<?php echo esc_attr( $c['button']['text'] ); ?>" data-url="<?php echo esc_attr( $c['button']['url'] ); ?>"><?php echo esc_html( $c['button']['label'] ); ?></button>
				<?php endif; ?>
			</div>
			<div class="drtv-actions">
				<?php if ( $mode === 'hidden' ) : ?>
					<button type="button" class="drtv-btn drtv-btn--pri drtv-btn--sm" data-drtv="unhide"><?php esc_html_e( 'Bring back', 'drtalks-videos' ); ?></button>
				<?php else : ?>
					<button type="button" class="drtv-btn drtv-btn--sm" data-drtv="open-video-shortcode" data-title="<?php echo esc_attr( $c['title'] ); ?>" aria-haspopup="dialog"><?php esc_html_e( 'Shortcode', 'drtalks-videos' ); ?></button>
					<?php if ( ! empty( $c['is_single'] ) ) : ?>
						<button type="button" class="drtv-btn drtv-btn--sm drtv-btn--quiet" data-drtv="remove-video"><?php esc_html_e( 'Remove', 'drtalks-videos' ); ?></button>
					<?php else : ?>
						<button type="button" class="drtv-btn drtv-btn--sm drtv-btn--quiet" data-drtv="hide"><?php esc_html_e( 'Hide', 'drtalks-videos' ); ?></button>
					<?php endif; ?>
				<?php endif; ?>
				<a class="drtv-onsite" href="<?php echo esc_url( 'https://drtalks.com/videos/' . rawurlencode( $c['slug'] ) ); ?>" target="_blank" rel="noopener" aria-label="<?php /* translators: %s: video title. */ echo esc_attr( sprintf( __( 'View "%s" on DrTalks', 'drtalks-videos' ), $c['title'] ) ); ?>"><?php esc_html_e( 'On DrTalks', 'drtalks-videos' ); ?></a>
			</div>
		</div>
		<?php
	}
}

/**
 * Returns data for manually selected videos.
 * Queries CPT posts whose _drtalks_video_slug is in the drtalks_selected_videos option (D2).
 *
 * @return array[]
 */
function drtalks_get_selected_video_data(): array {
	$slugs = json_decode( get_option( 'drtalks_selected_videos', '[]' ), true );
	if ( ! is_array( $slugs ) || empty( $slugs ) ) {
		return [];
	}

	$posts = get_posts( [
		'post_type'      => 'drtalks_video',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_query'     => [
			[
				'key'     => '_drtalks_video_slug',
				'value'   => $slugs,
				'compare' => 'IN',
			],
		],
	] );

	$result = [];
	foreach ( $posts as $post ) {
		$slug = get_post_meta( $post->ID, '_drtalks_video_slug', true );
		$result[] = [
			'slug'          => $slug,
			'title'         => get_the_title( $post->ID ),
			'thumbnail_url' => get_post_meta( $post->ID, '_drtalks_thumbnail', true ),
			'wp_post_url'   => get_permalink( $post->ID ) ?: '',
			'drtalks_url'   => 'https://drtalks.com/videos/' . rawurlencode( $slug ),
			'expert_slug'   => get_post_meta( $post->ID, '_drtalks_expert_slug', true ),
			'expert_name'   => get_post_meta( $post->ID, '_drtalks_expert_name', true ),
		];
	}
	return $result;
}

/**
 * Returns expert card data for each expert in drtalks_expert_slugs.
 * Reads name/photo from the drtalks_experts_meta option (persisted on add_expert),
 * so it survives any sync state. Falls back to CPT post meta for legacy data.
 *
 * @return array[]
 */
function drtalks_get_expert_data(): array {
	$slugs = json_decode( get_option( 'drtalks_expert_slugs', '[]' ), true );
	if ( ! is_array( $slugs ) || empty( $slugs ) ) {
		return [];
	}

	$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
	if ( ! is_array( $meta_all ) ) {
		$meta_all = [];
	}

	$result = [];
	foreach ( $slugs as $expert_slug ) {
		$expert_slug = sanitize_title( $expert_slug );
		if ( ! $expert_slug ) {
			continue;
		}

		$meta = $meta_all[ $expert_slug ] ?? [];

		// Count synced videos using the stored video_slugs list (accurate even when a
		// video belongs to multiple experts).
		$video_slugs_for_count = $meta['video_slugs'] ?? [];
		if ( ! empty( $video_slugs_for_count ) ) {
			$synced_count = (int) ( new WP_Query( [
				'post_type'      => 'drtalks_video',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => [
					[
						'key'     => '_drtalks_video_slug',
						'value'   => $video_slugs_for_count,
						'compare' => 'IN',
					],
				],
			] ) )->found_posts;
		} else {
			// Legacy fallback: no video_slugs stored yet.
			$synced_count = (int) ( new WP_Query( [
				'post_type'      => 'drtalks_video',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => [
					[ 'key' => '_drtalks_expert_slug', 'value' => $expert_slug ],
				],
			] ) )->found_posts;
		}

		// Legacy fallback: if no metadata in the option, derive from a CPT post.
		if ( empty( $meta['name'] ) || empty( $meta['photo_url'] ) ) {
			$posts = get_posts( [
				'post_type'      => 'drtalks_video',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'meta_query'     => [
					[ 'key' => '_drtalks_expert_slug', 'value' => $expert_slug ],
				],
			] );
			if ( $posts ) {
				if ( empty( $meta['name'] ) ) {
					$meta['name'] = get_post_meta( $posts[0]->ID, '_drtalks_expert_name', true );
				}
				if ( empty( $meta['photo_url'] ) ) {
					$meta['photo_url'] = get_post_meta( $posts[0]->ID, '_drtalks_expert_photo', true );
				}
			}
		}

		$result[] = [
			'slug'         => $expert_slug,
			'name'         => ( ! empty( $meta['name'] ) ) ? $meta['name'] : $expert_slug,
			'photo_url'    => $meta['photo_url'] ?? '',
			'video_count'  => isset( $meta['video_count'] ) ? (int) $meta['video_count'] : $synced_count,
			'synced_count' => $synced_count,
		];
	}
	return $result;
}

/**
 * Returns expert-synced video data for the two-column Section 2 left column.
 * Capped at 50 per expert to keep the initial page payload reasonable.
 *
 * @return array[]
 */
function drtalks_get_all_expert_videos_data(): array {
	$expert_slugs = json_decode( get_option( 'drtalks_expert_slugs', '[]' ), true );
	if ( ! is_array( $expert_slugs ) || empty( $expert_slugs ) ) {
		return [];
	}

	$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
	if ( ! is_array( $meta_all ) ) {
		$meta_all = [];
	}

	$hidden_raw   = json_decode( get_option( 'drtalks_hidden_videos', '[]' ), true );
	$hidden_slugs = [];
	if ( is_array( $hidden_raw ) ) {
		foreach ( $hidden_raw as $item ) {
			if ( ! empty( $item['slug'] ) ) {
				$hidden_slugs[ $item['slug'] ] = true;
			}
		}
	}

	// Build per-expert video slug lists. Videos are identified by _drtalks_video_slug —
	// a single video may appear under multiple experts' lists.
	$expert_video_map = [];
	$all_video_slugs  = [];
	foreach ( $expert_slugs as $expert_slug ) {
		$expert_slug = sanitize_title( $expert_slug );
		if ( ! $expert_slug ) {
			continue;
		}
		$meta        = $meta_all[ $expert_slug ] ?? [];
		$video_slugs = $meta['video_slugs'] ?? [];

		if ( empty( $video_slugs ) ) {
			// Legacy fallback: video_slugs not stored yet — derive from _drtalks_expert_slug meta.
			$fallback = get_posts( [
				'post_type'      => 'drtalks_video',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'meta_query'     => [
					[ 'key' => '_drtalks_expert_slug', 'value' => $expert_slug ],
				],
			] );
			foreach ( $fallback as $_p ) {
				$vs = get_post_meta( $_p->ID, '_drtalks_video_slug', true );
				if ( $vs ) {
					$video_slugs[] = $vs;
				}
			}
		}

		$expert_video_map[ $expert_slug ] = $video_slugs;
		foreach ( $video_slugs as $vs ) {
			$all_video_slugs[ $vs ] = true;
		}
	}

	if ( empty( $all_video_slugs ) ) {
		return [];
	}

	// Fetch all relevant posts in one query, keyed by video slug.
	$posts = get_posts( [
		'post_type'      => 'drtalks_video',
		'post_status'    => 'publish',
		'posts_per_page' => count( $all_video_slugs ) + 50,
		'meta_query'     => [
			[
				'key'     => '_drtalks_video_slug',
				'value'   => array_keys( $all_video_slugs ),
				'compare' => 'IN',
			],
		],
	] );

	$posts_by_slug = [];
	foreach ( $posts as $post ) {
		$vs = get_post_meta( $post->ID, '_drtalks_video_slug', true );
		if ( $vs ) {
			$posts_by_slug[ $vs ] = $post;
		}
	}

	// Build result: iterate experts in order, then their video slugs in API order.
	$result = [];
	foreach ( $expert_slugs as $expert_slug ) {
		$expert_slug = sanitize_title( $expert_slug );
		if ( ! $expert_slug || empty( $expert_video_map[ $expert_slug ] ) ) {
			continue;
		}
		$expert_name = $meta_all[ $expert_slug ]['name'] ?? $expert_slug;

		foreach ( $expert_video_map[ $expert_slug ] as $video_slug ) {
			if ( isset( $hidden_slugs[ $video_slug ] ) ) {
				continue;
			}
			if ( ! isset( $posts_by_slug[ $video_slug ] ) ) {
				continue;
			}
			$post   = $posts_by_slug[ $video_slug ];
			$result[] = [
				'slug'          => $video_slug,
				'title'         => get_the_title( $post->ID ),
				'thumbnail_url' => get_post_meta( $post->ID, '_drtalks_thumbnail', true ),
				'expert_slug'   => $expert_slug,
				'expert_name'   => $expert_name,
				'wp_post_url'   => get_permalink( $post->ID ) ?: '',
				'drtalks_url'   => 'https://drtalks.com/videos/' . rawurlencode( $video_slug ),
			];
		}
	}

	return $result;
}

/**
 * Returns the hidden video list directly from the stored option.
 * No API call needed — metadata is stored with the entry.
 *
 * @return array[]
 */
function drtalks_get_hidden_video_data(): array {
	$hidden = json_decode( get_option( 'drtalks_hidden_videos', '[]' ), true );
	return is_array( $hidden ) ? $hidden : [];
}
