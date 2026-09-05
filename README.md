# Opace Preferred Source Button & Analytics for Google: WordPress Plugin

![Opace Preferred Source Button & Analytics for Google banner](.wordpress-org/banner-1544x500.png)

_Opace Preferred Source Button & Analytics for Google: a named WordPress tool for SEO and AI Overviews._

Add a Google Preferred Sources button to WordPress with controlled placements, a direct-link fallback and aggregate click analytics.

**Status:** approved and published on WordPress.org at [wordpress.org/plugins/opace-preferred-source-button-for-google](https://wordpress.org/plugins/opace-preferred-source-button-for-google/). Current release: v1.1.5.

**Check a live implementation:** [Install the free Preferred Source Checker for Chrome](https://chromewebstore.google.com/detail/add-as-preferred-source-b/dnifhlampnjpfigeniaoihblbdegijgp) to audit eligibility, the publisher SDK, button rendering and the fallback link on the page you are viewing.

## What the Preferred Sources button changes in Google

The button gives a reader a direct route to choose your domain as a Preferred Source in Google. For that reader, Google says fresh and relevant content from selected sources is more likely to appear in **Top Stories** and may receive a Preferred Sources badge in **AI Mode** and **AI Overviews**. Google also reports that people who select a source are about twice as likely to click through to it.

This is a reader-level preference, not a site-wide ranking factor or a promise of rankings, traffic, inclusion or AI citations. The SEO value is a clearer opt-in journey back to your publication: you make Google's preference control visible at the moment a reader already values your content, while Google still applies freshness, relevance, prominence and authoritativeness signals.

[Read Google's publisher guidance](https://developers.google.com/search/docs/appearance/preferred-sources) · [See Google's click-through finding](https://blog.google/products-and-platforms/products/search/preferred-sources-language-expansion/) · [Open Google's source preferences tool](https://www.google.com/preferences/source)

## Google Preferred Sources WordPress Plugin

Google Preferred Sources lets a reader tell Google which publications they want to see more often. This WordPress plugin puts that reader choice on the page as an honest, practical next step: it does not alter general rankings, guarantee an AI Overview appearance or confirm that a reader finished Google's flow.

## Add as Preferred Source with a Preferred Source Button

Use a **Preferred Source Button** to give a reader a direct route to add your domain as a Preferred Source in Google. Show it in the article, footer, a widget area or a floating banner. Where Google's hosted script cannot load, custom presets open the direct source-preferences link instead.

![WordPress Gutenberg editor showing a Preferred Source Button in the article canvas and its block settings](assets/screenshots/preferred-source-block-editor.png)

_A real Gutenberg block with the Google-colours button visible in context, rather than an empty editor canvas._

## Preferred Source Button features, placement and controls

Google's documented Preferred Sources flow lets readers choose sources they want to see more often in relevant Google surfaces. This plugin places Google's hosted popup button on a WordPress site. Custom button presets can use Google's direct preferences link when the script cannot load; the native style includes a no-JavaScript fallback.

| Feature                 | Verified behaviour                                                                                                                                                                                |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Button and fallback     | Uses Google's hosted `publisher.js` popup flow. Custom presets use a direct preferences-link fallback; the native style includes a no-JavaScript fallback.                                        |
| Placement               | Gutenberg block, `[opace_preferred_source]`, `[opace_preferred_source_button]` and `[opsrc_button]` shortcodes, classic widget, floating banner, footer, after the first H2 and end-of-content placement. |
| Smart placement         | Rotates five supported positions while learning, then favours the highest measured click-through rate with continued exploration. It measures clicks, not completed additions.                    |
| Analytics               | Anonymous aggregate impressions, clicks and click-through rate over 30 or 90 days; optional GA4/dataLayer click event.                                                                            |
| Consent and eligibility | Optional two-click consent before the Google script loads, plus domain, subdomain and local-address guidance.                                                                                     |
| Agency controls         | Network activation-safe defaults, per-site settings, optional network settings locking and documented white-label filters.                                                                        |

## Why this WordPress plugin is different

This is a complete publishing and conversion toolkit, not just a deeplink. Current WordPress.org options range from simple banners and deeplinks to plugins with standard, custom and badge-based Google implementations. Opace does not claim that every alternative lacks every feature; its documented focus is adaptive placement, campaign controls, measured click engagement and agency administration.

- **Official popup with automatic fallback:** Google's hosted SDK where it can render, backed by a direct preferences link when it cannot.
- **Five-position Smart placement:** rotates supported content-aware positions, learns from measured click-through rate, then favours the strongest placement while continuing limited exploration.
- **Conversion triggers:** immediate, scroll-depth, time-on-page, exit-intent and returning-visitor targeting, with post-click and post-dismiss suppression.
- **Honest analytics:** anonymous impressions, clicks and click-through rate for 30 or 90 days, plus optional GA4/dataLayer click events. These are labelled as clicks, never confirmed Google additions.
- **Eligibility guidance:** warns about localhost, staging, IP addresses and the subdirectory trap before a publisher mistakes a technical preview for Google eligibility.
- **Agency and multisite controls:** network defaults, optional locking, per-site overrides and a documented white-label filter.
- **Consent choice:** optional GDPR two-click mode defers Google's script until the reader agrees.
- **Full placement toolkit:** Gutenberg block, three shortcode names, classic widget, automatic article positions and floating banner.
- **Release discipline:** a clean official Plugin Check result, setup wizard, in-product help and agency-backed support.

The distinction is the verified combination and the explicit measurement limits. Choose the implementation and privacy model that suit your publication.

## Installation

### Quick start

1. In your WordPress admin, go to **Plugins → Add New**, search for "Opace Preferred Source" and click **Install Now**, or upload the release ZIP at **Plugins → Add New → Upload Plugin**.
2. Activate the plugin and complete the setup wizard.
3. Choose a placement under **Preferred Source → Settings**, or insert the **Preferred Source Button** block.
4. Review impressions, clicks and click-through rate under **Preferred Source → Analytics**.

The setup wizard can analyse the format of the current site address, but it cannot verify that Google recognises the site. Google supports domains and subdomains, not subdirectories.

## Usage and developer hooks

The canonical shortcode is `[opace_preferred_source]`. `[opace_preferred_source_button]` and `[opsrc_button]` are supported aliases. All accept `style`, `label`, `theme`, `lang` and `align`; empty values inherit saved settings.

Documented filters include:

- `opsrc_render_button_html`
- `opsrc_render_banner_html`
- `opsrc_white_label`
- `opsrc_deeplink_url`
- `opsrc_settings`
- `opsrc_sdk_src`
- `opsrc_event_placements`

Use **Preferred Source → Help & shortcodes** in WordPress for examples, page-builder guidance and each filter's parameters.

For agency and multisite deployments, network administrators can set shared defaults from **Preferred Source: Network defaults**. Each site keeps its own settings unless the network administrator enables locking; network activation remains safe and the white-label filter can remove Opace branding from the admin footer.

## Screenshots

![WordPress Preferred Source settings placement tab with Smart placement and automatic placement controls](assets/screenshots/preferred-source-settings-placement.png)

_Placement settings with Smart placement, automatic placement and supported insertion positions._

![WordPress Preferred Source design tab with Google-colours button preview and label controls](assets/screenshots/preferred-source-settings-design.png)

_Design settings with button style, live preview, label and theme controls._

![WordPress Preferred Source triggers tab with banner timing and audience controls](assets/screenshots/preferred-source-settings-triggers.png)

_Banner trigger settings for immediate, scroll-depth and delayed display, plus audience frequency controls._

![WordPress Preferred Source advanced tab with consent and language settings](assets/screenshots/preferred-source-settings-advanced-eligibility.png)

_Advanced settings with normal or GDPR two-click consent and Google button language options._

![WordPress Preferred Source analytics dashboard with impressions, button clicks and click-through rate](assets/screenshots/preferred-source-analytics-dashboard.png)

_Analytics dashboard showing aggregate impressions, button clicks and click-through rate; these are trigger metrics, never confirmed additions._

![WordPress article page with the Preferred Source floating banner and Google-colours button](assets/screenshots/preferred-source-floating-banner.png)

_Front-end floating banner with the Google-colours button and direct-link fallback._

![WordPress Preferred Source Help and shortcodes reference screen](assets/screenshots/preferred-source-help-shortcodes.png)

_Help & shortcodes reference with setup guidance, shortcode attributes and measurement limits._

## Privacy, external service and measurement limits

On a page that renders a button or banner, the plugin can load Google's `publisher.js` from `news.google.com` so Google's popup can open. The plugin does not send personal data to Google itself, but a browser request to Google may involve IP address and browser data under [Google's Terms](https://policies.google.com/terms) and [Privacy Policy](https://policies.google.com/privacy). The two-click mode defers that request until the reader agrees.

Analytics are stored as anonymous aggregates in the WordPress database. Optional GA4/dataLayer events send the placement, style and popup-or-deeplink mode to an existing GA4 setup; the plugin does not load GA4. The plugin also uses browser local storage for consent, banner suppression and returning-visitor behaviour, plus a short-lived transient based on an anonymised IP hash for public event rate limiting. Google's SDK has no completion callback, promise or event. Metrics therefore record button clicks and impressions, never confirmed Preferred Source additions, rankings or visibility outcomes.

## Compatibility and troubleshooting

Requires WordPress 6.2 or later and PHP 7.4 or later. The plugin is tested up to WordPress 7.1.

Local, staging and subdirectory installations cannot be confirmed as eligible by Google's source-preferences tool. On a blocked Google script, custom presets use their direct preferences link; the native style relies on Google's rendered button when JavaScript is available. If a banner has been dismissed, clear the `opsrc_clicked` or `opsrc_dismissed` local-storage value, or use a private browser window, before retesting.

## Related Preferred Sources tools

- [Preferred Sources suite hub](https://opace.agency/tools/suite/add-as-preferred-source-button-for-google/)
- [Eligibility checker](https://opace.agency/tools/suite/add-as-preferred-source-button-for-google/button-checker/)
- [Button and code generator](https://opace.agency/tools/suite/add-as-preferred-source-button-for-google/button-generator/)
- [Preferred Sources framework packages](https://github.com/OpaceDigitalAgency/add-as-preferred-source-button-for-google)
- [Install the Preferred Source Checker Chrome extension](https://chromewebstore.google.com/detail/add-as-preferred-source-b/dnifhlampnjpfigeniaoihblbdegijgp) or [inspect its source](https://github.com/OpaceDigitalAgency/preferred-source-checker-for-google-chrome-extension)
- [Opace SEO services](https://opace.agency/services/seo/)
- [Opace Digital Agency on GitHub](https://github.com/OpaceDigitalAgency)

## Support and security

Use the [GitHub issue tracker](https://github.com/OpaceDigitalAgency/add-as-preferred-source-button-for-google-wordpress-plugin/issues) for reproducible product issues. Report suspected security issues privately through [Opace](https://opace.agency/) rather than publishing them in an issue.

## Licence

Released under [GPL-2.0-or-later](LICENSE). Independently developed by Opace Digital Agency; not affiliated with, endorsed by or sponsored by Google.
