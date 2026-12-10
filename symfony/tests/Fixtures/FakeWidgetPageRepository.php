<?php

namespace App\Tests\Fixtures;

use App\Widget\StoredTimestamp;
use App\Widget\WidgetPage;
use App\Widget\WidgetPageRepositoryInterface;

/**
 * Keeps the widget page documents in memory, in insertion order like MongoDB without a sort.
 */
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

    /**
     * @return list<array<string, mixed>>
     */
    public function getDocuments(): array
    {
        return $this->documents;
    }

    public function findByProject(string $projectId): array
    {
        $documents = $this->filter(static function (array $document) use ($projectId): bool {
            return ($document['project_id'] ?? null) === $projectId;
        });
        usort($documents, static function (array $a, array $b): int {
            return self::seconds($b['created'] ?? null) <=> self::seconds($a['created'] ?? null);
        });

        return array_map([WidgetPage::class, 'fromDocument'], $documents);
    }

    public function findById(string $widgetPageId): array
    {
        $documents = $this->filter(static function (array $document) use ($widgetPageId): bool {
            return ($document['id'] ?? null) === $widgetPageId;
        });

        return array_map([WidgetPage::class, 'fromDocument'], $documents);
    }

    public function insert(array $document): void
    {
        $this->documents[] = $document;
    }

    public function upsert(string $internalId, array $set): void
    {
        unset($set['_id']);
        foreach ($this->documents as $index => $document) {
            if (($document['_id'] ?? null) === $internalId) {
                $this->documents[$index] = array_replace($document, $set);

                return;
            }
        }

        $this->documents[] = ['_id' => $internalId] + $set;
    }

    public function delete(string $widgetPageId, ?bool $draft = null): void
    {
        $this->documents = $this->filter(static function (array $document) use ($widgetPageId, $draft): bool {
            $matches = ($document['id'] ?? null) === $widgetPageId
                && ($draft === null || ($document['draft'] ?? null) === $draft);

            return !$matches;
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function filter(callable $keep): array
    {
        return array_values(array_filter($this->documents, $keep));
    }

    /**
     * @param mixed $value
     */
    private static function seconds($value): int
    {
        if ($value instanceof StoredTimestamp) {
            return $value->getSeconds();
        }

        return is_numeric($value) ? (int) $value : 0;
    }
}
