<?php

namespace App\Project;

use App\Entity\Project;
use App\IntegrationType\IntegrationType;
use App\IntegrationType\IntegrationTypeStorage;
use App\Widget\WidgetPageCounterInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Port of ProjectService::loadProject() in Silex, without the UiTiD v1 (CultureFeed) consumer data.
 */
final class ProjectLoader
{
    private EntityManagerInterface $entityManager;

    private IntegrationTypeStorage $integrationTypeStorage;

    private WidgetPageCounterInterface $widgetPageCounter;

    public function __construct(
        EntityManagerInterface $entityManager,
        IntegrationTypeStorage $integrationTypeStorage,
        WidgetPageCounterInterface $widgetPageCounter
    ) {
        $this->entityManager = $entityManager;
        $this->integrationTypeStorage = $integrationTypeStorage;
        $this->widgetPageCounter = $widgetPageCounter;
    }

    public function load(string $id): ?Project
    {
        if (!ctype_digit($id)) {
            return null;
        }

        $project = $this->entityManager->getRepository(Project::class)->find((int) $id);
        if ($project === null) {
            return null;
        }

        $integrationType = $this->integrationTypeStorage->load($project->getGroupId());
        if ($integrationType !== null) {
            $project->setGroup($integrationType);

            if ($integrationType->getActionButton() === IntegrationType::ACTION_BUTTON_WIDGETS) {
                $project->setTotalWidgets($this->widgetPageCounter->countForProject((int) $project->getId()));
            }

            $project->setSapiVersion($integrationType->getSapiVersion());
        }

        $project->fillInsightlyProjectId();

        return $project;
    }
}
