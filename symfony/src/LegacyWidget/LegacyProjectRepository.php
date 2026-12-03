<?php

namespace App\LegacyWidget;

use App\Entity\Project;
use CultuurNet\ProjectAanvraag\Entity\Project as LegacyProject;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Stands in for the Doctrine project repository of Silex in the widget Renderer, which looks up
 * the project of a page with findOneBy(['id' => $projectId]) to render the layout javascript.
 */
final class LegacyProjectRepository
{
    private EntityManagerInterface $entityManager;

    private LegacyProjectFactory $legacyProjectFactory;

    public function __construct(EntityManagerInterface $entityManager, LegacyProjectFactory $legacyProjectFactory)
    {
        $this->entityManager = $entityManager;
        $this->legacyProjectFactory = $legacyProjectFactory;
    }

    /**
     * @param array{id?: mixed} $criteria
     */
    public function findOneBy(array $criteria): ?LegacyProject
    {
        $id = is_scalar($criteria['id'] ?? null) ? (string) $criteria['id'] : '';
        $project = ctype_digit($id) ? $this->entityManager->find(Project::class, (int) $id) : null;

        return $project === null ? null : $this->legacyProjectFactory->create($project);
    }
}
