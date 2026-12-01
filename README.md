# Article Reader UX & Table of Contents for Craft CMS 4 & 5

Automatic H2-H4 Table of Contents with unique anchor IDs, accurate multi-language Reading Time calculator, Sticky Scroll Progress Bar, and `Schema.org Article` JSON-LD for Craft CMS 4.5+ & 5.x — zero jQuery, WCAG 2.2 AA Light & Dark mode contrast verified.

## Editions (Native Craft Plugin Store Licensing)
- **Lite (Free):** `{{ entry.body | injectToc }}` Twig filter & `craft.articleUx` variable, UTF-8 safe `DOMDocument` heading parser, automatic slugified `id="..."` anchor injection, WCAG 2.2 AA Light/Dark collapsible `<nav>` Table of Contents, and multi-language Reading Time estimator (`4 min read`, word count, ISO 8601 `PT4M`).
- **Pro ($29):** Top Sticky Scroll Reading Progress Bar (passive scroll listener, zero CLS, respects `prefers-reduced-motion`), 1-click Copy Heading Link buttons (`#`) next to every heading, and automated `Schema.org Article` / `BlogPosting` JSON-LD generator with accurate `wordCount` & `timeRequired`.

## Installation
```bash
composer require flexext/craft-article-reader-ux
php craft plugin/install article-reader-ux
```

## Twig Usage
Render Reading Time badge:
```twig
{% set rt = craft.articleUx.readingTime(entry.body) %}
<span>{{ rt.label }} ({{ rt.words }} words)</span>
```

Inject Table of Contents + heading anchors into any HTML/CKEditor/Matrix output:
```twig
{{ entry.body | injectToc }}
```

Or output a standalone sidebar Table of Contents:
```twig
{{ craft.articleUx.toc(entry.body) }}
```

Pro: Render top Sticky Scroll Reading Progress Bar & `Article` JSON-LD:
```twig
{{ craft.articleUx.progressBar() }}
{{ craft.articleUx.articleSchema(entry, entry.body) }}
```

## Requirements
- Craft CMS 4.5+ or 5.0+
- PHP 8.1 - 8.4 (with `ext-dom` / `ext-libxml`)
