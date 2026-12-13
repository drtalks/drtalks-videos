<?php
/**
 * Shared render function used by both block and shortcode.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue the player postMessage bridge (chapter list + click-to-seek).
 * Call from every render path that outputs the embed iframe.
 */
function drtalks_enqueue_player_bridge(): void {
	wp_enqueue_script(
		'drtalks-player-bridge',
		DRTALKS_VIDEOS_URL . 'assets/player-bridge.js',
		[],
		DRTALKS_VIDEOS_VERSION,
		true
	);
}

/**
 * Forward the page's ?t= deep-link (seconds) onto the embed URL so the player
 * starts at that timestamp. This is what makes the Clip schema "Key Moments"
 * URLs (see class-seo.php) actually land at the right moment — the DrTalks
 * embed player reads ?t= from its own URL and seeks on load.
 */
function drtalks_embed_url_with_time( string $embed_url ): string {
	if ( ! $embed_url || ! isset( $_GET['t'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only deep link.
		return $embed_url;
	}
	$t = absint( wp_unslash( $_GET['t'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only deep link, cast to int.
	return $t > 0 ? add_query_arg( 't', $t, $embed_url ) : $embed_url;
}

/**
 * Format a chapter/cue start time for display: m:ss, or h:mm:ss past an hour.
 */
function drtalks_format_timestamp( float $seconds ): string {
	$seconds = max( 0, (int) floor( $seconds ) );
	$h       = (int) floor( $seconds / 3600 );
	$m       = (int) floor( ( $seconds % 3600 ) / 60 );
	$s       = $seconds % 60;

	return $h > 0
		? sprintf( '%d:%02d:%02d', $h, $m, $s )
		: sprintf( '%d:%02d', $m, $s );
}

/**
 * Print clickable, timestamped rows (shared by chapters and transcript cues).
 * assets/player-bridge.js binds clicks (seek the embed player via postMessage)
 * and highlights the active row from the player's playback position.
 *
 * @param array[] $items      Each: [ 'start' => float, 'end' => float, plus the text key ].
 * @param string  $text_key   'title' (chapters) or 'text' (cues).
 * @param string  $row_class  drtalks-chapter-row | drtalks-cue-row
 * @param string  $time_class drtalks-chapter-time | drtalks-cue-time
 * @param string  $text_class drtalks-chapter-title | drtalks-cue-text
 */
function drtalks_render_seek_rows( array $items, string $text_key, string $row_class, string $time_class, string $text_class ): void {
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) || ! isset( $item['start'], $item[ $text_key ] ) ) {
			continue;
		}
		drtalks_render_seek_row( (float) $item['start'], (float) ( $item['end'] ?? 0 ), (string) $item[ $text_key ], $row_class, $time_class, $text_class );
	}
}

/**
 * Print one clickable, timestamped row.
 */
function drtalks_render_seek_row( float $start, float $end, string $text, string $row_class, string $time_class, string $text_class ): void {
	?>
	<button
		type="button"
		class="<?php echo esc_attr( $row_class ); ?>"
		data-start="<?php echo esc_attr( (string) $start ); ?>"
		data-end="<?php echo esc_attr( (string) $end ); ?>"
	>
		<span class="<?php echo esc_attr( $time_class ); ?>"><?php echo esc_html( drtalks_format_timestamp( $start ) ); ?></span>
		<span class="<?php echo esc_attr( $text_class ); ?>"><?php echo esc_html( $text ); ?></span>
	</button>
	<?php
}

/**
 * Print the synced transcript: cue rows with a non-interactive chapter heading
 * inserted where each chapter begins. The headings give the transcript visible
 * on-page structure (real <h3>s, good for long-tail search) without turning
 * the interactive seek rows themselves into headings.
 */
function drtalks_render_transcript_cues( array $cues, array $chapters ): void {
	// Chapters come start-ascending from the API, but don't rely on it.
	usort( $chapters, static function ( $a, $b ) {
		return ( (float) ( $a['start'] ?? 0 ) ) <=> ( (float) ( $b['start'] ?? 0 ) );
	} );

	$chapter_index = 0;
	$chapter_count = count( $chapters );

	foreach ( $cues as $cue ) {
		if ( ! is_array( $cue ) || ! isset( $cue['start'], $cue['text'] ) ) {
			continue;
		}
		while ( $chapter_index < $chapter_count
			&& (float) ( $chapters[ $chapter_index ]['start'] ?? 0 ) <= (float) $cue['start'] ) {
			$title = (string) ( $chapters[ $chapter_index ]['title'] ?? '' );
			if ( $title !== '' ) {
				printf( '<h3 class="drtalks-transcript-chapter">%s</h3>', esc_html( $title ) );
			}
			$chapter_index++;
		}
		drtalks_render_seek_row( (float) $cue['start'], (float) ( $cue['end'] ?? 0 ), (string) $cue['text'], 'drtalks-cue-row', 'drtalks-cue-time', 'drtalks-cue-text' );
	}
}

/**
 * Chapters/Transcript panel — tabbed when the video has both, single heading
 * when it has one, nothing when it has neither.
 *
 * The transcript is the synced variant (timestamped, click-to-seek cue rows
 * parsed from the video's captions, with search) when cues are stored, and the
 * static transcript HTML otherwise. Tab switching, search, seeking, and the
 * playback-following highlight all live in assets/player-bridge.js.
 */
function drtalks_render_media_panel( array $chapters, array $cues, string $transcript, array $allowed_html ): void {
	$has_chapters   = ! empty( $chapters );
	$has_transcript = ! empty( $cues ) || $transcript !== '';
	if ( ! $has_chapters && ! $has_transcript ) {
		return;
	}
	// A page can hold several panels (blocks, shortcodes), so ids are numbered.
	static $instance = 0;
	$instance++;
	$id   = 'drtalks-panel-' . $instance;
	$tabs = $has_chapters && $has_transcript;
	?>
	<div class="drtalks-media-panel">
		<?php if ( $tabs ) : ?>
		<div class="drtalks-panel-header" role="tablist" aria-label="<?php esc_attr_e( 'Transcript and chapters', 'drtalks-videos' ); ?>">
			<button type="button" class="drtalks-panel-tab is-active" role="tab" aria-selected="true" id="<?php echo esc_attr( $id . '-tab-transcript' ); ?>" aria-controls="<?php echo esc_attr( $id . '-transcript' ); ?>" data-drtalks-tab="transcript"><?php esc_html_e( 'Transcript', 'drtalks-videos' ); ?></button>
			<button type="button" class="drtalks-panel-tab" role="tab" aria-selected="false" id="<?php echo esc_attr( $id . '-tab-chapters' ); ?>" aria-controls="<?php echo esc_attr( $id . '-chapters' ); ?>" data-drtalks-tab="chapters"><?php esc_html_e( 'Chapters', 'drtalks-videos' ); ?></button>
		</div>
		<?php else : ?>
		<div class="drtalks-panel-header">
			<h2 class="drtalks-panel-heading"><?php $has_chapters ? esc_html_e( 'Chapters', 'drtalks-videos' ) : esc_html_e( 'Transcript', 'drtalks-videos' ); ?></h2>
		</div>
		<?php endif; ?>

		<?php if ( $has_chapters ) : ?>
		<div class="drtalks-panel-section" id="<?php echo esc_attr( $id . '-chapters' ); ?>" data-drtalks-section="chapters" <?php echo $tabs ? 'role="tabpanel" aria-labelledby="' . esc_attr( $id . '-tab-chapters' ) . '"' : ''; ?> <?php echo $has_transcript ? 'hidden' : ''; ?>>
			<div class="drtalks-chapters-list">
				<?php drtalks_render_seek_rows( $chapters, 'title', 'drtalks-chapter-row', 'drtalks-chapter-time', 'drtalks-chapter-title' ); ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( $has_transcript ) : ?>
		<div class="drtalks-panel-section" id="<?php echo esc_attr( $id . '-transcript' ); ?>" data-drtalks-section="transcript" <?php echo $tabs ? 'role="tabpanel" aria-labelledby="' . esc_attr( $id . '-tab-transcript' ) . '"' : ''; ?>>
			<?php if ( ! empty( $cues ) ) : ?>
				<div class="drtalks-transcript-search">
					<input type="search" class="drtalks-search-input" placeholder="<?php esc_attr_e( 'Search transcript', 'drtalks-videos' ); ?>" aria-label="<?php esc_attr_e( 'Search transcript', 'drtalks-videos' ); ?>">
					<span class="drtalks-search-count" aria-live="polite" hidden></span>
					<button type="button" class="drtalks-search-prev" aria-label="<?php esc_attr_e( 'Previous match', 'drtalks-videos' ); ?>" hidden>&#9650;</button>
					<button type="button" class="drtalks-search-next" aria-label="<?php esc_attr_e( 'Next match', 'drtalks-videos' ); ?>" hidden>&#9660;</button>
				</div>
				<div class="drtalks-transcript-content drtalks-transcript-synced">
					<?php drtalks_render_transcript_cues( $cues, $chapters ); ?>
				</div>
				<p class="drtalks-transcript-note"><?php esc_html_e( 'Transcripts are generated automatically and may contain errors.', 'drtalks-videos' ); ?></p>
			<?php else : ?>
				<div class="drtalks-transcript-content">
					<?php echo wp_kses( $transcript, $allowed_html ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render the DrTalks video embed HTML for a given slug.
 *
 * Embed URL source priority:
 *  1. CPT post meta (_drtalks_embed_url) — authoritative, set during sync.
 *  2. Fallback constructed URL (https://drtalks.com/embed/videos/{slug}).
 *
 * Transcript source priority:
 *  1. CPT post meta (_drtalks_transcript) — no API call.
 *  2. Transient drtalks_transcript_{slug} — no API call.
 *  3. Miss → render without transcript + schedule background fetch.
 */
function drtalks_render_video_embed( string $slug ): string {
	$slug = sanitize_title( $slug );

	// Prefer the stored embed URL from the CPT post if it exists.
	$embed_url = '';
	$cpt_posts = get_posts( [
		'post_type'      => 'drtalks_video',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_query'     => [
			[ 'key' => '_drtalks_video_slug', 'value' => $slug ],
		],
	] );
	$chapters = [];
	$cues     = [];
	if ( $cpt_posts ) {
		$embed_url = get_post_meta( $cpt_posts[0]->ID, '_drtalks_embed_url', true );
		$m         = drtalks_get_video_meta( $cpt_posts[0]->ID );
		$chapters  = $m['chapters'];
		$cues      = $m['cues'];
	}
	if ( ! $embed_url ) {
		// Fallback: construct embed URL from slug.
		$embed_url = 'https://drtalks.com/embed/videos/' . rawurlencode( $slug );
		DrTalks_Debug::warn( "drtalks_render_video_embed: no stored embed_url for slug '$slug', using fallback." );
	}

	$transcript = drtalks_get_transcript( $slug );

	ob_start();
	?>
	<div class="drtalks-video-embed" data-slug="<?php echo esc_attr( $slug ); ?>">
		<?php drtalks_render_player( $embed_url, $cpt_posts ? get_the_title( $cpt_posts[0]->ID ) : $slug ); ?>
		<?php
		drtalks_render_media_panel( $chapters, $cues, $transcript, [
			'p'      => [],
			'strong' => [],
			'em'     => [],
			'ul'     => [],
			'ol'     => [],
			'li'     => [],
			'br'     => [],
			'a'      => [ 'href' => [], 'title' => [] ],
			'h3'     => [ 'class' => [] ],
		] );
		?>
	</div>
	<?php
	wp_enqueue_style(
		'drtalks-frontend',
		DRTALKS_VIDEOS_URL . 'assets/frontend.css',
		[],
		DRTALKS_VIDEOS_VERSION
	);
	drtalks_enqueue_player_bridge();

	return ob_get_clean();
}

/**
 * Retrieve transcript for a slug, scheduling a background fetch if needed.
 */
function drtalks_get_transcript( string $slug ): string {
	// 1. CPT post meta.
	$posts = get_posts( [
		'post_type'      => 'drtalks_video',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_query'     => [
			[
				'key'   => '_drtalks_video_slug',
				'value' => $slug,
			],
		],
	] );
	if ( $posts ) {
		$transcript = get_post_meta( $posts[0]->ID, '_drtalks_transcript', true );
		if ( $transcript ) {
			return $transcript;
		}
	}

	// 2. Transient cache.
	$cache_key  = 'drtalks_transcript_' . sanitize_key( $slug );
	$transient  = get_transient( $cache_key );
	if ( $transient !== false ) {
		return $transient;
	}

	// 3. Background refresh — do not block page render.
	// Background fetch via Action Scheduler.
	if ( class_exists( 'DrTalks_Scheduler' ) ) {
		DrTalks_Scheduler::queue_fetch_transcript( $slug );
	}

	return '';
}

// Transcript fetch is now handled by DrTalks_Scheduler::run_fetch_transcript()
// via Action Scheduler (hook drtalks/fetch_transcript). See includes/class-scheduler.php.

/**
 * Inject the full video layout into the block theme's wp:post-content slot.
 * Also used by the classic-theme PHP template.
 */
add_filter( 'the_content', function ( string $content ): string {
	if ( ! is_singular( 'drtalks_video' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	wp_enqueue_style( 'drtalks-frontend', DRTALKS_VIDEOS_URL . 'assets/frontend.css', [], DRTALKS_VIDEOS_VERSION );
	return drtalks_render_single_video_content( get_the_ID() );
} );

/**
 * Render the complete single-video page content (title, player, description,
 * transcript, expert bio, Watch-on-DrTalks CTA) as an HTML string.
 */
function drtalks_render_single_video_content( int $post_id ): string {
	drtalks_enqueue_player_bridge();
	$style = get_option( 'drtalks_video_template_style', 'video' );
	return $style === 'video'
		? drtalks_render_single_video_content_video( $post_id )
		: drtalks_render_single_video_content_theme( $post_id );
}

/**
 * Shared meta + allowed_html loader for the two render functions.
 */
function drtalks_get_video_meta( int $post_id ): array {
	$video_slug = get_post_meta( $post_id, '_drtalks_video_slug', true );

	// Self-heal: queue the captions → cues parse for videos synced before cues
	// existed (or whose captions file changed). One-shot per captions URL.
	$captions_url = (string) get_post_meta( $post_id, '_drtalks_captions_url', true );
	if ( $captions_url && get_post_meta( $post_id, '_drtalks_cues_source', true ) !== $captions_url
		&& class_exists( 'DrTalks_Scheduler' ) ) {
		DrTalks_Scheduler::queue_fetch_cues( $post_id );
	}

	$chapters = get_post_meta( $post_id, '_drtalks_chapters', true );
	$cues     = get_post_meta( $post_id, '_drtalks_cues', true );

	return [
		'video_slug'   => $video_slug,
		'embed_url'    => get_post_meta( $post_id, '_drtalks_embed_url', true ),
		'thumbnail'    => get_post_meta( $post_id, '_drtalks_thumbnail', true ),
		'description'  => get_post_meta( $post_id, '_drtalks_description', true ),
		'transcript'   => get_post_meta( $post_id, '_drtalks_transcript', true ),
		'chapters'     => is_array( $chapters ) ? $chapters : [],
		'cues'         => is_array( $cues ) ? $cues : [],
		'published_at' => get_post_meta( $post_id, '_drtalks_published_at', true ),
		'duration'     => (int) get_post_meta( $post_id, '_drtalks_duration', true ),
		'title'        => get_the_title( $post_id ),
		'cta'          => drtalks_get_video_cta( $post_id ),
		'expert_name'  => get_post_meta( $post_id, '_drtalks_expert_name', true ),
		'expert_slug'  => get_post_meta( $post_id, '_drtalks_expert_slug', true ),
		'expert_title' => get_post_meta( $post_id, '_drtalks_expert_title', true ),
		'expert_creds' => get_post_meta( $post_id, '_drtalks_expert_credentials', true ),
		'expert_photo' => get_post_meta( $post_id, '_drtalks_expert_photo', true ),
		'expert_bio'   => get_post_meta( $post_id, '_drtalks_expert_bio', true ),
		'guests'       => ( function () use ( $post_id ) {
			$g = get_post_meta( $post_id, '_drtalks_guests', true );
			return is_array( $g ) ? $g : [];
		} )(),
		'drtalks_url'  => $video_slug ? 'https://drtalks.com/videos/' . rawurlencode( $video_slug ) : '',
		'allowed_html' => [
			'p'      => [],
			'strong' => [],
			'em'     => [],
			'ul'     => [],
			'ol'     => [],
			'li'     => [],
			'br'     => [],
			'a'      => [ 'href' => [], 'title' => [], 'rel' => [], 'target' => [] ],
			'h3'     => [ 'class' => [] ],
		],
	];
}

/**
 * "Theme" layout — standard content flow with max-width body.
 */
function drtalks_render_single_video_content_theme( int $post_id ): string {
	wp_enqueue_style( 'drtalks-frontend', DRTALKS_VIDEOS_URL . 'assets/frontend.css', [], DRTALKS_VIDEOS_VERSION );
	return drtalks_get_template_html( 'content-single-theme.php', [
		'post_id'    => $post_id,
		'm'          => drtalks_get_video_meta( $post_id ),
		'show_watch' => (bool) get_option( 'drtalks_show_watch_button', true ),
	] );
}

/**
 * "Video Page" layout — YouTube-style two-column:
 *   Left:  player, title, Watch CTA, description, expert bio
 *   Right: transcript sidebar
 */
function drtalks_render_single_video_content_video( int $post_id ): string {
	wp_enqueue_style( 'drtalks-frontend', DRTALKS_VIDEOS_URL . 'assets/frontend.css', [], DRTALKS_VIDEOS_VERSION );
	return drtalks_get_template_html( 'content-single-video.php', [
		'post_id'    => $post_id,
		'm'          => drtalks_get_video_meta( $post_id ),
		'show_watch' => (bool) get_option( 'drtalks_show_watch_button', true ),
	] );
}

/**
 * Shared expert bio partial — used by both layout functions.
 */
function drtalks_render_expert_bio( array $m, bool $anchor = false ): void {
	drtalks_get_template( 'partials/expert-bio.php', [ 'm' => $m, 'anchor' => $anchor ] );
}

/**
 * Guest bios partial — renders one card per guest. Used by both layout functions
 * and the block. Renders nothing when the video has no guests.
 */
function drtalks_render_guests( array $m, bool $anchor = false ): void {
	if ( empty( $m['guests'] ) || ! is_array( $m['guests'] ) ) {
		return;
	}
	drtalks_get_template( 'partials/guests.php', [ 'm' => $m, 'anchor' => $anchor ] );
}

/**
 * Whether single video pages show the expert and guest names under the title.
 * Appearance > "Show who's in the video under the title". On by default.
 */
function drtalks_show_byline(): bool {
	return (bool) get_option( 'drtalks_show_byline', 1 );
}

/**
 * Print the names line under the title on a single video page: the expert,
 * then "with" and each guest. Each name jumps to that person's section further
 * down the page (the ids come from partials/expert-bio.php and
 * partials/guests.php when they are rendered with $anchor = true).
 *
 * Prints nothing when the setting is off or the video has no expert name.
 */
function drtalks_render_byline( array $m ): void {
	if ( ! drtalks_show_byline() || empty( $m['expert_name'] ) ) {
		return;
	}

	$expert = sprintf(
		'<a class="drtalks-byline-link" href="#drtalks-expert">%s</a>',
		esc_html( (string) $m['expert_name'] )
	);

	$guests = [];
	$list   = isset( $m['guests'] ) && is_array( $m['guests'] ) ? array_values( $m['guests'] ) : [];
	foreach ( $list as $i => $guest ) {
		if ( empty( $guest['name'] ) ) {
			continue;
		}
		$guests[] = sprintf(
			'<a class="drtalks-byline-link" href="#drtalks-guest-%d">%s</a>',
			$i + 1,
			esc_html( (string) $guest['name'] )
		);
	}

	$names = $expert;
	if ( $guests ) {
		/* translators: 1: expert name, 2: guest name or names. Both are links. */
		$names = sprintf( __( '%1$s with %2$s', 'drtalks-videos' ), $expert, implode( ', ', $guests ) );
	}

	echo '<p class="drtalks-video-byline">';
	if ( ! empty( $m['expert_photo'] ) ) {
		printf( '<img class="drtalks-byline-photo" src="%s" alt="" width="28" height="28" loading="lazy">', esc_url( (string) $m['expert_photo'] ) );
	}
	echo '<span class="drtalks-byline-names">' . wp_kses( $names, [ 'a' => [ 'class' => [], 'href' => [] ] ] ) . '</span>';
	echo '</p>';
}

/**
 * Render a video embed for use inside a Gutenberg block, with per-section toggles.
 *
 * Options (all bool, default true):
 *   show_title, show_description, show_transcript, show_author, show_guests,
 *   show_button
 */
function drtalks_render_block_video( string $slug, array $options = [] ): string {
	$show_video       = $options['show_video']       ?? true;
	$show_title       = $options['show_title']       ?? true;
	$show_description = $options['show_description'] ?? true;
	$show_transcript  = $options['show_transcript']  ?? true;
	$show_author      = $options['show_author']      ?? true;
	$show_guests      = $options['show_guests']      ?? true;
	$show_button      = $options['show_button']      ?? true;

	// Find the CPT post.
	$posts = get_posts( [
		'post_type'      => 'drtalks_video',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_query'     => [
			[ 'key' => '_drtalks_video_slug', 'value' => $slug ],
		],
	] );

	// A video that was hidden, or taken off because it was removed on
	// DrTalks.com, still has a (draft) post. Don't fetch it on every page view;
	// the daily check brings it back if it is published again.
	if ( ! $posts && DrTalks_Check::off_reason_for_slug( $slug ) === '' ) {
		// No local post yet — sync it now so description/transcript/author are available.
		$sync = new DrTalks_Sync();
		$sync->sync_video( $slug );

		// Re-fetch after sync.
		$posts = get_posts( [
			'post_type'      => 'drtalks_video',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_query'     => [
				[ 'key' => '_drtalks_video_slug', 'value' => $slug ],
			],
		] );
	}

	if ( $posts ) {
		$post_id = $posts[0]->ID;
		$m       = drtalks_get_video_meta( $post_id );
		$title   = get_the_title( $post_id );
	} else {
		// Sync failed — render player-only fallback.
		DrTalks_Debug::error( 'render_block_video: sync failed, using embed fallback', [ 'slug' => $slug ] );
		$m             = [];
		$title         = $slug;
		$m['embed_url']    = 'https://drtalks.com/embed/videos/' . rawurlencode( $slug );
		$m['drtalks_url']  = 'https://drtalks.com/videos/' . rawurlencode( $slug );
		$m['description']  = '';
		$m['transcript']   = '';
		$m['expert_name']  = '';
		$m['allowed_html'] = [];
	}

	wp_enqueue_style( 'drtalks-frontend', DRTALKS_VIDEOS_URL . 'assets/frontend.css', [], DRTALKS_VIDEOS_VERSION );
	drtalks_enqueue_player_bridge();

	ob_start();
	?>
	<div class="drtalks-single-video drtalks-layout-theme drtalks-block-embed">

		<div class="drtalks-video-content">

			<?php if ( $show_video && ! empty( $m['embed_url'] ) ) : ?>
				<?php drtalks_render_player( (string) $m['embed_url'], (string) $title ); ?>
			<?php endif; ?>

			<?php if ( $show_video && ! empty( $m['drtalks_url'] ) && get_option( 'drtalks_show_watch_button', true ) ) : ?>
			<div class="drtalks-video-meta-row">
				<?php drtalks_render_watch_link( (string) $m['drtalks_url'] ); ?>
			</div>
			<?php endif; ?>

			<?php if ( $show_title ) : ?>
			<h2 class="drtalks-video-title"><?php echo esc_html( $title ); ?></h2>
			<?php endif; ?>

			<?php if ( $show_description && ! empty( $m['description'] ) ) : ?>
			<div class="drtalks-video-description">
				<?php echo wp_kses( $m['description'], $m['allowed_html'] ); ?>
			</div>
			<?php endif; ?>

			<?php if ( $show_button ) : ?>
				<?php drtalks_render_cta( $m ); ?>
			<?php endif; ?>

			<?php
			// Chapters render whenever present; the transcript tab respects the
			// block's show_transcript toggle.
			drtalks_render_media_panel(
				(array) ( $m['chapters'] ?? [] ),
				$show_transcript ? (array) ( $m['cues'] ?? [] ) : [],
				$show_transcript ? (string) ( $m['transcript'] ?? '' ) : '',
				(array) ( $m['allowed_html'] ?? [] )
			);
			?>

			<?php if ( $show_author && ! empty( $m['expert_name'] ) ) : ?>
				<?php drtalks_render_expert_bio( $m ); ?>
			<?php endif; ?>

			<?php if ( $show_guests && ! empty( $m['guests'] ) ) : ?>
				<?php drtalks_render_guests( $m ); ?>
			<?php endif; ?>

		</div>

	</div>
	<?php
	return ob_get_clean();
}

/**
 * Allowed-HTML list for the video block's rendered markup.
 *
 * Scoped to exactly the tags and attributes drtalks_render_block_video() and
 * its partials emit, including the player <iframe> (which wp_kses_post() would
 * strip). Used to escape the block output in blocks/src/render.php.
 *
 * @return array<string, array<string, bool>>
 */
function drtalks_block_allowed_html(): array {
	$common = [
		'class'           => true,
		'id'              => true,
		'style'           => true,
		'title'           => true,
		'hidden'          => true,
		'role'            => true,
		'aria-label'      => true,
		'aria-labelledby' => true,
		'aria-live'       => true,
		'data-*'          => true,
	];

	return [
		'div'    => $common,
		'span'   => $common + [ 'aria-hidden' => true ],
		'p'      => $common,
		'h2'     => $common,
		'h3'     => $common,
		'strong' => [],
		'em'     => [],
		'ul'     => [],
		'ol'     => [],
		'li'     => [],
		'br'     => [],
		'a'      => $common + [
			'href'   => true,
			'rel'    => true,
			'target' => true,
		],
		'img'    => $common + [
			'src'     => true,
			'alt'     => true,
			'loading' => true,
		],
		'button' => $common + [
			'type'          => true,
			'role'          => true,
			'tabindex'      => true,
			'aria-label'    => true,
			'aria-selected' => true,
			'aria-controls' => true,
		],
		'svg'    => [
			'aria-hidden'     => true,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		],
		'path'   => [ 'd' => true ],
		'input'  => $common + [
			'type'        => true,
			'placeholder' => true,
			'aria-label'  => true,
		],
		'iframe' => $common + [
			'src'             => true,
			'loading'         => true,
			'frameborder'     => true,
			'allow'           => true,
			'allowfullscreen' => true,
		],
	];
}

/**
 * Render a single archive video card as HTML.
 * Used by both the PHP loop and the AJAX search handler (server-side rendering
 * keeps the markup consistent and avoids duplicating the template in JS).
 *
 * @param int $post_id
 * @return string
 */
function drtalks_render_archive_card( int $post_id, string $title_tag = 'h2' ): string {
	$duration_secs = (int) get_post_meta( $post_id, '_drtalks_duration', true );
	$guests_raw    = get_post_meta( $post_id, '_drtalks_guests', true );
	$video_slug    = (string) get_post_meta( $post_id, '_drtalks_video_slug', true );

	// Video pages only exist while the video page is turned on. Without it, a
	// card (in the grid block or shortcode) opens the video on DrTalks.com.
	$has_page  = (bool) get_option( 'drtalks_archive_enabled', true );
	$permalink = $has_page || $video_slug === ''
		? (string) get_permalink( $post_id )
		: 'https://drtalks.com/videos/' . rawurlencode( $video_slug );

	return drtalks_get_template_html( 'content-archive-card.php', [
		'post_id'      => $post_id,
		'title'        => get_the_title( $post_id ),
		'permalink'    => $permalink,
		'thumbnail'    => (string) get_post_meta( $post_id, '_drtalks_thumbnail', true ),
		'duration'     => drtalks_format_duration( $duration_secs ),
		'expert_name'  => (string) get_post_meta( $post_id, '_drtalks_expert_name', true ),
		'expert_photo' => (string) get_post_meta( $post_id, '_drtalks_expert_photo', true ),
		'guests'       => is_array( $guests_raw ) ? $guests_raw : [],
		'title_tag'    => in_array( $title_tag, [ 'h2', 'h3', 'h4' ], true ) ? $title_tag : 'h2',
		'external'     => ! $has_page && $video_slug !== '',
	] );
}

/**
 * Format seconds for display: m:ss, or h:mm:ss from an hour up.
 */
function drtalks_format_duration( int $seconds ): string {
	if ( $seconds <= 0 ) {
		return '';
	}
	return drtalks_format_timestamp( (float) $seconds );
}

// --- Accent color ------------------------------------------------------------

/** DrTalks teal. Used until the site owner picks their own accent color. */
const DRTALKS_VIDEOS_DEFAULT_ACCENT = '#104b54';

/**
 * The accent color for buttons, links and the current page number.
 */
function drtalks_accent_color(): string {
	$color = sanitize_hex_color( (string) get_option( 'drtalks_accent_color', DRTALKS_VIDEOS_DEFAULT_ACCENT ) );
	return $color ?: DRTALKS_VIDEOS_DEFAULT_ACCENT;
}

/**
 * Black or white, whichever reads better on the accent color (WCAG contrast).
 */
function drtalks_accent_text_color( string $hex = '' ): string {
	$hex = ltrim( $hex !== '' ? $hex : drtalks_accent_color(), '#' );
	if ( strlen( $hex ) === 3 ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( strlen( $hex ) !== 6 || ! ctype_xdigit( $hex ) ) {
		return '#ffffff';
	}
	$lum = 0.0;
	foreach ( [ 0.2126, 0.7152, 0.0722 ] as $i => $weight ) {
		$c    = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
		$lum += $weight * ( $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4 );
	}
	// Contrast with white is 1.05 / (L + 0.05); with near-black it is (L + 0.05) / 0.055.
	return ( 1.05 / ( $lum + 0.05 ) ) >= ( ( $lum + 0.05 ) / 0.055 ) ? '#ffffff' : '#111111';
}

/**
 * Hand the accent color to the stylesheet as CSS variables. The stylesheet is
 * enqueued wherever a video is rendered; this attaches the variables once.
 */
function drtalks_frontend_style_vars(): void {
	if ( ! wp_style_is( 'drtalks-frontend', 'registered' ) ) {
		wp_register_style( 'drtalks-frontend', DRTALKS_VIDEOS_URL . 'assets/frontend.css', [], DRTALKS_VIDEOS_VERSION );
	}
	wp_add_inline_style(
		'drtalks-frontend',
		sprintf( ':root{--drtalks-accent:%s;--drtalks-on-accent:%s}', drtalks_accent_color(), drtalks_accent_text_color() )
	);
}
add_action( 'wp_enqueue_scripts', 'drtalks_frontend_style_vars' );

/**
 * The block editor draws the videos grid block with the front-end stylesheet.
 */
add_action( 'enqueue_block_assets', function (): void {
	if ( ! is_admin() ) {
		return;
	}
	drtalks_frontend_style_vars();
	wp_enqueue_style( 'drtalks-frontend' );
} );

// --- A video's button --------------------------------------------------------

/**
 * The button shown after a video's description.
 *
 * Each video uses the main button from Appearance unless it has its own
 * (`_drtalks_cta_mode` = own) or has it turned off (= none). The setting lives
 * on this site only, so a check against DrTalks.com never changes it.
 *
 * @return array { text: string, url: string } Both empty when there is no button.
 */
function drtalks_get_video_cta( int $post_id ): array {
	$mode = $post_id ? (string) get_post_meta( $post_id, '_drtalks_cta_mode', true ) : '';
	if ( $mode === 'none' ) {
		return [ 'text' => '', 'url' => '' ];
	}
	if ( $mode === 'own' ) {
		$text = (string) get_post_meta( $post_id, '_drtalks_cta_text', true );
		$url  = (string) get_post_meta( $post_id, '_drtalks_cta_url', true );
	} else {
		$text = (string) get_option( 'drtalks_cta_text', '' );
		$url  = (string) get_option( 'drtalks_cta_url', '' );
	}
	if ( trim( $text ) === '' || trim( $url ) === '' ) {
		return [ 'text' => '', 'url' => '' ];
	}
	return [ 'text' => $text, 'url' => $url ];
}

/**
 * Print a video's button. Prints nothing when the video has none.
 */
function drtalks_render_cta( array $m ): void {
	if ( empty( $m['cta']['text'] ) || empty( $m['cta']['url'] ) ) {
		return;
	}
	drtalks_get_template( 'partials/cta.php', [ 'm' => $m ] );
}

// --- Single video: shortened description --------------------------------------

/**
 * Attributes for the description wrapper on a single video page.
 *
 * When "Shorten long descriptions" is on in Appearance, the description shows
 * its first few lines with a "Show more" link. This is looks only: the whole
 * description is always in the page's HTML, so search engines, screen readers
 * and visitors without JavaScript get all of it. assets/description.js does
 * the shortening in the browser, and only when the text is long enough to need it.
 */
function drtalks_description_attrs(): void {
	if ( get_option( 'drtalks_description_mode', 'full' ) !== 'short' ) {
		return;
	}
	wp_enqueue_script( 'drtalks-description', DRTALKS_VIDEOS_URL . 'assets/description.js', [], DRTALKS_VIDEOS_VERSION, true );
	printf(
		' data-drtalks-clamp data-more="%s" data-less="%s"',
		esc_attr__( 'Show more', 'drtalks-videos' ),
		esc_attr__( 'Show less', 'drtalks-videos' )
	);
}

// --- Single video: details row and more videos -------------------------------

/**
 * "Published date · length" under the player. Either part may be missing.
 */
function drtalks_video_meta_line( array $m ): string {
	$parts = [];
	$ts    = ! empty( $m['published_at'] ) ? strtotime( (string) $m['published_at'] ) : false;
	if ( $ts ) {
		$parts[] = date_i18n( (string) get_option( 'date_format', 'F j, Y' ), $ts );
	}
	$duration = drtalks_format_duration( (int) ( $m['duration'] ?? 0 ) );
	if ( $duration !== '' ) {
		$parts[] = $duration;
	}
	return implode( ' · ', $parts );
}

/**
 * The address of the video page, or '' when it is turned off.
 */
function drtalks_archive_url(): string {
	if ( ! get_option( 'drtalks_archive_enabled', true ) ) {
		return '';
	}
	$url = get_post_type_archive_link( 'drtalks_video' );
	return $url ? (string) $url : '';
}

/**
 * Other videos to show under a video: the newest ones on the site, the same
 * expert's first.
 *
 * @return int[] Post IDs.
 */
function drtalks_get_more_videos( int $post_id, int $count = 3 ): array {
	$allowed = DrTalks_Post_Type::get_allowed_video_slugs();
	if ( empty( $allowed ) || $count < 1 ) {
		return [];
	}
	$base = [
		'post_type'      => 'drtalks_video',
		'post_status'    => 'publish',
		'posts_per_page' => $count,
		'post__not_in'   => [ $post_id ],
		'orderby'        => 'date',
		'order'          => 'DESC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	];
	$in_site = [ 'key' => '_drtalks_video_slug', 'value' => $allowed, 'compare' => 'IN' ];

	$ids    = [];
	$expert = (string) get_post_meta( $post_id, '_drtalks_expert_slug', true );
	if ( $expert !== '' ) {
		$ids = get_posts( $base + [
			'meta_query' => [ $in_site, [ 'key' => '_drtalks_expert_slug', 'value' => $expert ] ],
		] );
	}
	if ( count( $ids ) < $count ) {
		$rest = get_posts( array_merge( $base, [
			'posts_per_page' => $count - count( $ids ),
			'post__not_in'   => array_merge( [ $post_id ], $ids ),
			'meta_query'     => [ $in_site ],
		] ) );
		$ids  = array_merge( $ids, $rest );
	}
	return array_map( 'intval', $ids );
}

/**
 * Print the "More videos" row. Prints nothing when there are no other videos.
 */
function drtalks_render_more_videos( int $post_id, int $count = 3 ): void {
	$ids = drtalks_get_more_videos( $post_id, $count );
	if ( ! $ids ) {
		return;
	}
	drtalks_get_template( 'partials/more-videos.php', [
		'post_ids'    => $ids,
		'archive_url' => drtalks_archive_url(),
	] );
}

/**
 * Print the "All videos" link that sits above a video's title.
 */
function drtalks_render_back_link(): void {
	$url = drtalks_archive_url();
	if ( $url === '' ) {
		return;
	}
	printf(
		'<p class="drtalks-back"><a class="drtalks-back-link" href="%s"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>%s</a></p>',
		esc_url( $url ),
		esc_html__( 'All videos', 'drtalks-videos' )
	);
}

/**
 * Print the row under the player: date and length on the left, the
 * "Watch on DrTalks" link on the right.
 */
function drtalks_render_meta_row( array $m, bool $show_watch ): void {
	$line  = drtalks_video_meta_line( $m );
	$watch = $show_watch && ! empty( $m['drtalks_url'] );
	if ( $line === '' && ! $watch ) {
		return;
	}
	echo '<div class="drtalks-video-meta-row">';
	if ( $line !== '' ) {
		printf( '<p class="drtalks-video-meta">%s</p>', esc_html( $line ) );
	}
	if ( $watch ) {
		drtalks_render_watch_link( (string) $m['drtalks_url'] );
	}
	echo '</div>';
}

/**
 * Print the "Watch on DrTalks" link.
 */
function drtalks_render_watch_link( string $url ): void {
	printf(
		'<div class="drtalks-watch-cta"><a href="%s" class="drtalks-watch-link" target="_blank" rel="noopener noreferrer">%s<span class="drtalks-sr-only"> %s</span></a></div>',
		esc_url( $url ),
		esc_html__( 'Watch on DrTalks', 'drtalks-videos' ),
		esc_html__( '(opens in a new tab)', 'drtalks-videos' )
	);
}

/**
 * The video player iframe. Every render path uses this.
 */
function drtalks_render_player( string $embed_url, string $title ): void {
	printf(
		'<div class="drtalks-video-player"><iframe src="%s" title="%s" loading="lazy" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>',
		esc_url( drtalks_embed_url_with_time( $embed_url ) ),
		/* translators: %s: video title. */
		esc_attr( sprintf( __( 'Video player: %s', 'drtalks-videos' ), $title ) )
	);
}

// --- The video page (archive) ------------------------------------------------

/**
 * Address of one page of the video page, with the visitor's search and filters
 * carried along so paging keeps them.
 */
function drtalks_archive_page_url( int $page, array $filters ): string {
	global $wp_rewrite;

	$url = drtalks_archive_url();
	if ( $url === '' ) {
		$url = home_url( '/' );
	}
	if ( $page > 1 ) {
		$url = ( $wp_rewrite && $wp_rewrite->using_permalinks() )
			? trailingslashit( $url ) . user_trailingslashit( $wp_rewrite->pagination_base . '/' . $page, 'paged' )
			: add_query_arg( 'paged', $page, $url );
	}
	$args = DrTalks_Post_Type::filters_to_query_args( $filters );
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $url ) : $url;
}

/**
 * Page links under the video grid: previous, first, last, and two either side
 * of the current page.
 */
function drtalks_render_archive_pagination( int $current, int $pages, array $filters ): string {
	if ( $pages < 2 ) {
		return '';
	}
	$out = '';
	if ( $current > 1 ) {
		$out .= sprintf( '<a class="prev page-numbers" href="%s">%s</a>', esc_url( drtalks_archive_page_url( $current - 1, $filters ) ), esc_html__( 'Previous', 'drtalks-videos' ) );
	}
	$prev = 0;
	for ( $p = 1; $p <= $pages; $p++ ) {
		if ( $p !== 1 && $p !== $pages && abs( $p - $current ) > 2 ) {
			continue;
		}
		if ( $prev && $p > $prev + 1 ) {
			$out .= '<span class="page-numbers dots" aria-hidden="true">&hellip;</span>';
		}
		if ( $p === $current ) {
			$out .= sprintf( '<span aria-current="page" class="page-numbers current">%d</span>', $p );
		} else {
			$out .= sprintf(
				'<a class="page-numbers" href="%s" aria-label="%s">%d</a>',
				esc_url( drtalks_archive_page_url( $p, $filters ) ),
				/* translators: %d: page number. */
				esc_attr( sprintf( __( 'Page %d', 'drtalks-videos' ), $p ) ),
				$p
			);
		}
		$prev = $p;
	}
	if ( $current < $pages ) {
		$out .= sprintf( '<a class="next page-numbers" href="%s">%s</a>', esc_url( drtalks_archive_page_url( $current + 1, $filters ) ), esc_html__( 'Next', 'drtalks-videos' ) );
	}
	return sprintf(
		'<nav class="drtalks-pagination" aria-label="%s"><div class="nav-links">%s</div></nav>',
		esc_attr__( 'Video pages', 'drtalks-videos' ),
		$out
	);
}

/**
 * Everything under the search row on the video page: what was searched, the
 * grid, the page links, or the "nothing found" message. Printed on page load
 * and returned by the search request, so both draw the same markup.
 */
function drtalks_render_archive_results( WP_Query $query, array $filters ): string {
	$total   = (int) $query->found_posts;
	$active  = DrTalks_Post_Type::filters_active( $filters );
	$base    = drtalks_archive_page_url( 1, [] );
	$experts = DrTalks_Post_Type::archive_expert_options();
	$close   = '<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>';

	ob_start();

	if ( $active && $total > 0 ) {
		$text = $filters['q'] !== ''
			/* translators: 1: number of videos, 2: what the visitor searched for. */
			? sprintf( _n( '%1$d video for "%2$s"', '%1$d videos for "%2$s"', $total, 'drtalks-videos' ), $total, $filters['q'] )
			/* translators: %d: number of videos. */
			: sprintf( _n( '%d video', '%d videos', $total, 'drtalks-videos' ), $total );
		echo '<div class="drtalks-archive-status">';
		printf( '<p class="drtalks-archive-status-text">%s</p>', esc_html( $text ) );
		if ( $filters['expert'] !== '' && isset( $experts[ $filters['expert'] ] ) ) {
			printf(
				'<a class="drtalks-filter-chip" href="%s" data-drtalks-remove="%s">%s%s<span class="drtalks-sr-only"> %s</span></a>',
				esc_url( drtalks_archive_page_url( 1, array_merge( $filters, [ 'expert' => '' ] ) ) ),
				esc_attr( DrTalks_Post_Type::Q_EXPERT ),
				esc_html( $experts[ $filters['expert'] ] ),
				$close, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup.
				esc_html__( 'Remove filter', 'drtalks-videos' )
			);
		}
		$about = $filters['about'] !== '' ? DrTalks_Post_Type::resolve_about( $filters['about'] ) : null;
		if ( $about ) {
			printf(
				'<a class="drtalks-filter-chip" href="%s" data-drtalks-remove="%s">%s%s<span class="drtalks-sr-only"> %s</span></a>',
				esc_url( drtalks_archive_page_url( 1, array_merge( $filters, [ 'about' => '' ] ) ) ),
				esc_attr( DrTalks_Post_Type::Q_ABOUT ),
				esc_html( $about['name'] ),
				$close, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup.
				esc_html__( 'Remove filter', 'drtalks-videos' )
			);
		}
		printf( '<a class="drtalks-clear-all" href="%s" data-drtalks-clear>%s</a>', esc_url( $base ), esc_html__( 'Clear all', 'drtalks-videos' ) );
		echo '</div>';
	}

	if ( $query->posts ) {
		echo '<div class="drtalks-video-grid">';
		foreach ( $query->posts as $post ) {
			echo drtalks_render_archive_card( (int) ( is_object( $post ) ? $post->ID : $post ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content-archive-card.php escapes every value.
		}
		echo '</div>';
		echo drtalks_render_archive_pagination( max( 1, (int) $query->get( 'paged' ) ), (int) $query->max_num_pages, $filters ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
	} elseif ( $active ) {
		echo '<div class="drtalks-no-results">';
		printf(
			'<p class="drtalks-no-results-title">%s</p>',
			$filters['q'] !== ''
				/* translators: %s: what the visitor searched for. */
				? esc_html( sprintf( __( 'No videos match "%s"', 'drtalks-videos' ), $filters['q'] ) )
				: esc_html__( 'No videos match', 'drtalks-videos' )
		);
		if ( $filters['q'] !== '' ) {
			printf( '<p>%s</p>', esc_html__( 'Check the spelling or try a different word.', 'drtalks-videos' ) );
		}
		printf( '<p><a class="drtalks-button-outline" href="%s" data-drtalks-clear>%s</a></p>', esc_url( $base ), esc_html__( 'Clear search and filters', 'drtalks-videos' ) );
		echo '</div>';
	} else {
		printf( '<p class="drtalks-no-results">%s</p>', esc_html__( 'No videos found.', 'drtalks-videos' ) );
	}

	return (string) ob_get_clean();
}

/**
 * The whole video page: heading, search, filters and results. Used by the
 * classic-theme template and the block-theme archive block.
 */
function drtalks_render_archive( WP_Query $query ): string {
	$filters = DrTalks_Post_Type::archive_filters();

	wp_enqueue_style( 'drtalks-frontend', DRTALKS_VIDEOS_URL . 'assets/frontend.css', [], DRTALKS_VIDEOS_VERSION );
	wp_add_inline_style( 'drtalks-frontend', '.drtalks-archive-inner .drtalks-video-grid { --drtalks-cols: ' . max( 1, (int) get_option( 'drtalks_videos_per_row', 4 ) ) . '; }' );
	wp_enqueue_script( 'drtalks-archive', DRTALKS_VIDEOS_URL . 'assets/archive.js', [], DRTALKS_VIDEOS_VERSION, true );
	wp_localize_script( 'drtalks-archive', 'drtalksArchive', [
		'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
		'archiveUrl' => drtalks_archive_page_url( 1, [] ),
		'searching'  => __( 'Searching', 'drtalks-videos' ),
		'noMatches'  => __( 'No matches', 'drtalks-videos' ),
		'clear'      => __( 'Clear filter', 'drtalks-videos' ),
	] );

	return drtalks_get_template_html( 'content-archive.php', [
		'heading'        => (string) get_option( 'drtalks_archive_heading', 'Videos Archive' ),
		'archive_url'    => drtalks_archive_page_url( 1, [] ),
		'filters'        => $filters,
		'filters_active' => DrTalks_Post_Type::filters_active( $filters ),
		'experts'        => DrTalks_Post_Type::archive_expert_options(),
		'about_options'  => DrTalks_Post_Type::archive_about_options(),
		'sort'           => $filters['sort'] !== '' ? $filters['sort'] : DrTalks_Post_Type::default_sort(),
		'total'          => (int) $query->found_posts,
		'results_html'   => drtalks_render_archive_results( $query, $filters ),
	] );
}

// --- Videos grid (block and [drtalks_videos] shortcode) ------------------------

/**
 * A few videos in a grid, for any page: the newest three on a homepage, say.
 *
 * @param array $args {
 *     @type int    $count   How many videos (1 to 24). Default 3.
 *     @type int    $columns Videos in a row on desktop (1 to 6). Default 3.
 *     @type string $expert  Only this connected expert's videos (their DrTalks slug). Default all.
 *     @type string $about   Only videos with this health area, condition or symptom, as
 *                           "area.<slug>", "condition.<slug>" or "symptom.<slug>". Default all.
 *     @type string $order   'newest' or 'oldest'. Default: the order set in Appearance.
 *     @type bool   $link    Show an "All videos" link to the video page. Default true.
 *     @type string $heading Optional heading above the grid.
 * }
 */
function drtalks_render_videos_grid( array $args = [] ): string {
	$count   = min( 24, max( 1, (int) ( $args['count'] ?? 3 ) ) );
	$columns = min( 6, max( 1, (int) ( $args['columns'] ?? 3 ) ) );
	$heading = trim( (string) ( $args['heading'] ?? '' ) );
	$link    = ! isset( $args['link'] ) || $args['link'];

	$filters = DrTalks_Post_Type::archive_filters( [
		DrTalks_Post_Type::Q_EXPERT => (string) ( $args['expert'] ?? '' ),
		DrTalks_Post_Type::Q_ABOUT  => (string) ( $args['about'] ?? '' ),
		DrTalks_Post_Type::Q_SORT   => (string) ( $args['order'] ?? '' ),
	] );

	// Asked for one expert or one health area, condition or symptom that this
	// site doesn't have: show nothing rather than every video.
	if ( ( trim( (string) ( $args['expert'] ?? '' ) ) !== '' && $filters['expert'] === '' )
		|| ( trim( (string) ( $args['about'] ?? '' ) ) !== '' && $filters['about'] === '' ) ) {
		return '';
	}

	$query_args = DrTalks_Post_Type::archive_query_args( $filters );
	if ( $query_args === null ) {
		return '';
	}
	$query_args['posts_per_page'] = $count;
	$query_args['no_found_rows']  = true;
	$posts                        = get_posts( $query_args + [ 'fields' => 'ids' ] );
	if ( ! $posts ) {
		return '';
	}

	wp_enqueue_style( 'drtalks-frontend', DRTALKS_VIDEOS_URL . 'assets/frontend.css', [], DRTALKS_VIDEOS_VERSION );

	$archive_url = $link ? drtalks_archive_url() : '';
	$title_tag   = $heading !== '' ? 'h3' : 'h2';

	ob_start();
	?>
	<div class="drtalks-videos-grid-block">
		<?php if ( $heading !== '' || $archive_url !== '' ) : ?>
		<div class="drtalks-more-header">
			<?php if ( $heading !== '' ) : ?>
			<h2 class="drtalks-more-heading"><?php echo esc_html( $heading ); ?></h2>
			<?php endif; ?>
			<?php if ( $archive_url !== '' ) : ?>
			<a class="drtalks-more-all" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'All videos', 'drtalks-videos' ); ?></a>
			<?php endif; ?>
		</div>
		<?php endif; ?>
		<div class="drtalks-video-grid" style="--drtalks-cols:<?php echo (int) $columns; ?>">
			<?php foreach ( $posts as $drtalks_grid_id ) : ?>
				<?php echo drtalks_render_archive_card( (int) $drtalks_grid_id, $title_tag ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content-archive-card.php escapes every value. ?>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}
