<?php
/**
 * Gutenberg block registration.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DrTalks_Block {

	public static function register(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		// block.json references editorScript: file:../build/index.js.
		// If the build directory doesn't exist yet (un-built plugin), WordPress will
		// throw a fatal error when it tries to resolve the asset file. We guard
		// against this and fall back to registering the block without the editor
		// script so at least the front-end render_callback still works.
		$build_index = DRTALKS_VIDEOS_DIR . 'blocks/build/index.js';
		if ( ! file_exists( $build_index ) ) {
			DrTalks_Debug::warn( 'blocks/build/index.js missing — Gutenberg block editor UI disabled. Run `npm run build` inside the plugin\'s blocks/ directory.' );

			// Register a minimal block definition so existing block instances
			// can still render on the front end.
			register_block_type( 'drtalks/video', [
				'render_callback' => [ __CLASS__, 'render' ],
				'attributes'      => [
					'videoSlug'      => [ 'type' => 'string', 'default' => '' ],
					'videoTitle'     => [ 'type' => 'string', 'default' => '' ],
					'videoThumbnail' => [ 'type' => 'string', 'default' => '' ],
				],
			] );
			return;
		}

		register_block_type(
			DRTALKS_VIDEOS_DIR . 'blocks/src/block.json',
			[
				'render_callback' => [ __CLASS__, 'render' ],
			]
		);

		// Only enqueue block editor script when the editor is active.
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'enqueue_editor_assets' ] );

		self::register_grid();
	}

	/**
	 * DrTalks Videos Grid: a few videos in a grid, for any page. Rendered on
	 * the server by drtalks_render_videos_grid(), the same function the
	 * [drtalks_videos] shortcode uses.
	 */
	private static function register_grid(): void {
		register_block_type( 'drtalks/videos-grid', [
			'api_version'     => 3,
			'title'           => __( 'DrTalks Videos Grid', 'drtalks-videos' ),
			'description'     => __( 'Show a few of your DrTalks videos in a grid, like the latest three on a homepage.', 'drtalks-videos' ),
			'category'        => 'embed',
			'icon'            => 'grid-view',
			'supports'        => [ 'html' => false ],
			'attributes'      => [
				'count'    => [ 'type' => 'number',  'default' => 3 ],
				'columns'  => [ 'type' => 'number',  'default' => 3 ],
				'expert'   => [ 'type' => 'string',  'default' => '' ],
				'order'    => [ 'type' => 'string',  'default' => '' ],
				'showLink' => [ 'type' => 'boolean', 'default' => true ],
				'heading'  => [ 'type' => 'string',  'default' => '' ],
				'about'    => [ 'type' => 'string',  'default' => '' ],
			],
			'render_callback' => [ __CLASS__, 'render_grid' ],
		] );
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'enqueue_grid_editor_assets' ] );
	}

	public static function enqueue_grid_editor_assets(): void {
		wp_enqueue_script(
			'drtalks-grid-block-editor',
			DRTALKS_VIDEOS_URL . 'blocks/build/grid.js',
			[ 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ],
			DRTALKS_VIDEOS_VERSION,
			true
		);

		// Every connected expert can be picked, even when there is only one.
		$experts = [];
		$meta    = json_decode( get_option( 'drtalks_experts_meta', '{}' ), true );
		$slugs   = json_decode( get_option( 'drtalks_expert_slugs', '[]' ), true );
		foreach ( is_array( $slugs ) ? $slugs : [] as $slug ) {
			$slug = sanitize_title( (string) $slug );
			if ( $slug !== '' ) {
				$experts[] = [
					'slug' => $slug,
					'name' => is_array( $meta ) && ! empty( $meta[ $slug ]['name'] ) ? (string) $meta[ $slug ]['name'] : $slug,
				];
			}
		}
		wp_localize_script( 'drtalks-grid-block-editor', 'drtalksGrid', [
			'experts'     => $experts,
			'hasArchive'  => (bool) get_option( 'drtalks_archive_enabled', true ),
			'about'       => self::grid_about_options(),
		] );
	}

	/**
	 * Health areas, conditions and symptoms the site's videos have, as options
	 * for the block's searchable picker: { value: "condition.ibs", label: "Condition: IBS" }.
	 *
	 * @return array[]
	 */
	private static function grid_about_options(): array {
		$prefix = [
			'area'      => __( 'Health area', 'drtalks-videos' ),
			'condition' => __( 'Condition', 'drtalks-videos' ),
			'symptom'   => __( 'Symptom', 'drtalks-videos' ),
		];
		$out = [];
		foreach ( DrTalks_Post_Type::archive_about_options() as $group ) {
			foreach ( $group['terms'] as $term ) {
				$out[] = [
					/* translators: 1: "Health area", "Condition" or "Symptom", 2: its name. */
					'label' => sprintf( __( '%1$s: %2$s', 'drtalks-videos' ), $prefix[ $group['group'] ] ?? $group['label'], $term['name'] ),
					'value' => $term['value'],
				];
			}
		}
		return $out;
	}

	public static function render_grid( array $attributes ): string {
		$html = drtalks_render_videos_grid( [
			'count'   => (int) ( $attributes['count'] ?? 3 ),
			'columns' => (int) ( $attributes['columns'] ?? 3 ),
			'expert'  => sanitize_title( (string) ( $attributes['expert'] ?? '' ) ),
			'order'   => sanitize_key( (string) ( $attributes['order'] ?? '' ) ),
			'link'    => (bool) ( $attributes['showLink'] ?? true ),
			'heading' => sanitize_text_field( (string) ( $attributes['heading'] ?? '' ) ),
			'about'   => sanitize_text_field( (string) ( $attributes['about'] ?? '' ) ),
		] );

		// In the editor an empty block would be invisible, so say why it is empty.
		if ( $html === '' && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<p>' . esc_html__( 'No videos to show yet. Connect your DrTalks profile in DrTalks Videos, or change this block\'s settings.', 'drtalks-videos' ) . '</p>';
		}
		return $html;
	}

	public static function enqueue_editor_assets(): void {
		$build_dir = DRTALKS_VIDEOS_DIR . 'blocks/build/';
		$build_url = DRTALKS_VIDEOS_URL . 'blocks/build/';

		if ( file_exists( $build_dir . 'index.js' ) ) {
			wp_enqueue_script(
				'drtalks-block-editor',
				$build_url . 'index.js',
				[ 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor' ],
				DRTALKS_VIDEOS_VERSION,
				true
			);
			wp_localize_script( 'drtalks-block-editor', 'drtalksAdmin', [
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'drtalks_admin_nonce' ),
			] );
		}
	}

	public static function render( array $attributes ): string {
		$slug = sanitize_title( $attributes['videoSlug'] ?? '' );
		if ( ! $slug ) {
			return '<p>' . esc_html__( 'Select a DrTalks video.', 'drtalks-videos' ) . '</p>';
		}

		$options = [
			'show_video'       => (bool) ( $attributes['showVideo']       ?? true ),
			'show_title'       => (bool) ( $attributes['showTitle']       ?? true ),
			'show_description' => (bool) ( $attributes['showDescription'] ?? true ),
			'show_transcript'  => (bool) ( $attributes['showTranscript']  ?? true ),
			'show_author'      => (bool) ( $attributes['showAuthor']      ?? true ),
			'show_guests'      => (bool) ( $attributes['showGuests']      ?? true ),
		];

		return drtalks_render_block_video( $slug, $options );
	}
}
