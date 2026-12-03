<?php

namespace App\Tests\Fixtures;

use App\Widget\WidgetPage;
use App\Widget\WidgetPageRepositoryInterface;

final class FakeWidgetPageRepository implements WidgetPageRepositoryInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $documents = [];

    /**
     * @param array<string, mixed> $document
     */
    public function add(array $document): void
    {
        $this->documents[] = $document;
    }

    public function findByProject(string $projectId): array
    {
        $documents = array_filter($this->documents, static function (array $document) use ($projectId): bool {
            return ($document['project_id'] ?? null) === $projectId;
        });
        usort($documents, static function (array $a, array $b): int {
            return ($b['created'] ?? 0) <=> ($a['created'] ?? 0);
        });

        return array_map([WidgetPage::class, 'fromDocument'], $documents);
    }

    public function findById(string $widgetPageId): array
    {
        $documents = array_filter($this->documents, static function (array $document) use ($widgetPageId): bool {
            return ($document['id'] ?? null) === $widgetPageId;
        });

        return array_values(array_map([WidgetPage::class, 'fromDocument'], $documents));
    }
}
