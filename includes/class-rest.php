<?php
/**
 * Public, read-only list of the videos this site shows.
 *
 *   GET /wp-json/drtalks-videos/v1/videos?page=1&per_page=100
 *
 * Lets another service learn which DrTalks videos are on this site and at
 * which address, without reading the sitemap or the pages. DrTalks' own tools
 * call it; the plugin itself never sends this anywhere.
 *
 * Everything in the response is already on the site's public pages: the
 * address of each video page, the DrTalks video it plays, and the button shown
 * under it. No transcripts, no settings, nothing about the site's owner.
 * Hidden videos and videos taken down on DrTalks are left out, the same way
 * the video page leaves them out (DrTalks_Post_Type::get_allowed_video_slugs()).
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Rest {

	const REST_NAMESPACE = 'drtalks-videos/v1';
	const MAX_PER_PAGE   = 100;

	public static function init(): void {
		add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
	}

	public static function register_routes(): void {
		register_rest_route( self::REST_NAMESPACE, '/videos', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ __CLASS__, 'list_videos' ],
			// Public on purpose: the response holds only what the public pages show.
			'permission_callback' => '__return_true',
			'args'                => [
				'page'     => [
					'type'              => 'integer',
					'default'           => 1,
					'minimum'           => 1,
					'sanitize_callback' => 'absint',
				],
				'per_page' => [
					'type'              => 'integer',
					'default'           => self::MAX_PER_PAGE,
					'minimum'           => 1,
					'maximum'           => self::MAX_PER_PAGE,
					'sanitize_callback' => 'absint',
				],
			],
		] );
	}

	/**
	 * The videos on this site, newest first, one page at a time.
	 */
	public static function list_videos( WP_REST_Request $request ): WP_REST_Response {
		$page     = max( 1, (int) $request['page'] );
		$per_page = min( self::MAX_PER_PAGE, max( 1, (int) $request['per_page'] ) );

		$body = [
			'plugin_version'  => DRTALKS_VIDEOS_VERSION,
			// '' when the video page is turned off: the site has no video pages then.
			'video_page'      => drtalks_archive_url(),
			// Add ?t=<seconds> to a video's url to start the player there
			// (see drtalks_embed_url_with_time()).
			'deep_link_param' => 't',
			'page'            => $page,
			'per_page'        => $per_page,
			'total'           => 0,
			'total_pages'     => 0,
			'videos'          => [],
		];

		$allowed = DrTalks_Post_Type::get_allowed_video_slugs();
		if ( $body['video_page'] === '' || empty( $allowed ) ) {
			return new WP_REST_Response( $body );
		}

		$query = new WP_Query( [
			'post_type'           => 'drtalks_video',
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => $page,
			// ID as the tie-breaker keeps pages stable when videos share a date.
			'orderby'             => [ 'date' => 'DESC', 'ID' => 'DESC' ],
			'ignore_sticky_posts' => true,
			'meta_query'          => [
				[
					'key'     => '_drtalks_video_slug',
					'value'   => $allowed,
					'compare' => 'IN',
				],
			],
		] );

		foreach ( $query->posts as $post ) {
			$slug = (string) get_post_meta( $post->ID, '_drtalks_video_slug', true );
			if ( $slug === '' ) {
				continue;
			}
			$cta = drtalks_get_video_cta( (int) $post->ID );

			$body['videos'][] = [
				// The video's slug and post id on DrTalks.com. id is 0 for a video
				// that synced before the plugin stored it and hasn't been checked since.
				'slug'        => $slug,
				'id'          => (int) get_post_meta( $post->ID, '_drtalks_video_id', true ),
				'url'         => (string) get_permalink( $post ),
				'title'       => (string) $post->post_title,
				// When the video last changed on DrTalks.com, as DrTalks.com reported it.
				'modified_at' => (string) get_post_meta( $post->ID, '_drtalks_modified_at', true ),
				// The button under the description, or null when the video has none.
				'button'      => $cta['text'] !== '' && $cta['url'] !== ''
					? [ 'text' => (string) $cta['text'], 'url' => esc_url_raw( (string) $cta['url'] ) ]
					: null,
			];
		}

		$body['total']       = (int) $query->found_posts;
		$body['total_pages'] = (int) $query->max_num_pages;

		return new WP_REST_Response( $body );
	}
}
