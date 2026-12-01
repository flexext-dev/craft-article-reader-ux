<?php
declare(strict_types=1);

namespace flexext\articleux\twig;

use flexext\articleux\Plugin;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class ArticleUxTwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('injectToc', [$this, 'injectToc'], ['is_safe' => ['html']]),
            new TwigFilter('readingTime', [$this, 'readingTime']),
        ];
    }

    public function injectToc(mixed $html, array $options = []): string
    {
        $plugin = Plugin::getInstance();
        return $plugin ? $plugin->getReader()->injectToc((string)$html, $options) : (string)$html;
    }

    public function readingTime(mixed $html, ?int $wpm = null): string
    {
        $plugin = Plugin::getInstance();
        if (!$plugin) {
            return '1 min read';
        }
        return (string)$plugin->getReader()->calculateReadingTime((string)$html, $wpm)['label'];
    }
}
