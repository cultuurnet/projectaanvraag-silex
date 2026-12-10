<?php

namespace App\Tests\Fixtures;

use App\Widget\WidgetPageCounterInterface;

final class FakeWidgetPageCounter implements WidgetPageCounterInterface
{
    /**
     * @var array<int, int>
     */
    private array $counts = [];

    public function setCount(int $projectId, int $count): void
    {
        $this->counts[$projectId] = $count;
    }

    public function countForProject(int $projectId): int
    {
        return $this->counts[$projectId] ?? 0;
    }
}
