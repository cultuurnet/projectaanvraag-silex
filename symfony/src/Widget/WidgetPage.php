<?php

namespace App\Widget;

/**
 * A stored widget page, with its fields cast the way Doctrine ODM hydrated the Silex WidgetPageEntity.
 */
final class WidgetPage
{
    private ?string $id;

    private ?string $projectId;

    private bool $draft;

    /**
     * @var array<string, mixed>
     */
    private array $document;

    /**
     * @param array<string, mixed> $document
     */
    private function __construct(array $document)
    {
        $this->document = $document;
        $this->id = $this->string('id');
        $this->projectId = $this->string('project_id');
        $this->draft = (bool) ($document['draft'] ?? false);
    }

    /**
     * @param array<string, mixed> $document A raw WidgetPage document, with timestamps as StoredTimestamp or seconds.
     */
    public static function fromDocument(array $document): self
    {
        return new self($document);
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getProjectId(): ?string
    {
        return $this->projectId;
    }

    public function isDraft(): bool
    {
        return $this->draft;
    }

    /**
     * @return mixed
     */
    public function get(string $field)
    {
        return $this->document[$field] ?? null;
    }

    public function string(string $field): ?string
    {
        $value = $this->get($field);

        return is_scalar($value) || $value instanceof StoredTimestamp ? (string) $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDocument(): array
    {
        return $this->document;
    }
}
