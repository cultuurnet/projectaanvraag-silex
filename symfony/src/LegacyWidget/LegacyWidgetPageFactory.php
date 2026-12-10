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

    private WidgetPageDocumentMapper $mapper;

    public function __construct(LegacyWidgetContainer $container, WidgetPageDocumentMapper $mapper)
    {
        $this->container = $container;
        $this->mapper = $mapper;
    }

    public function create(WidgetPage $page): WidgetPageEntity
    {
        /** @var WidgetPluginManager $layoutManager */
        $layoutManager = $this->container->get('widget_layout_manager');

        $entity = new WidgetPageEntity();
        $this->mapper->hydrate($entity, $page);

        // Like the Silex page_rows ODM type: no rows when the field is missing or not a list.
        $storedRows = $page->get('rows');
        if (is_array($storedRows)) {
            $rows = [];
            foreach ($storedRows as $row) {
                $row = DefaultImageSetting::convertRow(is_array($row) ? $row : []);
                $rows[] = $layoutManager->createInstance($row['type'] ?? null, $row);
            }
            $entity->setRows($rows);
        }

        return $entity;
    }
}
