=== Add as Preferred Source Button, Popup & Analytics for Google (SEO & AI Overviews) ===
Contributors: opace
Tags: seo, preferred-sources, ai-search, top-stories, button
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let readers add you as a preferred source on Google in one click. SEO button and popup for AI Overviews, Discover and Top Stories visibility.

== Description ==

When a reader chooses to add your site as a preferred source on Google, Google shows them more of your journalism and pages in Top Stories, Google Discover, AI Overviews and AI Mode answers — an SEO signal your audience controls, and one of the few direct ways to influence how often you appear in Google's AI results. Google reports that readers who prefer a source click through roughly twice as often. In August 2026 Google released an official one-click popup button so readers can opt in without leaving your page — this Google Preferred Sources WordPress plugin puts that button everywhere it needs to be, and helps you convert.

= The official preferred source button, as a one-click popup =

* **Official popup, not a redirect.** Uses Google's official JavaScript button so readers add you as a preferred source in seconds, on-page. If the script is blocked or fails, every button automatically falls back to Google's direct preferences link — no dead clicks.
* **Every placement.** Gutenberg block, shortcode, classic widget, floating banner (top or bottom), and automatic placement after your first H2, at the end of content, or in the footer.
* **Smart placement (auto-optimise).** Let the plugin choose one spot per pageview — after the first H2, mid-content, after your longest early paragraph, at the end of content, or the floating banner — then learn from your own aggregated click stats and serve the best-performing spot most of the time. No visitor tracking, no external service.
* **Conversion triggers.** Show the banner immediately, at a scroll depth, after a time delay, or on exit intent. Target returning visitors only. The banner stays hidden for a configurable period after a click or dismissal.

= SEO visibility in AI Overviews, Discover and Top Stories =

Preferred Sources is a per-reader personalisation signal: readers who add you see more of your content across Google Search surfaces, including Top Stories, Google Discover and — since mid-2026 — AI Overviews and AI Mode answers. The button itself does not boost your rankings; it invites your loyal readers to opt in, and Google does the rest for that reader. You must still publish fresh, relevant content.

= Honest analytics, eligibility checking and GDPR mode =

* **Honest analytics.** Impressions, clicks and CTR over 30 or 90 days, plus a per-placement performance table, stored anonymously and aggregated in your own database — no per-visitor tracking. Optional GA4 dataLayer/gtag event on every click. Google's SDK does not confirm completed additions, so we label everything as clicks — no inflated "conversion" claims.
* **Eligibility checker.** Preferred Sources only works for domains and subdomains — not subdirectories. The plugin checks your address on activation, warns you before you waste time, and links you straight to Google's tool to confirm your site is recognised.
* **GDPR two-click mode.** Optionally ask readers before any Google script loads. Nothing is requested from Google until they agree; decliners get the direct link instead.
* **Built for agencies.** Multisite network defaults with optional locking, and a white-label filter to rebrand the admin.
* Theme (light/dark/auto) and language options mapping to Google's own button settings.

= How it works =

When a button or banner is shown, the plugin loads Google's official script (news.google.com) on that page only. Clicking opens Google's own popup. The plugin adds no other third-party requests and loads no analytics scripts.

= External services =

This plugin loads Google's official Preferred Sources script, publisher.js, from news.google.com on pages where a button or banner renders, so that Google's popup can open on-page. The plugin itself sends no personal data to Google; when a reader's browser requests that script, Google may process their IP address and browser data under [Google's Terms of Service](https://policies.google.com/terms) and [Privacy Policy](https://policies.google.com/privacy). The deeplink fallback and eligibility checker link to google.com/preferences/source but make no automatic requests. Enable the GDPR two-click mode to require reader consent before any request to Google.

**A note on rankings:** adding a preferred source is a per-reader personalisation. The button itself does not boost your rankings — it invites your loyal readers to opt in.

= More free Preferred Sources tools by Opace =

* [Google Preferred Source eligibility checker](https://opace.agency/add-as-preferred-source-button-for-google/button-checker/) — test any domain before you install anything.
* [Preferred Source button & code generator](https://opace.agency/add-as-preferred-source-button-for-google/button-generator/) — copy-paste snippets for other platforms and page builders.
* [Plugin home and documentation](https://opace.agency/add-as-preferred-source-button-for-google/)

Built and maintained by [Opace](https://opace.agency/), a UK digital agency in Birmingham. We use this plugin on our own site and on client sites, and we answer support threads. This plugin is independently developed by Opace Digital Agency and is not affiliated with, endorsed by or sponsored by Google.

== Installation ==

1. In your WordPress admin, go to Plugins → Add New, search for "add as preferred source", then install and activate the plugin (or upload the ZIP via Plugins → Add New → Upload Plugin).
2. Follow the 2-minute setup wizard: it checks your eligibility (domains and subdomains only), lets you pick a button style, and turns on your first placements.
3. Fine-tune under Preferred Source → Settings: placement (or Smart auto-optimise), design, banner triggers, analytics and GDPR consent mode.
4. Watch impressions, clicks and click-through rate under Preferred Source → Analytics, and use the Help & shortcodes screen for the block, shortcode and page-builder reference.

== Frequently Asked Questions ==

= How do I add my site as a preferred source on Google? =
Your readers do it, not you: each reader chooses to add your site as a preferred source in their own Google settings. This plugin gives them a one-click popup button on your pages — Google's official button — so they can opt in without leaving your site. You place the button with the Gutenberg block, shortcode, widget, floating banner or auto-placement.

= Is my site eligible for Google Preferred Sources? =
Google supports domain-level (example.com) and subdomain-level (news.example.com) sites only. Subdirectory sites (example.com/blog) are not eligible. Your site must also already appear in Google's source preferences tool — the plugin links you there to check, because Google offers no automated way to verify it.

= Does Preferred Sources affect AI Overviews? =
Yes. Since mid-2026, a reader's preferred sources also influence AI Overviews and AI Mode answers, alongside Top Stories and Google Discover — for that reader. It is one of the few direct ways your audience can tell Google's AI surfaces to show more of your site.

= Does clicking the button improve my rankings? =
Not directly. Preferred Sources is a per-user personalisation: readers who add you see more of your content in Top Stories, Discover and AI Overviews. You must still publish fresh, relevant content.

= Which placements convert best? =
Ask right after you have delivered value. In practice that means: after your strongest early section (the "after first H2" and "after longest early paragraph" placements), at the end of the article when a reader has just finished something useful, and the footer for loyal readers who scroll everywhere. The floating banner with a scroll-depth trigger catches engaged readers without interrupting cold ones. If you would rather not guess, enable Smart placement (auto-optimise) and let your own click-through data decide.

= How does Smart placement choose where the button goes? =
It rotates five candidates — after the first H2, mid-content (the paragraph closest to the halfway point by word count, skipping quotes, tables, code and images), after the longest paragraph in the first 60% of the article, end of content, and the floating banner. Rotation is even until each candidate has around 200 impressions, then the best click-through rate wins 9 pageviews in 10, with 1 in 10 kept for exploration. Everything is computed from the plugin's own anonymous aggregate stats; clicks are counted on the trigger, never confirmed additions. Posts with fewer than six paragraphs fall back to end of content. With full-page caching, one variant is pinned per cached page until the cache expires — acceptable sampling, since rotation is seeded per post and per week.

= What is the shortcode? =
`[preferred_source_popup]` is the canonical shortcode; `[preferred_source_button]` and `[psp_button]` are aliases. All three accept the same attributes: `style` (google-native, google-colours, neutral), `label` (up to 40 characters), `theme` (light, dark, auto), `lang` (ISO code) and `align` (none, left, center, right) — empty attributes inherit your saved settings. The full reference with examples, including page-builder modules for Divi, Elementor and Beaver Builder, is on the plugin's Help & shortcodes screen.

= Does this plugin load anything from Google? =
Yes — that is its job. On pages where a button or banner appears, it loads Google's official script from news.google.com so the popup works. Enable the GDPR two-click mode if you need reader consent first; in that mode nothing is requested from Google until the reader agrees.

= Are the analytics real conversions? =
No, and no plugin can offer that: Google's SDK provides no signal that a reader completed the popup. We count impressions and clicks on the trigger, clearly labelled as such.

= What happens if a reader blocks Google's script? =
The button automatically falls back to Google's direct preferences link (google.com/preferences/source), which opens in a new tab. With JavaScript disabled, a plain link is shown.

= Can I use my own button design? =
Choose the Neutral preset and restyle `.psp-btn` in CSS, or filter the whole markup with `add_as_preferred_source_render_button_html`. Developers also get `add_as_preferred_source_render_banner_html` (banner markup), `add_as_preferred_source_settings` (runtime settings), `add_as_preferred_source_deeplink_url` (fallback link), `add_as_preferred_source_sdk_src` (script URL) and `add_as_preferred_source_event_placements` (analytics placements) — each documented with examples on the Help & shortcodes screen.

= How do I white-label the admin for clients? =
Use the `add_as_preferred_source_white_label` filter:
`add_filter( 'add_as_preferred_source_white_label', function( $b ) { $b['menu_label'] = 'Reader Loyalty'; $b['hide_credits'] = true; return $b; } );`

= Does it work with caching plugins? =
Yes. Buttons render server-side into the cached page; triggers, suppression and analytics run client-side, and the analytics endpoint recovers automatically from stale security tokens on cached pages.

= Why does the plugin load Google's script instead of bundling it? =
Google requires the Preferred Sources button to run from their hosted publisher.js — the popup is served and updated by Google and cannot be bundled or self-hosted. The plugin loads it only on pages where a button or banner renders, sends no data of its own, and always offers the no-script deeplink fallback.

= Can my consent plugin block the Google script instead? =
Yes. The script tag always carries a `data-psp-sdk="1"` attribute so consent management plugins can target and block it until consent is given, as an alternative to the built-in two-click mode.

= Is this plugin affiliated with Google? =
No. It integrates Google's publicly documented Preferred Sources button. It is independently developed by Opace Digital Agency and is not affiliated with, endorsed by or sponsored by Google. Google is a trademark of Google LLC.

== Screenshots ==

1. Settings — Placement tab: Smart placement (auto-optimise), automatic placement, floating banner and targeting cards.
2. Settings — Design tab: the three button styles with live preview and banner copy.
3. The Gutenberg block in the editor with style, label and theme controls.
4. The floating banner with the Google-colours button on a live article.
5. Google's official popup open on-page after a reader clicks the button.
6. Analytics dashboard: impressions, button clicks and click-through rate over 30/90 days, honestly labelled.
7. Smart placement report: per-placement performance table with the current winner highlighted.
8. The eligibility checker and the Help & shortcodes screen with the full reference.

== Changelog ==

= 1.1.0 =
* New: Smart placement (auto-optimise) — rotates five placement candidates per pageview, then serves the best click-through rate from your own aggregate stats (epsilon-greedy, no visitor tracking).
* New: content-aware mid-content and "after the longest early paragraph" insertion points.
* New: per-placement performance table and current-winner line on the Analytics screen.
* New: Help & shortcodes admin page — full shortcode/block/widget reference, page-builder guide, developer filter reference and troubleshooting.
* Improved: redesigned settings screens — section cards, toggle switches, pill choices and refreshed tabs.

= 1.0.0 =
* Initial release: official SDK popup with deeplink fallback, block, shortcode, widget, floating banner, auto-placement, CRO triggers, click analytics with GA4 event, eligibility checker, GDPR two-click mode, multisite and white-label support.

== Upgrade Notice ==

= 1.1.0 =
Adds Smart placement (auto-optimise), a per-placement analytics table, a Help & shortcodes page and a redesigned settings interface.

= 1.0.0 =
First release.
