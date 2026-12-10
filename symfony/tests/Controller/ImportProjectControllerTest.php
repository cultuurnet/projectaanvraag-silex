<?php

namespace App\Tests\Controller;

use App\Tests\FunctionalTestCase;

final class ImportProjectControllerTest extends FunctionalTestCase
{
    private const UUID = '2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createProjectTable();
    }

    public function testItCreatesAProjectWithoutLogin(): void
    {
        $this->import($this->payload());

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame('{}', $this->client->getResponse()->getContent());

        $projects = $this->fetchProjects();
        $this->assertCount(1, $projects);
        $this->assertSame(
            [
                'live_uid' => 'auth0|owner',
                'name' => 'Mijn widgets',
                'groupId' => 24378,
                'status' => 'active',
                'live_search_api3_key' => 'live-key',
                'test_search_api3_key' => 'test-key',
                'live_client_id' => 'live-client',
                'test_client_id' => 'test-client',
                'description' => 'Een samenvatting',
                'platform_uuid' => self::UUID,
            ],
            $this->importedColumns($projects[0])
        );
        $this->assertNotNull($projects[0]['created']);
        $this->assertSame($projects[0]['created'], $projects[0]['updated']);
    }

    public function testItUpdatesTheProjectOfTheIntegration(): void
    {
        $this->insertProject([
            'id' => 5,
            'live_uid' => 'auth0|original-owner',
            'groupId' => 1,
            'name' => 'Oude naam',
            'status' => 'application_sent',
            'platform_uuid' => self::UUID,
            'live_search_api3_key' => 'old-live-key',
            'test_search_api3_key' => 'old-test-key',
        ]);

        $this->import(['testApiKeySapi3' => null, 'liveApiKeySapi3' => null] + $this->payload());

        $projects = $this->fetchProjects();
        $this->assertCount(1, $projects);
        $this->assertSame(
            [
                // The owner and integration type are only set on creation.
                'live_uid' => 'auth0|original-owner',
                'name' => 'Mijn widgets',
                'groupId' => 1,
                'status' => 'active',
                // An import without keys keeps the existing ones.
                'live_search_api3_key' => 'old-live-key',
                'test_search_api3_key' => 'old-test-key',
                'live_client_id' => 'live-client',
                'test_client_id' => 'test-client',
                'description' => 'Een samenvatting',
                'platform_uuid' => self::UUID,
            ],
            $this->importedColumns($projects[0])
        );
        $this->assertSame('2023-11-14 22:13:20', $projects[0]['created']);
        $this->assertNotSame('2023-11-14 22:13:20', $projects[0]['updated']);
    }

    public function testTheKeysAreOptional(): void
    {
        $payload = $this->payload();
        unset($payload['testApiKeySapi3'], $payload['liveApiKeySapi3']);

        $this->import($payload);

        $this->assertResponseStatusCodeSame(200);
        $this->assertNull($this->fetchProjects()[0]['live_search_api3_key']);
    }

    public function testItReportsMissingFieldsAsJson(): void
    {
        $this->import(['summary' => '', 'groupId' => 0] + $this->payload(), ['HTTP_ACCEPT' => 'application/json']);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(
            '{"code":"MISSING_REQUIRED_FIELDS","message":"Some required fields are missing: summary, groupId"}',
            $this->client->getResponse()->getContent()
        );
        $this->assertSame([], $this->fetchProjects());
    }

    public function testMissingFieldsAreAServerErrorWithoutJsonAcceptHeader(): void
    {
        // publiq-platform sends no Accept header. Silex answers with a 500 then, too.
        $this->client->request('POST', '/project/' . self::UUID, [], [], [], 'not json');

        $this->assertResponseStatusCodeSame(500);
        $this->assertSame([], $this->fetchProjects());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        // As sent by publiq-platform's ProjectAanvraagClient.
        return [
            'userId' => 'auth0|owner',
            'name' => 'Mijn widgets',
            'summary' => 'Een samenvatting',
            'groupId' => 24378,
            'testApiKeySapi3' => 'test-key',
            'liveApiKeySapi3' => 'live-key',
            'testClientId' => 'test-client',
            'liveClientId' => 'live-client',
            'state' => 'active',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $server
     */
    private function import(array $payload, array $server = []): void
    {
        $this->client->request('POST', '/project/' . self::UUID, [], [], $server, (string) json_encode($payload));
    }

    /**
     * @param array<string, mixed> $project
     * @return array<string, mixed>
     */
    private function importedColumns(array $project): array
    {
        $columns = array_intersect_key($project, array_flip([
            'live_uid', 'name', 'groupId', 'status', 'live_search_api3_key', 'test_search_api3_key',
            'live_client_id', 'test_client_id', 'description', 'platform_uuid',
        ]));
        $columns['groupId'] = (int) $columns['groupId'];

        return $columns;
    }
}
