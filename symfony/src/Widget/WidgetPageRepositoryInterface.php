<?php

namespace App\Widget;

/**
 * Reads and writes the widget pages that Silex stores in MongoDB.
 *
 * A widget page id can have two documents: the published version and a draft. Each document has
 * its own "_id". Field values are PHP values, with StoredTimestamp for the BSON timestamps.
 */
interface WidgetPageRepositoryInterface
{
    /**
     * @return list<WidgetPage> All versions of the project's pages, newest first.
     */
    public function findByProject(string $projectId): array;

    /**
     * @return list<WidgetPage> All versions of the page, in storage order.
     */
    public function findById(string $widgetPageId): array;

    /**
     * @param array<string, mixed> $document
     */
    public function insert(array $document): void;

    /**
     * Writes the fields to the document with this "_id", and creates it when it no longer exists.
     *
     * @param array<string, mixed> $set
     */
    public function upsert(string $internalId, array $set): void;

    /**
     * Removes all versions of the page, or only its draft (true) or published (false) version.
     */
    public function delete(string $widgetPageId, ?bool $draft = null): void;
}
