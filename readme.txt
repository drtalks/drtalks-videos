=== DrTalks Videos ===
Contributors: drtalkstech
Tags: video, embed, shortcode, block, transcript
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sync and embed DrTalks expert videos on any WordPress site.

== Description ==

DrTalks Videos syncs and embeds videos from the DrTalks catalogue.

Connect your DrTalks expert profile and your videos stay in sync on their own, or pick individual videos one at a time. Surface them via a public archive page, individual post pages, a block, the `[drtalks_video]` shortcode, or atomic shortcodes you can drop into theme templates.

**Requirements**

* A permalink structure other than **Plain** (Settings → Permalinks). If it isn't set, the Videos screen says so and offers **Switch it for me**; individual video pages return 404s on Plain.
* Background jobs (the daily check, transcript fetch) run via Action Scheduler, bundled with the plugin. You can monitor them at Tools → Scheduled Actions.

**Chapters & synced transcript**

Videos with chapters and/or captions on DrTalks automatically get a Chapters/Transcript panel next to (or under) the player — tabbed when the video has both. Clicking a chapter or transcript line seeks the video to that timestamp, the currently-playing chapter/line is highlighted and kept in view during playback, and the transcript is searchable (match highlighting with previous/next navigation). Videos without captions fall back to the plain transcript HTML synced from DrTalks.

Both come from the DrTalks API during sync, like all other video data. Chapters are stored directly; captions are fetched from the video's `.vtt` file and parsed into timestamped cues by a background job (`drtalks/fetch_cues`, visible under Tools → Scheduled Actions). Videos synced before this feature pick the data up the first time the site checks DrTalks after the plugin is updated. Seeking and playback-position highlighting talk to the embedded player over a small `postMessage` bridge (`assets/player-bridge.js`).

**Admin screens**

DrTalks Videos in the sidebar has three screens.

1. **Videos**: on a new install this opens on **Connect Your DrTalks Profile**: search for your name, pick up to 3 expert profiles, and their videos come over in the background. After that it lists every video on your site with search, a filter by expert and pages. Under each video you can build and copy its shortcode (choosing which parts show), **Hide** it, open it on DrTalks, or give it its own button. **Check now** looks for changes right away. **Add a single video** brings in any one video from DrTalks. The **Hidden** tab holds the videos you've hidden, each with **Bring back**.
2. **Appearance**: turn your video page on or off, set its address and heading, how many videos show per row and per page, and newest or oldest first. Choose Video style (the default) or Blog style for single videos, show or hide the "Watch on DrTalks" link, shorten long descriptions, set your main button and pick an accent color. Changes save as you make them.
3. **Help**: short answers to common questions, the developer docs, and how to reach DrTalks support.

**Staying in sync**

Once a day, and whenever you click **Check now**, the plugin compares your site with DrTalks. New videos are added. Videos that changed on DrTalks (title, description, image, transcript, host or guests) are updated. Videos that were taken down on DrTalks come off your site, and return on their own if they are published again. Titles, images and descriptions always come from DrTalks, so change them there.

**Include guest appearances** (on by default) also shows videos where your expert is a guest on someone else's video. Hiding a video takes its page off your site, keeps it off through future checks, and sends old links to your video page.

**Shortcodes**

`[drtalks_video slug="…"]` renders the complete video (player, title, description, transcript, expert bio). Each section can be turned off by setting its attribute to `0`, `false`, or `no`:

* `video` — hides the player and "Watch on DrTalks" button
* `title` — hides the title
* `description` — hides the description
* `transcript` — hides the transcript
* `author` — hides the expert bio
* `button` — hides the button shown after the description

Example — show only the title, description, and author:

`[drtalks_video slug="dr-jane-smith-on-gut-health" video="0" transcript="0"]`

`[drtalks_videos]` shows a few of your videos in a grid on any page, for example the newest three on your homepage. Attributes: `count` (default 3), `columns` (default 3), `expert` (one connected expert's DrTalks slug), `health_area`, `condition` or `symptom` (one DrTalks slug, to show only those videos), `order` (`newest` or `oldest`), `link` (set to `0` to hide the "All videos" link) and `heading`.

`[drtalks_videos count="3" columns="3" heading="Latest videos"]`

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

Search for **DrTalks Videos Grid** to place a grid of your videos. Its settings match the `[drtalks_videos]` shortcode.

**Your video page**

Visitors can search your videos by title, description and transcript, filter by health area, condition or symptom, change the order, and filter by expert when two or more are connected. Each video page ends with more of your videos and a link back to the full list.

**Your own button and color**

In **Appearance** you can set a main button (text and link) that shows after the description on every video, and an accent color for buttons and links. On the **Videos** screen you can give any single video its own button, or none.

**SEO plugins**

If your site runs Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework, that plugin handles the description and social sharing tags for video pages, and DrTalks Videos adds the video structured data.

**Theme integration**

Each video gets its own page at `/{archive_slug}/{video-slug}/` when the archive is enabled. Each added video is a `drtalks_video` post, so you can query them with `WP_Query`. Use `DrTalks_Post_Type::get_allowed_video_slugs()` to get the slugs that should be publicly visible (selected videos plus active-expert videos, minus hidden ones), and `drtalks_get_video_meta( $post_id )` for a video's metadata.

Like WooCommerce, the plugin's templates can be overridden from your theme: copy any file from the plugin's `templates/` folder into a `drtalks-videos/` folder inside your (child) theme. Resolution order is child theme → parent theme → plugin default. The resolved path can be filtered via `drtalks_locate_template`. Block themes can edit the templates in Appearance → Editor instead.

== External services ==

This plugin connects to services operated by DrTalks. It does not work without them: the videos, transcripts, and expert information it displays all come from DrTalks.

**DrTalks API (account.drtalks.com)**

The plugin requests video and expert data from the DrTalks REST API at `https://account.drtalks.com/wp-json/drtalks/v1` (site owners can point it elsewhere with the `DRTALKS_API_URL` constant).

* What is requested: video search results, individual videos by slug (title, description, embed URL, thumbnail, duration, transcript, chapters, caption-file URL, expert and guest details), expert search results, individual experts by slug, and an expert's video list.
* What is sent: the search terms, video slugs, expert slugs, and page numbers needed for those requests. No account credentials or visitor data are sent. As with any request made by WordPress, the request carries WordPress's default user agent, which includes your site's URL.
* When: when an administrator searches for or adds videos or experts, clicks **Check now** or **Bring back**, or uses the retry link in a failure notice; on the daily background check; and in background jobs that fetch a missing transcript. If a page contains a DrTalks Video block for a video that has not been synced to the site yet, the video is fetched from the API the first time that page is rendered.

**Caption files (.vtt)**

For videos with captions, a background job downloads the video's `.vtt` caption file from the URL supplied by the DrTalks API for that video, and stores the parsed, timestamped lines on your site. The request only contains that file URL. It runs after a video is synced and again only if the caption file URL changes.

**Embedded DrTalks player (drtalks.com/embed/videos/)**

Videos are shown in an iframe loaded from the embed URL supplied by the DrTalks API, or `https://drtalks.com/embed/videos/{video-slug}` if none is stored. The iframe is loaded by the visitor's browser when a visitor views a page that contains a video (single video page, shortcode, or block). Loading it sends the visitor's IP address, browser user agent, and the referring page to DrTalks, as with any embedded content. The embedded player page is served by DrTalks and currently also loads DrTalks' own analytics, marketing, and monitoring tools inside the iframe: Google Tag Manager and Google Analytics, Meta Pixel, PostHog, ActiveCampaign, Everflow, Sentry (error monitoring, including session replay), and the DrTalks chat widget. These may set cookies or similar identifiers in the visitor's browser and are covered by the DrTalks privacy policy linked below. If your site uses a cookie consent tool, consider how it should treat embedded DrTalks videos. Video thumbnails and expert photos are likewise loaded by the visitor's browser from the image URLs supplied by the DrTalks API.

DrTalks terms of service: https://drtalks.com/terms-of-service
DrTalks privacy policy: https://drtalks.com/privacy-policy

== Installation ==

1. Upload the plugin folder to `wp-content/plugins/drtalks-videos/`, or install it from Plugins → Add New.
2. Activate via Plugins → Installed Plugins.
3. You land on **Connect Your DrTalks Profile**. Search for your name, pick your profile and save.
4. If the Videos screen says your site uses plain links, click **Switch it for me**.

== Frequently Asked Questions ==

= Video URLs look like `?post_type=drtalks_video&p=14` and return 404 =

Go to Settings → Permalinks, pick any structure other than Plain (e.g. `/%postname%/`), and click Save.

= My newest video is missing, or an edit hasn't shown up =

New videos and changes arrive within a day. To get them right away, open the Videos screen and click **Check now**.

= A video disappeared from my site =

It was taken down on DrTalks, so it came off your site too. If it is published again, it returns on its own. Also look on the **Hidden** tab of the Videos screen, in case it was hidden there.

= The health area, condition or symptom filter isn't on my video page =

It shows once your videos have health areas, conditions or symptoms on DrTalks. They arrive with the daily check. Click **Check now** on the Videos screen to bring them in sooner.

= The check never finishes =

Open Tools → Scheduled Actions and check the `drtalks` group. If actions are stuck in "pending", your server's cron isn't firing. Set up a real cron job hitting `wp-cron.php`.

= What happens when I uninstall the plugin? =

Deleting the plugin from Plugins → Installed Plugins removes the plugin's files only. Your DrTalks video posts and plugin settings (archive on/off, expert list, hidden videos, etc.) stay in your database, so if you reinstall the plugin they are picked up again. To remove videos from your site, remove them (and any experts) on the DrTalks Videos admin page before deleting the plugin.

== Changelog ==

= 1.3.0 =
* New: admin screens for Videos, Appearance and Help replace the single settings page. New installs start on Connect Your DrTalks Profile.
* New: Settings and Help links on the Plugins screen, a reminder to connect your profile, and a one-time note for Divi sites.
* New: choose whether to include videos where your expert is a guest.
* New: shortcode builders on the Videos screen, for a single video and for a grid of videos.
* New: your own button after each video's description, set once in Appearance or per video on the Videos screen.
* New: accent color setting for buttons and links, including links in video descriptions.
* New: option to shorten long descriptions with a "Show more" link. The full text stays on the page.
* New: DrTalks Videos Grid block and `[drtalks_videos]` shortcode to show a few videos on any page, optionally only one expert's or one health area, condition or symptom.
* New: on your video page, filter by health area, condition or symptom, in one dropdown you can type in.
* New: on your video page, filter by expert (when two or more are connected) and switch between newest and oldest first. The address keeps your search, so links and the back button work.
* New: each video page shows the publish date and length, "More videos" and a link back to all videos.
* Changed: syncing is now one daily check plus a Check now button. It adds new videos, updates the ones that changed, and takes down videos that were unpublished on DrTalks. The sync schedule setting is gone.
* Changed: videos are ordered by their DrTalks publish date, newest first unless you choose oldest first.
* Changed: hiding a video takes its page off your site and sends old links to your video page.
* Changed: you can connect up to 3 experts (was 5). Sites that already have more keep them.
* Changed: search on your video page now looks at descriptions and transcripts as well as titles.
* Changed: Video style (player and transcript side by side) is now the default layout for new sites. Sites already running the plugin keep the layout they have.
* Changed: in Video style the transcript uses the full height of the screen. In Blog style the title comes before the player.
* Changed: "Watch on DrTalks" is now a text link.
* Changed: works alongside Yoast SEO, Rank Math, All in One SEO, SEOPress and The SEO Framework without printing duplicate tags.
* Fixed: search on your video page stopped working on sites with a page cache.
* Fixed: videos longer than an hour show their length as 1:15:03.
* Fixed: keyboard and screen reader improvements in the transcript and chapters panel.

= 1.2.0 =
* Initial release on WordPress.org.

== Credits ==

This plugin bundles [Action Scheduler](https://actionscheduler.org/) 3.9.3 by Automattic (in `libraries/action-scheduler/`), licensed under the GNU General Public License v3.0 (GPL-3.0). It runs the plugin's background sync and transcript jobs.
