<?php
/**
 * AJAX handlers for the redesigned admin screens (Videos, Connect / Manage
 * experts, Appearance). Older handlers the screens still use (search, add /
 * remove / hide / unhide a video, sync status) live in DrTalks_Ajax.
 *
 * Every handler checks the nonce and the manage_options capability.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Admin_Api {

	public static function init(): void {
		add_action( 'wp_ajax_drtalks_save_experts',    [ __CLASS__, 'save_experts' ] );
		add_action( 'wp_ajax_drtalks_check_now',       [ __CLASS__, 'check_now' ] );
		add_action( 'wp_ajax_drtalks_dismiss_notice',  [ __CLASS__, 'dismiss_notice' ] );
		add_action( 'wp_ajax_drtalks_fix_permalinks',  [ __CLASS__, 'fix_permalinks' ] );
		add_action( 'wp_ajax_drtalks_save_appearance', [ __CLASS__, 'save_appearance' ] );
		add_action( 'wp_ajax_drtalks_list_videos',     [ __CLASS__, 'list_videos' ] );
		add_action( 'wp_ajax_drtalks_save_video_button', [ __CLASS__, 'save_video_button' ] );
		add_action( 'wp_ajax_drtalks_delete_all_data', [ __CLASS__, 'delete_all_data' ] );
	}

	private static function verify(): void {
		check_ajax_referer( 'drtalks_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
	}

	// --- Connect / Manage experts -------------------------------------------

	/**
	 * Save the full set of connected experts in one go: connects the new ones,
	 * disconnects the ones that were dropped, stores the guest setting, then
	 * queues a check so videos start arriving.
	 */
	public static function save_experts(): void {
		self::verify();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verified in self::verify(); each field is sanitized below.
		$raw    = json_decode( wp_unslash( $_POST['experts'] ?? '[]' ), true );
		$wanted = [];
		if ( is_array( $raw ) ) {
			foreach ( $raw as $item ) {
				$slug = sanitize_title( (string) ( $item['slug'] ?? '' ) );
				if ( $slug && ! isset( $wanted[ $slug ] ) ) {
					$wanted[ $slug ] = [
						'name'  => sanitize_text_field( (string) ( $item['name'] ?? '' ) ),
						'photo' => esc_url_raw( (string) ( $item['photo'] ?? '' ) ),
					];
				}
			}
		}

		$current = json_decode( get_option( 'drtalks_expert_slugs', '[]' ), true );
		$current = is_array( $current ) ? array_values( array_filter( array_map( 'sanitize_title', $current ) ) ) : [];

		$to_add    = array_values( array_diff( array_keys( $wanted ), $current ) );
		$to_remove = array_values( array_diff( $current, array_keys( $wanted ) ) );

		// Sites that connected more than the limit under an older version may
		// keep them, but can't add another until they are under it.
		if ( $to_add && count( $wanted ) > DRTALKS_VIDEOS_MAX_EXPERTS ) {
			wp_send_json_error( [
				/* translators: %d: maximum number of experts. */
				'message' => sprintf( __( 'You can connect up to %d experts. Remove one to add another.', 'drtalks-videos' ), DRTALKS_VIDEOS_MAX_EXPERTS ),
			] );
		}

		// Confirm every new expert exists before changing anything.
		$api  = new DrTalks_API_Client();
		$meta = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $meta ) ) {
			$meta = [];
		}
		$new_meta = [];
		foreach ( $to_add as $slug ) {
			$page = $api->get_expert_videos( $slug, 1, 1 );
			if ( is_wp_error( $page ) ) {
				wp_send_json_error( [
					'message' => DrTalks_Check::is_gone( $page )
						/* translators: %s: expert name. */
						? sprintf( __( 'We could not find %s on DrTalks. Search again and pick the profile from the results.', 'drtalks-videos' ), $wanted[ $slug ]['name'] ?: $slug )
						: __( 'Could not reach DrTalks. Nothing was changed. Wait a minute and try again.', 'drtalks-videos' ),
				] );
			}
			$new_meta[ $slug ] = [
				'name'        => $wanted[ $slug ]['name'] ?: $slug,
				'photo_url'   => $wanted[ $slug ]['photo'],
				'video_count' => (int) ( $page['total'] ?? 0 ),
			];
		}

		foreach ( $to_remove as $slug ) {
			self::disconnect_expert( $slug );
		}

		// disconnect_expert() rewrote the meta option; re-read before adding.
		$meta = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $meta ) ) {
			$meta = [];
		}
		foreach ( $new_meta as $slug => $data ) {
			$meta[ $slug ] = array_merge( is_array( $meta[ $slug ] ?? null ) ? $meta[ $slug ] : [], $data );
			set_transient( 'drtalks_sync_status_' . $slug, [ 'status' => 'running' ], HOUR_IN_SECONDS );
		}
		update_option( 'drtalks_experts_meta', wp_json_encode( $meta ), false );
		update_option( 'drtalks_expert_slugs', wp_json_encode( array_keys( $wanted ) ), false );

		if ( isset( $_POST['include_guests'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in self::verify()
			update_option( 'drtalks_include_guests', ! empty( $_POST['include_guests'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in self::verify()
		}
		update_option( 'drtalks_setup_done', 1, false );

		DrTalks_Scheduler::queue_check_all();

		wp_send_json_success( [
			'redirect' => add_query_arg(
				[ 'page' => 'drtalks-videos', 'connected' => $to_add ? count( $to_add ) : 0 ],
				admin_url( 'admin.php' )
			),
		] );
	}

	/**
	 * Disconnect an expert: stop pending work, delete their videos from this
	 * site, and forget them. Videos added one by one, and videos that are also
	 * on another connected expert's list, stay.
	 */
	private static function disconnect_expert( string $expert_slug ): void {
		if ( function_exists( 'as_get_scheduled_actions' ) ) {
			$pending = as_get_scheduled_actions( [
				'hook'     => DrTalks_Scheduler::HOOK_SYNC_EXPERT,
				'group'    => DrTalks_Scheduler::GROUP,
				'status'   => 'pending',
				'per_page' => -1,
			] );
			foreach ( $pending as $action ) {
				$args = $action->get_args();
				if ( ! empty( $args[0] ) && sanitize_title( $args[0] ) === $expert_slug ) {
					as_unschedule_action( DrTalks_Scheduler::HOOK_SYNC_EXPERT, $args, DrTalks_Scheduler::GROUP );
				}
			}
		}

		$meta = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $meta ) ) {
			$meta = [];
		}
		$slugs = is_array( $meta[ $expert_slug ]['video_slugs'] ?? null ) ? $meta[ $expert_slug ]['video_slugs'] : [];

		$keep     = [];
		$selected = json_decode( get_option( 'drtalks_selected_videos', '[]' ), true );
		foreach ( is_array( $selected ) ? $selected : [] as $slug ) {
			$keep[ (string) $slug ] = true;
		}
		foreach ( $meta as $other_slug => $other ) {
			if ( $other_slug !== $expert_slug && is_array( $other['video_slugs'] ?? null ) ) {
				foreach ( $other['video_slugs'] as $slug ) {
					$keep[ (string) $slug ] = true;
				}
			}
		}

		$deleted = [];
		foreach ( ( new DrTalks_Sync() )->find_posts( $slugs ) as $slug => $post ) {
			if ( isset( $keep[ $slug ] ) ) {
				continue;
			}
			wp_delete_post( $post->ID, true );
			$deleted[ $slug ] = true;
		}

		// Forget hidden entries for videos that no longer exist here.
		$hidden = json_decode( get_option( 'drtalks_hidden_videos', '[]' ), true );
		if ( is_array( $hidden ) && $hidden ) {
			$hidden = array_values( array_filter( $hidden, static function ( $item ) use ( $deleted, $expert_slug, $keep ) {
				$slug = is_array( $item ) ? (string) ( $item['slug'] ?? '' ) : (string) $item;
				if ( isset( $keep[ $slug ] ) ) {
					return true;
				}
				return ! isset( $deleted[ $slug ] ) && ( ! is_array( $item ) || ( $item['expert_slug'] ?? '' ) !== $expert_slug );
			} ) );
			update_option( 'drtalks_hidden_videos', wp_json_encode( $hidden ), false );
		}

		unset( $meta[ $expert_slug ] );
		update_option( 'drtalks_experts_meta', wp_json_encode( $meta ), false );
		delete_transient( 'drtalks_expert_meta_' . $expert_slug );
		delete_transient( 'drtalks_sync_status_' . $expert_slug );
	}

	// --- Videos screen -------------------------------------------------------

	/**
	 * One page of the "On your site" grid, as HTML, so paging, searching and
	 * filtering don't reload the screen. Same markup as the first page load.
	 */
	public static function list_videos(): void {
		self::verify();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in self::verify()
		$expert = sanitize_title( wp_unslash( $_POST['expert'] ?? '' ) );
		$search = sanitize_text_field( wp_unslash( $_POST['s'] ?? '' ) );
		$paged  = max( 1, absint( wp_unslash( $_POST['paged'] ?? 1 ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		ob_start();
		DrTalks_Admin_Page::render_video_list( DrTalks_Admin_Page::experts(), $expert, $search, $paged );
		wp_send_json_success( [ 'html' => (string) ob_get_clean() ] );
	}

	/**
	 * Save one video's button: use the main button from Appearance ('main'),
	 * its own text and link ('own'), or none ('none').
	 *
	 * Stored as post meta that the check against DrTalks.com never writes, so it
	 * stays put when the video is updated.
	 */
	public static function save_video_button(): void {
		self::verify();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in self::verify()
		$slug = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
		$mode = sanitize_key( wp_unslash( $_POST['mode'] ?? 'main' ) );
		$text = sanitize_text_field( wp_unslash( $_POST['text'] ?? '' ) );
		$url  = esc_url_raw( trim( (string) wp_unslash( $_POST['url'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by esc_url_raw(); the trim() in between hides that from the scanner.
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$posts = $slug !== '' ? ( new DrTalks_Sync() )->find_posts( [ $slug ] ) : [];
		if ( empty( $posts[ $slug ] ) ) {
			wp_send_json_error( [ 'message' => __( 'We could not find that video on your site. Reload the page and try again.', 'drtalks-videos' ) ] );
		}
		$post_id = (int) $posts[ $slug ]->ID;

		if ( $mode === 'own' ) {
			if ( $text === '' || $url === '' ) {
				wp_send_json_error( [ 'message' => __( 'Enter the button text and a link that starts with https://.', 'drtalks-videos' ) ] );
			}
			update_post_meta( $post_id, '_drtalks_cta_mode', 'own' );
			update_post_meta( $post_id, '_drtalks_cta_text', $text );
			update_post_meta( $post_id, '_drtalks_cta_url', $url );
		} elseif ( $mode === 'none' ) {
			update_post_meta( $post_id, '_drtalks_cta_mode', 'none' );
		} else {
			// Back to the main button. The video's own text and link are kept, so
			// switching to "its own button" again brings them back.
			$mode = 'main';
			delete_post_meta( $post_id, '_drtalks_cta_mode' );
		}

		wp_send_json_success( DrTalks_Admin_Page::video_button_state( $post_id ) );
	}

	/**
	 * "Check now": the same check the daily schedule runs.
	 */
	public static function check_now(): void {
		self::verify();
		// Includes the one-time full re-download an upgrade may be waiting on.
		DrTalks_Scheduler::queue_check_all( DrTalks_Scheduler::take_pending_force() );
		wp_send_json_success( DrTalks_Scheduler::get_global_sync_status() );
	}

	public static function dismiss_notice(): void {
		self::verify();
		delete_option( DrTalks_Check::NOTICE_OPTION );
		wp_send_json_success();
	}

	/**
	 * Switch a site that uses Plain permalinks to post-name permalinks, which
	 * video pages need. Does nothing when a structure is already set.
	 */
	public static function fix_permalinks(): void {
		self::verify();
		if ( ! get_option( 'permalink_structure' ) ) {
			global $wp_rewrite;
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
			DrTalks_Post_Type::register();
			flush_rewrite_rules();
		}
		wp_send_json_success( [ 'fixed' => (bool) get_option( 'permalink_structure' ) ] );
	}

	// --- Appearance ----------------------------------------------------------

	public static function save_appearance(): void {
		self::verify();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in self::verify()
		$archive_enabled = ! empty( $_POST['archive_enabled'] );
		$old_slug        = (string) get_option( 'drtalks_archive_slug', 'podcast' );
		$slug            = sanitize_title( wp_unslash( $_POST['archive_slug'] ?? $old_slug ) );
		$heading         = sanitize_text_field( wp_unslash( $_POST['archive_heading'] ?? '' ) );
		$per_row         = min( 6, max( 1, absint( wp_unslash( $_POST['per_row'] ?? 4 ) ) ) );
		$rows            = min( 20, max( 1, absint( wp_unslash( $_POST['rows'] ?? 3 ) ) ) );
		$order           = sanitize_key( wp_unslash( $_POST['video_order'] ?? 'newest' ) );
		$style           = sanitize_key( wp_unslash( $_POST['template_style'] ?? 'video' ) );
		$watch_button    = ! empty( $_POST['show_watch_button'] );
		$confirmed       = ! empty( $_POST['confirm_slug'] );
		$accent          = sanitize_hex_color( trim( (string) wp_unslash( $_POST['accent_color'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by sanitize_hex_color(); the trim() in between hides that from the scanner.
		$cta_text        = sanitize_text_field( wp_unslash( $_POST['cta_text'] ?? '' ) );
		$cta_url         = esc_url_raw( trim( (string) wp_unslash( $_POST['cta_url'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by esc_url_raw(); the trim() in between hides that from the scanner.
		// Older copies of this screen's script don't send these three; leave them alone then.
		$has_look        = isset( $_POST['accent_color'] );
		$has_cta         = isset( $_POST['cta_text'], $_POST['cta_url'] );
		$description     = isset( $_POST['description_mode'] ) ? sanitize_key( wp_unslash( $_POST['description_mode'] ) ) : '';
		// Always sent as 1 or 0 by the current script; an older cached copy doesn't send it.
		$has_byline      = isset( $_POST['show_byline'] );
		$byline          = ! empty( $_POST['show_byline'] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( $archive_enabled ) {
			if ( $slug === '' ) {
				wp_send_json_error( [ 'field' => 'archive_slug', 'message' => __( 'Enter an address for your video page.', 'drtalks-videos' ) ] );
			}
			if ( $slug !== $old_slug ) {
				if ( get_page_by_path( $slug, OBJECT, [ 'page', 'post' ] ) ) {
					wp_send_json_error( [
						'field'   => 'archive_slug',
						/* translators: %s: URL slug. */
						'message' => sprintf( __( 'Your site already has a page at /%s/. Pick a different address.', 'drtalks-videos' ), $slug ),
					] );
				}
				$live = (int) wp_count_posts( 'drtalks_video' )->publish;
				if ( $live > 0 && ! $confirmed ) {
					wp_send_json_error( [ 'needs_confirm' => true, 'count' => $live, 'old' => $old_slug, 'new' => $slug ] );
				}
			}
			update_option( 'drtalks_archive_slug', $slug );
		}

		update_option( 'drtalks_archive_enabled', $archive_enabled ? 1 : 0 );
		update_option( 'drtalks_archive_heading', $heading !== '' ? $heading : 'Videos Archive' );
		update_option( 'drtalks_videos_per_row', $per_row );
		update_option( 'drtalks_videos_per_page', $per_row * $rows );
		update_option( 'drtalks_show_watch_button', $watch_button ? 1 : 0 );
		if ( in_array( $order, [ 'newest', 'oldest' ], true ) ) {
			update_option( 'drtalks_video_order', $order );
		}
		if ( in_array( $style, [ 'theme', 'video' ], true ) ) {
			update_option( 'drtalks_video_template_style', $style );
		}
		if ( $has_look ) {
			// An empty or unreadable value goes back to the default.
			update_option( 'drtalks_accent_color', $accent ?: DRTALKS_VIDEOS_DEFAULT_ACCENT );
		}
		if ( in_array( $description, [ 'full', 'short' ], true ) ) {
			update_option( 'drtalks_description_mode', $description );
		}
		if ( $has_byline ) {
			update_option( 'drtalks_show_byline', $byline ? 1 : 0 );
		}
		if ( $has_cta ) {
			update_option( 'drtalks_cta_text', $cta_text );
			update_option( 'drtalks_cta_url', $cta_url );
		}

		// The address and on/off switch change rewrite rules.
		DrTalks_Post_Type::register();
		flush_rewrite_rules( false );

		wp_send_json_success( [
			'archive_url' => $archive_enabled ? home_url( '/' . get_option( 'drtalks_archive_slug', 'podcast' ) . '/' ) : '',
			'per_page'    => $per_row * $rows,
			'accent'      => drtalks_accent_color(),
		] );
	}

	// --- Help: remove everything ---------------------------------------------

	/** Video posts deleted per request, so a site with many videos never times out. */
	const DELETE_BATCH = 25;

	/**
	 * Every option the plugin stores. Listed by name on purpose: a "drtalks_"
	 * prefix match could also catch settings that belong to another plugin.
	 * When you add an option to the plugin, add it here too.
	 *
	 * @return string[]
	 */
	private static function option_names(): array {
		return [
			'drtalks_accent_color',
			'drtalks_archive_enabled',
			'drtalks_archive_heading',
			'drtalks_archive_slug',
			'drtalks_cta_text',
			'drtalks_cta_url',
			'drtalks_description_mode',
			'drtalks_expert_slugs',
			'drtalks_experts_meta',
			'drtalks_hidden_videos',
			'drtalks_include_guests',
			'drtalks_last_sync_completed_at',
			'drtalks_last_sync_started_at',
			'drtalks_selected_videos',
			'drtalks_setup_done',
			'drtalks_show_byline',
			'drtalks_show_watch_button',
			'drtalks_sync_schedule',
			'drtalks_video_order',
			'drtalks_video_template_style',
			'drtalks_videos_db_version',
			'drtalks_videos_per_page',
			'drtalks_videos_per_row',
			DrTalks_Check::STATE_OPTION,
			DrTalks_Check::NOTICE_OPTION,
			DrTalks_Check::FORCE_OPTION,
			DrTalks_Touchpoints::CONNECT_OPTION,
			DrTalks_Touchpoints::DIVI_OPTION,
		];
	}

	/** How many video posts this site holds, in any status (drafts and trash included). */
	public static function video_post_count(): int {
		$query = new WP_Query( [
			'post_type'      => 'drtalks_video',
			'post_status'    => array_keys( get_post_stati() ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		] );
		return (int) $query->found_posts;
	}

	/** Filter terms deleted per request. */
	const DELETE_TERM_BATCH = 100;

	/**
	 * Remove everything the plugin has stored on this site: settings, video
	 * posts, filter terms, cached data, queued background jobs and the debug
	 * log. The plugin stays active and goes back to its first-run screen.
	 * Nothing on DrTalks.com is touched.
	 *
	 * Runs in small steps. The Help screen keeps calling until 'done' is true.
	 * Settings go first, in the very first call, so a run that is cut short has
	 * still cleared them. Every call is safe to repeat, so an interrupted run
	 * picks up where it left off.
	 */
	public static function delete_all_data(): void {
		self::verify();

		// Deleting posts runs other plugins' hooks. Anything one of them prints
		// would break the JSON reply and strand the run halfway, so hold output
		// back and drop it before replying.
		ob_start();

		// 1. Cancel queued jobs, then clear every setting. With nothing connected,
		// a job that is already running finds nothing to add back.
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			$hooks = [
				DrTalks_Scheduler::HOOK_SYNC_ALL,
				DrTalks_Scheduler::HOOK_SYNC_EXPERT,
				DrTalks_Scheduler::HOOK_FETCH_TRANSCRIPT,
				DrTalks_Scheduler::HOOK_FETCH_CUES,
				DrTalks_Scheduler::HOOK_CLEANUP_ORPHANS,
				DrTalks_Scheduler::HOOK_CHECK_SINGLES,
			];
			foreach ( $hooks as $hook ) {
				as_unschedule_all_actions( $hook, [], DrTalks_Scheduler::GROUP );
			}
		}
		foreach ( DrTalks_Admin_Page::expert_slugs() as $expert_slug ) {
			delete_transient( 'drtalks_expert_meta_' . $expert_slug );
			delete_transient( 'drtalks_sync_status_' . $expert_slug );
		}
		foreach ( self::option_names() as $name ) {
			delete_option( $name );
		}
		delete_transient( 'drtalks_sync_error' );
		delete_transient( DrTalks_Touchpoints::REDIRECT_TRANSIENT );
		DrTalks_Debug::delete_logs();

		// 2. Delete one batch of video posts. Their meta and term links go with them.
		$ids = get_posts( [
			'post_type'      => 'drtalks_video',
			'post_status'    => array_keys( get_post_stati() ),
			'posts_per_page' => self::DELETE_BATCH,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		] );
		$deleted = 0;
		foreach ( $ids as $post_id ) {
			$slug = (string) get_post_meta( $post_id, '_drtalks_video_slug', true );
			if ( $slug !== '' ) {
				delete_transient( 'drtalks_transcript_' . sanitize_key( $slug ) );
			}
			if ( wp_delete_post( $post_id, true ) ) {
				$deleted++;
			}
		}
		if ( $ids && ! $deleted ) {
			// Nothing could be deleted, so asking again would loop forever.
			ob_end_clean();
			wp_send_json_error( [
				'message' => __( 'Your settings are cleared, but your site would not let the plugin delete its videos. They are still in your database.', 'drtalks-videos' ),
			] );
		}

		$remaining = self::video_post_count();
		if ( $remaining > 0 ) {
			ob_end_clean();
			wp_send_json_success( [ 'done' => false, 'remaining' => $remaining ] );
		}

		// 3. No videos left: delete the filter terms, one batch per call.
		$budget = self::DELETE_TERM_BATCH;
		foreach ( DrTalks_Post_Type::TERM_GROUPS as $info ) {
			if ( $budget < 1 ) {
				break;
			}
			$term_ids = get_terms( [
				'taxonomy'   => $info['taxonomy'],
				'hide_empty' => false,
				'fields'     => 'ids',
				'number'     => $budget,
			] );
			if ( ! is_array( $term_ids ) ) {
				continue;
			}
			foreach ( $term_ids as $term_id ) {
				if ( wp_delete_term( (int) $term_id, $info['taxonomy'] ) === true ) {
					$budget--;
				}
			}
		}
		if ( $budget < 1 ) {
			// A full batch went, so there may be more. The next call checks.
			ob_end_clean();
			wp_send_json_success( [ 'done' => false, 'remaining' => 0 ] );
		}

		// The video page address went back to its default with the settings.
		// WordPress rebuilds its link rules on the next page load.
		delete_option( 'rewrite_rules' );

		ob_end_clean();
		wp_send_json_success( [ 'done' => true, 'remaining' => 0 ] );
	}
}
