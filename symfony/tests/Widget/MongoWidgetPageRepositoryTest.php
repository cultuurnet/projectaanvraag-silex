<?php

namespace App\Tests\Widget;

use App\Widget\MongoWidgetPageRepository;
use App\Widget\StoredTimestamp;
use MongoDB\Client;
use PHPUnit\Framework\TestCase;

/**
 * Runs against a real MongoDB when MONGODB_TEST_URI is set, e.g. mongodb://mongodb:27017 in the Docker setup.
 * It uses (and drops) the database "projectaanvraag_symfony_test".
 */
final class MongoWidgetPageRepositoryTest extends TestCase
{
    private const DATABASE = 'projectaanvraag_symfony_test';

    private Client $client;

    private MongoWidgetPageRepository $repository;

    protected function setUp(): void
    {
        $uri = getenv('MONGODB_TEST_URI');
        if (!is_string($uri) || $uri === '' || !extension_loaded('mongodb')) {
            $this->markTestSkipped('Set MONGODB_TEST_URI to run the MongoDB tests.');
        }

        $this->client = new Client($uri);
        $this->client->dropDatabase(self::DATABASE);
        $this->repository = new MongoWidgetPageRepository($uri, self::DATABASE);
    }

    protected function tearDown(): void
    {
        if (isset($this->client)) {
            $this->client->dropDatabase(self::DATABASE);
        }
    }

    public function testItStoresTheBsonTypesOfDoctrineOdm(): void
    {
        $this->repository->insert([
            '_id' => 'internal-1',
            'id' => 'page-1',
            'version' => 3,
            'rows' => [['type' => 'one-col', 'regions' => ['content' => ['widgets' => []]]]],
            'draft' => true,
            'project_id' => '42',
            'created' => new StoredTimestamp(1700000000, 0),
            'last_updated' => new StoredTimestamp(1700000000, 1),
        ]);

        $this->assertSame(
            '{ "_id" : "internal-1", "id" : "page-1", "version" : { "$numberInt" : "3" }, '
            . '"rows" : [ { "type" : "one-col", "regions" : { "content" : { "widgets" : [  ] } } } ], '
            . '"draft" : true, "project_id" : "42", '
            . '"created" : { "$timestamp" : { "t" : 1700000000, "i" : 0 } }, '
            . '"last_updated" : { "$timestamp" : { "t" : 1700000000, "i" : 1 } } }',
            $this->storedJson('internal-1')
        );

        $page = $this->repository->findById('page-1')[0];
        $created = $page->get('created');
        $this->assertInstanceOf(StoredTimestamp::class, $created);
        $this->assertSame([1700000000, 0], [$created->getSeconds(), $created->getIncrement()]);
        $this->assertSame('1700000000', $page->string('created'));
    }

    public function testAnUpsertKeepsOtherFieldsAndRecreatesARemovedDocument(): void
    {
        $this->repository->insert(['_id' => 'internal-1', 'id' => 'page-1', 'draft' => true, 'css' => '.a{}']);

        $this->repository->upsert('internal-1', ['_id' => 'internal-1', 'id' => 'page-1', 'draft' => false]);
        $this->assertSame(
            '{ "_id" : "internal-1", "id" : "page-1", "draft" : false, "css" : ".a{}" }',
            $this->storedJson('internal-1')
        );

        $this->repository->delete('page-1');
        $this->repository->upsert('internal-1', ['id' => 'page-1', 'version' => 3, 'draft' => false]);
        // Like Silex: MongoDB sorts the fields of a document that an upsert creates.
        $this->assertSame(
            '{ "_id" : "internal-1", "draft" : false, "id" : "page-1", "version" : { "$numberInt" : "3" } }',
            $this->storedJson('internal-1')
        );
    }

    public function testItRemovesTheRequestedVersions(): void
    {
        $this->repository->insert(['_id' => 'a', 'id' => 'page-1', 'draft' => false]);
        $this->repository->insert(['_id' => 'b', 'id' => 'page-1', 'draft' => true]);
        $this->repository->insert(['_id' => 'c', 'id' => 'page-2', 'draft' => true]);

        $this->repository->delete('page-1', true);
        $this->assertSame([false], $this->drafts('page-1'));

        $this->repository->delete('page-1');
        $this->assertSame([], $this->drafts('page-1'));
        $this->assertSame([true], $this->drafts('page-2'));
    }

    private function storedJson(string $internalId): string
    {
        $document = $this->client->selectCollection(self::DATABASE, 'WidgetPage')->findOne(['_id' => $internalId]);
        $this->assertNotNull($document);

        return \MongoDB\BSON\toCanonicalExtendedJSON(\MongoDB\BSON\fromPHP($document));
    }

    /**
     * @return list<bool>
     */
    private function drafts(string $widgetPageId): array
    {
        return array_map(static function ($page): bool {
            return $page->isDraft();
        }, $this->repository->findById($widgetPageId));
    }
}
