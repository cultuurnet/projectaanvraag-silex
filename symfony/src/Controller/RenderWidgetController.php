<?php

namespace App\Controller;

use App\Entity\Project;
use App\LegacyWidget\LegacyWidgetContainer;
use App\LegacyWidget\LegacyWidgetPageFactory;
use App\Widget\WidgetPage;
use App\Widget\WidgetPageRepositoryInterface;
use CultuurNet\ProjectAanvraag\Entity\Project as LegacyProject;
use CultuurNet\ProjectAanvraag\Widget\RendererInterface;
use CultuurNet\ProjectAanvraag\Widget\WidgetTypeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Port of WidgetController::renderWidget() of Silex, which renders one widget of a page as JSON(P).
 *
 * The widgets are rendered by the Silex classes in src/Widget, see App\LegacyWidget.
 */
final class RenderWidgetController
{
    private WidgetPageRepositoryInterface $widgetPageRepository;

    private LegacyWidgetPageFactory $widgetPageFactory;

    private LegacyWidgetContainer $legacyWidgets;

    private EntityManagerInterface $entityManager;

    public function __construct(
        WidgetPageRepositoryInterface $widgetPageRepository,
        LegacyWidgetPageFactory $widgetPageFactory,
        LegacyWidgetContainer $legacyWidgets,
        EntityManagerInterface $entityManager
    ) {
        $this->widgetPageRepository = $widgetPageRepository;
        $this->widgetPageFactory = $widgetPageFactory;
        $this->legacyWidgets = $legacyWidgets;
        $this->entityManager = $entityManager;
    }

    /**
     * Renders a widget of the draft version of the page, or of the published version when there is no draft.
     */
    public function renderDraft(Request $request, string $widgetPage, string $widgetId): JsonResponse
    {
        $page = $this->widgetPageFactory->create($this->loadDraft($widgetPage));
        // Like the Silex route converter. SearchResultsQueryAlterListener reads the page from here.
        $request->attributes->set('widgetPage', $page);
        $project = $this->loadProject((string) $page->getProjectId());

        /** @var RendererInterface $renderer */
        $renderer = $this->legacyWidgets->get('widget_renderer');
        $renderer->setProject($project);

        $preferredLanguage = !empty($page->getLanguage()) ? $page->getLanguage() : 'nl';

        $response = new JsonResponse([
            'data' => $renderer->renderWidget($this->getWidget($page->getRows(), $widgetId), '', $preferredLanguage),
        ]);

        if ($request->query->has('callback')) {
            $response->setCallback((string) $request->query->get('callback'));
        }

        return $response;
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

    /**
     * The Silex project entity with the fields the renderer uses to choose the search API key.
     */
    private function loadProject(string $id): LegacyProject
    {
        $project = ctype_digit($id) ? $this->entityManager->find(Project::class, (int) $id) : null;
        if ($project === null) {
            throw new NotFoundHttpException('The project was not found');
        }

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

    /**
     * @param mixed $rows
     */
    private function getWidget($rows, string $widgetId): WidgetTypeInterface
    {
        foreach (is_array($rows) ? $rows : [] as $row) {
            if ($row->hasWidget($widgetId)) {
                return $row->getWidget($widgetId);
            }
        }

        throw new NotFoundHttpException();
    }
}
