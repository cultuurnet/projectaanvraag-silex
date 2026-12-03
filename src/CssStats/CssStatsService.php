<?php

namespace CultuurNet\ProjectAanvraag\CssStats;

use Guzzle\Http\ClientInterface;

/**
 * Service to get the css stats.
 */
class CssStatsService implements CssStatsServiceInterface
{
    /**
     * @var ClientInterface
     */
    protected $client;

    /**
     * @var CssParser
     */
    protected $parser;

    /**
     * CssStatsService constructor.
     * @param ClientInterface $client
     */
    public function __construct(ClientInterface $client)
    {
        $this->client = $client;
        $this->parser = new CssParser();
    }

    public function getCssStatsFromUrl($url)
    {
        // Parse the css
        return $this->parseCss($this->getCssFromUrl($url), $url);
    }

    public function getCssFromUrl($url)
    {
        // All scraped CSS content
        $cssContent = '';

        $response = $this->client->get($url)->send();
        $document = new CssDocument((string) $response->getBody(), $url);

        // Fetch all CSS content from the stylesheets and build a single string
        foreach ($document->getStylesheetUrls() as $fileUrl) {
            try {
                $response = $this->client->get($fileUrl)->send();
                $cssContent .= (string) $response->getBody();
            } catch (\Throwable $t) {
                // Catch all exceptions but don't handle them.
                // We don't care if a css file does not load.
            }
        }

        // Get all inline styles
        $cssContent .= $document->getInlineStyles();

        return $cssContent;
    }

    public function parseCss($css, $origin)
    {
        return $this->parser->parse($css, $origin);
    }
}
