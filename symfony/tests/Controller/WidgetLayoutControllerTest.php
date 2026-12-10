<?php

namespace App\Tests\Controller;

use App\Tests\Fixtures\FakeWidgetPageRepository;
use App\Tests\FunctionalTestCase;

final class WidgetLayoutControllerTest extends FunctionalTestCase
{
    /**
     * The files that the recorded requests write to web/widgets/layout. The tests remove them again.
     */
    private const FILES = ['page-3.js', 'page-3.css', 'page-4.js', 'page-4.css', 'v3/page-3.js', 'v3/page-4.js'];

    private string $layoutDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layoutDirectory = dirname(__DIR__, 3) . '/web/widgets/layout';
        $this->removeFiles();

        $this->createProjectTable();
        $this->insertProject([
            'id' => 42,
            'live_uid' => 'auth0|owner',
            'name' => 'Actief',
            'status' => 'active',
            'live_consumer_key' => 'live-consumer-key',
            'live_search_api3_key' => 'live-key',
            'test_search_api3_key' => 'test-key',
            'live_client_id' => 'live-client',
            'test_client_id' => 'test-client',
        ]);

        /** @var FakeWidgetPageRepository $repository */
        $repository = static::getContainer()->get(FakeWidgetPageRepository::class);
        /** @var array<string, array<string, mixed>> $documents */
        $documents = json_decode(
            (string) file_get_contents(__DIR__ . '/../Fixtures/widget_render/documents.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        foreach ($documents as $document) {
            $repository->add($document);
        }
    }

    protected function tearDown(): void
    {
        $this->removeFiles();

        parent::tearDown();
    }

    /**
     * @dataProvider silexCases
     */
    public function testItServesTheSameJavascriptAsSilex(string $case): void
    {
        $expected = $this->readSilexCases()[$case];
        foreach ($expected['existing'] as $file => $content) {
            file_put_contents($this->layoutDirectory . '/' . $file, $content);
        }

        $server = $expected['referer'] === null ? [] : ['HTTP_REFERER' => $expected['referer']];
        $this->client->request('GET', $expected['url'], [], [], $server);

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertSame($expected['content_length'], strlen($content));
        $this->assertSame($expected['content_sha256'], hash('sha256', $content));

        $written = [];
        foreach (self::FILES as $file) {
            if (file_exists($this->layoutDirectory . '/' . $file)) {
                $written[$file] = hash('sha256', (string) file_get_contents($this->layoutDirectory . '/' . $file));
            }
        }
        ksort($written);
        $files = $expected['files'];
        ksort($files);
        $this->assertSame($files, $written);
    }

    /**
     * @return array<string, array{string}>
     */
    public function silexCases(): array
    {
        $cases = [];
        foreach (array_keys($this->readSilexCases()) as $case) {
            $cases[$case] = [$case];
        }

        return $cases;
    }

    public function testAnUnknownPageIsNotFound(): void
    {
        $this->client->request('GET', '/widgets/layout/unknown.js', [], [], ['HTTP_ACCEPT' => 'application/json']);

        $this->assertResponseStatusCodeSame(404);
        $this->assertFileDoesNotExist($this->layoutDirectory . '/unknown.js');
    }

    /**
     * @return array<string, array{
     *     url: string,
     *     referer: string|null,
     *     existing: array<string, string>,
     *     content_sha256: string,
     *     content_length: int,
     *     files: array<string, string>
     * }>
     */
    private function readSilexCases(): array
    {
        /** @var array<string, array{
         *     url: string,
         *     referer: string|null,
         *     existing: array<string, string>,
         *     content_sha256: string,
         *     content_length: int,
         *     files: array<string, string>
         * }> $cases
         */
        $cases = json_decode(
            (string) file_get_contents(__DIR__ . '/../Fixtures/widget_layout/silex_layout.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return $cases;
    }

    private function removeFiles(): void
    {
        foreach (self::FILES as $file) {
            if (file_exists($this->layoutDirectory . '/' . $file)) {
                unlink($this->layoutDirectory . '/' . $file);
            }
        }
    }
}
