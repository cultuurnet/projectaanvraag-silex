<?php

namespace CultuurNet\ProjectAanvraag\CssStats;

use PHPUnit\Framework\TestCase;

final class CssParserTest extends TestCase
{
    /**
     * @test
     */
    public function it_counts_the_colors_and_font_families(): void
    {
        $css = 'body { color: #abc; font-family: "Open Sans",Arial; }'
            . ' a{color:#123456 !important} .x { background-color: red; color: inherit; }'
            . ' p { color: #abc } h1 { font-family: Georgia; }';

        $stats = (new CssParser())->parse($css, 'https://example.com');

        $this->assertSame(
            [
                'origin' => 'https://example.com',
                'font_families' => [
                    ['value' => '\'Open Sans\', Arial', 'count' => 1],
                    ['value' => 'Georgia', 'count' => 1],
                ],
                'colors' => [
                    ['value' => '#ABCABC', 'count' => 2],
                    ['value' => '#123456', 'count' => 1],
                ],
            ],
            json_decode(json_encode($stats), true)
        );
    }
}
