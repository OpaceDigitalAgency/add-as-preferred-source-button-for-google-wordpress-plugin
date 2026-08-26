# Add as Preferred Source Button, Popup & Analytics for Google (SEO & AI Overviews)

WordPress plugin that lets readers add your site as a preferred source on Google in one click, using Google's official Preferred Sources popup button — with automatic deeplink fallback, smart placement, CRO triggers and honest click analytics.

When a reader prefers your site, Google shows them more of your pages in **Top Stories, Discover, AI Overviews and AI Mode answers**. This plugin makes opting in effortless and measurable.

**Status:** v1.1.0, awaiting WordPress.org plugin review. Passes the official Plugin Check with zero errors.

## Features

- Google's official one-click popup button (August 2026 SDK), with a deeplink fallback whenever the script is blocked or fails
- Every placement: Gutenberg block, shortcodes (`[preferred_source_popup]`, `[preferred_source_button]`, `[psp_button]`), widget, floating banner, auto-placement after your first H2, at the end of content, or in the footer
- **Smart placement**: rotates five content-aware positions and learns the best-converting spot from your own aggregate click stats
- CRO triggers: scroll depth, time delay, exit intent, returning-visitor targeting, post-click suppression
- Honest analytics: impressions, clicks and CTR (never "conversions" — Google's SDK has no completion callback), optional GA4 event
- Eligibility checker with the subdirectory warning (Preferred Sources works for domains and subdomains only)
- GDPR two-click consent mode, multisite network defaults, white-label filter for agencies

## Links

- Plugin home and documentation: https://opace.agency/add-as-preferred-source-button-for-google/
- Free eligibility checker: https://opace.agency/add-as-preferred-source-button-for-google/button-checker/
- Button and code generator (seven platforms): https://opace.agency/add-as-preferred-source-button-for-google/button-generator/
- Framework packages (web component, React, Vue, Svelte, Astro): https://github.com/OpaceDigitalAgency/add-as-preferred-source-button-for-google

## Requirements

WordPress 6.2+, PHP 7.4+. GPLv2 or later.

Built and maintained by [Opace](https://opace.agency/), a UK digital agency in Birmingham. Independently developed; not affiliated with, endorsed by or sponsored by Google.
