<?php
/**
 * Import/sync logic for DrTalks videos.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Sync {

	private DrTalks_API_Client $api;

	public function __construct() {
		$this->api = new DrTalks_API_Client();
	}

	/**
	 * Sync videos for an expert.
	 *
	 * @param  string $expert_slug     The expert's DrTalks slug.
	 * @param  int    $max_videos      Hard cap on videos to process this call. 0 = no limit (cron use).
	 * @param  bool   $update_existing When true (cron), re-fetches and updates existing posts.
	 *                                 When false (initial add), inserts only new videos.
	 * @return array  { created: int, updated: int, skipped: int, error: string|null }
	 */
	public function sync_expert( string $expert_slug, int $max_videos = 0, bool $update_existing = false ): array {
		set_time_limit( 120 );

		$created  = 0;
		$updated  = 0;
		$skipped  = 0;
		$page     = 1;
		$has_more = true;
		$all_slugs = [];
		$page_size = $max_videos > 0 ? min( $max_videos, 50 ) : 50;

		while ( $has_more ) {
			if ( $max_videos > 0 && count( $all_slugs ) >= $max_videos ) {
				break;
			}
			$result = $this->api->get_expert_videos( $expert_slug, $page, $page_size );
			if ( is_wp_error( $result ) ) {
				$msg = $result->get_error_message();
				set_transient( 'drtalks_sync_error', $msg, DAY_IN_SECONDS );
				return [ 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'error' => $msg ];
			}

			$videos   = $result['videos'] ?? [];
			$has_more = (bool) ( $result['has_more'] ?? false );
			$page++;

		foreach ( $videos as $v ) {
			$all_slugs[] = sanitize_title( $v['slug'] ?? '' );
		}
	}

	if ( $max_videos > 0 ) {
		$all_slugs = array_slice( $all_slugs, 0, $max_videos );
	}

	// Persist the full list of video slugs for this expert so the panel can display them
	// correctly regardless of _drtalks_expert_slug meta on individual posts.
	$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
	if ( ! is_array( $meta_all ) ) {
		$meta_all = [];
	}
	$meta_all[ $expert_slug ] = array_merge( $meta_all[ $expert_slug ] ?? [], [
		'video_slugs' => array_values( array_filter( $all_slugs ) ),
	] );
	update_option( 'drtalks_experts_meta', wp_json_encode( $meta_all ), false );

	// Fetch existing posts by video slug — a video is unique by its slug, not by expert.
	$existing_posts = $this->get_existing_posts_by_slugs( $all_slugs );

	// Build skip-list from hidden videos option.
	$hidden_raw   = json_decode( get_option( 'drtalks_hidden_videos', '[]' ), true );
	$hidden_slugs = [];
	if ( is_array( $hidden_raw ) ) {
		foreach ( $hidden_raw as $item ) {
			if ( ! empty( $item['slug'] ) ) {
				$hidden_slugs[ sanitize_title( $item['slug'] ) ] = true;
			}
		}
	}

	foreach ( $all_slugs as $slug ) {
		if ( ! $slug ) {
			continue;
		}

		if ( isset( $hidden_slugs[ $slug ] ) ) {
			$skipped++;
			continue;
		}

		if ( isset( $existing_posts[ $slug ] ) ) {
			$post = $existing_posts[ $slug ];

			// Restore trashed posts.
			if ( $post->post_status === 'trash' ) {
				wp_update_post( [ 'ID' => $post->ID, 'post_status' => 'publish' ] );
			}

			if ( $update_existing ) {
				$video_data = $this->api->get_video( $slug );
				if ( is_wp_error( $video_data ) ) {
					$skipped++;
					continue;
				}
				$this->apply( $post->ID, $video_data );
				$updated++;
			} else {
				$skipped++;
			}
		} else {
			$video_data = $this->api->get_video( $slug );
			if ( is_wp_error( $video_data ) ) {
				$skipped++;
				continue;
			}
			$post_id = $this->create_post( $slug, $video_data );
			if ( $post_id ) {
				$created++;
			} else {
				$skipped++;
				DrTalks_Debug::error( 'Failed to create post', [ 'slug' => $slug ] );
			}
		}
	}

		delete_transient( 'drtalks_sync_error' );

		$result = [ 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'error' => null ];
		DrTalks_Debug::log_sync( $expert_slug, $result );
		return $result;
	}

	/**
	 * Import a single video by slug.
	 *
	 * @return int|WP_Error  Post ID on success.
	 */
	public function sync_video( string $slug ) {
		$video_data = $this->api->get_video( $slug );
		if ( is_wp_error( $video_data ) ) {
			return $video_data;
		}

		// Check for existing post (any status, including trash).
		$existing = $this->get_post_by_video_slug( $slug );
		if ( $existing ) {
			// If the post was trashed (e.g. from a previous remove_video call),
			// restore it to publish so get_permalink() returns a proper URL and
			// the admin panel query (post_status=publish) can find it again.
			// A hidden video stays hidden; anything else that is off the site
			// (trashed, or taken off by a check) comes back.
			$this->apply( $existing->ID, $video_data );
			if ( $existing->post_status !== 'publish'
				&& get_post_meta( $existing->ID, DrTalks_Check::OFF_META, true ) !== DrTalks_Check::OFF_HIDDEN ) {
				DrTalks_Check::put_back( $existing->ID );
			}
			return $existing->ID;
		}

		return $this->create_post( $slug, $video_data );
	}

	/**
	 * Create a new drtalks_video CPT post.
	 *
	 * The post is dated with the video's original DrTalks.com publish date, so
	 * "newest first" on the site means newest on DrTalks.com, not newest synced.
	 *
	 * @return int|false
	 */
	public function create_post( string $slug, array $data ) {
		$post_id = wp_insert_post( array_merge( [
			'post_type'   => 'drtalks_video',
			'post_status' => 'publish',
			'post_title'  => $data['_title'] ?? $slug,
		], self::date_args( (string) ( $data['_drtalks_published_at'] ?? '' ) ) ), true );

		if ( is_wp_error( $post_id ) ) {
			DrTalks_Debug::error( "create_post failed: $slug", [ 'error' => $post_id->get_error_message() ] );
			return false;
		}

		$this->update_post_meta_from_data( $post_id, $data );

		return $post_id;
	}

	/**
	 * Overwrite an existing post with fresh API data: title, publish date and
	 * every meta field. DrTalks.com always wins over local edits.
	 *
	 * @param string $list_modified The `modified_at` the expert's video list
	 *                              reported, when the caller has it. Stored so
	 *                              the next check compares like with like.
	 */
	public function apply( int $post_id, array $data, string $list_modified = '' ): void {
		$args = self::date_args( (string) ( $data['_drtalks_published_at'] ?? '' ) );
		if ( ! empty( $data['_title'] ) ) {
			$args['post_title'] = $data['_title'];
		}
		if ( $args ) {
			wp_update_post( array_merge( [ 'ID' => $post_id ], $args ) );
		}
		$this->update_post_meta_from_data( $post_id, $data );
		if ( $list_modified !== '' ) {
			update_post_meta( $post_id, '_drtalks_modified_at', $list_modified );
		}
	}

	/**
	 * wp_insert_post / wp_update_post date arguments for an ISO 8601 publish
	 * date. Empty when the date is missing, unparseable or in the future.
	 *
	 * @return array { post_date_gmt, post_date, edit_date } or [].
	 */
	public static function date_args( string $published_at ): array {
		$ts = $published_at !== '' ? strtotime( $published_at ) : false;
		if ( ! $ts || $ts > time() ) {
			return [];
		}
		$gmt = gmdate( 'Y-m-d H:i:s', $ts );
		return [
			'post_date_gmt' => $gmt,
			'post_date'     => get_date_from_gmt( $gmt ),
			'edit_date'     => true,
		];
	}

	/**
	 * Write all meta fields from sanitized API data.
	 */
	private function update_post_meta_from_data( int $post_id, array $data ): void {
		$meta_keys = [
			'_drtalks_video_slug',
			'_drtalks_embed_url',
			'_drtalks_thumbnail',
			'_drtalks_description',
			'_drtalks_transcript',
			'_drtalks_duration',
			'_drtalks_captions_url',
			'_drtalks_chapters',
			'_drtalks_published_at',
			'_drtalks_video_id',
			'_drtalks_modified_at',
			'_drtalks_synced_at',
			'_drtalks_expert_slug',
			'_drtalks_expert_name',
			'_drtalks_expert_photo',
			'_drtalks_expert_bio',
			'_drtalks_expert_credentials',
			'_drtalks_expert_title',
			'_drtalks_guests',
		];

		foreach ( $meta_keys as $key ) {
			if ( isset( $data[ $key ] ) ) {
				update_post_meta( $post_id, $key, $data[ $key ] );
			}
		}

		// Health areas, conditions and symptoms, for the filter on the video page.
		if ( isset( $data['_drtalks_terms'] ) && is_array( $data['_drtalks_terms'] ) ) {
			DrTalks_Post_Type::set_video_terms( $post_id, $data['_drtalks_terms'] );
			// Marks the video as having them, even when DrTalks.com sent none,
			// so the check stops downloading it again (see DrTalks_Check::needs_terms()).
			update_post_meta( $post_id, DrTalks_Check::TERMS_META, 1 );
		}

		// Timestamped transcript cues are parsed from the video's .vtt captions
		// file in a background job (server-side fetch, one-time per captions URL).
		$captions_url = (string) ( $data['_drtalks_captions_url'] ?? '' );
		if ( $captions_url && get_post_meta( $post_id, '_drtalks_cues_source', true ) !== $captions_url
			&& class_exists( 'DrTalks_Scheduler' ) ) {
			DrTalks_Scheduler::queue_fetch_cues( $post_id );
		}
	}

	/**
	 * Return existing drtalks_video posts keyed by video slug.
	 * Videos are unique by their slug — not by expert.
	 *
	 * @param  string[] $slugs  Video slugs to look up.
	 * @return WP_Post[]  Keyed by _drtalks_video_slug value.
	 */
	private function get_existing_posts_by_slugs( array $slugs ): array {
		return $this->find_posts( $slugs );
	}

	/**
	 * Existing posts for a set of video slugs, in any state the plugin uses:
	 * live, taken off the site (draft) or trashed. Keyed by video slug.
	 *
	 * @param  string[] $slugs
	 * @return WP_Post[]
	 */
	public function find_posts( array $slugs ): array {
		$slugs = array_values( array_filter( $slugs ) );
		if ( empty( $slugs ) ) {
			return [];
		}

		$posts = get_posts( [
			'post_type'      => 'drtalks_video',
			'post_status'    => [ 'publish', 'draft', 'trash' ],
			'posts_per_page' => -1,
			'meta_query'     => [
				[
					'key'     => '_drtalks_video_slug',
					'value'   => $slugs,
					'compare' => 'IN',
				],
			],
		] );

		$indexed = [];
		foreach ( $posts as $post ) {
			$slug = get_post_meta( $post->ID, '_drtalks_video_slug', true );
			if ( $slug ) {
				$indexed[ $slug ] = $post;
			}
		}

		return $indexed;
	}

	/**
	 * Find a single existing post by video slug.
	 *
	 * @return WP_Post|null
	 */
	private function get_post_by_video_slug( string $slug ): ?WP_Post {
		$posts = get_posts( [
			'post_type'      => 'drtalks_video',
			'post_status'    => [ 'publish', 'draft', 'trash' ],
			'posts_per_page' => 1,
			'meta_query'     => [
				[
					'key'   => '_drtalks_video_slug',
					'value' => sanitize_title( $slug ),
				],
			],
		] );

		return $posts[0] ?? null;
	}
}
