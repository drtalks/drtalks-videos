<?php
/**
 * DrTalks Videos — Documentation page.
 *
 * Same content as README.md, formatted for the WordPress admin.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap drtalks-docs-wrap">
	<h1>DrTalks Videos — Documentation</h1>

	<div class="drtalks-docs-layout">

		<!-- Sticky table of contents -->
		<nav class="drtalks-docs-toc" aria-label="Table of contents">
			<strong>On this page</strong>
			<ul>
				<li><a href="#requirements">Requirements</a></li>
				<li><a href="#admin-ui">Admin UI</a>
					<ul>
						<li><a href="#connect">Connect a profile</a></li>
						<li><a href="#videos-screen">Videos</a></li>
						<li><a href="#daily-check">The daily check</a></li>
						<li><a href="#appearance">Appearance</a></li>
					</ul>
				</li>
				<li><a href="#shortcodes">Shortcodes</a>
					<ul>
						<li><a href="#shortcode-full">Full embed</a></li>
						<li><a href="#shortcode-grid">Videos grid</a></li>
						<li><a href="#shortcode-atomic">Atomic shortcodes</a></li>
					</ul>
				</li>
				<li><a href="#block">Gutenberg Block</a></li>
				<li><a href="#visitors">What visitors see</a></li>
				<li><a href="#theme">Theme Integration</a>
					<ul>
						<li><a href="#custom-queries">Custom queries</a></li>
						<li><a href="#template-overrides">Template overrides</a></li>
					</ul>
				</li>
				<li><a href="#troubleshooting">Troubleshooting</a></li>
			</ul>
		</nav>

		<div class="drtalks-docs-content">

			<h2 id="requirements">Requirements</h2>
			<ul>
				<li>WordPress 6.9+</li>
				<li>PHP 8.0+</li>
				<li>A WordPress permalink structure other than <strong>Plain</strong> (<a href="<?php echo esc_url( admin_url( 'options-permalink.php' ) ); ?>">Settings → Permalinks</a>). Individual video pages return 404s on Plain.</li>
			</ul>
			<p>Background jobs (the daily check, transcript fetch) run via Action Scheduler, bundled with the plugin. Monitor them at <a href="<?php echo esc_url( admin_url( 'tools.php?page=action-scheduler&action-group=drtalks' ) ); ?>">Tools → Scheduled Actions</a>.</p>

			<h2 id="admin-ui">Admin UI</h2>
			<p><strong>DrTalks Videos</strong> in the sidebar has three screens: <a href="<?php echo esc_url( admin_url( 'admin.php?page=drtalks-videos' ) ); ?>">Videos</a>, <a href="<?php echo esc_url( admin_url( 'admin.php?page=drtalks-videos-appearance' ) ); ?>">Appearance</a> and <a href="<?php echo esc_url( admin_url( 'admin.php?page=drtalks-videos-help' ) ); ?>">Help</a>.</p>

			<h3 id="connect">Connect a profile</h3>
			<p>On a new install the Videos screen opens on <strong>Connect Your DrTalks Profile</strong>. Search for an expert by name and pick up to 3. Their videos come over in the background. Most sites connect one profile and stop there.</p>
			<ul>
				<li><strong>Include guest appearances</strong> (on by default) also brings in videos where a connected expert is a guest on someone else's video.</li>
				<li><strong>Skip and choose videos one by one</strong> leaves no expert connected, for sites that only want a few specific videos.</li>
			</ul>
			<p>The limit of 3 experts (<code>DRTALKS_VIDEOS_MAX_EXPERTS</code>) keeps the load on DrTalks.com down. Sites that connected more under an older version keep them.</p>

			<h3 id="videos-screen">Videos</h3>
			<ul>
				<li><strong>Connected experts</strong>, with <strong>Manage experts</strong> to add or remove them. Removing an expert takes their videos off the site.</li>
				<li><strong>Check now</strong> runs the same check the plugin runs once a day.</li>
				<li><strong>Grid shortcode</strong>, next to your video page, builds a <code>[drtalks_videos]</code> shortcode from a form: how many videos, how many in a row, which expert, health area, order, heading and the "All videos" link.</li>
				<li><strong>Your videos</strong>: search, filter by expert and page through everything on the site. Each video has <strong>Shortcode</strong> (opens a builder: switch parts of the video on or off, then copy), <strong>Hide</strong>, <strong>On DrTalks</strong> (opens the original) and a link to give it its own button.</li>
				<li><strong>Hidden</strong> tab: the videos you've hidden, each with <strong>Bring back</strong>.</li>
				<li><strong>Add a single video</strong>: pick any video on DrTalks. <strong>Remove</strong> applies to videos added this way.</li>
			</ul>

			<h3 id="daily-check">The daily check</h3>
			<p>Once a day, and whenever you click <strong>Check now</strong>, the plugin compares the site with DrTalks.com:</p>
			<ul>
				<li>New videos are added.</li>
				<li>A video is downloaded again only when it changed on DrTalks.com (title, description, image, transcript, host or guests).</li>
				<li>A video that was unpublished or deleted on DrTalks.com comes off the site. Its post is set to draft, not deleted, and it returns on its own if it is published again. The Videos screen lists what came off.</li>
				<li>Videos only come off after a complete read of the expert's list with no errors, so a failed request never empties a site.</li>
				<li>An expert profile has to be missing on two checks in a row before its videos come off.</li>
			</ul>
			<p>DrTalks.com always wins. Titles, images and descriptions are edited on DrTalks, and local edits are overwritten.</p>
			<p><strong>Hiding</strong> a video sets its post to draft and keeps it off through future checks. Old links to it go to the video page. <strong>Bring back</strong> restores it at the same address.</p>

			<h3 id="appearance">Appearance</h3>
			<ul>
				<li><strong>Your video page</strong>: on or off, its address (<code>/podcast/</code> by default, also the base of each video's URL), heading, videos per row, rows per page, and newest or oldest first. Changing the address while videos are live asks you to confirm, because their URLs change.</li>
				<li><strong>Single video</strong>: Video style (the default for new sites) or Blog style, the names under the title, the "Watch on DrTalks" link, <strong>Shorten long descriptions</strong> and <strong>Your Main Button</strong>.</li>
				<li><strong>Accent Color</strong> for buttons, links and the current page number.</li>
			</ul>
			<p>Changes save as you make them. With the video page off, videos can still be placed with the block or a shortcode.</p>

			<h2 id="shortcodes">Shortcodes</h2>

			<h3 id="shortcode-full">Full embed</h3>
			<p><code>[drtalks_video slug="…"]</code> renders the complete video block (player, title, description, transcript, expert bio). Each section can be toggled off:</p>
			<table class="widefat striped drtalks-docs-table">
				<thead>
					<tr>
						<th>Attribute</th>
						<th>Default</th>
						<th>Setting to <code>0</code></th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>slug</code></td><td><em>(required)</em></td><td>—</td></tr>
					<tr><td><code>video</code></td><td><code>1</code></td><td>Hides the player and "Watch on DrTalks" link</td></tr>
					<tr><td><code>title</code></td><td><code>1</code></td><td>Hides the title</td></tr>
					<tr><td><code>description</code></td><td><code>1</code></td><td>Hides the description</td></tr>
					<tr><td><code>transcript</code></td><td><code>1</code></td><td>Hides the transcript dropdown</td></tr>
					<tr><td><code>author</code></td><td><code>1</code></td><td>Hides the expert (host) bio</td></tr>
					<tr><td><code>guests</code></td><td><code>1</code></td><td>Hides the guest bios</td></tr>
					<tr><td><code>button</code></td><td><code>1</code></td><td>Hides the button shown after the description (your main button from Appearance, or the video's own)</td></tr>
				</tbody>
			</table>
			<p>Accepted falsy values: <code>0</code>, <code>false</code>, <code>no</code>. Anything else is truthy.</p>
			<p>Example — show only the title, description, and author:</p>
			<pre><code>[drtalks_video slug="dr-jane-smith-on-gut-health" video="0" transcript="0"]</code></pre>

			<h3 id="shortcode-grid">Videos grid</h3>
			<p><code>[drtalks_videos]</code> shows a few of your videos in a grid on any page, for example the newest three on a homepage. It uses the same cards as your video page.</p>
			<table class="widefat striped drtalks-docs-table">
				<thead>
					<tr>
						<th>Attribute</th>
						<th>Default</th>
						<th>What it does</th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>count</code></td><td><code>3</code></td><td>How many videos (1 to 24)</td></tr>
					<tr><td><code>columns</code></td><td><code>3</code></td><td>Videos in a row on desktop (1 to 6). Phones show one.</td></tr>
					<tr><td><code>expert</code></td><td><em>(all)</em></td><td>Only one connected expert's videos, by their DrTalks slug</td></tr>
					<tr><td><code>health_area</code></td><td><em>(all)</em></td><td>Only videos in this health area, by its DrTalks slug</td></tr>
					<tr><td><code>condition</code></td><td><em>(all)</em></td><td>Only videos about this condition, by its DrTalks slug</td></tr>
					<tr><td><code>symptom</code></td><td><em>(all)</em></td><td>Only videos about this symptom, by its DrTalks slug</td></tr>
					<tr><td><code>order</code></td><td><em>(as in Appearance)</em></td><td><code>newest</code> or <code>oldest</code></td></tr>
					<tr><td><code>link</code></td><td><code>1</code></td><td>Set to <code>0</code> to hide the "All videos" link to your video page</td></tr>
					<tr><td><code>heading</code></td><td><em>(none)</em></td><td>A heading above the grid</td></tr>
				</tbody>
			</table>
			<pre><code>[drtalks_videos count="3" columns="3" heading="Latest videos"]</code></pre>
			<p>Set only one of <code>health_area</code>, <code>condition</code> or <code>symptom</code>. A slug the site's videos don't have, or an expert who isn't connected, shows nothing rather than every video.</p>
			<p>When your video page is turned off there are no video pages to open, so each card opens the video on DrTalks.com and the "All videos" link is hidden.</p>

			<h3 id="shortcode-atomic">Atomic shortcodes</h3>
			<p>For building custom layouts (in posts, pages, or theme templates), use these single-purpose shortcodes:</p>
			<table class="widefat striped drtalks-docs-table">
				<thead>
					<tr>
						<th>Shortcode</th>
						<th>What it outputs</th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>[drtalks_video_iframe slug="…"]</code></td><td>Just the video player iframe</td></tr>
					<tr><td><code>[drtalks_video_title slug="…"]</code></td><td>Title as plain text</td></tr>
					<tr><td><code>[drtalks_video_title slug="…" tag="h2"]</code></td><td>Title wrapped in any heading (<code>h1</code>–<code>h6</code>) or <code>p</code> / <code>span</code> / <code>div</code></td></tr>
					<tr><td><code>[drtalks_video_title slug="…" tag="h2" class="hero"]</code></td><td>With extra CSS class</td></tr>
					<tr><td><code>[drtalks_video_description slug="…"]</code></td><td>Description (HTML)</td></tr>
					<tr><td><code>[drtalks_video_transcript slug="…"]</code></td><td>Transcript HTML</td></tr>
					<tr><td><code>[drtalks_video_transcript slug="…" dropdown="1"]</code></td><td>Transcript inside a collapsible <code>&lt;details&gt;</code> block</td></tr>
					<tr><td><code>[drtalks_video_transcript slug="…" dropdown="1" label="Show transcript"]</code></td><td>Custom dropdown label</td></tr>
					<tr><td><code>[drtalks_expert_name slug="…"]</code></td><td>Expert name (plain text)</td></tr>
					<tr><td><code>[drtalks_expert_photo slug="…"]</code></td><td>Expert photo <code>&lt;img&gt;</code></td></tr>
					<tr><td><code>[drtalks_expert_photo slug="…" class="avatar" alt="…"]</code></td><td>With custom CSS class / alt text</td></tr>
					<tr><td><code>[drtalks_expert_title slug="…"]</code></td><td>Expert's professional title (plain text)</td></tr>
					<tr><td><code>[drtalks_expert_bio slug="…"]</code></td><td>Expert (host) bio with line breaks preserved</td></tr>
					<tr><td><code>[drtalks_guests slug="…"]</code></td><td>Full guests section — one card per guest (name, title, credentials, bio, photo, profile link). Outputs nothing if the video has no guests.</td></tr>
				</tbody>
			</table>
			<p>Missing video or empty field returns nothing — safe to drop into a template without breaking the layout.</p>

			<h2 id="block">Gutenberg Block</h2>
			<p>Search for <strong>DrTalks Video</strong> in the block inserter. Pick a video by slug; the block renders the same content as <code>[drtalks_video]</code> with toggleable sections.</p>
			<p>Search for <strong>DrTalks Videos Grid</strong> to place a grid of videos. Its settings (how many, in a row, which expert, order, the "All videos" link, a heading) match the <code>[drtalks_videos]</code> shortcode.</p>

			<h2 id="visitors">What visitors see</h2>
			<h3>The video page</h3>
			<p>Search and filters update the grid in place (<code>assets/archive.js</code>) and still work without JavaScript as a plain form.</p>
			<ul>
				<li><strong>Search</strong> looks at a video's title, description, transcript, expert and guests.</li>
				<li><strong>Health area, condition or symptom</strong>: one dropdown you can type in, grouped by the three. It lists only what the site's videos are tagged with on DrTalks.com, and is hidden when they have none.</li>
				<li><strong>Expert</strong> shows only when two or more experts are connected.</li>
				<li><strong>Order</strong>: newest or oldest first.</li>
				<li>The address keeps the state as <code>?vq=…&amp;vabout=…&amp;vexpert=…&amp;vsort=…</code>, so the back button, a reload and shared links land on the same results.</li>
			</ul>
			<p>The search request has no nonce on purpose: it is read-only, and a nonce printed into a cached page expires and breaks search for every visitor.</p>
			<h3>A single video</h3>
			<p>Both layouts show an "All videos" link, the title, the expert and guest names (each jumps to that person's bio further down), the player, the publish date and length with the "Watch on DrTalks" link, the description, the button, the transcript and chapters, the expert, guests and a <strong>More videos</strong> row.</p>
			<ul>
				<li><strong>The button</strong> comes from <strong>Appearance → Your Main Button</strong>, or from the video itself when it has its own (set on the Videos screen). A video's choice is stored as post meta (<code>_drtalks_cta_mode</code>, <code>_drtalks_cta_text</code>, <code>_drtalks_cta_url</code>) that the daily check never writes. <code>drtalks_get_video_cta( $post_id )</code> returns the button a video ends up with.</li>
				<li><strong>Shorten long descriptions</strong> collapses the description in the browser (<code>assets/description.js</code>). The full text is always in the page's HTML, so search engines, screen readers and visitors without JavaScript get all of it.</li>
			</ul>
			<h3>Accent color</h3>
			<p>It reaches <code>assets/frontend.css</code> as two CSS variables, <code>--drtalks-accent</code> and <code>--drtalks-on-accent</code> (black or white, whichever reads better on the accent). A theme with a sticky header can set <code>--drtalks-sticky-top</code> to move the Video style sidebar down.</p>
			<h3>SEO plugins</h3>
			<p>With Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework active, that plugin prints the description, Open Graph and Twitter tags, and this plugin adds only the VideoObject JSON-LD. Override the detection with the <code>drtalks_seo_plugin_active</code> filter.</p>

			<h2 id="theme">Theme Integration</h2>
			<p>Each video gets its own page at <code>/{archive_slug}/{video-slug}/</code> when the archive is enabled.</p>
			<p>To build a custom layout in a theme template, use the atomic shortcodes:</p>
			<pre><code>&lt;?php
$slug = get_post_meta( get_the_ID(), '_drtalks_video_slug', true );
echo do_shortcode( '[drtalks_video_iframe slug="' . esc_attr( $slug ) . '"]' );
echo do_shortcode( '[drtalks_video_title slug="' . esc_attr( $slug ) . '" tag="h1"]' );
echo do_shortcode( '[drtalks_expert_photo slug="' . esc_attr( $slug ) . '" class="speaker-avatar"]' );
echo do_shortcode( '[drtalks_expert_name slug="' . esc_attr( $slug ) . '"]' );
echo do_shortcode( '[drtalks_video_description slug="' . esc_attr( $slug ) . '"]' );
?&gt;</code></pre>

			<h3 id="custom-queries">Custom queries</h3>
			<p>Each added video is a custom post type post (<code>drtalks_video</code>), so you can query them with a standard <code>WP_Query</code> and surface a grid, slider, or "latest videos" list anywhere on your site — not just on the plugin's archive page.</p>
			<p>Two helpers make this clean. Both are loaded only when the plugin is active, so guard with <code>function_exists()</code> / <code>class_exists()</code> if your code can run independently.</p>
			<table class="widefat striped drtalks-docs-table">
				<thead>
					<tr>
						<th>Helper</th>
						<th>Returns</th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>DrTalks_Post_Type::get_allowed_video_slugs()</code></td><td><code>string[]</code> of video slugs that should be <strong>publicly visible</strong> — selected videos + active-expert videos, minus hidden ones. The same gate the plugin's own archive uses.</td></tr>
					<tr><td><code>drtalks_get_video_meta( int $post_id )</code></td><td>An associative array of all the metadata for one video (see the field table below).</td></tr>
				</tbody>
			</table>
			<p><strong>Visibility caveat:</strong> a bare <code>WP_Query</code> on <code>drtalks_video</code> returns <strong>every</strong> synced post — including videos an admin explicitly hid and orphans left behind by old syncs. To match what the archive shows, filter by the allowed slugs as below.</p>
			<pre><code>&lt;?php
// Guard in case the plugin is deactivated.
if ( ! class_exists( 'DrTalks_Post_Type' ) ) {
	return;
}

$allowed = DrTalks_Post_Type::get_allowed_video_slugs();

if ( ! empty( $allowed ) ) {
	$videos = new WP_Query( [
		'post_type'      =&gt; 'drtalks_video',
		'post_status'    =&gt; 'publish',
		'posts_per_page' =&gt; 12,
		'orderby'        =&gt; 'date',
		'order'          =&gt; 'DESC',
		'meta_query'     =&gt; [
			[
				'key'     =&gt; '_drtalks_video_slug',
				'value'   =&gt; $allowed,
				'compare' =&gt; 'IN',
			],
		],
	] );

	if ( $videos-&gt;have_posts() ) {
		echo '&lt;div class="drtalks-grid"&gt;';
		while ( $videos-&gt;have_posts() ) {
			$videos-&gt;the_post();
			// Reuse the plugin's archive card markup (thumbnail, title,
			// duration, expert) — keeps your grid consistent with the archive:
			echo drtalks_render_archive_card( get_the_ID() );
		}
		echo '&lt;/div&gt;';
		wp_reset_postdata();
	}
}</code></pre>
			<p>Omit the <code>meta_query</code> only if you genuinely want every post (e.g. an internal admin report). For anything public-facing, keep it.</p>

			<h4>Available metadata</h4>
			<p>The post type only supports <code>title</code> — everything else lives in post meta. Get the whole set at once with <code>drtalks_get_video_meta( $post_id )</code>:</p>
			<table class="widefat striped drtalks-docs-table">
				<thead>
					<tr>
						<th>Array key</th>
						<th>Source meta key</th>
						<th>Contents</th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>video_slug</code></td><td><code>_drtalks_video_slug</code></td><td>The DrTalks video slug (the unique identifier)</td></tr>
					<tr><td><code>embed_url</code></td><td><code>_drtalks_embed_url</code></td><td>Player iframe <code>src</code> URL</td></tr>
					<tr><td><code>thumbnail</code></td><td><code>_drtalks_thumbnail</code></td><td>Thumbnail image URL</td></tr>
					<tr><td><code>description</code></td><td><code>_drtalks_description</code></td><td>Video description (HTML)</td></tr>
					<tr><td><code>transcript</code></td><td><code>_drtalks_transcript</code></td><td>Full transcript (HTML)</td></tr>
					<tr><td><code>published_at</code></td><td><code>_drtalks_published_at</code></td><td>Original DrTalks publish date (ISO 8601, UTC); used as schema.org <code>uploadDate</code></td></tr>
					<tr><td><code>expert_name</code></td><td><code>_drtalks_expert_name</code></td><td>Expert's name</td></tr>
					<tr><td><code>expert_slug</code></td><td><code>_drtalks_expert_slug</code></td><td>Expert's slug</td></tr>
					<tr><td><code>expert_title</code></td><td><code>_drtalks_expert_title</code></td><td>Expert's professional title</td></tr>
					<tr><td><code>expert_creds</code></td><td><code>_drtalks_expert_credentials</code></td><td>Expert's credentials</td></tr>
					<tr><td><code>expert_photo</code></td><td><code>_drtalks_expert_photo</code></td><td>Expert photo URL</td></tr>
					<tr><td><code>expert_bio</code></td><td><code>_drtalks_expert_bio</code></td><td>Expert (host) bio (HTML)</td></tr>
					<tr><td><code>guests</code></td><td><code>_drtalks_guests</code></td><td>Array of guests, each: <code>slug</code>, <code>name</code>, <code>photo_url</code>, <code>bio</code>, <code>credentials</code>, <code>title</code>. Empty array when none.</td></tr>
					<tr><td><code>drtalks_url</code></td><td><em>(derived)</em></td><td>Canonical <code>https://drtalks.com/videos/{slug}</code> URL</td></tr>
					<tr><td><code>allowed_html</code></td><td><em>(derived)</em></td><td><code>wp_kses()</code> whitelist for safely echoing the HTML fields</td></tr>
				</tbody>
			</table>
			<p>A few fields are <strong>not</strong> in that helper and must be read directly:</p>
			<table class="widefat striped drtalks-docs-table">
				<thead>
					<tr>
						<th>Meta key</th>
						<th>Contents</th>
						<th>Tip</th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>_drtalks_duration</code></td><td>Runtime in <strong>seconds</strong> (int)</td><td>Format with <code>drtalks_format_duration( $secs )</code> → <code>MM:SS</code></td></tr>
					<tr><td><code>_drtalks_synced_at</code></td><td>Unix timestamp of the last sync (int)</td><td>—</td></tr>
				</tbody>
			</table>

			<h4>Outputting every field</h4>
			<p>Inside the loop, with <code>$id = get_the_ID();</code>:</p>
			<pre><code>&lt;?php
$id   = get_the_ID();
$meta = drtalks_get_video_meta( $id );
?&gt;
&lt;article class="drtalks-video"&gt;

	&lt;!-- Title (post title, not a meta field) --&gt;
	&lt;h2&gt;&lt;?php echo esc_html( get_the_title( $id ) ); ?&gt;&lt;/h2&gt;

	&lt;!-- Player iframe --&gt;
	&lt;?php if ( $meta['embed_url'] ) : ?&gt;
		&lt;div class="drtalks-player"&gt;
			&lt;iframe src="&lt;?php echo esc_url( $meta['embed_url'] ); ?&gt;"
			        loading="lazy" allowfullscreen&gt;&lt;/iframe&gt;
		&lt;/div&gt;
	&lt;?php endif; ?&gt;

	&lt;!-- Thumbnail (e.g. for a poster / fallback) --&gt;
	&lt;?php if ( $meta['thumbnail'] ) : ?&gt;
		&lt;img src="&lt;?php echo esc_url( $meta['thumbnail'] ); ?&gt;"
		     alt="&lt;?php echo esc_attr( get_the_title( $id ) ); ?&gt;"&gt;
	&lt;?php endif; ?&gt;

	&lt;!-- Duration (raw meta, formatted) --&gt;
	&lt;?php $secs = (int) get_post_meta( $id, '_drtalks_duration', true ); ?&gt;
	&lt;?php if ( $secs &gt; 0 ) : ?&gt;
		&lt;span class="drtalks-duration"&gt;&lt;?php echo esc_html( drtalks_format_duration( $secs ) ); ?&gt;&lt;/span&gt;
	&lt;?php endif; ?&gt;

	&lt;!-- Description (HTML — sanitize with the provided whitelist) --&gt;
	&lt;?php if ( $meta['description'] ) : ?&gt;
		&lt;div class="drtalks-description"&gt;
			&lt;?php echo wp_kses( $meta['description'], $meta['allowed_html'] ); ?&gt;
		&lt;/div&gt;
	&lt;?php endif; ?&gt;

	&lt;!-- Transcript (HTML) --&gt;
	&lt;?php if ( $meta['transcript'] ) : ?&gt;
		&lt;details class="drtalks-transcript"&gt;
			&lt;summary&gt;Transcript&lt;/summary&gt;
			&lt;?php echo wp_kses( $meta['transcript'], $meta['allowed_html'] ); ?&gt;
		&lt;/details&gt;
	&lt;?php endif; ?&gt;

	&lt;!-- Expert block --&gt;
	&lt;div class="drtalks-expert"&gt;
		&lt;?php if ( $meta['expert_photo'] ) : ?&gt;
			&lt;img class="drtalks-expert-photo"
			     src="&lt;?php echo esc_url( $meta['expert_photo'] ); ?&gt;"
			     alt="&lt;?php echo esc_attr( $meta['expert_name'] ); ?&gt;"&gt;
		&lt;?php endif; ?&gt;
		&lt;p class="drtalks-expert-name"&gt;&lt;?php echo esc_html( $meta['expert_name'] ); ?&gt;&lt;/p&gt;
		&lt;p class="drtalks-expert-title"&gt;&lt;?php echo esc_html( $meta['expert_title'] ); ?&gt;&lt;/p&gt;
		&lt;p class="drtalks-expert-creds"&gt;&lt;?php echo esc_html( $meta['expert_creds'] ); ?&gt;&lt;/p&gt;
		&lt;?php if ( $meta['expert_bio'] ) : ?&gt;
			&lt;div class="drtalks-expert-bio"&gt;
				&lt;?php echo wp_kses( $meta['expert_bio'], $meta['allowed_html'] ); ?&gt;
			&lt;/div&gt;
		&lt;?php endif; ?&gt;
	&lt;/div&gt;

	&lt;!-- Link back to DrTalks --&gt;
	&lt;?php if ( $meta['drtalks_url'] ) : ?&gt;
		&lt;a class="drtalks-watch" href="&lt;?php echo esc_url( $meta['drtalks_url'] ); ?&gt;"
		   target="_blank" rel="noopener"&gt;Watch on DrTalks&lt;/a&gt;
	&lt;?php endif; ?&gt;

	&lt;!-- Link to the video's own page on this site --&gt;
	&lt;a href="&lt;?php echo esc_url( get_permalink( $id ) ); ?&gt;"&gt;Read more&lt;/a&gt;

&lt;/article&gt;</code></pre>
			<p><strong>Escaping rules:</strong> plain-text fields (names, titles, URLs) go through <code>esc_html()</code> / <code>esc_url()</code>; the HTML fields (<code>description</code>, <code>transcript</code>, <code>expert_bio</code>) should go through <code>wp_kses( …, $meta['allowed_html'] )</code> — never echo them raw.</p>
			<p>If you'd rather not hand-build markup, you can mix in the <a href="#shortcode-atomic">atomic shortcodes</a> using <code>$meta['video_slug']</code>, or just call <code>drtalks_render_archive_card( $id )</code> (shown above) to reuse the archive's card layout — which also picks up any <code>content-archive-card.php</code> template override you've made.</p>

			<h3 id="template-overrides">Template overrides</h3>
			<p>Like WooCommerce, the plugin's templates can be overridden from your theme. Copy any file from the plugin's <code>templates/</code> folder into a <code>drtalks-videos/</code> folder inside your (child) theme, then edit your copy. Resolution order is <strong>child theme → parent theme → plugin default</strong>, so the plugin keeps working untouched until you provide an override.</p>
			<p>Overridable files (relative to <code>yourtheme/drtalks-videos/</code>):</p>
			<table class="widefat striped drtalks-docs-table">
				<thead>
					<tr>
						<th>File</th>
						<th>What it controls</th>
						<th>Applies to</th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>single-drtalks_video.php</code></td><td>Full single-video page wrapper</td><td>Classic (non-block) themes</td></tr>
					<tr><td><code>archive-drtalks_video.php</code></td><td>Full archive page wrapper</td><td>Classic (non-block) themes</td></tr>
					<tr><td><code>content-archive.php</code></td><td>The video page itself: heading, search, filters and results</td><td>Classic and block themes</td></tr>
					<tr><td><code>content-archive-card.php</code></td><td>One video card in the archive / search grid</td><td>Everywhere a card appears</td></tr>
					<tr><td><code>content-single-theme.php</code></td><td>Single-video body, "theme" layout</td><td>Everywhere the single body renders</td></tr>
					<tr><td><code>content-single-video.php</code></td><td>Single-video body, "video" layout</td><td>Everywhere the single body renders</td></tr>
					<tr><td><code>partials/expert-bio.php</code></td><td>Expert bio block</td><td>Everywhere the bio renders</td></tr>
					<tr><td><code>partials/cta.php</code></td><td>The button after the description</td><td>Single pages, the block and the shortcode</td></tr>
					<tr><td><code>partials/more-videos.php</code></td><td>The "More videos" row</td><td>Single pages</td></tr>
				</tbody>
			</table>
			<p>The <code>content-*</code> and <code>partials/*</code> files are shared by the archive, single pages, the shortcode, the Gutenberg block, and AJAX search, so overriding one changes that markup wherever it appears. The two full <code>*-drtalks_video.php</code> templates only affect the classic-PHP rendering path.</p>
			<p><strong>Block themes:</strong> you don't need these overrides. Edit the templates directly in <a href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>">Appearance → Editor (Site Editor)</a>, or place your own <code>templates/single-drtalks_video.html</code> / <code>templates/archive-drtalks_video.html</code> in your theme — WordPress uses those over the plugin's registered block templates automatically.</p>
			<p>Advanced: the resolved path for any template can be filtered via <code>drtalks_locate_template</code> (<code>apply_filters( 'drtalks_locate_template', $template, $template_name )</code>).</p>

			<h2 id="troubleshooting">Troubleshooting</h2>
			<table class="widefat striped drtalks-docs-table">
				<thead>
					<tr>
						<th>Symptom</th>
						<th>Fix</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td>Video URL looks like <code>?post_type=drtalks_video&amp;p=14</code> and 404s</td>
						<td>On the <a href="<?php echo esc_url( admin_url( 'admin.php?page=drtalks-videos' ) ); ?>">Videos screen</a>, click <strong>Switch it for me</strong>. Or go to <a href="<?php echo esc_url( admin_url( 'options-permalink.php' ) ); ?>">Settings → Permalinks</a>, pick any structure other than Plain (e.g. <code>/%postname%/</code>) and click Save</td>
					</tr>
					<tr>
						<td>An expert shows only the slug, no name or photo</td>
						<td>Click <strong>Check now</strong> on the Videos screen</td>
					</tr>
					<tr>
						<td>A video disappeared from the site</td>
						<td>It was unpublished on DrTalks.com, or it is on the <strong>Hidden</strong> tab. An unpublished video returns on its own when it is published again</td>
					</tr>
					<tr>
						<td>A new video or an edit hasn't arrived</td>
						<td>The check runs once a day. Click <strong>Check now</strong> to run it right away</td>
					</tr>
					<tr>
						<td>The health area, condition or symptom filter is missing from the video page</td>
						<td>It shows once the site's videos have health areas, conditions or symptoms on DrTalks.com. They arrive with the daily check. Click <strong>Check now</strong> to bring them in sooner</td>
					</tr>
					<tr>
						<td>The check never finishes</td>
						<td>Open <a href="<?php echo esc_url( admin_url( 'tools.php?page=action-scheduler&action-group=drtalks' ) ); ?>">Tools → Scheduled Actions</a> and check the <code>drtalks</code> group. If actions are stuck in "pending", your server's cron isn't firing. Set up a real cron job hitting <code>wp-cron.php</code></td>
					</tr>
				</tbody>
			</table>

		</div><!-- .drtalks-docs-content -->

	</div><!-- .drtalks-docs-layout -->
</div>
