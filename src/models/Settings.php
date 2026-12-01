<?php
declare(strict_types=1);

namespace flexext\articleux\models;

use craft\base\Model;

class Settings extends Model
{
    public string $theme = 'auto';
    public int $wordsPerMinute = 220;
    public int $minHeadings = 2;
    public int $maxHeadingDepth = 3;
    public string $tocTitle = 'On This Page';
    public bool $tocCollapsible = true;
    public bool $enableProgressBar = true;
    public bool $enableCopyAnchors = true;
    public bool $enableArticleSchema = true;
    public string $progressBarColor = '#1d4ed8';

    protected function defineRules(): array
    {
        return [
            [['theme'], 'in', 'range' => ['auto', 'light', 'dark']],
            [['wordsPerMinute'], 'integer', 'min' => 80, 'max' => 600],
            [['minHeadings'], 'integer', 'min' => 1, 'max' => 10],
            [['maxHeadingDepth'], 'in', 'range' => [2, 3, 4]],
            [['tocTitle'], 'string', 'max' => 100],
            [['tocCollapsible', 'enableProgressBar', 'enableCopyAnchors', 'enableArticleSchema'], 'boolean'],
            [['progressBarColor'], 'match', 'pattern' => '/^#[0-9a-fA-F]{6}$/'],
        ];
    }
}
