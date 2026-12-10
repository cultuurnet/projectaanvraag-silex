<?php

namespace App\Tests\Controller;

use App\Tests\Fixtures\FakeWidgetPageRepository;
use App\Tests\FunctionalTestCase;
use App\Widget\StoredTimestamp;

final class WidgetPageWriteControllerTest extends FunctionalTestCase
{
    private const PLATFORM_UUID = '2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f';

    private FakeWidgetPageRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createProjectTable();
        $this->insertProject([
            'id' => 42,
            'live_uid' => 'auth0|owner',
            'name' => 'Mijn widgets',
            'status' => 'active',
            'platform_uuid' => self::PLATFORM_UUID,
        ]);
        $this->insertProject(['id' => 7, 'live_uid' => 'auth0|other', 'name' => 'Ander', 'status' => 'active']);

        /** @var FakeWidgetPageRepository $repository */
        $repository = static::getContainer()->get(FakeWidgetPageRepository::class);
        $this->repository = $repository;

        $this->platform->addUser('token-owner', 'auth0|owner', 'owner');
        $this->platform->addUser('token-other', 'auth0|other', 'other');
    }

    /**
     * Replays a widget builder session that was recorded with the Silex command handlers, see the fixture README.
     */
    public function testItStoresTheWidgetPagesLikeSilex(): void
    {
        $this->logIn('token-owner');

        /** @var array{steps: list<array<string, mixed>>} $recording */
        $recording = json_decode(
            (string) file_get_contents(__DIR__ . '/../Fixtures/widget_write/silex_steps.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $ids = [];
        foreach ($recording['steps'] as $step) {
            $arg = strtr((string) $step['arg'], $ids);
            $server = ['REQUEST_TIME' => $step['time'], 'HTTP_ACCEPT' => 'application/json'];

            switch ($step['action']) {
                case 'update':
                    $this->client->request('PUT', '/widgets/api/project/42/widget-page', [], [], $server, $arg);
                    break;
                case 'publish':
                case 'revert':
                case 'upgrade':
                    $url = '/widgets/api/project/42/widget-page/' . $arg . '/' . $step['action'];
                    $this->client->request('POST', $url, [], [], $server);
                    break;
                case 'delete':
                    $this->client->request('DELETE', '/widgets/api/project/42/widget-page/' . $arg, [], [], $server);
                    break;
                default:
                    $this->setVersionOfAllDocuments(2);
            }

            if ($step['action'] !== 'none') {
                $this->assertResponseIsSuccessful($step['name']);
            }

            $ids = $this->collectIds($ids);
            $placeholders = array_flip($ids);

            if ($step['response'] !== null) {
                $this->assertSame(
                    $step['response'],
                    strtr((string) $this->client->getResponse()->getContent(), $placeholders),
                    $step['name']
                );
            } elseif ($step['action'] !== 'none') {
                $this->assertSame('{}', $this->client->getResponse()->getContent(), $step['name']);
            }

            $stored = json_decode(strtr((string) json_encode($this->storedDocuments()), $placeholders), true);
            $this->assertSame($this->normalize($step['documents']), $this->normalize($stored), $step['name']);
        }
    }

    public function testThePreviewOfTheRequestedWidgetIsRendered(): void
    {
        $this->logIn('token-owner');

        $body = json_encode([
            'project_id' => 42,
            'rows' => [['type' => 'one-col', 'regions' => ['content' => ['widgets' => [
                ['id' => 'w1', 'type' => 'html', 'settings' => ['content' => ['body' => '<p>Voorbeeld</p>']]],
            ]]]]],
        ]);
        $this->client->request('PUT', '/widgets/api/project/42/widget-page?render=w1', [], [], [], (string) $body);

        $this->assertResponseIsSuccessful();
        /** @var array{preview: string} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        $this->assertStringContainsString('<p>Voorbeeld</p>', $data['preview']);
    }

    public function testPublishingRemovesTheCachedLayout(): void
    {
        $this->repository->add(['_id' => 'a', 'id' => 'page-1', 'draft' => true, 'project_id' => '42', 'rows' => []]);
        $file = dirname(__DIR__, 3) . '/web/widgets/layout/page-1.js';
        @mkdir(dirname($file), 0777, true);
        file_put_contents($file, '// cached');
        $this->logIn('token-owner');

        $this->client->request('POST', '/widgets/api/project/42/widget-page/page-1/publish');

        $this->assertResponseIsSuccessful();
        $this->assertFileDoesNotExist($file);
    }

    /**
     * @dataProvider writeRequests
     */
    public function testAnotherUserCannotChangeThePages(string $method, string $url): void
    {
        $this->repository->add(['_id' => 'a', 'id' => 'page-1', 'draft' => true, 'project_id' => '42', 'rows' => []]);
        $this->logIn('token-other');

        $this->client->request($method, $url, [], [], ['HTTP_ACCEPT' => 'application/json'], '{"project_id": 42}');

        $this->assertResponseStatusCodeSame(403);
        $this->assertCount(1, $this->repository->getDocuments());
    }

    /**
     * @dataProvider writeRequests
     */
    public function testChangingThePagesNeedsALogin(string $method, string $url): void
    {
        $this->client->request($method, $url);

        $this->assertResponseStatusCodeSame(401);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function writeRequests(): array
    {
        return [
            'save' => ['PUT', '/widgets/api/project/42/widget-page'],
            'publish' => ['POST', '/widgets/api/project/42/widget-page/page-1/publish'],
            'revert' => ['POST', '/widgets/api/project/42/widget-page/page-1/revert'],
            'upgrade' => ['POST', '/widgets/api/project/42/widget-page/page-1/upgrade'],
            'delete' => ['DELETE', '/widgets/api/project/42/widget-page/page-1'],
        ];
    }

    public function testAPageOfAnotherProjectIsAnError(): void
    {
        $this->repository->add(['_id' => 'a', 'id' => 'page-7', 'draft' => true, 'project_id' => '7', 'rows' => []]);
        $this->logIn('token-owner');

        $this->client->request('POST', '/widgets/api/project/42/widget-page/page-7/publish', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(500);
        $this->assertSame(
            '"The widget page project id does not match the current project."',
            $this->client->getResponse()->getContent()
        );
    }

    public function testAnUnknownPageIsNotFound(): void
    {
        $this->logIn('token-owner');

        $this->client->request('POST', '/widgets/api/project/42/widget-page/unknown/publish', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('"The widget page was not found"', $this->client->getResponse()->getContent());
    }

    /**
     * @param array<string, string> $ids Generated id => placeholder.
     *
     * @return array<string, string>
     */
    private function collectIds(array $ids): array
    {
        foreach ($this->repository->getDocuments() as $document) {
            if (!isset($ids['PAGE_ID']) && isset($document['id'])) {
                $ids['PAGE_ID'] = (string) $document['id'];
            }
            if (isset($document['_id']) && !in_array($document['_id'], $ids, true)) {
                $number = count(preg_grep('/^INTERNAL_ID_/', array_keys($ids)) ?: []) + 1;
                $ids['INTERNAL_ID_' . $number] = (string) $document['_id'];
            }
        }

        return $ids;
    }

    /**
     * The stored documents like the MongoDB dump of the recording: timestamps in extended JSON.
     *
     * @return list<array<string, mixed>>
     */
    private function storedDocuments(): array
    {
        $documents = [];
        foreach ($this->repository->getDocuments() as $document) {
            foreach ($document as $field => $value) {
                if ($value instanceof StoredTimestamp) {
                    $document[$field] = ['$timestamp' => ['t' => $value->getSeconds(), 'i' => $value->getIncrement()]];
                }
            }
            $documents[] = $document;
        }

        return $documents;
    }

    /**
     * Sorts like the recording (by id and draft) and ignores the order of the fields of a document:
     * MongoDB itself sorts the fields of a document that an upsert creates.
     *
     * @param mixed $documents
     *
     * @return list<array<string, mixed>>
     */
    private function normalize($documents): array
    {
        $documents = is_array($documents) ? array_values($documents) : [];
        foreach ($documents as $index => $document) {
            ksort($document);
            $documents[$index] = $document;
        }
        usort($documents, static function (array $a, array $b): int {
            return [$a['id'] ?? '', $a['draft'] ?? false] <=> [$b['id'] ?? '', $b['draft'] ?? false];
        });

        return $documents;
    }

    private function setVersionOfAllDocuments(int $version): void
    {
        foreach ($this->repository->getDocuments() as $document) {
            $this->repository->upsert((string) $document['_id'], ['version' => $version]);
        }
    }
}
