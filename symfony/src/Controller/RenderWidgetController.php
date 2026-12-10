<?php

namespace App\Controller;

use App\ArticleLinker\ArticleLinkPublisher;
use App\Entity\Project;
use App\LegacyWidget\LegacyProjectFactory;
use App\LegacyWidget\LegacyWidgetContainer;
use App\LegacyWidget\LegacyWidgetPageFactory;
use App\Widget\WidgetPage;
use App\Widget\WidgetPageRepositoryInterface;
use CultuurNet\ProjectAanvraag\Entity\Project as LegacyProject;
use CultuurNet\ProjectAanvraag\Widget\Entities\WidgetPageEntity;
use CultuurNet\ProjectAanvraag\Widget\RendererInterface;
use CultuurNet\ProjectAanvraag\Widget\WidgetType\Facets;
use CultuurNet\ProjectAanvraag\Widget\WidgetType\SearchResults;
use CultuurNet\ProjectAanvraag\Widget\WidgetTypeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Port of the render routes of the Silex WidgetController, which render widgets of a page as JSON(P).
 *
 * The widgets are rendered by the Silex classes in src/Widget, see App\LegacyWidget.
 */
final class RenderWidgetController
{
    private WidgetPageRepositoryInterface $widgetPageRepository;

    private LegacyWidgetPageFactory $widgetPageFactory;

    private LegacyWidgetContainer $legacyWidgets;

    private EntityManagerInterface $entityManager;

    private LegacyProjectFactory $legacyProjectFactory;

    private ArticleLinkPublisher $articleLinkPublisher;

    public function __construct(
        WidgetPageRepositoryInterface $widgetPageRepository,
        LegacyWidgetPageFactory $widgetPageFactory,
        LegacyWidgetContainer $legacyWidgets,
        EntityManagerInterface $entityManager,
        LegacyProjectFactory $legacyProjectFactory,
        ArticleLinkPublisher $articleLinkPublisher
    ) {
        $this->widgetPageRepository = $widgetPageRepository;
        $this->widgetPageFactory = $widgetPageFactory;
        $this->legacyWidgets = $legacyWidgets;
        $this->entityManager = $entityManager;
        $this->legacyProjectFactory = $legacyProjectFactory;
        $this->articleLinkPublisher = $articleLinkPublisher;
    }

    /**
     * Renders a widget of the page. Like Silex, this is the first stored version: normally the published one.
     */
    public function renderWidget(Request $request, string $widgetPage, string $widgetId): JsonResponse
    {
        return $this->render($request, $this->loadPage($request, $this->loadFirst($widgetPage)), $widgetId, '');
    }

    /**
     * Renders a tips widget for the given cdbids (space separated), and creates article links for the page
     * in ?origin that embeds them.
     */
    public function renderTipsEmbed(Request $request, string $widgetPage, string $widgetId, string $cdbid): JsonResponse
    {
        return $this->render($request, $this->loadPage($request, $this->loadFirst($widgetPage)), $widgetId, $cdbid);
    }

    /**
     * Renders a widget of the draft version of the page, or of the published version when there is no draft.
     */
    public function renderDraft(Request $request, string $widgetPage, string $widgetId): JsonResponse
    {
        return $this->render($request, $this->loadPage($request, $this->loadDraft($widgetPage)), $widgetId, '');
    }

    /**
     * Port of WidgetController::renderSearchResultsWidgetWithFacets(): a search results widget and the facets
     * that filter it.
     */
    public function renderSearchResultsWithFacets(Request $request, string $widgetPage, string $widgetId): JsonResponse
    {
        $page = $this->loadPage($request, $this->loadFirst($widgetPage));

        // The search form was submitted on another page: its filters also apply.
        $submittedPageId = $request->query->get('submitted_page');
        if ($request->query->has('submitted_page') && $submittedPageId !== $page->getId()) {
            $submittedPages = $this->widgetPageRepository->findById((string) $submittedPageId);
            if ($submittedPages !== []) {
                $request->attributes->set('submittedPage', $this->widgetPageFactory->create($submittedPages[0]));
            }
        }

        $searchResultsWidget = null;
        $facetWidgets = [];
        foreach ((array) $page->getRows() as $row) {
            foreach ($row->getWidgets() as $id => $widget) {
                $id = (string) $id;
                if ($id === $widgetId) {
                    $searchResultsWidget = $widget;
                }

                if ($widget instanceof Facets && $widget->getTargetedSearchResultsWidgetId() === $widgetId) {
                    $facetWidgets[$id] = $widget;
                }
            }
        }

        if (!$searchResultsWidget instanceof SearchResults) {
            throw new NotFoundHttpException();
        }

        $renderer = $this->getRenderer($page);
        $preferredLanguage = $this->getPreferredLanguage($page);

        $renderedWidgets = [
            'search_results' => $renderer->renderWidget($searchResultsWidget, '', $preferredLanguage),
            'facets' => [],
            'preferredLanguage' => $preferredLanguage,
        ];

        $searchResult = $searchResultsWidget->getSearchResult();
        foreach ($facetWidgets as $facetWidgetId => $facetWidget) {
            $facetWidget->setSearchResult($searchResult);
            $renderedWidgets['facets'][$facetWidgetId] = $renderer->renderWidget($facetWidget, '', $preferredLanguage);
        }

        return $this->createResponse($request, $renderedWidgets);
    }

    /**
     * Port of WidgetController::renderDetailPage(): the detail page of the event in ?cdbid.
     */
    public function renderDetail(Request $request, string $widgetPage, string $widgetId): JsonResponse
    {
        $page = $this->loadPage($request, $this->loadFirst($widgetPage));

        $widget = $this->getWidget($page->getRows(), $widgetId);
        if (!$widget instanceof SearchResults) {
            throw new NotFoundHttpException();
        }

        $renderer = $this->getRenderer($page);
        $html = $renderer->renderDetailPage($widget, $this->getPreferredLanguage($page));

        // Make sure characters are correctly encoded otherwise the app could crash.
        return $this->createResponse($request, mb_convert_encoding($html, 'UTF-8', 'UTF-8'));
    }

    /**
     * Port of WidgetController::renderWidget().
     */
    private function render(Request $request, WidgetPageEntity $page, string $widgetId, string $cdbid): JsonResponse
    {
        $project = $this->loadProject((string) $page->getProjectId());

        $origin = $request->query->get('origin');
        if ($cdbid !== '' && is_string($origin) && $origin !== '') {
            foreach (explode(' ', $cdbid) as $id) {
                $this->articleLinkPublisher->publish($origin, $id);
            }
        }

        /** @var RendererInterface $renderer */
        $renderer = $this->legacyWidgets->get('widget_renderer');
        $renderer->setProject($project);

        $widget = $this->getWidget($page->getRows(), $widgetId);

        return $this->createResponse(
            $request,
            $renderer->renderWidget($widget, $cdbid, $this->getPreferredLanguage($page))
        );
    }

    /**
     * Like the Silex route converter. SearchResultsQueryAlterListener reads the page from the request.
     */
    private function loadPage(Request $request, WidgetPage $page): WidgetPageEntity
    {
        $entity = $this->widgetPageFactory->create($page);
        $request->attributes->set('widgetPage', $entity);

        return $entity;
    }

    private function getRenderer(WidgetPageEntity $page): RendererInterface
    {
        $project = $this->loadProject((string) $page->getProjectId());

        /** @var RendererInterface $renderer */
        $renderer = $this->legacyWidgets->get('widget_renderer');
        $renderer->setProject($project);

        return $renderer;
    }

    private function getPreferredLanguage(WidgetPageEntity $page): string
    {
        return !empty($page->getLanguage()) ? (string) $page->getLanguage() : 'nl';
    }

    /**
     * @param mixed $data
     */
    private function createResponse(Request $request, $data): JsonResponse
    {
        $response = new JsonResponse(['data' => $data]);

        // If this is a jsonp request, set the requested callback.
        if ($request->query->has('callback')) {
            $response->setCallback((string) $request->query->get('callback'));
        }

        return $response;
    }

    /**
     * The first stored version of the page, like WidgetPageConverter::convert() in Silex.
     */
    private function loadFirst(string $id): WidgetPage
    {
        $pages = $this->widgetPageRepository->findById($id);
        if ($pages === []) {
            throw new NotFoundHttpException('The widget page was not found');
        }

        return $pages[0];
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

    private function loadProject(string $id): LegacyProject
    {
        $project = ctype_digit($id) ? $this->entityManager->find(Project::class, (int) $id) : null;
        if ($project === null) {
            throw new NotFoundHttpException('The project was not found');
        }

        return $this->legacyProjectFactory->create($project);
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
