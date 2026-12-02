<?php

namespace App\Tests\Fixtures;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Stands in for publiq-platform in the functional tests (framework.http_client.mock_response_factory).
 */
final class FakePlatform
{
    /**
     * @var array<string, array<string, string>> id token => user claims
     */
    private array $users = [];

    /**
     * @var array<string, string[]> id token => integration ids the user may manage
     */
    private array $integrationAccess = [];

    /**
     * @var string[]
     */
    private array $requestedUrls = [];

    public function grantIntegrationAccess(string $idToken, string $integrationId): void
    {
        $this->integrationAccess[$idToken][] = $integrationId;
    }

    public function addUser(string $idToken, string $sub, string $nickname): void
    {
        $this->users[$idToken] = ['sub' => $sub, 'nickname' => $nickname];
    }

    /**
     * @return string[]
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

        $prefix = 'https://platform.test/api/token/';
        $path = strpos($url, $prefix) === 0 ? substr($url, strlen($prefix)) : '';
        if (preg_match('#^([^/]*)/integration/([^/]+)$#', $path, $matches) === 1) {
            $hasAccess = in_array($matches[2], $this->integrationAccess[$matches[1]] ?? [], true);
            return new MockResponse('', ['http_code' => $hasAccess ? 200 : 403]);
        }

        $idToken = $path;
        if (!isset($this->users[$idToken])) {
            return new MockResponse('', ['http_code' => 404]);
        }

        return new MockResponse((string) json_encode($this->users[$idToken]), ['http_code' => 200]);
    }
}
