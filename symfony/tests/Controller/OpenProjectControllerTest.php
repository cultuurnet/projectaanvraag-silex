<?php

namespace App\Tests\Controller;

use App\Security\SessionUserLoader;
use App\Tests\FunctionalTestCase;

final class OpenProjectControllerTest extends FunctionalTestCase
{
    private const PLATFORM_UUID = '2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f';

    /**
     * serialize(new CultuurNet\Auth\User('token-owner', new CultuurNet\Auth\TokenCredentials('token', 'secret')))
     * in the Silex app.
     */
    private const SILEX_MINIMAL_USER = 'O:20:"CultuurNet\Auth\User":2:{s:5:"' . "\0*\0" . 'id";s:11:"token-owner";'
        . 's:19:"' . "\0*\0" . 'tokenCredentials";O:32:"CultuurNet\Auth\TokenCredentials":2:{'
        . 's:8:"' . "\0*\0" . 'token";s:5:"token";s:9:"' . "\0*\0" . 'secret";s:6:"secret";}}';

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
        $this->platform->addUser('token-owner', 'auth0|owner', 'owner');
    }

    public function testItLogsTheUserInAndRedirectsToTheProject(): void
    {
        $this->client->request('GET', '/project/' . self::PLATFORM_UUID . '/widget/?idToken=token-owner');

        $this->assertResponseRedirects('https://widgets.test/project/42', 302);

        $cookie = $this->getSessionCookie();
        $this->assertNotNull($cookie);
        $session = $this->reloadSession($cookie->getValue());
        $this->assertSame('token-owner', $session->get(SessionUserLoader::ID_TOKEN));
        $this->assertSame(self::SILEX_MINIMAL_USER, serialize($session->get(SessionUserLoader::MINIMAL_USER)));
    }

    public function testTheSessionLogsTheUserInOnTheOtherRoutes(): void
    {
        $this->client->request('GET', '/project/' . self::PLATFORM_UUID . '/widget/?idToken=token-owner');

        $this->client->request('GET', '/uitid/user');

        $this->assertResponseIsSuccessful();
        $this->assertSame(
            '{"roles":["uitid_user"],"id":"auth0|owner","nick":"owner"}',
            $this->client->getResponse()->getContent()
        );
    }

    /**
     * @dataProvider invalidTokens
     */
    public function testAnInvalidTokenIsAnError(string $query): void
    {
        $this->client->request('GET', '/project/' . self::PLATFORM_UUID . '/widget/' . $query, [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(500);
        $this->assertSame('"Invalid token"', $this->client->getResponse()->getContent());
        $this->assertNull($this->getSessionCookie());
    }

    /**
     * @return array<string, array{string}>
     */
    public function invalidTokens(): array
    {
        return [
            'unknown token' => ['?idToken=unknown'],
            'no token' => [''],
        ];
    }

    public function testAnUnknownProjectIsAnErrorButTheUserIsLoggedIn(): void
    {
        $this->client->request('GET', '/project/unknown/widget/?idToken=token-owner', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertResponseStatusCodeSame(500);
        $this->assertSame(
            '"Project not found with platformUuid unknown not found"',
            $this->client->getResponse()->getContent()
        );
        $this->assertNotNull($this->getSessionCookie());
    }
}
