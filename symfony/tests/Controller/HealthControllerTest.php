<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthControllerTest extends WebTestCase
{
    public function testItReturnsOk(): void
    {
        $client = static::createClient();
        $client->request('GET', '/symfony/health');

        $this->assertResponseIsSuccessful();
        $this->assertSame(
            ['status' => 'ok', 'app' => 'symfony'],
            json_decode((string) $client->getResponse()->getContent(), true)
        );
    }
}
