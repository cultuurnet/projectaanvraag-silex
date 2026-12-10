<?php

namespace App\Controller;

use App\Entity\Project;
use App\Platform\PlatformClientInterface;
use App\Security\SessionLogin;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Port of the Silex OpenProjectController: publiq-platform sends users here to open the widgets of an
 * integration. It logs the user in with the id token and redirects to the project in widget-beheer.
 */
final class OpenProjectController
{
    private EntityManagerInterface $entityManager;

    private PlatformClientInterface $platformClient;

    private SessionLogin $sessionLogin;

    private string $widgetUrl;

    public function __construct(
        EntityManagerInterface $entityManager,
        PlatformClientInterface $platformClient,
        SessionLogin $sessionLogin,
        string $widgetUrl
    ) {
        $this->entityManager = $entityManager;
        $this->platformClient = $platformClient;
        $this->sessionLogin = $sessionLogin;
        $this->widgetUrl = $widgetUrl;
    }

    public function openProject(Request $request, string $uuid): RedirectResponse
    {
        $idToken = $request->get('idToken');
        if (!is_string($idToken) || !$this->platformClient->isValidToken($idToken)) {
            throw new \Exception('Invalid token');
        }

        $this->sessionLogin->logIn($request->getSession(), $idToken);

        $project = $this->entityManager->getRepository(Project::class)->findOneBy(['platformUuid' => $uuid]);
        if ($project === null) {
            throw new \Exception('Project not found with platformUuid ' . $uuid . ' not found');
        }

        return new RedirectResponse($this->widgetUrl . '/project/' . $project->getId());
    }
}
