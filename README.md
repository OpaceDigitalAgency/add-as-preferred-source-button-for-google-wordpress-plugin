# Add as Preferred Source Button, Popup & Analytics for Google (SEO & AI Overviews)

Add a Google Preferred Sources button to WordPress with controlled placements, a direct-link fallback and aggregate click analytics.

![Add as Preferred Source Button, Popup & Analytics for Google (SEO & AI Overviews) banner](.wordpress-org/banner-1544x500.png)

*Add as Preferred Source Button, Popup & Analytics for Google (SEO & AI Overviews): a named WordPress tool for SEO and AI Overviews.*

**Status:** v1.1.1 is submission-ready and has **not** been submitted to WordPress.org. It is not yet available through the WordPress.org plugin search.

## Features

Google's documented Preferred Sources flow lets readers choose sources they want to see more often in relevant Google surfaces. This plugin places Google's hosted popup button on a WordPress site. Custom button presets can use Google's direct preferences link when the script cannot load; the native style includes a no-JavaScript fallback.

| Feature | Verified behaviour |
| --- | --- |
| Button and fallback | Uses Google's hosted `publisher.js` popup flow. Custom presets use a direct preferences-link fallback; the native style includes a no-JavaScript fallback. |
| Placement | Gutenberg block, three shortcodes, classic widget, floating banner, footer, after the first H2 and end-of-content placement. |
| Smart placement | Rotates five supported positions while learning, then favours the highest measured click-through rate with continued exploration. It measures clicks, not completed additions. |
| Analytics | Anonymous aggregate impressions, clicks and click-through rate over 30 or 90 days; optional GA4/dataLayer click event. |
| Consent and eligibility | Optional two-click consent before the Google script loads, plus domain, subdomain and local-address guidance. |
| Agency controls | Multisite defaults, optional settings locking and documented white-label filters. |

## Installation

### Quick start

1. Until the WordPress.org listing is published, obtain the v1.1.1 ZIP from the project owner and upload it at **Plugins → Add New → Upload Plugin**.
2. Activate the plugin and complete the setup wizard.
3. Choose a placement under **Preferred Source → Settings**, or insert the **Preferred Source Button** block.
4. Review impressions, clicks and click-through rate under **Preferred Source → Analytics**.

The setup wizard can analyse the format of the current site address, but it cannot verify that Google recognises the site. Google supports domains and subdomains, not subdirectories.

## Usage and developer hooks

The canonical shortcode is `[preferred_source_popup]`. `[preferred_source_button]` and `[psp_button]` are supported aliases. All accept `style`, `label`, `theme`, `lang` and `align`; empty values inherit saved settings.

Documented filters include:

- `add_as_preferred_source_render_button_html`
- `add_as_preferred_source_render_banner_html`
- `add_as_preferred_source_white_label`
- `add_as_preferred_source_deeplink_url`
- `add_as_preferred_source_settings`
- `add_as_preferred_source_sdk_src`
- `add_as_preferred_source_event_placements`

Use **Preferred Source → Help & shortcodes** in WordPress for examples, page-builder guidance and each filter's parameters.

## Screenshots

![WordPress Preferred Source settings placement tab with Smart placement and automatic placement controls](assets/screenshots/preferred-source-settings-placement.png)

*Placement settings with Smart placement, automatic placement and supported insertion positions.*

![WordPress Preferred Source design tab with Google-colours button preview and label controls](assets/screenshots/preferred-source-settings-design.png)

*Design settings with button style, live preview, label and theme controls.*

![WordPress Preferred Source triggers tab with banner timing and audience controls](assets/screenshots/preferred-source-settings-triggers.png)

*Banner trigger settings for immediate, scroll-depth and delayed display, plus audience frequency controls.*

![WordPress Preferred Source advanced tab with consent and language settings](assets/screenshots/preferred-source-settings-advanced-eligibility.png)

*Advanced settings with normal or GDPR two-click consent and Google button language options.*

![WordPress Preferred Source analytics dashboard with impressions, button clicks and click-through rate](assets/screenshots/preferred-source-analytics-dashboard.png)

*Analytics dashboard showing aggregate impressions, button clicks and click-through rate; these are trigger metrics, never confirmed additions.*

![WordPress Gutenberg editor with the Preferred Source Button block selected](assets/screenshots/preferred-source-block-editor.png)

*Gutenberg editor with the Preferred Source Button block selected and its block settings visible.*

![WordPress article page with the Preferred Source floating banner and Google-colours button](assets/screenshots/preferred-source-floating-banner.png)

*Front-end floating banner with the Google-colours button and direct-link fallback.*

![WordPress Preferred Source Help and shortcodes reference screen](assets/screenshots/preferred-source-help-shortcodes.png)

*Help & shortcodes reference with setup guidance, shortcode attributes and measurement limits.*

## Privacy, external service and measurement limits

On a page that renders a button or banner, the plugin can load Google's `publisher.js` from `news.google.com` so Google's popup can open. The plugin does not send personal data to Google itself, but a browser request to Google may involve IP address and browser data under [Google's Terms](https://policies.google.com/terms) and [Privacy Policy](https://policies.google.com/privacy). The two-click mode defers that request until the reader agrees.

Analytics are stored as anonymous aggregates in the WordPress database. Optional GA4/dataLayer events send the placement, style and popup-or-deeplink mode to an existing GA4 setup; the plugin does not load GA4. The plugin also uses browser local storage for consent, banner suppression and returning-visitor behaviour, plus a short-lived transient based on an anonymised IP hash for public event rate limiting. Google's SDK has no completion callback, promise or event. Metrics therefore record button clicks and impressions, never confirmed Preferred Source additions, rankings or visibility outcomes.

## Compatibility and troubleshooting

Requires WordPress 6.2 or later and PHP 7.4 or later. The plugin is tested up to WordPress 7.1.

Local, staging and subdirectory installations cannot be confirmed as eligible by Google's source-preferences tool. On a blocked Google script, custom presets use their direct preferences link; the native style relies on Google's rendered button when JavaScript is available. If a banner has been dismissed, clear the `psp_clicked` or `psp_dismissed` local-storage value, or use a private browser window, before retesting.

## Related Preferred Sources tools

- [Preferred Sources suite hub](https://opace.agency/add-as-preferred-source-button-for-google/)
- [Eligibility checker](https://opace.agency/add-as-preferred-source-button-for-google/button-checker/)
- [Button and code generator](https://opace.agency/add-as-preferred-source-button-for-google/button-generator/)
- [Preferred Sources framework packages](https://github.com/OpaceDigitalAgency/add-as-preferred-source-button-for-google)
- [Preferred Source Checker Chrome extension](https://github.com/OpaceDigitalAgency/preferred-source-checker-for-google-chrome-extension)
- [Opace SEO services](https://opace.agency/services/seo/)
- [Opace Digital Agency on GitHub](https://github.com/OpaceDigitalAgency)

## Support and security

Use the [GitHub issue tracker](https://github.com/OpaceDigitalAgency/add-as-preferred-source-button-for-google-wordpress-plugin/issues) for reproducible product issues. Report suspected security issues privately through [Opace](https://opace.agency/) rather than publishing them in an issue.

## Licence

Released under [GPL-2.0-or-later](LICENSE). Independently developed by Opace Digital Agency; not affiliated with, endorsed by or sponsored by Google.
