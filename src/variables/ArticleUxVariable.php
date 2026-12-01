<?php
declare(strict_types=1);

namespace flexext\articleux\variables;

use craft\elements\Entry;
use flexext\articleux\Plugin;
use Twig\Markup;

class ArticleUxVariable
{
    public function readingTime(mixed $html, ?int $wpm = null): array
    {
        $plugin = Plugin::getInstance();
        return $plugin ? $plugin->getReader()->calculateReadingTime((string)$html, $wpm) : ['words' => 0, 'minutes' => 1, 'wpm' => 220, 'iso8601' => 'PT1M', 'label' => '1 min read'];
    }

    public function toc(mixed $html, array $options = []): Markup
    {
        $plugin = Plugin::getInstance();
        $out = $plugin ? $plugin->getReader()->renderToc((string)$html, $options) : '';
        return new Markup($out, 'UTF-8');
    }

    public function injectToc(mixed $html, array $options = []): Markup
    {
        $plugin = Plugin::getInstance();
        $out = $plugin ? $plugin->getReader()->injectToc((string)$html, $options) : (string)$html;
        return new Markup($out, 'UTF-8');
    }

    public function progressBar(): Markup
    {
        $plugin = Plugin::getInstance();
        $out = $plugin ? $plugin->getReader()->renderProgressBar() : '';
        return new Markup($out, 'UTF-8');
    }

    public function articleSchema(?Entry $entry, mixed $bodyHtml = ''): Markup
    {
        $plugin = Plugin::getInstance();
        $out = $plugin ? $plugin->getReader()->renderArticleSchema($entry, (string)$bodyHtml) : '';
        return new Markup($out, 'UTF-8');
    }
}
