<?php

namespace App\Tests;

use App\Tests\Fixtures\FakePlatform;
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
