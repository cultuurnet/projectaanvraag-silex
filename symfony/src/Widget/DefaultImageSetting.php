<?php

namespace App\Widget;

/**
 * Port of the Silex PageRows ODM type: "default_image" used to be a boolean, now it is an object.
 *
 * Silex converts it for the widgets in the "content" region only.
 */
final class DefaultImageSetting
{
    /**
     * @param array<mixed> $settings
     *
     * @return array<mixed>
     */
    public static function convert(array $settings): array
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
     * Converts the widgets of a stored row, like the PageRows ODM type before Silex creates the layout.
     *
     * @param array<mixed> $row
     *
     * @return array<mixed>
     */
    public static function convertRow(array $row): array
    {
        if (isset($row['regions']['content']['widgets']) && is_array($row['regions']['content']['widgets'])) {
            foreach ($row['regions']['content']['widgets'] as $index => $widget) {
                if (isset($widget['settings']) && is_array($widget['settings'])) {
                    $row['regions']['content']['widgets'][$index]['settings'] = self::convert($widget['settings']);
                }
            }
        }

        return $row;
    }
}
