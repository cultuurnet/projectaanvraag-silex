<?php

namespace App\Controller;

use App\Project\ProjectLoader;
use App\Security\ProjectVoter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Port of the routes of the Silex CultuurNet\ProjectAanvraag\Project\Controller\ProjectController that are used.
 */
final class ProjectController
{
    private ProjectLoader $projectLoader;

    private AuthorizationCheckerInterface $authorizationChecker;

    public function __construct(ProjectLoader $projectLoader, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->projectLoader = $projectLoader;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function getProject(string $id): JsonResponse
    {
        $project = $this->projectLoader->load($id);
        if ($project === null) {
            throw new NotFoundHttpException('The project was not found');
        }

        if (!$this->authorizationChecker->isGranted(ProjectVoter::VIEW, $project)) {
            throw new AccessDeniedHttpException();
        }

        return new JsonResponse($project);
    }
}
