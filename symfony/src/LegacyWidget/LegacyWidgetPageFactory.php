<?php

namespace App\LegacyWidget;

use App\Widget\DefaultImageSetting;
use App\Widget\WidgetPage;
use CultuurNet\ProjectAanvraag\Widget\Entities\WidgetPageEntity;
use CultuurNet\ProjectAanvraag\Widget\WidgetPluginManager;

/**
 * Creates the Silex WidgetPageEntity of a stored widget page, like Doctrine ODM hydrated it in Silex.
 */
final class LegacyWidgetPageFactory
{
    private LegacyWidgetContainer $container;

    public function __construct(LegacyWidgetContainer $container)
    {
        $this->container = $container;
    }

    public function create(WidgetPage $page): WidgetPageEntity
    {
        /** @var WidgetPluginManager $layoutManager */
        $layoutManager = $this->container->get('widget_layout_manager');

        $rows = [];
        $storedRows = $page->get('rows');
        foreach (is_array($storedRows) ? $storedRows : [] as $row) {
            $row = DefaultImageSetting::convertRow(is_array($row) ? $row : []);
            $rows[] = $layoutManager->createInstance($row['type'] ?? null, $row);
        }

        $entity = new WidgetPageEntity();
        $entity->setId($page->getId());
        $entity->setVersion($page->get('version') === null ? null : (int) $page->string('version'));
        $entity->setTitle($page->string('title'));
        $entity->setRows($rows);
        $entity->setProjectId($page->getProjectId());
        $entity->setLanguage($page->string('language'));
        $entity->setCss($page->string('css'));
        $entity->setSelectedTheme($page->string('selectedTheme'));
        $entity->setMobile($page->get('mobile') === null ? null : (bool) $page->get('mobile'));
        $entity->setJquery($page->get('jquery') === null ? null : (bool) $page->get('jquery'));
        if ($page->isDraft()) {
            $entity->setAsDraft();
        } else {
            $entity->publish();
        }

        return $entity;
    }
}
