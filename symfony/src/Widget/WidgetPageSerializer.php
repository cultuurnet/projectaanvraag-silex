<?php

namespace App\Widget;

/**
 * Builds the JSON of a widget page like the Silex WidgetPageEntity, LayoutBase and WidgetTypeBase did.
 *
 * Silex created a layout and widget type object for every row and widget. Reading only needs the
 * stored configuration with the default settings of the widget type merged in.
 */
final class WidgetPageSerializer
{
    private WidgetTypeDefinitions $definitions;

    public function __construct(WidgetTypeDefinitions $definitions)
    {
        $this->definitions = $definitions;
    }

    /**
     * @return array<string, mixed>
     */
    public function serialize(WidgetPage $page, string $baseUrl): array
    {
        $version = $page->get('version');
        $rows = $page->get('rows');

        return [
            'id' => $page->getId(),
            'version' => is_scalar($version) ? (int) $version : null,
            'title' => $page->string('title'),
            'rows' => is_array($rows) ? $this->serializeRows($rows, $baseUrl) : [],
            'draft' => $page->get('draft') === null ? null : $page->isDraft(),
            'project_id' => $page->getProjectId(),
            'created_by' => $page->string('created_by'),
            'last_updated_by' => $page->string('last_updated_by'),
            'created' => (string) $page->string('created'),
            'last_updated' => (string) $page->string('last_updated'),
            'css' => (string) $page->string('css'),
            'selectedTheme' => (string) $page->string('selectedTheme'),
            'mobile' => (bool) $page->get('mobile'),
            'jquery' => (bool) $page->get('jquery'),
            'language' => (string) $page->string('language') ?: 'nl',
        ];
    }

    /**
     * @param array<mixed> $rows
     *
     * @return list<array{type: string, regions: array<string, array{widgets: list<array<string, mixed>>}>}>
     */
    private function serializeRows(array $rows, string $baseUrl): array
    {
        $serialized = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $type = $row['type'] ?? null;
            if (!is_string($type) || !$this->definitions->hasLayout($type)) {
                throw new \RuntimeException('The ' . var_export($type, true) . ' plugin does not exist');
            }

            $regions = [];
            if (isset($row['regions']) && is_array($row['regions'])) {
                foreach ($row['regions'] as $regionId => $region) {
                    $regions[$regionId]['widgets'] = $this->serializeWidgets(
                        $region['widgets'] ?? [],
                        $regionId === 'content',
                        $baseUrl
                    );
                }
            }

            $serialized[] = ['type' => $type, 'regions' => $regions];
        }

        return $serialized;
    }

    /**
     * @param mixed $widgets
     *
     * @return list<array<string, mixed>>
     */
    private function serializeWidgets($widgets, bool $convertDefaultImage, string $baseUrl): array
    {
        if (!is_array($widgets)) {
            return [];
        }

        // Silex kept the widgets of a region by id, so a later widget with the same id replaced an earlier one.
        $serialized = [];
        foreach ($widgets as $widget) {
            $widget = is_array($widget) ? $widget : [];
            $type = $widget['type'] ?? null;
            if (!is_string($type) || !$this->definitions->hasWidgetType($type)) {
                throw new \RuntimeException('The ' . var_export($type, true) . ' plugin does not exist');
            }

            $settings = isset($widget['settings']) && is_array($widget['settings']) ? $widget['settings'] : [];
            if ($convertDefaultImage) {
                $settings = $this->convertDefaultImage($settings);
            }

            if ($type === 'search-form') {
                $settings = $this->moveAgeFilter($settings);
            }

            $settings = $this->mergeDefaults($settings, $this->definitions->getDefaultSettings()[$type]);

            if ($type === 'search-form') {
                $settings = $this->replaceBaseUrl($settings, $baseUrl);
            }

            $id = $widget['id'] ?? null;
            $serialized[is_scalar($id) ? (string) $id : ''] = [
                'id' => $id,
                'name' => $widget['name'] ?? null,
                'type' => $type,
                'settings' => $settings,
            ];
        }

        return array_values($serialized);
    }

    /**
     * Port of the Silex PageRows ODM type: "default_image" used to be a boolean, now it is an object.
     *
     * @param array<mixed> $settings
     *
     * @return array<mixed>
     */
    private function convertDefaultImage(array $settings): array
    {
        foreach (['items', 'detail_page'] as $group) {
            $defaultImage = $settings[$group]['image']['default_image'] ?? null;
            if (is_bool($defaultImage)) {
                $settings[$group]['image']['default_image'] = ['enabled' => $defaultImage, 'type' => 'uit'];
            }
        }

        return $settings;
    }

    /**
     * Port of the SearchForm constructor: the age filter used to be an extra field.
     *
     * @param array<mixed> $settings
     *
     * @return array<mixed>
     */
    private function moveAgeFilter(array $settings): array
    {
        $fields = $settings['fields'] ?? [];
        if (!isset($fields['age']) && isset($fields['extra']['age_filter'])) {
            $settings['fields']['age']['age_filter'] = $fields['extra']['age_filter'];
        }

        return $settings;
    }

    /**
     * Port of the SearchForm constructor: it fills in the base url in the header and footer.
     *
     * @param array<mixed> $settings
     *
     * @return array<mixed>
     */
    public function replaceBaseUrl(array $settings, string $baseUrl): array
    {
        foreach (['header', 'footer'] as $part) {
            if (!empty($settings[$part]['body'])) {
                $settings[$part]['body'] = str_replace('{{ base_url }}', $baseUrl, $settings[$part]['body']);
            }
        }

        return $settings;
    }

    /**
     * Port of WidgetTypeBase::mergeDefaults().
     *
     * @param array<mixed> $settings
     * @param array<mixed> $defaultSettings
     *
     * @return array<mixed>
     */
    private function mergeDefaults(array $settings, array $defaultSettings): array
    {
        foreach ($defaultSettings as $id => $defaultSetting) {
            // Merging would prevent the user from deleting a default option.
            if (($id === 'group_filters' || $id === 'facility_filters') && isset($settings[$id])) {
                continue;
            }

            if (!isset($settings[$id])) {
                $settings[$id] = $defaultSetting;
            } elseif (is_array($settings[$id]) && is_array($defaultSetting)) {
                $settings[$id] = $this->mergeDefaults($settings[$id], $defaultSetting);
            }
        }

        return $settings;
    }
}
