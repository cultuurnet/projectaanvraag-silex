<?php

namespace App\Widget;

/**
 * The widget types and layouts of the Silex app.
 *
 * Silex reads them from the annotations in src/Widget/WidgetType and src/Widget/WidgetLayout.
 * config/widget_types.json holds a copy; test/Widget/SymfonyWidgetTypesTest.php in Silex checks that it is up to date.
 */
final class WidgetTypeDefinitions
{
    private string $path;

    /**
     * @var array{layouts: list<string>, widget_types: array<string, array<string, mixed>>}|null
     */
    private ?array $definitions = null;

    public function __construct(string $path)
    {
        $this->path = $path;
    }

    /**
     * @return array<string, array<string, mixed>> Default settings per widget type id.
     */
    public function getDefaultSettings(): array
    {
        return $this->load()['widget_types'];
    }

    public function hasWidgetType(string $id): bool
    {
        return isset($this->load()['widget_types'][$id]);
    }

    public function hasLayout(string $id): bool
    {
        return in_array($id, $this->load()['layouts'], true);
    }

    /**
     * @return array{layouts: list<string>, widget_types: array<string, array<string, mixed>>}
     */
    private function load(): array
    {
        if ($this->definitions === null) {
            /** @var array{layouts: list<string>, widget_types: array<string, array<string, mixed>>} $definitions */
            $definitions = json_decode((string) file_get_contents($this->path), true, 512, JSON_THROW_ON_ERROR);
            $this->definitions = $definitions;
        }

        return $this->definitions;
    }
}
