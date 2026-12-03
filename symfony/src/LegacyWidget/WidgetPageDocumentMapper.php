<?php

namespace App\LegacyWidget;

use App\Widget\StoredTimestamp;
use App\Widget\WidgetPage;
use CultuurNet\ProjectAanvraag\Widget\Entities\WidgetPageEntity;
use CultuurNet\ProjectAanvraag\Widget\LayoutInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Maps the Silex WidgetPageEntity to its MongoDB document the way Doctrine ODM 1.1 did.
 *
 * - Reading casts the stored values with the ODM field types (string, int, bool, timestamp).
 * - Writing sets all fields that are not null, in the order of the mapping. Silex loaded pages
 *   in a way ODM did not track, so it also upserted existing pages with all their fields and
 *   never removed a field that became null.
 * - A new timestamp gets the next increment of a counter, like MongoTimestamp of the
 *   mongo-php-adapter. A loaded timestamp keeps its increment.
 */
final class WidgetPageDocumentMapper implements ResetInterface
{
    /**
     * Entity property => [document field, ODM type], in the order of the ODM mapping.
     */
    private const FIELDS = [
        'internalId' => ['_id', 'string'],
        'id' => ['id', 'string'],
        'version' => ['version', 'int'],
        'title' => ['title', 'string'],
        'rows' => ['rows', 'page_rows'],
        'draft' => ['draft', 'bool'],
        'projectId' => ['project_id', 'string'],
        'created' => ['created', 'timestamp'],
        'createdBy' => ['created_by', 'string'],
        'lastUpdated' => ['last_updated', 'timestamp'],
        'lastUpdatedBy' => ['last_updated_by', 'string'],
        'css' => ['css', 'string'],
        'selectedTheme' => ['selectedTheme', 'string'],
        'mobile' => ['mobile', 'bool'],
        'jquery' => ['jquery', 'bool'],
        'language' => ['language', 'string'],
    ];

    private int $timestampIncrement = 0;

    /**
     * The increments start at 0 in every request, like in a new PHP process.
     */
    public function reset(): void
    {
        $this->timestampIncrement = 0;
    }

    /**
     * Sets the entity properties from a stored document, except the rows.
     */
    public function hydrate(WidgetPageEntity $entity, WidgetPage $page): void
    {
        $document = $page->getDocument();
        $values = [];
        foreach (self::FIELDS as $property => [$field, $type]) {
            if ($type === 'page_rows' || !isset($document[$field])) {
                continue;
            }

            $values[$property] = $this->toPhpValue($document[$field], $type);
        }

        $this->setProperties($entity, $values);
    }

    public function setInternalId(WidgetPageEntity $entity, string $internalId): void
    {
        $this->setProperties($entity, ['internalId' => $internalId]);
    }

    public function getInternalId(WidgetPageEntity $entity): ?string
    {
        $internalId = $this->getProperties($entity)['internalId'];

        return $internalId === null ? null : (string) $internalId;
    }

    /**
     * All fields that are not null.
     *
     * @return array<string, mixed>
     */
    public function toDocument(WidgetPageEntity $entity): array
    {
        $document = [];
        foreach ($this->getProperties($entity) as $property => $value) {
            if ($value !== null && isset(self::FIELDS[$property])) {
                [$field, $type] = self::FIELDS[$property];
                $document[$field] = $this->toDatabaseValue($value, $type);
            }
        }

        return $this->ordered($document);
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    private function toPhpValue($value, string $type)
    {
        switch ($type) {
            case 'int':
                return is_array($value) ? (int) (bool) $value : (int) $value;
            case 'bool':
                return (bool) $value;
            case 'timestamp':
                return $value;
            default:
                return is_scalar($value) || $value instanceof StoredTimestamp ? (string) $value : $value;
        }
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    private function toDatabaseValue($value, string $type)
    {
        switch ($type) {
            case 'int':
                return (int) $value;
            case 'bool':
                return (bool) $value;
            case 'timestamp':
                if ($value instanceof StoredTimestamp) {
                    return $value;
                }

                return new StoredTimestamp((int) $value, $this->timestampIncrement++);
            case 'page_rows':
                $rows = [];
                foreach (is_array($value) ? $value : [] as $row) {
                    /** @var LayoutInterface $row */
                    $rows[] = $row->jsonSerialize();
                }

                return $rows;
            default:
                return (string) $value;
        }
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function ordered(array $fields): array
    {
        $ordered = [];
        foreach (self::FIELDS as [$field]) {
            if (array_key_exists($field, $fields)) {
                $ordered[$field] = $fields[$field];
            }
        }

        return $ordered;
    }

    /**
     * @return array<string, mixed>
     */
    private function getProperties(WidgetPageEntity $entity): array
    {
        $read = function (): array {
            return get_object_vars($this);
        };

        /** @var array<string, mixed> $properties */
        $properties = \Closure::bind($read, $entity, WidgetPageEntity::class)();

        return $properties;
    }

    /**
     * @param array<string, mixed> $values
     */
    private function setProperties(WidgetPageEntity $entity, array $values): void
    {
        $write = function (array $values): void {
            foreach ($values as $property => $value) {
                $this->{$property} = $value;
            }
        };

        \Closure::bind($write, $entity, WidgetPageEntity::class)($values);
    }
}
