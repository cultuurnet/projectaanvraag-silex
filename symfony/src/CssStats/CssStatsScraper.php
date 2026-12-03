<?php

namespace App\CssStats;

use CultuurNet\ProjectAanvraag\CssStats\CssDocument;
use CultuurNet\ProjectAanvraag\CssStats\CssParser;
use CultuurNet\ProjectAanvraag\CssStats\CssStats;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Port of the Silex CssStatsService: the colors and fonts of a website, for the widget builder.
 *
 * Finding the stylesheets and parsing the CSS is shared with Silex (src/CssStats). Silex fetched
 * with the Guzzle 3 client, which does not work with Symfony 5.
 */
final class CssStatsScraper
{
    // Guzzle 3 followed at most 5 redirects.
    private const MAX_REDIRECTS = 5;

    private HttpClientInterface $httpClient;

    private float $timeout;

    public function __construct(HttpClientInterface $httpClient, float $timeout)
    {
        $this->httpClient = $httpClient;
        $this->timeout = $timeout;
    }

    public function getCssStatsFromUrl(string $url): CssStats
    {
        // A failing page is an error, like in Silex.
        $document = new CssDocument($this->fetch($url)->getContent(), $url);

        // Start all stylesheet requests at once, then read them in order. A failing stylesheet is skipped.
        $stylesheets = array_map([$this, 'fetch'], $document->getStylesheetUrls());
        $css = '';
        foreach ($stylesheets as $stylesheet) {
            try {
                $css .= $stylesheet->getContent();
            } catch (\Throwable $exception) {
                continue;
            }
        }

        $css .= $document->getInlineStyles();

        return (new CssParser())->parse($css, $url);
    }

    private function fetch(string $url): ResponseInterface
    {
        return $this->httpClient->request('GET', $url, [
            'timeout' => $this->timeout,
            'max_duration' => $this->timeout,
            'max_redirects' => self::MAX_REDIRECTS,
            'headers' => ['User-Agent' => 'projectaanvraag-api (widget builder CSS stats)'],
        ]);
    }
}
