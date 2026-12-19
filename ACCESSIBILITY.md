# Accessibility Statement — FlexExt Article Reader UX (TOC, Progress & Estimated Reading Time)

**Package:** `flexext/craft-article-reader-ux`
**Version Covered:** `1.0.2`
**Craft CMS Compatibility:** Craft CMS 4.5+ and Craft CMS 5.0+
**Last Reviewed:** December 19, 2026

## Standards Targeted

This plugin is developed with the goal of conforming to:

- **WCAG 2.2 Level AA** for all Control Panel views and any frontend output rendered by the plugin.
- **ATAG 2.0 Part A** (Authoring Tool Accessibility Guidelines) for Control Panel authoring and configuration screens, building on Craft CMS's native Control Panel UI components and form macros (`_includes/forms.twig`).

## Scope & Screens Covered

### Control Panel Screens
- Plugin Settings (`src/templates/settings.twig`) — native Craft CP form controls for reading speed (WPM), Table of Contents heading levels, progress bar behavior, and styling tokens.

### Frontend / Storefront Output
Twig helpers and components for Table of Contents (`<nav aria-label>`), reading progress indicator, and estimated reading time. Respects `prefers-reduced-motion` and uses semantic anchor links for keyboard navigation.

## How Accessibility Was Checked

- Built with Craft CMS native Control Panel components, form labels, and field instructions wherever possible to inherit Craft's accessible UI patterns.
- Reviewed via static HTML/ARIA inspection and WCAG 2.2 AA color contrast checks in both light and dark themes.
- Verified keyboard-only navigation (`Tab`, `Shift+Tab`, `Enter`, `Space`, `Escape`) across settings and dashboard controls.
- Verified with browser zoom up to 200% and reduced-motion preferences where animations or transitions are used.

## Known Limitations & Honest Status

- Final frontend contrast and focus ring visibility depend on the host Craft site's CSS theme variables.
- Control Panel settings and default frontend snippets have been checked via keyboard navigation and static HTML/contrast review, but have not yet undergone formal third-party screen reader testing (NVDA, JAWS, VoiceOver).

## Reporting Accessibility Issues

If you encounter any screen, control, keyboard trap, contrast issue, or assistive-technology barrier while using this plugin in the Craft Control Panel or on the frontend, please let us know:

- **GitHub Issues:** https://github.com/flexext-dev/craft-article-reader-ux/issues
- **Email:** contact@flexext.dev
- **Support Portal:** https://flexext.dev/support

Please include your Craft CMS version, plugin version, browser/assistive technology used, and the screen or action affected. We aim to acknowledge accessibility reports within 2 business days and prioritize fixes in upcoming patch releases.
