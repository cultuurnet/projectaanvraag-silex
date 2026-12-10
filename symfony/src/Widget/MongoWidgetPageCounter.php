<?php

namespace App\Widget;

use MongoDB\Client;

/**
 * Port of ProjectService::getTotalWidgetsForProject() in Silex.
 */
final class MongoWidgetPageCounter implements WidgetPageCounterInterface
{
    // Silex counts in the "widgets" database, whatever database config.yml names.
    private const DATABASE = 'widgets';
    private const COLLECTION = 'WidgetPage';

    private string $uri;

    private ?Client $client = null;

    public function __construct(string $uri)
    {
        $this->uri = $uri;
    }

    public function countForProject(int $projectId): int
    {
        if ($this->client === null) {
            $this->client = new Client($this->uri);
        }

        return $this->client
            ->selectCollection(self::DATABASE, self::COLLECTION)
            ->countDocuments(['project_id' => (string) $projectId]);
    }
}
