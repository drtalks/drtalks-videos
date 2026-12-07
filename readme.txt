=== DrTalks Videos ===
Contributors: drtalkstech
Tags: video, embed, shortcode, block, transcript
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sync and embed DrTalks expert videos on any WordPress site.

== Description ==

DrTalks Videos syncs and embeds videos from the DrTalks catalogue.

Pull individual videos by slug, or auto-sync entire expert libraries on a schedule. Surface them via a public archive page, individual post pages, a block, the `[drtalks_video]` shortcode, or atomic shortcodes you can drop into theme templates.

**Requirements**

* A permalink structure other than **Plain** (Settings → Permalinks). The plugin shows a warning banner if this isn't set; individual video pages return 404s on Plain.
* Background jobs (sync, transcript fetch) run via Action Scheduler, bundled with the plugin. You can monitor them at Tools → Scheduled Actions.

**Chapters & synced transcript**

Videos with chapters and/or captions on DrTalks automatically get a Chapters/Transcript panel next to (or under) the player — tabbed when the video has both. Clicking a chapter or transcript line seeks the video to that timestamp, the currently-playing chapter/line is highlighted and kept in view during playback, and the transcript is searchable (match highlighting with previous/next navigation). Videos without captions fall back to the plain transcript HTML synced from DrTalks.

Both come from the DrTalks API during sync, like all other video data. Chapters are stored directly; captions are fetched from the video's `.vtt` file and parsed into timestamped cues by a background job (`drtalks/fetch_cues`, visible under Tools → Scheduled Actions). Videos synced before this feature pick the data up on their next sync (scheduled, **Sync Now**, or **Update to Latest**). Seeking and playback-position highlighting talk to the embedded player over a small `postMessage` bridge (`assets/player-bridge.js`).

**Admin UI**

The admin page (DrTalks Videos in the sidebar) has three boxes.

1. **Video Archive** — the public archive page is on by default; a "Disable Videos Archive" toggle turns it off. When disabled, you can still embed individual videos via shortcode or block, you just won't have a browse page. When on, the **Archive URL slug** controls the archive permalink (`/videos/`) and individual video URLs (`/videos/{video-slug}/`), and a copy-ready shortcode is shown.
2. **Individual Videos** — search the DrTalks catalogue and add specific videos one at a time. Each added video becomes a post on your site that you can embed via shortcode or block. Removing a video deletes it from your site. Videos that belong to an active expert are managed in box 3 instead.
3. **Expert Auto-Sync** — add up to 5 DrTalks experts. Their videos sync automatically on the schedule you choose (hourly, twice daily, daily, weekly, or manual). Each expert card shows their photo, name, and progress (e.g. "10 of 47 videos synced"), plus **Sync Now** (forces an immediate full sync) and **Remove** (deletes the expert and all their auto-synced videos). Click "Hide" on any auto-synced video to keep it off your site; hidden videos won't be re-added by future syncs. Click "Unhide" to restore.

**Shortcodes**

`[drtalks_video slug="…"]` renders the complete video (player, title, description, transcript, expert bio). Each section can be turned off by setting its attribute to `0`, `false`, or `no`:

* `video` — hides the player and "Watch on DrTalks" button
* `title` — hides the title
* `description` — hides the description
* `transcript` — hides the transcript
* `author` — hides the expert bio

Example — show only the title, description, and author:

`[drtalks_video slug="dr-jane-smith-on-gut-health" video="0" transcript="0"]`

Atomic shortcodes for building custom layouts:

* `[drtalks_video_iframe slug="…"]` — just the video player iframe
* `[drtalks_video_title slug="…" tag="h2" class="hero"]` — title as plain text, optionally wrapped in `h1`–`h6`, `p`, `span`, or `div` with an extra CSS class
* `[drtalks_video_description slug="…"]` — description (HTML)
* `[drtalks_video_transcript slug="…" dropdown="1" label="Show transcript"]` — transcript HTML, optionally inside a collapsible `<details>` block with a custom label
* `[drtalks_expert_name slug="…"]` — expert name (plain text)
* `[drtalks_expert_photo slug="…" class="avatar" alt="…"]` — expert photo `<img>`
* `[drtalks_expert_title slug="…"]` — expert's professional title (plain text)
* `[drtalks_expert_bio slug="…"]` — expert bio with line breaks preserved

A missing video or empty field returns nothing, so they are safe to drop into a template.

**Block**

Search for **DrTalks Video** in the block inserter. Pick a video by slug; the block renders the same content as `[drtalks_video]` with toggleable sections.

**Theme integration**

Each video gets its own page at `/{archive_slug}/{video-slug}/` when the archive is enabled. Each added video is a `drtalks_video` post, so you can query them with `WP_Query`. Use `DrTalks_Post_Type::get_allowed_video_slugs()` to get the slugs that should be publicly visible (selected videos plus active-expert videos, minus hidden ones), and `drtalks_get_video_meta( $post_id )` for a video's metadata.

Like WooCommerce, the plugin's templates can be overridden from your theme: copy any file from the plugin's `templates/` folder into a `drtalks-videos/` folder inside your (child) theme. Resolution order is child theme → parent theme → plugin default. The resolved path can be filtered via `drtalks_locate_template`. Block themes can edit the templates in Appearance → Editor instead.

== External services ==

This plugin connects to services operated by DrTalks. It does not work without them: the videos, transcripts, and expert information it displays all come from DrTalks.

**DrTalks API (account.drtalks.com)**

The plugin requests video and expert data from the DrTalks REST API at `https://account.drtalks.com/wp-json/drtalks/v1` (site owners can point it elsewhere with the `DRTALKS_API_URL` constant).

* What is requested: video search results, individual videos by slug (title, description, embed URL, thumbnail, duration, transcript, chapters, caption-file URL, expert and guest details), expert search results, individual experts by slug, and an expert's video list.
* What is sent: the search terms, video slugs, expert slugs, and page numbers needed for those requests. No account credentials or visitor data are sent. As with any request made by WordPress, the request carries WordPress's default user agent, which includes your site's URL.
* When: when an administrator searches for or adds videos or experts, clicks **Sync Now**, **Fetch Missing Videos**, **Update to Latest**, or **Unhide**, or uses the retry link in a sync-failure notice; on the scheduled background sync you choose (hourly, twice daily, daily, weekly, or manual/never); and in background jobs that fetch a missing transcript. If a page contains a DrTalks Video block for a video that has not been synced to the site yet, the video is fetched from the API the first time that page is rendered.

**Caption files (.vtt)**

For videos with captions, a background job downloads the video's `.vtt` caption file from the URL supplied by the DrTalks API for that video, and stores the parsed, timestamped lines on your site. The request only contains that file URL. It runs after a video is synced and again only if the caption file URL changes.

**Embedded DrTalks player (drtalks.com/embed/videos/)**

Videos are shown in an iframe loaded from the embed URL supplied by the DrTalks API, or `https://drtalks.com/embed/videos/{video-slug}` if none is stored. The iframe is loaded by the visitor's browser when a visitor views a page that contains a video (single video page, shortcode, or block). Loading it sends the visitor's IP address, browser user agent, and the referring page to DrTalks, as with any embedded content. The embedded player page is served by DrTalks and currently also loads DrTalks' own analytics, marketing, and monitoring tools inside the iframe: Google Tag Manager and Google Analytics, Meta Pixel, PostHog, ActiveCampaign, Everflow, Sentry (error monitoring, including session replay), and the DrTalks chat widget. These may set cookies or similar identifiers in the visitor's browser and are covered by the DrTalks privacy policy linked below. If your site uses a cookie consent tool, consider how it should treat embedded DrTalks videos. Video thumbnails and expert photos are likewise loaded by the visitor's browser from the image URLs supplied by the DrTalks API.

DrTalks terms of service: https://drtalks.com/terms-of-service
DrTalks privacy policy: https://drtalks.com/privacy-policy

== Installation ==

1. Upload the plugin folder to `wp-content/plugins/drtalks-videos/`, or install it from Plugins → Add New.
2. Activate via Plugins → Installed Plugins.
3. Go to Settings → Permalinks and click **Save** if the warning banner is visible.
4. Open **DrTalks Videos** from the admin menu.

== Frequently Asked Questions ==

= Video URLs look like `?post_type=drtalks_video&p=14` and return 404 =

Go to Settings → Permalinks, pick any structure other than Plain (e.g. `/%postname%/`), and click Save.

= An expert card shows only the slug, with no name or photo =

Click **Sync Now** on the expert card.

= An expert says "syncing" forever =

Open Tools → Scheduled Actions and check the `drtalks` group. If actions are stuck in "pending", your server's cron isn't firing — click **Sync Now** on the expert card, or set up a real cron job hitting `wp-cron.php`.

= What happens when I uninstall the plugin? =

Deleting the plugin from Plugins → Installed Plugins removes the plugin's files only. Your DrTalks video posts and plugin settings (archive on/off, expert list, hidden videos, etc.) stay in your database, so if you reinstall the plugin they are picked up again. To remove videos from your site, remove them (and any experts) on the DrTalks Videos admin page before deleting the plugin.

== Changelog ==

= 1.2.0 =
* Initial release on WordPress.org.

== Credits ==

This plugin bundles [Action Scheduler](https://actionscheduler.org/) 3.9.3 by Automattic (in `libraries/action-scheduler/`), licensed under the GNU General Public License v3.0 (GPL-3.0). It runs the plugin's background sync and transcript jobs.
