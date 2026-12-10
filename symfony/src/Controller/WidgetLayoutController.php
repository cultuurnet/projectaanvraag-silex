<?php

namespace App\Controller;

use App\LegacyWidget\LegacyWidgetContainer;
use App\LegacyWidget\LegacyWidgetPageFactory;
use App\Widget\WidgetPageRepositoryInterface;
use CultuurNet\ProjectAanvraag\Widget\Entities\WidgetPageEntity;
use CultuurNet\ProjectAanvraag\Widget\JavascriptResponse;
use CultuurNet\ProjectAanvraag\Widget\RendererInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Port of WidgetController::renderPage() of Silex: the javascript that customer websites embed to show a page.
 *
 * Like Silex, the javascript is written to web/widgets/layout (the path of the request) and served from there
 * on the next request. Version 2 pages are served from the legacy host, unless the current version is forced.
 */
final class WidgetLayoutController
{
    private WidgetPageRepositoryInterface $widgetPageRepository;

    private LegacyWidgetPageFactory $widgetPageFactory;

    private LegacyWidgetContainer $legacyWidgets;

    private string $webDirectory;

    private string $legacyHost;

    private bool $debug;

    public function __construct(
        WidgetPageRepositoryInterface $widgetPageRepository,
        LegacyWidgetPageFactory $widgetPageFactory,
        LegacyWidgetContainer $legacyWidgets,
        string $webDirectory,
        string $legacyHost,
        bool $debug
    ) {
        $this->widgetPageRepository = $widgetPageRepository;
        $this->widgetPageFactory = $widgetPageFactory;
        $this->legacyWidgets = $legacyWidgets;
        $this->webDirectory = $webDirectory;
        $this->legacyHost = $legacyHost;
        $this->debug = $debug;
    }

    public function renderPage(Request $request, string $widgetPage): Response
    {
        return $this->render($request, $widgetPage, false);
    }

    /**
     * The v3 route: always the current version, also for version 2 pages.
     */
    public function renderPageForceCurrent(Request $request, string $widgetPage): Response
    {
        return $this->render($request, $widgetPage, true);
    }

    private function render(Request $request, string $widgetPageId, bool $forceCurrent): Response
    {
        $page = $this->loadPage($request, $widgetPageId);

        if (strpos((string) $request->headers->get('referer'), 'forceCurrent=true') !== false) {
            $forceCurrent = true;
        }

        // Determine directory path to store js files.
        $file = $this->webDirectory . $request->getPathInfo();
        $directory = dirname($file);
        $pageId = (string) $page->getId();

        // Check if js file exists.
        if (file_exists($directory . '/' . $pageId . '.js')) {
            return new Response((string) file_get_contents($directory . '/' . $pageId . '.js'));
        }

        // A loose comparison like in Silex: the version can be a string.
        if ($page->getVersion() != 3 && !$forceCurrent) {
            // Retrieve file from old host URL.
            $jsContent = @file_get_contents($this->legacyHost . '/widgets/layout/' . $pageId . '.js');
            if ($jsContent === false) {
                throw new \RuntimeException('Could not load the javascript of the page from the legacy host.');
            }
        } else {
            /** @var RendererInterface $renderer */
            $renderer = $this->legacyWidgets->get('widget_renderer');
            // The docblock of JavascriptResponse says int, but the content is the HTML of the page.
            // @phpstan-ignore argument.type
            $javascriptResponse = new JavascriptResponse($request, $renderer, $renderer->renderPage($page), $page);
            $jsContent = (string) $javascriptResponse->getContent();
        }

        // Only write the javascript files, when we are not in debug mode.
        if (!$this->debug && $jsContent !== '') {
            if (!file_exists($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($file, $jsContent);
        }

        return new Response($jsContent);
    }

    /**
     * The first stored version of the page, like the Silex route converter. The page is also stored in the
     * request, where SearchResultsQueryAlterListener looks for it.
     */
    private function loadPage(Request $request, string $id): WidgetPageEntity
    {
        $pages = $this->widgetPageRepository->findById($id);
        if ($pages === []) {
            throw new NotFoundHttpException('The widget page was not found');
        }

        $page = $this->widgetPageFactory->create($pages[0]);
        $request->attributes->set('widgetPage', $page);

        return $page;
    }
}
