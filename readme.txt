=== DrTalks Videos ===
Contributors: drtalkstech
Tags: video, embed, shortcode, block, transcript
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.3.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your DrTalks videos on your own site. Connect your expert profile once and every video gets its own page, with transcript, and stays in sync.

== Description ==

DrTalks Videos puts your DrTalks videos on your own WordPress site. Connect your DrTalks expert profile once, and every video you publish on DrTalks gets its own page on your site, with the player, description, transcript and your bio. New videos show up on their own.

It is made for experts on [DrTalks](https://drtalks.com) and the people who look after their websites. There is no account to create and no key to enter. You search for your profile by name and pick it.

**What you get**

* A video page that lists all your videos. Visitors can search it and filter by health area, condition, symptom and expert.
* A page for every video, with the player, description, a searchable transcript, chapters, your bio and your guests.
* Updates without any work. The plugin checks DrTalks once a day, adds new videos, updates the ones that changed, and takes down any that were unpublished.
* Your own button under each video, for a booking page, newsletter or shop, and your own accent color.
* A block and shortcodes to place one video, or a grid of videos, on any page. A shortcode builder writes them for you.
* Video structured data on every video page, transcript included, so search engines can read it. It works alongside the popular SEO plugins.
* Works with classic and block themes.

**How it works**

1. Install and activate the plugin. You land on **Connect Your DrTalks Profile**.
2. Search for your name and pick your profile. You can connect up to 3 profiles.
3. Your videos come over in the background, and your video page is live.

Don't have a profile to connect, or only want a few videos? Skip that step and use **Add a single video** to bring in any video on DrTalks.

**The admin screens**

DrTalks Videos in the sidebar has three screens.

1. **Videos**: every video on your site, with search, a filter by expert and pages. Under each video you can build and copy its shortcode, **Hide** it, open it on DrTalks, or give it its own button. **Check now** looks for changes right away. **Grid shortcode** builds a shortcode for a grid of videos. The **Hidden** tab holds the videos you've hidden, each with **Bring back**.
2. **Appearance**: turn your video page on or off, set its address and heading, how many videos show per row and per page, and newest or oldest first. Choose Video style (the default) or Blog style for single videos, show or hide the names under the title and the "Watch on DrTalks" link, shorten long descriptions, set your main button and pick an accent color. Changes save as you make them.
3. **Help**: short answers to common questions, the developer docs, and how to reach DrTalks support.

**Staying in sync**

Once a day, and whenever you click **Check now**, the plugin compares your site with DrTalks. New videos are added. Videos that changed on DrTalks (title, description, image, transcript, host or guests) are updated. Videos that were taken down on DrTalks come off your site, and return on their own if they are published again. Titles, images and descriptions always come from DrTalks, so change them there.

**Include guest appearances** (on by default) also shows videos where your expert is a guest on someone else's video. Hiding a video takes its page off your site, keeps it off through future checks, and sends old links to your video page.

**Transcript and chapters**

Videos that have chapters or captions on DrTalks get a Chapters and Transcript panel beside or under the player. Clicking a chapter or a transcript line jumps the video to that moment, the line being spoken is highlighted as the video plays, and visitors can search the transcript. Videos without captions show the plain transcript instead.

**Your own button and color**

In **Appearance** you can set a main button (text and link) that shows after the description on every video, and an accent color for buttons and links. On the **Videos** screen you can give any single video its own button, or none.

**Blocks**

Search for **DrTalks Video** in the block inserter to place one video, with a switch for each part of it. Search for **DrTalks Videos Grid** to place a grid of your videos.

**Shortcodes**

The quickest way to get a shortcode is the builder on the Videos screen. You can also write them by hand.

`[drtalks_video slug="…"]` shows one complete video. Turn a part off by setting its attribute to `0`, `false` or `no`:

* `video`: the player and the "Watch on DrTalks" link
* `title`: the title
* `description`: the description
* `button`: the button shown after the description
* `transcript`: the transcript
* `author`: the expert bio
* `guests`: the guest bios

For example, this shows a video without its transcript or guests:

`[drtalks_video slug="dr-jane-smith-on-gut-health" transcript="0" guests="0"]`

`[drtalks_videos]` shows a few of your videos in a grid, for example the newest three on your homepage. Attributes: `count` (default 3, up to 24), `columns` (default 3, up to 6), `expert` (one connected expert's DrTalks slug), `health_area`, `condition` or `symptom` (one DrTalks slug, to show only those videos), `order` (`newest` or `oldest`), `link` (set to `0` to hide the "All videos" link) and `heading`.

`[drtalks_videos count="3" columns="3" heading="Latest videos"]`

Single-purpose shortcodes for building your own layout:

* `[drtalks_video_iframe slug="…"]`: just the player
* `[drtalks_video_title slug="…" tag="h2" class="hero"]`: the title as plain text, optionally wrapped in `h1` to `h6`, `p`, `span` or `div` with a CSS class
* `[drtalks_video_description slug="…"]`: the description
* `[drtalks_video_transcript slug="…" dropdown="1" label="Show transcript"]`: the transcript, optionally inside a collapsible block with your own label
* `[drtalks_expert_name slug="…"]`: the expert's name
* `[drtalks_expert_photo slug="…" class="avatar" alt="…"]`: the expert's photo
* `[drtalks_expert_title slug="…"]`: the expert's professional title
* `[drtalks_expert_bio slug="…"]`: the expert's bio
* `[drtalks_guests slug="…"]`: the guest bios

A missing video or an empty field prints nothing, so these are safe to use in a template.

**SEO plugins**

If your site runs Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework, that plugin handles the description and social sharing tags for video pages, and DrTalks Videos adds the video structured data.

**For developers**

Each video is a `drtalks_video` post with its own page at `/{video-page-address}/{video-slug}/`, so you can query videos with `WP_Query`. Use `DrTalks_Post_Type::get_allowed_video_slugs()` to get the slugs that should be publicly visible (selected videos plus connected experts' videos, minus hidden ones), and `drtalks_get_video_meta( $post_id )` for a video's details.

The plugin's templates can be overridden from your theme. Copy any file from the plugin's `templates/` folder into a `drtalks-videos/` folder inside your theme or child theme. The child theme is checked first, then the parent theme, then the plugin. The resolved path can be filtered with `drtalks_locate_template`. Block themes can edit the templates in Appearance → Editor instead.

Background jobs (the daily check and transcript downloads) run on Action Scheduler, which is bundled with the plugin. You can see them under Tools → Scheduled Actions, in the `drtalks` group. The full developer docs are inside the plugin, on the Help screen.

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

**Install reporting (account.drtalks.com)**

Only if the site owner agrees, the plugin tells DrTalks which sites run it, so DrTalks knows which versions are in use and can support them. The plugin's first screen asks, with Share and Skip. Nothing is sent unless Share is chosen, and it can be turned off at any time with the "Share plugin and site version with DrTalks" switch under DrTalks Videos → Appearance.

* What is sent: your site's address, the plugin version, the WordPress and PHP versions, and whether the plugin was just connected, updated, checked in or deactivated. No account credentials, content or visitor data are sent.
* Where: `https://account.drtalks.com/wp-json/drtalks/v1/plugin-installs/ping` (or the `DRTALKS_API_URL` you set).
* When: once sharing is on and a profile is connected, right away, after the plugin, WordPress or PHP is updated, once a day with the daily check, and when the plugin is deactivated.

DrTalks terms of service: https://drtalks.com/terms-of-service
DrTalks privacy policy: https://drtalks.com/privacy-policy

== Installation ==

1. In your WordPress admin, go to Plugins → Add New, search for **DrTalks Videos**, and click **Install Now**. Or upload the plugin folder to `wp-content/plugins/drtalks-videos/`.
2. Click **Activate**. You land on **Connect Your DrTalks Profile**.
3. Search for your name, pick your profile and save. Your videos come over in the background.
4. If the Videos screen says your site uses plain links, click **Switch it for me**.

== Frequently Asked Questions ==

= Do I need a DrTalks account or an API key? =

No. There is nothing to log in to and no key to enter. You search for your expert profile by name and pick it. The profile has to be published on DrTalks to show up in the search.

= Can I show videos from other experts? =

Yes. You can connect up to 3 expert profiles, and **Add a single video** on the Videos screen brings in any one video from any DrTalks expert.

= Can I change a video's title, image or description on my site? =

Not on your site. They come from DrTalks, so change them there. Your site follows within a day, or right away if you click **Check now** on the Videos screen.

= Can I keep one of my videos off my site? =

Yes. Click **Hide** under it on the Videos screen. It stays off until you bring it back from the **Hidden** tab.

= Where are the videos hosted? =

On DrTalks. They play in the DrTalks player, and thumbnails and photos load from DrTalks too, so nothing is added to your media library. See the External services section for what that means for your visitors.

= Does it work with my theme? =

It works with classic and block themes. On Divi, the plugin asks you to clear Divi's saved styles once after you activate it, so your video pages look right.

= A video page shows "not found" =

Your site is using plain links. Open the Videos screen and click **Switch it for me**. Or go to Settings → Permalinks, pick any structure other than Plain, and click Save.

= My newest video is missing, or an edit hasn't shown up =

New videos and changes arrive within a day. To get them right away, open the Videos screen and click **Check now**.

= A video disappeared from my site =

It was taken down on DrTalks, so it came off your site too. If it is published again, it returns on its own. Also look on the **Hidden** tab of the Videos screen, in case it was hidden there.

= The health area, condition or symptom filter isn't on my video page =

It shows once your videos have health areas, conditions or symptoms on DrTalks. They arrive with the daily check. Click **Check now** on the Videos screen to bring them in sooner.

= The check never finishes =

Open Tools → Scheduled Actions and check the `drtalks` group. If actions are stuck in "pending", your server's cron isn't firing. Set up a real cron job hitting `wp-cron.php`.

= What happens when I uninstall the plugin? =

Deleting the plugin removes its files only. Your video posts and settings stay in your database, so they are picked up again if you reinstall. To take everything off your site for good, open DrTalks Videos → Help and click **Remove everything** before you delete the plugin. It deletes the video posts and clears the settings. Your videos on DrTalks are not touched.

== Changelog ==

= 1.3.3 =
* Changed: sharing your plugin and site version with DrTalks is now off until you agree. The plugin's first screen asks, with Share and Skip, and a Sharing switch under Appearance lets you change it later. Nothing is sent until you choose Share.

= 1.3.2 =
* New: once a profile is connected, the plugin tells DrTalks which version this site runs (site address, plugin, WordPress and PHP versions). See External services.
* Security: the optional debug log (off unless DRTALKS_DEBUG is set) now records an admin request only after its nonce and the administrator capability have been checked.

= 1.3.1 =
* Changed: while a newly connected profile is syncing, its videos show on your site and on the Videos screen as they arrive, instead of all at once at the end.
* Changed: the DrTalks Videos menu now sits below Settings, with other plugins.
* Changed: updated the bundled Action Scheduler library to 4.2.0. The plugin now needs WordPress 6.9 or newer.
* Changed: the optional debug log moved to a protected folder in your uploads directory. The old log file in wp-content is removed when you update.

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
* New: Remove everything on the Help screen deletes the plugin's videos and settings from your site, to start over or before you delete the plugin.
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

== Upgrade Notice ==

= 1.3.3 =
Asks before sharing your plugin and site version with DrTalks. Nothing is sent unless you choose Share.

= 1.3.1 =
Needs WordPress 6.9 or newer. Videos from a newly connected profile now show on your site as they sync.

= 1.3.0 =
New admin screens, a redesigned video page, and one daily check in place of the sync schedule. After updating, your site downloads its videos again once, in the background.

== Credits ==

This plugin bundles [Action Scheduler](https://actionscheduler.org/) 4.2.0 by Automattic (in `libraries/action-scheduler/`), licensed under the GNU General Public License v3.0 (GPL-3.0). It runs the plugin's background sync and transcript jobs.
