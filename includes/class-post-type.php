<?php
/**
 * Custom post type registration.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Post_Type {

	public static function init_templates(): void {
		$is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();

		if ( $is_block_theme && function_exists( 'register_block_template' ) ) {
			// Block theme (WP 6.7+): register native block templates for single + archive.
			// The block template system handles header/footer via template-part blocks,
			// giving the content proper theme wrapper (group block, padding, etc.).

			// Single video template.
			$style = get_option( 'drtalks_video_template_style', 'video' );
			$html  = ( $style === 'video' )
				? DRTALKS_VIDEOS_DIR . 'templates/single-drtalks_video-video.html'
				: DRTALKS_VIDEOS_DIR . 'templates/single-drtalks_video.html';
			register_block_template(
				'drtalks-videos//single-drtalks_video',
				[
					'title'      => __( 'Single DrTalks Video', 'drtalks-videos' ),
					'post_types' => [ 'drtalks_video' ],
					'content'    => file_exists( $html ) ? file_get_contents( $html ) : '',
				]
			);

			// Archive template: register the drtalks-videos/archive block (render callback
			// outputs the full search + grid + pagination HTML) then register the block
			// template that places it inside the theme's normal main-group wrapper.
			register_block_type( 'drtalks-videos/archive', [
				'render_callback' => [ __CLASS__, 'render_archive_block' ],
			] );

			$archive_html = DRTALKS_VIDEOS_DIR . 'templates/archive-drtalks_video.html';
			register_block_template(
				'drtalks-videos//archive-drtalks_video',
				[
					'title'   => __( 'DrTalks Videos Archive', 'drtalks-videos' ),
					'content' => file_exists( $archive_html ) ? file_get_contents( $archive_html ) : '',
				]
			);
		} else {
			// Classic theme or pre-6.7 block theme: PHP templates for both.
			add_filter( 'template_include', [ __CLASS__, 'template_include_single' ] );
			add_filter( 'template_include', [ __CLASS__, 'template_include_archive' ], 99 );
		}
	}

	/**
	 * Render callback for the drtalks-videos/archive block (block themes only).
	 * Outputs the full video page: heading, search, filters, grid, page links.
	 * The global $wp_query is already filtered by filter_archive_query() at this point.
	 *
	 * @param array    $attrs   Block attributes.
	 * @param string   $content Inner block content.
	 * @param WP_Block $block   Block instance.
	 * @return string Rendered HTML.
	 */
	public static function render_archive_block( array $attrs, string $content, WP_Block $block ): string {
		global $wp_query;
		return $wp_query instanceof WP_Query ? drtalks_render_archive( $wp_query ) : '';
	}

	public static function template_include_single( string $template ): string {
		if ( is_singular( 'drtalks_video' ) ) {
			// Theme override: yourtheme/drtalks-videos/single-drtalks_video.php,
			// falling back to the plugin's bundled template.
			$located = drtalks_locate_template( 'single-drtalks_video.php' );
			if ( file_exists( $located ) ) {
				return $located;
			}
		}
		return $template;
	}

	public static function template_include_archive( string $template ): string {
		if ( is_post_type_archive( 'drtalks_video' ) ) {
			// Theme override: yourtheme/drtalks-videos/archive-drtalks_video.php,
			// falling back to the plugin's bundled template.
			$located = drtalks_locate_template( 'archive-drtalks_video.php' );
			if ( file_exists( $located ) ) {
				return $located;
			}
		}
		return $template;
	}

	/**
	 * Return the deduplicated list of video slugs that should be publicly visible:
	 * all tracked slugs (individually selected + expert-owned) minus hidden ones.
	 *
	 * @return string[]
	 */
	public static function get_allowed_video_slugs(): array {
		// 1. Manually selected individual videos.
		$selected = json_decode( get_option( 'drtalks_selected_videos', '[]' ), true );
		$allowed  = is_array( $selected ) ? $selected : [];

		// 2. Videos belonging to active experts.
		$meta_all = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( is_array( $meta_all ) ) {
			foreach ( $meta_all as $expert_data ) {
				$slugs = $expert_data['video_slugs'] ?? [];
				if ( is_array( $slugs ) ) {
					$allowed = array_merge( $allowed, $slugs );
				}
			}
		}

		// 3. Exclude hidden videos. (The option stores one array per video, so
		// the slugs have to be pulled out before comparing.)
		$hidden = array_keys( DrTalks_Check::hidden_slugs() );
		if ( ! empty( $hidden ) ) {
			$allowed = array_values( array_diff( $allowed, $hidden ) );
		}

		return array_values( array_unique( array_filter( $allowed ) ) );
	}

	// --- Search and filters on the video page ---------------------------------

	// Query-string names. Prefixed so they can't collide with WordPress's own
	// public query vars (s, order, orderby) or another plugin's.
	const Q_SEARCH = 'vq';
	const Q_EXPERT = 'vexpert';
	const Q_SORT   = 'vsort';
	const Q_ABOUT  = 'vabout';

	/**
	 * What a video is about, as DrTalks.com organizes it. Each group is a
	 * private taxonomy here (no pages, no admin screens), filled during sync
	 * from the API field named in `api`. The video page offers them all in one
	 * "Filter by" dropdown, value "<group>.<term slug>".
	 */
	const TERM_GROUPS = [
		'area'      => [ 'taxonomy' => 'drtalks_health_area', 'api' => 'health_areas' ],
		'condition' => [ 'taxonomy' => 'drtalks_condition',   'api' => 'conditions' ],
		'symptom'   => [ 'taxonomy' => 'drtalks_symptom',     'api' => 'symptoms' ],
	];

	/** Heading for a group in the filter dropdown. */
	public static function term_group_label( string $group ): string {
		switch ( $group ) {
			case 'area':
				return __( 'Health Areas', 'drtalks-videos' );
			case 'condition':
				return __( 'Conditions', 'drtalks-videos' );
			case 'symptom':
				return __( 'Symptoms', 'drtalks-videos' );
		}
		return '';
	}

	/**
	 * Register the private taxonomies behind the filter. Called with the post type.
	 */
	public static function register_taxonomies(): void {
		foreach ( self::TERM_GROUPS as $group => $info ) {
			register_taxonomy( $info['taxonomy'], 'drtalks_video', [
				'label'             => self::term_group_label( $group ),
				'public'            => false,
				'show_ui'           => false,
				'show_in_rest'      => false,
				'show_admin_column' => false,
				'rewrite'           => false,
				'hierarchical'      => false,
			] );
		}
	}

	/**
	 * Replace a video's health areas, conditions and symptoms with what
	 * DrTalks.com sent. Terms are matched by slug and created when new; a
	 * renamed term picks up its new name.
	 *
	 * @param array $terms group => [ { slug, name }, ... ]. A group that is
	 *                     missing is left as it is.
	 */
	public static function set_video_terms( int $post_id, array $terms ): void {
		foreach ( self::TERM_GROUPS as $group => $info ) {
			if ( ! isset( $terms[ $group ] ) || ! is_array( $terms[ $group ] ) || ! taxonomy_exists( $info['taxonomy'] ) ) {
				continue;
			}
			$ids = [];
			foreach ( $terms[ $group ] as $term ) {
				$slug = sanitize_title( (string) ( $term['slug'] ?? '' ) );
				$name = sanitize_text_field( (string) ( $term['name'] ?? '' ) );
				if ( $slug === '' || $name === '' ) {
					continue;
				}
				$existing = get_term_by( 'slug', $slug, $info['taxonomy'] );
				if ( $existing instanceof WP_Term ) {
					if ( $existing->name !== $name ) {
						wp_update_term( $existing->term_id, $info['taxonomy'], [ 'name' => $name ] );
					}
					$ids[] = (int) $existing->term_id;
					continue;
				}
				$created = wp_insert_term( $name, $info['taxonomy'], [ 'slug' => $slug ] );
				if ( ! is_wp_error( $created ) ) {
					$ids[] = (int) $created['term_id'];
				}
			}
			wp_set_object_terms( $post_id, $ids, $info['taxonomy'], false );
		}
	}

	/**
	 * Everything a visitor can filter by, for the one "Filter by" dropdown:
	 * each group that has terms in use, with those terms by name.
	 *
	 * @return array[] Each: { group, label, terms: [ { value, name }, ... ] }.
	 */
	public static function archive_about_options(): array {
		$out = [];
		foreach ( self::TERM_GROUPS as $group => $info ) {
			if ( ! taxonomy_exists( $info['taxonomy'] ) ) {
				continue;
			}
			$terms = get_terms( [
				'taxonomy'   => $info['taxonomy'],
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			] );
			if ( ! is_array( $terms ) || ! $terms ) {
				continue;
			}
			$list = [];
			foreach ( $terms as $term ) {
				$list[] = [
					'value' => $group . '.' . $term->slug,
					'name'  => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
				];
			}
			$out[] = [ 'group' => $group, 'label' => self::term_group_label( $group ), 'terms' => $list ];
		}
		return $out;
	}

	/**
	 * Resolve a filter value ("condition.thyroid") to its term.
	 *
	 * @return array|null { group, taxonomy, slug, name }, or null when there is no such term.
	 */
	public static function resolve_about( string $value ): ?array {
		$parts = explode( '.', $value, 2 );
		if ( count( $parts ) !== 2 || ! isset( self::TERM_GROUPS[ $parts[0] ] ) ) {
			return null;
		}
		$taxonomy = self::TERM_GROUPS[ $parts[0] ]['taxonomy'];
		$slug     = sanitize_title( $parts[1] );
		$term     = $slug !== '' && taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $slug, $taxonomy ) : false;
		if ( ! $term instanceof WP_Term ) {
			return null;
		}
		return [
			'group'    => $parts[0],
			'taxonomy' => $taxonomy,
			'slug'     => (string) $term->slug,
			'name'     => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
		];
	}

	/** The order set in Appearance: 'newest' or 'oldest'. */
	public static function default_sort(): string {
		return get_option( 'drtalks_video_order', 'newest' ) === 'oldest' ? 'oldest' : 'newest';
	}

	/**
	 * Connected experts a visitor can filter by, slug => name. Empty unless two
	 * or more are connected, because one expert leaves nothing to choose.
	 *
	 * @return array<string,string>
	 */
	public static function archive_expert_options(): array {
		$slugs = json_decode( get_option( 'drtalks_expert_slugs', '[]' ), true );
		$meta  = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( ! is_array( $slugs ) || ! is_array( $meta ) || count( $slugs ) < 2 ) {
			return [];
		}
		$out = [];
		foreach ( $slugs as $slug ) {
			$slug = sanitize_title( (string) $slug );
			if ( $slug === '' || empty( $meta[ $slug ]['video_slugs'] ) || ! empty( $meta[ $slug ]['gone'] ) ) {
				continue;
			}
			$out[ $slug ] = ! empty( $meta[ $slug ]['name'] ) ? (string) $meta[ $slug ]['name'] : $slug;
		}
		return count( $out ) > 1 ? $out : [];
	}

	/**
	 * The visitor's search and filters, cleaned up.
	 *
	 * @param array|null $source Values keyed by the Q_* names. Defaults to the
	 *                           page's query string.
	 * @return array { q: string, expert: string, sort: string, about: string } Each '' when not set.
	 */
	public static function archive_filters( ?array $source = null ): array {
		if ( $source === null ) {
			$source = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters on a public page.
		}
		$get = static function ( string $key ) use ( $source ): string {
			return isset( $source[ $key ] ) && is_scalar( $source[ $key ] ) ? (string) $source[ $key ] : '';
		};

		$q = trim( sanitize_text_field( $get( self::Q_SEARCH ) ) );
		if ( function_exists( 'mb_substr' ) ) {
			$q = mb_substr( $q, 0, 100 );
		}

		// Only a connected expert can be filtered on.
		$expert = sanitize_title( $get( self::Q_EXPERT ) );
		$meta   = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		if ( $expert !== '' && ( ! is_array( $meta ) || ! isset( $meta[ $expert ] ) ) ) {
			$expert = '';
		}

		$sort = sanitize_key( $get( self::Q_SORT ) );
		if ( ! in_array( $sort, [ 'newest', 'oldest' ], true ) || $sort === self::default_sort() ) {
			$sort = '';
		}

		// A health area, condition or symptom: "<group>.<slug>", and it has to exist.
		$about    = strtolower( trim( $get( self::Q_ABOUT ) ) );
		$resolved = $about !== '' ? self::resolve_about( $about ) : null;
		$about    = $resolved ? $resolved['group'] . '.' . $resolved['slug'] : '';

		return [ 'q' => $q, 'expert' => $expert, 'sort' => $sort, 'about' => $about ];
	}

	/** True when the visitor is searching or filtering (a different order alone doesn't count). */
	public static function filters_active( array $filters ): bool {
		return ( $filters['q'] ?? '' ) !== '' || ( $filters['expert'] ?? '' ) !== '' || ( $filters['about'] ?? '' ) !== '';
	}

	/**
	 * Filters as query-string arguments, leaving out the ones that aren't set.
	 *
	 * @return array<string,string>
	 */
	public static function filters_to_query_args( array $filters ): array {
		return array_filter( [
			self::Q_SEARCH => (string) ( $filters['q'] ?? '' ),
			self::Q_EXPERT => (string) ( $filters['expert'] ?? '' ),
			self::Q_ABOUT  => (string) ( $filters['about'] ?? '' ),
			self::Q_SORT   => (string) ( $filters['sort'] ?? '' ),
		], 'strlen' );
	}

	/**
	 * WP_Query arguments for the video page: only videos that are actively
	 * tracked (selected individually or belonging to a connected expert) and not
	 * hidden, narrowed by the visitor's search and filters.
	 *
	 * Posts are dated with the video's DrTalks.com publish date, so ordering by
	 * date is "newest on DrTalks first" unless the owner or visitor chose oldest.
	 *
	 * @return array|null Null when no video is tracked, so nothing should show.
	 */
	public static function archive_query_args( array $filters ): ?array {
		$allowed = self::get_allowed_video_slugs();

		if ( ( $filters['expert'] ?? '' ) !== '' ) {
			$meta    = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
			$theirs  = is_array( $meta ) && is_array( $meta[ $filters['expert'] ]['video_slugs'] ?? null ) ? $meta[ $filters['expert'] ]['video_slugs'] : [];
			$allowed = array_values( array_intersect( $allowed, $theirs ) );
		}
		if ( empty( $allowed ) ) {
			return null;
		}

		$sort = ( $filters['sort'] ?? '' ) !== '' ? $filters['sort'] : self::default_sort();
		$args = [
			'post_type'      => 'drtalks_video',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, (int) get_option( 'drtalks_videos_per_page', 12 ) ),
			'orderby'        => 'date',
			'order'          => $sort === 'oldest' ? 'ASC' : 'DESC',
			'meta_query'     => [
				[
					'key'     => '_drtalks_video_slug',
					'value'   => $allowed,
					'compare' => 'IN',
				],
			],
		];
		if ( ( $filters['q'] ?? '' ) !== '' ) {
			$args['s']                   = $filters['q'];
			$args['drtalks_deep_search'] = true;
		}
		$about = ( $filters['about'] ?? '' ) !== '' ? self::resolve_about( (string) $filters['about'] ) : null;
		if ( $about ) {
			$args['tax_query'] = [
				[
					'taxonomy' => $about['taxonomy'],
					'field'    => 'slug',
					'terms'    => [ $about['slug'] ],
				],
			];
		}
		return $args;
	}

	/**
	 * Apply the video page's rules to the main archive query.
	 *
	 * This also prevents orphaned posts — left behind from old syncs or
	 * incomplete expert removals — from appearing on the public video page.
	 */
	public static function filter_archive_query( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( ! $query->is_post_type_archive( 'drtalks_video' ) ) {
			return;
		}

		$args = self::archive_query_args( self::archive_filters() );
		if ( $args === null ) {
			// Nothing is tracked yet, or nothing matches the expert filter — show nothing.
			$query->set( 'post__in', [ 0 ] );
			return;
		}

		foreach ( [ 'posts_per_page', 'orderby', 'order', 's', 'drtalks_deep_search', 'tax_query' ] as $key ) {
			if ( isset( $args[ $key ] ) ) {
				$query->set( $key, $args[ $key ] );
			}
		}
		$meta_query = $query->get( 'meta_query' ) ?: [];
		$query->set( 'meta_query', array_merge( $meta_query, $args['meta_query'] ) );
	}

	/**
	 * Make a search on the video page look at a video's description, transcript
	 * and people as well as its title. WordPress on its own only searches the
	 * title here, because everything else about a video is stored as post meta.
	 *
	 * Runs only for queries built by archive_query_args().
	 *
	 * @param string   $search The search part of the SQL WHERE clause.
	 * @param WP_Query $query  The query being built.
	 */
	public static function deep_search( $search, $query ) {
		if ( ! $query instanceof WP_Query || ! $query->get( 'drtalks_deep_search' ) ) {
			return $search;
		}
		$terms = $query->get( 'search_terms' );
		if ( ! is_array( $terms ) || ! $terms ) {
			return $search;
		}

		global $wpdb;
		$clauses = [];
		foreach ( array_slice( $terms, 0, 8 ) as $term ) {
			$like      = '%' . $wpdb->esc_like( (string) $term ) . '%';
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- only core table names are interpolated.
			$clauses[] = $wpdb->prepare(
				"( {$wpdb->posts}.post_title LIKE %s OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} drtalks_pm WHERE drtalks_pm.post_id = {$wpdb->posts}.ID AND drtalks_pm.meta_key IN ( '_drtalks_description', '_drtalks_transcript', '_drtalks_expert_name', '_drtalks_guests' ) AND drtalks_pm.meta_value LIKE %s ) )",
				$like,
				$like
			);
		}
		return ' AND ' . implode( ' AND ', $clauses ) . ' ';
	}

	/**
	 * A hidden video's page is gone, but links to it may still be out there.
	 * Send them to the video archive instead of a dead end. Temporary redirect:
	 * the page comes back at the same address when the video is brought back.
	 */
	public static function redirect_hidden(): void {
		if ( ! is_404() || ! get_option( 'drtalks_archive_enabled', true ) ) {
			return;
		}
		$name = (string) ( get_query_var( 'drtalks_video' ) ?: '' );
		if ( $name === '' ) {
			return;
		}
		$posts = get_posts( [
			'post_type'      => 'drtalks_video',
			'post_status'    => 'draft',
			'name'           => sanitize_title( $name ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => [
				[ 'key' => DrTalks_Check::OFF_META, 'value' => DrTalks_Check::OFF_HIDDEN ],
			],
		] );
		if ( empty( $posts ) ) {
			return;
		}
		$archive = get_post_type_archive_link( 'drtalks_video' );
		if ( $archive ) {
			wp_safe_redirect( $archive, 302 );
			exit;
		}
	}

	public static function register(): void {
		$archive_enabled = (bool) get_option( 'drtalks_archive_enabled', true );
		$archive_slug    = get_option( 'drtalks_archive_slug', 'podcast' );

		register_post_type( 'drtalks_video', [
			'label'        => 'DrTalks Videos',
			'labels'       => [
				'name'               => 'DrTalks Videos',
				'singular_name'      => 'DrTalks Video',
				'add_new_item'       => 'Add New DrTalks Video',
				'edit_item'          => 'Edit DrTalks Video',
				'search_items'       => 'Search DrTalks Videos',
				'not_found'          => 'No DrTalks Videos found',
				'not_found_in_trash' => 'No DrTalks Videos found in Trash',
			],
			'public'       => $archive_enabled,
			'has_archive'  => $archive_enabled ? sanitize_title( $archive_slug ) : false,
			'rewrite'      => $archive_enabled ? [ 'slug' => sanitize_title( $archive_slug ) ] : false,
			'supports'     => [ 'title' ],
			'show_in_rest' => false,
			'show_in_menu' => false,
		] );

		self::register_taxonomies();
	}
}
