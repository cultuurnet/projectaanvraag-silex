<?php

namespace App\Tests\Controller;

use App\Controller\ShareProxyController;
use App\LegacyWidget\LegacyWidgetContainer;
use App\Tests\Fixtures\FakeWidgetApis;
use App\Tests\FunctionalTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * The region autocomplete and the share page, compared with responses of the Silex controllers.
 */
final class RegionAndShareControllerTest extends FunctionalTestCase
{
    /**
     * @dataProvider silexCases
     */
    public function testItAnswersLikeSilex(string $case): void
    {
        $expected = $this->readSilexCases()[$case];
        if ($expected['search'] !== null) {
            $this->getFakeApis()->setSearchResponse(basename($expected['search']));
        }

        $this->client->request('GET', $expected['url'], [], [], ['HTTP_ACCEPT' => 'application/json']);

        $response = $this->client->getResponse();
        $this->assertSame($expected['status'], $response->getStatusCode());
        $this->assertSame(
            $expected['body'] ?? json_encode($expected['message'] ?? null),
            $response->getContent()
        );
        $this->assertSame($expected['requests'], $this->getFakeApis()->getRequests());
    }

    /**
     * @return array<string, array{string}>
     */
    public function silexCases(): array
    {
        $cases = [];
        foreach ($this->readSilexCases() as $case => $expected) {
            // The setting comes from config.yml, see testTheSharePageCanBeSwitchedOff().
            if (!$expected['disable_social_sharing']) {
                $cases[$case] = [$case];
            }
        }

        return $cases;
    }

    public function testTheSharePageCanBeSwitchedOff(): void
    {
        $expected = $this->readSilexCases()['share_disabled'];
        /** @var LegacyWidgetContainer $legacyWidgets */
        $legacyWidgets = static::getContainer()->get(LegacyWidgetContainer::class);
        $controller = new ShareProxyController($legacyWidgets, true);

        $offer = '7438ac58-fb2b-4ddc-bbda-d2d3d61681c5';
        $response = $controller->socialShareProxy(Request::create($expected['url']), $offer);

        $this->assertSame($expected['status'], $response->getStatusCode());
        $this->assertSame($expected['body'] ?? null, $response->getContent());
    }

    private function getFakeApis(): FakeWidgetApis
    {
        /** @var FakeWidgetApis $apis */
        $apis = static::getContainer()->get(FakeWidgetApis::class);

        return $apis;
    }

    /**
     * @return array<string, array{
     *     url: string,
     *     search: string|null,
     *     disable_social_sharing: bool,
     *     status: int,
     *     body?: string,
     *     message?: string,
     *     requests: list<array<string, mixed>>
     * }>
     */
    private function readSilexCases(): array
    {
        /** @var array<string, array{
         *     url: string,
         *     search: string|null,
         *     disable_social_sharing: bool,
         *     status: int,
         *     body?: string,
         *     message?: string,
         *     requests: list<array<string, mixed>>
         * }> $cases
         */
        $cases = json_decode(
            (string) file_get_contents(__DIR__ . '/../Fixtures/silex_regions_and_share.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return $cases;
    }
}
