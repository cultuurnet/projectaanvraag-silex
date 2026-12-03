<?php

namespace App\Tests\Fixtures;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Websites for the CSS stats scraper (a MockHttpClient response factory).
 */
final class FakeWebsites
{
    /**
     * @var array<string, array{int, string}>
     */
    private array $pages = [];

    /**
     * @var list<string>
     */
    private array $requestedUrls = [];

    public function add(string $url, string $body, int $status = 200): void
    {
        $this->pages[$url] = [$status, $body];
    }

    /**
     * @return list<string>
     */
    public function getRequestedUrls(): array
    {
        return $this->requestedUrls;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        $this->requestedUrls[] = $method . ' ' . $url;
        [$status, $body] = $this->pages[$url] ?? [404, 'Not found'];

        return new MockResponse($body, ['http_code' => $status]);
    }
}
