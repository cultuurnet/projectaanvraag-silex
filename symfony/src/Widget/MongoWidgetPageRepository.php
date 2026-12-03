<?php

namespace App\Widget;

use MongoDB\BSON\Timestamp;
use MongoDB\Client;
use MongoDB\Collection;

/**
 * Reads the WidgetPage documents of the Silex WidgetPageEntity without Doctrine ODM.
 */
final class MongoWidgetPageRepository implements WidgetPageRepositoryInterface
{
    private const COLLECTION = 'WidgetPage';

    private const TYPE_MAP = ['root' => 'array', 'document' => 'array', 'array' => 'array'];

    private string $uri;

    private string $database;

    private ?Collection $collection = null;

    public function __construct(string $uri, string $database)
    {
        $this->uri = $uri;
        $this->database = $database;
    }

    public function findByProject(string $projectId): array
    {
        return $this->find(['project_id' => $projectId], ['sort' => ['created' => -1]]);
    }

    public function findById(string $widgetPageId): array
    {
        return $this->find(['id' => $widgetPageId], []);
    }

    public function insert(array $document): void
    {
        $this->getCollection()->insertOne($this->toBson($document));
    }

    public function upsert(string $internalId, array $set): void
    {
        unset($set['_id']);
        $this->getCollection()->updateOne(['_id' => $internalId], ['$set' => $this->toBson($set)], ['upsert' => true]);
    }

    public function delete(string $widgetPageId, ?bool $draft = null): void
    {
        $filter = ['id' => $widgetPageId];
        if ($draft !== null) {
            $filter['draft'] = $draft;
        }

        $this->getCollection()->deleteMany($filter);
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function toBson(array $fields): array
    {
        foreach ($fields as $name => $value) {
            if ($value instanceof StoredTimestamp) {
                $fields[$name] = new Timestamp($value->getIncrement(), $value->getSeconds());
            }
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $filter
     * @param array<string, mixed> $options
     *
     * @return list<WidgetPage>
     */
    private function find(array $filter, array $options): array
    {
        $pages = [];
        foreach ($this->getCollection()->find($filter, $options + ['typeMap' => self::TYPE_MAP]) as $document) {
            /** @var array<string, mixed> $document */
            $pages[] = WidgetPage::fromDocument($this->convertTimestamps($document));
        }

        return $pages;
    }

    /**
     * Silex stores "created" and "last_updated" as BSON timestamps.
     *
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed>
     */
    private function convertTimestamps(array $document): array
    {
        foreach (['created', 'last_updated'] as $field) {
            if (($document[$field] ?? null) instanceof Timestamp) {
                $document[$field] = new StoredTimestamp(
                    $document[$field]->getTimestamp(),
                    $document[$field]->getIncrement()
                );
            }
        }

        return $document;
    }

    private function getCollection(): Collection
    {
        if ($this->collection === null) {
            $this->collection = (new Client($this->uri))->selectCollection($this->database, self::COLLECTION);
        }

        return $this->collection;
    }
}
