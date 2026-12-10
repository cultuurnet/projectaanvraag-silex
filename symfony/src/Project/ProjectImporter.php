<?php

namespace App\Project;

use App\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Port of the Silex ImportProjectCommandHandler: creates or updates the project of a publiq-platform integration.
 */
final class ProjectImporter
{
    private EntityManagerInterface $entityManager;

    private LoggerInterface $logger;

    public function __construct(EntityManagerInterface $entityManager, LoggerInterface $logger)
    {
        $this->entityManager = $entityManager;
        $this->logger = $logger;
    }

    public function import(ImportProject $import): void
    {
        $this->logger->debug('Start handling ImportProject for ' . $import->name);

        $project = $this->entityManager->getRepository(Project::class)
            ->findOneBy(['platformUuid' => $import->platformUuid]);
        if ($project === null) {
            $project = Project::forPlatformIntegration($import->platformUuid, $import->userId, $import->groupId);
        }

        $project->setName($import->name);
        $project->setDescription($import->description);
        $project->setStatus($import->state);

        // The client ids are the only way widgets authenticate against search api 3, so keep them in sync on
        // every import instead of only on creation.
        $project->setTestClientId($import->testClientId);
        $project->setLiveClientId($import->liveClientId);

        // Integrations without UiTiDv1 consumers report no search api 3 keys. Never let such an import wipe the
        // keys of a project that still has working ones.
        if ($import->testApiKeySapi3 !== null) {
            $project->setTestApiKeySapi3($import->testApiKeySapi3);
        }
        if ($import->liveApiKeySapi3 !== null) {
            $project->setLiveApiKeySapi3($import->liveApiKeySapi3);
        }

        $this->entityManager->persist($project);
        $this->entityManager->flush();

        $this->logger->debug('Finished handling ImportProject for ' . $import->name);
    }
}
