<?php

namespace App\Tests\Controller;

use App\Tests\Fixtures\FakeWebsites;
use App\Tests\FunctionalTestCase;
use Symfony\Component\HttpFoundation\JsonResponse;

final class CssStatsControllerTest extends FunctionalTestCase
{
    private FakeWebsites $websites;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var FakeWebsites $websites */
        $websites = static::getContainer()->get(FakeWebsites::class);
        $this->websites = $websites;

        $this->platform->addUser('token-owner', 'auth0|owner', 'owner');
    }

    public function testItReturnsTheColorsAndFontsOfTheWebsite(): void
    {
        $this->websites->add(
            'https://www.example.com/agenda',
            '<html><head><link rel="stylesheet" href="/css/site.css">'
            . '<link rel="stylesheet" href="https://cdn.example.com/missing.css">'
            . '<style>h1 { font-family: "Open Sans", Arial; color: #abc }</style></head></html>'
        );
        $this->websites->add('https://www.example.com/css/site.css', 'body { color: #abc; font-family: Georgia; }');
        $this->logIn('token-owner');

        $this->client->request('GET', '/widgets/api/css-stats?url=' . urlencode('https://www.example.com/agenda'));

        $this->assertResponseIsSuccessful();
        $this->assertSame(
            (string) json_encode([
                'origin' => 'https://www.example.com/agenda',
                'font_families' => [
                    ['value' => 'Georgia', 'count' => 1],
                    // Two spaces: Silex adds ", " without trimming the font names.
                    ['value' => "'Open Sans',  Arial", 'count' => 1],
                ],
                'colors' => [['value' => '#ABCABC', 'count' => 2]],
            ], JsonResponse::DEFAULT_ENCODING_OPTIONS),
            $this->client->getResponse()->getContent()
        );
        $this->assertStringContainsString(
            's-maxage=86400',
            (string) $this->client->getResponse()->headers->get('Cache-Control')
        );
        $this->assertSame([
            'GET https://www.example.com/agenda',
            'GET https://www.example.com/css/site.css',
            'GET https://cdn.example.com/missing.css',
        ], $this->websites->getRequestedUrls());
    }

    /**
     * @dataProvider invalidUrls
     */
    public function testItNeedsAValidUrl(string $query): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', '/widgets/api/css-stats' . $query, [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(500);
        $this->assertSame('"Provide a valid URL to scrape."', $this->client->getResponse()->getContent());
        $this->assertSame([], $this->websites->getRequestedUrls());
    }

    /**
     * @return array<string, array{string}>
     */
    public function invalidUrls(): array
    {
        return [
            'no url' => [''],
            'not a url' => ['?url=example'],
            'a list' => ['?url[]=https://www.example.com'],
        ];
    }

    public function testAWebsiteThatFailsIsAnError(): void
    {
        $this->logIn('token-owner');

        $url = '/widgets/api/css-stats?url=' . urlencode('https://www.example.com/gone');
        $this->client->request('GET', $url, [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(500);
    }

    public function testItNeedsALogin(): void
    {
        $this->client->request('GET', '/widgets/api/css-stats?url=' . urlencode('https://www.example.com/'));

        $this->assertResponseStatusCodeSame(401);
        $this->assertSame([], $this->websites->getRequestedUrls());
    }
}
