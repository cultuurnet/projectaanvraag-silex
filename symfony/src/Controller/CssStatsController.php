<?php

namespace App\Controller;

use App\CssStats\CssStatsScraper;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Port of WidgetApiController::getCssStats() of Silex.
 */
final class CssStatsController
{
    private CssStatsScraper $scraper;

    public function __construct(CssStatsScraper $scraper)
    {
        $this->scraper = $scraper;
    }

    public function getCssStats(Request $request): JsonResponse
    {
        $url = $request->query->get('url');
        if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('Provide a valid URL to scrape.');
        }

        $response = new JsonResponse($this->scraper->getCssStatsFromUrl($url));
        $response->setTtl(86400);

        return $response;
    }
}
