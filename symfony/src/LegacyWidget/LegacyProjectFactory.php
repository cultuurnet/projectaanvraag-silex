<?php

namespace App\LegacyWidget;

use App\Entity\Project;
use CultuurNet\ProjectAanvraag\Entity\Project as LegacyProject;

/**
 * The Silex project entity with the fields the widget renderer uses: the search API key and the
 * name and consumer key in the settings of the layout javascript.
 */
final class LegacyProjectFactory
{
    public function create(Project $project): LegacyProject
    {
        $legacyProject = new LegacyProject();
        $legacyProject->setId((int) $project->getId());
        $legacyProject->setStatus($project->getStatus());
        // Like Doctrine in Silex, a project without a name has null. The Silex docblock says string.
        // @phpstan-ignore argument.type
        $legacyProject->setName($project->getName());
        if ($project->getLiveConsumerKey() !== null) {
            $legacyProject->setLiveConsumerKey($project->getLiveConsumerKey());
        }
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
