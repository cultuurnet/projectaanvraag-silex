<?php

namespace App\Controller;

use App\LegacyWidget\LegacyWidgetContainer;
use CultuurNet\ProjectAanvraag\Widget\RegionService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Port of WidgetController::getRegionAutocompleteResult() of Silex, for the search form widget.
 *
 * The matching is done by the shared Silex RegionService.
 */
final class RegionController
{
    private LegacyWidgetContainer $legacyWidgets;

    public function __construct(LegacyWidgetContainer $legacyWidgets)
    {
        $this->legacyWidgets = $legacyWidgets;
    }

    public function autocomplete(Request $request, string $searchString, string $language = 'nl'): JsonResponse
    {
        /** @var RegionService $regionService */
        $regionService = $this->legacyWidgets->get('widget_region_service');
        $matches = $regionService->getAutocompletResults($searchString, $language);

        // Return 10 matches
        $response = new JsonResponse(array_slice($matches, 0, 10));

        // If this is a jsonp request, set the requested callback.
        if ($request->query->has('callback')) {
            $response->setCallback((string) $request->query->get('callback'));
        }

        return $response;
    }
}
