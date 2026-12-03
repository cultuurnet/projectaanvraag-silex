<?php

namespace App\LegacyWidget;

use App\Entity\Project;
use CultuurNet\ProjectAanvraag\Entity\Project as LegacyProject;

/**
 * The Silex project entity with the fields the widget renderer uses to choose the search API key.
 */
final class LegacyProjectFactory
{
    public function create(Project $project): LegacyProject
    {
        $legacyProject = new LegacyProject();
        $legacyProject->setId((int) $project->getId());
        $legacyProject->setStatus($project->getStatus());
        $legacyProject->setLiveApiKeySapi3($project->getLiveApiKeySapi3());
        $legacyProject->setTestApiKeySapi3($project->getTestApiKeySapi3());
        if ($project->getLiveClientId() !== null) {
            $legacyProject->setLiveClientId($project->getLiveClientId());
        }
        if ($project->getTestClientId() !== null) {
            $legacyProject->setTestClientId($project->getTestClientId());
        }

        return $legacyProject;
    }
}
