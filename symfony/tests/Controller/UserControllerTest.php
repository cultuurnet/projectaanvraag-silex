<?php

namespace App\Tests\Controller;

use App\Tests\FunctionalTestCase;

final class UserControllerTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->platform->addUser('token-editor', 'auth0|editor', 'jane');
        $this->platform->addUser('token-admin', 'auth0|admin', 'admin');
    }

    public function testItReturnsTheLoggedInUser(): void
    {
        $this->logIn('token-editor');

        $this->client->request('GET', '/uitid/user');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(
            '{"roles":["editor","uitid_user"],"id":"auth0|editor","nick":"jane"}',
            $this->client->getResponse()->getContent()
        );
        $cacheControl = (string) $this->client->getResponse()->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertSame(['GET https://platform.test/api/token/token-editor'], $this->platform->getRequestedUrls());
    }

    public function testItMarksAnAdministrator(): void
    {
        $this->logIn('token-admin');

        $this->client->request('GET', '/uitid/user');

        $this->assertSame(
            '{"roles":["administrator","editor","uitid_user"],"isAdmin":true,"id":"auth0|admin","nick":"admin"}',
            $this->client->getResponse()->getContent()
        );
    }

    public function testItRejectsARequestWithoutLogin(): void
    {
        $this->client->request('GET', '/uitid/user');

        $this->assertResponseStatusCodeSame(401);
        $this->assertSame('Unauthorized access.', $this->client->getResponse()->getContent());
        $this->assertSame([], $this->platform->getRequestedUrls());
    }

    public function testItRejectsATokenThatPlatformNoLongerAccepts(): void
    {
        $this->logIn('token-expired');

        $this->client->request('GET', '/uitid/user');

        $this->assertResponseStatusCodeSame(401);
        $this->assertSame('Unauthorized access.', $this->client->getResponse()->getContent());
    }

    public function testItKeepsTheSilexSessionDataIntact(): void
    {
        $session = $this->logIn('token-editor');

        $this->client->request('GET', '/uitid/user');

        $session = $this->reloadSession($session->getId());
        $this->assertSame('token-editor', $session->get('id_token'));
        $this->assertInstanceOf(\__PHP_Incomplete_Class::class, $session->get('culturefeed_minimal_user'));
        $this->assertStringContainsString(
            'CultuurNet\Auth\User',
            serialize($session->get('culturefeed_minimal_user'))
        );
    }

    public function testLogoutEmptiesTheSession(): void
    {
        $session = $this->logIn('token-editor');

        $this->client->request('GET', '/uitid/logout');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame('', $this->client->getResponse()->getContent());
        $this->assertNull($this->reloadSession($session->getId())->get('id_token'));

        $this->client->request('GET', '/uitid/user');
        $this->assertResponseStatusCodeSame(401);
    }

    public function testLogoutNeedsALogin(): void
    {
        $this->client->request('GET', '/uitid/logout');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testItAddsCorsHeaders(): void
    {
        $this->logIn('token-editor');

        $this->client->request('GET', '/uitid/user', [], [], ['HTTP_ORIGIN' => 'http://localhost:9000']);

        $headers = $this->client->getResponse()->headers;
        $this->assertSame('http://localhost:9000', $headers->get('Access-Control-Allow-Origin'));
        $this->assertSame('true', $headers->get('Access-Control-Allow-Credentials'));
        $this->assertSame('Authorization', $headers->get('Access-Control-Expose-Headers'));
    }

    public function testItAddsCorsHeadersToARejection(): void
    {
        $this->client->request('GET', '/uitid/user', [], [], ['HTTP_ORIGIN' => 'http://localhost:9000']);

        $this->assertResponseStatusCodeSame(401);
        $this->assertSame(
            'http://localhost:9000',
            $this->client->getResponse()->headers->get('Access-Control-Allow-Origin')
        );
    }

    public function testItAnswersAPreflightWithoutLogin(): void
    {
        $this->client->request('OPTIONS', '/uitid/user', [], [], [
            'HTTP_ORIGIN' => 'http://localhost:9000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ]);

        $response = $this->client->getResponse();
        $this->assertResponseStatusCodeSame(204);
        $this->assertSame('GET', $response->headers->get('Allow'));
        $this->assertSame('GET', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertSame('content-type', $response->headers->get('Access-Control-Allow-Headers'));
        $this->assertSame('http://localhost:9000', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertSame([], $this->platform->getRequestedUrls());
    }
}
