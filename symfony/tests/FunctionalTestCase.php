<?php

namespace App\Tests;

use App\Entity\Project;
use App\Tests\Fixtures\FakePlatform;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Session\SessionFactory;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Sends requests through the Symfony kernel, with publiq-platform faked by FakePlatform.
 */
abstract class FunctionalTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected FakePlatform $platform;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        /** @var FakePlatform $platform */
        $platform = static::getContainer()->get(FakePlatform::class);
        $this->platform = $platform;
    }

    /**
     * Stores a login the way the Silex OpenProjectController does.
     */
    protected function logIn(string $idToken): SessionInterface
    {
        $session = $this->createSession();
        // An object of a class only Silex knows, like CultuurNet\Auth\User.
        $session->set('culturefeed_minimal_user', unserialize('O:20:"CultuurNet\Auth\User":1:{s:2:"id";s:5:"token";}'));
        $session->set('id_token', $idToken);
        $session->save();

        $this->client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));

        return $session;
    }

    /**
     * Creates the project table in the SQLite test database, empty.
     */
    protected function createProjectTable(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        $schemaTool = new SchemaTool($entityManager);
        $metadata = [$entityManager->getClassMetadata(Project::class)];
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    /**
     * @param array<string, mixed> $columns
     */
    protected function insertProject(array $columns): void
    {
        $this->getConnection()->insert('project', $columns + [
            'created' => '2023-11-14 22:13:20',
            'updated' => '2023-11-14 22:13:20',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchProjects(): array
    {
        return $this->getConnection()->fetchAllAssociative('SELECT * FROM project ORDER BY id');
    }

    protected function getConnection(): Connection
    {
        /** @var Connection $connection */
        $connection = static::getContainer()->get('doctrine.dbal.default_connection');

        return $connection;
    }

    /**
     * The session cookie the client got, if any.
     */
    protected function getSessionCookie(): ?Cookie
    {
        return $this->client->getCookieJar()->get($this->createSession()->getName());
    }

    protected function reloadSession(string $id): SessionInterface
    {
        $session = $this->createSession();
        $session->setId($id);
        $session->start();

        return $session;
    }

    private function createSession(): SessionInterface
    {
        /** @var SessionFactory $factory */
        $factory = static::getContainer()->get('session.factory');

        return $factory->createSession();
    }
}
