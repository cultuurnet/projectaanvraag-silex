<?php

namespace App\Tests\Fixtures;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * Stands in for the search, Curatoren and UiTPAS APIs that the widgets call (a Guzzle handler).
 */
final class FakeWidgetApis
{
    /**
     * @var list<array{url: string, headers: array<string, string>}>
     */
    private array $requests = [];

    private string $searchResponse = 'search.json';

    /**
     * The file in Fixtures/widget_render that the search API answers with.
     */
    public function setSearchResponse(string $file): void
    {
        $this->searchResponse = $file;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(RequestInterface $request, array $options): PromiseInterface
    {
        $headers = [];
        foreach (['X-Api-Key', 'X-Client-Id', 'X-Client-Properties'] as $name) {
            if ($request->hasHeader($name)) {
                $headers[$name] = $request->getHeaderLine($name);
            }
        }
        $this->requests[] = ['url' => (string) $request->getUri(), 'headers' => $headers];

        if (strpos($request->getUri()->getHost(), 'search') !== false) {
            $body = (string) file_get_contents(__DIR__ . '/widget_render/' . $this->searchResponse);

            return Create::promiseFor(new Response(200, ['Content-Type' => 'application/ld+json'], $body));
        }

        return Create::promiseFor(new Response(200, [], '{"member":[]}'));
    }

    /**
     * @return list<array{url: string, headers: array<string, string>}>
     */
    public function getRequests(): array
    {
        return $this->requests;
    }
}
