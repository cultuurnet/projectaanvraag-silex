<?php

namespace CultuurNet\ProjectAanvraag\CssStats;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Finds the stylesheets and inline styles of an HTML page.
 *
 * Used by the Silex CssStatsService and the Symfony app, which have different DomCrawler versions.
 */
class CssDocument
{
    /**
     * @var Crawler
     */
    private $crawler;

    /**
     * @var string
     */
    private $pageUrl;

    /**
     * @param string $html
     * @param string $pageUrl
     */
    public function __construct($html, $pageUrl)
    {
        $this->crawler = new Crawler($html);
        $this->pageUrl = $pageUrl;
    }

    /**
     * The URLs of the linked stylesheets that can be fetched.
     *
     * A path that starts with "/" is resolved against the page; other relative URLs are skipped.
     *
     * @return string[]
     */
    public function getStylesheetUrls()
    {
        $parsedUrl = parse_url($this->pageUrl);

        // Get a list of all CSS files
        $cssFiles = [];
        $this->crawler->filter('link')->each(
            function ($node) use (&$cssFiles) {
                /** @var $node Crawler */
                if ($node->attr('rel') === 'stylesheet' && !empty($node->attr('href'))) {
                    $cssFiles[] = $node->attr('href');
                }
            }
        );

        $urls = [];
        foreach ($cssFiles as $fileUrl) {
            // Attempt to parse the file URL
            $url = parse_url($fileUrl);

            // Check for relative paths and prepend the request host
            if (empty($url['scheme']) && substr($fileUrl, 0, 1) === '/') {
                $fileUrl = ($parsedUrl['scheme'] ?? '') . '://' . ($parsedUrl['host'] ?? '') . $url['path'];
            }

            // Check if we have a valid URL before attempting the request
            if (filter_var($fileUrl, FILTER_VALIDATE_URL)) {
                $urls[] = $fileUrl;
            }
        }

        return $urls;
    }

    /**
     * The contents of all style elements.
     *
     * @return string
     */
    public function getInlineStyles()
    {
        $cssContent = '';
        $this->crawler->filter('style')->each(
            function ($node) use (&$cssContent) {
                /** @var $node Crawler */
                // The raw text: newer DomCrawler versions normalize the whitespace in text().
                $cssContent .= $node->getNode(0)->nodeValue;
            }
        );

        return $cssContent;
    }
}
