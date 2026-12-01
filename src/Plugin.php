<?php
declare(strict_types=1);

namespace flexext\articleux;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\web\twig\variables\CraftVariable;
use flexext\articleux\models\Settings;
use flexext\articleux\services\ReaderUxService;
use flexext\articleux\twig\ArticleUxTwigExtension;
use flexext\articleux\variables\ArticleUxVariable;
use yii\base\Event;

/**
 * Article Reader UX & Table of Contents for Craft CMS 4 & 5.
 * Includes H2-H4 DOMDocument anchor injector, collapsible WCAG 2.2 AA TOC, multi-language Reading Time estimator,
 * Sticky Scroll Progress Bar, 1-click Copy Heading Link anchors, and Schema.org Article JSON-LD.
 *
 * @method Settings getSettings()
 * @property-read ReaderUxService $reader
 */
class Plugin extends BasePlugin
{
    public const VERSION = '1.0.1';

    public string $schemaVersion = '1.0.0';
    public bool $hasCpSettings = true;
    public bool $hasCpSection = false;

    public static function config(): array
    {
        return [
            'components' => [
                'reader' => ReaderUxService::class,
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        if (!Craft::$app->getRequest()->getIsConsoleRequest()) {
            Craft::$app->getView()->registerTwigExtension(new ArticleUxTwigExtension());
        }

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function (Event $event): void {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('articleUx', ArticleUxVariable::class);
            }
        );
    }

    public function getReader(): ReaderUxService
    {
        /** @var ReaderUxService $svc */
        $svc = $this->get('reader');
        return $svc;
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('article-reader-ux/settings', [
            'plugin'   => $this,
            'settings' => $this->getSettings(),
            'isPro'    => true,
        ]);
    }
}
