<?php

namespace App\Tests\Controller;

use App\Tests\Fixtures\FakeWidgetApis;
use App\Tests\Fixtures\FakeWidgetPageRepository;
use App\Tests\Fixtures\RecordingAmqpChannel;
use App\Tests\FunctionalTestCase;

final class RenderWidgetControllerTest extends FunctionalTestCase
{
    /**
     * @var array<string, array{url: string, body: string, requests: list<array<string, mixed>>}>
     */
    private array $silexResponses;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createProjectTable();
        $this->insertProject([
            'id' => 42,
            'live_uid' => 'auth0|owner',
            'name' => 'Actief',
            'status' => 'active',
            'live_search_api3_key' => 'live-key',
            'test_search_api3_key' => 'test-key',
            'live_client_id' => 'live-client',
            'test_client_id' => 'test-client',
        ]);
        $this->insertProject([
            'id' => 7,
            'live_uid' => 'auth0|owner',
            'name' => 'Nog niet actief',
            'status' => 'application_sent',
            'test_search_api3_key' => 'test-key-7',
            'test_client_id' => 'test-client-7',
        ]);

        /** @var FakeWidgetPageRepository $repository */
        $repository = static::getContainer()->get(FakeWidgetPageRepository::class);
        /** @var array<string, array<string, mixed>> $documents */
        $documents = $this->readFixture('documents.json');
        foreach ($documents as $document) {
            $repository->add($document);
        }

        /** @var array<string, array{url: string, body: string, requests: list<array<string, mixed>>}> $responses */
        $responses = $this->readFixture('silex_responses.json');
        $this->silexResponses = $responses;
    }

    /**
     * @dataProvider silexCases
     */
    public function testItRendersTheDraftWidgetLikeSilex(string $case): void
    {
        $expected = $this->silexResponses[$case];

        $this->client->request('GET', $expected['url']);

        $this->assertResponseIsSuccessful();
        $this->assertSame($expected['body'], $this->client->getResponse()->getContent());
        $this->assertSame($expected['requests'], $this->getSearchRequests());
    }

    /**
     * @return array<string, array{string}>
     */
    public function silexCases(): array
    {
        $cases = [];
        foreach (array_keys($this->readFixture('silex_responses.json')) as $case) {
            $cases[$case] = [$case];
        }

        return $cases;
    }

    /**
     * @dataProvider silexLiveCases
     */
    public function testItRendersThePublishedWidgetsLikeSilex(string $case): void
    {
        /** @var array<string, array{url: string, body: string, requests: list<mixed>, published: list<mixed>}> $all */
        $all = $this->readFixture('silex_live_responses.json');
        $expected = $all[$case];

        $this->client->request('GET', $expected['url']);

        $this->assertResponseIsSuccessful();
        $this->assertSame($expected['body'], $this->client->getResponse()->getContent());
        $this->assertSame($expected['requests'], $this->getSearchRequests());
        $this->assertSame($expected['published'], $this->getPublishedArticleLinks());
    }

    /**
     * @return array<string, array{string}>
     */
    public function silexLiveCases(): array
    {
        $cases = [];
        foreach (array_keys($this->readFixture('silex_live_responses.json')) as $case) {
            $cases[$case] = [$case];
        }

        return $cases;
    }

    public function testTheDetailPageNeedsASearchResultsWidget(): void
    {
        $this->client->request('GET', '/widgets/api/render/page-3/w-html/detail?cdbid=abc', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testSearchResultsWithFacetsNeedsASearchResultsWidget(): void
    {
        $this->client->request('GET', '/widgets/api/render/page-3/w-tips/search-results-with-facets', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testAnUnknownPublishedPageIsNotFound(): void
    {
        $this->client->request('GET', '/widgets/api/render/unknown/w-html', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('"The widget page was not found"', $this->client->getResponse()->getContent());
        $this->assertSame([], $this->getPublishedArticleLinks());
    }

    public function testJsonpUsesTheCallback(): void
    {
        $this->client->request('GET', '/widgets/api/render/page-1/w-html/draft?callback=myCallback');

        $this->assertStringStartsWith('/**/myCallback(', (string) $this->client->getResponse()->getContent());
        $this->assertSame('text/javascript; charset=UTF-8', $this->client->getResponse()->headers->get('Content-Type'));
    }

    public function testAnUnknownWidgetPageIsNotFound(): void
    {
        $this->client->request('GET', '/widgets/api/render/unknown/w-html/draft', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('"The widget page was not found"', $this->client->getResponse()->getContent());
    }

    public function testAnUnknownWidgetIsNotFound(): void
    {
        $this->client->request('GET', '/widgets/api/render/page-1/unknown/draft', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testAPageOfAnUnknownProjectIsNotFound(): void
    {
        /** @var FakeWidgetPageRepository $repository */
        $repository = static::getContainer()->get(FakeWidgetPageRepository::class);
        $repository->add(['id' => 'page-9', 'draft' => true, 'project_id' => '999', 'rows' => []]);

        $this->client->request('GET', '/widgets/api/render/page-9/w-html/draft', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('"The project was not found"', $this->client->getResponse()->getContent());
    }

    /**
     * @return list<mixed>
     */
    private function getPublishedArticleLinks(): array
    {
        /** @var RecordingAmqpChannel $channel */
        $channel = static::getContainer()->get(RecordingAmqpChannel::class);
        $published = [];
        foreach ($channel->getCalls() as [$method, $arguments]) {
            if ($method === 'basic_publish') {
                $published[] = $arguments;
            }
        }

        return json_decode((string) json_encode($published), true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getSearchRequests(): array
    {
        /** @var FakeWidgetApis $apis */
        $apis = static::getContainer()->get(FakeWidgetApis::class);

        return array_values(array_filter($apis->getRequests(), static function (array $request): bool {
            return strpos($request['url'], '://search') !== false;
        }));
    }

    /**
     * @return array<string, mixed>
     */
    private function readFixture(string $name): array
    {
        /** @var array<string, mixed> $data */
        $data = json_decode(
            (string) file_get_contents(__DIR__ . '/../Fixtures/widget_render/' . $name),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return $data;
    }
}
