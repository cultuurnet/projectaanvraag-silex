<?php

namespace CultuurNet\ProjectAanvraag\Widget;

use PHPUnit\Framework\TestCase;

/**
 * The Symfony app reads the widget types and layouts from a copy of the annotations.
 */
final class SymfonyWidgetTypesTest extends TestCase
{
    private const SYMFONY_COPY = __DIR__ . '/../../symfony/config/widget_types.json';

    /**
     * @test
     */
    public function the_symfony_copy_matches_the_widget_type_and_layout_annotations(): void
    {
        $widgetTypes = new WidgetTypeDiscovery();
        $widgetTypes->register(__DIR__ . '/../../src/Widget/WidgetType', 'CultuurNet\ProjectAanvraag\Widget\WidgetType');
        $layouts = new LayoutDiscovery();
        $layouts->register(__DIR__ . '/../../src/Widget/WidgetLayout', 'CultuurNet\ProjectAanvraag\Widget\WidgetLayout');

        $defaultSettings = [];
        foreach ($widgetTypes->getDefinitions() as $id => $definition) {
            $defaultSettings[$id] = $definition['annotation']->getDefaultSettings();
        }
        ksort($defaultSettings);

        $layoutIds = array_keys($layouts->getDefinitions());
        sort($layoutIds);

        $expected = ['layouts' => $layoutIds, 'widget_types' => $defaultSettings];
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;

        $this->assertSame(
            json_encode($expected, $flags) . "\n",
            file_get_contents(self::SYMFONY_COPY),
            'Update symfony/config/widget_types.json after changing a widget type or layout annotation.'
        );
    }
}
