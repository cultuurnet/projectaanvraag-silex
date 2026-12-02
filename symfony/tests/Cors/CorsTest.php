<?php

namespace App\Tests\Cors;

use App\Cors\Cors;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CorsTest extends TestCase
{
    private Cors $cors;

    protected function setUp(): void
    {
        $this->cors = new Cors(['http://localhost:9000', 'https://*.example.com']);
    }

    public function testItAddsHeadersForAnAllowedOrigin(): void
    {
        $response = $this->handle($this->request('GET', 'http://localhost:9000'));

        $this->assertSame('http://localhost:9000', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertSame('true', $response->headers->get('Access-Control-Allow-Credentials'));
        $this->assertSame('Authorization', $response->headers->get('Access-Control-Expose-Headers'));
        $this->assertFalse($response->headers->has('Access-Control-Allow-Methods'));
    }

    /**
     * @dataProvider origins
     */
    public function testItOnlyAllowsConfiguredOrigins(string $origin, bool $allowed): void
    {
        $response = $this->handle($this->request('GET', $origin));

        $this->assertSame($allowed, $response->headers->has('Access-Control-Allow-Origin'));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public function origins(): array
    {
        return [
            'exact' => ['http://localhost:9000', true],
            'other port' => ['http://localhost:9001', false],
            'wildcard subdomain' => ['https://widgets.example.com', true],
            'wildcard is one level' => ['https://a.b.example.com', false],
            'wildcard needs a subdomain' => ['https://example.com', false],
            'wildcard keeps the scheme' => ['http://widgets.example.com', false],
            'suffix attack' => ['https://widgets.example.com.evil.org', false],
        ];
    }

    public function testItIgnoresRequestsWithoutOrigin(): void
    {
        $response = $this->handle(Request::create('/uitid/user'));

        $this->assertSame([], $this->corsHeaders($response));
    }

    public function testItAnswersAPreflightForAnAllowedMethod(): void
    {
        $request = $this->request('OPTIONS', 'http://localhost:9000');
        $request->headers->set('Access-Control-Request-Method', 'GET');
        $request->headers->set('Access-Control-Request-Headers', 'content-type');

        $response = $this->handle($request, new Response('', 204, ['Allow' => 'GET,PUT']));

        $this->assertSame('GET', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertSame('content-type', $response->headers->get('Access-Control-Allow-Headers'));
        $this->assertSame('http://localhost:9000', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertSame('true', $response->headers->get('Access-Control-Allow-Credentials'));
        $this->assertFalse($response->headers->has('Access-Control-Expose-Headers'));
    }

    public function testItRejectsAPreflightForAMethodThatIsNotAllowed(): void
    {
        $request = $this->request('OPTIONS', 'http://localhost:9000');
        $request->headers->set('Access-Control-Request-Method', 'DELETE');

        $response = $this->handle($request, new Response('', 204, ['Allow' => 'GET']));

        $this->assertSame([], $this->corsHeaders($response));
    }

    private function request(string $method, string $origin): Request
    {
        $request = Request::create('/uitid/user', $method);
        $request->headers->set('Origin', $origin);

        return $request;
    }

    private function handle(Request $request, ?Response $response = null): Response
    {
        $response = $response ?? new Response();
        $this->cors->addHeaders($request, $response);

        return $response;
    }

    /**
     * @return array<int|string>
     */
    private function corsHeaders(Response $response): array
    {
        return array_values(array_filter(
            array_keys($response->headers->all()),
            static function ($name): bool {
                return strpos((string) $name, 'access-control-') === 0;
            }
        ));
    }
}
