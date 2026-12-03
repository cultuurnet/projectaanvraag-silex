<?php

namespace App\Controller;

use App\Entity\Project;
use App\Security\ProjectVoter;
use App\Widget\WidgetPage;
use App\Widget\WidgetPageRepositoryInterface;
use App\Widget\WidgetPageSerializer;
use App\Widget\WidgetTypeDefinitions;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Port of the read routes of the Silex CultuurNet\ProjectAanvraag\Widget\Controller\WidgetApiController.
 */
final class WidgetApiController
{
    private WidgetTypeDefinitions $widgetTypeDefinitions;

    private WidgetPageRepositoryInterface $widgetPageRepository;

    private WidgetPageSerializer $widgetPageSerializer;

    private EntityManagerInterface $entityManager;

    private AuthorizationCheckerInterface $authorizationChecker;

    public function __construct(
        WidgetTypeDefinitions $widgetTypeDefinitions,
        WidgetPageRepositoryInterface $widgetPageRepository,
        WidgetPageSerializer $widgetPageSerializer,
        EntityManagerInterface $entityManager,
        AuthorizationCheckerInterface $authorizationChecker
    ) {
        $this->widgetTypeDefinitions = $widgetTypeDefinitions;
        $this->widgetPageRepository = $widgetPageRepository;
        $this->widgetPageSerializer = $widgetPageSerializer;
        $this->entityManager = $entityManager;
        $this->authorizationChecker = $authorizationChecker;
    }

    /**
     * The default settings per widget type, with the base url filled in in the header and footer.
     */
    public function getWidgetTypes(Request $request): JsonResponse
    {
        $types = [];
        foreach ($this->widgetTypeDefinitions->getDefaultSettings() as $id => $settings) {
            $types[$id] = $this->widgetPageSerializer->replaceBaseUrl($settings, $this->getBaseUrl($request));
        }

        return (new JsonResponse($types))->setSharedMaxAge(60 * 60 * 24);
    }

    /**
     * The pages of the project, keyed by id: the draft version when there is one, otherwise the published one.
     */
    public function getWidgetPages(Request $request, string $project): JsonResponse
    {
        $project = $this->loadProject($project);
        if (!$this->authorizationChecker->isGranted(ProjectVoter::VIEW, $project)) {
            throw new AccessDeniedHttpException();
        }

        $pages = [];
        foreach ($this->widgetPageRepository->findByProject((string) $project->getId()) as $page) {
            $id = (string) $page->getId();
            if ($page->isDraft() || empty($pages[$id])) {
                $pages[$id] = $page;
            }
        }

        $baseUrl = $this->getBaseUrl($request);
        $serialized = array_map(function (WidgetPage $page) use ($baseUrl): array {
            return $this->widgetPageSerializer->serialize($page, $baseUrl);
        }, $pages);

        return (new JsonResponse($serialized))->setSharedMaxAge(0);
    }

    /**
     * The draft version of the page, or the published version when there is no draft.
     */
    public function getWidgetPage(Request $request, string $project, string $widgetPage): JsonResponse
    {
        $project = $this->loadProject($project);
        $page = $this->loadDraft($widgetPage);

        if ($page->getProjectId() !== (string) $project->getId()) {
            throw new \InvalidArgumentException('The widget page project id does not match the current project.');
        }

        if (!$this->authorizationChecker->isGranted(ProjectVoter::VIEW, $project)) {
            throw new AccessDeniedHttpException();
        }

        return new JsonResponse($this->widgetPageSerializer->serialize($page, $this->getBaseUrl($request)));
    }

    private function getBaseUrl(Request $request): string
    {
        return $request->getScheme() . '://' . $request->getHost() . $request->getBaseUrl();
    }

    private function loadProject(string $id): Project
    {
        $project = ctype_digit($id) ? $this->entityManager->find(Project::class, (int) $id) : null;
        if ($project === null) {
            throw new NotFoundHttpException('The project was not found');
        }

        return $project;
    }

    private function loadDraft(string $id): WidgetPage
    {
        $pageToLoad = null;
        foreach ($this->widgetPageRepository->findById($id) as $page) {
            if ($page->isDraft()) {
                return $page;
            }

            $pageToLoad = $page;
        }

        if ($pageToLoad === null) {
            throw new NotFoundHttpException('The widget page was not found');
        }

        return $pageToLoad;
    }
}
