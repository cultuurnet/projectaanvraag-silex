<?php

namespace App\Tests\Platform;

use App\Platform\PlatformClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class PlatformClientTest extends TestCase
{
    public function testItReturnsTheUserOfAValidToken(): void
    {
        $httpClient = new MockHttpClient(
            new MockResponse('{"sub":"auth0|123","nickname":"jane"}', ['http_code' => 200]),
            'https://platform.test'
        );

        $user = (new PlatformClient($httpClient))->getUserForToken('token-123');

        $this->assertSame(['sub' => 'auth0|123', 'nickname' => 'jane'], $user);
        $this->assertSame(1, $httpClient->getRequestsCount());
    }

    public function testItRequestsTheTokenEndpoint(): void
    {
        $requestedUrl = null;
        $httpClient = new MockHttpClient(
            static function (string $method, string $url) use (&$requestedUrl): MockResponse {
                $requestedUrl = $method . ' ' . $url;
                return new MockResponse('{}');
            },
            'https://platform.test'
        );

        (new PlatformClient($httpClient))->getUserForToken('token-123');

        $this->assertSame('GET https://platform.test/api/token/token-123', $requestedUrl);
    }

    /**
     * @dataProvider invalidResponses
     */
    public function testItReturnsNullForAnInvalidToken(MockResponse $response): void
    {
        $httpClient = new MockHttpClient($response, 'https://platform.test');

        $this->assertNull((new PlatformClient($httpClient))->getUserForToken('token-123'));
    }

    /**
     * @return array<string, array{MockResponse}>
     */
    public function invalidResponses(): array
    {
        return [
            'not found' => [new MockResponse('', ['http_code' => 404])],
            'server error' => [new MockResponse('', ['http_code' => 500])],
            'empty body' => [new MockResponse('', ['http_code' => 200])],
            'empty object' => [new MockResponse('{}', ['http_code' => 200])],
            'not json' => [new MockResponse('<html>', ['http_code' => 200])],
            'network error' => [new MockResponse('', ['error' => 'Connection refused'])],
        ];
    }

    public function testItReturnsNullWhenPlatformIsUnreachable(): void
    {
        $httpClient = new MockHttpClient(
            static function (): MockResponse {
                throw new TransportException('Connection refused');
            },
            'https://platform.test'
        );

        $this->assertNull((new PlatformClient($httpClient))->getUserForToken('token-123'));
    }
}
