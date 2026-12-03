<?php

namespace App\Tests\Controller;

use App\Tests\Fixtures\FakeWidgetPageRepository;
use App\Tests\FunctionalTestCase;

final class WidgetApiControllerTest extends FunctionalTestCase
{
    private const PLATFORM_UUID = '2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f';

    /**
     * @var array<string, string>
     */
    private array $silexResponses;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createProjectTable();
        $this->insertProject([
            'id' => 42,
            'live_uid' => 'auth0|owner',
            'name' => 'Mijn widgets',
            'groupId' => 24378,
            'status' => 'active',
            'platform_uuid' => self::PLATFORM_UUID,
        ]);
        $this->insertProject(['id' => 7, 'live_uid' => 'auth0|other', 'name' => 'Ander', 'status' => 'active']);

        /** @var FakeWidgetPageRepository $repository */
        $repository = static::getContainer()->get(FakeWidgetPageRepository::class);
        /** @var array<string, array<string, mixed>> $documents */
        $documents = $this->readFixture('documents.json');
        foreach ($documents as $document) {
            $repository->add($document);
        }

        /** @var array<string, string> $silexResponses */
        $silexResponses = $this->readFixture('silex_responses.json');
        $this->silexResponses = $silexResponses;

        $this->platform->addUser('token-owner', 'auth0|owner', 'owner');
        $this->platform->addUser('token-other', 'auth0|other', 'other');
        $this->platform->addUser('token-admin', 'auth0|admin', 'admin');
    }

    public function testTheWidgetTypesAreTheSameAsFromSilex(): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', 'http://localhost/widgets/api/widget-types');

        // Silex listed the types in the order the filesystem returned their classes.
        $this->assertResponseIsSuccessful();
        $this->assertSame(
            $this->sortByKey($this->silexResponses['widget_types']),
            $this->sortByKey((string) $this->client->getResponse()->getContent())
        );
        $cacheControl = (string) $this->client->getResponse()->headers->get('Cache-Control');
        $this->assertStringContainsString('s-maxage=86400', $cacheControl);
    }

    public function testTheWidgetTypesFillInTheBaseUrlOfTheRequest(): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', 'https://projectaanvraag.example/widgets/api/widget-types');

        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('https:\/\/projectaanvraag.example\/assets\/images\/uit-logo.svg', $content);
        $this->assertStringNotContainsString('base_url', $content);
    }

    public function testTheWidgetTypesNeedALogin(): void
    {
        $this->client->request('GET', '/widgets/api/widget-types');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testTheOwnerGetsTheWidgetPagesLikeFromSilex(): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', 'http://localhost/widgets/api/project/42/widget-page');

        $this->assertResponseIsSuccessful();
        $this->assertSame($this->silexResponses['widget_pages'], $this->client->getResponse()->getContent());
        $cacheControl = (string) $this->client->getResponse()->headers->get('Cache-Control');
        $this->assertStringContainsString('s-maxage=0', $cacheControl);
    }

    public function testAProjectWithoutWidgetPagesGetsAnEmptyList(): void
    {
        $this->insertProject(['id' => 8, 'live_uid' => 'auth0|owner', 'name' => 'Leeg', 'status' => 'active']);
        $this->logIn('token-owner');

        $this->client->request('GET', '/widgets/api/project/8/widget-page');

        $this->assertResponseIsSuccessful();
        $this->assertSame('[]', $this->client->getResponse()->getContent());
    }

    public function testAnAdministratorCanListTheWidgetPagesOfEveryProject(): void
    {
        $this->logIn('token-admin');

        $this->client->request('GET', '/widgets/api/project/42/widget-page');

        $this->assertResponseIsSuccessful();
    }

    public function testAnotherUserWithAccessOnPlatformCanListTheWidgetPages(): void
    {
        $this->platform->grantIntegrationAccess('token-other', self::PLATFORM_UUID);
        $this->logIn('token-other');

        $this->client->request('GET', '/widgets/api/project/42/widget-page');

        $this->assertResponseIsSuccessful();
    }

    public function testAnotherUserCannotListTheWidgetPages(): void
    {
        $this->logIn('token-other');

        $this->client->request('GET', '/widgets/api/project/42/widget-page', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @dataProvider unknownProjects
     */
    public function testTheWidgetPagesOfAnUnknownProjectAreNotFound(string $project): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', '/widgets/api/project/' . $project . '/widget-page', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('"The project was not found"', $this->client->getResponse()->getContent());
    }

    /**
     * @return array<string, array{string}>
     */
    public function unknownProjects(): array
    {
        return [
            'unknown id' => ['999'],
            'not a number' => ['abc'],
        ];
    }

    public function testTheWidgetPagesNeedALogin(): void
    {
        $this->client->request('GET', '/widgets/api/project/42/widget-page');

        $this->assertResponseStatusCodeSame(401);
    }

    /**
     * @dataProvider widgetPages
     */
    public function testTheOwnerGetsAWidgetPageLikeFromSilex(string $id, string $expected): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', 'http://localhost/widgets/api/project/42/widget-page/' . $id);

        $this->assertResponseIsSuccessful();
        $this->assertSame($this->silexResponses[$expected], $this->client->getResponse()->getContent());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function widgetPages(): array
    {
        return [
            'the draft when there is one' => ['page-1', 'widget_page_draft'],
            'the published version without a draft' => ['page-2', 'widget_page_published'],
            'a page with only an id and project' => ['page-3', 'widget_page_minimal'],
        ];
    }

    public function testAnUnknownWidgetPageIsNotFound(): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', '/widgets/api/project/42/widget-page/unknown', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('"The widget page was not found"', $this->client->getResponse()->getContent());
    }

    public function testAWidgetPageOfAnotherProjectIsAnError(): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', '/widgets/api/project/42/widget-page/page-9', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(500);
        $this->assertSame(
            '"The widget page project id does not match the current project."',
            $this->client->getResponse()->getContent()
        );
    }

    public function testAnotherUserCannotGetAWidgetPage(): void
    {
        $this->logIn('token-other');

        $this->client->request('GET', '/widgets/api/project/42/widget-page/page-1', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAWidgetPageNeedsALogin(): void
    {
        $this->client->request('GET', '/widgets/api/project/42/widget-page/page-1');

        $this->assertResponseStatusCodeSame(401);
    }

    private function sortByKey(string $json): string
    {
        /** @var array<string, mixed> $data */
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        ksort($data);

        return (string) json_encode($data);
    }

    /**
     * @return array<string, mixed>
     */
    private function readFixture(string $name): array
    {
        /** @var array<string, mixed> $data */
        $data = json_decode(
            (string) file_get_contents(__DIR__ . '/../Fixtures/widget_pages/' . $name),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return $data;
    }
}
