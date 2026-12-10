<?php

namespace App\Controller;

use App\Entity\Project;
use App\LegacyWidget\LegacyProjectFactory;
use App\LegacyWidget\LegacyWidgetContainer;
use App\LegacyWidget\LegacyWidgetPageFactory;
use App\LegacyWidget\WidgetPageWriter;
use App\Security\ProjectVoter;
use App\Security\User;
use App\Widget\WidgetPageRepositoryInterface;
use CultuurNet\ProjectAanvraag\Widget\Entities\WidgetPageEntity;
use CultuurNet\ProjectAanvraag\Widget\RendererInterface;
use CultuurNet\ProjectAanvraag\Widget\WidgetPageEntityDeserializer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Security;

/**
 * Port of the write routes of the Silex CultuurNet\ProjectAanvraag\Widget\Controller\WidgetApiController.
 *
 * The 404 checks run in the order of the Silex route converters.
 */
final class WidgetPageWriteController
{
    private WidgetPageRepositoryInterface $repository;

    private LegacyWidgetPageFactory $widgetPageFactory;

    private WidgetPageWriter $writer;

    private LegacyWidgetContainer $legacyWidgets;

    private LegacyProjectFactory $legacyProjectFactory;

    private EntityManagerInterface $entityManager;

    private AuthorizationCheckerInterface $authorizationChecker;

    private Security $security;

    public function __construct(
        WidgetPageRepositoryInterface $repository,
        LegacyWidgetPageFactory $widgetPageFactory,
        WidgetPageWriter $writer,
        LegacyWidgetContainer $legacyWidgets,
        LegacyProjectFactory $legacyProjectFactory,
        EntityManagerInterface $entityManager,
        AuthorizationCheckerInterface $authorizationChecker,
        Security $security
    ) {
        $this->repository = $repository;
        $this->widgetPageFactory = $widgetPageFactory;
        $this->writer = $writer;
        $this->legacyWidgets = $legacyWidgets;
        $this->legacyProjectFactory = $legacyProjectFactory;
        $this->entityManager = $entityManager;
        $this->authorizationChecker = $authorizationChecker;
        $this->security = $security;
    }

    /**
     * Saves the posted page as the draft, or creates it. With ?render={widgetId} the response also has
     * a preview of that widget.
     */
    public function updateWidgetPage(Request $request, string $project): JsonResponse
    {
        $project = $this->loadProject($project);

        /** @var WidgetPageEntityDeserializer $deserializer */
        $deserializer = $this->legacyWidgets->get('widget_page_deserializer');
        $widgetPage = $deserializer->deserialize((string) $request->getContent());

        $this->verifyProjectAccess($project, $widgetPage);

        $draft = $widgetPage->getId() === null ? null : $this->findDraft((string) $widgetPage->getId());
        if ($draft === null) {
            $this->writer->create($widgetPage, $this->getUserId(), $this->getRequestTime($request));
        } else {
            $this->writer->update($draft, $widgetPage, $this->getUserId(), $this->getRequestTime($request));
        }

        $data = [
            'widgetPage' => $widgetPage->jsonSerialize(),
        ];

        if ($request->query->has('render')) {
            /** @var RendererInterface $renderer */
            $renderer = $this->legacyWidgets->get('widget_renderer');
            $renderer->setProject($this->legacyProjectFactory->create($project));
            $widget = $widgetPage->getWidget($request->query->get('render'));
            $data['preview'] = $widget ? $renderer->renderWidget($widget, '', $widgetPage->getLanguage()) : '';
        }

        return new JsonResponse($data);
    }

    public function publishWidgetPage(string $project, string $widgetPage): JsonResponse
    {
        $page = $this->loadDraft($widgetPage);
        $project = $this->loadProject($project);

        $this->verifyProjectAccess($project, $page);

        if ($page->isDraft()) {
            $this->writer->publish($page, $this->getUserId());
        }

        return new JsonResponse();
    }

    public function revertWidgetPage(string $project, string $widgetPage): JsonResponse
    {
        $page = $this->loadDraft($widgetPage);
        $project = $this->loadProject($project);

        $this->verifyProjectAccess($project, $page);

        if ($page->isDraft()) {
            $this->writer->revert($page);
        }

        return new JsonResponse();
    }

    public function upgradeWidgetPage(string $project, string $widgetPage): JsonResponse
    {
        $project = $this->loadProject($project);
        $page = $this->loadDraft($widgetPage);

        $this->verifyProjectAccess($project, $page);
        $this->writer->upgrade($page, $this->getUserId());

        return new JsonResponse();
    }

    public function deleteWidgetPage(string $project, string $widgetPage): JsonResponse
    {
        $project = $this->loadProject($project);
        $pages = $this->repository->findById($widgetPage);
        if ($pages === []) {
            throw new NotFoundHttpException('The widget page was not found');
        }
        $page = $this->widgetPageFactory->create($pages[0]);

        $this->verifyProjectAccess($project, $page);
        $this->writer->delete($page);

        return new JsonResponse();
    }

    /**
     * Port of WidgetApiController::verifyProjectAccess() with the edit permission.
     */
    private function verifyProjectAccess(Project $project, WidgetPageEntity $widgetPage): void
    {
        // A loose comparison like in Silex: the posted project id can be a string or a number.
        if ($widgetPage->getProjectId() != $project->getId()) {
            throw new \InvalidArgumentException('The widget page project id does not match the current project.');
        }

        if (!$this->authorizationChecker->isGranted(ProjectVoter::EDIT, $project)) {
            throw new AccessDeniedHttpException();
        }
    }

    private function loadDraft(string $id): WidgetPageEntity
    {
        $draft = $this->findDraft($id);
        if ($draft === null) {
            throw new NotFoundHttpException('The widget page was not found');
        }

        return $draft;
    }

    /**
     * The draft version of the page, or the published version when there is no draft.
     */
    private function findDraft(string $id): ?WidgetPageEntity
    {
        $pageToLoad = null;
        foreach ($this->repository->findById($id) as $page) {
            $pageToLoad = $page;
            if ($page->isDraft()) {
                break;
            }
        }

        if ($pageToLoad === null) {
            return null;
        }

        return $this->widgetPageFactory->create($pageToLoad);
    }

    private function loadProject(string $id): Project
    {
        $project = ctype_digit($id) ? $this->entityManager->find(Project::class, (int) $id) : null;
        if ($project === null) {
            throw new NotFoundHttpException('The project was not found');
        }

        return $project;
    }

    private function getUserId(): string
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedHttpException();
        }

        return $user->getId();
    }

    private function getRequestTime(Request $request): int
    {
        return (int) $request->server->get('REQUEST_TIME', time());
    }
}
