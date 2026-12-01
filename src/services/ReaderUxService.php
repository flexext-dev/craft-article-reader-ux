<?php
declare(strict_types=1);

namespace flexext\articleux\services;

use Craft;
use craft\base\Component;
use craft\elements\Entry;
use craft\helpers\Html;
use DOMDocument;
use DOMElement;
use DOMXPath;
use flexext\articleux\Plugin;

class ReaderUxService extends Component
{
    /**
     * Multi-language word counter & reading time calculator.
     */
    public function calculateReadingTime(string $html, ?int $wpmOverride = null): array
    {
        $plugin = Plugin::getInstance();
        $wpm = $wpmOverride ?? ($plugin ? max(80, $plugin->getSettings()->wordsPerMinute) : 220);

        $plain = preg_replace('/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/i', ' ', $html) ?? $html;
        $plain = html_entity_decode(strip_tags($plain), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = preg_match_all('/[\p{L}\p{N}\']+/u', $plain) ?: 0;
        $minutes = max(1, (int)ceil($words / $wpm));

        return [
            'words'      => $words,
            'minutes'    => $minutes,
            'wpm'        => $wpm,
            'iso8601'    => 'PT' . $minutes . 'M',
            'label'      => $minutes . ' min read',
        ];
    }

    /**
     * Parses HTML with DOMDocument, injects unique anchor IDs into H2..H{maxDepth},
     * optionally adds Pro 1-click Copy Heading Link buttons, and returns both TOC & transformed HTML.
     */
    public function parseHeadings(string $html, array $options = []): array
    {
        $plugin = Plugin::getInstance();
        $settings = $plugin ? $plugin->getSettings() : null;
        $isPro = $plugin !== null && $plugin->is(Plugin::EDITION_PRO);

        $maxDepth = isset($options['maxDepth']) ? (int)$options['maxDepth'] : ($settings ? $settings->maxHeadingDepth : 3);
        $maxDepth = max(2, min(4, $maxDepth));
        $addCopyLinks = $isPro && ($settings ? $settings->enableCopyAnchors : true);

        if (trim($html) === '' || !class_exists(DOMDocument::class)) {
            return ['headings' => [], 'html' => $html];
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__flx_root__">' . $html . '</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new DOMXPath($dom);
        $tags = ['self::h2'];
        if ($maxDepth >= 3) {
            $tags[] = 'self::h3';
        }
        if ($maxDepth >= 4) {
            $tags[] = 'self::h4';
        }
        $query = '//div[@id="__flx_root__"]//*[' . implode(' or ', $tags) . ']';
        $nodes = $xpath->query($query);

        $headings = [];
        $usedIds = [];
        if ($nodes !== false) {
            foreach ($nodes as $node) {
                if (!$node instanceof DOMElement) {
                    continue;
                }
                $text = trim(preg_replace('/\s+/', ' ', $node->textContent) ?? '');
                if ($text === '') {
                    continue;
                }
                $level = (int)substr(strtolower($node->tagName), 1);
                $existingId = trim($node->getAttribute('id'));
                $baseSlug = $existingId !== '' ? $existingId : $this->slugify($text);
                $slug = $baseSlug;
                $suffix = 2;
                while (isset($usedIds[$slug])) {
                    $slug = $baseSlug . '-' . $suffix;
                    $suffix++;
                }
                $usedIds[$slug] = true;
                $node->setAttribute('id', $slug);

                if ($addCopyLinks) {
                    $btn = $dom->createElement('a', '#');
                    $btn->setAttribute('href', '#' . $slug);
                    $btn->setAttribute('class', 'flx-ux-anchor');
                    $btn->setAttribute('data-flx-copy-anchor', $slug);
                    $btn->setAttribute('aria-label', 'Copy link to section: ' . $text);
                    $node->appendChild($dom->createTextNode(' '));
                    $node->appendChild($btn);
                }

                $headings[] = [
                    'id'    => $slug,
                    'level' => $level,
                    'text'  => $text,
                ];
            }
        }

        $root = $dom->getElementById('__flx_root__');
        $outHtml = '';
        if ($root !== null) {
            foreach ($root->childNodes as $child) {
                $outHtml .= $dom->saveHTML($child);
            }
        } else {
            $outHtml = $html;
        }

        return [
            'headings' => $headings,
            'html'     => $outHtml,
        ];
    }

    public function renderToc(string $html, array $options = []): string
    {
        $parsed = $this->parseHeadings($html, $options);
        return $this->buildTocMarkup($parsed['headings'], $options);
    }

    public function injectToc(string $html, array $options = []): string
    {
        $plugin = Plugin::getInstance();
        $isPro = $plugin !== null && $plugin->is(Plugin::EDITION_PRO);
        $settings = $plugin ? $plugin->getSettings() : null;

        $parsed = $this->parseHeadings($html, $options);
        $toc = $this->buildTocMarkup($parsed['headings'], $options);
        $anchorScript = ($isPro && $settings && $settings->enableCopyAnchors && !empty($parsed['headings']))
            ? $this->renderCopyAnchorScript()
            : '';

        return $toc . $parsed['html'] . $anchorScript;
    }

    public function buildTocMarkup(array $headings, array $options = []): string
    {
        $plugin = Plugin::getInstance();
        $settings = $plugin ? $plugin->getSettings() : null;

        $minHeadings = isset($options['minHeadings']) ? (int)$options['minHeadings'] : ($settings ? $settings->minHeadings : 2);
        if (count($headings) < $minHeadings) {
            return '';
        }

        $title = isset($options['title']) && is_string($options['title']) ? $options['title'] : ($settings ? $settings->tocTitle : 'On This Page');
        $theme = isset($options['theme']) && in_array($options['theme'], ['auto', 'light', 'dark'], true)
            ? $options['theme']
            : ($settings ? $settings->theme : 'auto');
        $collapsible = isset($options['collapsible']) ? (bool)$options['collapsible'] : ($settings ? $settings->tocCollapsible : true);

        $listHtml = '<ol class="flx-toc-list">';
        foreach ($headings as $h) {
            $lvl = max(2, min(4, (int)$h['level']));
            $listHtml .= '<li class="flx-toc-item flx-toc-l' . $lvl . '">'
                . '<a href="#' . Html::encode((string)$h['id']) . '">' . Html::encode((string)$h['text']) . '</a>'
                . '</li>';
        }
        $listHtml .= '</ol>';

        $css = $this->renderStyles();
        if ($collapsible) {
            return $css
                . '<nav class="flx-toc" data-flx-theme="' . Html::encode($theme) . '" aria-label="' . Html::encode($title) . '">'
                . '<details open><summary class="flx-toc-title">' . Html::encode($title) . '</summary>'
                . $listHtml
                . '</details></nav>';
        }

        return $css
            . '<nav class="flx-toc" data-flx-theme="' . Html::encode($theme) . '" aria-label="' . Html::encode($title) . '">'
            . '<p class="flx-toc-title">' . Html::encode($title) . '</p>'
            . $listHtml
            . '</nav>';
    }

    public function renderProgressBar(): string
    {
        $plugin = Plugin::getInstance();
        if (!$plugin || !$plugin->is(Plugin::EDITION_PRO) || !$plugin->getSettings()->enableProgressBar) {
            return '';
        }
        $color = $plugin->getSettings()->progressBarColor;
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#1d4ed8';
        }
        return '<div id="flx-read-progress" role="progressbar" aria-label="Reading progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" '
            . 'style="position:fixed;top:0;left:0;height:4px;width:0;z-index:2147482500;background:' . $color . ';pointer-events:none;transition:width .08s linear;"></div>'
            . '<script>(function(){var b=document.getElementById("flx-read-progress");if(!b)return;function u(){var h=document.documentElement.scrollHeight-window.innerHeight;var p=h>0?Math.min(100,Math.max(0,Math.round((window.scrollY/h)*100))):0;b.style.width=p+"%";b.setAttribute("aria-valuenow",String(p));}window.addEventListener("scroll",u,{passive:true});window.addEventListener("resize",u,{passive:true});u();})();</script>';
    }

    public function renderArticleSchema(?Entry $entry, string $bodyHtml = ''): string
    {
        $plugin = Plugin::getInstance();
        if (!$plugin || !$plugin->is(Plugin::EDITION_PRO) || !$plugin->getSettings()->enableArticleSchema || $entry === null) {
            return '';
        }

        $rt = $this->calculateReadingTime($bodyHtml);
        $site = Craft::$app->getSites()->getCurrentSite();
        $schema = [
            '@context'      => 'https://schema.org',
            '@type'         => 'Article',
            'headline'      => (string)$entry->title,
            'url'           => (string)($entry->getUrl() ?? ''),
            'datePublished' => $entry->postDate ? $entry->postDate->format(\DateTimeInterface::ATOM) : null,
            'dateModified'  => $entry->dateUpdated ? $entry->dateUpdated->format(\DateTimeInterface::ATOM) : null,
            'wordCount'     => $rt['words'],
            'timeRequired'  => $rt['iso8601'],
            'publisher'     => [
                '@type' => 'Organization',
                'name'  => (string)$site->name,
            ],
        ];
        $schema = array_filter($schema, static fn($v): bool => $v !== null && $v !== '');
        $json = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return $json ? '<script type="application/ld+json">' . $json . '</script>' : '';
    }

    private function slugify(string $text): string
    {
        $s = mb_strtolower($text, 'UTF-8');
        $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s) ?? '';
        $s = trim($s, '-');
        return $s !== '' ? mb_substr($s, 0, 80, 'UTF-8') : 'section';
    }

    private function renderStyles(): string
    {
        static $rendered = false;
        if ($rendered) {
            return '';
        }
        $rendered = true;
        return <<<HTML
<style id="flx-article-ux-css">
.flx-toc{--ft-bg:#f8fafc;--ft-border:#cbd5e1;--ft-fg:#0f172a;--ft-link:#1d4ed8;--ft-muted:#334155;background:var(--ft-bg);color:var(--ft-fg);border:1px solid var(--ft-border);border-radius:12px;padding:14px 18px;margin:1.25rem 0}
.flx-toc[data-flx-theme="dark"],.dark .flx-toc[data-flx-theme="auto"],[data-bs-theme="dark"] .flx-toc[data-flx-theme="auto"]{--ft-bg:#131d33;--ft-border:#334155;--ft-fg:#f8fafc;--ft-link:#7dd3fc;--ft-muted:#cbd5e1}
@media(prefers-color-scheme:dark){.flx-toc[data-flx-theme="auto"]{--ft-bg:#131d33;--ft-border:#334155;--ft-fg:#f8fafc;--ft-link:#7dd3fc;--ft-muted:#cbd5e1}}
.flx-toc-title{margin:0 0 8px;font-size:15px;font-weight:800;color:var(--ft-fg);cursor:pointer}
.flx-toc-list{margin:8px 0 0;padding-left:18px;line-height:1.65}
.flx-toc-item a{color:var(--ft-link);text-decoration:none;font-weight:600}
.flx-toc-item a:hover,.flx-toc-item a:focus-visible{text-decoration:underline;outline:2px solid var(--ft-link);outline-offset:2px}
.flx-toc-l3{margin-left:14px;font-size:0.95em}
.flx-toc-l4{margin-left:28px;font-size:0.9em}
.flx-ux-anchor{font-size:0.75em;font-weight:700;text-decoration:none;opacity:0.75;padding:0 4px}
.flx-ux-anchor:hover,.flx-ux-anchor:focus-visible{opacity:1;text-decoration:underline}
@media(prefers-reduced-motion:reduce){#flx-read-progress{transition:none!important}}
</style>
HTML;
    }

    private function renderCopyAnchorScript(): string
    {
        static $done = false;
        if ($done) {
            return '';
        }
        $done = true;
        return '<script>(function(){document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a[data-flx-copy-anchor]");if(!a||!navigator.clipboard)return;e.preventDefault();var id=a.getAttribute("data-flx-copy-anchor");var u=window.location.href.split("#")[0]+"#"+id;navigator.clipboard.writeText(u).then(function(){var old=a.textContent;a.textContent="Copied";setTimeout(function(){a.textContent=old;},1200);}).catch(function(){window.location.hash=id;});});})();</script>';
    }
}
