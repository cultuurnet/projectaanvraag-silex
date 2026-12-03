<?php

namespace App\Widget;

/**
 * Reads the widget pages that Silex stores in MongoDB.
 *
 * A widget page id can have two documents: the published version and a draft.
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
}
