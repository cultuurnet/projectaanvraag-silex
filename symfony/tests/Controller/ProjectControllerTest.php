<?php

namespace App\Tests\Controller;

use App\Entity\Project;
use App\Tests\Fixtures\FakeWidgetPageCounter;
use App\Tests\FunctionalTestCase;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

final class ProjectControllerTest extends FunctionalTestCase
{
    /**
     * Created with the Silex Project entity and IntegrationTypeStorage, see the PR that ported this route.
     */
    private const SILEX_JSON_WIDGETS_PROJECT = '{"id":42,"userId":"auth0|owner","insightlyProjectId":123,'
        . '"opportunityIdInsightly":123,"name":"Mijn widgets","status":"active","created":1700000000,'
        . '"updated":1700000000,"liveApiKeySapi3":"live-key","testApiKeySapi3":"test-key",'
        . '"liveClientId":"live-client","testClientId":"test-client","description":"Beschrijving",'
        . '"platformUuid":"2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f","group":{"id":24378,"name":"Widgets",'
        . '"description":"Kant en klare html-modules die je in je website kan inpassen","price":110,'
        . '"url":"\/#!\/integrations#widgets",'
        . '"getStartedUrl":"https:\/\/documentatie.uitdatabank.be\/content\/widgets\/latest\/start.html",'
        . '"extraInfo":["Geschikt voor basisoplossingen","Zelf of door publiq in te stellen"],'
        . '"groupId":"group_id","actionButton":"widgets","sapiVersion":3,"selfService":true,"type":"output",'
        . '"enableActivation":true,"uitIdPermissionGroups":[3,24378],"uitPasPermissionGroups":[22678],'
        . '"insightlyIntegrationType":{}},"totalWidgets":3,"sapiVersion":3}';

    private const SILEX_JSON_UNKNOWN_TYPE = '{"id":7,"userId":"auth0|owner","name":"Zonder type","status":"blocked",'
        . '"created":1700000000,"updated":1700000000}';

    private const PLATFORM_UUID = '2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f';

    protected function setUp(): void
    {
        parent::setUp();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        $schemaTool = new SchemaTool($entityManager);
        $metadata = [$entityManager->getClassMetadata(Project::class)];
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $this->insertProject([
            'id' => 42,
            'live_uid' => 'auth0|owner',
            'name' => 'Mijn widgets',
            'groupId' => 24378,
            'status' => 'active',
            'platform_uuid' => self::PLATFORM_UUID,
            'live_client_id' => 'live-client',
            'test_client_id' => 'test-client',
            'live_search_api3_key' => 'live-key',
            'test_search_api3_key' => 'test-key',
            'description' => 'Beschrijving',
            'opportunity_id_insightly' => 123,
        ]);
        $this->insertProject([
            'id' => 7,
            'live_uid' => 'auth0|owner',
            'name' => 'Zonder type',
            'groupId' => 99999,
            'status' => 'blocked',
        ]);

        /** @var FakeWidgetPageCounter $widgetPageCounter */
        $widgetPageCounter = static::getContainer()->get(FakeWidgetPageCounter::class);
        $widgetPageCounter->setCount(42, 3);

        $this->platform->addUser('token-owner', 'auth0|owner', 'owner');
        $this->platform->addUser('token-other', 'auth0|other', 'other');
        $this->platform->addUser('token-admin', 'auth0|admin', 'admin');
    }

    public function testTheOwnerGetsTheSameJsonAsFromSilex(): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', '/project/42');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(self::SILEX_JSON_WIDGETS_PROJECT, $this->client->getResponse()->getContent());
    }

    public function testAProjectWithAnUnknownIntegrationTypeHasNoGroup(): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', '/project/7');

        $this->assertSame(self::SILEX_JSON_UNKNOWN_TYPE, $this->client->getResponse()->getContent());
    }

    public function testAnAdministratorCanViewEveryProject(): void
    {
        $this->logIn('token-admin');

        $this->client->request('GET', '/project/7');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testAnotherUserWithAccessOnPlatformCanViewTheProject(): void
    {
        $this->platform->grantIntegrationAccess('token-other', self::PLATFORM_UUID);
        $this->logIn('token-other');

        $this->client->request('GET', '/project/42');

        $this->assertResponseStatusCodeSame(200);
        $this->assertContains(
            'GET https://platform.test/api/token/token-other/integration/' . self::PLATFORM_UUID,
            $this->platform->getRequestedUrls()
        );
    }

    public function testAnotherUserWithoutAccessIsDenied(): void
    {
        $this->logIn('token-other');

        $this->client->request('GET', '/project/42', [], [], ['HTTP_ACCEPT' => 'application/json']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('""', $this->client->getResponse()->getContent());
    }

    public function testAnotherUserIsDeniedWhenTheProjectIsNotOnPlatform(): void
    {
        $this->logIn('token-other');

        $this->client->request('GET', '/project/7');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @dataProvider unknownProjects
     */
    public function testAnUnknownProjectIsNotFound(string $id): void
    {
        $this->logIn('token-owner');

        $this->client->request('GET', '/project/' . $id, [], [], ['HTTP_ACCEPT' => 'application/json']);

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

    public function testItNeedsALogin(): void
    {
        $this->client->request('GET', '/project/42');

        $this->assertResponseStatusCodeSame(401);
        $this->assertSame('Unauthorized access.', $this->client->getResponse()->getContent());
    }

    /**
     * @param array<string, mixed> $columns
     */
    private function insertProject(array $columns): void
    {
        /** @var Connection $connection */
        $connection = static::getContainer()->get('doctrine.dbal.default_connection');
        $connection->insert('project', $columns + [
            'created' => '2023-11-14 22:13:20',
            'updated' => '2023-11-14 22:13:20',
        ]);
    }
}
