<?php
/**
 * The video page: heading, search, filters and results.
 *
 * Override: copy to yourtheme/drtalks-videos/content-archive.php
 *
 * assets/archive.js updates the results as the visitor types or picks a
 * filter. It looks for #drtalks-archive-search, the selects inside
 * #drtalks-archive-form and #drtalks-loop-wrap, so keep those ids. Without
 * JavaScript the form submits and the page reloads with the same results.
 *
 * Available variables:
 *
 * @var string $heading        Page heading from Appearance.
 * @var string $archive_url    Address of the video page.
 * @var array  $filters        { q, expert, sort, about } — what the visitor searched and picked.
 * @var bool   $filters_active True when a search or expert filter is on.
 * @var array  $experts        slug => name. Empty unless two or more experts are connected.
 * @var array  $about_options  Health areas, conditions and symptoms in use, grouped:
 *                             [ { group, label, terms: [ { value, name } ] } ]. Empty when the
 *                             site's videos have none. The script turns this select into a
 *                             box you can type in to find an entry.
 * @var string $sort           'newest' or 'oldest' — the order currently shown.
 * @var int    $total          Number of videos that match.
 * @var string $results_html   The results (grid, page links or "nothing found"), already escaped.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="drtalks-archive-inner">

	<div class="drtalks-archive-header">
		<h1 class="drtalks-archive-title"><?php echo esc_html( $heading ); ?></h1>
		<?php if ( $total > 0 ) : ?>
		<span class="drtalks-archive-count" id="drtalks-archive-count" <?php echo $filters_active ? 'hidden' : ''; ?>>
			<?php
			/* translators: %d: number of videos. */
			echo esc_html( sprintf( _n( '%d video', '%d videos', $total, 'drtalks-videos' ), $total ) );
			?>
		</span>
		<?php endif; ?>
	</div>

	<form class="drtalks-archive-tools" id="drtalks-archive-form" role="search" method="get" action="<?php echo esc_url( $archive_url ); ?>">
		<div class="drtalks-archive-search-box">
			<svg class="drtalks-search-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
				<circle cx="8.5" cy="8.5" r="5.75" stroke="currentColor" stroke-width="1.75"/>
				<line x1="13" y1="13" x2="18" y2="18" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
			</svg>
			<label class="drtalks-sr-only" for="drtalks-archive-search"><?php esc_html_e( 'Search videos', 'drtalks-videos' ); ?></label>
			<input
				type="search"
				id="drtalks-archive-search"
				class="drtalks-archive-search-input"
				name="<?php echo esc_attr( DrTalks_Post_Type::Q_SEARCH ); ?>"
				placeholder="<?php esc_attr_e( 'Search videos', 'drtalks-videos' ); ?>"
				value="<?php echo esc_attr( $filters['q'] ); ?>"
				autocomplete="off"
				spellcheck="false"
			>
			<button type="button" id="drtalks-search-clear" class="drtalks-search-clear" aria-label="<?php esc_attr_e( 'Clear search', 'drtalks-videos' ); ?>" <?php echo $filters['q'] === '' ? 'hidden' : ''; ?>>
				<svg viewBox="0 0 14 14" fill="none" width="14" height="14" aria-hidden="true">
					<line x1="1" y1="1" x2="13" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
					<line x1="13" y1="1" x2="1" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
				</svg>
			</button>
		</div>

		<?php if ( ! empty( $about_options ) ) : ?>
		<div class="drtalks-archive-combo" data-drtalks-combo>
			<label class="drtalks-sr-only" for="drtalks-archive-about"><?php esc_html_e( 'Filter by health area, condition or symptom', 'drtalks-videos' ); ?></label>
			<select id="drtalks-archive-about" class="drtalks-archive-select" name="<?php echo esc_attr( DrTalks_Post_Type::Q_ABOUT ); ?>" data-placeholder="<?php esc_attr_e( 'Health topic', 'drtalks-videos' ); ?>">
				<option value=""><?php esc_html_e( 'All health areas, conditions and symptoms', 'drtalks-videos' ); ?></option>
				<?php foreach ( $about_options as $drtalks_about_group ) : ?>
				<optgroup label="<?php echo esc_attr( $drtalks_about_group['label'] ); ?>">
					<?php foreach ( $drtalks_about_group['terms'] as $drtalks_about_term ) : ?>
					<option value="<?php echo esc_attr( $drtalks_about_term['value'] ); ?>" <?php selected( $filters['about'] ?? '', $drtalks_about_term['value'] ); ?>><?php echo esc_html( $drtalks_about_term['name'] ); ?></option>
					<?php endforeach; ?>
				</optgroup>
				<?php endforeach; ?>
			</select>
		</div>
		<?php endif; ?>

		<?php if ( $experts ) : ?>
		<label class="drtalks-sr-only" for="drtalks-archive-expert"><?php esc_html_e( 'Expert', 'drtalks-videos' ); ?></label>
		<select id="drtalks-archive-expert" class="drtalks-archive-select" name="<?php echo esc_attr( DrTalks_Post_Type::Q_EXPERT ); ?>">
			<option value=""><?php esc_html_e( 'All experts', 'drtalks-videos' ); ?></option>
			<?php foreach ( $experts as $drtalks_expert_slug => $drtalks_expert_name ) : ?>
			<option value="<?php echo esc_attr( $drtalks_expert_slug ); ?>" <?php selected( $filters['expert'], $drtalks_expert_slug ); ?>><?php echo esc_html( $drtalks_expert_name ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php endif; ?>

		<label class="drtalks-sr-only" for="drtalks-archive-sort"><?php esc_html_e( 'Order', 'drtalks-videos' ); ?></label>
		<select id="drtalks-archive-sort" class="drtalks-archive-select" name="<?php echo esc_attr( DrTalks_Post_Type::Q_SORT ); ?>" data-default="<?php echo esc_attr( DrTalks_Post_Type::default_sort() ); ?>">
			<option value="newest" <?php selected( $sort, 'newest' ); ?>><?php esc_html_e( 'Newest first', 'drtalks-videos' ); ?></option>
			<option value="oldest" <?php selected( $sort, 'oldest' ); ?>><?php esc_html_e( 'Oldest first', 'drtalks-videos' ); ?></option>
		</select>

		<noscript><button type="submit" class="drtalks-button-outline"><?php esc_html_e( 'Search', 'drtalks-videos' ); ?></button></noscript>
	</form>

	<div id="drtalks-search-loading" class="drtalks-search-loading" role="status" hidden><span class="drtalks-spinner" aria-hidden="true"></span><span><?php esc_html_e( 'Searching', 'drtalks-videos' ); ?></span></div>

	<div id="drtalks-loop-wrap" class="drtalks-archive-results" aria-live="polite">
		<?php echo $results_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by drtalks_render_archive_results(), which escapes every value. ?>
	</div>

</div>
