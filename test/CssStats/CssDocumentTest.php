<?php

namespace CultuurNet\ProjectAanvraag\CssStats;

use PHPUnit\Framework\TestCase;

final class CssDocumentTest extends TestCase
{
    private const HTML = '<html><head>'
        . '<link rel="stylesheet" href="https://cdn.example.com/a.css">'
        . '<link rel="stylesheet" href="/css/b.css?v=2">'
        . '<link rel="stylesheet" href="relative/c.css">'
        . '<link rel="icon" href="/favicon.ico">'
        . '<link rel="stylesheet" href="">'
        . "<style>body {\n  color: red;\n}</style>"
        . '</head><body><style>p { color: blue }</style></body></html>';

    /**
     * @test
     */
    public function it_finds_the_stylesheets_that_can_be_fetched(): void
    {
        $document = new CssDocument(self::HTML, 'https://www.example.com:8443/page?x=1');

        $this->assertSame(
            ['https://cdn.example.com/a.css', 'https://www.example.com/css/b.css'],
            $document->getStylesheetUrls()
        );
    }

    /**
     * @test
     */
    public function it_keeps_the_inline_styles_as_they_are(): void
    {
        $document = new CssDocument(self::HTML, 'https://www.example.com/');

        $this->assertSame("body {\n  color: red;\n}p { color: blue }", $document->getInlineStyles());
    }
}
