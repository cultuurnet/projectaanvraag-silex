<?php

namespace App\Widget;

interface WidgetPageCounterInterface
{
    public function countForProject(int $projectId): int;
}
