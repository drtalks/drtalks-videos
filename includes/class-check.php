<?php
/**
 * The check: one pass that makes this site match DrTalks.com.
 *
 * For each connected expert it walks the expert's video list in batches and:
 *  - adds videos that are new,
 *  - updates videos whose `modified_at` moved (DrTalks.com always wins),
 *  - takes off videos that are no longer on the list.
 *
 * Taking a video off means setting its post to draft, never deleting it, so it
 * comes back at the same address if it is published again.
 *
 * Removals depend only on the list, and only happen after the whole list was
 * read without an error. An outage or a partial list changes nothing.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Check {

	/** Per-expert progress of the check that is currently running. */
	const STATE_OPTION = 'drtalks_check_state';

	/** Videos taken off because they were removed on DrTalks.com, until dismissed. */
	const NOTICE_OPTION = 'drtalks_removed_notice';

	/** When set, the next scheduled check re-downloads every video once. */
	const FORCE_OPTION = 'drtalks_force_next_check';

	/** Post meta: set once a video has been downloaded with its health areas, conditions and symptoms. */
	const TERMS_META = '_drtalks_terms_synced';

	/**
	 * A video downloaded before the API sent health areas, conditions and
	 * symptoms has none, and its modified time won't change just for that.
	 * Such a video is downloaded once more on the next check, whatever caused
	 * it to be missed (an upgrade that ran before the API had the fields, a
	 * check that failed halfway).
	 */
	public static function needs_terms( int $post_id ): bool {
		return ! get_post_meta( $post_id, self::TERMS_META, true );
	}

	/** Post meta on a draft post: why it is off the site. */
	const OFF_META    = '_drtalks_off';
	const OFF_HIDDEN  = 'hidden';   // The site owner hid it.
	const OFF_REMOVED = 'removed';  // No longer published on DrTalks.com.
	const OFF_GUEST   = 'guest';    // Guest appearance, and guest appearances are turned off.

	/** An expert profile must be reported missing this many checks in a row before its videos come off. */
	const MISSES_BEFORE_REMOVAL = 2;

	// --- Settings ------------------------------------------------------------

	public static function include_guests(): bool {
		return (bool) get_option( 'drtalks_include_guests', 1 );
	}

	// --- Taking a video off / putting it back -------------------------------

	/**
	 * Take a video off the site without deleting it.
	 */
	public static function take_off( int $post_id, string $reason ): void {
		wp_update_post( [ 'ID' => $post_id, 'post_status' => 'draft' ] );
		update_post_meta( $post_id, self::OFF_META, $reason );
	}

	/**
	 * Put a video that was taken off back on the site, at its old address.
	 */
	public static function put_back( int $post_id ): void {
		wp_update_post( [ 'ID' => $post_id, 'post_status' => 'publish', 'edit_date' => true ] );
		delete_post_meta( $post_id, self::OFF_META );
	}

	/**
	 * Why a video is off the site, or '' when it is not (or is unknown here).
	 */
	public static function off_reason_for_slug( string $slug ): string {
		$posts = get_posts( [
			'post_type'      => 'drtalks_video',
			'post_status'    => 'draft',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => [
				[ 'key' => '_drtalks_video_slug', 'value' => sanitize_title( $slug ) ],
			],
		] );
		return $posts ? (string) get_post_meta( (int) $posts[0], self::OFF_META, true ) : '';
	}

	// --- Errors --------------------------------------------------------------

	/**
	 * True when DrTalks.com explicitly answered "this does not exist" — as
	 * opposed to a timeout, a server error, or a response from something that is
	 * not the DrTalks API. Only an explicit answer may lead to a removal.
	 */
	public static function is_gone( $error ): bool {
		if ( ! is_wp_error( $error ) ) {
			return false;
		}
		$data = $error->get_error_data();
		return is_array( $data ) && (int) ( $data['status'] ?? 0 ) === 404 && ! empty( $data['body_error'] );
	}

	// --- The expert check ----------------------------------------------------

	/**
	 * Check one batch of an expert's videos. The caller re-queues with
	 * offset + batch size while `has_more` is true; the last batch finishes
	 * the check (removals, bookkeeping).
	 *
	 * @param  bool $force Re-download every video, whether or not it changed.
	 * @return array { processed: int, has_more: bool, error: string|null }
	 */
	public static function run_batch( string $expert_slug, int $batch_size, int $offset, bool $force ): array {
		set_time_limit( 60 );

		$state = self::get_state( $expert_slug );
		if ( $offset === 0 || empty( $state ) ) {
			$state = [
				'seen'          => [],
				'guests'        => [],
				'guest_skipped' => [],
				'received'      => 0,
				'total'         => 0,
				'added'         => 0,
				'updated'       => 0,
				'errors'        => 0,
				// A check that did not start at the first video cannot be trusted for removals.
				'failed'        => $offset !== 0,
			];
		}

		$api    = new DrTalks_API_Client();
		$sync   = new DrTalks_Sync();
		$page   = (int) floor( $offset / $batch_size ) + 1;
		$result = $api->get_expert_videos( $expert_slug, $page, $batch_size );

		if ( is_wp_error( $result ) ) {
			$msg = $result->get_error_message();
			if ( self::is_gone( $result ) ) {
				self::record_expert_missing( $expert_slug );
			} else {
				set_transient( 'drtalks_sync_error', $msg, DAY_IN_SECONDS );
			}
			$state['failed'] = true;
			self::finish( $expert_slug, $state, $msg );
			return [ 'processed' => 0, 'has_more' => false, 'error' => $msg ];
		}

		$videos         = is_array( $result['videos'] ?? null ) ? $result['videos'] : [];
		$has_more       = (bool) ( $result['has_more'] ?? false );
		$state['total'] = (int) ( $result['total'] ?? 0 );

		if ( $offset === 0 && is_array( $result['expert'] ?? null ) ) {
			self::apply_expert_profile( $expert_slug, $result['expert'], $force );
			$state['profile'] = self::profile_fields( $expert_slug, $result['expert'] );
		}
		$profile = is_array( $state['profile'] ?? null ) ? $state['profile'] : [];

		$batch_slugs = [];
		foreach ( $videos as $v ) {
			$slug = sanitize_title( $v['slug'] ?? '' );
			if ( $slug ) {
				$batch_slugs[] = $slug;
			}
		}
		$existing       = $sync->find_posts( $batch_slugs );
		$hidden         = self::hidden_slugs();
		$include_guests = self::include_guests();
		$processed      = 0;

		foreach ( $videos as $v ) {
			$slug = sanitize_title( $v['slug'] ?? '' );
			if ( ! $slug ) {
				continue;
			}
			$state['received']++;

			$is_guest = ( ( $v['role'] ?? 'host' ) === 'guest' );
			if ( $is_guest && ! $include_guests ) {
				$state['guest_skipped'][] = $slug;
				continue;
			}
			$state['seen'][] = $slug;
			if ( $is_guest ) {
				$state['guests'][] = $slug;
			}

			if ( isset( $hidden[ $slug ] ) ) {
				continue;
			}

			$post          = $existing[ $slug ] ?? null;
			$list_modified = sanitize_text_field( (string) ( $v['modified_at'] ?? '' ) );

			if ( ! $post ) {
				$data = $api->get_video( $slug );
				if ( is_wp_error( $data ) ) {
					$state['errors']++;
					continue;
				}
				$post_id = $sync->create_post( $slug, $data );
				if ( $post_id ) {
					if ( $list_modified !== '' ) {
						update_post_meta( $post_id, '_drtalks_modified_at', $list_modified );
					}
					if ( ! $is_guest ) {
						self::fill_missing_host( (int) $post_id, $profile );
					}
					$state['added']++;
					$processed++;
				} else {
					$state['errors']++;
				}
				continue;
			}

			if ( get_post_meta( $post->ID, self::OFF_META, true ) === self::OFF_HIDDEN ) {
				continue;
			}

			$stored_modified = (string) get_post_meta( $post->ID, '_drtalks_modified_at', true );
			if ( $force || self::needs_terms( (int) $post->ID ) || ( $list_modified !== '' && $list_modified !== $stored_modified ) ) {
				$data = $api->get_video( $slug );
				if ( is_wp_error( $data ) ) {
					$state['errors']++;
				} else {
					$sync->apply( $post->ID, $data, $list_modified );
					$state['updated']++;
					$processed++;
				}
			} elseif ( self::apply_list_fields( $post, $v ) ) {
				$state['updated']++;
				$processed++;
			}

			if ( ! $is_guest ) {
				self::fill_missing_host( $post->ID, $profile );
			}

			// Back on the list after being taken off (or trashed by hand): put it back.
			if ( $post->post_status !== 'publish' ) {
				self::put_back( $post->ID );
				$state['added']++;
			}
		}

		if ( $has_more ) {
			self::set_state( $expert_slug, $state );
			self::publish_progress( $expert_slug, $state );
		} else {
			self::finish( $expert_slug, $state, null );
		}

		return [ 'processed' => $processed, 'has_more' => $has_more, 'error' => null ];
	}

	/**
	 * Part-way through a check: add what this run has seen so far to the
	 * expert's list, so videos show on the site and in the admin as they
	 * arrive instead of all at once when the last batch is done.
	 *
	 * Only ever adds. Removals wait for finish(), once the whole list was read.
	 */
	private static function publish_progress( string $expert_slug, array $state ): void {
		// Disconnected while the check was running: leave nothing behind.
		if ( ! in_array( $expert_slug, DrTalks_Admin_Page::expert_slugs(), true ) ) {
			return;
		}

		$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $meta_all ) ) {
			$meta_all = [];
		}
		$meta       = is_array( $meta_all[ $expert_slug ] ?? null ) ? $meta_all[ $expert_slug ] : [];
		$old_videos = is_array( $meta['video_slugs'] ?? null ) ? $meta['video_slugs'] : [];
		$old_guests = is_array( $meta['guest_slugs'] ?? null ) ? $meta['guest_slugs'] : [];

		$videos = array_values( array_unique( array_merge( $old_videos, $state['seen'] ?? [] ) ) );
		$guests = array_values( array_unique( array_merge( $old_guests, $state['guests'] ?? [] ) ) );
		if ( count( $videos ) === count( $old_videos ) && count( $guests ) === count( $old_guests ) ) {
			return;
		}

		$meta['video_slugs']      = $videos;
		$meta['guest_slugs']      = $guests;
		$meta_all[ $expert_slug ] = $meta;
		update_option( 'drtalks_experts_meta', wp_json_encode( $meta_all ), false );
	}

	/**
	 * Close a check: apply removals if the whole list was read, then record the result.
	 */
	private static function finish( string $expert_slug, array $state, ?string $error ): void {
		$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $meta_all ) ) {
			$meta_all = [];
		}
		$meta = is_array( $meta_all[ $expert_slug ] ?? null ) ? $meta_all[ $expert_slug ] : [];
		$old  = is_array( $meta['video_slugs'] ?? null ) ? $meta['video_slugs'] : [];
		$seen = array_values( array_unique( $state['seen'] ?? [] ) );

		// The list is only the truth when every page arrived and the pages add
		// up to the total DrTalks.com reported. Otherwise nothing is removed.
		$complete = empty( $state['failed'] ) && (int) ( $state['received'] ?? 0 ) >= (int) ( $state['total'] ?? 0 );

		$removed = [];
		if ( $complete ) {
			$gone = array_values( array_diff( $old, $seen ) );
			if ( $gone ) {
				$kept_elsewhere = self::slugs_tracked_elsewhere( $expert_slug, $meta_all );
				$guest_skipped  = array_flip( $state['guest_skipped'] ?? [] );
				$posts          = ( new DrTalks_Sync() )->find_posts( $gone );
				foreach ( $gone as $slug ) {
					$post = $posts[ $slug ] ?? null;
					if ( isset( $kept_elsewhere[ $slug ] ) || ! $post || $post->post_status !== 'publish' ) {
						continue;
					}
					if ( isset( $guest_skipped[ $slug ] ) ) {
						self::take_off( $post->ID, self::OFF_GUEST );
					} else {
						self::take_off( $post->ID, self::OFF_REMOVED );
						$removed[] = [ 'slug' => $slug, 'title' => get_the_title( $post->ID ), 'time' => time() ];
					}
				}
			}
			$meta['video_slugs'] = $seen;
			$meta['guest_slugs'] = array_values( array_unique( $state['guests'] ?? [] ) );
			$meta['video_count'] = count( $seen );
			$meta['misses']      = 0;
			$meta['gone']        = false;
			delete_transient( 'drtalks_sync_error' );
		} else {
			// Keep everything already tracked and add what this run saw, so new
			// videos show on the site even when the run could not finish.
			$meta['video_slugs'] = array_values( array_unique( array_merge( $old, $seen ) ) );
		}

		$meta['last_check'] = [
			'time'     => time(),
			'added'    => (int) ( $state['added'] ?? 0 ),
			'updated'  => (int) ( $state['updated'] ?? 0 ),
			'removed'  => count( $removed ),
			'errors'   => (int) ( $state['errors'] ?? 0 ),
			'complete' => $complete,
			'error'    => $error,
		];

		// record_expert_missing() may have written to the option during this run.
		$fresh = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( is_array( $fresh ) && isset( $fresh[ $expert_slug ] ) && ! $complete ) {
			$meta['misses'] = $fresh[ $expert_slug ]['misses'] ?? ( $meta['misses'] ?? 0 );
			$meta['gone']   = $fresh[ $expert_slug ]['gone'] ?? ( $meta['gone'] ?? false );
		}
		if ( ! is_array( $fresh ) ) {
			$fresh = [];
		}
		$fresh[ $expert_slug ] = $meta;
		update_option( 'drtalks_experts_meta', wp_json_encode( $fresh ), false );

		self::add_removed_notice( $removed );
		self::clear_state( $expert_slug );
	}

	/**
	 * DrTalks.com said this expert profile does not exist. One such answer
	 * changes nothing; after MISSES_BEFORE_REMOVAL in a row the expert is marked
	 * gone and their videos come off.
	 */
	private static function record_expert_missing( string $expert_slug ): void {
		$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $meta_all ) || ! isset( $meta_all[ $expert_slug ] ) ) {
			return;
		}
		$misses = (int) ( $meta_all[ $expert_slug ]['misses'] ?? 0 ) + 1;
		$meta_all[ $expert_slug ]['misses'] = $misses;

		if ( $misses >= self::MISSES_BEFORE_REMOVAL && empty( $meta_all[ $expert_slug ]['gone'] ) ) {
			$meta_all[ $expert_slug ]['gone'] = true;

			$slugs          = is_array( $meta_all[ $expert_slug ]['video_slugs'] ?? null ) ? $meta_all[ $expert_slug ]['video_slugs'] : [];
			$kept_elsewhere = self::slugs_tracked_elsewhere( $expert_slug, $meta_all );
			$removed        = [];
			foreach ( ( new DrTalks_Sync() )->find_posts( $slugs ) as $slug => $post ) {
				if ( isset( $kept_elsewhere[ $slug ] ) || $post->post_status !== 'publish' ) {
					continue;
				}
				self::take_off( $post->ID, self::OFF_REMOVED );
				$removed[] = [ 'slug' => $slug, 'title' => get_the_title( $post->ID ), 'time' => time() ];
			}
			self::add_removed_notice( $removed );
		}

		update_option( 'drtalks_experts_meta', wp_json_encode( $meta_all ), false );
	}

	/**
	 * Cheap update from the list itself (no extra request): title, publish date
	 * and the stable video id.
	 *
	 * @return bool Whether anything changed.
	 */
	private static function apply_list_fields( WP_Post $post, array $v ): bool {
		$args  = [];
		$title = sanitize_text_field( (string) ( $v['title'] ?? '' ) );
		if ( $title !== '' && $title !== $post->post_title ) {
			$args['post_title'] = $title;
		}

		$published = sanitize_text_field( (string) ( $v['published_at'] ?? '' ) );
		$date_args = DrTalks_Sync::date_args( $published );
		if ( $date_args && $date_args['post_date_gmt'] !== $post->post_date_gmt ) {
			$args = array_merge( $args, $date_args );
			update_post_meta( $post->ID, '_drtalks_published_at', $published );
		}

		$changed = false;
		if ( $args ) {
			wp_update_post( array_merge( [ 'ID' => $post->ID ], $args ) );
			$changed = true;
		}

		$id = absint( $v['id'] ?? 0 );
		if ( $id && $id !== (int) get_post_meta( $post->ID, '_drtalks_video_id', true ) ) {
			update_post_meta( $post->ID, '_drtalks_video_id', $id );
		}

		return $changed;
	}

	/**
	 * Refresh the host's name, photo, bio, credentials and title on every one
	 * of their videos from the profile the list returns — no per-video request.
	 */
	private static function apply_expert_profile( string $expert_slug, array $expert, bool $force ): void {
		$modified = sanitize_text_field( (string) ( $expert['modified_at'] ?? '' ) );
		$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $meta_all ) ) {
			$meta_all = [];
		}
		$stored = (string) ( $meta_all[ $expert_slug ]['profile_modified_at'] ?? '' );
		if ( $modified === '' || ( ! $force && $modified === $stored ) ) {
			return;
		}

		$fields = self::profile_fields( $expert_slug, $expert );
		$name   = $fields['_drtalks_expert_name'];
		$photo  = $fields['_drtalks_expert_photo'];
		unset( $fields['_drtalks_expert_slug'] );

		$post_ids = get_posts( [
			'post_type'      => 'drtalks_video',
			'post_status'    => [ 'publish', 'draft' ],
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => [
				[ 'key' => '_drtalks_expert_slug', 'value' => $expert_slug ],
			],
		] );
		foreach ( $post_ids as $post_id ) {
			foreach ( $fields as $key => $value ) {
				update_post_meta( (int) $post_id, $key, $value );
			}
		}

		$patch = [ 'profile_modified_at' => $modified ];
		if ( $name !== '' ) {
			$patch['name'] = $name;
		}
		if ( $photo !== '' ) {
			$patch['photo_url'] = $photo;
		}
		$meta_all[ $expert_slug ] = array_merge( is_array( $meta_all[ $expert_slug ] ?? null ) ? $meta_all[ $expert_slug ] : [], $patch );
		update_option( 'drtalks_experts_meta', wp_json_encode( $meta_all ), false );
	}

	/**
	 * The host meta fields for a video, from the profile the expert's list returns.
	 *
	 * @return array<string,string>
	 */
	private static function profile_fields( string $expert_slug, array $expert ): array {
		return [
			'_drtalks_expert_slug'        => $expert_slug,
			'_drtalks_expert_name'        => sanitize_text_field( (string) ( $expert['name'] ?? '' ) ),
			'_drtalks_expert_photo'       => esc_url_raw( (string) ( $expert['photo_url'] ?? '' ) ),
			'_drtalks_expert_bio'         => sanitize_textarea_field( (string) ( $expert['bio'] ?? '' ) ),
			'_drtalks_expert_credentials' => sanitize_text_field( (string) ( $expert['credentials'] ?? '' ) ),
			'_drtalks_expert_title'       => sanitize_text_field( (string) ( $expert['professional_title'] ?? '' ) ),
		];
	}

	/**
	 * A video this expert hosts whose own details came back without a host:
	 * fill the host in from the expert's profile, so the page is never
	 * published without a name, photo and bio.
	 */
	private static function fill_missing_host( int $post_id, array $profile ): void {
		if ( empty( $profile['_drtalks_expert_name'] ) || get_post_meta( $post_id, '_drtalks_expert_slug', true ) !== '' ) {
			return;
		}
		foreach ( $profile as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}
	}

	// --- Videos added one by one --------------------------------------------

	/**
	 * Check every individually added video: update it if it changed, take it
	 * off if DrTalks.com says it no longer exists, put it back if it returned.
	 */
	public static function check_singles( bool $force = false ): void {
		$selected = json_decode( get_option( 'drtalks_selected_videos', '[]' ), true );
		if ( ! is_array( $selected ) || empty( $selected ) ) {
			return;
		}
		set_time_limit( 120 );

		$api     = new DrTalks_API_Client();
		$sync    = new DrTalks_Sync();
		$posts   = $sync->find_posts( $selected );
		$removed = [];

		foreach ( $selected as $slug ) {
			$slug = sanitize_title( (string) $slug );
			$post = $posts[ $slug ] ?? null;
			if ( ! $slug || ( $post && get_post_meta( $post->ID, self::OFF_META, true ) === self::OFF_HIDDEN ) ) {
				continue;
			}

			$data = $api->get_video( $slug );
			if ( is_wp_error( $data ) ) {
				if ( self::is_gone( $data ) && $post && $post->post_status === 'publish' ) {
					self::take_off( $post->ID, self::OFF_REMOVED );
					$removed[] = [ 'slug' => $slug, 'title' => get_the_title( $post->ID ), 'time' => time() ];
				}
				continue;
			}

			if ( ! $post ) {
				$sync->create_post( $slug, $data );
				continue;
			}

			$modified = (string) ( $data['_drtalks_modified_at'] ?? '' );
			if ( $force || self::needs_terms( (int) $post->ID ) || ( $modified !== '' && $modified !== (string) get_post_meta( $post->ID, '_drtalks_modified_at', true ) ) ) {
				$sync->apply( $post->ID, $data );
			}
			if ( $post->post_status !== 'publish' ) {
				self::put_back( $post->ID );
			}
		}

		self::add_removed_notice( $removed );
	}

	// --- Helpers -------------------------------------------------------------

	/**
	 * @return array<string,true> Hidden video slugs.
	 */
	public static function hidden_slugs(): array {
		$raw = json_decode( get_option( 'drtalks_hidden_videos', '[]' ), true );
		$out = [];
		if ( is_array( $raw ) ) {
			foreach ( $raw as $item ) {
				$slug = is_array( $item ) ? ( $item['slug'] ?? '' ) : $item;
				$slug = sanitize_title( (string) $slug );
				if ( $slug ) {
					$out[ $slug ] = true;
				}
			}
		}
		return $out;
	}

	/**
	 * Slugs that must stay on the site whatever happens to this expert's list:
	 * videos added one by one, and videos on another connected expert's list.
	 *
	 * @return array<string,true>
	 */
	private static function slugs_tracked_elsewhere( string $expert_slug, array $meta_all ): array {
		$selected = json_decode( get_option( 'drtalks_selected_videos', '[]' ), true );
		$slugs    = is_array( $selected ) ? $selected : [];
		foreach ( $meta_all as $other_slug => $other ) {
			if ( $other_slug === $expert_slug || ! is_array( $other['video_slugs'] ?? null ) ) {
				continue;
			}
			$slugs = array_merge( $slugs, $other['video_slugs'] );
		}
		return array_fill_keys( array_filter( array_map( 'strval', $slugs ) ), true );
	}

	/**
	 * @param array[] $removed Each { slug, title, time }.
	 */
	private static function add_removed_notice( array $removed ): void {
		if ( empty( $removed ) ) {
			return;
		}
		$notice = json_decode( get_option( self::NOTICE_OPTION, '[]' ), true );
		if ( ! is_array( $notice ) ) {
			$notice = [];
		}
		$notice = array_slice( array_merge( $notice, $removed ), -50 );
		update_option( self::NOTICE_OPTION, wp_json_encode( $notice ), false );
	}

	private static function get_state( string $expert_slug ): array {
		$all = json_decode( get_option( self::STATE_OPTION, '{}' ), true );
		return ( is_array( $all ) && is_array( $all[ $expert_slug ] ?? null ) ) ? $all[ $expert_slug ] : [];
	}

	private static function set_state( string $expert_slug, array $state ): void {
		$all = json_decode( get_option( self::STATE_OPTION, '{}' ), true );
		if ( ! is_array( $all ) ) {
			$all = [];
		}
		$all[ $expert_slug ] = $state;
		update_option( self::STATE_OPTION, wp_json_encode( $all ), false );
	}

	private static function clear_state( string $expert_slug ): void {
		$all = json_decode( get_option( self::STATE_OPTION, '{}' ), true );
		if ( is_array( $all ) && isset( $all[ $expert_slug ] ) ) {
			unset( $all[ $expert_slug ] );
			update_option( self::STATE_OPTION, wp_json_encode( $all ), false );
		}
	}
}
