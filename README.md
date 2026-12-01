# Article Reader UX & Table of Contents for Craft CMS 4 & 5

Automatic H2-H4 Table of Contents with unique anchor IDs, accurate multi-language Reading Time calculator, Sticky Scroll Reading Progress Bar, 1-click Copy Heading Links, and `Schema.org Article` JSON-LD for Craft CMS 4.5+ & 5.x — zero jQuery, WCAG 2.2 AA Light & Dark mode contrast verified.

## Included Features (Single Standard Edition)
- **Twig Filters & Variable:** `{{ entry.body | injectToc }}`, `{{ entry.body | readingTime }}`, `{{ craft.articleUx.toc(entry.body) }}`, and `{{ craft.articleUx.readingTime(entry.body) }}`.
- **UTF-8 Safe `DOMDocument` Anchor Injector:** Automatically adds unique slugified `id="..."` anchors to H2–H4 headings with deduplication for repeated titles.
- **Sticky Scroll Reading Progress Bar:** `{{ craft.articleUx.progressBar() }}` — passive scroll listener, zero CLS, respects `prefers-reduced-motion`.
- **1-Click Copy Heading Links & Article Schema:** Clickable `#` anchor links + `{{ craft.articleUx.articleSchema(entry, entry.body) }}` outputting `Schema.org Article` JSON-LD with `wordCount` & ISO 8601 `timeRequired`.

## Installation
```bash
composer require flexext/craft-article-reader-ux
php craft plugin/install article-reader-ux
```

## Requirements
- Craft CMS 4.5+ or 5.0+
- PHP 8.1 - 8.4 (with `ext-dom` / `ext-libxml`)
