# DrTalks Videos

WordPress plugin that syncs and embeds videos from the DrTalks catalogue.

Connect your DrTalks expert profile and your videos stay in sync on their own, or pick individual videos one at a time. Surface them via a public archive page, individual post pages, a Gutenberg block, the `[drtalks_video]` shortcode, or atomic shortcodes you can drop into theme templates.

---

## Requirements

- WordPress 6.9+
- PHP 8.0+
- A WordPress permalink structure other than **Plain** (`Settings → Permalinks`). If it isn't set, the Videos screen says so and offers **Switch it for me**; individual video pages return 404s on Plain.

Background jobs (the daily check, transcript fetch) run via Action Scheduler, bundled with the plugin. You can monitor them at `Tools → Scheduled Actions`.

---

## Chapters & synced transcript

Videos with chapters and/or captions on DrTalks automatically get a Chapters/Transcript panel next to (or under) the player — tabbed when the video has both. Clicking a chapter or transcript line seeks the video to that timestamp, the currently-playing chapter/line is highlighted and kept in view during playback, and the transcript is searchable (match highlighting with previous/next navigation). Videos without captions fall back to the plain transcript HTML synced from DrTalks.

Both come from the DrTalks API during sync, like all other video data. Chapters are stored directly; captions are fetched from the video's `.vtt` file and parsed into timestamped cues by a background job (`drtalks/fetch_cues`, visible under `Tools → Scheduled Actions`). Videos synced before this feature pick the data up the first time the site checks DrTalks after the plugin is updated. Seeking and playback-position highlighting talk to the embedded player over a small `postMessage` bridge (`assets/player-bridge.js`).

---

## Installation

1. Copy the plugin folder into `wp-content/plugins/drtalks-videos/`.
2. Activate via `Plugins → Installed Plugins`.
3. Activating takes you to **Connect Your DrTalks Profile**. Search for your name, pick your profile and save.
4. If the Videos screen says your site uses plain links, click **Switch it for me**.

---

## Admin UI

**DrTalks Videos** in the sidebar has three screens: **Videos**, **Appearance** and **Help**.

### First run: connect a profile

On a new install the Videos screen opens on **Connect Your DrTalks Profile**. Search for an expert by name and pick up to 3. Their videos come over in the background. Most sites connect one profile and stop there.

- **Include guest appearances** (on by default) also brings in videos where a connected expert is a guest on someone else's video.
- **Skip and choose videos one by one** leaves no expert connected, for sites that only want a few specific videos.

Activating the plugin lands on this screen. Until a profile is connected, a reminder shows on the Dashboard and Plugins screens. The Plugins screen also has **Settings** and **Help** links under the plugin's name.

The limit of 3 experts (`DRTALKS_VIDEOS_MAX_EXPERTS`) keeps the load on DrTalks.com down. Sites that connected more under an older version keep them.

### Videos

- **Connected experts**, with **Manage experts** to add or remove them. Removing an expert takes their videos off the site.
- **Check now** runs the same check the plugin runs once a day (see below).
- **Grid shortcode**, next to your video page, builds a `[drtalks_videos]` shortcode from a form: how many videos, how many in a row, which expert, health area, order, heading and the "All videos" link.
- **Your videos**: search, filter by expert and page through everything on the site. Each video has **Shortcode** (opens a builder: switch parts of the video on or off, then copy), **Hide**, **On DrTalks** (opens the original) and a link to give it its own button.
- **Hidden** tab: the videos you've hidden, each with **Bring back**.
- **Add a single video**: pick any video on DrTalks. **Remove** applies to videos added this way.

### The daily check

Once a day, and whenever you click **Check now**, the plugin compares the site with DrTalks.com:

- New videos are added.
- A video is downloaded again only when it changed on DrTalks.com (title, description, image, transcript, host or guests).
- A video that was unpublished or deleted on DrTalks.com comes off the site. Its post is set to draft, not deleted, and it returns on its own if it is published again. The Videos screen lists what came off.
- Videos only come off after a complete read of the expert's list with no errors, so a failed request never empties a site.
- An expert profile has to be missing on two checks in a row before its videos come off.

DrTalks.com always wins. Titles, images and descriptions are edited on DrTalks, and local edits are overwritten.

**Hiding** a video sets its post to draft and keeps it off through future checks. Old links to it go to the video page. **Bring back** restores it at the same address.

There is no schedule setting. The check runs daily (`drtalks/sync_all_experts` and `drtalks/check_singles` in the `drtalks` group under `Tools → Scheduled Actions`).

### Appearance

- **Your video page**: on or off, its address (`/podcast/` by default, also the base of each video's URL), heading, videos per row, rows per page, and newest or oldest first. Changing the address while videos are live asks you to confirm, because their URLs change.
- **Single video**: Video style (the default for new sites) or Blog style, the names under the title, the "Watch on DrTalks" link, **Shorten long descriptions** and **Your Main Button**.
- **Accent Color**.

Changes save as you make them. With the video page off, videos can still be placed with the block or a shortcode.

### Help

Short answers for site owners, a link to the built-in developer docs, and the support address.

**Remove everything**, at the bottom, deletes all of the plugin's data from the site after a confirmation: every `drtalks_video` post (any status) with its meta, the health area, condition and symptom terms, every plugin option, cached transients, queued Action Scheduler jobs in the `drtalks` group, and the debug log. It runs in small steps so large sites don't time out: settings are cleared in the first request, then videos go 25 per request, then terms 100 per request. An interrupted run can be started again. The plugin stays active and returns to the first-run screen. Shortcodes and blocks already placed in pages are left alone and render nothing. The option list lives in `DrTalks_Admin_Api::option_names()`. Add new options there.

On Divi sites, a one-time notice after activation asks the owner to clear Divi's saved styles so video pages look right.

---

## Shortcodes

### Full embed

`[drtalks_video slug="…"]` renders the complete video block (player, title, description, transcript, expert bio). Each section can be toggled off:

| Attribute | Default | Setting to `0` |
|---|---|---|
| `slug` | *(required)* | — |
| `video` | `1` | Hides the player and "Watch on DrTalks" link |
| `title` | `1` | Hides the title |
| `description` | `1` | Hides the description |
| `transcript` | `1` | Hides the transcript dropdown |
| `author` | `1` | Hides the expert bio |
| `button` | `1` | Hides the button shown after the description (the main button from Appearance, or the video's own) |

Accepted falsy values: `0`, `false`, `no`. Anything else is truthy.

Example — show only the title, description, and author:
```
[drtalks_video slug="dr-jane-smith-on-gut-health" video="0" transcript="0"]
```

### Videos grid

`[drtalks_videos]` shows a few of the site's videos in a grid on any page, for example the newest three on a homepage. It uses the same cards as the video page.

| Attribute | Default | What it does |
|---|---|---|
| `count` | `3` | How many videos (1 to 24) |
| `columns` | `3` | Videos in a row on desktop (1 to 6). Phones show one. |
| `expert` | *(all)* | Only one connected expert's videos, by their DrTalks slug |
| `health_area` | *(all)* | Only videos in this health area, by its DrTalks slug |
| `condition` | *(all)* | Only videos about this condition, by its DrTalks slug |
| `symptom` | *(all)* | Only videos about this symptom, by its DrTalks slug |
| `order` | *(as in Appearance)* | `newest` or `oldest` |
| `link` | `1` | Set to `0` to hide the "All videos" link to the video page |
| `heading` | *(none)* | A heading above the grid |

```
[drtalks_videos count="3" columns="3" heading="Latest videos"]
```

Set only one of `health_area`, `condition` or `symptom`; if more are set, the first in that order wins. A slug the site's videos don't have, or an expert who isn't connected, shows nothing rather than every video.

When the video page is turned off there are no video pages to open, so each card opens the video on DrTalks.com and the "All videos" link is hidden.

### Atomic shortcodes

For building custom layouts (in posts, pages, or theme templates), use these single-purpose shortcodes:

| Shortcode | What it outputs |
|---|---|
| `[drtalks_video_iframe slug="…"]` | Just the video player iframe |
| `[drtalks_video_title slug="…"]` | Title as plain text |
| `[drtalks_video_title slug="…" tag="h2"]` | Title wrapped in any heading (`h1`–`h6`) or `p` / `span` / `div` |
| `[drtalks_video_title slug="…" tag="h2" class="hero"]` | With extra CSS class |
| `[drtalks_video_description slug="…"]` | Description (HTML) |
| `[drtalks_video_transcript slug="…"]` | Transcript HTML |
| `[drtalks_video_transcript slug="…" dropdown="1"]` | Transcript inside a collapsible `<details>` block |
| `[drtalks_video_transcript slug="…" dropdown="1" label="Show transcript"]` | Custom dropdown label |
| `[drtalks_expert_name slug="…"]` | Expert name (plain text) |
| `[drtalks_expert_photo slug="…"]` | Expert photo `<img>` |
| `[drtalks_expert_photo slug="…" class="avatar" alt="…"]` | With custom CSS class / alt text |
| `[drtalks_expert_title slug="…"]` | Expert's professional title (plain text) |
| `[drtalks_expert_bio slug="…"]` | Expert bio with line breaks preserved |

Missing video or empty field returns nothing — safe to drop into a template without breaking the layout.

---

## Gutenberg Block

Search for **DrTalks Video** in the block inserter. Pick a video by slug; the block renders the same content as `[drtalks_video]` with toggleable sections.

Search for **DrTalks Videos Grid** to place a grid of videos. Its settings match the `[drtalks_videos]` shortcode. The block is registered in PHP (`DrTalks_Block::register_grid()`); its editor script, `blocks/build/grid.js`, is plain JavaScript with no build step.

---

## What visitors see

### The video page

Search and filters update the grid in place (`assets/archive.js`) and work without JavaScript as a plain form.

- **Search** looks at a video's title, description, transcript, expert and guests (`DrTalks_Post_Type::deep_search()`).
- **Health area, condition or symptom**: one searchable dropdown with all three, grouped. It lists only what the site's videos are tagged with, and is hidden when they have none. The terms come from DrTalks.com during sync (`health_areas`, `conditions`, `symptoms` on the video endpoint) and are kept in three private taxonomies (`DrTalks_Post_Type::TERM_GROUPS`).
- **Expert** filter shows only when two or more experts are connected.
- **Order** lets a visitor switch between newest and oldest first.
- The address carries the state as `?vq=…&vabout=…&vexpert=…&vsort=…`, so the back button, a reload and shared links keep it.

The search request (`wp_ajax_nopriv_drtalks_archive_search`) has no nonce on purpose. It is read-only and returns only what the public page shows, and a nonce printed into a cached page expires and breaks search for every visitor.

### A single video

Blog style and Video style both show: an "All videos" link, the title, the expert and guest names (each jumps to that person's bio further down), the player, a row with the publish date, length and the "Watch on DrTalks" link, the description, **the button**, the transcript and chapters panel, the expert, guests, and a **More videos** row.

**Shorten long descriptions** (Appearance) shows the first four lines of the description with a "Show more" link. It is looks only: the full description is always in the page's HTML, and `assets/description.js` collapses it in the browser, so search engines, screen readers and visitors without JavaScript get all of it.

**The button** is the site owner's own call to action. Its text and link are set in **Appearance → Your Main Button** and apply to every video. On the **Videos** screen each video can be given its own button, or none. A video's choice is stored as post meta (`_drtalks_cta_mode`, `_drtalks_cta_text`, `_drtalks_cta_url`) that the sync never writes, so it survives updates from DrTalks.com. `drtalks_get_video_cta( $post_id )` returns the button a video ends up with.

### Accent color

**Appearance → Accent Color** sets the color of buttons, links and the current page number. It reaches `assets/frontend.css` as two CSS variables, `--drtalks-accent` and `--drtalks-on-accent` (black or white, whichever reads better on the accent). Fonts still come from the theme. A theme with a sticky header can set `--drtalks-sticky-top` to move the Video style sidebar down.

### SEO plugins

On a site running Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework, the plugin leaves the description, Open Graph and Twitter tags to that plugin and prints only the VideoObject JSON-LD. For Yoast SEO and Rank Math it also supplies the video's description and thumbnail when they have none. Use the `drtalks_seo_plugin_active` filter to override the detection.

---

## Theme Integration

Each video gets its own page at `/{archive_slug}/{video-slug}/` when the archive is enabled.

To build a custom layout in a theme template, use the atomic shortcodes:

```php
<?php
$slug = get_post_meta( get_the_ID(), '_drtalks_video_slug', true );
echo do_shortcode( '[drtalks_video_iframe slug="' . esc_attr( $slug ) . '"]' );
echo do_shortcode( '[drtalks_video_title slug="' . esc_attr( $slug ) . '" tag="h1"]' );
echo do_shortcode( '[drtalks_expert_photo slug="' . esc_attr( $slug ) . '" class="speaker-avatar"]' );
echo do_shortcode( '[drtalks_expert_name slug="' . esc_attr( $slug ) . '"]' );
echo do_shortcode( '[drtalks_video_description slug="' . esc_attr( $slug ) . '"]' );
?>
```

### Custom queries

Each added video is a custom post type post (`drtalks_video`), so you can query them with a standard `WP_Query` and surface a grid, slider, or "latest videos" list anywhere on your site — not just on the plugin's archive page.

Two helpers make this clean (both are loaded only when the plugin is active, so guard with `function_exists()` / `class_exists()` if your code can run independently):

| Helper | Returns |
|---|---|
| `DrTalks_Post_Type::get_allowed_video_slugs()` | `string[]` of video slugs that should be **publicly visible** — selected videos + active-expert videos, minus hidden ones. This is the same gate the plugin's own archive uses. |
| `drtalks_get_video_meta( int $post_id )` | An associative array of all the metadata for one video (see the field table below). |

> **Visibility caveat:** a bare `WP_Query` on `drtalks_video` returns **every** synced post — including videos an admin explicitly hid and orphans left behind by old syncs. To match what the archive shows, filter by the allowed slugs as below.

```php
<?php
// Guard in case the plugin is deactivated.
if ( ! class_exists( 'DrTalks_Post_Type' ) ) {
	return;
}

$allowed = DrTalks_Post_Type::get_allowed_video_slugs();

if ( ! empty( $allowed ) ) {
	$videos = new WP_Query( [
		'post_type'      => 'drtalks_video',
		'post_status'    => 'publish',
		'posts_per_page' => 12,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'meta_query'     => [
			[
				'key'     => '_drtalks_video_slug',
				'value'   => $allowed,
				'compare' => 'IN',
			],
		],
	] );

	if ( $videos->have_posts() ) {
		echo '<div class="drtalks-grid">';
		while ( $videos->have_posts() ) {
			$videos->the_post();
			// Reuse the plugin's archive card markup (player thumbnail, title,
			// duration, expert) — keeps your grid consistent with the archive:
			echo drtalks_render_archive_card( get_the_ID() );
		}
		echo '</div>';
		wp_reset_postdata();
	}
}
```

> Omit the `meta_query` only if you genuinely want every post (e.g. an internal admin report). For anything public-facing, keep it.

#### Available metadata

The post type only supports `title` — everything else lives in post meta. Get the whole set at once with `drtalks_get_video_meta( $post_id )`:

| Array key | Source meta key | Contents |
|---|---|---|
| `video_slug` | `_drtalks_video_slug` | The DrTalks video slug (the unique identifier) |
| `embed_url` | `_drtalks_embed_url` | Player iframe `src` URL |
| `thumbnail` | `_drtalks_thumbnail` | Thumbnail image URL |
| `description` | `_drtalks_description` | Video description (HTML) |
| `transcript` | `_drtalks_transcript` | Full transcript (HTML) |
| `expert_name` | `_drtalks_expert_name` | Expert's name |
| `expert_slug` | `_drtalks_expert_slug` | Expert's slug |
| `expert_title` | `_drtalks_expert_title` | Expert's professional title |
| `expert_creds` | `_drtalks_expert_credentials` | Expert's credentials |
| `expert_photo` | `_drtalks_expert_photo` | Expert photo URL |
| `expert_bio` | `_drtalks_expert_bio` | Expert bio (HTML) |
| `drtalks_url` | *(derived)* | Canonical `https://drtalks.com/videos/{slug}` URL |
| `allowed_html` | *(derived)* | `wp_kses()` whitelist for safely echoing the HTML fields |

A few fields are **not** in that helper and must be read directly:

| Meta key | Contents | Tip |
|---|---|---|
| `_drtalks_duration` | Runtime in **seconds** (int) | Format with `drtalks_format_duration( $secs )` → `MM:SS` |
| `_drtalks_synced_at` | Unix timestamp of the last sync (int) | — |

#### Outputting every field

Inside the loop, with `$id = get_the_ID();`:

```php
<?php
$id   = get_the_ID();
$meta = drtalks_get_video_meta( $id );
?>
<article class="drtalks-video">

	<!-- Title (post title, not a meta field) -->
	<h2><?php echo esc_html( get_the_title( $id ) ); ?></h2>

	<!-- Player iframe -->
	<?php if ( $meta['embed_url'] ) : ?>
		<div class="drtalks-player">
			<iframe src="<?php echo esc_url( $meta['embed_url'] ); ?>"
			        loading="lazy" allowfullscreen></iframe>
		</div>
	<?php endif; ?>

	<!-- Thumbnail (e.g. for a poster / fallback) -->
	<?php if ( $meta['thumbnail'] ) : ?>
		<img src="<?php echo esc_url( $meta['thumbnail'] ); ?>"
		     alt="<?php echo esc_attr( get_the_title( $id ) ); ?>">
	<?php endif; ?>

	<!-- Duration (raw meta, formatted) -->
	<?php $secs = (int) get_post_meta( $id, '_drtalks_duration', true ); ?>
	<?php if ( $secs > 0 ) : ?>
		<span class="drtalks-duration"><?php echo esc_html( drtalks_format_duration( $secs ) ); ?></span>
	<?php endif; ?>

	<!-- Description (HTML — sanitize with the provided whitelist) -->
	<?php if ( $meta['description'] ) : ?>
		<div class="drtalks-description">
			<?php echo wp_kses( $meta['description'], $meta['allowed_html'] ); ?>
		</div>
	<?php endif; ?>

	<!-- Transcript (HTML) -->
	<?php if ( $meta['transcript'] ) : ?>
		<details class="drtalks-transcript">
			<summary>Transcript</summary>
			<?php echo wp_kses( $meta['transcript'], $meta['allowed_html'] ); ?>
		</details>
	<?php endif; ?>

	<!-- Expert block -->
	<div class="drtalks-expert">
		<?php if ( $meta['expert_photo'] ) : ?>
			<img class="drtalks-expert-photo"
			     src="<?php echo esc_url( $meta['expert_photo'] ); ?>"
			     alt="<?php echo esc_attr( $meta['expert_name'] ); ?>">
		<?php endif; ?>
		<p class="drtalks-expert-name"><?php echo esc_html( $meta['expert_name'] ); ?></p>
		<p class="drtalks-expert-title"><?php echo esc_html( $meta['expert_title'] ); ?></p>
		<p class="drtalks-expert-creds"><?php echo esc_html( $meta['expert_creds'] ); ?></p>
		<?php if ( $meta['expert_bio'] ) : ?>
			<div class="drtalks-expert-bio">
				<?php echo wp_kses( $meta['expert_bio'], $meta['allowed_html'] ); ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- Link back to DrTalks -->
	<?php if ( $meta['drtalks_url'] ) : ?>
		<a class="drtalks-watch" href="<?php echo esc_url( $meta['drtalks_url'] ); ?>"
		   target="_blank" rel="noopener">Watch on DrTalks</a>
	<?php endif; ?>

	<!-- Link to the video's own page on this site -->
	<a href="<?php echo esc_url( get_permalink( $id ) ); ?>">Read more</a>

</article>
```

**Escaping rules:** plain-text fields (names, titles, URLs) go through `esc_html()` / `esc_url()`; the HTML fields (`description`, `transcript`, `expert_bio`) should go through `wp_kses( …, $meta['allowed_html'] )` — never echo them raw.

If you'd rather not hand-build markup, you can mix in the [atomic shortcodes](#atomic-shortcodes) using `$meta['video_slug']`, or just call `drtalks_render_archive_card( $id )` (shown above) to reuse the archive's card layout — which also picks up any `content-archive-card.php` template override you've made.

### Template overrides

Like WooCommerce, the plugin's templates can be overridden from your theme — copy any of the files from the plugin's `templates/` folder into a `drtalks-videos/` folder inside your (child) theme and edit your copy. Resolution order is: **child theme → parent theme → plugin default**, so the plugin keeps working untouched until you provide an override.

Overridable files (relative to `yourtheme/drtalks-videos/`):

| File | What it controls | Applies to |
|---|---|---|
| `single-drtalks_video.php` | Full single-video page wrapper | Classic (non-block) themes |
| `archive-drtalks_video.php` | Full archive page wrapper | Classic (non-block) themes |
| `content-archive.php` | The video page itself: heading, search, filters and results | Classic and block themes |
| `content-archive-card.php` | One video card in the archive / search grid | Everywhere a card appears |
| `content-single-theme.php` | Single-video body, "theme" layout | Everywhere the single body renders |
| `content-single-video.php` | Single-video body, "video" layout | Everywhere the single body renders |
| `partials/expert-bio.php` | Expert bio block | Everywhere the bio renders |
| `partials/cta.php` | The button after the description | Single pages, the block and the shortcode |
| `partials/more-videos.php` | The "More videos" row | Single pages |

The `content-*` and `partials/*` files are shared by the archive, single pages, the shortcode, the Gutenberg block, and AJAX search, so overriding one changes that markup wherever it appears. The two full `*-drtalks_video.php` templates only affect the classic-PHP rendering path.

**Block themes:** you don't need these overrides. Edit the templates directly in **Appearance → Editor (Site Editor)**, or place your own `templates/single-drtalks_video.html` / `templates/archive-drtalks_video.html` in your theme — WordPress uses those over the plugin's registered block templates automatically.

Advanced: the resolved path for any template can be filtered via `drtalks_locate_template` (`apply_filters( 'drtalks_locate_template', $template, $template_name )`).

---

## Troubleshooting

| Symptom | Fix |
|---|---|
| Video URL looks like `?post_type=drtalks_video&p=14` and 404s | Go to `Settings → Permalinks`, pick any structure other than Plain (e.g. `/%postname%/`), click Save |
| An expert shows only the slug, no name or photo | Click **Check now** on the Videos screen |
| A video disappeared from the site | It was unpublished on DrTalks.com, or it is on the **Hidden** tab. An unpublished video returns on its own when it is published again |
| A new video or an edit hasn't arrived | The check runs once a day. Click **Check now** to run it right away |
| The health area, condition or symptom filter is missing from the video page | It shows once the site's videos have health areas, conditions or symptoms on DrTalks.com. They arrive with the daily check. Click **Check now** to bring them in sooner |
| The check never finishes | Open `Tools → Scheduled Actions` and check the `drtalks` group. If actions are stuck in "pending", your server's cron isn't firing. Set up a real cron job hitting `wp-cron.php` |

---

## Install reporting

Only after the site owner opts in, and once the site is connected (`DrTalks_Admin_Page::needs_setup()` is false), `DrTalks_Install_Ping` posts to `{DRTALKS_API_URL}/plugin-installs/ping` with the site URL, plugin version, WordPress and PHP versions and an event: `activate` (first ping), `update` (any of those versions or the site URL changed), `heartbeat` (daily, with the daily check) or `deactivate`. Requests are non-blocking. DrTalks.com lists the results under `Tools → Plugin Installs`.

Opting in: until the `drtalks_videos_share_versions` option is `yes` or `no`, every plugin screen (Videos, Appearance, Help) shows only the Before You Start question, with Share and Skip. Share saves `yes`, Skip saves `no`, and nothing is sent unless it is `yes`. The answer can be changed with the Sharing switch at the bottom of Appearance. Both post to `admin-post.php?action=drtalks_videos_share`.

To turn it off:

```php
add_filter( 'drtalks_videos_send_install_ping', '__return_false' );
```

---

## Uninstall

Deleting the plugin from `Plugins → Installed Plugins` removes the plugin's files only. The plugin has no uninstall cleanup, so the following stay in the database and are picked up again if the plugin is reinstalled:

- All DrTalks video posts on your site
- All plugin settings (archive on/off, expert list, hidden videos, etc.)

To remove the data, open `DrTalks Videos → Help` and click **Remove everything** before deleting the plugin. Deactivating also leaves your data intact.
